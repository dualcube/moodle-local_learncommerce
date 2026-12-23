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
 * Hook: template data for an order's header, lines and totals.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\checkout;

/**
 * Hook: template data for an order's header, lines and totals.
 *
 * Dispatched by the order page so a listener can build the export. The free plugin
 * has no export of its own, so without a listener the data stays null.
 */
#[\core\attribute\label('Lets a plugin build the template data shown on an order page.')]
#[\core\attribute\tags('learncommerce')]
final class order_export {
    /**
     * Constructor.
     *
     * @param \stdClass $order Order record.
     * @param array|null $data Template data, null while no listener has built it.
     */
    public function __construct(
        /** @var \stdClass Order record. */
        public readonly \stdClass $order,
        /** @var array|null Template data. */
        private ?array $data = null,
    ) {
    }

    /**
     * Template data for the order, or null when no listener built it.
     *
     * @return array|null
     */
    public function get_data(): ?array {
        return $this->data;
    }

    /**
     * Set the template data for the order.
     *
     * @param array $data
     */
    public function set_data(array $data): void {
        $this->data = $data;
    }
}
