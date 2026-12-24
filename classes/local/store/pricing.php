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
 * Cart and order totals: line discounts and store tax.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\store;

use local_learncommerce\local\hooks;

/**
 * Cart and order totals: line discounts and store tax.
 *
 * Takes plain values and touches no database, so the same numbers come out of the
 * cart page, the checkout and the stored order.
 */
class pricing {
    /**
     * Work out every line and order total.
     *
     * Any per-line discount (for example from a coupon add-on listening to the
     * cart_lines hook) is read from an optional 'discount' key already set on the
     * line; this edition applies none of its own.
     *
     * With inclusive tax, prices already contain tax and the tax is the part of the
     * discounted total that is tax; with exclusive tax, it is added on top.
     *
     * An add-on can tax each line differently (tax classes, stacked or tiered rates)
     * through the line_tax hook.
     *
     * @param array $lines Each an array with at least 'courseid' (int) and 'price' (float),
     *                     and optionally 'discount' (float).
     * @param array $tax As returned by store::get_tax_settings_for().
     * @param string $currency Used for rounding to the currency's minor unit.
     * @return array{lines: array, subtotal: float, discount: float, tax: float, total: float,
     *               taxrate: float, taxinclusive: bool}
     */
    public static function calculate(array $lines, array $tax, string $currency): array {
        $subtotal = 0.0;

        foreach ($lines as $key => $line) {
            $price = store::round(max(0.0, (float) $line['price']), $currency);
            $lines[$key]['price'] = $price;
            $lines[$key]['discount'] = min($price, max(0.0, (float) ($line['discount'] ?? 0)));
            $subtotal += $price;
        }

        $discount = 0.0;

        foreach ($lines as $key => $line) {
            $lines[$key]['total'] = store::round($line['price'] - $line['discount'], $currency);
            $discount += $line['discount'];
        }

        $subtotal = store::round($subtotal, $currency);
        $discount = store::round($discount, $currency);
        $taxable = store::round(max(0.0, $subtotal - $discount), $currency);

        if (!empty($tax['enabled'])) {
            $hook = new \local_learncommerce\hook\pricing\line_tax(
                $lines,
                $tax,
                !empty($tax['inclusive']),
                $currency,
                (int) ($tax['userid'] ?? 0)
            );
            hooks::dispatch($hook);

            if (($linetaxes = $hook->get_taxes()) !== null) {
                return self::apply_line_tax($lines, $linetaxes, $subtotal, $discount, $taxable, $tax, $currency);
            }
        }

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
        ] + self::apply_tax($taxable, $tax, $currency);
    }

    /**
     * Totals from line taxes an add-on worked out. The order's rate is then the effective
     * rate over the whole order.
     *
     * @param array $lines With 'total' set.
     * @param float[] $linetaxes Keyed like $lines.
     * @param float $subtotal
     * @param float $discount
     * @param float $taxable
     * @param array $tax
     * @param string $currency
     * @return array As calculate() returns.
     */
    protected static function apply_line_tax(
        array $lines,
        array $linetaxes,
        float $subtotal,
        float $discount,
        float $taxable,
        array $tax,
        string $currency
    ): array {
        $inclusive = !empty($tax['inclusive']);
        $taxamount = 0.0;

        foreach (array_keys($lines) as $key) {
            $lines[$key]['tax'] = store::round(max(0.0, (float) ($linetaxes[$key] ?? 0)), $currency);
            $taxamount += $lines[$key]['tax'];
        }

        $taxamount = store::round($taxamount, $currency);
        $net = $inclusive ? $taxable - $taxamount : $taxable;

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $taxamount,
            'total' => $inclusive ? $taxable : store::round($taxable + $taxamount, $currency),
            'taxrate' => $net > 0 ? round($taxamount / $net * 100, 4) : (float) ($tax['rate'] ?? 0),
            'taxinclusive' => $inclusive,
        ];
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
}
