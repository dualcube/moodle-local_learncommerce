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
 * Hook: add fields to the course product (sell in store) form, and their defaults.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\product_form;

/**
 * Hook: add fields to the course product (sell in store) form, and their defaults.
 *
 * Dispatched twice: once while the form is being built, with $mform set, so a listener can
 * add its own elements (and hideIf the free plugin's own elements, since they share the
 * same $mform); once while loading an existing product, with $mform null, so a listener can
 * contribute default values for the fields it added.
 */
#[\core\attribute\label('Lets plugins add fields to the course product form.')]
#[\core\attribute\tags('learncommerce')]
final class product_form_fields {
    /** @var array Values contributed by listeners, name => value. */
    private array $defaults = [];

    /**
     * Constructor.
     *
     * @param int $courseid
     * @param \MoodleQuickForm|null $mform Set only while the form is being built.
     */
    public function __construct(
        /** @var int Course the product belongs to. */
        public readonly int $courseid,
        /** @var \MoodleQuickForm|null The form, while it is being built. */
        public readonly ?\MoodleQuickForm $mform = null,
    ) {
    }

    /**
     * Contribute a default value for an existing product, for a field the listener added.
     *
     * @param string $name
     * @param mixed $value
     */
    public function set_default(string $name, $value): void {
        $this->defaults[$name] = $value;
    }

    /**
     * Every default contributed.
     *
     * @return array
     */
    public function get_defaults(): array {
        return $this->defaults;
    }
}
