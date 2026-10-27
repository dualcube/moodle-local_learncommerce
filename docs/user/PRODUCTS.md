# Products: Selling a Course

## What it does

A **product** puts one Moodle course in the store, with its price, an optional sale and how long buyers keep access. Each course has at most one product. The course itself does not change: LearnCommerce only adds the store details next to it.

## Why it matters

- Only courses with a **published** product appear in the shop and can be bought.
- The price, the sale and the access length you set here are what buyers see on the shop, the product page, the cart and the receipt.
- A course with a price of 0 is still a product: learners check out for free and show up in your orders and reports.

**In this guide**

1. [The Products page](#the-products-page)
2. [Put a course on sale](#put-a-course-on-sale)
3. [Run a sale](#run-a-sale)
4. [Choose how long access lasts](#choose-how-long-access-lasts)
5. [Hide or remove a course](#hide-or-remove-a-course)
6. [Import from Enrolment on payment](#import-from-enrolment-on-payment)
7. [Settings explained](#settings-explained)

## The Products page

**Site administration → Plugins → Local plugins → LearnCommerce → Products** lists every course on the site with its store price, access length and status.

| Control | What it does |
|---|---|
| Search box | Find courses by full or short name |
| Filter | **All courses**, **In store** (has a product), **Published**, **Not in store** |
| **Sell in store** button | Shown for courses without a product; opens the product form |
| **Edit** button | Shown for courses in the store |
| **View in store** link | Opens the course's product page as a buyer sees it |

A price shown with another price crossed out means a sale is running right now.

## Put a course on sale

1. Open the course's product form, in either of these ways:
   - **Products → Sell in store** next to the course, or
   - inside the course, **More → Sell in store**.
2. Tick **Show in store** to publish it (leave it unticked to save a draft).
3. Enter the **Price** in the store currency. Use 0 for a free course.
4. Optionally set a sale (see below) and the access length.
5. Click **Save changes**.

The form warns you when something would stop buyers from getting in:

- **Manual enrolments is disabled** site-wide or in this course. Buyers are enrolled through it, so enable it or they won't get access after paying.
- **The course is hidden.** A hidden course is not shown in the shop even when its product is published.

## Run a sale

A sale price replaces the regular price for a period. Buyers see the regular price crossed out.

1. In the product form, open **Sale**.
2. Enter a **Sale price** lower than the regular price.
3. Optionally tick **Enable** next to **Sale starts** and **Sale ends** and pick dates. Without dates the sale runs until you remove the sale price.

The sale switches on and off by itself at the dates you chose. Orders keep the price the buyer actually paid, so ending a sale never changes past orders.

## Choose how long access lasts

**Access (days)** sets how long each purchase gives access:

- **0** - lifetime access.
- **A number of days** - access ends that many days after payment. The buyer gets a reminder email before it ends (see [EMAILS](EMAILS.md)). When access ends, Moodle's Manual enrolments method ends the enrolment.

Buyers can't buy a course they can already access. Once their access has ended, they can buy it again, and the new purchase gives a fresh period from the day it is paid.

## Hide or remove a course

| You want to | Do this | What happens to buyers |
|---|---|---|
| Stop selling for a while | Untick **Show in store** | Nobody can buy it; everyone who bought it keeps access |
| Take it out of the store for good | **Remove from store** at the bottom of the product form, then confirm | Same: past orders and access are kept |

## Import from Enrolment on payment

If your courses already use Moodle's **Enrolment on payment** method, you can copy them into the store in one go: **LearnCommerce → Import from Enrolment on payment** (also step 4 of the setup wizard).

For each course with an enabled Enrolment on payment instance:

- The **price** becomes the product price. If a course has several instances, the lowest price is used.
- The **enrolment duration** becomes the access length, in whole days.
- The product is created **published**.

| Option | What it does |
|---|---|
| **Update courses already in the store** | Also overwrite the price and access of courses that already have a product. Their sale settings are kept. |
| **Disable "Enrolment on payment" in imported courses** | Turns off the old payment method so buyers only see the store. Existing enrolments are not touched. |

Courses priced in a different currency from the store are skipped and counted separately, because converting prices automatically would be guesswork. Price those by hand.

## Settings explained

| Field | What it does | Why you might change it |
|---|---|---|
| Show in store | Published or draft | Prepare a course before launch, or pause sales |
| Price | Regular price in the store currency; 0 is free | Your list price |
| Sale price | Price while the sale is on; must be lower than the price | Launch offers, seasonal sales |
| Sale starts / Sale ends | Optional window for the sale | Run a sale without having to remember to end it |
| Access (days) | 0 for lifetime, otherwise days of access per purchase | Courses with a fixed study period, or yearly renewals |

## Related

- [STOREFRONT](STOREFRONT.md) - what buyers see once the course is published.
- [COUPONS](COUPONS.md) - discount codes on top of the price.
- [TROUBLESHOOTING](TROUBLESHOOTING.md#a-buyer-paid-but-is-not-enrolled) - if buyers are not enrolled.
