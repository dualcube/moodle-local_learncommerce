# Output and Templates

How the store renders pages and messages: page setup, the template list, styles, and the rules the templates follow. PDF receipts are a LearnCommerce Pro feature (Pro has its own `receipt_pdf` template and `local\receipt`/`local\receipt_pdf` classes); the free plugin has neither.

## 1. Storefront pages

Each storefront page script does the same four things:

```php
storefront::setup_page($url, get_string('cart', 'local_learncommerce'));   // system context, standard layout, body class
$context = storefront::base_context('cart', $cart) + [ ...page data... ];   // store bar, accent style, sesskey
$context['mainextrahtml'] = storefront::extra_html('cart', 'main');        // add-on slots
echo $OUTPUT->header(), $OUTPUT->render_from_template('local_learncommerce/cart', $context), $OUTPUT->footer();
```

- `setup_page()` sets the system context, `standard` layout, a title ending in the store name, the body class `local-learncommerce-page`, and a "Shop" breadcrumb.
- `base_context($active, $cart)` returns `style` (the accent colour as a CSS variable), `sesskey`, `loggedin`, cart URL, and `header`, the context of the `store_header` partial (store name, logo, shop/cart links, cart count and the active tab). The wishlist URL and the purchases link are only filled in when `store::pro_installed()` is true, pointing at LearnCommerce Pro's pages; otherwise they are empty and the template hides them.
- Admin pages use `admin_externalpage_setup()` and Moodle's standard admin markup, not the storefront look.

## 2. Templates

| Template | Used by | Purpose |
|---|---|---|
| `shop` | `index.php` | Search, sort, category chips and the course grid |
| `product_card` | `shop` | One course card; the whole card links to the product page |
| `product` | `product.php` | Hero with course facts, summary, syllabus, instructors, buy box |
| `cart` | `cart.php` | Cart page |
| `cart_lines` | `cart`, `checkout` | The courses in the cart |
| `order_summary` | `cart`, `checkout` | Totals; `showcoupon` is a flag an add-on can set to show its own coupon form in a `storefront_html` slot — the free edition never sets it |
| `checkout` | `checkout.php` | Account form for visitors, then payment method choice |
| `order` | `order.php` | Pay button, offline instructions, or the courses bought |
| `store_header` | Every storefront template | The store bar |
| `admin_filter` | `admin/products.php` | Search box and drop-down filter |
| `step` | `setup_wizard.php` | One wizard step |
| `summary` | `setup_wizard.php` | The wizard's readiness table |

Every template has a doc comment with a valid **Example context (json)**; Mustache lint renders it in CI.

`purchases`, `admin_order` and `receipt_pdf` templates, and the pages/classes that used them (`purchases.php`, `admin/order.php`, `local\receipt`/`local\receipt_pdf`), moved to LearnCommerce Pro along with the features they render.

## 3. Rules the templates follow

- **No inline JavaScript or event handlers.** Use a `{{#js}}` block or an AMD module.
- **`{{ }}` for text, `{{{ }}}` only for HTML built by the plugin** (pre-rendered forms, `format_text()` output, slot HTML). Values from `format_string()` go in `{{ }}`, as in core.
- **Never write `}}` inside a doc comment.** It closes the comment and prints the rest of the example on the page. Put a space between closing braces in JSON examples (`} }`). `tests/templates_test.php` renders every template's example to catch this.
- **Forms post with `sesskey`** and to the page that handles them.
- **Accessibility:** tables use `scope="col"` headers; screen-reader text uses `visually-hidden sr-only` (Bootstrap 5 and 4); counts shown as bare numbers get a hidden text equivalent; `<section>` only where there is a heading.
- **Strings** come from `{{#str}}`; never hard-code English. When a string needs a formatted price as its parameter, build it in PHP: prices can contain commas, which the `str` helper treats as separators.

## 4. Styles

`styles.css` is loaded by Moodle on every page, so every rule is scoped under `.local-learncommerce` (the wrapper of every storefront template) to never change theme pages. The one exception widens the page on the store's own pages (`body.path-local-learncommerce`): they use the standard layout, which Boost-based themes cap at a narrow reading width. Colours use CSS custom properties; `--lc-accent` comes from the **Accent colour** setting through `base_context()['style']`. The styles follow the theme's light and dark mode and Bootstrap 4 and 5 class names.

### Theme integration

A theme can take over the store's colours so the shop, product, cart, checkout and account pages match it exactly, in light and dark mode. The theme declares it in its `lib.php`:

```php
function theme_mytheme_learncommerce_integration(): array {
    return ['tokens' => true];
}
```

`local\theme_integration` asks the page's theme, then its parents. When a theme provides tokens:

- the store does not print its inline `--lc-accent` (`store::get_style_attribute()` returns `''`);
- the **Accent colour** setting says the theme is in charge.

The theme then sets these tokens on `.local-learncommerce`, for light and for `[data-bs-theme="dark"]`. This list is the stable contract; new tokens are only added, never renamed.

| Token | Use |
|---|---|
| `--lc-accent`, `--lc-accent-hover`, `--lc-accent-soft`, `--lc-accent-text` | Buttons, links, highlights; `-text` is the accent as readable text |
| `--lc-bg`, `--lc-surface`, `--lc-surface-muted` | Page canvas, cards, quiet fills |
| `--lc-border`, `--lc-border-strong` | Hairlines, control borders |
| `--lc-text`, `--lc-text-2`, `--lc-text-3` | Primary, secondary, tertiary text |
| `--lc-success`, `--lc-error`, `--lc-warning`, `--lc-info` (+ `-soft`) | Status colours and their tints |
| `--lc-radius`, `--lc-radius-sm` | Corner radii |
| `--lc-shadow-sm`, `--lc-shadow-lg`, `--lc-focus` | Elevation and the focus ring |

The theme's selector must be at least as specific as the store's dark-mode rule (`[data-bs-theme] .local-learncommerce`); theme CSS loads after plugin CSS, so equal specificity is enough.

### Dashboard data

`local\dashboard` gives a theme what it needs to show the store on its own dashboards, without reading the store's tables. Every method is read-only and returns plain arrays with display strings and links. Check that the class exists before calling it, so the theme works with older versions of the store.

| Method | Returns |
|---|---|
| `get_learner_summary(int $userid, ?int $days = null)` | For a learner's dashboard: `expiring` (time-limited access ending within `$days`, default the expiry reminder setting, at least 7), `awaiting` (offline orders waiting for approval), `unpaid` (online orders not paid yet), `cartcount` and `carturl`, and `purchasesurl` (LearnCommerce Pro's purchases page; `null` without Pro) |
| `get_recent_orders(int $limit = 5)` | Latest orders of any status, with reference, status (`label`, `tone`), total, courses, buyer and the order link (LearnCommerce Pro's admin order page when installed, otherwise the buyer order page) |
| `get_orders_awaiting_approval(int $limit = 5)` | `count`, the oldest `orders` and the filtered orders list `url` (LearnCommerce Pro; `null` without Pro) |
| `get_expiring_access(int $days = 7, int $limit = 10)` | Bought access ending within `$days` for every buyer: `count` and the soonest `items` (user, course, end date, days left) |

Headline numbers and charts (sales reports) are part of LearnCommerce Pro.

## 5. Receipts (LearnCommerce Pro)

PDF receipt generation (`local\receipt::create_pdf($order)` rendering a `receipt_pdf` template into a `local\receipt_pdf` TCPDF document) and the `receipt.php` page that serves it are implemented entirely in LearnCommerce Pro, built from the free plugin's store name and logo (Pro has its own invoice footer setting). See Pro's own developer documentation for the TCPDF details. The free plugin's `store::pro_installed()` guard, and the `receipturl` it builds in `order_manager::export_order()`, are what link a free-plugin order page to Pro's receipt when Pro is present.

## 6. Messages

Message bodies are HTML built by `notifier::render_template()` from settings or language strings, with placeholders replaced. `{orderitems}` is built with `html_writer::alist()`; other values are escaped with `s()`. Messages are sent with `message_send()`, so users' notification preferences decide email and/or popup.
