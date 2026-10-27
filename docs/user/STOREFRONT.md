# The Storefront: What Buyers See

## What it does

The storefront is the set of pages buyers use: the **shop**, a **product page** per course, the **cart**, **checkout**, the **order page** and **My purchases**. They use your theme's header and footer, and LearnCommerce's own look inside it, with your accent colour and logo.

## Why it matters

- Buyers can find and pay for courses without an administrator's help.
- Visitors can browse and fill a cart before they have an account, so you don't lose them at a login page.
- Everything a buyer bought (courses, orders, receipts) is in one place afterwards.

**In this guide**

1. [The shop](#the-shop)
2. [The product page](#the-product-page)
3. [The cart](#the-cart)
4. [Checkout](#checkout)
5. [The order page](#the-order-page)
6. [My purchases and the wishlist](#my-purchases-and-the-wishlist)
7. [Look and feel](#look-and-feel)
8. [Settings explained](#settings-explained)

## The shop

Address: `yoursite/local/learncommerce/index.php`, linked as **Shop** in the main menu.

- Shows every course with a **published** product in a **visible** course, as cards with the course image (or a coloured cover with the course initials), category, short summary, teachers and price.
- **Search** by course name, **filter** by category, and **sort** by Newest, A to Z, Price: low to high or Price: high to low.
- Each card has **Add to cart** (or **In cart** / **Go to course** when that applies) and a heart to save it to the wishlist.
- The number of courses per page is set by **Courses per page** (default 12).

The shop is public unless your site has **Force users to log in** turned on, in which case visitors must log in first.

## The product page

Opened from a shop card, or directly at `yoursite/local/learncommerce/product.php?id=COURSEID`.

| Part | What it shows |
|---|---|
| Header | Course name, category, course image |
| Buy box | Price (with the regular price crossed out during a sale), what access the course gives, **Add to cart** and **Buy now** |
| Course details | The course summary |
| What's included | Counts of the activity types in the course, such as "5 quizzes" |
| Syllabus | Section names and activity titles, without links: buyers see what the course covers, not its content |
| Instructors | The course contacts (teachers, by default) with their profile pictures |

If the buyer already has access, the buy box shows **Go to course** instead. If the course can't be bought, the buy box says why.

## The cart

- Holds several courses; free and paid courses can be in one order.
- For a signed-in user the cart is saved with their account, so it follows them to other devices. A visitor's cart is kept for their browser session and moves into their account as soon as they log in or create one.
- Buyers can remove courses and apply **one coupon**. The cart shows the subtotal, discount, tax and total.
- If a course stopped being for sale, or the buyer got access to it in the meantime, it is taken out of the cart with a message saying so.

**Buy now** on the product page adds the course to the cart and goes straight to checkout.

## Checkout

1. **Signed-in buyers** pick how to pay and click **Place order**.
2. **Visitors** either log in, or create an account on the checkout page if you allow it (see [PAYMENTS](PAYMENTS.md#let-visitors-create-an-account-at-checkout)). The new account follows your site's sign-up rules and sign-up method: the buyer confirms their email address, then comes back to checkout to pay.
3. Payment options:
   - **Pay online** - shown when a payment account with a gateway is set up for the store currency.
   - **Bank transfer** - shown when offline payment is on.
   - When the total is 0, there is nothing to pay: **Complete enrolment** finishes the order straight away.

## The order page

After placing an order the buyer lands on its page, `order.php?id=ORDERID`:

- **Pending** online orders show a **Pay** button that opens the payment gateway.
- **On hold** bank transfer orders show your payment instructions, and the order number to quote.
- **Completed** orders show **Go to course** for each course, and **Download receipt** (a PDF with your logo, address and receipt footer).

Buyers can only see their own orders.

## My purchases and the wishlist

**My purchases** (`purchases.php`, linked from the user's profile page and from the store bar) has three tabs:

| Tab | What it shows |
|---|---|
| Courses | Each course bought, its access (lifetime, or until a date), the order it came from, and **Go to course** while access lasts |
| Orders | Every order with its date, courses, status, total and a receipt link |
| Wishlist | Courses the buyer saved with the heart, as shop cards |

The wishlist needs a signed-in account. Visitors who click the heart are asked to log in, then return to the course.

## Look and feel

- The pages follow your theme's fonts and work with Boost and Boost-based themes (Moove, RemUI and others), in light and dark mode, on phones and desktops.
- **Accent colour** sets the colour of buttons, links and highlights.
- **Store logo** shows in the store bar at the top of every store page and on receipts.
- The store's own styles only apply inside the store pages, so they never change the rest of your site.

## Settings explained

These are on **LearnCommerce → General**.

| Setting | What it does | Why you might change it |
|---|---|---|
| Store name | Shown on the storefront, emails and receipts; the site name when empty | When the shop has a different brand from the site |
| Store logo | Store bar and receipts | Branding |
| Show "Shop" in the main menu | Adds the Shop link to the primary navigation | Turn off if you link to the shop from your own menu or front page |
| Courses per page | Courses on each shop page | Fewer for faster pages, more for small catalogues |
| Accent colour | Colour of buttons and links | Match your brand |

## Related

- [PRODUCTS](PRODUCTS.md) - what makes a course appear in the shop.
- [PAYMENTS](PAYMENTS.md) - the payment options at checkout.
- [COUPONS](COUPONS.md) - codes buyers enter in the cart.
