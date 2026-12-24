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
 * Hook: the payment account that takes payments in a currency.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\pricing;

/**
 * Hook: the core payment account that takes payments in a currency.
 *
 * Without listeners every currency goes to the store's payment account.
 */
#[\core\attribute\label('Lets plugins route payments in a currency to another payment account.')]
#[\core\attribute\tags('learncommerce')]
final class payment_account {
    /**
     * Constructor.
     *
     * @param string $currency
     * @param int $accountid Starts as the store's payment account.
     */
    public function __construct(
        /** @var string Currency. */
        public readonly string $currency,
        /** @var int Payment account id. */
        private int $accountid,
    ) {
    }

    /**
     * Payment account id, 0 for none.
     *
     * @return int
     */
    public function get_accountid(): int {
        return $this->accountid;
    }

    /**
     * Use another payment account.
     *
     * @param int $accountid
     */
    public function set_accountid(int $accountid): void {
        $this->accountid = $accountid;
    }
}
