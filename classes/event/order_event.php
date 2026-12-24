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
 * Base class for the store's order events.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\event;

/**
 * What every order event shares: the object table, edulevel, URL, backup mapping, and the
 * 'u' crud every one of them except order_created uses. A subclass sets only what differs:
 * crud (order_created only), name and description.
 *
 * This plugin's own order_created, order_paid and order_cancelled extend it. LearnCommerce
 * Pro's order_refunded (classes/event/order_refunded.php there) extends it too, since
 * refunding is a Pro-only feature but still a state of an order this plugin owns.
 */
abstract class order_event extends \core\event\base {
    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_learncommerce_orders';
    }

    /**
     * Returns relevant URL.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/learncommerce/order.php', ['id' => $this->objectid]);
    }

    /**
     * Object id mapping for backup and restore; store records are not part of course backups.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_learncommerce_orders', 'restore' => \core\event\base::NOT_MAPPED];
    }
}
