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
 * Core payment subsystem callbacks for store orders.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\payment;

use core_payment\local\entities\payable;
use local_learncommerce\local\order_manager;
use local_learncommerce\local\store;

/**
 * Core payment subsystem callbacks for store orders.
 *
 * Every payment gateway plugin installed on the site (PayPal in core, and community
 * gateways such as Stripe or Razorpay) can take payment for an order through these,
 * with the order id as the item id.
 */
class service_provider implements \core_payment\local\callback\service_provider {
    /**
     * The order's total, currency and the payment account it is paid into.
     *
     * @param string $paymentarea Payment area
     * @param int $itemid Order id
     * @return payable
     */
    public static function get_payable(string $paymentarea, int $itemid): payable {
        $order = order_manager::get($itemid);

        if (!$order || $paymentarea !== store::PAYMENT_AREA) {
            throw new \moodle_exception('errororder', 'local_learncommerce');
        }

        return new payable((float) $order->total, $order->currency, store::get_payment_account_id($order->currency));
    }

    /**
     * Where the buyer lands after paying: the order page, which shows what they bought.
     * An unknown payment area falls back to the buyer's purchases (LearnCommerce Pro) or,
     * without Pro, the shop front page.
     *
     * @param string $paymentarea Payment area
     * @param int $itemid Order id
     * @return \moodle_url
     */
    public static function get_success_url(string $paymentarea, int $itemid): \moodle_url {
        if ($paymentarea !== store::PAYMENT_AREA) {
            return store::pro_installed()
                ? new \moodle_url('/local/learncommerce_pro/purchases.php')
                : new \moodle_url('/local/learncommerce/index.php');
        }

        return new \moodle_url('/local/learncommerce/order.php', ['id' => $itemid, 'paid' => 1]);
    }

    /**
     * Payment received: complete the order and enrol the buyer.
     *
     * @param string $paymentarea Payment area
     * @param int $itemid Order id
     * @param int $paymentid Core payments.id
     * @param int $userid The user who paid
     * @return bool Whether the order is now delivered
     */
    public static function deliver_order(string $paymentarea, int $itemid, int $paymentid, int $userid): bool {
        global $DB;

        $order = order_manager::get($itemid);

        if (!$order || $paymentarea !== store::PAYMENT_AREA || (int) $order->userid !== $userid) {
            return false;
        }

        $gateway = (string) $DB->get_field('payments', 'gateway', ['id' => $paymentid]);

        try {
            order_manager::complete_order($order, $paymentid, $gateway);
        } catch (\moodle_exception $e) {
            debugging('LearnCommerce could not deliver order ' . $itemid . ': ' . $e->getMessage(), DEBUG_NORMAL);

            return false;
        }

        // Also true when an earlier, retried callback already delivered it.
        return order_manager::get($itemid)->status === order_manager::STATUS_COMPLETED;
    }
}
