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
 * What a course covers and who teaches it, for the product page.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\catalogue;

/**
 * What a course covers and who teaches it, for the product page.
 */
class course_details {
    /**
     * Course contacts with their role and profile picture, for the product page.
     *
     * @param \stdClass $course
     * @return array[]
     */
    public static function export_instructors(\stdClass $course): array {
        global $OUTPUT;

        $element = new \core_course_list_element($course);
        $instructors = [];
        $seen = [];

        foreach ($element->get_course_contacts() as $contact) {
            $user = $contact['user'];

            if (isset($seen[$user->id])) {
                continue;
            }

            $seen[$user->id] = true;
            // Course contacts carry only name fields; the picture needs the full record.
            $user = \core_user::get_user($user->id) ?: $user;
            $instructors[] = [
                'name' => $contact['username'],
                'role' => $contact['rolename'],
                'picture' => $OUTPUT->user_picture($user, ['size' => 56, 'link' => false, 'alttext' => false]),
            ];
        }

        return $instructors;
    }

    /**
     * Section names and activity titles, as a syllabus preview. No links: buyers see
     * what the course covers, not its content.
     *
     * @param \stdClass $course
     * @return array{sections: array[], activitycount: int, includes: array[]}
     */
    public static function export_syllabus(\stdClass $course): array {
        $modinfo = get_fast_modinfo($course->id);
        $fullcourse = $modinfo->get_course();
        $sections = [];
        $bytype = [];
        $total = 0;

        foreach ($modinfo->get_section_info_all() as $section) {
            if (!self::is_listed_section($section)) {
                continue;
            }

            $activities = [];

            foreach (self::get_listed_cms($modinfo, $section) as $cm) {
                $activities[] = [
                    'name' => $cm->get_formatted_name(),
                    'iconurl' => $cm->get_icon_url()->out(false),
                    'modname' => get_string('modulename', $cm->modname),
                ];

                $bytype[$cm->modname] = ($bytype[$cm->modname] ?? 0) + 1;
                $total++;
            }

            // Skip an empty, unnamed general section; it says nothing about the course.
            if (!$activities && (int) $section->section === 0 && $section->name === null) {
                continue;
            }

            $sections[] = [
                'name' => get_section_name($fullcourse, $section),
                'activities' => $activities,
                'count' => count($activities),
                'countlabel' => catalogue::count_label(count($activities), 'activitycount'),
                'expanded' => count($sections) === 0,
            ];
        }

        return ['sections' => $sections, 'activitycount' => $total, 'includes' => self::export_includes($bytype)];
    }

    /**
     * Whether a section belongs in the syllabus: visible, and not a subsection
     * shown inside another section.
     *
     * @param \section_info $section
     * @return bool
     */
    protected static function is_listed_section($section): bool {
        if (!$section->visible) {
            return false;
        }

        return !method_exists($section, 'is_delegated') || !$section->is_delegated();
    }

    /**
     * A section's visible activities that have a page of their own.
     *
     * @param \course_modinfo $modinfo
     * @param \section_info $section
     * @return array Of \cm_info.
     */
    protected static function get_listed_cms($modinfo, $section): array {
        $cms = [];

        foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
            $cm = $modinfo->cms[$cmid];

            if ($cm->visible && !$cm->deletioninprogress && $cm->has_view()) {
                $cms[] = $cm;
            }
        }

        return $cms;
    }

    /**
     * "What's included" list: activity counts by type, most common first.
     *
     * @param int[] $bytype Activity count keyed by module name.
     * @return array[]
     */
    protected static function export_includes(array $bytype): array {
        arsort($bytype);
        $includes = [];

        foreach ($bytype as $modname => $count) {
            $includes[] = [
                'count' => $count,
                'label' => $count === 1 ? get_string('modulename', $modname) : get_string('modulenameplural', $modname),
            ];
        }

        return $includes;
    }
}
