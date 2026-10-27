# Pricing, Coupons and Tax

How a price is worked out, from the product row to the order total. Classes: `local\product`, `local\pricing`, `local\coupon`, `local\store`.

## 1. Pipeline

```
product row (store currency)
   │  product::resolve_price($product, $now, $currency)
   │     sale window  ->  product_price hook  ->  store::convert() if nobody priced this currency
   ▼
cart lines  ── cart_lines hook ──►  pricing::calculate($lines, $coupon, $tax, $currency)
                                        coupon split  ->  taxable  ->  tax (inclusive / exclusive)
   ▼
order + items (amounts copied, never recomputed)
```

Every amount is rounded with `store::round()`, which uses core's `payment_helper::get_rounded_cost()` (the currency's decimal places, such as 0 for JPY).

## 2. A product's price

`product::resolve_price(stdClass $product, ?int $now = null, ?string $currency = null): array`

Returns `['price' => float, 'regularprice' => float, 'currency' => string]`.

1. **Sale.** `is_on_sale()` is true when `saleprice` is set, lower than `price`, and `now` is inside the optional `salestart` / `saleend` window. The price is then `saleprice`; `regularprice` is always `price`.
2. **Hook.** `product_price` is dispatched with the product, currency, buyer and time. In the store currency it starts with the price from step 1; in another currency it starts as `null`, so a listener with a real price for that currency can supply one.
3. **Conversion.** If the price is still `null`, it is converted from the store currency with `store::convert()`, which dispatches `currency_conversion`. Without a listener the amount is returned unchanged.
4. **Rounding.** Both prices are rounded, and `regularprice` is never lower than `price` (the template shows it struck through only when higher).

`get_price()` is a shortcut for the `price` key. `export_price()` returns template data (formatted price, regular price, on-sale flag, access text).

**The buyer's currency** is `store::get_active_currency()`: the store currency unless an `active_currency` listener sets another. The free plugin alone always sells in the store currency.

## 3. Totals

`pricing::calculate(array $lines, ?stdClass $coupon, array $tax, string $currency): array`

Takes plain values and touches no database, so cart, checkout and the stored order produce the same numbers. Each line needs `courseid` and `price`.

Returns `lines` (each with `price`, `discount`, `total`), `subtotal`, `discount`, `tax`, `total`, `taxrate`, `taxinclusive`.

### Coupon

- A coupon applies to a line when it is site-wide (`courseid = 0`) or for that course, and the line's price is above 0.
- **Percent:** `discount = round(price × percent / 100)` per eligible line, with percent clamped to 0-100.
- **Fixed:** the amount (stored in the store currency, converted to the order currency) is capped at the eligible total and split across eligible lines in proportion to their price. The last eligible line takes whatever rounding left over, so the line discounts add up exactly to the coupon amount.
- Validity (`coupon::validate()`): exists and enabled, inside `timestart` / `timeend`, `usedcount < maxuses` when `maxuses > 0`, and applies to at least one course in the cart. Each failure throws a `moodle_exception` with a buyer-facing message (`couponnotfound`, `couponnotstarted`, `couponexpired`, `couponusedup`, `couponnotapplicable`).
- Codes are normalised with `coupon::normalise_code()` (trimmed, upper case) on save and lookup.

### Tax

`$tax` is `store::get_tax_settings_for($userid, $currency)`: the store-wide rule (`enabled`, `rate`, `inclusive`, `label`) passed through the `tax_settings` hook.

```
taxable   = round(subtotal - discount)
exclusive: tax = round(taxable × rate / 100);         total = round(taxable + tax)
inclusive: tax = round(taxable - taxable / (1 + rate/100)); total = taxable
```

A rate of 0 or tax switched off gives `tax = 0` and `total = taxable`.

## 4. Formatting

`store::format_price($amount, $currency)` uses core's `payment_helper::get_cost_as_string()`, so prices look the same as in Moodle's own payment pages, in the user's locale. It returns plain text; templates print it with `{{ }}`.

## 5. Changing prices safely

- Orders store `price`, `discount`, `total`, `tax`, `taxrate`, `taxinclusive` and `currency`. Never recompute a past order from the product.
- `product::save()` triggers `product_updated`.
- When adding pricing behaviour (a new discount type, a price per buyer group), prefer a `product_price` or `cart_lines` listener in an add-on over changing `pricing`. That's how Pro adds scheduled prices, variants, price by country and cart-size discounts.

## 6. Tests

`tests/pricing_test.php` covers no coupon and no tax, percent coupons with exclusive tax, inclusive tax, course-only coupons, fixed coupons being split and capped, free lines, and zero-decimal currencies. Add a case there for any change to `pricing`.
