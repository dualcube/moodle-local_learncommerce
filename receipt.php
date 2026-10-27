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
 * Download an order's PDF receipt.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_learncommerce\local\order_manager;
use local_learncommerce\local\receipt;

$id = required_param('id', PARAM_INT);

require_login(null, false);

$PAGE->set_context(\core\context\system::instance());
$PAGE->set_url(new moodle_url('/local/learncommerce/receipt.php', ['id' => $id]));

$order = order_manager::get($id);
$canmanage = has_capability('local/learncommerce:manageorders', \core\context\system::instance());

if (!$order || ((int) $order->userid !== (int) $USER->id && !$canmanage)) {
    throw new moodle_exception('errororder', 'local_learncommerce');
}

if (!in_array($order->status, [order_manager::STATUS_COMPLETED, order_manager::STATUS_REFUNDED], true)) {
    throw new moodle_exception('errorreceiptunpaid', 'local_learncommerce');
}

receipt::create_pdf($order)->Output(receipt::get_filename($order), 'D');
