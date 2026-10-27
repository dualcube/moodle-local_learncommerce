# Orders

## What it does

Every purchase is an **order**: who bought, which courses, what they paid, how, and what access each course gave. From the Orders pages you find orders, approve bank transfers, cancel unpaid orders, record refunds and grant or remove access by hand.

## Why it matters

- It is the record of every sale, for support questions ("I paid but can't get in") and for your accounts.
- Bank transfer orders need a person to approve them.
- Refunds happen in your payment gateway; recording them here keeps your reports right and lets you remove access.

**In this guide**

1. [Find an order](#find-an-order)
2. [Order statuses](#order-statuses)
3. [The order page](#the-order-page)
4. [Approve a bank transfer](#approve-a-bank-transfer)
5. [Cancel an order](#cancel-an-order)
6. [Record a refund](#record-a-refund)
7. [Grant or remove access by hand](#grant-or-remove-access-by-hand)
8. [Receipts](#receipts)

## Find an order

**Site administration → Plugins → Local plugins → LearnCommerce → Orders** lists every order, newest first, 30 to a page.

- **Search** by order number (`LC-000042` or just `42`), or by the buyer's name or email.
- **Filter** by status.
- The list shows the order number, date, buyer (with a link to their profile), total, payment method and status.

## Order statuses

| Status | Meaning | Buyer has access? | What you can do |
|---|---|---|---|
| Pending | Placed, waiting for an online payment | No | Cancel |
| On hold | Bank transfer, waiting for approval | No | Approve, cancel |
| Completed | Paid (or free), access granted | Yes | Mark as refunded, grant or remove access per course |
| Cancelled | Abandoned or rejected | No | Nothing; kept for the record |
| Refunded | Marked refunded | Only if you kept it | Nothing; kept for the record |

Unpaid **Pending** online orders are cancelled automatically after the number of days set in **Cancel unpaid orders after** (see [PAYMENTS](PAYMENTS.md#unpaid-orders)).

## The order page

Click an order number to open it. It shows:

- the buyer, dates placed and paid, payment method, gateway and payment ID;
- each course with its price, discount, total and **Access** (lifetime or until a date, and whether the buyer is enrolled now);
- subtotal, coupon discount, tax and total;
- **Notes**: reasons you gave when cancelling or refunding;
- **View as buyer**: the order page the buyer sees.

The actions available depend on the status, as in the table above.

## Approve a bank transfer

1. Check that the money has arrived and that the buyer quoted this order number.
2. Open the order and click **Approve payment**.

The order turns **Completed**, the buyer is enrolled in every course in the order, and they get their receipt and access emails.

## Cancel an order

For **Pending** or **On hold** orders that will never be paid:

1. Optionally enter a **Reason**. It is kept in the order's notes.
2. Click **Cancel order**.

Nothing was paid and no access was given, so nothing else changes. If the order used a coupon, the coupon's usage count is not affected (coupons only count completed orders).

## Record a refund

LearnCommerce does not move money. Refund the buyer first in your gateway's dashboard (PayPal, Stripe, ...) or by bank transfer, then record it:

1. Open the **Completed** order.
2. Optionally enter a **Reason**.
3. Leave **Also remove the buyer's access to these courses** ticked to unenrol them, or untick it to let them keep access.
4. Click **Mark as refunded**.

Refunded orders no longer count as sales in your reports; they are shown separately.

LearnCommerce Pro can refund through PayPal, Stripe and Razorpay directly, refund part of an order, and let buyers request refunds.

## Grant or remove access by hand

On a **Completed** order, each course line has a button:

- **Remove access** - unenrols the buyer from that course (through the course's Manual enrolments method). The order stays completed.
- **Grant access** - enrols them again with the access length the order bought, starting today.

Use these for support cases, such as a buyer who was unenrolled by mistake.

## Receipts

Every **Completed** or **Refunded** order has a PDF receipt with your store name, logo, address and receipt footer (set on **LearnCommerce → General**). Buyers download it from the order page or **My purchases**; store managers can download any order's receipt.

## Related

- [PAYMENTS](PAYMENTS.md) - how orders get paid.
- [REPORTS](REPORTS.md) - sales totals built from completed orders.
- [EMAILS](EMAILS.md) - what buyers are sent at each step.
