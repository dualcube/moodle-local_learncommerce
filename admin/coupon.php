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
 * Create or edit a coupon.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_learncommerce\form\coupon_form;
use local_learncommerce\local\coupon;
use local_learncommerce\local\store;

$id = optional_param('id', 0, PARAM_INT);

admin_externalpage_setup('local_learncommerce_coupons', '', $id ? ['id' => $id] : null, '/local/learncommerce/admin/coupon.php');

$pageurl = new moodle_url('/local/learncommerce/admin/coupon.php', $id ? ['id' => $id] : []);
$listurl = new moodle_url('/local/learncommerce/admin/coupons.php');
$record = $id ? $DB->get_record(coupon::TABLE, ['id' => $id], '*', MUST_EXIST) : null;

// Courses that are in the store, plus whichever course this coupon already targets.
$courses = [0 => get_string('sitewide', 'local_learncommerce')];
$courserecords = $DB->get_records_sql(
    "SELECT c.id, c.fullname
       FROM {course} c
      WHERE c.id IN (SELECT p.courseid FROM {local_learncommerce_product} p) OR c.id = :current
   ORDER BY c.fullname",
    ['current' => $record->courseid ?? 0]
);

foreach ($courserecords as $course) {
    $courses[$course->id] = format_string($course->fullname);
}

$form = new coupon_form($pageurl, ['currency' => store::get_currency(), 'courses' => $courses]);

if ($form->is_cancelled()) {
    redirect($listurl);
}

if ($data = $form->get_data()) {
    coupon::save($data);
    redirect($listurl, get_string('couponsaved', 'local_learncommerce'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($record) {
    $form->set_data($record);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string($record ? 'editcoupon' : 'addcoupon', 'local_learncommerce'));
$form->display();
echo $OUTPUT->footer();
