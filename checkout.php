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
 * Checkout: create an account if needed, choose how to pay and place the order.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The storefront is public like the site front page; login is only required when the site forces it.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/authlib.php');
require_once($CFG->dirroot . '/login/lib.php');
require_once($CFG->dirroot . '/user/editlib.php');

use local_learncommerce\form\account_form;
use local_learncommerce\local\store\account;
use local_learncommerce\local\order\cart;
use local_learncommerce\local\order\cart_view;
use local_learncommerce\local\order\checkout;
use local_learncommerce\local\order\order_manager;
use local_learncommerce\local\store\store;
use local_learncommerce\local\store\storefront;

$url = new moodle_url('/local/learncommerce/checkout.php');
$loggedin = isloggedin() && !isguestuser();

// Visitors may only stay signed out here if the store lets them create an account at checkout.
if (!empty($CFG->forcelogin) || (!$loggedin && !store::guest_checkout_enabled())) {
    require_login(null, false);
}

storefront::setup_page($url, get_string('checkout', 'local_learncommerce'));
$PAGE->navbar->add(get_string('cart', 'local_learncommerce'), new moodle_url('/local/learncommerce/cart.php'));
$PAGE->navbar->add(get_string('checkout', 'local_learncommerce'), $url);

$cart = cart::for_current_user();

if (!$cart->count()) {
    redirect(new moodle_url('/local/learncommerce/cart.php'));
}

$accountformhtml = '';

if (!$loggedin) {
    $form = new account_form($url);

    // The sign-up plugin brings the buyer back here once they confirm their email,
    // and the session cart moves into the new account when they are logged in.
    $SESSION->wantsurl = $url->out(false);

    if ($data = $form->get_data()) {
        $data->username = account::unique_username($data->email);
        $user = signup_setup_new_user($data);
        core_login_post_signup_requests($user);

        // Like core sign-up: the site's sign-up plugin creates the account, sends the
        // confirmation email and shows its own "check your email" page.
        signup_is_enabled()->user_signup($user, true);
        redirect(get_login_url());
    }

    $accountformhtml = $form->render();
}

if ($loggedin && optional_param('placeorder', 0, PARAM_BOOL)) {
    require_sesskey();

    $method = optional_param('method', order_manager::METHOD_ONLINE, PARAM_ALPHA);

    try {
        $order = checkout::place_order($cart, $method);
    } catch (moodle_exception $e) {
        redirect($url, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }

    $orderurl = new moodle_url('/local/learncommerce/order.php', ['id' => $order->id]);

    if ($order->status === order_manager::STATUS_PENDING) {
        $orderurl->param('pay', 1);
    }

    redirect($orderurl);
}

$summary = $cart->get_summary();
$isfree = $summary['totals']['total'] <= 0;

$methods = [];

if (!$isfree && store::has_online_payments($summary['currency'])) {
    $methods[] = [
        'value' => order_manager::METHOD_ONLINE,
        'title' => get_string('method_online', 'local_learncommerce'),
        'description' => get_string('method_online_desc', 'local_learncommerce'),
    ];
}

if (!$isfree && store::offline_enabled()) {
    $methods[] = [
        'value' => order_manager::METHOD_OFFLINE,
        'title' => get_string('method_offline', 'local_learncommerce'),
        'description' => get_string('method_offline_desc', 'local_learncommerce'),
    ];
}

if ($methods) {
    $methods[0]['checked'] = true;
}

echo $OUTPUT->header();

foreach ($summary['removed'] as $name) {
    echo $OUTPUT->notification(get_string('removedfromcart', 'local_learncommerce', $name), 'info');
}

$context = storefront::base_context('cart', $cart) + cart_view::export($summary) + [
    'actionurl' => $url->out(false),
    'needsaccount' => !$loggedin,
    'accountformhtml' => $accountformhtml,
    'loginurl' => (new moodle_url('/login/index.php'))->out(false),
    'methods' => $methods,
    'hasmethods' => !empty($methods),
    'singlemethod' => count($methods) === 1,
    'submitlabel' => count($methods) === 1 && $methods[0]['value'] === order_manager::METHOD_ONLINE
        ? get_string('paynow', 'local_learncommerce', store::format_price($summary['totals']['total'], $summary['currency']))
        : get_string('placeorder', 'local_learncommerce'),
    'stepcheckout' => true,
    'isfree' => $isfree,
    'cannotpay' => !$isfree && !$methods,
    'showcoupon' => false,
    'paymentextrahtml' => storefront::extra_html('checkout', 'payment'),
    'summaryextrahtml' => storefront::extra_html('checkout', 'summary'),
];

echo $OUTPUT->render_from_template('local_learncommerce/checkout', $context);
echo $OUTPUT->footer();
