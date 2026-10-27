# Output and Templates

How the store renders pages, receipts and messages: page setup, the template list, styles, and the rules the templates follow.

## 1. Storefront pages

Each storefront page script does the same four things:

```php
storefront::setup_page($url, get_string('cart', 'local_learncommerce'));   // system context, standard layout, body class
$context = storefront::base_context('cart', $cart) + [ ...page data... ];   // store bar, accent style, sesskey
$context['mainextrahtml'] = storefront::extra_html('cart', 'main');        // add-on slots
echo $OUTPUT->header(), $OUTPUT->render_from_template('local_learncommerce/cart', $context), $OUTPUT->footer();
```

- `setup_page()` sets the system context, `standard` layout, a title ending in the store name, the body class `local-learncommerce-page`, and a "Shop" breadcrumb.
- `base_context($active, $cart)` returns `style` (the accent colour as a CSS variable), `sesskey`, `loggedin`, cart and wishlist URLs, and `header`, the context of the `store_header` partial (store name, logo, shop/cart/purchases links, cart count and the active tab).
- Admin pages use `admin_externalpage_setup()` and Moodle's standard admin markup, not the storefront look.

## 2. Templates

| Template | Used by | Purpose |
|---|---|---|
| `shop` | `index.php` | Search, sort, category chips and the course grid |
| `product_card` | `shop`, `purchases` | One course card; the whole card links to the product page |
| `product` | `product.php` | Hero with course facts, summary, syllabus, instructors, buy box |
| `cart` | `cart.php` | Cart page |
| `cart_lines` | `cart`, `checkout` | The courses in the cart |
| `order_summary` | `cart`, `checkout` | Coupon box and totals |
| `checkout` | `checkout.php` | Account form for visitors, then payment method choice |
| `order` | `order.php` | Pay button, offline instructions, or the courses bought |
| `purchases` | `purchases.php` | Courses, orders and wishlist tabs |
| `store_header` | Every storefront template | The store bar |
| `admin_order` | `admin/order.php` | Order details and actions for managers |
| `admin_filter` | `admin/orders.php`, `admin/products.php` | Search box and drop-down filter |
| `step` | `setup_wizard.php` | One wizard step |
| `summary` | `setup_wizard.php` | The wizard's readiness table |
| `receipt_pdf` | `local\receipt` | Receipt body for TCPDF |

Every template has a doc comment with a valid **Example context (json)**; Mustache lint renders it in CI.

## 3. Rules the templates follow

- **No inline JavaScript or event handlers.** Use a `{{#js}}` block or an AMD module.
- **`{{ }}` for text, `{{{ }}}` only for HTML built by the plugin** (pre-rendered forms, `format_text()` output, slot HTML). Values from `format_string()` go in `{{ }}`, as in core.
- **Never write `}}` inside a doc comment.** It closes the comment and prints the rest of the example on the page. Put a space between closing braces in JSON examples (`} }`). `tests/templates_test.php` renders every template's example to catch this.
- **Forms post with `sesskey`** and to the page that handles them.
- **Accessibility:** tables use `scope="col"` headers; screen-reader text uses `visually-hidden sr-only` (Bootstrap 5 and 4); counts shown as bare numbers get a hidden text equivalent; `<section>` only where there is a heading.
- **Strings** come from `{{#str}}`; never hard-code English. When a string needs a formatted price as its parameter, build it in PHP: prices can contain commas, which the `str` helper treats as separators.

## 4. Styles

`styles.css` is loaded by Moodle on every page, so every rule is scoped under `.local-learncommerce` (the wrapper of every storefront template) to never change theme pages. Colours use CSS custom properties; `--lc-accent` comes from the **Accent colour** setting through `base_context()['style']`. The styles follow the theme's light and dark mode and Bootstrap 4 and 5 class names.

## 5. Receipts

`local\receipt::create_pdf($order)` renders `receipt_pdf` into a `local\receipt_pdf` document, a TCPDF subclass that leaves out TCPDF's hidden credit line so the PDF carries only the store's branding. TCPDF understands a small part of HTML and CSS:

- Use tables for layout, with `style="width: 100%; padding: Npx; border-spacing: 0;"` (Mustache lint rejects the old `cellpadding` attribute; TCPDF reads the CSS).
- Inline styles only; no external CSS, no flexbox.
- The logo is embedded from the stored file.

`receipt.php` serves the PDF to the buyer or to anyone with `manageorders`, for completed and refunded orders only.

## 6. Messages

Message bodies are HTML built by `notifier::render_template()` from settings or language strings, with placeholders replaced. `{orderitems}` is built with `html_writer::alist()`; other values are escaped with `s()`. Messages are sent with `message_send()`, so users' notification preferences decide email and/or popup.
