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
 * Shop page: the course catalogue with search, category filters and sorting.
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
use local_learncommerce\local\catalogue;
use local_learncommerce\local\store;
use local_learncommerce\local\storefront;

if (!empty($CFG->forcelogin)) {
    require_login();
}

$categoryid = optional_param('category', 0, PARAM_INT);
$search = optional_param('search', '', PARAM_NOTAGS);
$sort = optional_param('sort', 'newest', PARAM_ALPHA);
$page = optional_param('page', 0, PARAM_INT);

if (!in_array($sort, catalogue::SORTS, true)) {
    $sort = 'newest';
}

$perpage = max(1, (int) store::config('perpage', 12));
$params = array_filter(['category' => $categoryid, 'search' => $search, 'sort' => $sort === 'newest' ? '' : $sort]);
$url = new moodle_url('/local/learncommerce/index.php', $params);

storefront::setup_page($url, get_string('shop', 'local_learncommerce'));

$cart = cart::for_current_user();
$result = catalogue::search($categoryid, $search, $sort, $page, $perpage);
$state = catalogue::get_user_state(array_keys($result['records']), $cart);

$cards = [];

foreach ($result['records'] as $record) {
    [$course, $product] = catalogue::split_record($record);
    $cards[] = catalogue::export_card($course, $product, $state[$course->id]);
}

$categories = [];
$allurl = new moodle_url('/local/learncommerce/index.php', array_filter(['search' => $search, 'sort' => $params['sort'] ?? '']));

foreach (catalogue::get_categories() as $category) {
    $categories[] = $category + [
        'url' => (new moodle_url($allurl, ['category' => $category['id']]))->out(false),
        'active' => $category['id'] === $categoryid,
    ];
}

$sorts = [];

foreach (catalogue::SORTS as $option) {
    $sorts[] = [
        'value' => $option,
        'label' => get_string('sort_' . $option, 'local_learncommerce'),
        'selected' => $option === $sort,
    ];
}

$filtered = $categoryid || $search !== '';
$returnurl = $url->out_as_local_url(false);

$context = storefront::base_context('shop', $cart) + [
    'actionurl' => (new moodle_url('/local/learncommerce/index.php'))->out(false),
    'search' => $search,
    'categoryid' => $categoryid,
    'categories' => $categories,
    'hascategories' => count($categories) > 1,
    'allurl' => $allurl->out(false),
    'allactive' => !$categoryid,
    'sorts' => $sorts,
    'cards' => $cards,
    'hascards' => !empty($cards),
    'total' => $result['total'],
    'resultcount' => catalogue::count_label($result['total'], 'coursecount'),
    'filtered' => $filtered,
    'clearurl' => (new moodle_url('/local/learncommerce/index.php'))->out(false),
    'returnurl' => $returnurl,
    'pager' => $OUTPUT->paging_bar($result['total'], $page, $perpage, $url),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_learncommerce/shop', $context);
echo $OUTPUT->footer();
