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
 * Sales reports.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local;

/**
 * Sales reports.
 *
 * Only completed orders in the current store currency count as sales; refunded
 * orders are reported separately.
 */
class report {
    /** @var string[] Date ranges offered, in days, plus "all". */
    public const RANGES = ['7', '30', '90', '365', 'all'];

    /**
     * Start timestamp for a range.
     *
     * @param string $range One of self::RANGES.
     * @param int|null $now
     * @return int 0 for "all".
     */
    public static function get_range_start(string $range, ?int $now = null): int {
        $now = $now ?? time();

        if (!in_array($range, self::RANGES, true) || $range === 'all') {
            return 0;
        }

        return usergetmidnight($now - ((int) $range - 1) * DAYSECS);
    }

    /**
     * Headline numbers.
     *
     * @param int $from
     * @return array{revenue: float, orders: int, items: int, average: float, refunds: int, pending: int}
     */
    public static function get_totals(int $from): array {
        global $DB;

        $currency = store::get_currency();
        $params = ['completed' => order_manager::STATUS_COMPLETED, 'from' => $from, 'currency' => $currency];

        $sales = $DB->get_record_sql(
            "SELECT COUNT(o.id) AS orders, COALESCE(SUM(o.total), 0) AS revenue
               FROM {local_learncommerce_orders} o
              WHERE o.status = :completed AND o.timepaid >= :from AND o.currency = :currency",
            $params
        );

        $items = $DB->count_records_sql(
            "SELECT COUNT(i.id)
               FROM {local_learncommerce_item} i
               JOIN {local_learncommerce_orders} o ON o.id = i.orderid
              WHERE o.status = :completed AND o.timepaid >= :from AND o.currency = :currency",
            $params
        );

        $refunds = $DB->count_records_select(
            'local_learncommerce_orders',
            'status = :refunded AND timepaid >= :from',
            ['refunded' => order_manager::STATUS_REFUNDED, 'from' => $from]
        );

        $pending = $DB->count_records('local_learncommerce_orders', ['status' => order_manager::STATUS_ONHOLD]);

        $orders = (int) $sales->orders;
        $revenue = (float) $sales->revenue;

        return [
            'revenue' => $revenue,
            'orders' => $orders,
            'items' => $items,
            'average' => $orders ? store::round($revenue / $orders) : 0.0,
            'refunds' => $refunds,
            'pending' => $pending,
        ];
    }

    /**
     * Revenue per day (ranges up to 90 days) or per month (longer ranges).
     *
     * @param int $from 0 for all time.
     * @param int|null $now
     * @return array{labels: string[], values: float[], bymonth: bool}
     */
    public static function get_revenue_series(int $from, ?int $now = null): array {
        global $DB;

        $now = $now ?? time();
        $orders = $DB->get_records_select(
            'local_learncommerce_orders',
            'status = :completed AND timepaid >= :from AND currency = :currency',
            ['completed' => order_manager::STATUS_COMPLETED, 'from' => $from, 'currency' => store::get_currency()],
            'timepaid ASC',
            'id, timepaid, total'
        );

        if (!$from) {
            $first = reset($orders);
            $from = $first ? usergetmidnight($first->timepaid) : usergetmidnight($now);
        }

        $bymonth = ($now - $from) > 92 * DAYSECS;
        $keyformat = $bymonth ? '%Y-%m' : '%Y-%m-%d';
        $labelformat = get_string($bymonth ? 'strftimemonthyear' : 'strftimedateshort', 'langconfig');

        // Every day or month in the range, so gaps show as zero rather than vanishing.
        $buckets = [];
        $labels = [];
        $cursor = $from;

        while ($cursor <= $now) {
            $key = userdate($cursor, $keyformat, 99, false);

            if (!isset($buckets[$key])) {
                $buckets[$key] = 0.0;
                $labels[$key] = userdate($cursor, $labelformat);
            }

            $cursor += DAYSECS;
        }

        foreach ($orders as $order) {
            $key = userdate($order->timepaid, $keyformat, 99, false);

            if (isset($buckets[$key])) {
                $buckets[$key] += (float) $order->total;
            }
        }

        return [
            'labels' => array_values($labels),
            'values' => array_map(fn($value) => store::round($value), array_values($buckets)),
            'bymonth' => $bymonth,
        ];
    }

    /**
     * Sales per course, best sellers first.
     *
     * @param int $from
     * @param int $limit 0 for all.
     * @return \stdClass[] Each with courseid, coursename, sold and revenue (net of discounts, before tax).
     */
    public static function get_course_sales(int $from, int $limit = 0): array {
        global $DB;

        $sql = "SELECT i.courseid, MAX(i.coursename) AS coursename, COUNT(i.id) AS sold, SUM(i.total) AS revenue
                  FROM {local_learncommerce_item} i
                  JOIN {local_learncommerce_orders} o ON o.id = i.orderid
                 WHERE o.status = :completed AND o.timepaid >= :from AND o.currency = :currency
              GROUP BY i.courseid
              ORDER BY SUM(i.total) DESC, COUNT(i.id) DESC";

        return array_values($DB->get_records_sql($sql, [
            'completed' => order_manager::STATUS_COMPLETED,
            'from' => $from,
            'currency' => store::get_currency(),
        ], 0, $limit));
    }
}
