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
 * Hook: extra per-course flags for a buyer, such as being in their wishlist.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook;

/**
 * Hook: extra per-course flags for a buyer, merged into what product cards and pages get.
 * The store reads "inwishlist"; add-ons may set others for their own templates.
 */
#[\core\attribute\label('Lets plugins mark courses for a buyer, such as being in their wishlist.')]
#[\core\attribute\tags('learncommerce')]
final class course_state {
    /** @var array<int, array<string, bool>> Flags keyed by course id. */
    private array $flags = [];

    /**
     * Constructor.
     *
     * @param int[] $courseids Courses shown.
     * @param int $userid Buyer, 0 for a visitor.
     */
    public function __construct(
        /** @var int[] Courses shown. */
        public readonly array $courseids,
        /** @var int Buyer, 0 for a visitor. */
        public readonly int $userid,
    ) {
    }

    /**
     * Set a flag on a course.
     *
     * @param int $courseid
     * @param string $flag
     * @param bool $value
     */
    public function set_flag(int $courseid, string $flag, bool $value = true): void {
        $this->flags[$courseid][$flag] = $value;
    }

    /**
     * A course's flags.
     *
     * @param int $courseid
     * @return array<string, bool>
     */
    public function get_flags(int $courseid): array {
        return $this->flags[$courseid] ?? [];
    }
}
