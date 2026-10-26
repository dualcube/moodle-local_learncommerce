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
 * Template data for cart lines, coupon and totals, shared by the cart and checkout pages.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local;

use moodle_url;

/**
 * Template data for cart lines, coupon and totals, shared by the cart and checkout pages.
 */
class cart_view {
    /**
     * Export a cart summary.
     *
     * @param array $summary From cart::get_summary().
     * @param moodle_url $returnurl Page the coupon form returns to.
     * @return array
     */
    public static function export(array $summary, moodle_url $returnurl): array {
        global $DB;

        $totals = $summary['totals'];
        $currency = store::get_currency();
        $courseids = array_column($totals['lines'], 'courseid');
        $courses = $courseids ? $DB->get_records_list('course', 'id', $courseids) : [];

        $lines = [];

        foreach ($totals['lines'] as $line) {
            $course = $courses[$line['courseid']];
            $onsale = $line['price'] < $line['regularprice'];

            $lines[] = [
                'courseid' => $line['courseid'],
                'name' => $line['coursename'],
                'url' => (new moodle_url('/local/learncommerce/product.php', ['id' => $line['courseid']]))->out(false),
                'cover' => catalogue::export_cover($course, $line['coursename']),
                'access' => product::describe_access((int) $line['durationdays']),
                'isfree' => $line['price'] <= 0,
                'price' => $line['price'] <= 0
                    ? get_string('free', 'local_learncommerce')
                    : store::format_price($line['price'], $currency),
                'regularprice' => $onsale ? store::format_price($line['regularprice'], $currency) : '',
                'discount' => $line['discount'] > 0 ? store::format_price($line['discount'], $currency) : '',
            ];
        }

        $tax = store::get_tax_settings();

        return [
            'lines' => $lines,
            'haslines' => !empty($lines),
            'itemcount' => catalogue::count_label(count($lines), 'coursecount'),
            'coupon' => $summary['coupon'] ? [
                'code' => $summary['coupon']->code,
                'description' => coupon::describe($summary['coupon'], $currency),
            ] : null,
            'couponreturnurl' => $returnurl->out_as_local_url(false),
            'totals' => [
                'subtotal' => store::format_price($totals['subtotal'], $currency),
                'hasdiscount' => $totals['discount'] > 0,
                'discount' => store::format_price($totals['discount'], $currency),
                'hastax' => $tax['enabled'] && $totals['taxrate'] > 0 && $totals['subtotal'] > 0,
                'taxlabel' => $tax['label'],
                'taxrate' => format_float($totals['taxrate'], -1),
                'taxinclusive' => $totals['taxinclusive'],
                'tax' => store::format_price($totals['tax'], $currency),
                'total' => store::format_price($totals['total'], $currency),
                'isfree' => $totals['total'] <= 0,
            ],
        ];
    }
}
