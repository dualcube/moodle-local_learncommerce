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

namespace local_learncommerce;

use local_learncommerce\local\pricing;

/**
 * Tests for cart totals: line discounts and tax.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_learncommerce\local\pricing
 */
final class pricing_test extends \advanced_testcase {
    /** @var array Tax switched off. */
    private const NOTAX = ['enabled' => false, 'rate' => 0, 'inclusive' => false, 'label' => 'Tax'];

    /**
     * Two-course cart used by most tests.
     *
     * @return array
     */
    private function lines(): array {
        return [
            ['courseid' => 1, 'price' => 49.0],
            ['courseid' => 2, 'price' => 99.0],
        ];
    }

    public function test_no_discount_no_tax(): void {
        $result = pricing::calculate($this->lines(), self::NOTAX, 'USD');

        $this->assertEqualsWithDelta(148.0, $result['subtotal'], 0.001);
        $this->assertEqualsWithDelta(0.0, $result['discount'], 0.001);
        $this->assertEqualsWithDelta(0.0, $result['tax'], 0.001);
        $this->assertEqualsWithDelta(148.0, $result['total'], 0.001);
    }

    public function test_exclusive_tax_is_added_on_top(): void {
        $tax = ['enabled' => true, 'rate' => 10, 'inclusive' => false, 'label' => 'VAT'];
        $result = pricing::calculate($this->lines(), $tax, 'USD');

        $this->assertEqualsWithDelta(14.8, $result['tax'], 0.001);
        $this->assertEqualsWithDelta(162.8, $result['total'], 0.001);
        $this->assertFalse($result['taxinclusive']);
    }

    public function test_inclusive_tax_is_part_of_the_price(): void {
        $tax = ['enabled' => true, 'rate' => 20, 'inclusive' => true, 'label' => 'VAT'];
        $result = pricing::calculate([['courseid' => 1, 'price' => 120.0]], $tax, 'USD');

        $this->assertEqualsWithDelta(20.0, $result['tax'], 0.001);
        $this->assertEqualsWithDelta(120.0, $result['total'], 0.001);
        $this->assertTrue($result['taxinclusive']);
    }

    /**
     * A line already carrying a 'discount' key (as an add-on listening to the
     * cart_lines hook would set) is honoured by pricing::calculate() as-is.
     */
    public function test_line_discount_set_by_a_hook_listener_is_applied(): void {
        $lines = [
            ['courseid' => 1, 'price' => 49.0, 'discount' => 9.8],
            ['courseid' => 2, 'price' => 99.0, 'discount' => 0.0],
        ];
        $result = pricing::calculate($lines, self::NOTAX, 'USD');

        $this->assertEqualsWithDelta(9.8, $result['discount'], 0.001);
        $this->assertEqualsWithDelta(39.2, $result['lines'][0]['total'], 0.001);
        $this->assertEqualsWithDelta(138.2, $result['total'], 0.001);
    }

    /**
     * A discount can never take a line below zero, even if a listener sets one
     * larger than the line's price.
     */
    public function test_line_discount_is_capped_at_the_line_price(): void {
        $lines = [['courseid' => 1, 'price' => 40.0, 'discount' => 500.0]];
        $result = pricing::calculate($lines, self::NOTAX, 'USD');

        $this->assertEqualsWithDelta(40.0, $result['discount'], 0.001);
        $this->assertEqualsWithDelta(0.0, $result['total'], 0.001);
    }

    public function test_zero_decimal_currency_rounds_to_whole_units(): void {
        $result = pricing::calculate(
            [['courseid' => 1, 'price' => 1000.0, 'discount' => 330.0]],
            self::NOTAX,
            'JPY'
        );

        $this->assertEqualsWithDelta(330.0, $result['discount'], 0.001);
        $this->assertEqualsWithDelta(670.0, $result['total'], 0.001);
    }
}
