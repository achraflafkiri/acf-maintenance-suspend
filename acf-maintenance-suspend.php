<?php
/**
 * Plugin Name: ACF Maintenance & Suspend
 * Description: Site maintenance / suspend mode with dashboard or Elementor template. Companion to ACF Master Toolset — keep features in separate plugins.
 * Version: 1.0.0
 * Author: Maya Group
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ACF_MS_VERSION', '1.0.0');
define('ACF_MS_PATH', plugin_dir_path(__FILE__));
define('ACF_MS_URL', plugin_dir_url(__FILE__));

require_once ACF_MS_PATH . 'includes/class-maintenance-service.php';
require_once ACF_MS_PATH . 'includes/class-admin.php';

add_action('plugins_loaded', static function () {
    \ACF_MaintSuspend\Maintenance_Service::instance();
    if (is_admin()) {
        \ACF_MaintSuspend\Admin::instance();
    }
});
