# Hooks and Events

How other plugins extend the store. **Hooks** (Moodle's hook API, 4.4+) let an add-on change what the store does while it is doing it: prices, tax, currency, who may buy, how a line is delivered, and extra HTML on storefront pages. **Events** tell an add-on that something happened to an order, after the fact.

LearnCommerce Pro is built entirely on these. With no listeners, every hook returns its default and the store behaves as documented in the user guides.

## 1. Writing a listener

Register callbacks in your plugin's `db/hooks.php`, then bump your version:

```php
$callbacks = [
    [
        'hook' => \local_learncommerce\hook\pricing\product_price::class,
        'callback' => [\local_myaddon\hook_listener::class, 'product_price'],
    ],
];
```

```php
namespace local_myaddon;

class hook_listener {
    public static function product_price(\local_learncommerce\hook\pricing\product_price $hook): void {
        global $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');

        // 10% off every course for members of cohort 7, in any currency.
        if ($hook->userid && cohort_is_member(7, $hook->userid) && $hook->get_price() !== null) {
            $hook->set_price($hook->get_price() * 0.9, $hook->get_regular_price());
        }
    }
}
```

Rules for listeners:

- Keep them fast: price and purchase hooks run for every course on a shop page.
- Don't throw. A listener runs inside cart, checkout and payment code paths.
- Hooks marked **stoppable** stop calling further listeners once one has decided (first one wins).
- Use the `priority` key in `db/hooks.php` when the order between listeners matters (higher runs first; default 100).

## 2. The hooks

All in `\local_learncommerce\hook\`, tagged `learncommerce` in **Site administration → Development → Hooks overview**.

| Hook | Dispatched from | Read | Change | Default without listeners |
|---|---|---|---|---|
| `active_currency` | `store::get_active_currency()` | `storecurrency` | `set_currency($code)` | Store currency |
| `currency_conversion` *(stoppable)* | `store::convert()` | `amount`, `from`, `to` | `set_result($amount)` | Amount unchanged |
| `payment_account` | `store::get_payment_account_id($currency)` | `currency` | `set_accountid($id)` | The store's payment account |
| `product_price` | `product::resolve_price()` | `product`, `currency`, `userid`, `now`, `get_price()`, `get_regular_price()` | `set_price($price, ?$regularprice)` | Sale or regular price; `null` in another currency |
| `cart_lines` | `cart::get_summary()` after pricing, before coupon and tax | `userid`, `currency`, `get_lines()` | `set_lines($lines)` | Lines unchanged |
| `tax_settings` | `store::get_tax_settings_for()` | `userid`, `currency`, `get_tax()` | `set_tax(['rate' => …, 'label' => …])` (missing keys kept) | Store-wide rule |
| `purchase_check` *(stoppable)* | `product::check_purchase()`: cart add, cart display, product page | `courseid`, `userid` | `block($reason)` | Allowed |
| `before_access_granted` *(stoppable)* | `order_manager::grant_access()` per paid item | `order`, `item` | `skip()` | Buyer enrolled |
| `storefront_html` | `storefront::extra_html()` | `page`, `slot`, `params` | `add_html($html)` | No extra HTML |
| `store_style` | `store::get_style_attribute()` | `get_style()` | `set_style($style)` (`''` for none) | `--lc-accent` from the Accent colour setting |
| `line_tax` | `pricing::calculate()`, when tax is on | `lines` (with `total` after discount), `tax`, `inclusive`, `currency`, `userid` | `set_taxes([$key => $tax])` keyed like the lines | The order's single rate on the whole order |
| `store_url` | `store::addon_url($name, $params)` | `name` (`purchases`, `wishlist`, `receipt`, `adminorder`), `params` (`orderid`) | `set_url($url)` | No link; the store hides it |
| `course_state` | `catalogue::get_user_state()` | `courseids`, `userid` | `set_flag($courseid, $flag)` | `inwishlist` false |
| `product_deleted` | `product::delete()` | `courseid` | (notification only) | Nothing |
| `admin_product_rows` | `manageproducts.php` | `tab`, `search`, `status`, `returnurl`, `wants($key)` | `add_tab($key, $label, ?$addurl, $addlabel)`, `add_row($row)` | Only the store's own tab and rows |

### Details

**`product_price`.** `get_price()` is `null` when the wanted currency isn't the store currency and no listener has priced it yet; the store then converts the store price. Prices below 0 are clamped to 0. Set a regular price higher than the price to show a strike-through.

**`cart_lines`.** Each line is an array with at least `courseid`, `productid`, `coursename`, `price`, `regularprice` and `durationdays`. Add keys of your own if you need them later (Pro adds variant and bump data). Return all lines; removing a line here removes it from the order.

**`tax_settings`.** The array is `{enabled: bool, rate: float, inclusive: bool, label: string}`. The inclusive flag is the store's choice; listeners normally only change `rate`, `label` and `enabled`.

**`store_url`.** The free plugin has no purchases, wishlist, receipt or order-management pages and never refers to another plugin's. It asks for these links by name, and shows a link, breadcrumb or button only when a listener provides one. After paying from an unknown payment area, the buyer lands on `purchases` if provided, else the shop.

**`line_tax`.** Set a tax for every line; the store adds them up, and the order's rate becomes the effective rate over the whole order. The tax rule carries `userid` (the buyer it was resolved for) for this.

**`before_access_granted`.** Call `skip()` when your plugin delivers the line itself: a gift for someone else, a course unlocked later, a section-only purchase. The order still completes and the item stays `enrolled = 0` unless you change it.

**LearnCommerce Pro's own listeners** (`classes/local/hook_listener.php`, registered in Pro's `db/hooks.php`) are a worked example of two of these: `cart_lines` is how Pro applies a coupon discount to matching lines, and `tax_settings` is how Pro supplies its configured store-wide tax rate. Without Pro installed, neither hook has a listener, so the free plugin applies no discount and charges no tax, exactly as documented in the user guides.

**`storefront_html`.** Fragments are printed as given, so escape them. Slots:

| Page | Slots | `params` |
|---|---|---|
| `product` | `buy` (in the buy box, under the buttons), `main` (under the course details) | `courseid` |
| `cart` | `summary` (under the totals), `main` (under the lines) | none |
| `checkout` | `payment` (above the payment methods), `summary` (under the totals) | none |
| `order` | `actions` (under the pay and receipt buttons), `main` (under the order lines) | `order` |
| `purchases` | `main` (above the tab content) | `tab` |

A form you add in a slot must post to your own plugin's page and check `sesskey`; the store page around it does not handle it.

## 3. Events

All in `\local_learncommerce\event\`, system context, `edulevel` other. They appear in the site logs.

| Event | CRUD | `objectid` | `relateduserid` | `other` | Triggered by |
|---|---|---|---|---|---|
| `order_created` | c | order id | buyer | `method`, `total`, `currency` | `checkout::place_order()` |
| `order_paid` | u | order id | buyer | `method`, `total`, `currency` | `order_manager::complete_order()`, after commit |
| `order_cancelled` | u | order id | buyer | | `order_manager::cancel_order()` |
| `order_refunded` | u | order id | buyer, or none after privacy deletion | `revokeaccess` | `order_manager::mark_refunded()` |
| `product_updated` | u | product id | | | `product::save()` (course context) |

Observe them in `db/events.php` as usual. Observers run inside checkout and payment callbacks: catch your own exceptions, and push slow work (calls to outside services) to an ad hoc task.

## 4. Core hooks this plugin listens to

Registered in `db/hooks.php`, implemented in `local\hook_listener`.

| Core hook | Purpose |
|---|---|
| `\core\hook\after_config` | Redirect to the setup wizard once after install |
| `\core\hook\output\before_standard_top_of_body_html_generation` | Setup wizard reminder on admin pages |
| `\core\hook\navigation\primary_extend` | "Shop" and "Products" (gated by `manageproducts`) in the primary navigation |

Legacy callbacks in `lib.php`: `extend_navigation_course` ("Sell in store") and `pluginfile` (store logo). There is no `myprofile_navigation` callback in the free plugin — LearnCommerce Pro's own `lib.php` adds the "My purchases" profile-page link when Pro is installed.

## 5. Adding a new hook

1. Add a final class in `classes/hook/` with the `#[\core\attribute\label(...)]` and `#[\core\attribute\tags('learncommerce')]` attributes, readonly inputs and getters and setters for what listeners may change.
2. Dispatch it with `\core\di::get(\core\hook\manager::class)->dispatch($hook)` at one place, behind a store class method.
3. Make the default (no listeners) behave exactly as before.
4. If it's stoppable, implement `\Psr\EventDispatcher\StoppableEventInterface`; `isPropagationStopped()` needs `// phpcs:ignore moodle.NamingConventions.ValidFunctionName.LowercaseMethod`.
5. Document it in this file.
