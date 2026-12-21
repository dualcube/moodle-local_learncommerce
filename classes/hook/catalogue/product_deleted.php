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
 * Hook: a course was taken out of the store.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\catalogue;

/**
 * Hook: a course was taken out of the store, so add-ons can forget what they keep for it.
 */
#[\core\attribute\label('Tells plugins a course was taken out of the store.')]
#[\core\attribute\tags('learncommerce')]
final class product_deleted {
    /**
     * Constructor.
     *
     * @param int $courseid
     */
    public function __construct(
        /** @var int Course taken out of the store. */
        public readonly int $courseid,
    ) {
    }
}
