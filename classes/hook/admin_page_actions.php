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
 * Hook: extra buttons at the top of a store admin page.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook;

/**
 * Hook: extra buttons at the top of a store admin page. Pages: products.
 */
#[\core\attribute\label('Lets plugins add buttons to the store admin pages.')]
#[\core\attribute\tags('learncommerce')]
final class admin_page_actions {
    /** @var array[] Each {url, label}. */
    private array $actions = [];

    /**
     * Constructor.
     *
     * @param string $page
     */
    public function __construct(
        /** @var string Admin page. */
        public readonly string $page,
    ) {
    }

    /**
     * Add a button.
     *
     * @param \moodle_url $url
     * @param string $label Plain text.
     */
    public function add_action(\moodle_url $url, string $label): void {
        $this->actions[] = ['url' => $url, 'label' => $label];
    }

    /**
     * Every button added.
     *
     * @return array[] Each {url, label}.
     */
    public function get_actions(): array {
        return $this->actions;
    }
}
