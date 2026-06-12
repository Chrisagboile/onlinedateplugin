<?php
/**
 * Plugin Name: CupidConnect Pro
 * Plugin URI: https://example.com
 * Description: Professional dating platform for WordPress.
 * Version: 1.0.0
 * Author: Your Company
 * Text Domain: cupid-connect-pro
 * Requires PHP: 7.4
 * Requires at least: 6.0
 */

if (!defined('ABSPATH')) {
    exit;
}

define('CCP_VERSION', '1.0.0');
define('CCP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CCP_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once CCP_PLUGIN_DIR . 'includes/class-security.php';
require_once CCP_PLUGIN_DIR . 'includes/class-email.php';
require_once CCP_PLUGIN_DIR . 'includes/class-api.php';

register_activation_hook(__FILE__, 'ccp_activate');

function ccp_activate(): void
{
    add_option('ccp_version', CCP_VERSION);
}

final class CupidConnectPro
{
    private static ?CupidConnectPro $instance = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct()
    {
        new CCP_Security();
        new CCP_Email();
        new CCP_API();

        add_action('plugins_loaded', [$this, 'load_textdomain']);
    }

    public function load_textdomain(): void
    {
        load_plugin_textdomain(
            'cupid-connect-pro',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages'
        );
    }
}

CupidConnectPro::instance();