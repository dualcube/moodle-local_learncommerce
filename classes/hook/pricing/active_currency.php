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
 * Hook: the currency the current buyer shops in.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\pricing;

/**
 * Hook: the currency the current buyer shops in.
 *
 * Without listeners this is the store currency. An add-on offering several currencies
 * sets the buyer's choice here; prices, the cart and new orders then use it.
 */
#[\core\attribute\label('Lets plugins choose the currency the current buyer shops in.')]
#[\core\attribute\tags('learncommerce')]
final class active_currency {
    /**
     * Constructor.
     *
     * @param string $currency Starts as the store currency.
     * @param string $storecurrency The store currency, which every base price is in.
     */
    public function __construct(
        /** @var string The buyer's currency. */
        private string $currency,
        /** @var string The store currency. */
        public readonly string $storecurrency,
    ) {
    }

    /**
     * The buyer's currency.
     *
     * @return string
     */
    public function get_currency(): string {
        return $this->currency;
    }

    /**
     * Use another currency, a three letter ISO 4217 code.
     *
     * @param string $currency
     */
    public function set_currency(string $currency): void {
        $this->currency = strtoupper($currency);
    }
}
