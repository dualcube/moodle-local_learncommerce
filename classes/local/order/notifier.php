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
 * Buyer and admin notifications, built from the editable email templates.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\order;

use core_user;
use local_learncommerce\local\store\store;
use moodle_url;

/**
 * Buyer and admin notifications, built from the editable email templates.
 *
 * Messages go through Moodle's message API, so users can choose email, popup or
 * both under their notification preferences.
 */
class notifier {
    /** @var string[] Templates the admin can edit under Settings > Emails. */
    public const TEMPLATES = ['orderplaced', 'orderpaid', 'enrolment', 'expiryreminder'];

    /** @var string[] Placeholders every template can use. */
    public const PLACEHOLDERS = [
        '{firstname}', '{lastname}', '{fullname}', '{storename}', '{siteurl}',
        '{orderref}', '{orderdate}', '{ordertotal}', '{orderitems}', '{orderurl}', '{paymentinstructions}',
        '{coursename}', '{courseurl}', '{accessend}',
    ];

    /**
     * Order placed with offline payment: tell the buyer how to pay.
     *
     * @param \stdClass $order
     */
    public static function order_placed(\stdClass $order): void {
        self::send_to_buyer('orderplaced', $order);
    }

    /**
     * Order paid: send the receipt.
     *
     * @param \stdClass $order
     */
    public static function order_paid(\stdClass $order): void {
        self::send_to_buyer('orderpaid', $order);
    }

    /**
     * Access granted to one course.
     *
     * @param \stdClass $order
     * @param \stdClass $item
     */
    public static function enrolment(\stdClass $order, \stdClass $item): void {
        self::send_to_buyer('enrolment', $order, $item);
    }

    /**
     * Course access is about to end.
     *
     * @param \stdClass $order
     * @param \stdClass $item
     */
    public static function expiry_reminder(\stdClass $order, \stdClass $item): void {
        self::send_to_buyer('expiryreminder', $order, $item);
    }

    /**
     * Tell order managers an offline order needs approving.
     *
     * @param \stdClass $order
     */
    public static function order_awaiting_approval(\stdClass $order): void {
        $buyer = core_user::get_user($order->userid);

        if (!$buyer) {
            return;
        }

        $managers = self::get_staff('moodle/site:config');

        $url = store::addon_url('adminorder', ['orderid' => (int) $order->id])
            ?? new moodle_url('/local/learncommerce/order.php', ['id' => $order->id]);
        $a = (object) [
            'orderref' => order_manager::reference($order),
            'buyer' => fullname($buyer),
            'total' => store::format_price((float) $order->total, $order->currency),
            'url' => $url->out(false),
        ];

        foreach ($managers as $manager) {
            self::send(
                'orderawaitingapproval',
                $manager,
                get_string('email_awaitingapproval_subject', 'local_learncommerce', $a),
                get_string('email_awaitingapproval_body', 'local_learncommerce', $a),
                $url,
                $a->orderref
            );
        }
    }

    /**
     * Who to tell about something that needs a store manager: everyone with the capability, and the
     * site admins, whom get_users_by_capability() leaves out.
     *
     * @param string $capability
     * @return \stdClass[] Users, keyed by id.
     */
    public static function get_staff(string $capability): array {
        return get_users_by_capability(\core\context\system::instance(), $capability, 'u.*', 'u.id ASC') + get_admins();
    }

    /**
     * Render one of the editable templates for the order's buyer and send it.
     *
     * @param string $template One of self::TEMPLATES.
     * @param \stdClass $order
     * @param \stdClass|null $item For course-specific templates.
     */
    protected static function send_to_buyer(string $template, \stdClass $order, ?\stdClass $item = null): void {
        $buyer = $order->userid ? core_user::get_user($order->userid) : null;

        if (!$buyer || $buyer->deleted) {
            return;
        }

        $values = self::get_placeholder_values($order, $buyer, $item);
        [$subject, $body] = self::render_template($template, $values);

        $url = $item && $template !== 'orderplaced'
            ? new moodle_url('/course/view.php', ['id' => $item->courseid])
            : new moodle_url('/local/learncommerce/order.php', ['id' => $order->id]);

        $urlname = $item ? format_string($item->coursename) : order_manager::reference($order);

        self::send($template, $buyer, $subject, $body, $url, $urlname);
    }

    /**
     * Subject and HTML body for a template, with placeholders replaced.
     *
     * @param string $template One of self::TEMPLATES.
     * @param array $values Placeholder => already-escaped value.
     * @return string[] [subject, body]
     */
    public static function render_template(string $template, array $values): array {
        $subject = trim((string) store::config('email_' . $template . '_subject'));
        $body = trim((string) store::config('email_' . $template . '_body'));

        if ($subject === '') {
            $subject = get_string('email_' . $template . '_subject_default', 'local_learncommerce');
        }

        if ($body === '') {
            $body = get_string('email_' . $template . '_body_default', 'local_learncommerce');
        }

        // Subjects are plain text, so they get the plain versions of the values.
        $plainvalues = array_map(static function ($value) {
            return html_to_text($value, 0, false);
        }, $values);

        return [trim(strtr($subject, $plainvalues)), strtr($body, $values)];
    }

    /**
     * HTML-safe values for every placeholder.
     *
     * @param \stdClass $order
     * @param \stdClass $buyer
     * @param \stdClass|null $item
     * @return array Placeholder => value.
     */
    public static function get_placeholder_values(\stdClass $order, \stdClass $buyer, ?\stdClass $item = null): array {
        global $CFG;

        $itemlist = [];

        foreach (order_manager::get_items($order->id) as $orderitem) {
            $itemlist[] = s(format_string($orderitem->coursename)) . ' - '
                . store::format_price((float) $orderitem->total, $order->currency);
        }

        $instructions = $order->paymentmethod === order_manager::METHOD_OFFLINE
            ? format_text((string) store::config('offlineinstructions'), FORMAT_HTML)
            : '';

        $accessend = '';

        if ($item) {
            $accessend = $item->timeend
                ? userdate($item->timeend, get_string('strftimedate', 'langconfig'))
                : get_string('accesslifetime', 'local_learncommerce');
        }

        return [
            '{firstname}' => s($buyer->firstname),
            '{lastname}' => s($buyer->lastname),
            '{fullname}' => s(fullname($buyer)),
            '{storename}' => s(store::get_name()),
            '{siteurl}' => $CFG->wwwroot,
            '{orderref}' => order_manager::reference($order),
            '{orderdate}' => userdate($order->timecreated, get_string('strftimedate', 'langconfig')),
            '{ordertotal}' => store::format_price((float) $order->total, $order->currency),
            '{orderitems}' => \html_writer::alist($itemlist),
            '{orderurl}' => (new moodle_url('/local/learncommerce/order.php', ['id' => $order->id]))->out(false),
            '{paymentinstructions}' => $instructions,
            '{coursename}' => $item ? s(format_string($item->coursename)) : '',
            '{courseurl}' => $item ? (new moodle_url('/course/view.php', ['id' => $item->courseid]))->out(false) : '',
            '{accessend}' => $accessend,
        ];
    }

    /**
     * Send a message from the no-reply user.
     *
     * @param string $provider Message provider name from db/messages.php.
     * @param \stdClass $userto
     * @param string $subject
     * @param string $bodyhtml
     * @param moodle_url $url
     * @param string $urlname
     */
    protected static function send(
        string $provider,
        \stdClass $userto,
        string $subject,
        string $bodyhtml,
        moodle_url $url,
        string $urlname
    ): void {
        $message = new \core\message\message();
        $message->component = store::COMPONENT;
        $message->name = $provider;
        $message->userfrom = core_user::get_noreply_user();
        $message->userto = $userto;
        $message->subject = $subject;
        $message->fullmessage = html_to_text($bodyhtml);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = $bodyhtml;
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        $message->contexturlname = $urlname;
        $message->courseid = SITEID;

        try {
            message_send($message);
        } catch (\moodle_exception $e) {
            // A mail server failure must not undo or interrupt the order that triggered the message.
            debugging("Notification {$provider} to user {$userto->id} not sent: " . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Commit a transaction that may have queued messages, such as course welcome emails
     * sent on enrolment. Moodle sends those straight after the commit, so the data is
     * already saved when one fails; that failure is logged instead of thrown.
     *
     * @param \moodle_transaction $transaction
     * @throws \dml_exception When the commit itself fails.
     */
    public static function commit(\moodle_transaction $transaction): void {
        try {
            $transaction->allow_commit();
        } catch (\dml_exception $e) {
            throw $e;
        } catch (\moodle_exception $e) {
            debugging('Queued message not sent: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
