# Settings

## What it does

This page lists every LearnCommerce setting in one place, with its default and the guide that explains it. All settings are under **Site administration → Plugins → Local plugins → LearnCommerce**, on three pages: **General**, **Checkout and payments** and **Emails**. Most of them can also be set in the setup wizard.

## Why it matters

- The defaults give you a working store, but the store name, currency and payment account are worth checking before you launch.
- Settings pages need a site administrator. Store staff use the management pages instead (see [Permissions](#permissions)).

**On this page**

1. [General](#general)
2. [Checkout and payments](#checkout-and-payments)
3. [Emails](#emails)
4. [Permissions](#permissions)
5. [Settings that live elsewhere in Moodle](#settings-that-live-elsewhere-in-moodle)

## General

| Setting | What it does | Default | Guide |
|---|---|---|---|
| Store name | Shown on the storefront, emails and receipts; the site name when empty | Empty | [STOREFRONT](STOREFRONT.md) |
| Store currency | Currency of every price. Your gateway must support it | USD | [PAYMENTS](PAYMENTS.md) |
| Store address | Printed on receipts (LearnCommerce Pro) | Empty | [ORDERS](ORDERS.md#what-requires-learncommerce-pro) |
| Store logo | Store bar and receipts. PNG or JPG works best | None | [STOREFRONT](STOREFRONT.md#look-and-feel) |
| Receipt footer | A short line at the bottom of receipts (LearnCommerce Pro), such as a company or tax number | Empty | [ORDERS](ORDERS.md#what-requires-learncommerce-pro) |
| Show "Shop" in the main menu | Adds the Shop link to the primary navigation | On | [STOREFRONT](STOREFRONT.md) |
| Courses per page | Courses on each shop page | 12 | [STOREFRONT](STOREFRONT.md#the-shop) |
| Accent colour | Colour of buttons, links and highlights on the storefront | `#5b4ae6` (violet) | [STOREFRONT](STOREFRONT.md#look-and-feel) |

**Changing the currency** does not convert any prices: it changes the currency they are in. Do it before you start selling. Reports only count orders in the current currency.

## Checkout and payments

| Setting | What it does | Default | Guide |
|---|---|---|---|
| Payment account | The Moodle payment account online payments go into | None | [PAYMENTS](PAYMENTS.md#set-up-online-payments) |
| Create accounts at checkout | Visitors sign up during checkout; needs site self-registration | Off | [PAYMENTS](PAYMENTS.md#let-visitors-create-an-account-at-checkout) |
| Bank transfer / offline payment | Offer offline payment with manual approval | Off | [PAYMENTS](PAYMENTS.md#accept-bank-transfer) |
| Payment instructions | Shown to bank transfer buyers | Empty | [PAYMENTS](PAYMENTS.md#accept-bank-transfer) |
| Cancel unpaid orders after | Days before a pending online order is cancelled; 0 never | 7 | [PAYMENTS](PAYMENTS.md#unpaid-orders) |
| Expiry reminder | Days before time-limited access ends to remind the buyer; 0 off | 7 | [EMAILS](EMAILS.md) |

Tax is a LearnCommerce Pro feature: the free edition publishes a `tax_settings` hook (see [../developer/HOOKS-AND-EVENTS](../developer/HOOKS-AND-EVENTS.md)) that Pro listens to; without Pro, no tax is charged.

## Emails

A subject and a body for each of: **Order placed (bank transfer)**, **Order paid**, **Course access granted** and **Access expiry reminder**. Empty fields use the default text. See [EMAILS](EMAILS.md).

## Permissions

| Capability | Gives access to | Default roles |
|---|---|---|
| `local/learncommerce:manageproducts` | Products and product forms (now linked beside Shop in the main menu) | Manager |

Approving/cancelling/refunding orders, coupons, tax, reports and import each have their own LearnCommerce Pro capability (`local/learncommerce_pro:manageorders`, `managecoupons`, `viewreports`, and so on) — see Pro's own documentation. The order-awaiting-approval notification and the setup wizard need `moodle/site:config` (site administrators); the three settings pages need it too.

## Settings that live elsewhere in Moodle

| What | Where | Why it matters to the store |
|---|---|---|
| Payment gateways | Site administration → Plugins → Payment gateways | Online payments |
| Payment accounts | Site administration → General → Payments → Payment accounts | Gateway credentials |
| Manual enrolments | Site administration → Plugins → Enrolments → Manage enrol plugins | Buyers are enrolled through it |
| Self registration | Site administration → Plugins → Authentication → Manage authentication | Needed for account creation at checkout |
| Notification defaults | Site administration → Messaging → Notification settings | How store messages are delivered |
| Outgoing mail | Site administration → Server → Email → Outgoing mail configuration | Store emails |
| Force users to log in | Site administration → Security → Site security settings | When on, the shop is only for signed-in users |
