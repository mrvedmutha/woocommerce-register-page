/**
 * WooCommerce Custom Register - Frontend JavaScript
 *
 * Helper functions for theme integration
 *
 * @package WC_Custom_Register
 */

'use strict';

window.wcCustomRegister = window.wcCustomRegister || {};

/**
 * Main API Handler
 */
wcCustomRegister.api = {

    /**
     * API base URL
     */
    baseUrl: typeof wcCustomRegister.apiUrl !== 'undefined' ? wcCustomRegister.apiUrl : '/wp-json/wc-register/v1',

    /**
     * Nonce for requests
     */
    nonce: typeof wcCustomRegister.nonce !== 'undefined' ? wcCustomRegister.nonce : '',

    /**
     * Submit registration form
     *
     * @param {Object} formData - Form data
     * @param {string} formData.first_name - First name
     * @param {string} formData.last_name - Last name
     * @param {string} formData.email - Email address
     * @param {string} formData.password - Password
     * @param {string} formData.confirm_password - Confirm password
     * @param {string} [formData.captcha_token] - CAPTCHA token (if enabled)
     * @param {boolean} [formData.marketing_consent] - Marketing consent checkbox
     * @returns {Promise}
     */
    submitSignup: function(formData) {
        const self = this;

        return new Promise(function(resolve, reject) {
            fetch(self.baseUrl + '/signup', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': self.nonce
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    resolve(data);
                } else {
                    reject(data);
                }
            })
            .catch(error => {
                reject({
                    success: false,
                    message: typeof wcCustomRegister.strings !== 'undefined' && wcCustomRegister.strings.errorGeneric
                        ? wcCustomRegister.strings.errorGeneric
                        : 'An error occurred. Please try again.',
                    error: error
                });
            });
        });
    }
};

/**
 * CAPTCHA Handler
 */
wcCustomRegister.captcha = {

    /**
     * Initialize CAPTCHA widget
     *
     * @param {Object} config - CAPTCHA configuration
     * @param {string} config.provider - 'turnstile' or 'recaptcha'
     * @param {string} config.site_key - Site key
     * @param {string} config.element_id - Element ID to render widget
     * @param {Function} callback - Callback function with token
     */
    init: function(config, callback) {
        if (!config.enabled || !config.site_key) {
            console.warn('WC Custom Register: CAPTCHA not configured');
            return;
        }

        if (config.provider === 'turnstile') {
            this.initTurnstile(config, callback);
        } else if (config.provider === 'recaptcha') {
            this.initRecaptcha(config, callback);
        }
    },

    /**
     * Initialize Cloudflare Turnstile
     */
    initTurnstile: function(config, callback) {
        // Load Turnstile script if not already loaded
        if (typeof turnstile === 'undefined') {
            const script = document.createElement('script');
            script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
            script.async = true;
            script.defer = true;
            document.head.appendChild(script);

            script.onload = function() {
                wcCustomRegister.captcha.renderTurnstile(config, callback);
            };
        } else {
            this.renderTurnstile(config, callback);
        }
    },

    /**
     * Render Turnstile widget
     */
    renderTurnstile: function(config, callback) {
        const element = document.getElementById(config.element_id);
        if (!element || typeof turnstile === 'undefined') {
            return;
        }

        turnstile.render(element, {
            sitekey: config.site_key,
            callback: function(token) {
                if (typeof callback === 'function') {
                    callback(token);
                }
            }
        });
    },

    /**
     * Initialize reCAPTCHA
     */
    initRecaptcha: function(config, callback) {
        // Load reCAPTCHA script if not already loaded
        if (typeof grecaptcha === 'undefined') {
            const script = document.createElement('script');
            script.src = 'https://www.google.com/recaptcha/api.js?render=' + config.site_key;
            script.async = true;
            script.defer = true;
            document.head.appendChild(script);

            script.onload = function() {
                wcCustomRegister.captcha.executeRecaptcha(config, callback);
            };
        } else {
            this.executeRecaptcha(config, callback);
        }
    },

    /**
     * Execute reCAPTCHA v3
     */
    executeRecaptcha: function(config, callback) {
        if (typeof grecaptcha === 'undefined') {
            return;
        }

        grecaptcha.ready(function() {
            grecaptcha.execute(config.site_key, { action: 'signup' })
                .then(function(token) {
                    if (typeof callback === 'function') {
                        callback(token);
                    }
                });
        });
    }
};

/**
 * Form Handler Helper
 */
wcCustomRegister.form = {

    /**
     * Handle form submission with CAPTCHA support
     *
     * @param {HTMLFormElement} form - Form element
     * @param {Object} captchaConfig - CAPTCHA configuration
     * @param {Function} onSuccess - Success callback
     * @param {Function} onError - Error callback
     */
    handleSubmit: function(form, captchaConfig, onSuccess, onError) {
        const self = this;

        form.addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = self.getFormData(form);
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn ? submitBtn.textContent : '';

            // Disable submit button
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Creating Account...';
            }

            // Handle CAPTCHA
            if (captchaConfig && captchaConfig.enabled) {
                if (captchaConfig.provider === 'turnstile' && typeof turnstile !== 'undefined') {
                    // Turnstile token already captured by widget
                    // Token is in a hidden input or via callback
                    const turnstileResponse = form.querySelector('[name="cf-turnstile-response"]');
                    if (turnstileResponse) {
                        formData.captcha_token = turnstileResponse.value;
                    }
                }
                // reCAPTCHA token is handled via executeRecaptcha callback
            }

            // Submit to API
            wcCustomRegister.api.submitSignup(formData)
                .then(function(response) {
                    if (typeof onSuccess === 'function') {
                        onSuccess(response);
                    } else {
                        // Default success behavior
                        wcCustomRegister.form.showSuccess(response, form);
                    }
                })
                .catch(function(error) {
                    if (typeof onError === 'function') {
                        onError(error);
                    } else {
                        // Default error behavior
                        wcCustomRegister.form.showError(error, form);
                    }
                })
                .finally(function() {
                    // Re-enable submit button
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalBtnText;
                    }
                });
        });
    },

    /**
     * Get form data as object
     */
    getFormData: function(form) {
        const formData = new FormData(form);
        const data = {};

        for (let [key, value] of formData.entries()) {
            // Handle checkboxes
            if (form.querySelector('[name="' + key + '"][type="checkbox"]')) {
                data[key] = true;
            } else {
                data[key] = value;
            }
        }

        // Unchecked checkboxes need special handling
        form.querySelectorAll('input[type="checkbox"]:not(:checked)').forEach(function(checkbox) {
            if (!data.hasOwnProperty(checkbox.name)) {
                data[checkbox.name] = false;
            }
        });

        return data;
    },

    /**
     * Show success message and redirect
     */
    showSuccess: function(response, form) {
        const message = response.message || (typeof wcCustomRegister.strings !== 'undefined' ? wcCustomRegister.strings.successMessage : 'Success!');
        const redirectUrl = response.redirect_url || window.location.href;

        // Show success message
        wcCustomRegister.form.showMessage(message, 'success', form);

        // Redirect after delay
        setTimeout(function() {
            window.location.href = redirectUrl;
        }, 1500);
    },

    /**
     * Show error message
     */
    showError: function(error, form) {
        const message = error.message || error.code || 'An error occurred. Please try again.';
        wcCustomRegister.form.showMessage(message, 'error', form);
    },

    /**
     * Show message on form
     */
    showMessage: function(message, type, form) {
        // Remove existing messages
        const existing = form.querySelector('.wc-register-message');
        if (existing) {
            existing.remove();
        }

        // Create message element
        const messageEl = document.createElement('div');
        messageEl.className = 'wc-register-message wc-register-message--' + type;
        messageEl.textContent = message;

        // Insert before form
        form.parentNode.insertBefore(messageEl, form);

        // Auto-remove success messages
        if (type === 'success') {
            setTimeout(function() {
                if (messageEl.parentNode) {
                    messageEl.remove();
                }
            }, 5000);
        }
    }
};

// Log that the script is loaded
console.log('WC Custom Register: Frontend script loaded');
