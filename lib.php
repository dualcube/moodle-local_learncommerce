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
 * Callbacks into core navigation and file serving.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Font Awesome icons for this plugin's pix, so they follow the theme's icon system.
 *
 * @return string[]
 */
function local_learncommerce_get_fontawesome_icon_map() {
    return [
        'local_learncommerce:cart' => 'fa-cart-shopping',
        'local_learncommerce:heart' => 'fa-regular fa-heart',
        'local_learncommerce:heartfilled' => 'fa-solid fa-heart',
        'local_learncommerce:receipt' => 'fa-receipt',
        'local_learncommerce:store' => 'fa-store',
    ];
}

/**
 * Serve the store logo. It appears on the public storefront and receipts, so it
 * needs no login, like the site logo.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool false if the file was not found.
 * @SuppressWarnings(PHPMD.UnusedFormalParameter) Signature is fixed by core's pluginfile.php.
 */
function local_learncommerce_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_SYSTEM || $filearea !== 'storelogo') {
        return false;
    }

    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    $file = get_file_storage()->get_file($context->id, 'local_learncommerce', 'storelogo', 0, $filepath, $filename);

    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, DAYSECS, 0, $forcedownload, $options);
}

/**
 * Add "Sell in store" to the course's More menu for store managers.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context $context
 * @SuppressWarnings(PHPMD.UnusedFormalParameter) Signature is fixed by the core navigation callback.
 */
function local_learncommerce_extend_navigation_course(navigation_node $navigation, stdClass $course, context $context) {
    if ($course->id == SITEID || !has_capability('local/learncommerce:manageproducts', \core\context\system::instance())) {
        return;
    }

    $navigation->add(
        get_string('sellinstore', 'local_learncommerce'),
        new moodle_url('/local/learncommerce/admin/product.php', ['courseid' => $course->id]),
        navigation_node::TYPE_SETTING,
        null,
        'local_learncommerce_product',
        new pix_icon('i/payment', '')
    );
}

/**
 * Add "My purchases" to the user's own profile page.
 *
 * @param \core_user\output\myprofile\tree $tree
 * @param stdClass $user
 * @param bool $iscurrentuser
 * @param stdClass|null $course
 * @SuppressWarnings(PHPMD.UnusedFormalParameter) Signature is fixed by the core myprofile callback.
 */
function local_learncommerce_myprofile_navigation(\core_user\output\myprofile\tree $tree, $user, $iscurrentuser, $course) {
    if (!$iscurrentuser || isguestuser($user)) {
        return;
    }

    $tree->add_node(new \core_user\output\myprofile\node(
        'miscellaneous',
        'local_learncommerce_purchases',
        get_string('mypurchases', 'local_learncommerce'),
        null,
        new moodle_url('/local/learncommerce/purchases.php')
    ));
}
