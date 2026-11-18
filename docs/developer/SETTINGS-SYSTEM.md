# Settings, Capabilities, Messages and Tasks

Where configuration lives, how it is read, and the other `db/` registrations.

## 1. Reading configuration

All configuration is in `config_plugins` under component `local_learncommerce` and is read through one method:

```php
store::config(string $name, $default = '')   // get_config() with a default for unset values
```

Typed helpers wrap the common ones: `store::get_name()`, `get_currency()`, `get_payment_account_id()`, `offline_enabled()`, `guest_checkout_enabled()`, `get_accent_color()`, `get_logo_url()`, `pro_installed()`. Use them instead of reading keys directly, so defaults and hooks apply in one place.

`store::get_tax_settings()` is **not** a config-backed getter: it hardcodes `enabled => false, rate => 0.0` (no tax). `get_tax_settings_for($userid, $currency)` dispatches the `tax_settings` hook over that hardcoded default, which is how LearnCommerce Pro supplies a real rate — there is no `taxenabled`/`taxrate` config in this plugin.

## 2. Config keys

Generated from `settings.php`.

| Key | Settings page | Type | Default |
|---|---|---|---|
| `storename` | General | text | empty (site name) |
| `currency` | General | select (core payment currencies) | `USD` |
| `storeaddress` | General | textarea | empty |
| `storelogo` | General | stored file (filearea `storelogo`) | none |
| `receiptfooter` | General | text | empty |
| `showinnav` | General | checkbox | 1 |
| `perpage` | General | int | 12 |
| `accentcolor` | General | colour | `#5b4ae6` |
| `paymentaccount` | Checkout and payments | select (payment accounts) | 0 |
| `guestcheckout` | Checkout and payments | checkbox | 0 |
| `enableoffline` | Checkout and payments | checkbox | 0 |
| `offlineinstructions` | Checkout and payments | HTML | empty |
| `pendingorderdays` | Checkout and payments | int | 7 |
| `expiryreminderdays` | Checkout and payments | int | 7 |
| `email_<template>_subject` | Emails | text | empty (language string default) |
| `email_<template>_body` | Emails | HTML | empty (language string default) |

`<template>` is one of `notifier::TEMPLATES`: `orderplaced`, `orderpaid`, `enrolment`, `expiryreminder`.

Internal keys, not on any settings page:

| Key | Set by | Meaning |
|---|---|---|
| `promptsetupwizard` | `db/install.php` | Redirect the next request to the wizard; cleared once used |
| `setup_progress` | `setup_wizard.php` | Last wizard step completed; `summary` hides the admin reminder |

## 3. Admin tree

`settings.php` adds a category `local_learncommerce` under Local plugins with:

| Page | Type | Capability |
|---|---|---|
| `local_learncommerce_setup_wizard` | external page | `moodle/site:config` |
| `local_learncommerce_products` | external page, registered with `$hidden = true` | `local/learncommerce:manageproducts` |
| `local_learncommerce_general` | settings page | site config |
| `local_learncommerce_payments` | settings page | site config |
| `local_learncommerce_emails` | settings page | site config |

`local_learncommerce_products` is hidden from the settings tree (it no longer shows under Local plugins) but stays registered so `admin/product.php` and `admin/products.php`'s `admin_externalpage_setup()` calls keep validating; the actual entry point for store staff is the **Products** link `hook_listener::primary_extend()` adds to the primary navigation, beside **Shop**.

There is no Tax settings page, Orders page, Coupons page, Reports page or Import page in the free plugin — those all moved to LearnCommerce Pro's own `settings.php`/`db/access.php`.

The setup wizard writes the same config keys through its own forms in `classes/settings/` (`store_form`, `payments_form`) — there is no `tax_form` in the free plugin, and no `import_form` (both moved to Pro; the wizard itself is now just Store → Payments → Summary, with no Tax or Import step).

## 4. Capabilities

From `db/access.php`, all at system context:

| Capability | Type | Archetypes |
|---|---|---|
| `local/learncommerce:manageproducts` | write | manager |

This is the **only** capability the free plugin defines. `manageorders`, `managecoupons` and `viewreports` all moved to LearnCommerce Pro's own `db/access.php` (as `local/learncommerce_pro:manageorders`, `managecoupons`, `viewreports`) along with the admin screens they gated. The order-awaiting-approval notification uses `moodle/site:config` instead of a plugin capability.

Buyer pages need no capability: they check that the user owns the order or cart.

## 5. Message providers

From `db/messages.php`:

| Provider | Sent to | Sent by |
|---|---|---|
| `orderplaced` | Buyer | `notifier::order_placed()` |
| `orderpaid` | Buyer | `notifier::order_paid()` |
| `enrolment` | Buyer | `notifier::enrolment()` |
| `expiryreminder` | Buyer | `notifier::expiry_reminder()` |
| `orderawaitingapproval` | Users with `moodle/site:config` | `notifier::order_awaiting_approval()` |

## 6. Scheduled tasks

From `db/tasks.php`; details in [ORDER-LIFECYCLE](ORDER-LIFECYCLE.md#8-scheduled-tasks).

| Task | Default schedule |
|---|---|
| `\local_learncommerce\task\send_expiry_reminders` | Daily 06:R |
| `\local_learncommerce\task\cancel_stale_orders` | Daily 03:R |

## 7. Files

| Component / filearea | Context | Contents | Served by |
|---|---|---|---|
| `local_learncommerce` / `storelogo` | system | The store logo | `local_learncommerce_pluginfile()` in `lib.php` (public, so it shows to visitors) |
