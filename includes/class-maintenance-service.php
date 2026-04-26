<?php
namespace ACF_MaintSuspend;

if (!defined('ABSPATH')) exit;

final class Maintenance_Service {
    private static $instance = null;

    const ENABLED_OPTION = 'acf_tools_maintenance_enabled';
    const TEMPLATE_ID_OPTION = 'acf_tools_maintenance_template_id';
    const SETTINGS_OPTION = 'acf_tools_maintenance_settings';
    const RETRY_AFTER_OPTION = 'acf_tools_maintenance_retry_after';
    const DEFAULT_RETRY_AFTER = 0;
    const MIN_RETRY_AFTER = 60;
    const MAX_RETRY_AFTER = 604800;

    public static function instance() {
        if (self::$instance === null) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_action('template_redirect', [$this, 'maybe_serve_maintenance_page'], 1);
    }

    public function is_enabled() { return (bool) get_option(self::ENABLED_OPTION, false); }
    public function get_template_id() { return (int) get_option(self::TEMPLATE_ID_OPTION, 0); }
    public function get_template_edit_url() {
        $id = $this->get_template_id();
        return $id ? admin_url('post.php?post=' . $id . '&action=elementor') : '';
    }
    public function get_retry_after() {
        return $this->sanitize_retry_after((int) get_option(self::RETRY_AFTER_OPTION, self::DEFAULT_RETRY_AFTER));
    }

    public function toggle($enabled) {
        $enabled = (bool) $enabled;
        update_option(self::ENABLED_OPTION, $enabled);
        $template_id = $enabled ? $this->ensure_elementor_template_exists() : $this->get_template_id();

        return [
            'enabled' => $enabled,
            'template_id' => $template_id,
            'edit_url' => $this->get_template_edit_url(),
            'retry_after' => $this->get_retry_after(),
            'settings' => $this->get_settings(),
            'message' => $enabled
                ? 'Maintenance mode enabled.'
                : 'Maintenance mode disabled.',
        ];
    }

    public function update_settings($settings) {
        $retry = isset($settings['retry_after']) ? (int) $settings['retry_after'] : $this->get_retry_after();
        $retry = $this->sanitize_retry_after($retry);
        update_option(self::RETRY_AFTER_OPTION, $retry);

        $current = $this->get_settings();
        $new = [
            'mode' => isset($settings['mode']) && in_array($settings['mode'], ['dashboard', 'elementor'], true) ? $settings['mode'] : $current['mode'],
            'title' => isset($settings['title']) ? sanitize_text_field($settings['title']) : $current['title'],
            'subtitle' => isset($settings['subtitle']) ? sanitize_text_field($settings['subtitle']) : $current['subtitle'],
            'description' => isset($settings['description']) ? sanitize_textarea_field($settings['description']) : $current['description'],
            'contact_line' => isset($settings['contact_line']) ? sanitize_text_field($settings['contact_line']) : $current['contact_line'],
            'contact_email' => isset($settings['contact_email']) ? sanitize_email($settings['contact_email']) : $current['contact_email'],
            'logo_url' => isset($settings['logo_url']) ? $this->sanitize_logo_url($settings['logo_url'], $current['logo_url']) : $current['logo_url'],
            'background_color' => isset($settings['background_color']) ? $this->sanitize_hex_or_default($settings['background_color'], $current['background_color']) : $current['background_color'],
            'text_color' => isset($settings['text_color']) ? $this->sanitize_hex_or_default($settings['text_color'], $current['text_color']) : $current['text_color'],
            'accent_color' => isset($settings['accent_color']) ? $this->sanitize_hex_or_default($settings['accent_color'], $current['accent_color']) : $current['accent_color'],
        ];
        update_option(self::SETTINGS_OPTION, $new);
        if ($new['mode'] === 'elementor') $this->ensure_elementor_template_exists();

        return [
            'retry_after' => $retry,
            'settings' => $new,
            'edit_url' => $this->get_template_edit_url(),
            'message' => 'Maintenance settings updated.',
        ];
    }

    public function get_settings() {
        $saved = get_option(self::SETTINGS_OPTION, []);
        $saved = is_array($saved) ? $saved : [];
        return wp_parse_args($saved, [
            'mode' => 'dashboard',
            'title' => 'Hello Website',
            'subtitle' => 'Website suspended',
            'description' => 'Your website preview is currently inactive.',
            'contact_line' => 'Ready to launch? Contact us to complete the process.',
            'contact_email' => 'start@hellowebsite.ma',
            'logo_url' => '',
            'background_color' => '#dcdcdc',
            'text_color' => '#1e2e46',
            'accent_color' => '#f2c230',
        ]);
    }

    public function ensure_elementor_template_exists() {
        $template_id = $this->get_template_id();
        if ($template_id && get_post_status($template_id)) return $template_id;

        $existing = get_page_by_title('ACF Maintenance Suspend Template', OBJECT, 'elementor_library');
        if ($existing instanceof \WP_Post) {
            update_option(self::TEMPLATE_ID_OPTION, (int) $existing->ID);
            return (int) $existing->ID;
        }

        $template_id = wp_insert_post([
            'post_type' => 'elementor_library',
            'post_status' => 'publish',
            'post_title' => 'ACF Maintenance Suspend Template',
        ]);
        if (is_wp_error($template_id) || !$template_id) return 0;

        update_option(self::TEMPLATE_ID_OPTION, (int) $template_id);
        update_post_meta($template_id, '_elementor_edit_mode', 'builder');
        update_post_meta($template_id, '_elementor_template_type', 'page');
        return (int) $template_id;
    }

    public function maybe_serve_maintenance_page() {
        if (!$this->is_enabled()) return;
        if (is_admin() || wp_doing_ajax() || wp_doing_cron()) return;
        if (defined('REST_REQUEST') && REST_REQUEST) return;
        if (is_user_logged_in() && current_user_can('manage_options')) return;

        status_header(503);
        nocache_headers();
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        $retry = $this->get_retry_after();
        if ($retry > 0) header('Retry-After: ' . $retry);

        $settings = $this->get_settings();
        if (($settings['mode'] ?? 'dashboard') === 'elementor' && did_action('elementor/loaded') && class_exists('\Elementor\Plugin')) {
            $id = $this->ensure_elementor_template_exists();
            $content = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display($id, true);
            if (is_string($content) && trim($content) !== '') {
                echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
                wp_head();
                echo '</head><body>' . $content;
                wp_footer();
                echo '</body></html>';
                exit;
            }
        }

        $title = esc_html($settings['title'] ?? '');
        $subtitle = esc_html($settings['subtitle'] ?? '');
        $description = nl2br(esc_html($settings['description'] ?? ''));
        $contact_line = esc_html($settings['contact_line'] ?? '');
        $contact_email = sanitize_email($settings['contact_email'] ?? '');
        $logo = esc_url($settings['logo_url'] ?? '');
        $bg = esc_attr($this->sanitize_hex_or_default($settings['background_color'] ?? '', '#dcdcdc'));
        $text = esc_attr($this->sanitize_hex_or_default($settings['text_color'] ?? '', '#1e2e46'));
        $accent = esc_attr($this->sanitize_hex_or_default($settings['accent_color'] ?? '', '#f2c230'));

        echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<title>' . $subtitle . '</title>';
        echo '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:' . $bg . ';font-family:Arial,sans-serif;color:' . $text . '} .wrap{max-width:820px;text-align:center;padding:30px 20px}.logo{max-width:430px;width:100%;height:auto;display:block;margin:0 auto 26px}.subtitle{font-size:58px;margin:0 0 18px;line-height:1.1}.title{font-size:22px;margin:0 0 16px;line-height:1.4;color:' . $accent . '}.desc{font-size:32px;line-height:1.35;margin:0 0 14px;font-weight:300}.line{font-size:30px;line-height:1.4;margin:0 0 10px}.email{font-size:32px;color:' . $text . ';text-decoration:none}@media(max-width:820px){.subtitle{font-size:42px}.desc{font-size:24px}.line,.email{font-size:24px}}</style></head><body>';
        echo '<div class="wrap">';
        if ($logo) echo '<img class="logo" src="' . $logo . '" alt="Logo">';
        echo '<h2 class="subtitle">' . $subtitle . '</h2>';
        echo '<h1 class="title">' . $title . '</h1>';
        echo '<p class="desc">' . $description . '</p>';
        echo '<p class="line">' . $contact_line . '</p>';
        if ($contact_email) echo '<a class="email" href="mailto:' . esc_attr($contact_email) . '">' . esc_html($contact_email) . '</a>';
        echo '</div></body></html>';
        exit;
    }

    private function sanitize_hex_or_default($color, $default) {
        $sanitized = sanitize_hex_color((string) $color);
        return $sanitized ? $sanitized : $default;
    }
    private function sanitize_logo_url($url, $default = '') {
        $sanitized = esc_url_raw((string) $url, ['http', 'https']);
        if (!$sanitized) return $default;
        $filetype = wp_check_filetype($sanitized);
        if (!isset($filetype['type']) || strpos((string) $filetype['type'], 'image/') !== 0) return $default;
        return $sanitized;
    }
    private function sanitize_retry_after($retry_after) {
        if ($retry_after === 0) return 0;
        if ($retry_after < self::MIN_RETRY_AFTER) return self::MIN_RETRY_AFTER;
        if ($retry_after > self::MAX_RETRY_AFTER) return self::MAX_RETRY_AFTER;
        return $retry_after;
    }
}

