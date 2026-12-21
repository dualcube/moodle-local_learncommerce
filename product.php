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
 * Product page: course summary, syllabus preview, instructors and the buy box.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The storefront is public like the site front page; login is only required when the site forces it.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require(__DIR__ . '/../../config.php');

use local_learncommerce\local\order\cart;
use local_learncommerce\local\catalogue\catalogue;
use local_learncommerce\local\catalogue\course_details;
use local_learncommerce\local\catalogue\product;
use local_learncommerce\local\store\storefront;

if (!empty($CFG->forcelogin)) {
    require_login();
}

$courseid = required_param('id', PARAM_INT);

$url = new moodle_url('/local/learncommerce/product.php', ['id' => $courseid]);
$course = $DB->get_record('course', ['id' => $courseid]);
$product = $course ? product::get_by_course($courseid) : null;
$canmanage = has_capability('local/learncommerce:manageproducts', \core\context\system::instance());

// Store managers can preview drafts; everyone else only sees what is for sale.
if (!$course || !$product || (!product::is_available($product) && !$canmanage)) {
    throw new moodle_exception('errornotforsale', 'local_learncommerce');
}

$coursecontext = \core\context\course::instance($course->id);
$coursename = format_string($course->fullname, true, ['context' => $coursecontext]);

storefront::setup_page($url, $coursename);
$PAGE->navbar->add($coursename, $url);

$cart = cart::for_current_user();
$state = catalogue::get_user_state([$course->id], $cart)[$course->id];
$category = core_course_category::get($course->category, IGNORE_MISSING, true);
$course->categoryname = $category ? $category->name : '';

$card = catalogue::export_card($course, $product, $state);
$syllabus = course_details::export_syllabus($course);
$instructors = course_details::export_instructors($course);

$summary = file_rewrite_pluginfile_urls($course->summary, 'pluginfile.php', $coursecontext->id, 'course', 'summary', null);
$summary = format_text($summary, $course->summaryformat, ['context' => $coursecontext, 'overflowdiv' => true]);

$returnurl = $url->out_as_local_url(false);
$buyerid = (isloggedin() && !isguestuser()) ? (int) $USER->id : 0;
$blockedreason = $state['enrolled'] ? '' : product::check_purchase($course->id, $buyerid);

$context = storefront::base_context('', $cart) + [
    'course' => $card,
    'summaryhtml' => trim(strip_tags($summary)) !== '' ? $summary : '',
    'sections' => $syllabus['sections'],
    'hassections' => !empty($syllabus['sections']),
    'sectionlabel' => $syllabus['sections'] ? catalogue::count_label(count($syllabus['sections']), 'sectioncount') : '',
    'activitylabel' => $syllabus['activitycount'] ? catalogue::count_label($syllabus['activitycount'], 'activitycount') : '',
    'includes' => $syllabus['includes'],
    'instructors' => $instructors,
    'hasinstructors' => !empty($instructors),
    'startdate' => $course->startdate > time() ? userdate($course->startdate, get_string('strftimedate', 'langconfig')) : '',
    'returnurl' => $returnurl,
    'isdraft' => !product::is_available($product),
    'canmanage' => $canmanage,
    'editurl' => (new moodle_url('/local/learncommerce/manageproducts.php', ['courseid' => $course->id]))->out(false),
    'checkouturl' => (new moodle_url('/local/learncommerce/checkout.php'))->out(false),
    'blockedreason' => $blockedreason,
    'buytophtml' => storefront::extra_html('product', 'buytop', ['courseid' => (int) $course->id]),
    'buyextrahtml' => storefront::extra_html('product', 'buy', ['courseid' => (int) $course->id]),
    'mainextrahtml' => storefront::extra_html('product', 'main', ['courseid' => (int) $course->id]),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_learncommerce/product', $context);
echo $OUTPUT->footer();
