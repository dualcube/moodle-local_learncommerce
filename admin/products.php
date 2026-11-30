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
 * Products: every course, with its store price and status.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_learncommerce\local\product;
use local_learncommerce\local\store;

$search = optional_param('search', '', PARAM_NOTAGS);
$filter = optional_param('filter', 'all', PARAM_ALPHA);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 25;

admin_externalpage_setup('local_learncommerce_products', '', array_filter(['search' => $search, 'filter' => $filter]));

$baseurl = new moodle_url('/local/learncommerce/admin/products.php', array_filter(['search' => $search, 'filter' => $filter]));

$where = ['c.id <> :siteid'];
$params = ['siteid' => SITEID];

if ($search !== '') {
    $where[] = '(' . $DB->sql_like('c.fullname', ':search1', false) . ' OR '
        . $DB->sql_like('c.shortname', ':search2', false) . ')';
    $params['search1'] = '%' . $DB->sql_like_escape($search) . '%';
    $params['search2'] = $params['search1'];
}

if ($filter === 'instore') {
    $where[] = 'p.id IS NOT NULL';
} else if ($filter === 'published') {
    $where[] = 'p.status = :published';
    $params['published'] = product::STATUS_PUBLISHED;
} else if ($filter === 'notinstore') {
    $where[] = 'p.id IS NULL';
}

$from = "{course} c LEFT JOIN {local_learncommerce_product} p ON p.courseid = c.id";
$wheresql = implode(' AND ', $where);
$total = $DB->count_records_sql("SELECT COUNT(1) FROM $from WHERE $wheresql", $params);
$records = $DB->get_records_sql(
    "SELECT c.id, c.fullname, c.visible, p.id AS productid, p.courseid, p.status, p.price, p.saleprice, p.salestart,
            p.saleend, p.durationdays
       FROM $from
      WHERE $wheresql
   ORDER BY c.fullname",
    $params,
    $page * $perpage,
    $perpage
);

$table = new html_table();
$table->head = [
    get_string('course'),
    get_string('price', 'local_learncommerce', store::get_currency()),
    get_string('access', 'local_learncommerce'),
    get_string('status'),
    get_string('actions'),
];
$table->attributes['class'] = 'generaltable local-learncommerce-products';

foreach ($records as $record) {
    $courselink = html_writer::link(
        new moodle_url('/course/view.php', ['id' => $record->id]),
        format_string($record->fullname),
        ['class' => $record->visible ? '' : 'dimmed']
    );
    $editlink = html_writer::link(
        new moodle_url('/local/learncommerce/admin/product.php', ['courseid' => $record->id]),
        $record->productid ? get_string('edit') : get_string('sellinstore', 'local_learncommerce'),
        ['class' => 'btn btn-sm ' . ($record->productid ? 'btn-secondary' : 'btn-primary')]
    );

    if (!$record->productid) {
        $table->data[] = [$courselink, '-', '-', get_string('notinstore', 'local_learncommerce'), $editlink];
        continue;
    }

    $pricing = product::export_price($record);
    $price = s($pricing['price']);

    if ($pricing['onsale']) {
        $price .= ' ' . html_writer::tag('del', s($pricing['regularprice']), ['class' => 'text-muted']);
    }

    $published = (int) $record->status === product::STATUS_PUBLISHED;
    $status = html_writer::span(
        get_string($published ? 'productpublished' : 'productdraft', 'local_learncommerce'),
        'badge ' . ($published ? 'bg-success text-bg-success badge-success' : 'bg-secondary text-bg-secondary badge-secondary')
    );

    $viewlink = html_writer::link(
        new moodle_url('/local/learncommerce/product.php', ['id' => $record->id]),
        get_string('viewinstore', 'local_learncommerce'),
        ['class' => 'btn btn-sm btn-link']
    );

    $table->data[] = [$courselink, $price, s($pricing['access']), $status, $editlink . ' ' . $viewlink];
}

$options = [];

foreach (['all', 'instore', 'published', 'notinstore'] as $option) {
    $options[] = [
        'value' => $option,
        'label' => get_string('filter_' . $option, 'local_learncommerce'),
        'selected' => $option === $filter,
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('products', 'local_learncommerce'));

// Products are made per course: "Add product" lists the courses not yet in the store, each with its own add link.
$buttons = html_writer::link(
    new moodle_url('/local/learncommerce/admin/products.php', ['filter' => 'notinstore']),
    get_string('addproduct', 'local_learncommerce'),
    ['class' => 'btn btn-primary me-2 mr-2']
);

// Add-ons add their own, such as a bundle.
$actions = new \local_learncommerce\hook\admin_page_actions('products');
\local_learncommerce\local\hooks::dispatch($actions);

foreach ($actions->get_actions() as $action) {
    $buttons .= html_writer::link($action['url'], s($action['label']), ['class' => 'btn btn-secondary me-2 mr-2']);
}

echo html_writer::div($buttons, 'mb-3');

echo $OUTPUT->render_from_template('local_learncommerce/admin_filter', [
    'action' => $baseurl->out_omit_querystring(),
    'search' => $search,
    'searchlabel' => get_string('searchcourses'),
    'selectname' => 'filter',
    'selectlabel' => get_string('filter'),
    'options' => $options,
]);

if ($total) {
    echo html_writer::table($table);
    echo $OUTPUT->paging_bar($total, $page, $perpage, $baseurl);
} else {
    echo $OUTPUT->notification(get_string('nocoursesfound', 'local_learncommerce'), 'info');
}

echo $OUTPUT->footer();
