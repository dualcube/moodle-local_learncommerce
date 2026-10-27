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

use local_learncommerce\local\coupon;
use local_learncommerce\local\pricing;

/**
 * Tests for cart totals: coupons and tax.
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

    /**
     * Coupon record without touching the database.
     *
     * @param string $type
     * @param float $amount
     * @param int $courseid
     * @return \stdClass
     */
    private function coupon(string $type, float $amount, int $courseid = 0): \stdClass {
        return (object) ['discounttype' => $type, 'amount' => $amount, 'courseid' => $courseid];
    }

    public function test_no_coupon_no_tax(): void {
        $result = pricing::calculate($this->lines(), null, self::NOTAX, 'USD');

        $this->assertEqualsWithDelta(148.0, $result['subtotal'], 0.001);
        $this->assertEqualsWithDelta(0.0, $result['discount'], 0.001);
        $this->assertEqualsWithDelta(0.0, $result['tax'], 0.001);
        $this->assertEqualsWithDelta(148.0, $result['total'], 0.001);
    }

    public function test_percent_coupon_with_exclusive_tax(): void {
        $tax = ['enabled' => true, 'rate' => 10, 'inclusive' => false, 'label' => 'VAT'];
        $result = pricing::calculate($this->lines(), $this->coupon(coupon::TYPE_PERCENT, 20), $tax, 'USD');

        $this->assertEqualsWithDelta(29.6, $result['discount'], 0.001);
        $this->assertEqualsWithDelta(11.84, $result['tax'], 0.001);
        $this->assertEqualsWithDelta(130.24, $result['total'], 0.001);
        $this->assertEqualsWithDelta(9.8, $result['lines'][0]['discount'], 0.001);
        $this->assertEqualsWithDelta(39.2, $result['lines'][0]['total'], 0.001);
    }

    public function test_inclusive_tax_is_part_of_the_price(): void {
        $tax = ['enabled' => true, 'rate' => 20, 'inclusive' => true, 'label' => 'VAT'];
        $result = pricing::calculate([['courseid' => 1, 'price' => 120.0]], null, $tax, 'USD');

        $this->assertEqualsWithDelta(20.0, $result['tax'], 0.001);
        $this->assertEqualsWithDelta(120.0, $result['total'], 0.001);
        $this->assertTrue($result['taxinclusive']);
    }

    public function test_course_coupon_only_discounts_its_course(): void {
        $result = pricing::calculate($this->lines(), $this->coupon(coupon::TYPE_PERCENT, 50, 2), self::NOTAX, 'USD');

        $this->assertEqualsWithDelta(0.0, $result['lines'][0]['discount'], 0.001);
        $this->assertEqualsWithDelta(49.5, $result['lines'][1]['discount'], 0.001);
        $this->assertEqualsWithDelta(98.5, $result['total'], 0.001);
    }

    public function test_fixed_coupon_is_split_and_capped(): void {
        $result = pricing::calculate($this->lines(), $this->coupon(coupon::TYPE_FIXED, 30), self::NOTAX, 'USD');

        $this->assertEqualsWithDelta(30.0, $result['discount'], 0.001);
        $this->assertEqualsWithDelta(
            30.0,
            $result['lines'][0]['discount'] + $result['lines'][1]['discount'],
            0.001
        );

        // A fixed amount larger than the cart never makes the total negative.
        $result = pricing::calculate($this->lines(), $this->coupon(coupon::TYPE_FIXED, 500), self::NOTAX, 'USD');
        $this->assertEqualsWithDelta(148.0, $result['discount'], 0.001);
        $this->assertEqualsWithDelta(0.0, $result['total'], 0.001);
    }

    public function test_free_lines_are_not_discounted(): void {
        $lines = [['courseid' => 1, 'price' => 0.0], ['courseid' => 2, 'price' => 40.0]];
        $result = pricing::calculate($lines, $this->coupon(coupon::TYPE_FIXED, 10), self::NOTAX, 'USD');

        $this->assertEqualsWithDelta(0.0, $result['lines'][0]['discount'], 0.001);
        $this->assertEqualsWithDelta(10.0, $result['lines'][1]['discount'], 0.001);
        $this->assertEqualsWithDelta(30.0, $result['total'], 0.001);
    }

    public function test_zero_decimal_currency_rounds_to_whole_units(): void {
        $result = pricing::calculate(
            [['courseid' => 1, 'price' => 1000.0]],
            $this->coupon(coupon::TYPE_PERCENT, 33),
            self::NOTAX,
            'JPY'
        );

        $this->assertEqualsWithDelta(330.0, $result['discount'], 0.001);
        $this->assertEqualsWithDelta(670.0, $result['total'], 0.001);
    }
}
