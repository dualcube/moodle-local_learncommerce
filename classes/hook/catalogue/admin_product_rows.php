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
 * Hook: extra tabs and rows (such as bundles) on the store's Products admin list.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\catalogue;

/**
 * Hook: extra tabs and rows (such as bundles) on the store's Products admin list. A listener
 * always adds its tab(s), and adds rows only when its tab is the one currently open.
 */
#[\core\attribute\label('Lets plugins add a tab of other kinds of product, such as bundles, to the Products admin page.')]
#[\core\attribute\tags('learncommerce')]
final class admin_product_rows {
    /** @var array[] Tabs added, see add_tab(). */
    private array $tabs = [];

    /** @var array[] Rows added, see add_row(). */
    private array $rows = [];

    /**
     * Constructor.
     *
     * @param string $tab The tab currently open: 'course', or a value added with add_tab().
     * @param string $search Search text, '' for none.
     * @param string $status Status filter, meaning left to the tab: all, published, draft, etc.
     * @param \moodle_url $returnurl The list page, for edit and delete pages to come back to.
     */
    public function __construct(
        /** @var string The tab currently open: 'course', or a value added with add_tab(). */
        public readonly string $tab,
        /** @var string Search text, '' for none. */
        public readonly string $search,
        /** @var string Status filter, meaning left to the tab: all, published, draft, etc. */
        public readonly string $status,
        /** @var \moodle_url The list page. */
        public readonly \moodle_url $returnurl,
    ) {
    }

    /**
     * Add a tab, e.g. ('bundles', 'Bundles'). Call this whether or not it is the open tab.
     *
     * @param string $key
     * @param string $label
     * @param \moodle_url|null $addurl "Add" button shown only while this tab is open, or none.
     * @param string $addlabel Required when $addurl is given.
     */
    public function add_tab(string $key, string $label, ?\moodle_url $addurl = null, string $addlabel = ''): void {
        $this->tabs[] = ['key' => $key, 'label' => $label, 'addurl' => $addurl, 'addlabel' => $addlabel];
    }

    /**
     * Every tab added.
     *
     * @return array[] Each {key, label}.
     */
    public function get_tabs(): array {
        return $this->tabs;
    }

    /**
     * Whether a listener's rows belong on the tab currently open: its own tab, or the
     * combined "All" tab.
     *
     * @param string $key The listener's own tab key, e.g. 'bundles'.
     * @return bool
     */
    public function wants(string $key): bool {
        return $this->tab === $key || $this->tab === 'all';
    }

    /**
     * Add a row to the open tab. Leave out rows the filters exclude. Call only when $tab
     * matches the tab this row belongs to.
     *
     * @param array $row {name, price (plain text), access, published (bool),
     *     editurl, viewurl, deleteurl (moodle_url or null), type (plain text, shown only
     *     on the combined "All" tab, where more than one kind of row can appear)}.
     */
    public function add_row(array $row): void {
        $this->rows[] = $row;
    }

    /**
     * Every row added.
     *
     * @return array[]
     */
    public function get_rows(): array {
        return $this->rows;
    }
}
