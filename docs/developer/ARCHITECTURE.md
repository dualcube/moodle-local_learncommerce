# Architecture Overview

How the free plugin is put together: folders, pages, the class map and how a purchase flows through it. Read this first; the other developer docs go deeper on one area each.

Reading order: this page, then [ORDER-LIFECYCLE](ORDER-LIFECYCLE.md), then the area you are changing.

## 1. Design in one paragraph

LearnCommerce is a `local` plugin that adds a storefront and store management to Moodle without changing any course. A **product** row sits next to a course with its price and access length. Buyers fill a **cart**, **checkout** turns it into an **order**, Moodle's **payment subsystem** takes the money through any installed gateway, and on payment `order_manager` enrols the buyer through the course's **manual enrolment** instance. Add-ons (LearnCommerce Pro) change prices, tax, currency, delivery and page content through **hooks**, and react to orders through **events**.

## 2. Folders

| Path | Contents |
|---|---|
| `*.php` (root) | Storefront pages: `index` (shop), `product`, `cart`, `checkout`, `order`, `purchases`, `receipt`, `wishlist`, `setup_wizard` |
| `admin/` | Management pages: `products`, `product`, `orders`, `order`, `coupons`, `coupon`, `reports`, `import` |
| `classes/local/` | Store logic (see the class map below) |
| `classes/form/`, `classes/settings/` | Moodle forms; `settings/` holds the setup wizard's step forms |
| `classes/hook/` | Hooks this plugin dispatches for add-ons |
| `classes/event/` | Order and product events |
| `classes/payment/` | `service_provider` for the core payment subsystem |
| `classes/task/` | Scheduled tasks |
| `classes/privacy/` | Privacy API provider |
| `db/` | `install.xml`, `access.php`, `hooks.php`, `tasks.php`, `messages.php`, `install.php` |
| `templates/` | Mustache templates |
| `styles.css` | Storefront styles, scoped under `.local-learncommerce` |
| `lib.php` | Course navigation ("Sell in store"), profile page link ("My purchases"), `pluginfile` for the store logo |

## 3. Purchase flow

```
index.php / product.php        catalogue::search(), product::export_price()
        │  add / buynow
        ▼
cart.php                       cart::add()  (session for visitors, DB for users)
        │                      cart::get_summary() -> pricing::calculate()
        ▼
checkout.php                   account_form (visitors, if allowed)
        │  place order         checkout::place_order()  -> order + items, event order_created
        ├── free  ─────────────► order_manager::complete_order()
        ├── offline ───────────► status onhold, notifier::order_placed / order_awaiting_approval
        └── online
              ▼
order.php  "Pay"               core_payment/gateways_modal, component local_learncommerce, area "order"
              ▼
gateway callback               payment\service_provider::deliver_order()
                               -> order_manager::complete_order()
                                    -> enrolment::enrol() per item (unless a hook skips it)
                                    -> event order_paid, notifier::order_paid / enrolment
```

## 4. Class map

| Class | Role |
|---|---|
| `local\store` | Config access with defaults; currency, payment account, gateways, tax settings, rounding and price formatting; logo and accent colour |
| `local\product` | Product records; sale window; `resolve_price()` (dispatches `product_price`); `check_purchase()` (dispatches `purchase_check`); availability |
| `local\catalogue` | Shop listing, filters, sorting, cards, covers, instructors and syllabus preview |
| `local\cart` | Cart storage (session or `local_learncommerce_cart`), coupon code, `get_summary()` (dispatches `cart_lines`) |
| `local\cart_view` | Template data for cart lines and totals, shared by cart and checkout |
| `local\pricing` | Pure totals: coupon split, tax, rounding |
| `local\coupon` | Coupon storage, normalising, validation, usage count |
| `local\checkout` | `place_order()`: cart to order |
| `local\order_manager` | Order statuses and lifecycle: complete, grant/revoke access, cancel, refund, export |
| `local\enrolment` | The course's manual instance: find or create, enrol with an end date, unenrol, "already has access" |
| `local\notifier` | Buyer and manager messages from editable templates; `commit()` for transactions that queue messages |
| `local\receipt`, `local\receipt_pdf` | PDF receipts (TCPDF, store branding only) |
| `local\report` | Totals, revenue series and sales by course |
| `local\importer` | Import from `enrol_fee` |
| `local\setup_wizard` | Wizard steps, progress and readiness checks |
| `local\storefront` | `setup_page()`, `base_context()` (store bar), `extra_html()` (dispatches `storefront_html`) |
| `local\wishlist` | Saved courses |
| `local\account` | Usernames for accounts created at checkout |
| `local\hook_listener` | Listeners for core hooks (wizard redirect and reminder, "Shop" link) |
| `payment\service_provider` | `get_payable`, `get_success_url`, `deliver_order` for payment area `order` |

## 5. Request lifecycle details

**Install.** `db/install.php` sets `promptsetupwizard`. On the next interactive request, `hook_listener::after_config()` redirects to the wizard once and clears the flag. It runs on every request, so it returns immediately when the flag is not set, for CLI, AJAX and web-service requests, during install, and while an upgrade is pending or running.

**Admin reminder.** `before_standard_top_of_body_html()` shows a notice on admin pages until `setup_progress` reaches `summary`.

**Navigation.** `primary_extend()` adds "Shop" when `showinnav` is on (and the user is logged in on force-login sites). `lib.php` adds "Sell in store" to the course's More menu for `manageproducts`, and "My purchases" to the profile page.

**Storefront pages** call `storefront::setup_page($url, $title)` (system context, standard layout, the store CSS class on the body), build a context with `storefront::base_context()`, and render one template.

## 6. Extension points

| Kind | Where | Doc |
|---|---|---|
| LearnCommerce hooks | `classes/hook/*`, dispatched from `store`, `product`, `cart`, `order_manager`, `storefront` | [HOOKS-AND-EVENTS](HOOKS-AND-EVENTS.md) |
| Events | `order_created`, `order_paid`, `order_cancelled`, `order_refunded`, `product_updated` | [HOOKS-AND-EVENTS](HOOKS-AND-EVENTS.md#3-events) |
| Message providers | `db/messages.php` | [SETTINGS-SYSTEM](SETTINGS-SYSTEM.md#5-message-providers) |
| Payment area | component `local_learncommerce`, area `order`, item id = order id | [ORDER-LIFECYCLE](ORDER-LIFECYCLE.md#4-online-payment) |

With no listeners registered, every hook returns its default and the store behaves as the user guides describe.
