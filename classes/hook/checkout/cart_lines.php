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
 * Hook: the cart's lines, after each course has been priced.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\checkout;

/**
 * Hook: the cart's lines, after each course has been priced and before coupon and tax.
 *
 * Listeners can change a line's price, regular price or access length, for cart-wide
 * offers that depend on what else is in the cart. Each line is an array with at least
 * courseid, productid, coursename, price, regularprice and durationdays.
 */
#[\core\attribute\label('Lets plugins adjust cart lines before coupons and tax are worked out.')]
#[\core\attribute\tags('learncommerce')]
final class cart_lines {
    /**
     * Constructor.
     *
     * @param array[] $lines
     * @param int $userid Cart owner, 0 for a visitor.
     * @param string $currency
     */
    public function __construct(
        /** @var array[] Cart lines. */
        private array $lines,
        /** @var int Cart owner, 0 for a visitor. */
        public readonly int $userid,
        /** @var string Cart currency. */
        public readonly string $currency,
    ) {
    }

    /**
     * The lines.
     *
     * @return array[]
     */
    public function get_lines(): array {
        return $this->lines;
    }

    /**
     * Replace the lines.
     *
     * @param array[] $lines
     */
    public function set_lines(array $lines): void {
        $this->lines = array_values($lines);
    }
}
