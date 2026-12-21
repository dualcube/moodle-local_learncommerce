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
 * Hook: whether a buyer may buy a course.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\checkout;

/**
 * Hook: whether a buyer may buy a course right now.
 *
 * Checked when a course is added to the cart, when the cart is shown and on the product
 * page. A listener that blocks the purchase gives the reason the buyer sees.
 */
#[\core\attribute\label('Lets plugins stop a course from being bought, with a reason.')]
#[\core\attribute\tags('learncommerce')]
final class purchase_check implements \Psr\EventDispatcher\StoppableEventInterface {
    /** @var string Why the course can't be bought; empty while it can. */
    private string $reason = '';

    /**
     * Constructor.
     *
     * @param int $courseid
     * @param int $userid Buyer, 0 for a visitor.
     */
    public function __construct(
        /** @var int Course. */
        public readonly int $courseid,
        /** @var int Buyer, 0 for a visitor. */
        public readonly int $userid,
    ) {
    }

    /**
     * Stop the purchase.
     *
     * @param string $reason Shown to the buyer.
     */
    public function block(string $reason): void {
        $this->reason = $reason;
    }

    /**
     * Why the course can't be bought, or '' when it can.
     *
     * @return string
     */
    public function get_reason(): string {
        return $this->reason;
    }

    /**
     * Once one listener blocks the purchase, the others needn't run.
     *
     * @return bool
     */
    public function isPropagationStopped(): bool { // phpcs:ignore moodle.NamingConventions.ValidFunctionName.LowercaseMethod
        return $this->reason !== '';
    }
}
