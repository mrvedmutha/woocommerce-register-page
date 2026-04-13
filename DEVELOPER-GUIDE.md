# WooCommerce Custom Register Page - Developer Guide

**For Theme Developers integrating this plugin into WP Rig (or any WordPress theme)**

---

## Quick Overview

This plugin provides a **REST API endpoint** for WooCommerce customer registration. Your theme handles the **form design and submission**, while the plugin handles **validation, customer creation, and security**.

### What You Build (Theme)
- ✅ Form design (HTML/CSS - your Figma design)
- ✅ Form submission logic (JavaScript/fetch)
- ✅ Error/success message display

### What Plugin Handles
- ✅ Form validation
- ✅ Customer creation
- ✅ Email duplicate checking
- ✅ Password validation
- ✅ CAPTCHA verification (if enabled)
- ✅ Redirect logic

---

## Table of Contents

1. [Prerequisites](#prerequisites)
2. [API Endpoint Reference](#api-endpoint-reference)
3. [Basic Implementation](#basic-implementation)
4. [Advanced Implementation](#advanced-implementation)
5. [Error Handling](#error-handling)
6. [CAPTCHA Integration](#captcha-integration)
7. [Testing Checklist](#testing-checklist)

---

## Prerequisites

- ✅ WordPress 6.0+
- ✅ WooCommerce 7.0+ (installed and active)
- ✅ This plugin installed and active
- ✅ Theme with REST API access enabled (default in WordPress)

---

## API Endpoint Reference

### Endpoint

```
POST /wp-json/wc-register/v1/signup
```

### Request Headers

```
Content-Type: application/json
X-WP-Nonce: [WordPress nonce]
```

### Request Body

```json
{
  "first_name": "string (required, 2-50 chars)",
  "last_name": "string (required, 2-50 chars)",
  "email": "string (required, valid email)",
  "password": "string (required, min 8 chars)",
  "confirm_password": "string (required, must match password)",
  "captcha_token": "string (optional, if CAPTCHA enabled)",
  "marketing_consent": "boolean (optional, default false)"
}
```

### Success Response (200)

```json
{
  "success": true,
  "message": "Account created successfully! Please log in with your credentials.",
  "customer_id": 123,
  "redirect_url": "https://example.com/my-account/"
}
```

### Error Responses

#### Email Already Exists (409)
```json
{
  "success": false,
  "code": "email_exists",
  "message": "An account is already registered with your email address. Please log in.",
  "data": { "status": 409 }
}
```

#### Password Mismatch (400)
```json
{
  "success": false,
  "code": "passwords_mismatch",
  "message": "Passwords do not match.",
  "data": { "status": 400 }
}
```

#### Invalid Email (400)
```json
{
  "success": false,
  "code": "rest_invalid_param",
  "message": "Invalid parameter: email",
  "data": { "status": 400 }
}
```

#### CAPTCHA Failed (400)
```json
{
  "success": false,
  "code": "captcha_invalid",
  "message": "Security verification failed. Please try again.",
  "data": { "status": 400 }
}
```

---

## Basic Implementation

### Step 1: Create a Page Template

In your WP Rig theme, create a new page template:

```php
<?php
/**
 * Template Name: Custom Signup Page
 */

// Check if user is already logged in
if (is_user_logged_in()) {
    wp_redirect(wc_get_page_permalink('myaccount'));
    exit;
}

get_header();
?>

<!-- Your Figma design goes here -->
<!-- See the HTML example below -->

<?php get_footer(); ?>
```

### Step 2: Create the Form (Based on Figma Design)

```html
<form id="wc-custom-signup-form" class="signup-form" method="post">
    <!-- WordPress nonce for REST API -->
    <?php wp_nonce_field('wp_rest', 'wc_signup_nonce'); ?>

    <div class="form-row">
        <div class="form-group">
            <label for="first_name">FIRST NAME</label>
            <input
                type="text"
                name="first_name"
                id="first_name"
                required
                minlength="2"
                maxlength="50"
                placeholder="First name"
            >
        </div>

        <div class="form-group">
            <label for="last_name">LAST NAME</label>
            <input
                type="text"
                name="last_name"
                id="last_name"
                required
                minlength="2"
                maxlength="50"
                placeholder="Last name"
            >
        </div>
    </div>

    <div class="form-group">
        <label for="email">EMAIL ADDRESS</label>
        <input
            type="email"
            name="email"
            id="email"
            required
            placeholder="your@email.com"
        >
    </div>

    <div class="form-group">
        <label for="password">PASSWORD</label>
        <input
            type="password"
            name="password"
            id="password"
            required
            minlength="8"
            placeholder="••••••••"
        >
        <small>Minimum 8 characters</small>
    </div>

    <div class="form-group">
        <label for="confirm_password">CONFIRM PASSWORD</label>
        <input
            type="password"
            name="confirm_password"
            id="confirm_password"
            required
            placeholder="••••••••"
        >
    </div>

    <div class="form-group checkbox-group">
        <label>
            <input
                type="checkbox"
                name="marketing_consent"
                value="1"
            >
            Sign me up to hear more from Eternal Labs.
        </label>
        <small>
            By checking this box, you agree to receive marketing emails.
            <a href="/privacy-policy/">Privacy Policy</a>
        </small>
    </div>

    <div class="form-group terms-group">
        <small>
            By clicking Create Account button I agree to
            <a href="/terms/">Terms & Conditions</a> and
            <a href="/privacy-policy/">Privacy Policy</a>.
        </small>
    </div>

    <button type="submit" class="btn-primary">
        CREATE ACCOUNT
    </button>

    <div class="form-footer">
        Already have an account? <a href="/my-account/">Sign in</a>
    </div>

    <!-- Error/Success Messages -->
    <div id="signup-messages" class="messages"></div>
</form>
```

### Step 3: Add JavaScript to Handle Form Submission

**Option A: Simple fetch (Recommended)**

```javascript
// In your theme's JS file
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('wc-custom-signup-form');
    if (!form) return;

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        // Get form data
        const formData = new FormData(form);
        const data = {
            first_name: formData.get('first_name'),
            last_name: formData.get('last_name'),
            email: formData.get('email'),
            password: formData.get('password'),
            confirm_password: formData.get('confirm_password'),
            marketing_consent: formData.has('marketing_consent')
        };

        // Get nonce from hidden field
        const nonce = document.querySelector('[name="wc_signup_nonce"]')?.value;

        // Show loading state
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Creating Account...';

        // Clear previous messages
        const messagesDiv = document.getElementById('signup-messages');
        messagesDiv.innerHTML = '';

        try {
            const response = await fetch('/wp-json/wc-register/v1/signup', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': nonce || ''
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                // Success - redirect to login
                messagesDiv.innerHTML = '<div class="message success">' + result.message + '</div>';
                setTimeout(() => {
                    window.location.href = result.redirect_url;
                }, 1500);
            } else {
                // Error - show message
                messagesDiv.innerHTML = '<div class="message error">' + result.message + '</div>';
            }
        } catch (error) {
            messagesDiv.innerHTML = '<div class="message error">An error occurred. Please try again.</div>';
            console.error('Signup error:', error);
        } finally {
            // Reset button
            submitBtn.disabled = false;
            submitBtn.textContent = originalBtnText;
        }
    });
});
```

**Option B: Using the plugin's helper**

```javascript
// The plugin enqueues wcCustomRegister globally
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('wc-custom-signup-form');
    if (!form) return;

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        data.marketing_consent = formData.has('marketing_consent');

        try {
            const result = await wcCustomRegister.api.submitSignup(data);

            if (result.success) {
                window.location.href = result.redirect_url;
            }
        } catch (error) {
            document.getElementById('signup-messages').innerHTML =
                '<div class="message error">' + error.message + '</div>';
        }
    });
});
```

### Step 4: Add CSS (Match Your Figma Design)

```css
/* Example - adjust to match your design */
.signup-form {
    max-width: 400px;
    margin: 0 auto;
    padding: 2rem;
}

.form-row {
    display: flex;
    gap: 1rem;
}

.form-row .form-group {
    flex: 1;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    font-size: 0.875rem;
    letter-spacing: 0.05em;
}

.form-group input[type="text"],
.form-group input[type="email"],
.form-group input[type="password"] {
    width: 100%;
    padding: 0.875rem 1rem;
    border: 1px solid #ddd;
    border-radius: 2px;
    background-color: #f5f5f5;
}

.form-group input:focus {
    outline: none;
    border-color: #021f1d;
}

.checkbox-group label {
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
}

.btn-primary {
    width: 100%;
    padding: 1rem;
    background-color: #021f1d;
    color: white;
    border: none;
    border-radius: 2px;
    cursor: pointer;
    font-weight: 500;
}

.btn-primary:hover {
    opacity: 0.9;
}

.btn-primary:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.form-footer {
    text-align: center;
    margin-top: 1.5rem;
    font-size: 0.875rem;
}

.messages .message {
    padding: 1rem;
    margin-top: 1rem;
    border-radius: 2px;
}

.messages .message.success {
    background-color: #d4edda;
    color: #155724;
}

.messages .message.error {
    background-color: #f8d7da;
    color: #721c24;
}
```

---

## Advanced Implementation

### Client-Side Validation Before Submit

```javascript
form.addEventListener('submit', async function(e) {
    e.preventDefault();

    // Client-side validation
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;

    if (password !== confirmPassword) {
        showErrorMessage('Passwords do not match');
        return;
    }

    if (password.length < 8) {
        showErrorMessage('Password must be at least 8 characters');
        return;
    }

    // Proceed with API call
    // ... (rest of the code)
});
```

### Password Toggle Visibility

```html
<div class="form-group password-group">
    <label for="password">PASSWORD</label>
    <div class="password-input-wrapper">
        <input
            type="password"
            name="password"
            id="password"
            required
            minlength="8"
        >
        <button type="button" class="toggle-password" data-target="password">
            <!-- Eye icon -->
        </button>
    </div>
</div>
```

```javascript
// Password toggle
document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', function() {
        const targetId = this.dataset.target;
        const input = document.getElementById(targetId);

        if (input.type === 'password') {
            input.type = 'text';
            this.textContent = '🙈'; // or change icon
        } else {
            input.type = 'password';
            this.textContent = '👁️'; // or change icon
        }
    });
});
```

---

## Error Handling

### Common Error Codes

| Code | Message | How to Handle |
|------|---------|---------------|
| `email_exists` | Email already registered | Show message with link to login page |
| `passwords_mismatch` | Passwords don't match | Highlight password fields |
| `rest_invalid_param` | Invalid input | Highlight the invalid field |
| `captcha_invalid` | CAPTCHA failed | Show error, maybe refresh CAPTCHA |

### Handling Specific Errors

```javascript
if (!result.success) {
    switch (result.code) {
        case 'email_exists':
            messagesDiv.innerHTML = `
                <div class="message error">
                    ${result.message}
                    <a href="/my-account/">Log in here</a>
                </div>
            `;
            break;

        case 'passwords_mismatch':
            messagesDiv.innerHTML = '<div class="message error">' + result.message + '</div>';
            document.getElementById('password').classList.add('error');
            document.getElementById('confirm_password').classList.add('error');
            break;

        default:
            messagesDiv.innerHTML = '<div class="message error">' + result.message + '</div>';
    }
}
```

---

## CAPTCHA Integration

### Check if CAPTCHA is Enabled

```javascript
const captchaConfig = wcCustomRegister?.captcha?.getFrontendConfig?.() || {
    enabled: false
};

if (captchaConfig.enabled) {
    // Initialize CAPTCHA widget
    // See below for examples
}
```

### Cloudflare Turnstile

```html
<div id="turnstile-container"></div>
<input type="hidden" name="captcha_token" id="captcha_token">
```

```javascript
if (captchaConfig.enabled && captchaConfig.provider === 'turnstile') {
    // Load Turnstile script
    const script = document.createElement('script');
    script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
    script.async = true;
    script.defer = true;
    document.head.appendChild(script);

    script.onload = function() {
        turnstile.render('#turnstile-container', {
            sitekey: captchaConfig.site_key,
            callback: function(token) {
                document.getElementById('captcha_token').value = token;
            }
        });
    };
}
```

### reCAPTCHA v3

```javascript
if (captchaConfig.enabled && captchaConfig.provider === 'recaptcha') {
    const script = document.createElement('script');
    script.src = 'https://www.google.com/recaptcha/api.js?render=' + captchaConfig.site_key;
    script.async = true;
    script.defer = true;
    document.head.appendChild(script);

    script.onload = function() {
        grecaptcha.ready(function() {
            grecaptcha.execute(captchaConfig.site_key, { action: 'signup' })
                .then(function(token) {
                    // Add token to form data before submit
                    document.getElementById('captcha_token').value = token;
                });
        });
    };
}
```

---

## Testing Checklist

### Functionality Testing

- [ ] Form renders correctly on the page
- [ ] All fields are present and styled per design
- [ ] Client-side validation works (HTML5 attributes)
- [ ] Form submission works (check browser Network tab)
- [ ] Success: Account created, redirects to login
- [ ] Error: Duplicate email shows appropriate message
- [ ] Error: Password mismatch shows appropriate message
- [ ] Error: Invalid email shows appropriate message
- [ ] Error: Short password shows appropriate message
- [ ] Loading state: Button disabled during submission
- [ ] Already logged in: Redirects to My Account page
- [ ] Marketing consent: Checkbox works correctly
- [ ] Terms & Conditions links work

### Cross-Browser Testing

- [ ] Chrome
- [ ] Firefox
- [ ] Safari
- [ ] Edge
- [ ] Mobile (iOS Safari)
- [ ] Mobile (Chrome Android)

### Responsive Testing

- [ ] Desktop (1920px+)
- [ ] Laptop (1024px-1366px)
- [ ] Tablet (768px-1023px)
- [ ] Mobile (320px-767px)

### Security Testing

- [ ] Form submission without nonce fails
- [ ] Invalid email format rejected
- [ ] Existing email rejected
- [ ] Short password rejected
- [ ] Passwords must match
- [ ] CAPTCHA fails with invalid token (if enabled)

---

## Quick Reference

### REST API Endpoint

```
POST /wp-json/wc-register/v1/signup
```

### Required Fields

- `first_name` (2-50 characters)
- `last_name` (2-50 characters)
- `email` (valid email, unique)
- `password` (min 8 characters)
- `confirm_password` (must match password)

### Optional Fields

- `captcha_token` (if CAPTCHA enabled)
- `marketing_consent` (boolean)

### Success Response

```json
{
  "success": true,
  "message": "...",
  "customer_id": 123,
  "redirect_url": "https://example.com/my-account/"
}
```

### Error Response Format

```json
{
  "success": false,
  "code": "error_code",
  "message": "Human readable error",
  "data": { "status": 400 }
}
```

---

## Support

- **Plugin Repository**: https://github.com/mrvedmutha/woocommerce-register-page
- **Issues**: https://github.com/mrvedmutha/woocommerce-register-page/issues

---

## Summary

1. **Build the form** in your theme (HTML/CSS per Figma design)
2. **Submit to API** using JavaScript fetch or the helper
3. **Handle response** (success = redirect, error = show message)
4. **Test thoroughly** using the checklist above

That's it! The plugin handles everything else.
