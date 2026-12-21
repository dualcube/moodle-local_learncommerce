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
 * Choices for the store's settings menus.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\store;

use core_payment\helper as payment_helper;

/**
 * Choices for the store's settings menus (settings page and setup wizard).
 */
class settings_menus {
    /**
     * Currencies the core payment subsystem knows about, for settings menus.
     *
     * @return string[] Keyed by currency code.
     */
    public static function get_currency_choices(): array {
        $choices = [];

        foreach (payment_helper::get_supported_currencies() as $code) {
            $choices[$code] = get_string_manager()->string_exists($code, 'core_currencies')
                ? get_string($code, 'core_currencies') . ' (' . $code . ')'
                : $code;
        }

        \core_collator::asort($choices);

        return $choices;
    }

    /**
     * Core payment accounts, for settings menus, with a "none" choice first.
     *
     * @return string[] Keyed by account id.
     */
    public static function get_payment_account_choices(): array {
        $choices = [0 => get_string('nopaymentaccount', 'local_learncommerce')];

        return $choices + payment_helper::get_payment_accounts_menu(\core\context\system::instance());
    }
}
