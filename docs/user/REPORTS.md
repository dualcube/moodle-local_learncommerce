# Reports

## What it does

The Reports page shows how the store is doing over a period you choose: **revenue**, **orders**, **courses sold**, **average order** and **refunds**, a **revenue chart** by day or month, and **sales by course**, best sellers first.

## Why it matters

- See at a glance whether sales are growing, and which courses earn the most.
- Spot bank transfer orders waiting for approval, so buyers aren't kept waiting.

**In this guide**

1. [Open the reports](#open-the-reports)
2. [What each number means](#what-each-number-means)
3. [What counts as a sale](#what-counts-as-a-sale)
4. [Who can see reports](#who-can-see-reports)

## Open the reports

1. Go to **Site administration → Plugins → Local plugins → LearnCommerce → Reports**.
2. Choose a **Date range**: last 7, 30, 90 or 365 days, or all time. The default is 30 days. Ranges start at midnight on the first day.

If bank transfer orders are waiting, a notice at the top says how many, with a **Review now** link to the Orders list.

## What each number means

| Figure | Meaning |
|---|---|
| Revenue | Total of completed orders in the range, **including tax** |
| Orders | Number of completed orders |
| Courses sold | Number of course lines in those orders |
| Average order | Revenue ÷ orders |
| Refunds | Refunded orders that were paid in the range, counted separately |
| Revenue chart | Revenue per day for ranges up to 90 days; per month for longer ranges |
| Sales by course | For each course: how many were sold, and **net sales** (after discounts, before tax) |

## What counts as a sale

- Only **Completed** orders. Pending, on hold and cancelled orders are not sales.
- **Refunded** orders are taken out of sales and shown under Refunds.
- Only orders in the **current store currency**. If you change the store currency, older orders in the previous currency drop out of the totals; they are still in the Orders list.
- Free orders count as orders with 0 revenue.

LearnCommerce Pro adds buyer and subscription analytics, coupon and instructor sales, an order export, and a sales report emailed on a schedule.

## Who can see reports

Anyone with `local/learncommerce:viewreports` (the Manager role has it by default). See [GETTING-STARTED](GETTING-STARTED.md#7-give-store-staff-access).

## Related

- [ORDERS](ORDERS.md) - the orders behind the numbers.
- [COUPONS](COUPONS.md) - discounts reduce revenue.
