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
 * Cover art for a course: its image, or a gradient with its initials.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\catalogue;

/**
 * Cover art for a course: its image, or a gradient with its initials.
 */
class cover_art {
    /**
     * Cover art: the course image, or a generated gradient with the course initials.
     *
     * @param \stdClass $course
     * @param string $name Formatted course name.
     * @return array{imageurl: string, hasimage: bool, style: string, monogram: string}
     */
    public static function export(\stdClass $course, string $name): array {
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

        $hue = self::hue($course->categoryname !== '' ? $course->categoryname : $name);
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
     * A stable hue (0-359) from a string, for cover art without an image.
     *
     * @param string $seed
     * @return int
     */
    public static function hue(string $seed): int {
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
    public static function monogram(string $title): string {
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
}
