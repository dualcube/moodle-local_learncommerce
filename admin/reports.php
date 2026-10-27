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
 * Sales reports: totals, revenue over time and sales by course.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_learncommerce\local\report;
use local_learncommerce\local\store;

$range = optional_param('range', '30', PARAM_ALPHANUM);

if (!in_array($range, report::RANGES, true)) {
    $range = '30';
}

admin_externalpage_setup('local_learncommerce_reports', '', ['range' => $range]);

$from = report::get_range_start($range);
$totals = report::get_totals($from);
$series = report::get_revenue_series($from);
$courses = report::get_course_sales($from);

$ranges = [];

foreach (report::RANGES as $option) {
    $ranges[$option] = get_string('range_' . $option, 'local_learncommerce');
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('reports', 'local_learncommerce'));

$url = new moodle_url('/local/learncommerce/admin/reports.php');
$select = new single_select($url, 'range', $ranges, $range, null);
$select->set_label(get_string('daterange', 'local_learncommerce'));
echo html_writer::div($OUTPUT->render($select), 'mb-3');

if ($totals['pending']) {
    $link = html_writer::link(
        new moodle_url('/local/learncommerce/admin/orders.php', ['status' => 'onhold']),
        get_string('reviewnow', 'local_learncommerce')
    );
    echo $OUTPUT->notification(get_string('ordersawaiting', 'local_learncommerce', $totals['pending']) . ' ' . $link, 'warning');
}

// Headline numbers, as a plain Moodle table so it follows the active theme.
$summary = new html_table();
$summary->attributes['class'] = 'generaltable local-learncommerce-totals';
$summary->head = [
    get_string('revenue', 'local_learncommerce'),
    get_string('orders', 'local_learncommerce'),
    get_string('coursessold', 'local_learncommerce'),
    get_string('averageorder', 'local_learncommerce'),
    get_string('refunds', 'local_learncommerce'),
];
$summary->data[] = [
    html_writer::tag('strong', store::format_price($totals['revenue'])),
    $totals['orders'],
    $totals['items'],
    store::format_price($totals['average']),
    $totals['refunds'],
];
echo html_writer::table($summary);

echo $OUTPUT->heading(get_string($series['bymonth'] ? 'revenuebymonth' : 'revenuebyday', 'local_learncommerce'), 3);

$chart = new \core\chart_bar();
$chart->add_series(new \core\chart_series(
    get_string('revenue', 'local_learncommerce') . ' (' . store::get_currency() . ')',
    $series['values']
));
$chart->set_labels($series['labels']);
echo $OUTPUT->render($chart);

echo $OUTPUT->heading(get_string('salesbycourse', 'local_learncommerce'), 3, 'mt-4');

if ($courses) {
    $table = new html_table();
    $table->attributes['class'] = 'generaltable local-learncommerce-coursesales';
    $table->head = [
        '#',
        get_string('course'),
        get_string('sold', 'local_learncommerce'),
        get_string('netsales', 'local_learncommerce'),
    ];

    foreach ($courses as $index => $course) {
        $table->data[] = [
            $index + 1,
            format_string($course->coursename),
            (int) $course->sold,
            store::format_price((float) $course->revenue),
        ];
    }

    echo html_writer::table($table);
} else {
    echo $OUTPUT->notification(get_string('nosales', 'local_learncommerce'), 'info');
}

$note = get_string('reportsnote', 'local_learncommerce', store::get_currency());
echo html_writer::tag('p', $note, ['class' => 'text-muted small']);
echo $OUTPUT->footer();
