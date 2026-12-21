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
 * Hook: convert an amount between currencies.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\pricing;

/**
 * Hook: convert an amount from one currency to another.
 *
 * Used for amounts set in the store currency, such as fixed-amount coupons, when the
 * buyer shops in another currency. Without a listener the amount is left unchanged.
 */
#[\core\attribute\label('Lets plugins convert amounts between currencies.')]
#[\core\attribute\tags('learncommerce')]
final class currency_conversion implements \Psr\EventDispatcher\StoppableEventInterface {
    /** @var float|null Converted amount, once a listener has worked it out. */
    private ?float $result = null;

    /**
     * Constructor.
     *
     * @param float $amount
     * @param string $from
     * @param string $to
     */
    public function __construct(
        /** @var float Amount. */
        public readonly float $amount,
        /** @var string From currency. */
        public readonly string $from,
        /** @var string To currency. */
        public readonly string $to,
    ) {
    }

    /**
     * Give the converted amount.
     *
     * @param float $result
     */
    public function set_result(float $result): void {
        $this->result = $result;
    }

    /**
     * The converted amount, or null when no listener could convert it.
     *
     * @return float|null
     */
    public function get_result(): ?float {
        return $this->result;
    }

    /**
     * The first listener that converts the amount wins.
     *
     * @return bool
     */
    public function isPropagationStopped(): bool { // phpcs:ignore moodle.NamingConventions.ValidFunctionName.LowercaseMethod
        return $this->result !== null;
    }
}
