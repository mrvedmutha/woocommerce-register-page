<?php
/**
 * Validation Handler
 *
 * Handles form validation
 *
 * @package WC_Custom_Register
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WC_Custom_Register_Validation Class
 */
class WC_Custom_Register_Validation {

    /**
     * Validate email format
     *
     * @param string $email Email address.
     * @return bool|WP_Error
     */
    public static function validate_email_format($email) {
        if (empty($email)) {
            return new WP_Error(
                'empty_email',
                __('Email address is required.', 'wc-custom-register')
            );
        }

        if (!is_email($email)) {
            return new WP_Error(
                'invalid_email',
                __('Please provide a valid email address.', 'wc-custom-register')
            );
        }

        return true;
    }

    /**
     * Check if email already exists
     *
     * @param string $email Email address.
     * @return bool|WP_Error
     */
    public static function validate_email_unique($email) {
        if (email_exists($email)) {
            return new WP_Error(
                'email_exists',
                __('An account is already registered with your email address. Please log in.', 'wc-custom-register')
            );
        }

        return true;
    }

    /**
     * Validate password strength
     *
     * @param string $password Password.
     * @return bool|WP_Error
     */
    public static function validate_password_strength($password) {
        if (empty($password)) {
            return new WP_Error(
                'empty_password',
                __('Password is required.', 'wc-custom-register')
            );
        }

        // Check minimum length (WooCommerce uses 8 characters)
        if (strlen($password) < 8) {
            return new WP_Error(
                'password_too_short',
                __('Password must be at least 8 characters long.', 'wc-custom-register')
            );
        }

        // Check WooCommerce password requirements if available
        if (function_exists('wc_validate_password')) {
            $result = wc_validate_password($password);
            if (is_wp_error($result)) {
                return $result;
            }
        }

        return true;
    }

    /**
     * Validate password confirmation
     *
     * @param string $password Password.
     * @param string $confirm_password Confirm password.
     * @return bool|WP_Error
     */
    public static function validate_password_confirmation($password, $confirm_password) {
        if ($password !== $confirm_password) {
            return new WP_Error(
                'password_mismatch',
                __('Passwords do not match.', 'wc-custom-register')
            );
        }

        return true;
    }

    /**
     * Validate name field
     *
     * @param string $name Name value.
     * @param string $field_name Field label.
     * @return bool|WP_Error
     */
    public static function validate_name($name, $field_name = 'Name') {
        if (empty(trim($name))) {
            return new WP_Error(
                'empty_name',
                sprintf(__('%s is required.', 'wc-custom-register'), $field_name)
            );
        }

        if (strlen($name) < 2) {
            return new WP_Error(
                'name_too_short',
                sprintf(__('%s must be at least 2 characters.', 'wc-custom-register'), $field_name)
            );
        }

        if (strlen($name) > 50) {
            return new WP_Error(
                'name_too_long',
                sprintf(__('%s cannot exceed 50 characters.', 'wc-custom-register'), $field_name)
            );
        }

        // Check for valid characters (letters, spaces, hyphens, apostrophes)
        if (!preg_match("/^[\p{L}\s\-']+$/u", $name)) {
            return new WP_Error(
                'invalid_name',
                sprintf(__('%s contains invalid characters.', 'wc-custom-register'), $field_name)
            );
        }

        return true;
    }

    /**
     * Sanitize form data
     *
     * @param array $data Raw form data.
     * @return array Sanitized data
     */
    public static function sanitize_form_data($data) {
        $sanitized = array();

        if (isset($data['first_name'])) {
            $sanitized['first_name'] = sanitize_text_field($data['first_name']);
        }

        if (isset($data['last_name'])) {
            $sanitized['last_name'] = sanitize_text_field($data['last_name']);
        }

        if (isset($data['email'])) {
            $sanitized['email'] = sanitize_email($data['email']);
        }

        if (isset($data['password'])) {
            // Don't sanitize password
            $sanitized['password'] = $data['password'];
        }

        if (isset($data['confirm_password'])) {
            $sanitized['confirm_password'] = $data['confirm_password'];
        }

        if (isset($data['captcha_token'])) {
            $sanitized['captcha_token'] = sanitize_text_field($data['captcha_token']);
        }

        if (isset($data['marketing_consent'])) {
            $sanitized['marketing_consent'] = (bool) $data['marketing_consent'];
        }

        return $sanitized;
    }
}
