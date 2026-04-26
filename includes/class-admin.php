<?php
namespace ACF_MaintSuspend;

if (!defined('ABSPATH')) exit;

final class Admin {
    private static $instance = null;

    public static function instance() {
        if (self::$instance === null) self::$instance = new self();
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_ajax_acf_ms_toggle', [$this, 'ajax_toggle']);
        add_action('wp_ajax_acf_ms_update', [$this, 'ajax_update']);
    }

    public function register_menu() {
        add_menu_page(
            'Maintenance & Suspend',
            'Maintenance/Suspend',
            'manage_options',
            'acf-maintenance-suspend',
            [$this, 'render_page'],
            'dashicons-warning',
            81
        );
    }

    public function enqueue_assets($hook) {
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
        if ($page !== 'acf-maintenance-suspend' && strpos((string) $hook, 'acf-maintenance-suspend') === false) return;

        wp_enqueue_script('sweetalert2', 'https://cdn.jsdelivr.net/npm/sweetalert2@11', [], '11', true);
        wp_enqueue_style('acf-ms-font', 'https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap');
        wp_enqueue_style('acf-ms-icons', 'https://fonts.googleapis.com/icon?family=Material+Icons');
        wp_localize_script('sweetalert2', 'acf_ms_data', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('acf_ms_nonce'),
        ]);
    }

    public function render_page() {
        include ACF_MS_PATH . 'templates/admin-page.php';
    }

    public function ajax_toggle() {
        check_ajax_referer('acf_ms_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        $enabled = isset($_POST['enabled']) && $_POST['enabled'] === 'true';
        $payload = Maintenance_Service::instance()->toggle($enabled);
        wp_send_json_success($payload);
    }

    public function ajax_update() {
        check_ajax_referer('acf_ms_nonce', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);
        $payload = Maintenance_Service::instance()->update_settings([
            'retry_after' => isset($_POST['retry_after']) ? (int) $_POST['retry_after'] : 0,
            'mode' => isset($_POST['mode']) ? sanitize_text_field(wp_unslash($_POST['mode'])) : 'dashboard',
            'title' => isset($_POST['title']) ? wp_unslash($_POST['title']) : '',
            'subtitle' => isset($_POST['subtitle']) ? wp_unslash($_POST['subtitle']) : '',
            'description' => isset($_POST['description']) ? wp_unslash($_POST['description']) : '',
            'contact_line' => isset($_POST['contact_line']) ? wp_unslash($_POST['contact_line']) : '',
            'contact_email' => isset($_POST['contact_email']) ? wp_unslash($_POST['contact_email']) : '',
            'logo_url' => isset($_POST['logo_url']) ? wp_unslash($_POST['logo_url']) : '',
            'background_color' => isset($_POST['background_color']) ? wp_unslash($_POST['background_color']) : '',
            'text_color' => isset($_POST['text_color']) ? wp_unslash($_POST['text_color']) : '',
            'accent_color' => isset($_POST['accent_color']) ? wp_unslash($_POST['accent_color']) : '',
        ]);
        wp_send_json_success($payload);
    }
}

