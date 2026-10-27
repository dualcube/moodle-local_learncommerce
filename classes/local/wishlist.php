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
 * Wishlist: courses a signed-in user has saved for later.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local;

/**
 * Wishlist: courses a signed-in user has saved for later.
 */
class wishlist {
    /** @var string Table name. */
    public const TABLE = 'local_learncommerce_wishlist';

    /**
     * Saved course ids, newest first.
     *
     * @param int $userid
     * @return int[]
     */
    public static function get_courseids(int $userid): array {
        global $DB;

        return array_map('intval', array_values(
            $DB->get_fieldset_select(self::TABLE, 'courseid', 'userid = ? ORDER BY timecreated DESC, id DESC', [$userid])
        ));
    }

    /**
     * Save the course if it isn't saved, otherwise remove it.
     *
     * @param int $userid
     * @param int $courseid
     * @return bool Whether the course is now in the wishlist.
     */
    public static function toggle(int $userid, int $courseid): bool {
        global $DB;

        if ($DB->record_exists(self::TABLE, ['userid' => $userid, 'courseid' => $courseid])) {
            $DB->delete_records(self::TABLE, ['userid' => $userid, 'courseid' => $courseid]);

            return false;
        }

        if (!product::is_available(product::get_by_course($courseid))) {
            throw new \moodle_exception('errornotforsale', 'local_learncommerce');
        }

        $DB->insert_record(self::TABLE, (object) [
            'userid' => $userid,
            'courseid' => $courseid,
            'timecreated' => time(),
        ]);

        return true;
    }
}
