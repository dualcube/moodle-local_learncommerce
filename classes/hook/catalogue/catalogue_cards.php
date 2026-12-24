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
 * Hook: extra sections/cards on the shop page, alongside course cards.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\catalogue;

/**
 * Hook: extra sections/cards on the shop page, alongside course cards.
 *
 * Lets add-ons (such as bundles) show their own products on the shop page, instead of a
 * separate page, and add their own value(s) to the shop's "Type" filter. Listeners add
 * pre-rendered HTML (one full section with its own heading and grid, or none at all) rather
 * than a card shape, so the shop doesn't need to know anything about what it is showing.
 */
#[\core\attribute\label('Lets plugins add extra sections (e.g. bundles) and type filter options to the shop page.')]
#[\core\attribute\tags('learncommerce')]
final class catalogue_cards {
    /** @var string HTML of the extra section(s), in the order they were added. */
    private array $html = [];

    /** @var array[] Extra "Type" filter options added by listeners: [value, label]. */
    private array $typeoptions = [];

    /**
     * Constructor.
     *
     * @param string $type The shop's current "Type" filter value; '' means "all".
     * @param bool $filtered Whether the shop page has a category or search filter active.
     * @param int $page Zero-based page number.
     */
    public function __construct(
        /** @var string The shop's current "Type" filter value; '' means "all". */
        public readonly string $type,
        /** @var bool Whether the shop page has a category or search filter active. */
        public readonly bool $filtered,
        /** @var int Zero-based page number. */
        public readonly int $page,
    ) {
    }

    /**
     * Add a section. It is output as it is, so it must already be escaped.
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

    /**
     * Add a value to the shop's "Type" filter, e.g. ('bundle', 'Bundle').
     *
     * @param string $value
     * @param string $label
     */
    public function add_type_option(string $value, string $label): void {
        $this->typeoptions[] = ['value' => $value, 'label' => $label];
    }

    /**
     * Extra "Type" filter options added by listeners.
     *
     * @return array[] Each ['value' => ..., 'label' => ...].
     */
    public function get_type_options(): array {
        return $this->typeoptions;
    }
}
