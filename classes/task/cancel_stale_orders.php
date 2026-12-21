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
 * Cancel online orders that were never paid.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\task;

use local_learncommerce\local\order\order_manager;
use local_learncommerce\local\store\store;

/**
 * Cancel online orders that were never paid.
 *
 * Only "pending" online orders are touched: offline orders on hold wait for an admin,
 * however long the bank transfer takes.
 */
class cancel_stale_orders extends \core\task\scheduled_task {
    /**
     * Task name shown to admins.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_cancelstaleorders', 'local_learncommerce');
    }

    /**
     * Cancel pending orders older than the configured number of days.
     */
    public function execute() {
        global $DB;

        $days = (int) store::config('pendingorderdays', 7);

        if ($days <= 0) {
            mtrace('Automatic cancelling of unpaid orders is turned off.');
            return;
        }

        $orders = $DB->get_records_select(
            order_manager::TABLE,
            'status = :pending AND timecreated < :before',
            ['pending' => order_manager::STATUS_PENDING, 'before' => time() - $days * DAYSECS]
        );

        foreach ($orders as $order) {
            order_manager::cancel_order($order, get_string('cancelledunpaid', 'local_learncommerce', $days));
        }

        mtrace('Cancelled ' . count($orders) . ' unpaid order(s).');
    }
}
