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
 * Remind buyers before their course access ends.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\task;

use local_learncommerce\local\order\notifier;
use local_learncommerce\local\order\order_manager;
use local_learncommerce\local\store\store;

/**
 * Remind buyers before their course access ends.
 */
class send_expiry_reminders extends \core\task\scheduled_task {
    /**
     * Task name shown to admins.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_sendexpiryreminders', 'local_learncommerce');
    }

    /**
     * Send one reminder per item whose access ends within the configured number of days.
     */
    public function execute() {
        global $DB;

        $days = (int) store::config('expiryreminderdays', 7);

        if ($days <= 0) {
            mtrace('Expiry reminders are turned off.');
            return;
        }

        $now = time();
        $sql = "SELECT i.*
                  FROM {local_learncommerce_item} i
                  JOIN {local_learncommerce_orders} o ON o.id = i.orderid
                 WHERE i.enrolled = 1 AND i.expirynotified = 0
                       AND i.timeend > :now AND i.timeend <= :until
                       AND o.status = :completed";

        $items = $DB->get_records_sql($sql, [
            'now' => $now,
            'until' => $now + $days * DAYSECS,
            'completed' => order_manager::STATUS_COMPLETED,
        ]);

        foreach ($items as $item) {
            $order = order_manager::get((int) $item->orderid);
            notifier::expiry_reminder($order, $item);
            $DB->set_field('local_learncommerce_item', 'expirynotified', 1, ['id' => $item->id]);
        }

        mtrace('Sent ' . count($items) . ' expiry reminder(s).');
    }
}
