# Settings

## What it does

This page lists every LearnCommerce setting in one place, with its default and the guide that explains it. All settings are under **Site administration → Plugins → Local plugins → LearnCommerce**, on four pages: **General**, **Checkout and payments**, **Tax** and **Emails**. Most of them can also be set in the setup wizard.

## Why it matters

- The defaults give you a working store, but the store name, currency and payment account are worth checking before you launch.
- Settings pages need a site administrator. Store staff use the management pages instead (see [Permissions](#permissions)).

**On this page**

1. [General](#general)
2. [Checkout and payments](#checkout-and-payments)
3. [Tax](#tax)
4. [Emails](#emails)
5. [Permissions](#permissions)
6. [Settings that live elsewhere in Moodle](#settings-that-live-elsewhere-in-moodle)

## General

| Setting | What it does | Default | Guide |
|---|---|---|---|
| Store name | Shown on the storefront, emails and receipts; the site name when empty | Empty | [STOREFRONT](STOREFRONT.md) |
| Store currency | Currency of every price. Your gateway must support it | USD | [PAYMENTS](PAYMENTS.md) |
| Store address | Printed on receipts | Empty | [ORDERS](ORDERS.md#receipts) |
| Store logo | Store bar and receipts. PNG or JPG works best | None | [STOREFRONT](STOREFRONT.md#look-and-feel) |
| Receipt footer | A short line at the bottom of receipts, such as a company or tax number | Empty | [ORDERS](ORDERS.md#receipts) |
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

## Tax

| Setting | What it does | Default | Guide |
|---|---|---|---|
| Charge tax | One rate on every sale | Off | [TAX](TAX.md) |
| Tax rate (%) | The rate | 0 | [TAX](TAX.md) |
| Tax name | Label shown to buyers | Empty | [TAX](TAX.md) |
| Prices include tax | Inclusive when ticked | Off | [TAX](TAX.md#inclusive-or-exclusive) |

## Emails

A subject and a body for each of: **Order placed (bank transfer)**, **Receipt (order paid)**, **Course access granted** and **Access expiry reminder**. Empty fields use the default text. See [EMAILS](EMAILS.md).

## Permissions

| Capability | Gives access to | Default roles |
|---|---|---|
| `local/learncommerce:manageproducts` | Products, product forms, Import | Manager |
| `local/learncommerce:manageorders` | Orders and order actions; the "awaiting approval" notification | Manager |
| `local/learncommerce:managecoupons` | Coupons | Manager |
| `local/learncommerce:viewreports` | Reports | Manager |

The setup wizard and the four settings pages need `moodle/site:config` (site administrators).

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
