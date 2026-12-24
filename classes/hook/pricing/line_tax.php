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
 * Hook: tax each order line on its own.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\pricing;

/**
 * Hook: tax each order line on its own, for example by tax class or with stacked rates.
 *
 * Dispatched by pricing::calculate() when tax is on. Without a listener setting line taxes,
 * the order's single rate applies to the whole order.
 */
#[\core\attribute\label('Lets plugins work out the tax of each order line.')]
#[\core\attribute\tags('learncommerce')]
final class line_tax {
    /** @var float[]|null Tax per line keyed like the lines, null while no listener set it. */
    private ?array $taxes = null;

    /**
     * Constructor.
     *
     * @param array $lines Each with courseid, price, discount and total (after discount).
     * @param array $tax The tax rule, as from store::get_tax_settings_for().
     * @param bool $inclusive Whether totals include tax.
     * @param string $currency
     * @param int $userid Buyer the tax rule is for, 0 when not known.
     */
    public function __construct(
        /** @var array Order lines. */
        public readonly array $lines,
        /** @var array Tax rule. */
        public readonly array $tax,
        /** @var bool Whether totals include tax. */
        public readonly bool $inclusive,
        /** @var string Currency. */
        public readonly string $currency,
        /** @var int Buyer, 0 when not known. */
        public readonly int $userid = 0,
    ) {
    }

    /**
     * Set the tax of every line.
     *
     * @param float[] $taxes Keyed like the lines.
     */
    public function set_taxes(array $taxes): void {
        $this->taxes = $taxes;
    }

    /**
     * The line taxes, or null when no listener set them.
     *
     * @return float[]|null
     */
    public function get_taxes(): ?array {
        return $this->taxes;
    }
}
