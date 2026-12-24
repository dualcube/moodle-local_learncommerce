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
 * Hook: a link to a page an add-on provides.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\storefront;

/**
 * Hook: a link to a page an add-on provides. The store shows the link only when a listener
 * sets one; this plugin has none of these pages itself.
 *
 * Names asked for:
 * - purchases: the buyer's purchases page (store bar, breadcrumbs, after paying).
 * - wishlist: where the wishlist heart posts to.
 * - receipt: an order's receipt; params: orderid.
 * - adminorder: an order's page for store managers; params: orderid.
 */
#[\core\attribute\label('Lets plugins provide links to their own store pages, such as purchases or receipts.')]
#[\core\attribute\tags('learncommerce')]
final class store_url {
    /** @var \moodle_url|null The link, null while no listener provides one. */
    private ?\moodle_url $url = null;

    /**
     * Constructor.
     *
     * @param string $name See the class comment.
     * @param array $params Name specific, see the class comment.
     */
    public function __construct(
        /** @var string Which link. */
        public readonly string $name,
        /** @var array Name specific parameters. */
        public readonly array $params = [],
    ) {
    }

    /**
     * Provide the link.
     *
     * @param \moodle_url $url
     */
    public function set_url(\moodle_url $url): void {
        $this->url = $url;
    }

    /**
     * The link, or null when no listener provides one.
     *
     * @return \moodle_url|null
     */
    public function get_url(): ?\moodle_url {
        return $this->url;
    }
}
