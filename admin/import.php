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
 * Import courses and prices from core "Enrolment on payment".
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_learncommerce\form\import_form;
use local_learncommerce\local\importer;
use local_learncommerce\local\store;

admin_externalpage_setup('local_learncommerce_import');

$pageurl = new moodle_url('/local/learncommerce/admin/import.php');
$form = new import_form($pageurl);
$notification = '';

if ($data = $form->get_data()) {
    $result = importer::import(!empty($data->overwrite), !empty($data->disablefee));
    $notification = $OUTPUT->notification(get_string('import_result', 'local_learncommerce', (object) $result), 'success');
}

$candidates = importer::get_candidates();
$storecurrency = store::get_currency();

$table = new html_table();
$table->attributes['class'] = 'generaltable local-learncommerce-import';
$table->head = [
    get_string('course'),
    get_string('price', 'local_learncommerce', ''),
    get_string('access', 'local_learncommerce'),
    get_string('status'),
];

foreach ($candidates as $candidate) {
    if ($candidate->currency !== $storecurrency) {
        $status = get_string('import_status_currency', 'local_learncommerce', $candidate->currency);
    } else if ($candidate->productid) {
        $status = get_string('import_status_instore', 'local_learncommerce');
    } else {
        $status = get_string('import_status_ready', 'local_learncommerce');
    }

    $days = $candidate->enrolperiod ? (int) ceil($candidate->enrolperiod / DAYSECS) : 0;

    $table->data[] = [
        format_string($candidate->fullname),
        store::format_price((float) $candidate->cost, $candidate->currency),
        \local_learncommerce\local\product::describe_access($days),
        $status,
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('importfee', 'local_learncommerce'));
echo html_writer::tag('p', get_string('import_intro', 'local_learncommerce'));
echo $notification;

if ($candidates) {
    echo html_writer::table($table);
    $form->display();
} else {
    echo $OUTPUT->notification(get_string('import_none', 'local_learncommerce'), 'info');
}

echo $OUTPUT->footer();
