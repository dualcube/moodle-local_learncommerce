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
 * Add a course to, or remove it from, the signed-in user's wishlist.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_learncommerce\local\wishlist;

$courseid = required_param('courseid', PARAM_INT);
$returnurl = optional_param('returnurl', '/local/learncommerce/purchases.php?tab=wishlist', PARAM_LOCALURL);

$PAGE->set_context(\core\context\system::instance());
$PAGE->set_url(new moodle_url('/local/learncommerce/wishlist.php', ['courseid' => $courseid]));

// Wishlists belong to an account; visitors are sent to log in and come back to the course.
if (!isloggedin() || isguestuser()) {
    $SESSION->wantsurl = (new moodle_url('/local/learncommerce/product.php', ['id' => $courseid]))->out(false);
}

require_login(null, false, null, false);
require_sesskey();

try {
    $added = wishlist::toggle((int) $USER->id, $courseid);
    $message = get_string($added ? 'addedtowishlist' : 'removedfromwishlist', 'local_learncommerce');
    redirect(new moodle_url($returnurl), $message, null, \core\output\notification::NOTIFY_SUCCESS);
} catch (moodle_exception $e) {
    redirect(new moodle_url($returnurl), $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
}
