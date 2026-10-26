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
 * Order lifecycle: place, complete, cancel, refund.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local;

use local_learncommerce\event\order_cancelled;
use local_learncommerce\event\order_created;
use local_learncommerce\event\order_paid;
use local_learncommerce\event\order_refunded;
use moodle_exception;
use moodle_url;

/**
 * Order lifecycle: place, complete, cancel, refund.
 *
 * pending   - placed, waiting for an online payment.
 * onhold    - placed with bank transfer / offline payment, waiting for an admin to approve.
 * completed - paid (or free) and access granted.
 * cancelled - abandoned or rejected; no access was granted.
 * refunded  - marked refunded by an admin; access optionally removed.
 */
class order_manager {
    /** @var string Orders table. */
    public const TABLE = 'local_learncommerce_orders';

    /** @var string Order items table. */
    public const ITEM_TABLE = 'local_learncommerce_item';

    /** @var string Waiting for online payment. */
    public const STATUS_PENDING = 'pending';

    /** @var string Waiting for an admin to confirm an offline payment. */
    public const STATUS_ONHOLD = 'onhold';

    /** @var string Paid and delivered. */
    public const STATUS_COMPLETED = 'completed';

    /** @var string Cancelled before payment. */
    public const STATUS_CANCELLED = 'cancelled';

    /** @var string Refunded after payment. */
    public const STATUS_REFUNDED = 'refunded';

    /** @var string Paid through a core payment gateway. */
    public const METHOD_ONLINE = 'online';

    /** @var string Bank transfer or other offline payment, approved by an admin. */
    public const METHOD_OFFLINE = 'offline';

    /** @var string Nothing to pay. */
    public const METHOD_FREE = 'free';

    /**
     * Every status, in lifecycle order.
     *
     * @return string[]
     */
    public static function get_statuses(): array {
        return [
            self::STATUS_PENDING,
            self::STATUS_ONHOLD,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
            self::STATUS_REFUNDED,
        ];
    }

    /**
     * Human order number, e.g. "LC-000042".
     *
     * @param \stdClass $order
     * @return string
     */
    public static function reference(\stdClass $order): string {
        return 'LC-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Load an order.
     *
     * @param int $id
     * @return \stdClass|null
     */
    public static function get(int $id): ?\stdClass {
        global $DB;

        return $DB->get_record(self::TABLE, ['id' => $id]) ?: null;
    }

    /**
     * Load an order's items.
     *
     * @param int $orderid
     * @return \stdClass[]
     */
    public static function get_items(int $orderid): array {
        global $DB;

        return $DB->get_records(self::ITEM_TABLE, ['orderid' => $orderid], 'id');
    }

    /**
     * Turn the cart into an order.
     *
     * Free orders complete straight away; offline orders go on hold for an admin;
     * online orders stay pending until the payment gateway calls deliver_order().
     *
     * @param cart $cart Must belong to a signed-in user.
     * @param string $method One of the METHOD_ constants; ignored for free orders.
     * @return \stdClass The order.
     * @throws moodle_exception When the cart is empty or the method isn't available.
     */
    public static function place_order(cart $cart, string $method): \stdClass {
        global $DB;

        $userid = $cart->get_userid();

        if (!$userid) {
            throw new moodle_exception('errorloginrequired', 'local_learncommerce');
        }

        $summary = $cart->get_summary();

        if (!$summary['lines']) {
            throw new moodle_exception('errorcartempty', 'local_learncommerce');
        }

        $totals = $summary['totals'];

        if ($totals['total'] <= 0) {
            $method = self::METHOD_FREE;
        } else if ($method === self::METHOD_ONLINE && !store::has_online_payments()) {
            throw new moodle_exception('errormethodunavailable', 'local_learncommerce');
        } else if ($method === self::METHOD_OFFLINE && !store::offline_enabled()) {
            throw new moodle_exception('errormethodunavailable', 'local_learncommerce');
        } else if (!in_array($method, [self::METHOD_ONLINE, self::METHOD_OFFLINE], true)) {
            throw new moodle_exception('errormethodunavailable', 'local_learncommerce');
        }

        $now = time();
        $transaction = $DB->start_delegated_transaction();

        $order = (object) [
            'userid' => $userid,
            'status' => $method === self::METHOD_OFFLINE ? self::STATUS_ONHOLD : self::STATUS_PENDING,
            'paymentmethod' => $method,
            'currency' => store::get_currency(),
            'subtotal' => $totals['subtotal'],
            'discount' => $totals['discount'],
            'tax' => $totals['tax'],
            'total' => $totals['total'],
            'taxrate' => $totals['taxrate'],
            'taxinclusive' => $totals['taxinclusive'] ? 1 : 0,
            'couponid' => $summary['coupon']->id ?? null,
            'couponcode' => $summary['coupon']->code ?? null,
            'usermodified' => $userid,
            'timecreated' => $now,
            'timemodified' => $now,
            'timepaid' => 0,
        ];
        $order->id = $DB->insert_record(self::TABLE, $order);

        foreach ($totals['lines'] as $line) {
            $DB->insert_record(self::ITEM_TABLE, (object) [
                'orderid' => $order->id,
                'courseid' => $line['courseid'],
                'coursename' => \core_text::substr($line['coursename'], 0, 255),
                'price' => $line['price'],
                'discount' => $line['discount'],
                'total' => $line['total'],
                'durationdays' => $line['durationdays'],
                'enrolled' => 0,
                'timestart' => 0,
                'timeend' => 0,
                'expirynotified' => 0,
                'timecreated' => $now,
            ]);
        }

        $transaction->allow_commit();
        $cart->clear();

        order_created::create([
            'objectid' => $order->id,
            'relateduserid' => $userid,
            'context' => \core\context\system::instance(),
            'other' => ['method' => $method, 'total' => (float) $order->total, 'currency' => $order->currency],
        ])->trigger();

        if ($method === self::METHOD_FREE) {
            self::complete_order($order);
        } else if ($method === self::METHOD_OFFLINE) {
            notifier::order_placed($order);
            notifier::order_awaiting_approval($order);
        }

        return self::get($order->id);
    }

    /**
     * Mark an order paid and give the buyer access to every course in it.
     *
     * Safe to call twice: an order that is already completed is left alone, so a
     * retried gateway callback never enrols or emails twice.
     *
     * @param \stdClass $order
     * @param int $paymentid Core payments.id for online payments.
     * @param string $gateway Gateway that took the payment.
     * @return bool Whether this call completed the order.
     */
    public static function complete_order(\stdClass $order, int $paymentid = 0, string $gateway = ''): bool {
        global $DB, $USER;

        $transaction = $DB->start_delegated_transaction();
        $current = $DB->get_record(self::TABLE, ['id' => $order->id], '*', MUST_EXIST);

        if (!in_array($current->status, [self::STATUS_PENDING, self::STATUS_ONHOLD], true)) {
            $transaction->allow_commit();

            return false;
        }

        $now = time();
        $current->status = self::STATUS_COMPLETED;
        $current->timepaid = $now;
        $current->timemodified = $now;
        $current->usermodified = isloggedin() ? $USER->id : $current->userid;

        if ($paymentid) {
            $current->paymentid = $paymentid;
        }

        if ($gateway !== '') {
            $current->gateway = $gateway;
        }

        $DB->update_record(self::TABLE, $current);

        if ($current->couponid) {
            coupon::record_use((int) $current->couponid);
        }

        $items = self::get_items($current->id);

        foreach ($items as $item) {
            self::grant_access($current, $item);
        }

        $transaction->allow_commit();

        order_paid::create([
            'objectid' => $current->id,
            'relateduserid' => $current->userid,
            'context' => \core\context\system::instance(),
            'other' => ['method' => $current->paymentmethod, 'total' => (float) $current->total, 'currency' => $current->currency],
        ])->trigger();

        notifier::order_paid($current);

        foreach (self::get_items($current->id) as $item) {
            if ($item->enrolled) {
                notifier::enrolment($current, $item);
            }
        }

        return true;
    }

    /**
     * Enrol the buyer for one item and record the access granted.
     *
     * @param \stdClass $order
     * @param \stdClass $item
     */
    public static function grant_access(\stdClass $order, \stdClass $item): void {
        global $DB;

        if (!$order->userid || !$DB->record_exists('course', ['id' => $item->courseid])) {
            return;
        }

        $access = enrolment::enrol((int) $item->courseid, (int) $order->userid, (int) $item->durationdays);

        $DB->update_record(self::ITEM_TABLE, (object) [
            'id' => $item->id,
            'enrolled' => 1,
            'timestart' => $access['timestart'],
            'timeend' => $access['timeend'],
            'expirynotified' => 0,
        ]);
    }

    /**
     * Remove the access an item granted.
     *
     * @param \stdClass $order
     * @param \stdClass $item
     */
    public static function revoke_access(\stdClass $order, \stdClass $item): void {
        global $DB;

        if ($order->userid && $DB->record_exists('course', ['id' => $item->courseid])) {
            enrolment::unenrol((int) $item->courseid, (int) $order->userid);
        }

        $DB->set_field(self::ITEM_TABLE, 'enrolled', 0, ['id' => $item->id]);
    }

    /**
     * Cancel an order that was never paid.
     *
     * @param \stdClass $order
     * @param string $notes Optional reason, kept on the order.
     * @return bool Whether the order was cancelled.
     */
    public static function cancel_order(\stdClass $order, string $notes = ''): bool {
        global $DB, $USER;

        if (!in_array($order->status, [self::STATUS_PENDING, self::STATUS_ONHOLD], true)) {
            return false;
        }

        $DB->update_record(self::TABLE, (object) [
            'id' => $order->id,
            'status' => self::STATUS_CANCELLED,
            'notes' => self::append_note($order, $notes),
            'usermodified' => isloggedin() ? $USER->id : 0,
            'timemodified' => time(),
        ]);

        order_cancelled::create([
            'objectid' => $order->id,
            'relateduserid' => $order->userid ?: null,
            'context' => \core\context\system::instance(),
        ])->trigger();

        return true;
    }

    /**
     * Record that a completed order was refunded outside Moodle (in the gateway's
     * dashboard or by bank transfer). This plugin never moves money itself.
     *
     * @param \stdClass $order
     * @param bool $revokeaccess Also unenrol the buyer from the order's courses.
     * @param string $notes Optional reason, kept on the order.
     * @return bool Whether the order was marked refunded.
     */
    public static function mark_refunded(\stdClass $order, bool $revokeaccess, string $notes = ''): bool {
        global $DB, $USER;

        if ($order->status !== self::STATUS_COMPLETED) {
            return false;
        }

        if ($revokeaccess) {
            foreach (self::get_items($order->id) as $item) {
                if ($item->enrolled) {
                    self::revoke_access($order, $item);
                }
            }
        }

        $DB->update_record(self::TABLE, (object) [
            'id' => $order->id,
            'status' => self::STATUS_REFUNDED,
            'notes' => self::append_note($order, $notes),
            'usermodified' => $USER->id,
            'timemodified' => time(),
        ]);

        order_refunded::create([
            'objectid' => $order->id,
            'relateduserid' => $order->userid ?: null,
            'context' => \core\context\system::instance(),
            'other' => ['revokeaccess' => $revokeaccess],
        ])->trigger();

        return true;
    }

    /**
     * Add a dated line to the order's admin notes.
     *
     * @param \stdClass $order
     * @param string $note
     * @return string|null The notes, including the new line.
     */
    protected static function append_note(\stdClass $order, string $note): ?string {
        $note = trim($note);

        if ($note === '') {
            return $order->notes ?? null;
        }

        $line = userdate(time(), get_string('strftimedatetimeshort', 'langconfig')) . ': ' . $note;

        return trim(($order->notes ?? '') . "\n" . $line);
    }

    /**
     * Translated status name.
     *
     * @param string $status
     * @return string
     */
    public static function get_status_label(string $status): string {
        return get_string('status_' . $status, 'local_learncommerce');
    }

    /**
     * Translated payment method name.
     *
     * @param string $method
     * @return string
     */
    public static function get_method_label(string $method): string {
        return get_string('method_' . $method, 'local_learncommerce');
    }

    /**
     * Status data for the badge templates.
     *
     * @param string $status
     * @return array{label: string, tone: string, key: string}
     */
    public static function export_status(string $status): array {
        $tones = [
            self::STATUS_PENDING => 'info',
            self::STATUS_ONHOLD => 'warning',
            self::STATUS_COMPLETED => 'success',
            self::STATUS_CANCELLED => 'muted',
            self::STATUS_REFUNDED => 'error',
        ];

        return [
            'key' => $status,
            'label' => self::get_status_label($status),
            'tone' => $tones[$status] ?? 'muted',
        ];
    }

    /**
     * Template data for an order: header, lines and totals.
     *
     * @param \stdClass $order
     * @return array
     */
    public static function export_order(\stdClass $order): array {
        $currency = $order->currency;
        $taxsettings = store::get_tax_settings();
        $items = [];

        foreach (self::get_items($order->id) as $item) {
            $items[] = [
                'id' => (int) $item->id,
                'courseid' => (int) $item->courseid,
                'coursename' => format_string($item->coursename),
                'courseurl' => (new moodle_url('/course/view.php', ['id' => $item->courseid]))->out(false),
                'price' => store::format_price((float) $item->price, $currency),
                'discount' => (float) $item->discount > 0 ? store::format_price((float) $item->discount, $currency) : '',
                'total' => store::format_price((float) $item->total, $currency),
                'enrolled' => (bool) $item->enrolled,
                'access' => self::describe_item_access($item),
            ];
        }

        return [
            'id' => (int) $order->id,
            'reference' => self::reference($order),
            'date' => userdate($order->timecreated, get_string('strftimedatetime', 'langconfig')),
            'datepaid' => $order->timepaid ? userdate($order->timepaid, get_string('strftimedatetime', 'langconfig')) : '',
            'status' => self::export_status($order->status),
            'iscompleted' => $order->status === self::STATUS_COMPLETED,
            'ispending' => $order->status === self::STATUS_PENDING,
            'isonhold' => $order->status === self::STATUS_ONHOLD,
            'method' => self::get_method_label($order->paymentmethod),
            'gateway' => $order->gateway ? get_string('pluginname', 'paygw_' . $order->gateway) : '',
            'items' => $items,
            'subtotal' => store::format_price((float) $order->subtotal, $currency),
            'hasdiscount' => (float) $order->discount > 0,
            'discount' => store::format_price((float) $order->discount, $currency),
            'couponcode' => $order->couponcode ?? '',
            'hastax' => (float) $order->tax > 0,
            'tax' => store::format_price((float) $order->tax, $currency),
            'taxlabel' => $taxsettings['label'],
            'taxrate' => format_float((float) $order->taxrate, -1),
            'taxinclusive' => (bool) $order->taxinclusive,
            'total' => store::format_price((float) $order->total, $currency),
            'url' => (new moodle_url('/local/learncommerce/order.php', ['id' => $order->id]))->out(false),
            'receipturl' => (new moodle_url('/local/learncommerce/receipt.php', ['id' => $order->id]))->out(false),
        ];
    }

    /**
     * "Lifetime access", "Access until 3 March 2027", "Access removed", or "" before payment.
     *
     * @param \stdClass $item
     * @return string
     */
    public static function describe_item_access(\stdClass $item): string {
        if (!$item->timestart) {
            return '';
        }

        if (!$item->enrolled) {
            return get_string('accessremoved', 'local_learncommerce');
        }

        if (!$item->timeend) {
            return get_string('accesslifetime', 'local_learncommerce');
        }

        $date = userdate($item->timeend, get_string('strftimedate', 'langconfig'));

        return get_string($item->timeend < time() ? 'accessended' : 'accessuntil', 'local_learncommerce', $date);
    }

    /**
     * A user's orders, newest first.
     *
     * @param int $userid
     * @return \stdClass[]
     */
    public static function get_user_orders(int $userid): array {
        global $DB;

        return $DB->get_records(self::TABLE, ['userid' => $userid], 'timecreated DESC, id DESC');
    }
}
