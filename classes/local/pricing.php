<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Cart and order totals: coupon discount and store tax.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local;

/**
 * Cart and order totals: coupon discount and store tax.
 *
 * Takes plain values and touches no database, so the same numbers come out of the
 * cart page, the checkout and the stored order.
 */
class pricing {
    /**
     * Work out every line and order total.
     *
     * A course-specific coupon discounts only that course's line; a site-wide coupon
     * discounts every paid line. A fixed-amount coupon is spread across the lines it
     * applies to in proportion to their price, never taking a line below zero.
     *
     * With inclusive tax, prices already contain tax and the tax is the part of the
     * discounted total that is tax; with exclusive tax, it is added on top.
     *
     * @param array $lines Each an array with at least 'courseid' (int) and 'price' (float).
     *                     Any other keys are passed through unchanged.
     * @param \stdClass|null $coupon A coupon record that already passed coupon::validate(), or null.
     * @param array $tax As returned by store::get_tax_settings_for().
     * @param string $currency Used for rounding to the currency's minor unit.
     * @return array{lines: array, subtotal: float, discount: float, tax: float, total: float,
     *               taxrate: float, taxinclusive: bool}
     */
    public static function calculate(array $lines, ?\stdClass $coupon, array $tax, string $currency): array {
        $subtotal = 0.0;
        $eligible = [];

        foreach ($lines as $key => $line) {
            $price = store::round(max(0.0, (float) $line['price']), $currency);
            $lines[$key]['price'] = $price;
            $lines[$key]['discount'] = 0.0;
            $subtotal += $price;

            if ($coupon && $price > 0 && coupon::applies_to($coupon, (int) $line['courseid'])) {
                $eligible[] = $key;
            }
        }

        if ($coupon && $eligible) {
            $lines = self::apply_coupon($lines, $eligible, $coupon, $currency);
        }

        $discount = 0.0;

        foreach ($lines as $key => $line) {
            $lines[$key]['total'] = store::round($line['price'] - $line['discount'], $currency);
            $discount += $line['discount'];
        }

        $subtotal = store::round($subtotal, $currency);
        $discount = store::round($discount, $currency);
        $taxable = store::round(max(0.0, $subtotal - $discount), $currency);

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
        ] + self::apply_tax($taxable, $tax, $currency);
    }

    /**
     * Tax on the discounted amount, and the total the buyer pays.
     *
     * @param float $taxable Subtotal after discounts.
     * @param array $tax As returned by store::get_tax_settings_for().
     * @param string $currency
     * @return array{tax: float, total: float, taxrate: float, taxinclusive: bool}
     */
    protected static function apply_tax(float $taxable, array $tax, string $currency): array {
        $rate = !empty($tax['enabled']) ? (float) $tax['rate'] : 0.0;
        $inclusive = !empty($tax['enabled']) && !empty($tax['inclusive']);

        if ($rate <= 0) {
            $taxamount = 0.0;
            $total = $taxable;
        } else if ($inclusive) {
            $taxamount = store::round($taxable - ($taxable / (1 + $rate / 100)), $currency);
            $total = $taxable;
        } else {
            $taxamount = store::round($taxable * $rate / 100, $currency);
            $total = store::round($taxable + $taxamount, $currency);
        }

        return [
            'tax' => $taxamount,
            'total' => $total,
            'taxrate' => $rate,
            'taxinclusive' => $inclusive,
        ];
    }

    /**
     * Set each eligible line's 'discount'.
     *
     * @param array $lines
     * @param int[]|string[] $eligible Keys of the lines the coupon applies to.
     * @param \stdClass $coupon
     * @param string $currency
     * @return array The lines, with discounts set.
     */
    protected static function apply_coupon(array $lines, array $eligible, \stdClass $coupon, string $currency): array {
        if ($coupon->discounttype === coupon::TYPE_PERCENT) {
            $percent = min(100.0, max(0.0, (float) $coupon->amount));

            foreach ($eligible as $key) {
                $lines[$key]['discount'] = store::round($lines[$key]['price'] * $percent / 100, $currency);
            }

            return $lines;
        }

        $eligibletotal = 0.0;

        foreach ($eligible as $key) {
            $eligibletotal += $lines[$key]['price'];
        }

        // Fixed amounts are set in the store currency.
        $amount = store::convert(max(0.0, (float) $coupon->amount), store::get_currency(), $currency);
        $remaining = store::round(min($amount, $eligibletotal), $currency);
        $last = end($eligible);

        // Proportional split; the last line takes whatever rounding left over.
        foreach ($eligible as $key) {
            if ($key === $last) {
                $share = $remaining;
            } else {
                $share = store::round($amount * $lines[$key]['price'] / $eligibletotal, $currency);
                $share = min($share, $remaining);
            }

            $share = min($share, $lines[$key]['price']);
            $lines[$key]['discount'] = $share;
            $remaining = store::round($remaining - $share, $currency);
        }

        return $lines;
    }
}
