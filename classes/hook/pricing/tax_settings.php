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
 * Hook: the tax rule for a buyer.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\pricing;

/**
 * Hook: the tax rule that applies to a buyer.
 *
 * Without listeners this is the single store-wide rate. Listeners can pick a rate by
 * the buyer's country or region, or zero-rate a business buyer.
 */
#[\core\attribute\label('Lets plugins choose the tax rate and label for a buyer.')]
#[\core\attribute\tags('learncommerce')]
final class tax_settings {
    /**
     * Constructor.
     *
     * @param array $tax As returned by store::get_tax_settings().
     * @param int $userid Buyer, 0 for a visitor.
     * @param string $currency
     */
    public function __construct(
        /** @var array{enabled: bool, rate: float, inclusive: bool, label: string} Tax rule. */
        private array $tax,
        /** @var int Buyer, 0 for a visitor. */
        public readonly int $userid,
        /** @var string Currency. */
        public readonly string $currency,
    ) {
    }

    /**
     * The tax rule.
     *
     * @return array{enabled: bool, rate: float, inclusive: bool, label: string}
     */
    public function get_tax(): array {
        return $this->tax;
    }

    /**
     * Replace the tax rule. Missing keys keep their current value.
     *
     * @param array $tax
     */
    public function set_tax(array $tax): void {
        $this->tax = $tax + $this->tax;
        $this->tax['rate'] = max(0.0, (float) $this->tax['rate']);
        $this->tax['enabled'] = (bool) $this->tax['enabled'];
        $this->tax['inclusive'] = (bool) $this->tax['inclusive'];
    }
}
