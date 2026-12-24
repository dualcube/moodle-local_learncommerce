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
 * Course access for buyers, through each course's manual enrolment instance.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\order;

use moodle_exception;

/**
 * Course access for buyers, through each course's manual enrolment instance.
 *
 * Manual enrolment is used because it is installed and enabled on every Moodle site,
 * supports an end date per enrolment, and shows up in the course's participants page
 * where teachers expect it.
 */
class enrolment {
    /**
     * The course's existing manual enrolment instance.
     *
     * @param int $courseid
     * @return \stdClass|null Null when the course has none.
     */
    public static function find_manual_instance(int $courseid): ?\stdClass {
        global $DB;

        return $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'manual'], '*', IGNORE_MULTIPLE) ?: null;
    }

    /**
     * The course's manual enrolment instance, created if the course has none.
     *
     * @param int $courseid
     * @return \stdClass|null
     */
    public static function get_manual_instance(int $courseid): ?\stdClass {
        global $DB;

        $instance = self::find_manual_instance($courseid);

        if ($instance) {
            return $instance;
        }

        $plugin = enrol_get_plugin('manual');

        if (!$plugin) {
            return null;
        }

        $course = get_course($courseid);
        $instanceid = $plugin->add_default_instance($course);

        return $instanceid ? $DB->get_record('enrol', ['id' => $instanceid]) : null;
    }

    /**
     * Whether manual enrolment can grant access in the course, for admin warnings.
     *
     * @param int $courseid
     * @return bool
     */
    public static function can_grant_access(int $courseid): bool {
        if (!enrol_is_enabled('manual')) {
            return false;
        }

        $instance = self::find_manual_instance($courseid);

        // A missing instance is fine: one is added at the first purchase.
        return !$instance || (int) $instance->status === ENROL_INSTANCE_ENABLED;
    }

    /**
     * Give the user access to the course.
     *
     * @param int $courseid
     * @param int $userid
     * @param int $durationdays 0 for lifetime access.
     * @return array{timestart: int, timeend: int}
     * @throws moodle_exception When the course has no usable manual enrolment.
     */
    public static function enrol(int $courseid, int $userid, int $durationdays): array {
        global $DB;

        $instance = self::get_manual_instance($courseid);
        $plugin = enrol_get_plugin('manual');

        if (!$instance || !$plugin) {
            throw new moodle_exception('errornoenrolinstance', 'local_learncommerce', '', $courseid);
        }

        $timestart = time();
        $timeend = $durationdays > 0 ? $timestart + $durationdays * DAYSECS : 0;

        $roleid = (int) $instance->roleid;

        if (!$roleid) {
            $studentroles = get_archetype_roles('student');
            $roleid = (int) key($studentroles);
        }

        $plugin->enrol_user($instance, $userid, $roleid, $timestart, $timeend, ENROL_USER_ACTIVE);

        // The enrol_user() call leaves an existing enrolment's status alone, so reactivate it explicitly.
        $DB->set_field('user_enrolments', 'status', ENROL_USER_ACTIVE, ['enrolid' => $instance->id, 'userid' => $userid]);

        return ['timestart' => $timestart, 'timeend' => $timeend];
    }

    /**
     * Remove the access this store granted in the course.
     *
     * @param int $courseid
     * @param int $userid
     */
    public static function unenrol(int $courseid, int $userid): void {
        $instance = self::find_manual_instance($courseid);
        $plugin = enrol_get_plugin('manual');

        if ($instance && $plugin) {
            $plugin->unenrol_user($instance, $userid);
        }
    }

    /**
     * Whether the user can already access the course by any enrolment method.
     *
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public static function is_enrolled(int $courseid, int $userid): bool {
        if (!$userid || isguestuser($userid)) {
            return false;
        }

        return is_enrolled(\core\context\course::instance($courseid), $userid, '', true);
    }
}
