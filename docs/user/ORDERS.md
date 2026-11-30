# Orders

## What it does

Every purchase is an **order**: who bought, which courses, what they paid, how, and what access each course gave. LearnCommerce creates and tracks orders through checkout and payment, automatically cancels unpaid ones, and grants access on completion — all of this is core to the free edition and works without LearnCommerce Pro.

**Browsing orders, approving bank transfers, cancelling, refunding, granting/removing access by hand, and PDF receipts are a LearnCommerce Pro feature** (admin order management). Without Pro, orders are still created and tracked correctly, buyers still get their emails and enrolment, but there is no admin screen to look them up or act on them by hand.

## Why it matters

- Orders are the record of every sale, used by checkout, enrolment, auto-cancellation and (with Pro) by support and reporting.
- Bank transfer orders need a person to approve them — this review step requires Pro.
- Refunds happen in your payment gateway; recording them against the order (to update access and reporting) requires Pro.

**In this guide**

1. [Order statuses](#order-statuses)
2. [What free handles on its own](#what-free-handles-on-its-own)
3. [What requires LearnCommerce Pro](#what-requires-learncommerce-pro)

## Order statuses

| Status | Meaning | Buyer has access? | What you can do |
|---|---|---|---|
| Pending | Placed, waiting for an online payment | No | Cancel |
| On hold | Bank transfer, waiting for approval | No | Approve, cancel |
| Completed | Paid (or free), access granted | Yes | Mark as refunded, grant or remove access per course |
| Cancelled | Abandoned or rejected | No | Nothing; kept for the record |
| Refunded | Marked refunded | Only if you kept it | Nothing; kept for the record |

Unpaid **Pending** online orders are cancelled automatically after the number of days set in **Cancel unpaid orders after** (see [PAYMENTS](PAYMENTS.md#unpaid-orders)). This auto-cancel task runs in the free edition.

The buyer's own order page (at their order's URL, also linked from their confirmation email) shows the buyer, dates, payment method, each course with price/discount/access, and subtotal/total — this page is part of the free edition.

## What free handles on its own

- Creating an order at checkout, recording the coupon discount and tax that Pro's hooks applied (the free plugin itself charges no tax and applies no coupon on its own — see [SETTINGS](SETTINGS.md)).
- Moving an order to **Completed** on successful online payment, enrolling the buyer in every course (through the course's Manual enrolments method).
- Auto-cancelling stale **Pending** orders.
- Sending the order-placed, order-paid, enrolment and expiry-reminder emails (see [EMAILS](EMAILS.md)).
- The buyer's own order page.

## What requires LearnCommerce Pro

- **Browsing orders**: a searchable, filterable list of every order (Site administration → Plugins → Local plugins → LearnCommerce Pro → Orders).
- **Approving bank transfers**: moving an **On hold** order to **Completed** by hand once payment has arrived.
- **Cancelling an order** by hand from the admin screen (the free edition still auto-cancels stale pending orders on its own).
- **Recording a refund**: marking a **Completed** order **Refunded**, optionally removing the buyer's access. LearnCommerce Pro can also refund through PayPal, Stripe and Razorpay directly, refund part of an order, and let buyers request refunds.
- **Granting or removing access by hand** on a completed order — for support cases such as a buyer unenrolled by mistake.
- **PDF receipts** — a branded receipt per order, downloadable from the order page or **My purchases**. The free edition's order-paid email links to a receipt only when Pro is installed.

## Related

- [PAYMENTS](PAYMENTS.md) - how orders get paid.
- [EMAILS](EMAILS.md) - what buyers are sent at each step.
- LearnCommerce Pro's own documentation covers order management, refunds, receipts and reports in detail.
