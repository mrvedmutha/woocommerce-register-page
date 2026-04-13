=== WooCommerce Custom Register Page ===
Contributors: mrvedmutha
Tags: woocommerce, signup, registration, rest-api, customers
Requires at least: 6.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.txt

Custom WooCommerce customer registration via REST API. Designed for WP Rig themes with full design control.

== Description ==

This plugin provides a REST API endpoint for WooCommerce customer registration, allowing themes to have complete control over the signup form design while the plugin handles all backend logic, validation, and security.

= Features =

* REST API endpoint for customer registration
* Full form validation (email, password strength, name fields)
* Password confirmation matching
* Duplicate email checking
* Marketing consent field support
* CAPTCHA/Cloudflare Turnstile support (optional)
* Automatic username generation from email
* Customer role assignment
* Redirects to WooCommerce My Account page after signup
* Developer-friendly for theme integration

= Ideal For =

* Custom theme development (WP Rig, Block themes, etc.)
* Headless WordPress setups
* Projects requiring complete design control over signup forms
* API-driven implementations

== Installation ==

= Automatic Installation =

1. Log in to your WordPress admin panel
2. Navigate to Plugins > Add New
3. Search for "WooCommerce Custom Register Page"
4. Click "Install Now"
5. Activate the plugin

= Manual Installation =

1. Download the plugin zip file
2. Upload to `/wp-content/plugins/` directory
3. Activate the plugin through the "Plugins" menu in WordPress
4. No configuration required!

== Usage ==

= Basic Setup =

1. Install and activate the plugin
2. Install and activate WooCommerce
3. Create a custom page template in your theme
4. Build your signup form design (complete freedom!)
5. Submit form data to the REST API endpoint

= REST API Endpoint =

**Endpoint:** `POST /wp-json/wc-register/v1/signup`

**Request Body:**
```json
{
    "first_name": "John",
    "last_name": "Doe",
    "email": "john@example.com",
    "password": "SecurePass123",
    "confirm_password": "SecurePass123",
    "captcha_token": "optional-captcha-token",
    "marketing_consent": true
}
```

**Success Response (200):**
```json
{
    "success": true,
    "message": "Account created successfully! Please log in with your credentials.",
    "customer_id": 123,
    "redirect_url": "https://example.com/my-account/"
}
```

**Error Response (400):**
```json
{
    "success": false,
    "code": "email_exists",
    "message": "An account is already registered with your email address. Please log in.",
    "data": { "status": 409 }
}
```

= Theme Integration Example =

= PHP (Traditional Form): =

```php
<?php
// In your custom page template
?>

<form id="wc-custom-signup-form" method="post">
    <?php wp_nonce_field('wp_rest'); ?>

    <div class="form-group">
        <label for="first_name">First Name</label>
        <input type="text" name="first_name" id="first_name" required>
    </div>

    <div class="form-group">
        <label for="last_name">Last Name</label>
        <input type="text" name="last_name" id="last_name" required>
    </div>

    <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" name="email" id="email" required>
    </div>

    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" name="password" id="password" required minlength="8">
    </div>

    <div class="form-group">
        <label for="confirm_password">Confirm Password</label>
        <input type="password" name="confirm_password" id="confirm_password" required>
    </div>

    <div class="form-group">
        <label>
            <input type="checkbox" name="marketing_consent" value="1">
            Sign me up for marketing emails
        </label>
    </div>

    <button type="submit">Create Account</button>

    <div id="wc-register-messages"></div>
</form>

<script>
document.getElementById('wc-custom-signup-form').addEventListener('submit', async (e) => {
    e.preventDefault();

    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());
    data.marketing_consent = formData.has('marketing_consent');

    try {
        const response = await fetch('<?php echo rest_url('wc-register/v1/signup'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            window.location.href = result.redirect_url;
        } else {
            document.getElementById('wc-register-messages').innerHTML =
                '<div class="error">' + result.message + '</div>';
        }
    } catch (error) {
        document.getElementById('wc-register-messages').innerHTML =
            '<div class="error">An error occurred. Please try again.</div>';
    }
});
</script>
```

= JavaScript (Using Plugin Helper): =

```javascript
// Use the built-in form handler
const form = document.getElementById('signup-form');
const captchaConfig = wcCustomRegister.captcha.getFrontendConfig();

wcCustomRegister.form.handleSubmit(
    form,
    captchaConfig,
    function(response) {
        // Success
        console.log('Account created!', response);
    },
    function(error) {
        // Error
        console.error('Registration failed', error);
    }
);
```

= CAPTCHA/Turnstile Setup (Optional) =

To enable bot protection, add the following to your `wp-config.php`:

```php
// For Cloudflare Turnstile
define('WC_REGISTER_CAPTCHA_PROVIDER', 'turnstile');
define('WC_REGISTER_CAPTCHA_SITE_KEY', 'your-turnstile-site-key');
define('WC_REGISTER_CAPTCHA_SECRET_KEY', 'your-turnstile-secret-key');

// OR for reCAPTCHA v3
define('WC_REGISTER_CAPTCHA_PROVIDER', 'recaptcha');
define('WC_REGISTER_CAPTCHA_SITE_KEY', 'your-recaptcha-site-key');
define('WC_REGISTER_CAPTCHA_SECRET_KEY', 'your-recaptcha-secret-key');
```

= Frontend CAPTCHA Widget: =

```php
<!-- In your form template -->
<div id="wc-captcha-container"></div>

<script>
// Initialize CAPTCHA widget
const config = wcCustomRegister.captcha.getFrontendConfig();

if (config.enabled) {
    wcCustomRegister.captcha.init({
        provider: config.provider,
        site_key: config.site_key,
        element_id: 'wc-captcha-container'
    }, function(token) {
        // Store token for form submission
        document.getElementById('captcha_token').value = token;
    });
}
</script>
```

= Validation Rules =

| Field | Rules |
|-------|-------|
| first_name | Required, 2-50 characters, letters/spaces/hyphens only |
| last_name | Required, 2-50 characters, letters/spaces/hyphens only |
| email | Required, valid email format, must be unique |
| password | Required, minimum 8 characters, WooCommerce strength rules |
| confirm_password | Required, must match password |
| marketing_consent | Optional, boolean |

= Error Codes =

| Code | Description |
|------|-------------|
| `empty_email` | Email is required |
| `invalid_email` | Invalid email format |
| `email_exists` | Email already registered |
| `password_too_short` | Password less than 8 characters |
| `password_mismatch` | Passwords don't match |
| `captcha_missing` | CAPTCHA token missing (when enabled) |
| `captcha_invalid` | CAPTCHA verification failed |

= Hooks =

= Actions: =

* `wc_custom_register_after_signup` - Fires after successful registration
    * Parameters: `$customer_id` (int), `$params` (array)

```php
add_action('wc_custom_register_after_signup', function($customer_id, $params) {
    // Do something after registration
    // Example: Send custom welcome email
    wp_mail(
        $params['email'],
        'Welcome!',
        'Thanks for joining!'
    );
}, 10, 2);
```

= Changelog ==

= 1.0.0 =
* Initial release
* REST API endpoint for customer registration
* Form validation
* CAPTCHA/Cloudflare Turnstile support
* Marketing consent field
* Redirect to login after signup

== Upgrade Notice ==

== Screenshots ==

== Frequently Asked Questions ==

= Does this work with any theme? =

Yes! This plugin is theme-agnostic. Any theme can integrate with the REST API endpoint. It's specifically designed for custom themes like WP Rig.

= Does this replace WooCommerce's default registration? =

No, this provides an additional registration method via REST API. WooCommerce's default registration still works. To disable it, uncheck "Allow customers to create an account on the "My Account" page" in WooCommerce Settings.

= Is email verification included? =

Not in this version. Users can log in immediately after registration. Email verification can be added in future versions or handled separately.

= Can I customize the validation rules? =

Yes! Use the `wc_custom_register_after_signup` action or modify the validation filters. The validation classes in `/includes/class-validation.php` can be extended.

= Where do users go after signup? =

By default, users are redirected to the WooCommerce My Account (`/my-account/`) login page. You can change this by modifying the success handler in your theme.

== Reviews ==

== Support ==

* GitHub Issues: https://github.com/mrvedmutha/woocommerce-register-page/issues

== Credits ==

* Built for WooCommerce
* Designed for WP Rig themes

== License ==

GPLv2 or later
