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
 * Hook: the inline style on the storefront wrapper.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\storefront;

/**
 * Hook: the inline style on the storefront wrapper.
 *
 * Without listeners this sets --lc-accent from the "Accent colour" setting. An add-on can
 * change it, or clear it when the theme provides the store's colour tokens itself.
 */
#[\core\attribute\label('Lets plugins change or clear the storefront\'s inline accent colour style.')]
#[\core\attribute\tags('learncommerce')]
final class store_style {
    /**
     * Constructor.
     *
     * @param string $style Starts as the accent colour declaration.
     */
    public function __construct(
        /** @var string The inline style. */
        private string $style,
    ) {
    }

    /**
     * The inline style.
     *
     * @return string
     */
    public function get_style(): string {
        return $this->style;
    }

    /**
     * Replace the inline style ('' for none).
     *
     * @param string $style
     */
    public function set_style(string $style): void {
        $this->style = $style;
    }
}
