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
 * Products: an "All" tab with every kind of product together, a "Courses" tab, and a tab
 * for every other kind an add-on lists (such as bundles), each with its own price and
 * status; with a courseid, the add/edit form for a single course instead.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_learncommerce\form\product_form;
use local_learncommerce\hook\catalogue\admin_product_rows;
use local_learncommerce\hook\product_form\product_form_fields;
use local_learncommerce\hook\product_form\product_form_saved;
use local_learncommerce\local\order\enrolment;
use local_learncommerce\local\hooks;
use local_learncommerce\local\catalogue\product;
use local_learncommerce\local\store\store;

$courseid = optional_param('courseid', 0, PARAM_INT);

if ($courseid) {
    // Add/edit the product for a single course.
    navigation_node::override_active_url(new moodle_url('/local/learncommerce/manageproducts.php'), true);
    $PAGE->set_primary_active_tab('local_learncommerce_products');
    admin_externalpage_setup(
        'local_learncommerce_products',
        '',
        ['courseid' => $courseid],
        '/local/learncommerce/manageproducts.php'
    );

    $course = get_course($courseid);

    if ($course->id == SITEID) {
        throw new moodle_exception('errornotforsale', 'local_learncommerce');
    }

    $pageurl = new moodle_url('/local/learncommerce/manageproducts.php', ['courseid' => $courseid]);
    $listurl = new moodle_url('/local/learncommerce/manageproducts.php');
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

    $form = new product_form($pageurl, [
        'currency' => store::get_currency(),
        'courseid' => $courseid,
        'removeurl' => $product ? new moodle_url($pageurl, ['removeproduct' => 1, 'sesskey' => sesskey()]) : null,
    ]);

    if ($form->is_cancelled()) {
        redirect($listurl);
    }

    if ($data = $form->get_data()) {
        // Disabled for any payment type other than one-time, so not submitted at all.
        $data->saleprice = empty($data->saleprice) ? null : unformat_float($data->saleprice, true);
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

    echo html_writer::start_div('lc-product-form');
    $form->display();
    echo html_writer::end_div();

    echo $OUTPUT->footer();
    die();
}

// The course/product list, with its "All" tab, "Courses" tab, and a tab for every other kind
// an add-on lists (such as bundles).
$tab = optional_param('tab', 'all', PARAM_ALPHA);
$search = optional_param('search', '', PARAM_NOTAGS);
$filter = optional_param('filter', 'all', PARAM_ALPHA);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 25;
$isall = $tab === 'all';
$iscourse = $tab === 'course';
$showcourses = $isall || $iscourse;

$urlparams = array_filter(['tab' => $isall ? '' : $tab, 'search' => $search, 'filter' => $filter]);
admin_externalpage_setup('local_learncommerce_products', '', $urlparams);

$baseurl = new moodle_url('/local/learncommerce/manageproducts.php', $urlparams);

// Add-ons add their own tabs (such as bundles) and, on their tab or the combined "All" tab, its rows.
$extra = hooks::dispatch(new admin_product_rows($tab, $search, $filter, $baseurl));
$extrarows = $iscourse ? [] : $extra->get_rows();

$statusbadge = static function (?bool $published): string {
    if ($published === null) {
        return html_writer::span(get_string('notinstore', 'local_learncommerce'), 'badge bg-light text-dark border');
    }

    return html_writer::span(
        get_string($published ? 'productpublished' : 'productdraft', 'local_learncommerce'),
        'badge ' . ($published ? 'bg-success text-bg-success' : 'bg-secondary text-bg-secondary')
    );
};

$notnull = static fn($cell) => $cell !== null;

$table = new html_table();
$table->head = array_values(array_filter([
    get_string('name'),
    $isall ? get_string('producttype', 'local_learncommerce') : null,
    get_string('price', 'local_learncommerce', store::get_currency()),
    get_string('access', 'local_learncommerce'),
    get_string('status'),
    get_string('actions'),
], $notnull));
$table->colclasses = array_values(array_filter([
    '',
    $isall ? '' : null,
    'text-nowrap',
    '',
    '',
    'text-nowrap',
], $notnull));
$table->attributes['class'] = 'generaltable local-learncommerce-products';

$coursetotal = 0;
$records = [];

if ($showcourses) {
    $where = ['c.id <> :siteid'];
    $params = ['siteid' => SITEID];

    if ($search !== '') {
        $where[] = '(' . $DB->sql_like('c.fullname', ':search1', false) . ' OR '
            . $DB->sql_like('c.shortname', ':search2', false) . ')';
        $params['search1'] = '%' . $DB->sql_like_escape($search) . '%';
        $params['search2'] = $params['search1'];
    }

    if ($iscourse && $filter === 'instore') {
        $where[] = 'p.id IS NOT NULL';
    } else if ($filter === 'published') {
        $where[] = 'p.status = :published';
        $params['published'] = product::STATUS_PUBLISHED;
    } else if ($iscourse && $filter === 'notinstore') {
        $where[] = 'p.id IS NULL';
    } else if ($isall && $filter === 'draft') {
        $where[] = 'p.id IS NOT NULL AND p.status = :draft';
        $params['draft'] = product::STATUS_DRAFT;
    }

    $from = "{course} c LEFT JOIN {local_learncommerce_product} p ON p.courseid = c.id";
    $wheresql = implode(' AND ', $where);
    $coursetotal = $DB->count_records_sql("SELECT COUNT(1) FROM $from WHERE $wheresql", $params);
}

// On the combined tab, add-on rows (such as bundles) are listed first, then courses fill the rest of the page.
$total = count($extrarows) + $coursetotal;
$start = $page * $perpage;
$pagerows = array_slice($extrarows, $start, $perpage);
$courselimit = $perpage - count($pagerows);

if ($showcourses && $courselimit > 0) {
    $records = $DB->get_records_sql(
        "SELECT c.id, c.fullname, c.visible, p.id AS productid, p.courseid, p.status, p.price, p.saleprice, p.salestart,
                p.saleend, p.durationdays
           FROM $from
          WHERE $wheresql
       ORDER BY c.fullname",
        $params,
        max(0, $start - count($extrarows)),
        $courselimit
    );
}

foreach ($pagerows as $row) {
    $actions = $OUTPUT->action_icon($row['editurl'], new pix_icon('t/edit', get_string('edit')));

    if (!empty($row['viewurl'])) {
        $actions .= $OUTPUT->action_icon(
            $row['viewurl'],
            new pix_icon('t/preview', get_string('viewinstore', 'local_learncommerce'))
        );
    }

    if (!empty($row['deleteurl'])) {
        $actions .= $OUTPUT->action_icon($row['deleteurl'], new pix_icon('t/delete', get_string('delete')));
    }

    $table->data[] = array_values(array_filter([
        html_writer::link($row['editurl'], s($row['name'])),
        $isall ? s($row['type'] ?? '') : null,
        s($row['price']),
        s($row['access']),
        $statusbadge((bool) $row['published']),
        $actions,
    ], $notnull));
}

foreach ($records as $record) {
    $courselink = html_writer::link(
        new moodle_url('/course/view.php', ['id' => $record->id]),
        format_string($record->fullname),
        ['class' => $record->visible ? '' : 'dimmed']
    );
    $editurl = new moodle_url('/local/learncommerce/manageproducts.php', ['courseid' => $record->id]);
    $coursetype = $isall ? get_string('producttype_course', 'local_learncommerce') : null;

    if (!$record->productid) {
        $table->data[] = array_values(array_filter([
            $courselink,
            $coursetype,
            '-',
            '-',
            $statusbadge(null),
            $OUTPUT->action_icon($editurl, new pix_icon('t/add', get_string('sellinstore', 'local_learncommerce'))),
        ], $notnull));
        continue;
    }

    $pricing = product::export_price($record);
    $price = s($pricing['price']);

    if ($pricing['onsale']) {
        $price .= ' ' . html_writer::tag('del', s($pricing['regularprice']), ['class' => 'text-muted']);
    }

    $table->data[] = array_values(array_filter([
        $courselink,
        $coursetype,
        $price,
        s($pricing['access']),
        $statusbadge((int) $record->status === product::STATUS_PUBLISHED),
        $OUTPUT->action_icon($editurl, new pix_icon('t/edit', get_string('edit'))) .
            $OUTPUT->action_icon(
                new moodle_url('/local/learncommerce/product.php', ['id' => $record->id]),
                new pix_icon('t/preview', get_string('viewinstore', 'local_learncommerce'))
            ),
    ], $notnull));
}

$statusoptions = [];
$statusvalues = $iscourse ? ['all', 'instore', 'published', 'notinstore'] : ['all', 'published', 'draft'];

foreach ($statusvalues as $option) {
    $statusoptions[] = [
        'value' => $option,
        'label' => get_string('filter_' . $option, 'local_learncommerce'),
        'selected' => $option === $filter,
    ];
}

echo $OUTPUT->header();

$tabs = [
    new tabobject(
        'all',
        new moodle_url('/local/learncommerce/manageproducts.php'),
        get_string('filter_alltypes', 'local_learncommerce')
    ),
    new tabobject(
        'course',
        new moodle_url('/local/learncommerce/manageproducts.php', ['tab' => 'course']),
        get_string('producttype_course', 'local_learncommerce')
    ),
];

foreach ($extra->get_tabs() as $extratab) {
    $tabs[] = new tabobject(
        $extratab['key'],
        new moodle_url('/local/learncommerce/manageproducts.php', ['tab' => $extratab['key']]),
        $extratab['label']
    );
}

// The "Add course" button takes the admin to Moodle's own "Add a new course" page; a tab added
// by an add-on (such as bundles) can offer its own "Add" button, and both always show together,
// regardless of which tab is open, so either kind of product can be added from any tab.
$addbuttons = $OUTPUT->single_button(
    new moodle_url('/course/edit.php', ['category' => \core_course_category::get_default()->id]),
    get_string('addproduct', 'local_learncommerce'),
    'get',
    ['type' => single_button::BUTTON_PRIMARY]
);

foreach ($extra->get_tabs() as $extratab) {
    if ($extratab['addurl']) {
        $addbuttons .= $OUTPUT->single_button($extratab['addurl'], $extratab['addlabel'], 'get');
    }
}

// Heading and its "Add" buttons on one row, Moodle's usual list-page layout.
echo html_writer::div(
    $OUTPUT->heading(get_string('products', 'local_learncommerce'), 2, 'mb-0') .
        html_writer::div($addbuttons, 'd-flex flex-wrap gap-2'),
    'd-flex flex-wrap justify-content-between align-items-center gap-2'
);

echo $OUTPUT->tabtree($tabs, $tab);

$filterhtml = $OUTPUT->render_from_template('local_learncommerce/admin_filter', [
    'action' => $baseurl->out_omit_querystring(),
    'search' => $search,
    'searchlabel' => get_string('search'),
    'selectname' => 'filter',
    'selectlabel' => get_string('status'),
    'options' => $statusoptions,
    'hiddenfields' => $isall ? [] : [['name' => 'tab', 'value' => $tab]],
]);

// The filter bar on its own row, right-aligned.
echo html_writer::div($filterhtml, 'd-flex justify-content-end');

if ($total) {
    echo html_writer::table($table);
    echo $OUTPUT->paging_bar($total, $page, $perpage, $baseurl);
} else {
    echo $OUTPUT->notification(get_string('noproductsfound', 'local_learncommerce'), 'info');
}

echo $OUTPUT->footer();
