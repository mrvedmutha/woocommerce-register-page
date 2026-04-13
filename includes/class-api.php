<?php
/**
 * REST API Handler
 *
 * Handles registration endpoint
 *
 * @package WC_Custom_Register
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WC_Custom_Register_API Class
 */
class WC_Custom_Register_API {

    /**
     * Namespace for API endpoints
     *
     * @var string
     */
    private $namespace = 'wc-register/v1';

    /**
     * Register REST API routes
     */
    public function register_routes() {
        register_rest_route($this->namespace, '/signup', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array($this, 'handle_signup'),
            'permission_callback' => '__return_true',
            'args'                => $this->get_endpoint_args(),
        ));
    }

    /**
     * Get endpoint arguments
     *
     * @return array
     */
    private function get_endpoint_args() {
        return array(
            'first_name' => array(
                'required'          => true,
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => array($this, 'validate_name'),
                'description'       => __('First name', 'wc-custom-register'),
            ),
            'last_name' => array(
                'required'          => true,
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => array($this, 'validate_name'),
                'description'       => __('Last name', 'wc-custom-register'),
            ),
            'email' => array(
                'required'          => true,
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_email',
                'validate_callback' => 'is_email',
                'description'       => __('Email address', 'wc-custom-register'),
            ),
            'password' => array(
                'required'          => true,
                'type'              => 'string',
                'sanitize_callback' => array($this, 'sanitize_password'),
                'validate_callback' => array($this, 'validate_password'),
                'description'       => __('Password', 'wc-custom-register'),
            ),
            'confirm_password' => array(
                'required'          => true,
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'description'       => __('Confirm password', 'wc-custom-register'),
            ),
            'captcha_token' => array(
                'required'          => false,
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'description'       => __('CAPTCHA token (if enabled)', 'wc-custom-register'),
            ),
            'marketing_consent' => array(
                'required'          => false,
                'type'              => 'boolean',
                'default'           => false,
                'description'       => __('Marketing email consent', 'wc-custom-register'),
            ),
        );
    }

    /**
     * Validate name field
     *
     * @param string $value Name value.
     * @param WP_REST_Request $request Request object.
     * @param string $param Parameter name.
     * @return bool|WP_Error
     */
    public function validate_name($value, $request, $param) {
        if (empty(trim($value))) {
            return new WP_Error(
                'rest_invalid_param',
                sprintf(__('%s cannot be empty.', 'wc-custom-register'), $param),
                array('status' => 400)
            );
        }

        if (strlen($value) < 2) {
            return new WP_Error(
                'rest_invalid_param',
                sprintf(__('%s must be at least 2 characters.', 'wc-custom-register'), $param),
                array('status' => 400)
            );
        }

        if (strlen($value) > 50) {
            return new WP_Error(
                'rest_invalid_param',
                sprintf(__('%s cannot exceed 50 characters.', 'wc-custom-register'), $param),
                array('status' => 400)
            );
        }

        return true;
    }

    /**
     * Sanitize password
     *
     * @param string $password Password.
     * @return string
     */
    public function sanitize_password($password) {
        // Don't sanitize password - it may contain special characters
        return $password;
    }

    /**
     * Validate password
     *
     * @param string $password Password.
     * @param WP_REST_Request $request Request object.
     * @param string $param Parameter name.
     * @return bool|WP_Error
     */
    public function validate_password($password, $request, $param) {
        if (empty($password)) {
            return new WP_Error(
                'rest_invalid_param',
                __('Password cannot be empty.', 'wc-custom-register'),
                array('status' => 400)
            );
        }

        // Check WooCommerce password requirements
        if (function_exists('wc_validate_password')) {
            $result = wc_validate_password($password);
            if (is_wp_error($result)) {
                return $result;
            }
        }

        // Minimum length check (WooCommerce default is 8 characters)
        if (strlen($password) < 8) {
            return new WP_Error(
                'rest_invalid_param',
                __('Password must be at least 8 characters long.', 'wc-custom-register'),
                array('status' => 400)
            );
        }

        return true;
    }

    /**
     * Handle signup request
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function handle_signup($request) {
        $params = $request->get_params();

        // Extract parameters
        $first_name        = sanitize_text_field($params['first_name']);
        $last_name         = sanitize_text_field($params['last_name']);
        $email             = sanitize_email($params['email']);
        $password          = $params['password'];
        $confirm_password  = $params['confirm_password'];
        $captcha_token     = isset($params['captcha_token']) ? $params['captcha_token'] : '';
        $marketing_consent = isset($params['marketing_consent']) ? (bool) $params['marketing_consent'] : false;

        // Validate passwords match
        if ($password !== $confirm_password) {
            return new WP_Error(
                'passwords_mismatch',
                __('Passwords do not match.', 'wc-custom-register'),
                array('status' => 400)
            );
        }

        // Validate CAPTCHA if enabled
        $security = new WC_Custom_Register_Security();
        $captcha_result = $security->verify_captcha($captcha_token);

        if (is_wp_error($captcha_result)) {
            return $captcha_result;
        }

        // Check if email already exists
        if (email_exists($email)) {
            return new WP_Error(
                'email_exists',
                __('An account is already registered with your email address. Please log in.', 'wc-custom-register'),
                array('status' => 409)
            );
        }

        // Generate username from email
        $username = $this->generate_username_from_email($email);

        // Create customer
        $customer_id = wc_create_new_customer($email, $username, $password, array(
            'first_name' => $first_name,
            'last_name'  => $last_name,
        ));

        // Check for errors
        if (is_wp_error($customer_id)) {
            return new WP_Error(
                'registration_failed',
                $customer_id->get_error_message(),
                array('status' => 400)
            );
        }

        // Set customer role
        $user = get_user_by('id', $customer_id);
        if ($user) {
            $user->set_role('customer');
        }

        // Store marketing consent
        if ($marketing_consent) {
            update_user_meta($customer_id, 'marketing_consent', '1');
        }

        /**
         * Fires after successful customer registration.
         *
         * @param int $customer_id Customer ID.
         * @param array $params Registration parameters.
         */
        do_action('wc_custom_register_after_signup', $customer_id, $params);

        // Success response
        return new WP_REST_Response(array(
            'success'      => true,
            'message'      => __('Account created successfully! Please log in with your credentials.', 'wc-custom-register'),
            'customer_id'  => $customer_id,
            'redirect_url' => wc_get_page_permalink('myaccount'),
        ), 200);
    }

    /**
     * Generate username from email
     *
     * @param string $email Email address.
     * @return string Username
     */
    private function generate_username_from_email($email) {
        // Get email part before @
        $username = sanitize_user(current(explode('@', $email)), true);

        // Ensure username is unique
        $append     = 1;
        $original_username = $username;

        while (username_exists($username)) {
            $username = $original_username . $append;
            $append++;
        }

        return $username;
    }
}
