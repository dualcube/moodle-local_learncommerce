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
 * Accounts created during checkout.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\store;

/**
 * Accounts created during checkout.
 */
class account {
    /**
     * A free username based on the buyer's email address.
     *
     * The email itself is tried first, since that is what buyers expect to log in
     * with; a number is added only if another account already uses it as a username.
     *
     * @param string $email
     * @return string
     */
    public static function unique_username(string $email): string {
        global $CFG, $DB;

        $base = \core_user::clean_field(\core_text::strtolower(trim($email)), 'username');

        if ($base === '') {
            $base = 'buyer';
        }

        $candidate = $base;
        $suffix = 1;

        while ($DB->record_exists('user', ['username' => $candidate, 'mnethostid' => $CFG->mnet_localhost_id])) {
            $suffix++;
            $candidate = $base . $suffix;
        }

        return $candidate;
    }
}
