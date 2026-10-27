# Database

The free plugin creates six tables, all defined in `db/install.xml`. Every table is read and written through one class, named in the table below; don't query them from elsewhere.

| Table | Owner class | Holds |
|---|---|---|
| `local_learncommerce_product` | `local\product` | One row per course in the store |
| `local_learncommerce_coupon` | `local\coupon` | Discount codes |
| `local_learncommerce_orders` | `local\order_manager` (created by `local\checkout`) | Orders |
| `local_learncommerce_item` | `local\order_manager` | Courses in an order and the access each gave |
| `local_learncommerce_cart` | `local\cart` | Signed-in users' carts (visitors' carts live in `$SESSION->local_learncommerce_cart`) |
| `local_learncommerce_wishlist` | `local\wishlist` | Saved courses |

## Relationships

```
course 1 ── 0..1 product
orders 1 ── n item ── 1 course          (item.coursename keeps a copy if the course goes)
orders n ── 0..1 coupon                 (orders.couponcode keeps a copy if the coupon goes)
orders 1 ── 0..1 payments (core)        (online orders only)
user   1 ── n orders, cart, wishlist
```

## Rules worth knowing

- **Money columns** are `number(12,2)`. Amounts are rounded with `store::round()` (the currency's decimal places) before they are stored.
- **Orders keep copies** of what may change later: the course name on each item, the coupon code, the tax rate and inclusive flag, and the currency. Reports and receipts never re-read prices or settings for past orders.
- **`orders.userid` becomes 0** when the buyer's data is deleted through the privacy API. Code that reads orders must handle a missing buyer. See [PRIVACY](PRIVACY.md).
- **`item.enrolled`** is 1 while the enrolment the line granted is in place; `item.expirynotified` stops the expiry reminder being sent twice.
- **`coupon.usedcount`** only counts completed orders; it is incremented in `order_manager::complete_order()`.
- **Statuses** are strings (`pending`, `onhold`, `completed`, `cancelled`, `refunded`; methods `online`, `offline`, `free`). Use the `order_manager::STATUS_*` and `METHOD_*` constants.

## Upgrades

There is no `db/upgrade.php` yet: 1.0.0 is the first release. When a table changes after release, add an upgrade step with a savepoint (`upgrade_plugin_savepoint`) and update `install.xml` with the XMLDB editor so the two stay identical. CI's "Check Upgrade Savepoints" step checks the savepoints.

## Columns

Generated from `db/install.xml`.

## `local_learncommerce_product`

A course offered for sale in the store, with its price and access rules.

| Column | Type | Notes |
|---|---|---|
| `id` | int(10) |  |
| `courseid` | int(10) | The course sold by this product. |
| `status` | int(2) | 0 = draft (hidden from the store), 1 = published. Default 0. |
| `price` | number(12,2) | Regular price in the store currency. 0 makes the course free through the store. Default 0. |
| `saleprice` | number(12,2) | Optional sale price, used instead of price while the sale window is open. Nullable. |
| `salestart` | int(10) | Sale window start, 0 for no start limit. Default 0. |
| `saleend` | int(10) | Sale window end, 0 for no end limit. Default 0. |
| `durationdays` | int(10) | Days of course access granted per purchase, 0 for lifetime access. Default 0. |
| `usermodified` | int(10) | Default 0. |
| `timecreated` | int(10) | Default 0. |
| `timemodified` | int(10) | Default 0. |

Keys and indexes: foreign-unique `courseid` → `course.id`; foreign `usermodified` → `user.id`; index `status`.

## `local_learncommerce_coupon`

Discount codes that can be applied at checkout.

| Column | Type | Notes |
|---|---|---|
| `id` | int(10) |  |
| `code` | char(100) | The code buyers enter, stored upper case. |
| `discounttype` | char(10) | percent or fixed. Default percent. |
| `amount` | number(12,2) | Percentage (0-100) or fixed amount in the store currency. Default 0. |
| `courseid` | int(10) | Course the coupon is limited to, 0 for site-wide. Default 0. |
| `maxuses` | int(10) | Total number of paid orders that may use the coupon, 0 for unlimited. Default 0. |
| `usedcount` | int(10) | Number of completed orders that used the coupon. Default 0. |
| `timestart` | int(10) | Valid from, 0 for immediately. Default 0. |
| `timeend` | int(10) | Expiry, 0 for never. Default 0. |
| `enabled` | int(1) | Default 1. |
| `usermodified` | int(10) | Default 0. |
| `timecreated` | int(10) | Default 0. |
| `timemodified` | int(10) | Default 0. |

Keys and indexes: foreign `usermodified` → `user.id`; unique index `code`.

## `local_learncommerce_orders`

Orders placed in the store.

| Column | Type | Notes |
|---|---|---|
| `id` | int(10) |  |
| `userid` | int(10) | Buyer. 0 once the buyer's data has been deleted through the privacy API. Default 0. |
| `status` | char(20) | pending, onhold, completed, cancelled or refunded. Default pending. |
| `paymentmethod` | char(20) | online, offline or free. Default online. |
| `currency` | char(3) |  |
| `subtotal` | number(12,2) | Default 0. |
| `discount` | number(12,2) | Default 0. |
| `tax` | number(12,2) | Default 0. |
| `total` | number(12,2) | Default 0. |
| `taxrate` | number(6,3) | Tax rate in percent at the time of the order. Default 0. |
| `taxinclusive` | int(1) | Whether prices included tax at the time of the order. Default 0. |
| `couponid` | int(10) | Nullable. |
| `couponcode` | char(100) | Copy of the code, kept if the coupon is later deleted. Nullable. |
| `paymentid` | int(10) | Core payments.id for online payments. Nullable. |
| `gateway` | char(100) | Payment gateway that took the payment. Nullable. |
| `notes` | text | Admin notes, such as a refund reason. Nullable. |
| `usermodified` | int(10) | Default 0. |
| `timecreated` | int(10) | Default 0. |
| `timemodified` | int(10) | Default 0. |
| `timepaid` | int(10) | Default 0. |

Keys and indexes: foreign `userid` → `user.id`; foreign `couponid` → `local_learncommerce_coupon.id`; foreign `paymentid` → `payments.id`; index `status`; index `timepaid`.

## `local_learncommerce_item`

Courses bought in an order, with the access each one granted.

| Column | Type | Notes |
|---|---|---|
| `id` | int(10) |  |
| `orderid` | int(10) |  |
| `courseid` | int(10) |  |
| `coursename` | char(255) | Copy of the course name, kept if the course is later renamed or deleted. |
| `price` | number(12,2) | Unit price charged, after any sale price. Default 0. |
| `discount` | number(12,2) | Coupon discount applied to this line. Default 0. |
| `total` | number(12,2) | price minus discount, before tax. Default 0. |
| `durationdays` | int(10) | Access length bought, 0 for lifetime. Default 0. |
| `enrolled` | int(1) | 1 while the buyer holds the enrolment this line granted. Default 0. |
| `timestart` | int(10) | Default 0. |
| `timeend` | int(10) | Access end, 0 for lifetime. Default 0. |
| `expirynotified` | int(1) | Default 0. |
| `timecreated` | int(10) | Default 0. |

Keys and indexes: foreign `orderid` → `local_learncommerce_orders.id`; foreign `courseid` → `course.id`; index `enrolled, timeend`.

## `local_learncommerce_cart`

Courses in a signed-in user's cart.

| Column | Type | Notes |
|---|---|---|
| `id` | int(10) |  |
| `userid` | int(10) |  |
| `courseid` | int(10) |  |
| `timecreated` | int(10) | Default 0. |

Keys and indexes: foreign `userid` → `user.id`; foreign `courseid` → `course.id`; unique index `userid, courseid`.

## `local_learncommerce_wishlist`

Courses a user has saved for later.

| Column | Type | Notes |
|---|---|---|
| `id` | int(10) |  |
| `userid` | int(10) |  |
| `courseid` | int(10) |  |
| `timecreated` | int(10) | Default 0. |

Keys and indexes: foreign `userid` → `user.id`; foreign `courseid` → `course.id`; unique index `userid, courseid`.

