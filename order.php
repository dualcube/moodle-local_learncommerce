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
 * A buyer's order: pay for it, see payment instructions, or open the courses bought.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_learncommerce\hook\checkout\order_export;
use local_learncommerce\local\hooks;
use local_learncommerce\local\order\order_manager;
use local_learncommerce\local\store\store;
use local_learncommerce\local\store\storefront;

$id = required_param('id', PARAM_INT);
$justpaid = optional_param('paid', 0, PARAM_BOOL);
$autopay = optional_param('pay', 0, PARAM_BOOL);

require_login(null, false);

$order = order_manager::get($id);
$canmanage = has_capability('moodle/site:config', \core\context\system::instance());

if (!$order || ((int) $order->userid !== (int) $USER->id && !$canmanage)) {
    throw new moodle_exception('errororder', 'local_learncommerce');
}

$isowner = (int) $order->userid === (int) $USER->id;
$url = new moodle_url('/local/learncommerce/order.php', ['id' => $order->id]);

storefront::setup_page($url, get_string('orderref', 'local_learncommerce', order_manager::reference($order)));

if ($purchasesurl = store::addon_url('purchases')) {
    $PAGE->navbar->add(get_string('mypurchases', 'local_learncommerce'), $purchasesurl);
}

$PAGE->navbar->add(order_manager::reference($order), $url);

if ($isowner && optional_param('cancelorder', 0, PARAM_BOOL)) {
    require_sesskey();
    order_manager::cancel_order($order, get_string('cancelledbybuyer', 'local_learncommerce'));
    redirect($url, get_string('ordercancelled', 'local_learncommerce'), null, \core\output\notification::NOTIFY_INFO);
}

// Bank transfer orders are approved here, from the link in the "awaiting approval" message. Online
// payments are only ever confirmed by their gateway.
$canapprove = $canmanage && $order->status === order_manager::STATUS_ONHOLD;
$action = optional_param('action', '', PARAM_ALPHA);

if (in_array($action, ['approve', 'cancel'], true)) {
    require_sesskey();

    // Someone else may have dealt with the order since this page was opened.
    $done = false;

    if ($canapprove && $action === 'approve') {
        $done = order_manager::complete_order($order);
    } else if ($canapprove) {
        $done = order_manager::cancel_order($order, get_string('cancelledbystaff', 'local_learncommerce'));
    }

    if (!$done) {
        redirect($url, get_string('errornotonhold', 'local_learncommerce'), null, \core\output\notification::NOTIFY_ERROR);
    }

    $message = get_string($action === 'approve' ? 'orderapproved' : 'ordercancelled', 'local_learncommerce');
    redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

$data = hooks::dispatch(new order_export($order))->get_data();

if ($data === null) {
    throw new moodle_exception('errorneedpro', 'local_learncommerce');
}
$adminurl = store::addon_url('adminorder', ['orderid' => (int) $order->id]);
$canpay = $isowner && $order->status === order_manager::STATUS_PENDING && store::has_online_payments($order->currency);

if ($canpay) {
    // The core_payment modal reads its settings from the button's data attributes.
    $PAGE->requires->js_call_amd('core_payment/gateways_modal', 'init');
}

$context = storefront::base_context('purchases') + [
    'order' => $data,
    'justpaid' => $justpaid && $data['iscompleted'],
    'processing' => $justpaid && !$data['iscompleted'] && $order->status === order_manager::STATUS_PENDING,
    'canpay' => $canpay,
    'autopay' => $canpay && $autopay,
    'stepdone' => $isowner && ($justpaid || $autopay),
    'canapprove' => $canapprove,
    'cancancel' => $isowner && !$canapprove
        && in_array($order->status, [order_manager::STATUS_PENDING, order_manager::STATUS_ONHOLD], true),
    'payment' => $canpay ? [
        'component' => store::COMPONENT,
        'paymentarea' => store::PAYMENT_AREA,
        'itemid' => (int) $order->id,
        'cost' => store::format_price((float) $order->total, $order->currency),
        'description' => get_string('paymentdescription', 'local_learncommerce', (object) [
            'store' => store::get_name(),
            'order' => $data['reference'],
        ]),
        'successurl' => (new moodle_url('/local/learncommerce/order.php', ['id' => $order->id, 'paid' => 1]))->out(false),
    ] : null,
    'instructions' => $order->status === order_manager::STATUS_ONHOLD
        ? format_text((string) store::config('offlineinstructions'), FORMAT_HTML)
        : '',
    'canreceipt' => $data['receipturl'] !== ''
        && in_array($order->status, [order_manager::STATUS_COMPLETED, order_manager::STATUS_REFUNDED], true),
    'actionurl' => $url->out(false),
    'canmanage' => $canmanage && $adminurl !== null,
    'adminurl' => $adminurl ? $adminurl->out(false) : '',
    'shopurl' => (new moodle_url('/local/learncommerce/index.php'))->out(false),
    'actionsextrahtml' => storefront::extra_html('order', 'actions', ['order' => $order]),
    'mainextrahtml' => storefront::extra_html('order', 'main', ['order' => $order]),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_learncommerce/order', $context);
echo $OUTPUT->footer();
