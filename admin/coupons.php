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
 * Coupons list.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_learncommerce\local\coupon;

admin_externalpage_setup('local_learncommerce_coupons');

$pageurl = new moodle_url('/local/learncommerce/admin/coupons.php');
$deleteid = optional_param('delete', 0, PARAM_INT);

if ($deleteid) {
    require_sesskey();
    $record = $DB->get_record(coupon::TABLE, ['id' => $deleteid], '*', MUST_EXIST);

    if (optional_param('confirm', 0, PARAM_BOOL)) {
        coupon::delete($deleteid);
        redirect(
            $pageurl,
            get_string('coupondeleted', 'local_learncommerce', s($record->code)),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirmdeletecoupon', 'local_learncommerce', s($record->code)),
        new moodle_url($pageurl, ['delete' => $deleteid, 'confirm' => 1]),
        $pageurl
    );
    echo $OUTPUT->footer();
    die();
}

$coupons = $DB->get_records_sql(
    "SELECT cp.*, c.fullname
       FROM {local_learncommerce_coupon} cp
  LEFT JOIN {course} c ON c.id = cp.courseid
   ORDER BY cp.timecreated DESC"
);

$table = new html_table();
$table->head = [
    get_string('couponcode', 'local_learncommerce'),
    get_string('discount', 'local_learncommerce'),
    get_string('couponcourse', 'local_learncommerce'),
    get_string('uses', 'local_learncommerce'),
    get_string('validuntil', 'local_learncommerce'),
    get_string('status'),
    get_string('actions'),
];
$table->attributes['class'] = 'generaltable local-learncommerce-coupons';

$now = time();

foreach ($coupons as $record) {
    if (!$record->enabled) {
        $status = get_string('disabled', 'local_learncommerce');
    } else if ($record->timeend && $record->timeend < $now) {
        $status = get_string('expired', 'local_learncommerce');
    } else if ($record->maxuses && $record->usedcount >= $record->maxuses) {
        $status = get_string('usedup', 'local_learncommerce');
    } else {
        $status = get_string('active', 'local_learncommerce');
    }

    $editurl = new moodle_url('/local/learncommerce/admin/coupon.php', ['id' => $record->id]);
    $deleteurl = new moodle_url($pageurl, ['delete' => $record->id, 'sesskey' => sesskey()]);

    $table->data[] = [
        html_writer::tag('code', s($record->code)),
        coupon::describe($record),
        $record->courseid ? format_string($record->fullname ?? '') : get_string('sitewide', 'local_learncommerce'),
        $record->usedcount . ($record->maxuses ? ' / ' . $record->maxuses : ''),
        $record->timeend ? userdate($record->timeend, get_string('strftimedatetimeshort', 'langconfig')) : '-',
        $status,
        $OUTPUT->action_icon($editurl, new pix_icon('t/edit', get_string('edit'))) .
            $OUTPUT->action_icon($deleteurl, new pix_icon('t/delete', get_string('delete'))),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('coupons', 'local_learncommerce'));
echo $OUTPUT->single_button(
    new moodle_url('/local/learncommerce/admin/coupon.php'),
    get_string('addcoupon', 'local_learncommerce'),
    'get',
    ['type' => single_button::BUTTON_PRIMARY]
);

if ($coupons) {
    echo html_writer::table($table);
} else {
    echo $OUTPUT->notification(get_string('nocoupons', 'local_learncommerce'), 'info');
}

echo $OUTPUT->footer();
