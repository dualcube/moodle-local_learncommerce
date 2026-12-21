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
 * Checkout: turn a cart into an order.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\order;

use local_learncommerce\event\order_created;
use local_learncommerce\local\store\store;
use moodle_exception;

/**
 * Checkout: turn a cart into an order. The rest of the order's lifecycle is in order_manager.
 */
class checkout {
    /**
     * Turn the cart into an order.
     *
     * Free orders complete straight away; offline orders go on hold for an admin;
     * online orders stay pending until the payment gateway calls deliver_order().
     *
     * @param cart $cart Must belong to a signed-in user.
     * @param string $method One of the order_manager::METHOD_ constants; ignored for free orders.
     * @return \stdClass The order.
     * @throws moodle_exception When the cart is empty or the method isn't available.
     */
    public static function place_order(cart $cart, string $method): \stdClass {
        $userid = $cart->get_userid();

        if (!$userid) {
            throw new moodle_exception('errorloginrequired', 'local_learncommerce');
        }

        $summary = $cart->get_summary();

        if (!$summary['lines']) {
            throw new moodle_exception('errorcartempty', 'local_learncommerce');
        }

        $clearcart = static function () use ($cart): void {
            $cart->clear();
        };

        return self::create_order($userid, $summary['totals'], $summary['currency'], $method, '', $clearcart);
    }

    /**
     * Save an order from priced lines, then complete it when free or tell the buyer and store
     * managers when it is paid offline. Used by the cart checkout and by add-ons selling
     * outside the cart (bundles, gifts, single sections).
     *
     * @param int $userid Buyer.
     * @param array $totals As pricing::calculate() returns them; lines need courseid, coursename and durationdays.
     * @param string $currency
     * @param string $method One of the order_manager::METHOD_ constants; ignored for free orders.
     * @param string $note Order note.
     * @param callable|null $oncreated Called as fn(\stdClass $order) before the order is committed,
     *                                 to save related records in the same transaction.
     * @return \stdClass The order.
     * @throws moodle_exception When the method isn't available.
     */
    public static function create_order(
        int $userid,
        array $totals,
        string $currency,
        string $method,
        string $note = '',
        ?callable $oncreated = null
    ): \stdClass {
        global $DB;

        $method = self::resolve_method($method, (float) $totals['total'], $currency);
        $now = time();
        $transaction = $DB->start_delegated_transaction();

        $order = (object) [
            'userid' => $userid,
            'status' => $method === order_manager::METHOD_OFFLINE ? order_manager::STATUS_ONHOLD : order_manager::STATUS_PENDING,
            'paymentmethod' => $method,
            'currency' => $currency,
            'subtotal' => $totals['subtotal'],
            'discount' => $totals['discount'],
            'tax' => $totals['tax'],
            'total' => $totals['total'],
            'taxrate' => $totals['taxrate'],
            'taxinclusive' => $totals['taxinclusive'] ? 1 : 0,
            'notes' => $note !== '' ? $note : null,
            'usermodified' => $userid,
            'timecreated' => $now,
            'timemodified' => $now,
            'timepaid' => 0,
        ];
        $order->id = $DB->insert_record(order_manager::TABLE, $order);

        foreach ($totals['lines'] as $line) {
            $DB->insert_record(order_manager::ITEM_TABLE, (object) [
                'orderid' => $order->id,
                'courseid' => $line['courseid'],
                'coursename' => \core_text::substr($line['coursename'], 0, 255),
                'price' => $line['price'],
                'discount' => $line['discount'],
                'total' => $line['total'],
                'durationdays' => (int) $line['durationdays'],
                'enrolled' => 0,
                'timestart' => 0,
                'timeend' => 0,
                'expirynotified' => 0,
                'timecreated' => $now,
            ]);
        }

        if ($oncreated) {
            $oncreated($order);
        }

        $transaction->allow_commit();

        order_created::create([
            'objectid' => $order->id,
            'relateduserid' => $userid,
            'context' => \core\context\system::instance(),
            'other' => ['method' => $method, 'total' => (float) $order->total, 'currency' => $order->currency],
        ])->trigger();

        if ($method === order_manager::METHOD_FREE) {
            order_manager::complete_order($order);
        } else if ($method === order_manager::METHOD_OFFLINE) {
            notifier::order_placed($order);
            notifier::order_awaiting_approval($order);
        }

        return order_manager::get($order->id);
    }

    /**
     * The payment method the order uses: free when there is nothing to pay,
     * otherwise the buyer's choice if the store offers it.
     *
     * @param string $method One of the order_manager::METHOD_ constants.
     * @param float $total Order total.
     * @param string $currency Order currency.
     * @return string
     * @throws moodle_exception When the method isn't available.
     */
    protected static function resolve_method(string $method, float $total, string $currency): string {
        if ($total <= 0) {
            return order_manager::METHOD_FREE;
        }

        $available = [
            order_manager::METHOD_ONLINE => store::has_online_payments($currency),
            order_manager::METHOD_OFFLINE => store::offline_enabled(),
        ];

        if (empty($available[$method])) {
            throw new moodle_exception('errormethodunavailable', 'local_learncommerce');
        }

        return $method;
    }
}
