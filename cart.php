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
 * Cart page, and the add / remove / coupon actions posted to it.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The storefront is public like the site front page; login is only required when the site forces it.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require(__DIR__ . '/../../config.php');

use local_learncommerce\local\cart;
use local_learncommerce\local\cart_view;
use local_learncommerce\local\coupon;
use local_learncommerce\local\storefront;

if (!empty($CFG->forcelogin)) {
    require_login();
}

$action = optional_param('action', '', PARAM_ALPHA);
$url = new moodle_url('/local/learncommerce/cart.php');

storefront::setup_page($url, get_string('cart', 'local_learncommerce'));
$PAGE->navbar->add(get_string('cart', 'local_learncommerce'), $url);

$cart = cart::for_current_user();

if ($action !== '' && confirm_sesskey()) {
    $courseid = optional_param('courseid', 0, PARAM_INT);
    $returnurl = optional_param('returnurl', '', PARAM_LOCALURL);

    try {
        switch ($action) {
            case 'add':
                $cart->add($courseid);
                redirect(
                    $returnurl ? new moodle_url($returnurl) : $url,
                    get_string('addedtocart', 'local_learncommerce'),
                    null,
                    \core\output\notification::NOTIFY_SUCCESS
                );
                break;

            case 'buynow':
                $cart->add($courseid);
                redirect(new moodle_url('/local/learncommerce/checkout.php'));
                break;

            case 'remove':
                $cart->remove($courseid);
                redirect($url);
                break;

            case 'applycoupon':
                $code = optional_param('couponcode', '', PARAM_ALPHANUMEXT);
                coupon::validate($code, $cart->get_courseids());
                $cart->set_coupon_code($code);
                redirect(
                    $returnurl ? new moodle_url($returnurl) : $url,
                    get_string('couponapplied', 'local_learncommerce'),
                    null,
                    \core\output\notification::NOTIFY_SUCCESS
                );
                break;

            case 'removecoupon':
                $cart->set_coupon_code('');
                redirect($returnurl ? new moodle_url($returnurl) : $url);
                break;
        }
    } catch (moodle_exception $e) {
        redirect(
            $returnurl ? new moodle_url($returnurl) : $url,
            $e->getMessage(),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }
}

$summary = $cart->get_summary();

echo $OUTPUT->header();

foreach ($summary['removed'] as $name) {
    echo $OUTPUT->notification(get_string('removedfromcart', 'local_learncommerce', $name), 'info');
}

if ($summary['couponerror'] !== '') {
    echo $OUTPUT->notification($summary['couponerror'], 'warning');
}

$context = storefront::base_context('cart', $cart) + cart_view::export($summary, $url) + [
    'checkouturl' => (new moodle_url('/local/learncommerce/checkout.php'))->out(false),
    'shopurl' => (new moodle_url('/local/learncommerce/index.php'))->out(false),
    'removable' => true,
    'showcoupon' => true,
    'mainextrahtml' => storefront::extra_html('cart', 'main'),
    'summaryextrahtml' => storefront::extra_html('cart', 'summary'),
];

echo $OUTPUT->render_from_template('local_learncommerce/cart', $context);
echo $OUTPUT->footer();
