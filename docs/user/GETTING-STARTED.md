# Getting Started with LearnCommerce

## What LearnCommerce does

LearnCommerce turns your Moodle site into a course shop. Visitors browse a **storefront**, put courses in a **cart**, **pay** through the payment gateways Moodle already supports, and are **enrolled automatically** as soon as they have paid. You manage prices, orders, coupons, tax and reports from Moodle's own administration pages.

## Why use it

- Sell from your own Moodle site: no WordPress, no separate shop, no syncing users between systems.
- Buyers can put several courses in one order, use a coupon, and download a PDF receipt.
- Every Moodle payment gateway works with it (PayPal ships with Moodle; Stripe, Razorpay and others plug in the same way). LearnCommerce takes no fee.
- Store staff can run the shop without being site administrators.

## About this page

This page covers what you only need once: requirements, installing, the setup wizard, a map of the menu and the ideas every other guide uses. The other guides do not repeat it.

**In this guide**

1. [How it works](#1-how-it-works)
2. [Requirements](#2-requirements)
3. [Install](#3-install)
4. [Run the setup wizard](#4-run-the-setup-wizard)
5. [Find your way around](#5-find-your-way-around)
6. [Ideas you will see everywhere](#6-ideas-you-will-see-everywhere)
7. [Give store staff access](#7-give-store-staff-access)
8. [Where to go next](#8-where-to-go-next)

## 1. How it works

```
Put a course on sale  ->  Buyer adds it to the cart  ->  Checkout and payment  ->  Buyer is enrolled  ->  Receipt and emails
```

Payments go through Moodle's payment subsystem, and enrolments go through each course's **Manual enrolments** method. Both are part of standard Moodle, so LearnCommerce works without extra software on your server.

## 2. Requirements

| Requirement | Minimum |
|---|---|
| Moodle | 4.5 LTS or later (tested up to 5.2) |
| PHP | What your Moodle version needs |
| Enrolment method | **Manual enrolments** enabled (it is by default) |
| Online payments | A payment gateway plugin enabled, and a payment account that uses it |
| Who sets it up | A site administrator |

Without a payment gateway you can still sell by **bank transfer** (offline payment) and give courses away for free through the store.

## 3. Install

Pick whichever method suits you.

### Method 1 - Upload the zip file

1. Go to **Site administration → Plugins → Install plugins**.
2. Upload the LearnCommerce zip file.
3. Click **Install plugin from the ZIP file** and follow the upgrade screens.

### Method 2 - Copy the folder to the server

1. Unzip the plugin on your computer.
2. Upload the folder as `local/learncommerce` inside your Moodle folder (FTP, SFTP or your host's file manager). On Moodle 5.1 and later it goes under `public/local/learncommerce`.
3. Go to **Site administration → Notifications** to finish the install.

Right after installation, the next admin page you open takes you to the **setup wizard**. Until it is finished, a reminder shows on Site administration pages for site administrators.

## 4. Run the setup wizard

The wizard is at **Site administration → Plugins → Local plugins → LearnCommerce → Setup wizard**. You can run it again at any time; it remembers what you entered.

| Step | What you set | Notes |
|---|---|---|
| 1. Store | Store name, currency, payment account | The currency must be one your payment gateway accepts. Create payment accounts under **Site administration → General → Payments → Payment accounts** first. |
| 2. Checkout | Account creation at checkout, bank transfer and its instructions | See [PAYMENTS](PAYMENTS.md). |
| 3. Tax | One optional store-wide tax rate | See [TAX](TAX.md). |
| 4. Import | Courses that already use "Enrolment on payment" | Copies their price and enrolment length into the store. See [PRODUCTS](PRODUCTS.md#import-from-enrolment-on-payment). |
| 5. Summary | A readiness check | Each check that fails has a **Fix this** link. |

The readiness check looks at: the store currency, whether online payments are set up, whether offline payments are set up, whether Manual enrolments is enabled, and whether at least one course is on sale.

## 5. Find your way around

**Management pages** - under **Site administration → Plugins → Local plugins → LearnCommerce**:

| Menu item | What it is for | Guide |
|---|---|---|
| Setup wizard | Guided setup | This page |
| Products | Every course, its store price and status | [PRODUCTS](PRODUCTS.md) |
| Orders | All orders, approve bank transfers, refunds | [ORDERS](ORDERS.md) |
| Coupons | Discount codes | [COUPONS](COUPONS.md) |
| Reports | Revenue and sales by course | [REPORTS](REPORTS.md) |
| Import from Enrolment on payment | Bring in existing paid courses | [PRODUCTS](PRODUCTS.md) |
| General, Checkout and payments, Tax, Emails | Settings pages | [SETTINGS](SETTINGS.md) |

**Inside a course** - the course's **More** menu has **Sell in store**, which opens that course's product page.

**For buyers** - a **Shop** link in the main menu (you can turn it off), and **My purchases** on each user's profile page. The shop's address is `yoursite/local/learncommerce/index.php`. See [STOREFRONT](STOREFRONT.md).

## 6. Ideas you will see everywhere

**Draft and published products.** A course is only in the shop when its product is **Published**. Drafts let you prepare prices without buyers seeing them.

**Order statuses.**

| Status | Meaning | Buyer has access? |
|---|---|---|
| Pending | Placed, waiting for an online payment | No |
| On hold | Placed with bank transfer, waiting for you to approve it | No |
| Completed | Paid (or free), access granted | Yes |
| Cancelled | Abandoned or rejected; nothing was paid | No |
| Refunded | You marked it refunded | Only if you chose to keep access |

**Access.** Each product gives either **lifetime** access or access for a **number of days**. Access is a normal enrolment through the course's Manual enrolments method, so it shows in the course's Participants page like any other enrolment.

**LearnCommerce never moves money by itself.** Payments are taken by your gateway. Refunds are made in your gateway's dashboard (or by bank transfer); in the store you only record them. LearnCommerce Pro can refund through some gateways directly.

**Emails respect notification preferences.** Store emails go through Moodle messaging, so each user chooses email, popup or both under their notification preferences.

## 7. Give store staff access

Store staff do not need to be site administrators. Each management page has its own capability:

| Capability | Lets someone |
|---|---|
| `local/learncommerce:manageproducts` | Put courses on sale, change prices, import from Enrolment on payment |
| `local/learncommerce:manageorders` | See orders, approve bank transfers, cancel, refund, manage access |
| `local/learncommerce:managecoupons` | Create and edit coupons |
| `local/learncommerce:viewreports` | See sales reports |

The **Manager** role has all four by default. To create a "Store manager" role, go to **Site administration → Users → Permissions → Define roles**, add a system role with the capabilities above, and assign it under **Assign system roles**. The settings pages and the setup wizard still need a site administrator.

## 8. Where to go next

1. [PRODUCTS](PRODUCTS.md) - put your first course on sale.
2. [STOREFRONT](STOREFRONT.md) - see the shop as a buyer does.
3. [PAYMENTS](PAYMENTS.md) - check that payment works before you launch.
