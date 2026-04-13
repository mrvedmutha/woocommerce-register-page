<?php
/**
 * Security Handler
 *
 * Handles CAPTCHA and Turnstile verification
 *
 * @package WC_Custom_Register
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WC_Custom_Register_Security Class
 */
class WC_Custom_Register_Security {

    /**
     * CAPTCHA provider
     *
     * @var string|null
     */
    private $provider = null;

    /**
     * Site key
     *
     * @var string|null
     */
    private $site_key = null;

    /**
     * Secret key
     *
     * @var string|null
     */
    private $secret_key = null;

    /**
     * Constructor
     */
    public function __construct() {
        $this->load_configuration();
    }

    /**
     * Load configuration from wp-config.php constants
     */
    private function load_configuration() {
        if (defined('WC_REGISTER_CAPTCHA_PROVIDER')) {
            $this->provider = WC_REGISTER_CAPTCHA_PROVIDER;
        }

        if (defined('WC_REGISTER_CAPTCHA_SITE_KEY')) {
            $this->site_key = WC_REGISTER_CAPTCHA_SITE_KEY;
        }

        if (defined('WC_REGISTER_CAPTCHA_SECRET_KEY')) {
            $this->secret_key = WC_REGISTER_CAPTCHA_SECRET_KEY;
        }
    }

    /**
     * Check if CAPTCHA is enabled
     *
     * @return bool
     */
    public function is_enabled() {
        return !empty($this->provider) &&
               !empty($this->site_key) &&
               !empty($this->secret_key);
    }

    /**
     * Get CAPTCHA provider
     *
     * @return string|null
     */
    public function get_provider() {
        return $this->provider;
    }

    /**
     * Get site key
     *
     * @return string|null
     */
    public function get_site_key() {
        return $this->site_key;
    }

    /**
     * Verify CAPTCHA token
     *
     * @param string $token CAPTCHA token.
     * @return bool|WP_Error
     */
    public function verify_captcha($token) {
        // If CAPTCHA not enabled, skip validation
        if (!$this->is_enabled()) {
            return true;
        }

        // Check if token is provided
        if (empty($token)) {
            return new WP_Error(
                'captcha_missing',
                __('Please complete the security verification.', 'wc-custom-register'),
                array('status' => 400)
            );
        }

        // Verify based on provider
        if ('turnstile' === $this->provider) {
            return $this->verify_turnstile($token);
        } elseif ('recaptcha' === $this->provider) {
            return $this->verify_recaptcha($token);
        }

        return new WP_Error(
            'captcha_invalid_provider',
            __('Invalid CAPTCHA provider configured.', 'wc-custom-register'),
            array('status' => 500)
        );
    }

    /**
     * Verify Cloudflare Turnstile token
     *
     * @param string $token Turnstile token.
     * @return bool|WP_Error
     */
    private function verify_turnstile($token) {
        $verify_url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

        $response = wp_remote_post($verify_url, array(
            'body' => array(
                'secret'   => $this->secret_key,
                'response' => $token,
                'remoteip' => $this->get_user_ip(),
            ),
            'timeout' => 10,
        ));

        if (is_wp_error($response)) {
            return new WP_Error(
                'captcha_verification_failed',
                __('Security verification failed. Please try again.', 'wc-custom-register'),
                array('status' => 500)
            );
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (empty($data['success'])) {
            return new WP_Error(
                'captcha_invalid',
                __('Security verification failed. Please try again.', 'wc-custom-register'),
                array('status' => 400)
            );
        }

        return true;
    }

    /**
     * Verify reCAPTCHA token
     *
     * @param string $token reCAPTCHA token.
     * @return bool|WP_Error
     */
    private function verify_recaptcha($token) {
        $verify_url = 'https://www.google.com/recaptcha/api/siteverify';

        $response = wp_remote_post($verify_url, array(
            'body' => array(
                'secret'   => $this->secret_key,
                'response' => $token,
                'remoteip' => $this->get_user_ip(),
            ),
            'timeout' => 10,
        ));

        if (is_wp_error($response)) {
            return new WP_Error(
                'captcha_verification_failed',
                __('Security verification failed. Please try again.', 'wc-custom-register'),
                array('status' => 500)
            );
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (empty($data['success'])) {
            return new WP_Error(
                'captcha_invalid',
                __('Security verification failed. Please try again.', 'wc-custom-register'),
                array('status' => 400)
            );
        }

        // Check score for reCAPTCHA v3
        if (isset($data['score']) && $data['score'] < 0.5) {
            return new WP_Error(
                'captcha_score_low',
                __('Security verification failed. Please try again.', 'wc-custom-register'),
                array('status' => 400)
            );
        }

        return true;
    }

    /**
     * Get user IP address
     *
     * @return string
     */
    private function get_user_ip() {
        $ip = '';

        // Check for various IP headers
        $headers = array(
            'HTTP_CF_CONNECTING_IP',
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR',
        );

        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = $_SERVER[$header];
                break;
            }
        }

        // Validate IP
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }

        return '';
    }

    /**
     * Get CAPTCHA configuration for frontend
     *
     * @return array
     */
    public function get_frontend_config() {
        if (!$this->is_enabled()) {
            return array(
                'enabled'  => false,
                'provider' => null,
                'site_key' => null,
            );
        }

        return array(
            'enabled'  => true,
            'provider' => $this->provider,
            'site_key' => $this->site_key,
        );
    }
}
