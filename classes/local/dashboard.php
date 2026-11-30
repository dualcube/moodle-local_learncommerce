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
 * Store data for dashboards outside the store (a theme's learner or admin dashboard).
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local;

use moodle_url;

/**
 * Store data for dashboards outside the store.
 *
 * Everything here is read-only and returns plain arrays with display strings and links, so a
 * theme can show it without knowing the store's tables. Documented in
 * docs/developer/OUTPUT-AND-TEMPLATES.md ("Dashboard data").
 */
class dashboard {
    /**
     * What a learner should know about their purchases: access ending soon, orders waiting for
     * payment or approval and the cart.
     *
     * @param int $userid
     * @param int|null $days Look this many days ahead for access ending; null for the store's reminder setting.
     * @return array{expiring: array[], awaiting: array[], unpaid: array[], cartcount: int, carturl: string,
     *     purchasesurl: string|null} purchasesurl is null without LearnCommerce Pro.
     */
    public static function get_learner_summary(int $userid, ?int $days = null): array {
        global $DB;

        $now = time();
        $days = $days ?? max(7, (int) store::config('expiryreminderdays', 7));

        $expiring = [];
        $items = $DB->get_records_sql(
            "SELECT i.id, i.courseid, i.coursename, i.timeend
               FROM {local_learncommerce_item} i
               JOIN {local_learncommerce_orders} o ON o.id = i.orderid
              WHERE o.userid = :userid AND o.status = :completed AND i.enrolled = 1
                    AND i.timeend > :now AND i.timeend <= :until
           ORDER BY i.timeend ASC",
            ['userid' => $userid, 'completed' => order_manager::STATUS_COMPLETED, 'now' => $now,
                'until' => $now + $days * DAYSECS]
        );

        foreach ($items as $item) {
            $expiring[] = [
                'courseid' => (int) $item->courseid,
                'coursename' => format_string($item->coursename, true, ['escape' => false]),
                'timeend' => (int) $item->timeend,
                'daysleft' => max(0, (int) ceil(($item->timeend - $now) / DAYSECS)),
                'until' => userdate($item->timeend, get_string('strftimedate', 'langconfig')),
                'courseurl' => (new moodle_url('/course/view.php', ['id' => $item->courseid]))->out(false),
            ];
        }

        $awaiting = [];
        $unpaid = [];
        $orders = $DB->get_records_select(
            order_manager::TABLE,
            'userid = :userid AND status IN (:pending, :onhold)',
            ['userid' => $userid, 'pending' => order_manager::STATUS_PENDING, 'onhold' => order_manager::STATUS_ONHOLD],
            'timecreated DESC'
        );

        foreach ($orders as $order) {
            $row = self::export_order_row($order);

            if ($order->status === order_manager::STATUS_ONHOLD) {
                $awaiting[] = $row;
            } else if ($order->paymentmethod === order_manager::METHOD_ONLINE && store::has_online_payments($order->currency)) {
                $unpaid[] = $row;
            }
        }

        return [
            'expiring' => $expiring,
            'awaiting' => $awaiting,
            'unpaid' => $unpaid,
            'cartcount' => (new cart($userid))->count(),
            'carturl' => (new moodle_url('/local/learncommerce/cart.php'))->out(false),
            'purchasesurl' => store::pro_installed()
                ? (new moodle_url('/local/learncommerce_pro/purchases.php'))->out(false) : null,
        ];
    }

    /**
     * Bought access ending soon, for every buyer, soonest first (an admin's at-risk list).
     *
     * @param int $days
     * @param int $limit
     * @return array{count: int, items: array[]} items: userid, courseid, coursename, timeend, until, daysleft.
     */
    public static function get_expiring_access(int $days = 7, int $limit = 10): array {
        global $DB;

        $now = time();
        $from = "FROM {local_learncommerce_item} i
                 JOIN {local_learncommerce_orders} o ON o.id = i.orderid
                WHERE o.status = :completed AND o.userid > 0 AND i.enrolled = 1
                      AND i.timeend > :now AND i.timeend <= :until";
        $params = ['completed' => order_manager::STATUS_COMPLETED, 'now' => $now, 'until' => $now + $days * DAYSECS];
        $rows = $DB->get_records_sql(
            "SELECT i.id, o.userid, i.courseid, i.coursename, i.timeend $from ORDER BY i.timeend ASC",
            $params,
            0,
            $limit
        );

        return [
            'count' => $DB->count_records_sql("SELECT COUNT(i.id) $from", $params),
            'items' => array_values(array_map(fn($row) => [
                'userid' => (int) $row->userid,
                'courseid' => (int) $row->courseid,
                'coursename' => format_string($row->coursename, true, ['escape' => false]),
                'timeend' => (int) $row->timeend,
                'until' => userdate($row->timeend, get_string('strftimedate', 'langconfig')),
                'daysleft' => max(0, (int) ceil(($row->timeend - $now) / DAYSECS)),
            ], $rows)),
        ];
    }

    /**
     * Latest orders of any status, newest first.
     *
     * @param int $limit
     * @return array[]
     */
    public static function get_recent_orders(int $limit = 5): array {
        global $DB;

        $orders = $DB->get_records(order_manager::TABLE, null, 'timecreated DESC, id DESC', '*', 0, $limit);

        return array_values(array_map(fn($order) => self::export_order_row($order, true), $orders));
    }

    /**
     * Offline orders waiting for an admin to approve the payment, oldest first.
     *
     * @param int $limit
     * @return array{count: int, orders: array[], url: string|null} url is null without LearnCommerce Pro.
     */
    public static function get_orders_awaiting_approval(int $limit = 5): array {
        global $DB;

        $params = ['status' => order_manager::STATUS_ONHOLD];
        $orders = $DB->get_records(order_manager::TABLE, $params, 'timecreated ASC, id ASC', '*', 0, $limit);

        return [
            'count' => $DB->count_records(order_manager::TABLE, $params),
            'orders' => array_values(array_map(fn($order) => self::export_order_row($order, true), $orders)),
            'url' => store::pro_installed()
                ? (new moodle_url('/local/learncommerce_pro/admin/orders.php', ['status' => order_manager::STATUS_ONHOLD]))
                    ->out(false)
                : null,
        ];
    }

    /**
     * Admin and buyer links for one order, with its status and total formatted.
     *
     * @param \stdClass $order
     * @param bool $admin Link to the admin order page (LearnCommerce Pro) instead of the buyer's.
     * @return array
     */
    protected static function export_order_row(\stdClass $order, bool $admin = false): array {
        global $DB;

        $buyer = $admin && $order->userid ? $DB->get_record('user', ['id' => $order->userid]) : null;
        $courses = $DB->get_fieldset_select('local_learncommerce_item', 'coursename', 'orderid = ?', [$order->id]);

        return [
            'id' => (int) $order->id,
            'reference' => order_manager::reference($order),
            'status' => order_manager::export_status($order->status),
            'total' => store::format_price((float) $order->total, $order->currency),
            'courses' => implode(', ', array_map(fn($name) => format_string($name, true, ['escape' => false]), $courses)),
            'buyer' => $buyer ? fullname($buyer) : '',
            'timecreated' => (int) $order->timecreated,
            'url' => (new moodle_url(
                $admin && store::pro_installed() ? '/local/learncommerce_pro/admin/order.php' : '/local/learncommerce/order.php',
                ['id' => $order->id]
            ))->out(false),
        ];
    }
}
