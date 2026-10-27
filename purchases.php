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
 * My purchases: courses bought, orders with receipts, and the wishlist.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_learncommerce\local\cart;
use local_learncommerce\local\catalogue;
use local_learncommerce\local\order_manager;
use local_learncommerce\local\product;
use local_learncommerce\local\store;
use local_learncommerce\local\storefront;
use local_learncommerce\local\wishlist;

require_login(null, false);

// Purchases belong to a real account, never the shared guest user.
if (isguestuser()) {
    redirect(get_login_url());
}

$tab = optional_param('tab', 'courses', PARAM_ALPHA);

if (!in_array($tab, ['courses', 'orders', 'wishlist'], true)) {
    $tab = 'courses';
}

$url = new moodle_url('/local/learncommerce/purchases.php', ['tab' => $tab]);
storefront::setup_page($url, get_string('mypurchases', 'local_learncommerce'));
$PAGE->navbar->add(get_string('mypurchases', 'local_learncommerce'), $url);

$cart = cart::for_current_user();
$orders = order_manager::get_user_orders((int) $USER->id);

$context = storefront::base_context('purchases', $cart) + [
    'tabs' => [],
    'iscourses' => $tab === 'courses',
    'isorders' => $tab === 'orders',
    'iswishlist' => $tab === 'wishlist',
    'returnurl' => $url->out_as_local_url(false),
    'shopurl' => (new moodle_url('/local/learncommerce/index.php'))->out(false),
    'mainextrahtml' => storefront::extra_html('purchases', 'main', ['tab' => $tab]),
];

foreach (['courses', 'orders', 'wishlist'] as $tabname) {
    $context['tabs'][] = [
        'label' => get_string('tab_' . $tabname, 'local_learncommerce'),
        'url' => (new moodle_url('/local/learncommerce/purchases.php', ['tab' => $tabname]))->out(false),
        'active' => $tabname === $tab,
    ];
}

if ($tab === 'courses') {
    $courses = [];

    foreach ($orders as $order) {
        if ($order->status !== order_manager::STATUS_COMPLETED) {
            continue;
        }

        foreach (order_manager::get_items($order->id) as $item) {
            if (isset($courses[$item->courseid]) || !$DB->record_exists('course', ['id' => $item->courseid])) {
                continue;
            }

            $courses[$item->courseid] = [
                'name' => format_string($item->coursename),
                'courseurl' => (new moodle_url('/course/view.php', ['id' => $item->courseid]))->out(false),
                'cover' => catalogue::export_cover(get_course($item->courseid), format_string($item->coursename)),
                'access' => order_manager::describe_item_access($item),
                'active' => $item->enrolled && (!$item->timeend || $item->timeend > time()),
                'reference' => order_manager::reference($order),
                'orderurl' => (new moodle_url('/local/learncommerce/order.php', ['id' => $order->id]))->out(false),
            ];
        }
    }

    $context['courses'] = array_values($courses);
    $context['hascourses'] = !empty($courses);
}

if ($tab === 'orders') {
    $context['orders'] = [];

    foreach ($orders as $order) {
        $context['orders'][] = [
            'reference' => order_manager::reference($order),
            'date' => userdate($order->timecreated, get_string('strftimedatefullshort', 'langconfig')),
            'itemcount' => count(order_manager::get_items($order->id)),
            'total' => store::format_price((float) $order->total, $order->currency),
            'status' => order_manager::export_status($order->status),
            'url' => (new moodle_url('/local/learncommerce/order.php', ['id' => $order->id]))->out(false),
            'receipturl' => in_array($order->status, [order_manager::STATUS_COMPLETED, order_manager::STATUS_REFUNDED], true)
                ? (new moodle_url('/local/learncommerce/receipt.php', ['id' => $order->id]))->out(false)
                : '',
        ];
    }

    $context['hasorders'] = !empty($context['orders']);
}

if ($tab === 'wishlist') {
    $courseids = wishlist::get_courseids((int) $USER->id);
    $products = product::get_by_courses($courseids);
    $state = catalogue::get_user_state($courseids, $cart);
    $cards = [];

    foreach ($courseids as $courseid) {
        $product = $products[$courseid] ?? null;

        if (!product::is_available($product)) {
            continue;
        }

        $course = get_course($courseid);
        $category = core_course_category::get($course->category, IGNORE_MISSING, true);
        $course->categoryname = $category ? $category->name : '';
        $cards[] = catalogue::export_card($course, $product, $state[$courseid]);
    }

    $context['cards'] = $cards;
    $context['hascards'] = !empty($cards);
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_learncommerce/purchases', $context);
echo $OUTPUT->footer();
