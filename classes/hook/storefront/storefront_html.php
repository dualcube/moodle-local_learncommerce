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
 * Hook: extra HTML on a storefront page.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\storefront;

/**
 * Hook: extra HTML on a storefront page.
 *
 * Each page offers named slots:
 * - product: "buy" (in the buy box, under the buttons) and "main" (under the course details);
 *   params: courseid.
 * - cart: "summary" (under the totals) and "main" (under the lines).
 * - checkout: "payment" (above the payment methods) and "summary" (under the totals).
 * - order: "actions" (under the pay and receipt buttons) and "main" (under the order lines);
 *   params: order.
 * - purchases: "main" (above the orders).
 */
#[\core\attribute\label('Lets plugins add HTML to slots on the storefront pages.')]
#[\core\attribute\tags('learncommerce')]
final class storefront_html {
    /** @var string[] HTML fragments, in the order they were added. */
    private array $html = [];

    /**
     * Constructor.
     *
     * @param string $page product, cart, checkout, order or purchases.
     * @param string $slot
     * @param array $params Page specific, see the class comment.
     */
    public function __construct(
        /** @var string Page. */
        public readonly string $page,
        /** @var string Slot on the page. */
        public readonly string $slot,
        /** @var array Page specific parameters. */
        public readonly array $params = [],
    ) {
    }

    /**
     * Add a fragment. It is output as it is, so it must already be escaped.
     *
     * @param string $html
     */
    public function add_html(string $html): void {
        if ($html !== '') {
            $this->html[] = $html;
        }
    }

    /**
     * Everything added.
     *
     * @return string
     */
    public function get_html(): string {
        return implode("\n", $this->html);
    }
}
