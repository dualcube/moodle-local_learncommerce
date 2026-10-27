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
 * Orders list, filterable by status and searchable by buyer or order number.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_learncommerce\local\order_manager;
use local_learncommerce\local\store;

$status = optional_param('status', '', PARAM_ALPHA);
$search = optional_param('search', '', PARAM_NOTAGS);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 30;

admin_externalpage_setup('local_learncommerce_orders', '', array_filter(['status' => $status, 'search' => $search]));

$baseurl = new moodle_url('/local/learncommerce/admin/orders.php', array_filter(['status' => $status, 'search' => $search]));

$where = ['1 = 1'];
$params = [];

if (in_array($status, order_manager::get_statuses(), true)) {
    $where[] = 'o.status = :status';
    $params['status'] = $status;
}

$search = trim($search);

if ($search !== '') {
    // An order number such as "LC-000042" or "42" finds the order by number; anything else searches the buyer.
    $orderid = (int) preg_replace('/^LC-0*/i', '', $search);

    $searchsql = [
        $DB->sql_like('u.email', ':search1', false),
        $DB->sql_like($DB->sql_fullname('u.firstname', 'u.lastname'), ':search2', false),
    ];
    $params['search1'] = '%' . $DB->sql_like_escape($search) . '%';
    $params['search2'] = $params['search1'];

    if ($orderid > 0) {
        $searchsql[] = 'o.id = :orderid';
        $params['orderid'] = $orderid;
    }

    $where[] = '(' . implode(' OR ', $searchsql) . ')';
}

$userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
$from = '{local_learncommerce_orders} o LEFT JOIN {user} u ON u.id = o.userid';
$wheresql = implode(' AND ', $where);

$total = $DB->count_records_sql("SELECT COUNT(1) FROM $from WHERE $wheresql", $params);
$orders = $DB->get_records_sql(
    "SELECT o.*, u.email, $userfields
       FROM $from
      WHERE $wheresql
   ORDER BY o.timecreated DESC, o.id DESC",
    $params,
    $page * $perpage,
    $perpage
);

$table = new html_table();
$table->head = [
    get_string('order', 'local_learncommerce'),
    get_string('date'),
    get_string('buyer', 'local_learncommerce'),
    get_string('total', 'local_learncommerce'),
    get_string('paymentmethod', 'local_learncommerce'),
    get_string('status'),
];
$table->attributes['class'] = 'generaltable local-learncommerce-orders';

$badgeclasses = [
    'success' => 'bg-success text-bg-success badge-success',
    'warning' => 'bg-warning text-bg-warning badge-warning',
    'info' => 'bg-info text-bg-info badge-info',
    'error' => 'bg-danger text-bg-danger badge-danger',
    'muted' => 'bg-secondary text-bg-secondary badge-secondary',
];

foreach ($orders as $order) {
    $statusdata = order_manager::export_status($order->status);
    $buyer = $order->userid
        ? html_writer::link(new moodle_url('/user/profile.php', ['id' => $order->userid]), fullname($order))
            . html_writer::div(s($order->email), 'small text-muted')
        : get_string('deleteduser', 'local_learncommerce');

    $table->data[] = [
        html_writer::link(
            new moodle_url('/local/learncommerce/admin/order.php', ['id' => $order->id]),
            order_manager::reference($order)
        ),
        userdate($order->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
        $buyer,
        store::format_price((float) $order->total, $order->currency),
        order_manager::get_method_label($order->paymentmethod),
        html_writer::span($statusdata['label'], 'badge ' . $badgeclasses[$statusdata['tone']]),
    ];
}

$statuses = ['' => get_string('allstatuses', 'local_learncommerce')];

foreach (order_manager::get_statuses() as $option) {
    $statuses[$option] = order_manager::get_status_label($option);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('orders', 'local_learncommerce'));

echo html_writer::start_tag('form', ['method' => 'get', 'action' => $baseurl->out_omit_querystring(),
    'class' => 'd-flex flex-wrap gap-2 mb-3 form-inline']);
echo html_writer::empty_tag('input', ['type' => 'search', 'name' => 'search', 'value' => $search,
    'class' => 'form-control me-2 mr-2', 'placeholder' => get_string('searchorders', 'local_learncommerce'),
    'aria-label' => get_string('searchorders', 'local_learncommerce')]);
echo html_writer::select($statuses, 'status', $status, false, ['class' => 'form-select custom-select me-2 mr-2',
    'aria-label' => get_string('status')]);
echo html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('filter'), 'class' => 'btn btn-secondary']);
echo html_writer::end_tag('form');

if ($total) {
    echo html_writer::table($table);
    echo $OUTPUT->paging_bar($total, $page, $perpage, $baseurl);
} else {
    echo $OUTPUT->notification(get_string('noorders', 'local_learncommerce'), 'info');
}

echo $OUTPUT->footer();
