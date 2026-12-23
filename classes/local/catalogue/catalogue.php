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
 * Storefront catalogue: listing, filtering, course details and cover art for templates.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\catalogue;

use core\context\course as context_course;
use local_learncommerce\local\hooks;
use local_learncommerce\local\order\cart;
use local_learncommerce\local\order\enrolment;
use moodle_url;

/**
 * Storefront catalogue: listing, filtering, course details and cover art for templates.
 */
class catalogue {
    /** @var string[] Sort options offered on the shop page. */
    public const SORTS = ['newest', 'title', 'pricelow', 'pricehigh'];

    /**
     * Published products matching the filters, with their course.
     *
     * @param int $categoryid Course category, including its subcategories; 0 for all.
     * @param string $search Words to match in the course name or summary.
     * @param string $sort One of self::SORTS.
     * @param int $page Zero-based page.
     * @param int $perpage
     * @return array{total: int, records: \stdClass[]} Each record holds course fields plus
     *         product fields prefixed "p_".
     */
    public static function search(int $categoryid, string $search, string $sort, int $page, int $perpage): array {
        global $DB;

        $where = ['p.status = :published', 'c.visible = 1', 'c.id <> :siteid'];
        $params = ['published' => product::STATUS_PUBLISHED, 'siteid' => SITEID];

        if ($categoryid) {
            $where[] = '(c.category = :categoryid OR ' . $DB->sql_like('cc.path', ':categorypath') . ')';
            $params['categoryid'] = $categoryid;
            $params['categorypath'] = '%/' . $categoryid . '/%';
        }

        $search = trim($search);

        if ($search !== '') {
            $where[] = '(' . $DB->sql_like('c.fullname', ':search1', false) . ' OR '
                . $DB->sql_like('c.summary', ':search2', false) . ')';
            $params['search1'] = '%' . $DB->sql_like_escape($search) . '%';
            $params['search2'] = $params['search1'];
        }

        $orderby = match ($sort) {
            'title' => 'c.fullname ASC',
            'pricelow' => 'p.price ASC, c.fullname ASC',
            'pricehigh' => 'p.price DESC, c.fullname ASC',
            default => 'p.timecreated DESC, c.id DESC',
        };

        $from = '{local_learncommerce_product} p
                  JOIN {course} c ON c.id = p.courseid
                  JOIN {course_categories} cc ON cc.id = c.category';
        $wheresql = implode(' AND ', $where);

        $total = $DB->count_records_sql("SELECT COUNT(1) FROM $from WHERE $wheresql", $params);

        $sql = "SELECT c.id, c.fullname, c.shortname, c.summary, c.summaryformat, c.category, c.visible,
                       c.startdate, c.timecreated, cc.name AS categoryname,
                       p.id AS p_id, p.courseid AS p_courseid, p.status AS p_status, p.price AS p_price,
                       p.saleprice AS p_saleprice, p.salestart AS p_salestart, p.saleend AS p_saleend,
                       p.durationdays AS p_durationdays
                  FROM $from
                 WHERE $wheresql
              ORDER BY $orderby";

        return [
            'total' => $total,
            'records' => $DB->get_records_sql($sql, $params, $page * $perpage, $perpage),
        ];
    }

    /**
     * Split a search() record into its course and product parts.
     *
     * @param \stdClass $record
     * @return \stdClass[] [course, product]
     */
    public static function split_record(\stdClass $record): array {
        $course = new \stdClass();
        $product = new \stdClass();

        foreach ((array) $record as $field => $value) {
            if (str_starts_with($field, 'p_')) {
                $product->{substr($field, 2)} = $value;
            } else {
                $course->$field = $value;
            }
        }

        return [$course, $product];
    }

    /**
     * Categories holding at least one published product, with how many.
     *
     * @return array[] Each with id, name and count.
     */
    public static function get_categories(): array {
        global $DB;

        $sql = "SELECT cc.id, cc.name, cc.sortorder, COUNT(p.id) AS productcount
                  FROM {local_learncommerce_product} p
                  JOIN {course} c ON c.id = p.courseid
                  JOIN {course_categories} cc ON cc.id = c.category
                 WHERE p.status = :published AND c.visible = 1
              GROUP BY cc.id, cc.name, cc.sortorder
              ORDER BY cc.sortorder";

        $categories = [];

        foreach ($DB->get_records_sql($sql, ['published' => product::STATUS_PUBLISHED]) as $category) {
            $categories[] = [
                'id' => (int) $category->id,
                'name' => format_string($category->name, true, ['context' => \core\context\coursecat::instance($category->id)]),
                'count' => (int) $category->productcount,
            ];
        }

        return $categories;
    }

    /**
     * Template data for a course card.
     *
     * @param \stdClass $course
     * @param \stdClass $product
     * @param array $state Optional booleans: incart, inwishlist, enrolled.
     * @return array
     */
    public static function export_card(\stdClass $course, \stdClass $product, array $state = []): array {
        $context = context_course::instance($course->id);
        $name = format_string($course->fullname, true, ['context' => $context]);
        $summary = format_text($course->summary ?? '', $course->summaryformat ?? FORMAT_HTML, ['context' => $context]);

        return [
            'courseid' => (int) $course->id,
            'name' => $name,
            'url' => (new moodle_url('/local/learncommerce/product.php', ['id' => $course->id]))->out(false),
            'courseurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'category' => isset($course->categoryname)
                ? format_string($course->categoryname, true, ['context' => \core\context\coursecat::instance($course->category)])
                : '',
            'summary' => shorten_text(trim(html_to_text($summary, 0, false)), 140),
            'cover' => self::export_cover($course, $name),
            // Course contacts: teachers, by default.
            'teachers' => implode(', ', array_unique(array_column(
                (new \core_course_list_element($course))->get_course_contacts(),
                'username'
            ))),
            'pricing' => product::export_price($product),
            'incart' => !empty($state['incart']),
            'inwishlist' => !empty($state['inwishlist']),
            'enrolled' => !empty($state['enrolled']),
        ];
    }

    /**
     * Cover art: the course image, or a generated gradient with the course initials.
     * Themes use this too.
     *
     * @param \stdClass $course
     * @param string $name Formatted course name.
     * @return array{imageurl: string, hasimage: bool, style: string, monogram: string}
     */
    public static function export_cover(\stdClass $course, string $name): array {
        $imageurl = \core_course\external\course_summary_exporter::get_course_image($course);

        if ($imageurl) {
            return [
                'imageurl' => $imageurl,
                'hasimage' => true,
                'style' => '',
                'monogram' => '',
            ];
        }

        // Every screen seeds it with the category, so a course keeps its colour from the shop to the cart.
        if (!isset($course->categoryname)) {
            $category = \core_course_category::get($course->category, IGNORE_MISSING, true);
            $course->categoryname = $category ? $category->name : '';
        }

        $hue = self::cover_hue($course->categoryname !== '' ? $course->categoryname : $name);
        $hue2 = ($hue + 25) % 360;

        // Muted, so a page of covers reads as one palette and not a rainbow.
        return [
            'imageurl' => '',
            'hasimage' => false,
            'style' => "background: linear-gradient(135deg, hsl($hue, 42%, 58%), hsl($hue2, 45%, 42%));",
            'monogram' => self::monogram($name),
        ];
    }

    /**
     * A stable hue (0-359) from a string, for cover art without an image. Themes use
     * this too.
     *
     * @param string $seed
     * @return int
     */
    public static function cover_hue(string $seed): int {
        $hash = 0;

        foreach (mb_str_split($seed) as $char) {
            $hash = ($hash * 31 + mb_ord($char)) % 360;
        }

        return $hash;
    }

    /**
     * Up to two initials: "Data Analysis with Python" gives "DA".
     *
     * @param string $title
     * @return string
     */
    protected static function monogram(string $title): string {
        $words = preg_split('/\s+/u', trim($title)) ?: [];
        $letters = '';

        foreach ($words as $word) {
            if (preg_match('/^[\p{L}\p{N}]/u', $word)) {
                $letters .= \core_text::strtoupper(\core_text::substr($word, 0, 1));
            }

            if (\core_text::strlen($letters) >= 2) {
                break;
            }
        }

        return $letters;
    }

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
                'countlabel' => self::count_label(count($activities), 'activitycount'),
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

    /**
     * "1 activity" or "3 activities".
     *
     * @param int $count
     * @param string $key String key; the singular form is the same key with "_one" appended.
     * @return string
     */
    public static function count_label(int $count, string $key): string {
        return get_string($count === 1 ? $key . '_one' : $key, 'local_learncommerce', $count);
    }

    /**
     * Per-user state for a set of courses: in cart, in wishlist, already enrolled.
     *
     * @param int[] $courseids
     * @param cart $cart
     * @return array[] Keyed by course id.
     */
    public static function get_user_state(array $courseids, cart $cart): array {
        global $USER;

        $userid = $cart->get_userid();
        $incart = array_flip($cart->get_courseids());
        // Add-ons mark courses too, such as being in the buyer's wishlist.
        $hook = new \local_learncommerce\hook\catalogue\course_state(array_values($courseids), (int) $userid);
        hooks::dispatch($hook);
        $state = [];

        foreach ($courseids as $courseid) {
            $state[$courseid] = [
                'incart' => isset($incart[$courseid]),
                'enrolled' => $userid && $userid == $USER->id && enrolment::is_enrolled($courseid, $userid),
            ] + $hook->get_flags((int) $courseid) + ['inwishlist' => false];
        }

        return $state;
    }
}
