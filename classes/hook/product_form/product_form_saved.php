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
 * Hook: the course product form was saved.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\product_form;

/**
 * Hook: the course product form was saved, so a listener that added fields to it (see
 * {@see product_form_fields}) can persist its own submitted values.
 */
#[\core\attribute\label('Lets plugins save the fields they added to the course product form.')]
#[\core\attribute\tags('learncommerce')]
final class product_form_saved {
    /**
     * Constructor.
     *
     * @param int $courseid
     * @param \stdClass $data Submitted form data.
     */
    public function __construct(
        /** @var int Course the product belongs to. */
        public readonly int $courseid,
        /** @var \stdClass Submitted form data. */
        public readonly \stdClass $data,
    ) {
    }
}
