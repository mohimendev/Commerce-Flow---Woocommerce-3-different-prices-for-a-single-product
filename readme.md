# CommerceFlow

**CommerceFlow** is a custom WordPress/WooCommerce pricing system designed to provide multiple pricing paths for products, including regular/customer pricing, student pricing, student verification, and B2B pricing.

The plugin is built with a modular PHP architecture and integrates its frontend pricing selector with WooCommerce's Add to Cart flow.

> **Note:** This README documents the implementation and terminology supported by the CommerceFlow source shared for this project. Where the exact implementation of a module or shortcode was not included in the supplied source, this README does not invent behavior or shortcode names.

---

## Table of Contents

- [What CommerceFlow Does](#what-commerceflow-does)
- [Core Pricing Concept](#core-pricing-concept)
- [How the System Works](#how-the-system-works)
- [Architecture](#architecture)
- [Plugin File Structure](#plugin-file-structure)
- [Pricing Card System](#pricing-card-system)
- [Frontend JavaScript](#frontend-javascript)
- [Student Pricing System](#student-pricing-system)
- [Student Verification Flow](#student-verification-flow)
- [Student Application Data](#student-application-data)
- [Student Admin Panel](#student-admin-panel)
- [Student Application Statuses](#student-application-statuses)
- [Approve Student Flow](#approve-student-flow)
- [Reject Student Flow](#reject-student-flow)
- [Student ID Card Preview](#student-id-card-preview)
- [Approval Email System](#approval-email-system)
- [Password Setup Flow](#password-setup-flow)
- [Cart Integration](#cart-integration)
- [B2B System](#b2b-system)
- [Admin URLs](#admin-urls)
- [Hooks and Actions](#hooks-and-actions)
- [Meta Keys](#meta-keys)
- [Frontend CSS Classes](#frontend-css-classes)
- [Shortcodes](#shortcodes)
- [Security](#security)
- [Installation](#installation)
- [Configuration](#configuration)
- [Testing](#testing)
- [Troubleshooting](#troubleshooting)
- [Developer Extension Guide](#developer-extension-guide)
- [Future Improvements](#future-improvements)
- [License](#license)

---

## What CommerceFlow Does

CommerceFlow adds a custom pricing-selection layer to WooCommerce.

Instead of forcing every customer to use the same product price, the product interface can present different pricing options.

For example:

```text
Product
│
├── Regular Price
├── Student Price
└── B2B Price
```

The selected pricing type is stored in a hidden field and is then used by the pricing/cart logic.

The student pricing path has an additional eligibility check.

---

# Core Pricing Concept

The general architecture is:

```text
Customer
   │
   ▼
WooCommerce Product
   │
   ▼
CommerceFlow Price Cards
   │
   ├── Regular
   ├── Student
   └── B2B
   │
   ▼
Selected Price Type
   │
   ▼
CommerceFlow Validation
   │
   ├── Normal Customer
   │
   ├── Approved Student
   │
   └── B2B Customer
   │
   ▼
WooCommerce Cart
   │
   ▼
Checkout
```

For student pricing:

```text
Student selects Student Price
            │
            ▼
      Add to Cart
            │
            ▼
    Is student approved?
       /            \
     YES             NO
      │               │
      ▼               ▼
Continue         Stop submission
normally               │
                       ▼
             Redirect to verification
```

---

# How the System Works

CommerceFlow is divided into several responsibilities.

The main loader initializes:

```text
CF_Product_Fields
CF_Frontend
CF_Price_Selector
CF_Cart
CF_Student
CF_Student_Admin
CF_B2B
CF_B2B_Admin
```

This separation keeps the pricing system modular.

The high-level flow is:

```text
CF_Loader
    │
    ├── Product Fields
    ├── Frontend
    ├── Price Selector
    ├── Cart
    ├── Student
    ├── Student Admin
    ├── B2B
    └── B2B Admin
```

---

# Architecture

## `CF_Loader`

`CF_Loader` is the central bootstrap/loader class.

It uses a singleton-style instance:

```php
CF_Loader::instance();
```

The constructor loads all required CommerceFlow classes.

The loader includes:

```php
inc/class-product-fields.php
inc/class-frontend.php
inc/class-price-selector.php
inc/class-cart.php
inc/class-student.php
inc/class-student-admin.php
inc/class-b2b.php
inc/class-b2b-admin.php
```

Then it creates the corresponding objects.

---

# Plugin File Structure

The implementation follows a modular structure similar to:

```text
commerceflow/
│
├── commerceflow.php
│
├── inc/
│   ├── class-product-fields.php
│   ├── class-frontend.php
│   ├── class-price-selector.php
│   ├── class-cart.php
│   ├── class-student.php
│   ├── class-student-admin.php
│   ├── class-b2b.php
│   └── class-b2b-admin.php
│
├── assets/
│   ├── css/
│   └── js/
│
└── README.md
```

> Update the tree if the actual GitHub repository contains additional files or directories.

---

# Pricing Card System

The frontend pricing cards use:

```text
.cf-price-card
```

Each pricing card should identify its pricing type through:

```html
data-price-type="..."
```

For example:

```html
<div
    class="cf-price-card"
    data-price-type="student"
>
    Student Price
</div>
```

The important pricing types currently referenced by the frontend logic include:

```text
student
```

Other pricing types can be supported by the broader pricing/cart implementation.

---

## Active Pricing Card

When a customer clicks a price card:

1. Existing active cards are cleared.
2. The clicked card receives the `active` class.
3. Its radio input is checked.
4. Its `data-price-type` value is read.
5. The hidden pricing field is updated.

The active state is:

```css
.cf-price-card.active
```

---

# Frontend JavaScript

The pricing selector uses jQuery.

The basic structure is:

```javascript
jQuery(function ($) {
    // CommerceFlow frontend logic
});
```

## Price Card Click

The current implementation follows this flow:

```javascript
$('.cf-price-card').on('click', function () {

    $('.cf-price-card').removeClass('active');

    $(this).addClass('active');

    $(this)
        .find('input[type="radio"]')
        .prop('checked', true);

    var priceType = $(this).data('price-type');

    $('#cf_price_type').val(priceType);
});
```

This means the hidden field becomes the central frontend reference for the selected pricing type.

---

# Hidden Pricing Field

The JavaScript expects:

```html
<input
    type="hidden"
    id="cf_price_type"
    name="cf_price_type"
>
```

When the customer selects a card:

```text
Regular → cf_price_type = regular

Student → cf_price_type = student

B2B → cf_price_type = b2b
```

The exact supported values should remain consistent with the PHP pricing/cart implementation.

---

# Student Pricing System

Student pricing is not treated as an unrestricted discount.

The customer must first satisfy the student verification requirement.

The frontend checks the selected pricing type:

```javascript
var priceType = $('#cf_price_type').val();
```

Student validation only runs when:

```javascript
priceType === 'student'
```

If another pricing type is selected, the student verification logic does not block Add to Cart.

---

# Student Verification Flow

The complete frontend flow is:

```text
Customer opens product
        │
        ▼
Selects Student Price
        │
        ▼
#cf_price_type = student
        │
        ▼
Clicks Add to Cart
        │
        ▼
CommerceFlow checks CFStudentData
        │
        ├── Approved
        │      │
        │      ▼
        │   Continue
        │
        └── Not Approved
               │
               ▼
        Prevent Add to Cart
               │
               ▼
        Redirect to verification_url
```

The frontend expects the JavaScript object:

```javascript
CFStudentData
```

with values equivalent to:

```javascript
CFStudentData.is_approved
CFStudentData.verification_url
```

---

## Approved Student

If:

```javascript
CFStudentData.is_approved
```

is truthy, the normal WooCommerce form submission continues.

---

## Unapproved Student

If the customer selected student pricing and is not approved:

```javascript
e.preventDefault();
```

is triggered.

The customer is then redirected to:

```javascript
CFStudentData.verification_url
```

This prevents an unverified customer from directly purchasing through the student pricing route.

---

# Student Application Data

The student admin implementation reads the following user meta values:

| Meta Key | Purpose |
|---|---|
| `_cf_student_name` | Student name |
| `_cf_student_mobile` | Student mobile number |
| `_cf_student_institution` | Institution |
| `_cf_student_department` | Department |
| `_cf_student_id` | Student ID |
| `_cf_student_id_card` | Student ID card URL |

Student status is referenced through:

```php
CF_Student::STATUS_META
```

Approval-email state is referenced through:

```php
CF_Student::APPROVAL_EMAIL_SENT_META
```

The exact constant values should remain defined in:

```text
inc/class-student.php
```

---

# Student Admin Panel

CommerceFlow creates a WordPress admin menu:

```text
Student Applications
```

The menu uses:

```text
cf-student-applications
```

and requires:

```text
manage_woocommerce
```

capability.

---

## Admin Menu

The menu is registered using:

```php
add_menu_page(
    'Student Applications',
    'Student Applications',
    'manage_woocommerce',
    'cf-student-applications',
    array( $this, 'applications_page' ),
    'dashicons-id',
    56
);
```

---

# Student Application Tabs

The admin page supports three application states:

```text
Pending
Approved
Rejected
```

The tabs are controlled through:

```text
?status=pending
?status=approved
?status=rejected
```

Only these statuses are accepted:

```php
array(
    'pending',
    'approved',
    'rejected',
);
```

If an invalid status is provided, the system falls back to:

```text
pending
```

---

# Student Application Table

The admin table displays:

```text
Name
Email
Mobile
Institution
Department
Student ID
ID Card
Action
```

Example:

```text
┌────────┬──────────────┬────────┬─────────────┬────────────┬───────────┬─────────┬────────────┐
│ Name   │ Email        │ Mobile │ Institution │ Department │ Student ID│ ID Card │ Action     │
├────────┼──────────────┼────────┼─────────────┼────────────┼───────────┼─────────┼────────────┤
│ John   │ john@...     │ ...    │ University  │ CSE        │ 12345     │ View    │ Approve    │
│        │              │        │             │            │           │         │ Reject     │
└────────┴──────────────┴────────┴─────────────┴────────────┴───────────┴─────────┴────────────┘
```

---

# Student Application Statuses

The system recognizes:

## Pending

The application is waiting for administrator review.

Actions:

```text
Approve
Reject
```

## Approved

The student has been approved.

The approval process also changes the user's role to:

```text
student
```

## Rejected

The application has been rejected.

The supplied rejection implementation updates the status but does not change the user's WordPress role.

---

# Approve Student Flow

The approval endpoint is:

```text
admin_post_cf_approve_student
```

The flow is:

```text
Admin clicks Approve
        │
        ▼
Capability check
        │
        ▼
Validate user ID
        │
        ▼
Validate nonce
        │
        ▼
Load WP_User
        │
        ▼
Set role → student
        │
        ▼
Status → approved
        │
        ▼
Generate password reset key
        │
        ▼
Generate password setup URL
        │
        ▼
Send approval email
        │
        ▼
Redirect to Approved tab
```

---

## Role Change

The approval process changes the role:

```php
$user->set_role( 'student' );
```

This is important because the approved account becomes a WordPress `student` user.

---

# Reject Student Flow

The rejection endpoint is:

```text
admin_post_cf_reject_student
```

The flow is:

```text
Admin clicks Reject
        │
        ▼
Capability check
        │
        ▼
Validate user ID
        │
        ▼
Validate nonce
        │
        ▼
Status → rejected
        │
        ▼
Redirect to Rejected tab
```

The current implementation does not explicitly change the user's role during rejection.

---

# Student ID Card Preview

The admin panel includes a:

```text
View ID Card
```

button when an ID card URL exists.

The preview endpoint is:

```text
admin_post_cf_view_student_id_card
```

The stored value is:

```text
_cf_student_id_card
```

---

## ID Card Security Checks

The preview process validates:

1. Administrator capability.
2. User ID.
3. Nonce.
4. File URL.
5. File host.
6. HTTP response.
7. File body.
8. File extension.

The URL must belong to the same host as:

```php
home_url()
```

This prevents arbitrary external URLs from being proxied through the preview endpoint.

---

## Supported ID Card Types

The implementation supports:

```text
.jpg
.jpeg
.png
.webp
.gif
.pdf
```

Mapped MIME types include:

```text
image/jpeg
image/png
image/webp
image/gif
application/pdf
```

The browser receives the file using:

```text
Content-Disposition: inline
```

so supported images and PDFs can be opened directly in the browser.

---

# Approval Email System

After approval, CommerceFlow sends an email to the student's WordPress email address.

The email contains:

- Student name
- Approval confirmation
- Student account information
- Username/email
- Password setup button
- Login instructions
- System Palace signature

The email is sent using:

```php
wp_mail()
```

---

## Email Sender

The current implementation uses:

```text
System Palace <contact@systempalace.com>
```

and:

```text
Reply-To: contact@systempalace.com
```

The content type is:

```text
text/html; charset=UTF-8
```

---

# Password Setup Flow

CommerceFlow does not generate and email a plain-text password.

Instead, it generates a WordPress password-reset key:

```php
get_password_reset_key( $user );
```

The system then builds a password setup URL.

Conceptually:

```text
Student approved
       │
       ▼
Generate reset key
       │
       ▼
Build secure reset URL
       │
       ▼
Send email
       │
       ▼
Student clicks Set Your Password
       │
       ▼
WordPress password reset
       │
       ▼
Student can log in
```

This is safer than sending a generated password through email.

---

# Approval Email Tracking

When the email is successfully sent, CommerceFlow stores:

```php
CF_Student::APPROVAL_EMAIL_SENT_META
```

with:

```text
1
```

Email success/failure is also logged using:

```php
error_log()
```

This can be useful for debugging server-side email delivery.

---

# Cart Integration

The cart layer is initialized through:

```text
CF_Cart
```

The overall architecture is:

```text
Frontend Price Selector
        │
        ▼
Selected Price Type
        │
        ▼
CF_Cart
        │
        ▼
WooCommerce Cart
        │
        ▼
Checkout
```

The exact hooks and price calculation rules belong to:

```text
inc/class-cart.php
```

Those rules should remain the single source of truth for final cart pricing.

---

# B2B System

CommerceFlow also loads:

```text
CF_B2B
CF_B2B_Admin
```

The architecture therefore supports a separate B2B pricing path.

```text
Customer
   │
   ├── Regular
   ├── Student
   └── B2B
```

The exact B2B pricing rules, eligibility logic, admin fields, and frontend behavior must be documented from:

```text
inc/class-b2b.php
inc/class-b2b-admin.php
```

if those files are not included in the current source snapshot.

This README intentionally does not invent B2B behavior that was not present in the supplied source.

---

# Admin URLs

Main Student Applications page:

```text
/wp-admin/admin.php?page=cf-student-applications
```

Pending:

```text
/wp-admin/admin.php?page=cf-student-applications&status=pending
```

Approved:

```text
/wp-admin/admin.php?page=cf-student-applications&status=approved
```

Rejected:

```text
/wp-admin/admin.php?page=cf-student-applications&status=rejected
```

---

# Hooks and Actions

The Student Admin module registers the following actions.

## Admin Menu

```php
admin_menu
```

Callback:

```php
CF_Student_Admin::admin_menu
```

## Approve Student

```text
admin_post_cf_approve_student
```

Callback:

```php
CF_Student_Admin::approve_student
```

## Reject Student

```text
admin_post_cf_reject_student
```

Callback:

```php
CF_Student_Admin::reject_student
```

## View Student ID Card

```text
admin_post_cf_view_student_id_card
```

Callback:

```php
CF_Student_Admin::view_student_id_card
```

---

# Meta Keys

The currently referenced student meta fields are:

```text
_cf_student_name
_cf_student_mobile
_cf_student_institution
_cf_student_department
_cf_student_id
_cf_student_id_card
```

The following are accessed through constants:

```php
CF_Student::STATUS_META
CF_Student::APPROVAL_EMAIL_SENT_META
```

Keep these constants centralized in:

```text
inc/class-student.php
```

rather than duplicating their actual values throughout the plugin.

---

# Frontend CSS Classes

The main pricing-card class is:

```text
.cf-price-card
```

Active state:

```text
.cf-price-card.active
```

Student/admin action button classes used in the current UI customization can be kept separate from the pricing-card system.

For example:

```text
.cf-student-action-btn
.cf-approve-btn
.cf-reject-btn
```

These are presentation classes and should not be mixed with the pricing business logic.

---

# Shortcodes

## Important

The supplied source used to prepare this documentation does **not** contain the actual `add_shortcode()` declarations.

Therefore, this README does **not** invent a shortcode such as:

```text
[commerceflow]
```

or:

```text
[student_verification]
```

unless that shortcode actually exists in the plugin source.

### How to document the real shortcodes

Search the repository for:

```php
add_shortcode(
```

For every result, document it in this section.

Example format:

```markdown
## `[actual_shortcode]`

Description:

Explain what the shortcode renders and where it should be placed.

### Usage

```text
[actual_shortcode]
```

### Attributes

| Attribute | Required | Description |
|---|---|---|
| example | No | Example attribute |
```

If the plugin does not use shortcodes, this section should instead state that the plugin integrates through WooCommerce/WordPress hooks.

---

# Security

CommerceFlow uses several WordPress security practices.

## Capability Checks

Administrative operations require:

```text
manage_woocommerce
```

This prevents unauthorized users from accessing the Student Applications management functionality.

---

## Nonces

Approval uses a user-specific nonce:

```php
cf_approve_student_{$user_id}
```

Rejection:

```php
cf_reject_student_{$user_id}
```

ID card preview:

```php
cf_view_student_id_card_{$user_id}
```

The handlers validate these using:

```php
check_admin_referer()
```

---

## Input Sanitization

Status input is sanitized using:

```php
sanitize_text_field(
    wp_unslash( $_GET['status'] )
);
```

User IDs are normalized using:

```php
absint()
```

---

## Output Escaping

The admin interface uses WordPress escaping functions including:

```php
esc_html()
esc_url()
esc_url_raw()
```

---

## File Source Validation

Student ID card previews only accept URLs from the same host as the current WordPress site.

The implementation compares:

```php
wp_parse_url(
    $file_url,
    PHP_URL_HOST
);
```

against:

```php
wp_parse_url(
    home_url(),
    PHP_URL_HOST
);
```

---

# Installation

## Requirements

CommerceFlow requires:

- WordPress
- WooCommerce
- PHP version compatible with the installed WordPress/WooCommerce version
- A working WordPress email delivery configuration for approval emails

---

## Installation Steps

### 1. Upload Plugin

Upload the CommerceFlow directory into:

```text
/wp-content/plugins/
```

### 2. Activate

Go to:

```text
WordPress Admin
→ Plugins
→ Installed Plugins
```

Activate CommerceFlow.

### 3. Confirm WooCommerce

Make sure WooCommerce is active.

### 4. Confirm Student Role

Make sure the WordPress role:

```text
student
```

exists.

### 5. Configure Product Pricing

Configure the CommerceFlow pricing interface and ensure pricing cards use the correct:

```text
data-price-type
```

values.

### 6. Configure Student Verification

Ensure the frontend receives the required:

```javascript
CFStudentData
```

data.

At minimum, the student pricing JavaScript expects:

```javascript
CFStudentData.is_approved
CFStudentData.verification_url
```

### 7. Test

Test:

```text
Regular pricing
Student pricing
Student application
Admin approval
Admin rejection
ID card preview
Approval email
Password setup
Cart
Checkout
```

---

# Configuration

A typical CommerceFlow setup should follow this model:

```text
WooCommerce
    │
    ▼
CommerceFlow
    │
    ├── Product Fields
    ├── Price Selector
    ├── Student Verification
    ├── Cart Pricing
    └── B2B
```

Before production deployment, confirm that the frontend price selector and backend cart calculation use exactly the same pricing-type identifiers.

For example:

```text
student
```

must not accidentally become:

```text
Student
student-price
student_price
```

unless the backend explicitly expects those values.

---

# Testing

Use the following checklist before pushing a release to GitHub.

## Plugin

- [ ] Plugin activates successfully
- [ ] No PHP fatal errors
- [ ] WooCommerce is active
- [ ] All required classes load

## Pricing Cards

- [ ] Pricing cards appear
- [ ] Clicking a card adds `active`
- [ ] Previous active card is removed
- [ ] Radio input is checked
- [ ] `#cf_price_type` updates correctly

## Student Pricing

- [ ] Student price can be selected
- [ ] Unapproved student cannot directly Add to Cart
- [ ] Unapproved student is redirected to verification
- [ ] Approved student can continue
- [ ] Regular pricing is not blocked by student verification

## Student Admin

- [ ] Student Applications menu appears
- [ ] Pending tab works
- [ ] Approved tab works
- [ ] Rejected tab works
- [ ] Student information displays correctly
- [ ] ID card button works
- [ ] Approve works
- [ ] Reject works

## Approval

- [ ] User role becomes `student`
- [ ] Status becomes `approved`
- [ ] Password reset key is generated
- [ ] Approval email is sent
- [ ] Password setup link works
- [ ] Email success state is recorded

## Rejection

- [ ] Nonce is checked
- [ ] Status becomes `rejected`
- [ ] User is redirected correctly

## Security

- [ ] Unauthorized admin actions are blocked
- [ ] Nonces are validated
- [ ] User IDs are sanitized
- [ ] URLs are validated
- [ ] ID card host validation works
- [ ] Unsupported file extensions are rejected

---

# Troubleshooting

## Student Pricing Always Redirects

Check:

```javascript
CFStudentData.is_approved
```

Also inspect:

```javascript
CFStudentData.verification_url
```

Then verify the selected card:

```html
data-price-type="student"
```

and:

```text
#cf_price_type
```

---

## Student Pricing Does Not Trigger Verification

Inspect the hidden field:

```html
#cf_price_type
```

It must contain:

```text
student
```

when the student card is selected.

Also check the browser console for JavaScript errors.

---

## Pricing Card Does Not Become Active

Check that the card uses:

```text
.cf-price-card
```

and that jQuery is loaded.

Expected behavior:

```text
click
 ↓
remove active from all
 ↓
add active to clicked card
```

---

## Approval Button Does Not Work

Check:

```text
manage_woocommerce
```

Then check:

- user ID
- nonce
- user existence
- `student` role
- `CF_Student::STATUS_META`

---

## Approval Email Is Not Received

Check:

- WordPress `wp_mail()`
- SMTP configuration
- Brevo/Sendinblue or mail provider configuration
- sender address
- spam/junk folder
- server mail logs
- WordPress error logs

The implementation logs success/failure through:

```php
error_log()
```

---

## ID Card Does Not Open

Check:

```text
_cf_student_id_card
```

Then verify:

- URL is valid
- URL host matches site host
- file is reachable
- server returns HTTP 200
- file is not empty
- extension is supported

---

# Developer Extension Guide

## Adding a New Pricing Type

A new pricing type should follow the same architecture:

```text
New Price Card
      │
      ▼
data-price-type="new_type"
      │
      ▼
#cf_price_type
      │
      ▼
Backend Pricing Logic
      │
      ▼
CF_Cart
      │
      ▼
WooCommerce Cart
```

The pricing identifier must be consistent across:

```text
HTML
JavaScript
PHP
Cart
Checkout
```

---

## Adding a New Restricted Customer Group

For example:

```text
Staff
```

the recommended flow is:

```text
Staff Price
     │
     ▼
Check staff eligibility
     │
     ├── Approved → Continue
     │
     └── Not approved → Verification
```

Do not rely only on frontend JavaScript for authorization.

Frontend checks should improve UX, while backend validation should remain authoritative.

---

# Development Naming Convention

The existing project uses:

### PHP Classes

```text
CF_
```

Example:

```text
CF_Student
CF_Student_Admin
CF_Cart
```

### Frontend Classes

```text
cf-
```

Example:

```text
cf-price-card
cf-student-action-btn
cf-approve-btn
cf-reject-btn
```

### Student Meta

```text
_cf_student_
```

This naming convention should be maintained for future modules.

---

# Recommended GitHub Workflow

For development:

```text
Local Development
       │
       ▼
Test WooCommerce
       │
       ▼
Test Student Flow
       │
       ▼
Test B2B Flow
       │
       ▼
Check PHP Errors
       │
       ▼
Check Browser Console
       │
       ▼
Commit
       │
       ▼
Push to GitHub
```

Recommended commit examples:

```text
feat: add student pricing verification
fix: improve student admin actions
fix: prevent unapproved student cart submission
feat: add student approval email
fix: secure ID card preview
docs: update CommerceFlow README
```

---

# Future Improvements

Potential improvements for future CommerceFlow versions include:

- Student application search
- Pagination for applications
- Bulk approve/reject
- Resend approval email
- Student application notes
- Verification expiry dates
- ID card expiry dates
- Student dashboard
- Dedicated verification page
- B2B customer groups
- B2B account approval
- Product/category-based pricing rules
- Pricing-rule settings page
- Email template management
- AJAX price updates
- WooCommerce Blocks compatibility
- REST API integration
- WP-CLI commands
- Automated PHPUnit tests
- Automated integration tests
- Translation/i18n support
- Complete developer API documentation

---

# License

Add the project's actual license here before publishing the repository.

Do not claim a license that has not been intentionally assigned to CommerceFlow.

---

# Documentation Scope

This README is based on the CommerceFlow source and implementation details supplied for this project.

The following areas should be verified against the final repository before treating this document as a complete API reference:

```text
inc/class-product-fields.php
inc/class-frontend.php
inc/class-price-selector.php
inc/class-cart.php
inc/class-student.php
inc/class-b2b.php
inc/class-b2b-admin.php
```

In particular, the exact:

- shortcode names
- B2B rules
- cart hooks
- price calculation hooks
- product field definitions
- frontend localization implementation

should be documented directly from those source files if they contain functionality not included in the supplied code.

---

## CommerceFlow at a Glance

```text
                     COMMERCEFLOW
                          │
            ┌─────────────┼─────────────┐
            │             │             │
        REGULAR       STUDENT          B2B
            │             │             │
            │       Verification       │
            │             │             │
            │       ┌─────┴─────┐       │
            │       │           │       │
            │    Approved    Not Approved
            │       │           │
            │       │       Verification
            │       │           │
            └───────┴───────────┴───────┐
                                        │
                                        ▼
                              WooCommerce Cart
                                        │
                                        ▼
                                    Checkout
```

**CommerceFlow** keeps customer pricing selection, student verification, administrative approval, and WooCommerce cart processing separated into dedicated modules so the pricing system can be extended without rewriting the entire plugin.
