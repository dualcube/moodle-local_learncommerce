# Coupons

## What it does

A **coupon** is a code buyers type in the cart to get a discount: a **percentage** off, or a **fixed amount** off. A coupon can work on every course or on one course, start and end on set dates, and be limited to a number of uses.

## Why it matters

- Launch offers, partner discounts and win-back campaigns without changing your prices.
- Limits and dates stop a code that was shared too widely from costing you more than you planned.

**In this guide**

1. [Create a coupon](#create-a-coupon)
2. [How the discount is worked out](#how-the-discount-is-worked-out)
3. [When a code is refused](#when-a-code-is-refused)
4. [Edit, turn off or delete](#edit-turn-off-or-delete)
5. [Settings explained](#settings-explained)

## Create a coupon

1. Go to **Site administration → Plugins → Local plugins → LearnCommerce → Coupons**.
2. Click **Add coupon**.
3. Fill in the form (see the table below) and click **Save changes**.
4. Share the code. Buyers enter it under **Coupon** in the cart and click **Apply**.

The Coupons list shows each code, its discount, the course it is limited to (or "Site-wide"), how many times it has been used, when it expires, and its status: **Active**, **Disabled**, **Expired** or **Used up**.

## How the discount is worked out

- **Percentage** coupons take the percentage off each course the coupon applies to.
- **Fixed amount** coupons take the amount off the courses the coupon applies to, split between them in proportion to their prices. The discount is never more than what those courses cost.
- A **site-wide** coupon applies to every paid course in the cart; a **course** coupon only to that course.
- Free courses are never discounted.
- The discount comes off **before tax**.
- One coupon per order.

**Example.** A cart has Course A at 60 and Course B at 40. A site-wide fixed coupon of 20 takes 12 off A and 8 off B. A 25% coupon takes 15 off A and 10 off B.

## When a code is refused

| Message the buyer sees | Why |
|---|---|
| That coupon code isn't valid. | No coupon has this code, or it is turned off |
| This coupon isn't active yet. | Its **Valid from** date is in the future |
| This coupon has expired. | Its **Valid until** date has passed |
| This coupon has reached its usage limit. | It has been used by as many paid orders as **Maximum uses** allows |
| This coupon doesn't apply to any course in your cart. | It is limited to a course that isn't in the cart |

A coupon is checked again whenever the cart is shown and at checkout, so a code that expires while it sits in a cart is removed with a message.

**Uses** count only **completed** orders. An order that was placed with the code but never paid does not use it up.

## Edit, turn off or delete

- **Edit** a coupon from the Coupons list. Changes apply to new orders only; past orders keep the discount they got.
- **Turn it off** by unticking **Enabled**. The code stops working but its history stays.
- **Delete** it from the list. Past orders still show the code they used.

## Settings explained

| Field | What it does | Why you might change it |
|---|---|---|
| Coupon code | What buyers type. Letters, numbers, hyphens and underscores; not case sensitive; must be unique | Something easy to say and type |
| Discount type | Percentage or fixed amount | Percent for sales; fixed for vouchers |
| Amount | Percent (0-100) or an amount in the store currency | The size of the discount |
| Course | All courses, or one course | Course-specific promotions |
| Maximum uses | Total paid orders that may use it; 0 is unlimited | Limited offers, "first 50 buyers" |
| Valid from / Valid until | Optional dates | Time-boxed campaigns |
| Enabled | On or off | Pause a code without losing it |

## Related

- [STOREFRONT](STOREFRONT.md#the-cart) - where buyers enter the code.
- [TAX](TAX.md) - tax is worked out after the discount.
- [REPORTS](REPORTS.md) - discounts are included in order totals.
