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

namespace local_learncommerce\local;

/**
 * Sends would-be learners from Moodle's enrolment page to the store's product page.
 *
 * Moodle sends anyone who opens a course they are not enrolled in to enrol/index.php, which shows
 * the raw enrolment methods. When the course is sold in the store, the product page (price, syllabus,
 * buy box) is the better next step. Teachers and managers, who need the enrolment page, are never
 * redirected, and neither are learners already enrolled.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class buy_path {
    /**
     * Where to send this user instead of the enrolment page of this course, or null to stay.
     *
     * @param int $courseid
     * @param int $userid 0 for a visitor
     * @return \moodle_url|null
     */
    public static function product_url_for(int $courseid, int $userid): ?\moodle_url {
        if (!$courseid || $courseid == SITEID || !store::config('productredirect', 1)) {
            return null;
        }
        if (!product::is_available(product::get_by_course($courseid))) {
            return null;
        }
        if (enrolment::is_enrolled($courseid, $userid)) {
            return null;
        }
        $context = \core\context\course::instance($courseid, IGNORE_MISSING);
        if (!$context || ($userid && has_capability('moodle/course:enrolconfig', $context, $userid))) {
            return null;
        }
        return new \moodle_url('/local/learncommerce/product.php', ['id' => $courseid]);
    }
}
