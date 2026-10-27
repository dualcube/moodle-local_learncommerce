# Settings, Capabilities, Messages and Tasks

Where configuration lives, how it is read, and the other `db/` registrations.

## 1. Reading configuration

All configuration is in `config_plugins` under component `local_learncommerce` and is read through one method:

```php
store::config(string $name, $default = '')   // get_config() with a default for unset values
```

Typed helpers wrap the common ones: `store::get_name()`, `get_currency()`, `get_payment_account_id()`, `offline_enabled()`, `guest_checkout_enabled()`, `get_tax_settings()`, `get_accent_color()`, `get_logo_url()`. Use them instead of reading keys directly, so defaults and hooks apply in one place.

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
| `taxenabled` | Tax | checkbox | 0 |
| `taxrate` | Tax | float | 0 |
| `taxlabel` | Tax | text | empty |
| `taxinclusive` | Tax | checkbox | 0 |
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
| `local_learncommerce_products` | external page | `local/learncommerce:manageproducts` |
| `local_learncommerce_orders` | external page | `local/learncommerce:manageorders` |
| `local_learncommerce_coupons` | external page | `local/learncommerce:managecoupons` |
| `local_learncommerce_reports` | external page | `local/learncommerce:viewreports` |
| `local_learncommerce_import` | external page | `local/learncommerce:manageproducts` |
| `local_learncommerce_general` | settings page | site config |
| `local_learncommerce_payments` | settings page | site config |
| `local_learncommerce_tax` | settings page | site config |
| `local_learncommerce_emails` | settings page | site config |

The setup wizard writes the same config keys through its own forms in `classes/settings/` (`store_form`, `payments_form`, `tax_form`) and `classes/form/import_form`.

## 4. Capabilities

From `db/access.php`, all at system context:

| Capability | Type | Archetypes |
|---|---|---|
| `local/learncommerce:manageproducts` | write | manager |
| `local/learncommerce:manageorders` | write | manager |
| `local/learncommerce:managecoupons` | write | manager |
| `local/learncommerce:viewreports` | read | manager |

Buyer pages need no capability: they check that the user owns the order, cart or wishlist.

## 5. Message providers

From `db/messages.php`:

| Provider | Sent to | Sent by |
|---|---|---|
| `orderplaced` | Buyer | `notifier::order_placed()` |
| `orderpaid` | Buyer | `notifier::order_paid()` |
| `enrolment` | Buyer | `notifier::enrolment()` |
| `expiryreminder` | Buyer | `notifier::expiry_reminder()` |
| `orderawaitingapproval` | Users with `manageorders` | `notifier::order_awaiting_approval()` |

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
