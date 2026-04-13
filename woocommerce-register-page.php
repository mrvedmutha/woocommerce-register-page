<?php
/**
 * Plugin Name: WooCommerce Custom Register Page
 * Plugin URI: https://github.com/mrvedmutha/woocommerce-register-page
 * Description: Custom WooCommerce customer registration via REST API. Designed for WP Rig themes with full design control.
 * Version: 1.0.0
 * Author: mrvedmutha
 * Author URI: https://github.com/mrvedmutha
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: wc-custom-register
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * WC requires at least: 7.0
 * WC tested up to: 8.5
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WC_CUSTOM_REGISTER_VERSION', '1.0.0');
define('WC_CUSTOM_REGISTER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WC_CUSTOM_REGISTER_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Main Plugin Class
 */
class WC_Custom_Register {

    /**
     * Single instance of the class
     *
     * @var WC_Custom_Register|null
     */
    private static $instance = null;

    /**
     * Get instance
     *
     * @return WC_Custom_Register
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->includes();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('plugins_loaded', array($this, 'init'));
        add_action('rest_api_init', array($this, 'register_api_routes'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('admin_notices', array($this, 'admin_notices'));
    }

    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain
        load_plugin_textdomain('wc-custom-register', false, dirname(plugin_basename(__FILE__)) . '/languages');

        // Check if WooCommerce is active
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
    }

    /**
     * Include required files
     */
    private function includes() {
        require_once WC_CUSTOM_REGISTER_PLUGIN_DIR . 'includes/class-api.php';
        require_once WC_CUSTOM_REGISTER_PLUGIN_DIR . 'includes/class-validation.php';
        require_once WC_CUSTOM_REGISTER_PLUGIN_DIR . 'includes/class-security.php';
    }

    /**
     * Register REST API routes
     */
    public function register_api_routes() {
        $api_controller = new WC_Custom_Register_API();
        $api_controller->register_routes();
    }

    /**
     * Enqueue assets
     */
    public function enqueue_assets() {
        wp_enqueue_script(
            'wc-custom-register-frontend',
            WC_CUSTOM_REGISTER_PLUGIN_URL . 'assets/js/frontend.js',
            array(),
            WC_CUSTOM_REGISTER_VERSION,
            true
        );

        wp_localize_script('wc-custom-register-frontend', 'wcCustomRegister', array(
            'apiUrl'      => rest_url('wc-register/v1'),
            'nonce'       => wp_create_nonce('wp_rest'),
            'strings'     => array(
                'errorGeneric'   => __('An error occurred. Please try again.', 'wc-custom-register'),
                'successMessage' => __('Account created successfully! Redirecting to login...', 'wc-custom-register'),
            ),
        ));
    }

    /**
     * Admin notices for configuration
     */
    public function admin_notices() {
        // Show notice if CAPTCHA keys are not configured (but not required)
        if (!defined('WC_REGISTER_CAPTCHA_PROVIDER') && current_user_can('manage_options')) {
            ?>
            <div class="notice notice-info is-dismissible">
                <p>
                    <strong><?php _e('WooCommerce Custom Register', 'wc-custom-register'); ?></strong><br>
                    <?php _e('To enable CAPTCHA protection, add the following to your wp-config.php:', 'wc-custom-register'); ?>
                    <code>
                        define('WC_REGISTER_CAPTCHA_PROVIDER', 'turnstile'); // or 'recaptcha'<br>
                        define('WC_REGISTER_CAPTCHA_SITE_KEY', 'your-site-key');<br>
                        define('WC_REGISTER_CAPTCHA_SECRET_KEY', 'your-secret-key');
                    </code>
                </p>
            </div>
            <?php
        }
    }

    /**
     * WooCommerce missing notice
     */
    public function woocommerce_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <strong><?php _e('WooCommerce Custom Register Page', 'wc-custom-register'); ?></strong><br>
                <?php _e('Requires WooCommerce to be installed and active.', 'wc-custom-register'); ?>
            </p>
        </div>
        <?php
    }
}

/**
 * Initialize the plugin
 */
function wc_custom_register_init() {
    return WC_Custom_Register::get_instance();
}

// Start the plugin
wc_custom_register_init();
