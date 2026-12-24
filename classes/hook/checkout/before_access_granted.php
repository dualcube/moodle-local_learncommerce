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
 * Hook: a paid order line is about to enrol its buyer.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\checkout;

/**
 * Hook: a paid order line is about to enrol its buyer.
 *
 * A listener that delivers the line some other way (a gift for someone else, a course
 * unlocked later, access the buyer already holds) calls skip(); the store then leaves
 * the buyer's enrolment alone for that line.
 */
#[\core\attribute\label('Lets plugins deliver a paid order line instead of enrolling the buyer.')]
#[\core\attribute\tags('learncommerce')]
final class before_access_granted implements \Psr\EventDispatcher\StoppableEventInterface {
    /** @var bool Whether a listener took over this line. */
    private bool $skipped = false;

    /**
     * Constructor.
     *
     * @param \stdClass $order
     * @param \stdClass $item
     */
    public function __construct(
        /** @var \stdClass Order. */
        public readonly \stdClass $order,
        /** @var \stdClass Order item. */
        public readonly \stdClass $item,
    ) {
    }

    /**
     * Don't enrol the buyer for this line.
     */
    public function skip(): void {
        $this->skipped = true;
    }

    /**
     * Whether a listener took over this line.
     *
     * @return bool
     */
    public function is_skipped(): bool {
        return $this->skipped;
    }

    /**
     * Once one listener has taken over the line, the others needn't run.
     *
     * @return bool
     */
    public function isPropagationStopped(): bool { // phpcs:ignore moodle.NamingConventions.ValidFunctionName.LowercaseMethod
        return $this->skipped;
    }
}
