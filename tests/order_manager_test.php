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

use local_learncommerce\local\cart;
use local_learncommerce\local\checkout;
use local_learncommerce\local\coupon;
use local_learncommerce\local\enrolment;
use local_learncommerce\local\order_manager;
use local_learncommerce\payment\service_provider;

/**
 * Tests for the order lifecycle, from cart to enrolment.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_learncommerce\local\order_manager
 * @covers     \local_learncommerce\local\cart
 * @covers     \local_learncommerce\local\checkout
 * @covers     \local_learncommerce\payment\service_provider
 */
final class order_manager_test extends \advanced_testcase {
    /** @var \local_learncommerce_generator */
    private $generator;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();

        set_config('currency', 'USD', 'local_learncommerce');
        set_config('enableoffline', 1, 'local_learncommerce');
        $this->generator = $this->getDataGenerator()->get_plugin_generator('local_learncommerce');
    }

    /**
     * A signed-in buyer with the given courses in their cart.
     *
     * @param int[] $courseids
     * @return array [user, cart]
     */
    private function buyer_with_cart(array $courseids): array {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $cart = cart::for_current_user();

        foreach ($courseids as $courseid) {
            $cart->add($courseid);
        }

        return [$user, $cart];
    }

    public function test_free_order_completes_and_enrols(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->generator->create_product(['courseid' => $course->id, 'price' => 0]);
        [$user, $cart] = $this->buyer_with_cart([$course->id]);

        $sink = $this->redirectMessages();
        $order = checkout::place_order($cart, order_manager::METHOD_ONLINE);
        $sink->close();

        $this->assertSame(order_manager::STATUS_COMPLETED, $order->status);
        $this->assertSame(order_manager::METHOD_FREE, $order->paymentmethod);
        $this->assertTrue(enrolment::is_enrolled($course->id, $user->id));
        $this->assertSame(0, $cart->count());
    }

    public function test_offline_order_waits_for_approval_then_enrols_for_its_duration(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->generator->create_product(['courseid' => $course->id, 'price' => 50, 'durationdays' => 30]);
        [$user, $cart] = $this->buyer_with_cart([$course->id]);

        $sink = $this->redirectMessages();
        $order = checkout::place_order($cart, order_manager::METHOD_OFFLINE);

        $this->assertSame(order_manager::STATUS_ONHOLD, $order->status);
        $this->assertFalse(enrolment::is_enrolled($course->id, $user->id));

        $this->setAdminUser();
        $this->assertTrue(order_manager::complete_order($order));
        $sink->close();

        $this->assertTrue(enrolment::is_enrolled($course->id, $user->id));

        $item = current(order_manager::get_items($order->id));
        $this->assertEquals(1, $item->enrolled);
        $this->assertEqualsWithDelta(time() + 30 * DAYSECS, $item->timeend, 10);
    }

    public function test_completing_twice_does_not_count_the_coupon_twice(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->generator->create_product(['courseid' => $course->id, 'price' => 100]);
        $coupon = $this->generator->create_coupon(['code' => 'HALF', 'amount' => 50]);
        [, $cart] = $this->buyer_with_cart([$course->id]);
        $cart->set_coupon_code('half');

        $sink = $this->redirectMessages();
        $order = checkout::place_order($cart, order_manager::METHOD_OFFLINE);
        $this->assertEqualsWithDelta(50.0, (float) $order->total, 0.001);
        $this->assertSame('HALF', $order->couponcode);

        $this->assertTrue(order_manager::complete_order($order));
        $this->assertFalse(order_manager::complete_order($order));
        $sink->close();

        global $DB;
        $this->assertEquals(1, $DB->get_field(coupon::TABLE, 'usedcount', ['id' => $coupon->id]));
    }

    public function test_payment_callback_delivers_only_to_the_buyer(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $this->generator->create_product(['courseid' => $course->id, 'price' => 25]);
        [$user, $cart] = $this->buyer_with_cart([$course->id]);

        $sink = $this->redirectMessages();
        $order = checkout::place_order($cart, order_manager::METHOD_OFFLINE);
        // Treat it as an online order waiting for its gateway.
        $DB->set_field(order_manager::TABLE, 'status', order_manager::STATUS_PENDING, ['id' => $order->id]);

        $payable = service_provider::get_payable('order', $order->id);
        $this->assertEqualsWithDelta(25.0, $payable->get_amount(), 0.001);
        $this->assertSame('USD', $payable->get_currency());

        $stranger = $this->getDataGenerator()->create_user();
        $this->assertFalse(service_provider::deliver_order('order', $order->id, 0, $stranger->id));
        $this->assertTrue(service_provider::deliver_order('order', $order->id, 0, $user->id));
        $sink->close();

        $this->assertSame(order_manager::STATUS_COMPLETED, order_manager::get($order->id)->status);
        $this->assertTrue(enrolment::is_enrolled($course->id, $user->id));
    }

    public function test_refund_can_remove_access(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->generator->create_product(['courseid' => $course->id, 'price' => 0]);
        [$user, $cart] = $this->buyer_with_cart([$course->id]);

        $sink = $this->redirectMessages();
        $order = checkout::place_order($cart, order_manager::METHOD_ONLINE);
        $sink->close();

        $this->setAdminUser();
        $this->assertTrue(order_manager::mark_refunded($order, true, 'Changed their mind'));

        $order = order_manager::get($order->id);
        $this->assertSame(order_manager::STATUS_REFUNDED, $order->status);
        $this->assertStringContainsString('Changed their mind', $order->notes);
        $this->assertFalse(enrolment::is_enrolled($course->id, $user->id));
    }

    public function test_cart_drops_unpublished_and_owned_courses(): void {
        $owned = $this->getDataGenerator()->create_course();
        $hidden = $this->getDataGenerator()->create_course();
        $this->generator->create_product(['courseid' => $owned->id]);
        $this->generator->create_product(['courseid' => $hidden->id]);
        [$user, $cart] = $this->buyer_with_cart([$owned->id, $hidden->id]);

        $this->getDataGenerator()->enrol_user($user->id, $owned->id);
        $this->generator->create_product(['courseid' => $hidden->id, 'status' => 0]);

        $summary = $cart->get_summary();

        $this->assertSame([], $summary['lines']);
        $this->assertCount(2, $summary['removed']);
        $this->assertSame(0, $cart->count());
    }

    public function test_coupon_validation_reasons(): void {
        $course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();

        $this->generator->create_coupon(['code' => 'OLD', 'timeend' => time() - 10]);
        $this->generator->create_coupon(['code' => 'ONCE', 'maxuses' => 1]);
        $this->generator->create_coupon(['code' => 'OTHER', 'courseid' => $other->id]);

        global $DB;
        $DB->set_field(coupon::TABLE, 'usedcount', 1, ['code' => 'ONCE']);

        foreach (
            ['OLD' => 'couponexpired', 'ONCE' => 'couponusedup', 'OTHER' => 'couponnotapplicable',
                'NOPE' => 'couponnotfound'] as $code => $error
        ) {
            try {
                coupon::validate($code, [$course->id]);
                $this->fail("Coupon $code should not validate");
            } catch (\moodle_exception $e) {
                $this->assertSame($error, $e->errorcode);
            }
        }
    }
}
