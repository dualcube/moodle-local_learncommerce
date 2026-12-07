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
 * Sell a course in the store, or edit its price and access.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_learncommerce\form\product_form;
use local_learncommerce\hook\product_form_fields;
use local_learncommerce\hook\product_form_saved;
use local_learncommerce\local\enrolment;
use local_learncommerce\local\hooks;
use local_learncommerce\local\product;
use local_learncommerce\local\store;

$courseid = required_param('courseid', PARAM_INT);

// Show this page under its list page in the breadcrumbs and menus.
navigation_node::override_active_url(new moodle_url('/local/learncommerce/admin/products.php'), true);
$PAGE->set_primary_active_tab('local_learncommerce_products');
admin_externalpage_setup('local_learncommerce_products', '', ['courseid' => $courseid], '/local/learncommerce/admin/product.php');

$course = get_course($courseid);

if ($course->id == SITEID) {
    throw new moodle_exception('errornotforsale', 'local_learncommerce');
}

$pageurl = new moodle_url('/local/learncommerce/admin/product.php', ['courseid' => $courseid]);
$listurl = new moodle_url('/local/learncommerce/admin/products.php');
$coursename = format_string($course->fullname, true, ['context' => \core\context\course::instance($course->id)]);
$product = product::get_by_course($courseid);

if ($product && optional_param('removeproduct', 0, PARAM_BOOL)) {
    require_sesskey();

    if (optional_param('confirm', 0, PARAM_BOOL)) {
        product::delete($courseid);
        redirect(
            $listurl,
            get_string('productremoved', 'local_learncommerce', $coursename),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirmremoveproduct', 'local_learncommerce', $coursename),
        new moodle_url($pageurl, ['removeproduct' => 1, 'confirm' => 1]),
        $pageurl
    );
    echo $OUTPUT->footer();
    die();
}

$form = new product_form($pageurl, ['currency' => store::get_currency(), 'courseid' => $courseid]);

if ($form->is_cancelled()) {
    redirect($listurl);
}

if ($data = $form->get_data()) {
    $data->saleprice = $data->saleprice === '' ? null : unformat_float($data->saleprice, true);

    if (($data->paymenttype ?? 'onetime') !== 'onetime') {
        $data->status = product::STATUS_PUBLISHED;
    }

    product::save($data);
    hooks::dispatch(new product_form_saved($courseid, $data));
    redirect(
        $listurl,
        get_string('productsaved', 'local_learncommerce', $coursename),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$defaultshook = hooks::dispatch(new product_form_fields($courseid));

if ($product) {
    $form->set_data((object) ($defaultshook->get_defaults() + [
        'courseid' => $courseid,
        'paymenttype' => 'onetime',
        'status' => (int) $product->status,
        'price' => (float) $product->price,
        'saleprice' => $product->saleprice === null ? '' : format_float((float) $product->saleprice, 2),
        'salestart' => (int) $product->salestart,
        'saleend' => (int) $product->saleend,
        'durationdays' => (int) $product->durationdays,
    ]));
} else {
    $form->set_data((object) ($defaultshook->get_defaults() + [
        'courseid' => $courseid,
        'paymenttype' => 'onetime',
        'status' => product::STATUS_PUBLISHED,
    ]));
}

$PAGE->navbar->add(get_string($product ? 'editproduct' : 'sellinstore', 'local_learncommerce') . ': ' . $coursename);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string($product ? 'editproduct' : 'sellinstore', 'local_learncommerce') . ': ' . $coursename);

if (!enrolment::can_grant_access($courseid)) {
    echo $OUTPUT->notification(get_string('warnmanualenrol', 'local_learncommerce'), 'warning');
}

if (!$course->visible) {
    echo $OUTPUT->notification(get_string('warncoursehidden', 'local_learncommerce'), 'warning');
}

$form->display();

if ($product) {
    echo $OUTPUT->single_button(
        new moodle_url($pageurl, ['removeproduct' => 1]),
        get_string('removefromstore', 'local_learncommerce'),
        'post',
        ['type' => single_button::BUTTON_DANGER]
    );
}

echo $OUTPUT->footer();
