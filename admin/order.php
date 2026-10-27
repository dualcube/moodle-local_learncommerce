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
 * Order details for store managers: approve, cancel, refund and manage course access.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_learncommerce\local\order_manager;

$id = required_param('id', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

admin_externalpage_setup('local_learncommerce_orders', '', ['id' => $id], '/local/learncommerce/admin/order.php');

$order = order_manager::get($id);

if (!$order) {
    throw new moodle_exception('errororder', 'local_learncommerce');
}

$pageurl = new moodle_url('/local/learncommerce/admin/order.php', ['id' => $order->id]);

if ($action !== '') {
    require_sesskey();

    $notes = optional_param('notes', '', PARAM_TEXT);
    $message = '';

    switch ($action) {
        case 'approve':
            order_manager::complete_order($order, 0, '');
            $message = get_string('orderapproved', 'local_learncommerce');
            break;

        case 'cancel':
            order_manager::cancel_order($order, $notes);
            $message = get_string('ordercancelled', 'local_learncommerce');
            break;

        case 'refund':
            order_manager::mark_refunded($order, optional_param('revokeaccess', 0, PARAM_BOOL), $notes);
            $message = get_string('orderrefunded', 'local_learncommerce');
            break;

        case 'enrol':
        case 'unenrol':
            $item = $DB->get_record(
                order_manager::ITEM_TABLE,
                ['id' => required_param('itemid', PARAM_INT), 'orderid' => $order->id],
                '*',
                MUST_EXIST
            );

            if ($action === 'enrol') {
                order_manager::grant_access($order, $item);
            } else {
                order_manager::revoke_access($order, $item);
            }

            $message = get_string($action === 'enrol' ? 'accessgranted' : 'accessrevoked', 'local_learncommerce');
            break;
    }

    redirect($pageurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

$data = order_manager::export_order($order);
$buyer = $order->userid ? core_user::get_user($order->userid) : null;
$iscompleted = $order->status === order_manager::STATUS_COMPLETED;
$isopen = in_array($order->status, [order_manager::STATUS_PENDING, order_manager::STATUS_ONHOLD], true);

foreach ($data['items'] as $key => $item) {
    $data['items'][$key]['canenrol'] = $iscompleted && !$item['enrolled'];
    $data['items'][$key]['canunenrol'] = $iscompleted && $item['enrolled'];
}

$context = $data + [
    'sesskey' => sesskey(),
    'actionurl' => $pageurl->out(false),
    'buyername' => $buyer ? fullname($buyer) : get_string('deleteduser', 'local_learncommerce'),
    'buyeremail' => $buyer ? $buyer->email : '',
    'buyerurl' => $buyer ? (new moodle_url('/user/profile.php', ['id' => $buyer->id]))->out(false) : '',
    'paymentid' => $order->paymentid ? (int) $order->paymentid : '',
    'notes' => $order->notes ? nl2br(s($order->notes)) : '',
    'canapprove' => $isopen,
    'cancancel' => $isopen,
    'canrefund' => $iscompleted,
    'ordersurl' => (new moodle_url('/local/learncommerce/admin/orders.php'))->out(false),
];

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('orderref', 'local_learncommerce', $data['reference']));
echo $OUTPUT->render_from_template('local_learncommerce/admin_order', $context);
echo $OUTPUT->footer();
