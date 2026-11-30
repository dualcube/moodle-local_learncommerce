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
use local_learncommerce\local\dashboard;
use local_learncommerce\local\order_manager;

/**
 * Tests for the dashboard data a theme shows outside the store.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_learncommerce\local\dashboard
 */
final class dashboard_test extends \advanced_testcase {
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

    public function test_learner_summary(): void {
        global $DB;

        $gen = $this->getDataGenerator();
        $timed = $gen->create_course(['fullname' => 'Timed']);
        $waiting = $gen->create_course(['fullname' => 'Waiting']);
        $carted = $gen->create_course(['fullname' => 'Carted']);
        $this->generator->create_product(['courseid' => $timed->id, 'price' => 0, 'durationdays' => 5]);
        $this->generator->create_product(['courseid' => $waiting->id, 'price' => 40]);
        $this->generator->create_product(['courseid' => $carted->id, 'price' => 20]);

        $user = $gen->create_user();
        $this->setUser($user);
        $sink = $this->redirectMessages();

        // A free order for time-limited access, and an offline order waiting for approval.
        $cart = cart::for_current_user();
        $cart->add($timed->id);
        checkout::place_order($cart, order_manager::METHOD_ONLINE);
        $cart->add($waiting->id);
        $offline = checkout::place_order($cart, order_manager::METHOD_OFFLINE);
        $cart->add($carted->id);
        $sink->close();

        $summary = dashboard::get_learner_summary($user->id, 7);
        $this->assertCount(1, $summary['expiring']);
        $this->assertSame('Timed', $summary['expiring'][0]['coursename']);
        $this->assertSame(5, $summary['expiring'][0]['daysleft']);
        $this->assertCount(1, $summary['awaiting']);
        $this->assertSame(order_manager::reference($offline), $summary['awaiting'][0]['reference']);
        $this->assertSame([], $summary['unpaid'], 'No online gateway, so nothing to pay online');
        $this->assertSame(1, $summary['cartcount']);

        $expiring = dashboard::get_expiring_access(7);
        $this->assertSame(1, $expiring['count']);
        $this->assertSame((int) $user->id, $expiring['items'][0]['userid']);

        // Access ending later than the window is left out.
        $this->assertSame([], dashboard::get_learner_summary($user->id, 3)['expiring']);

        // Admin views: awaiting approval and recent orders.
        $awaiting = dashboard::get_orders_awaiting_approval();
        $this->assertSame(1, $awaiting['count']);
        $this->assertSame(fullname($user), $awaiting['orders'][0]['buyer']);
        $this->assertCount(2, dashboard::get_recent_orders(5));
        $this->assertStringContainsString('/local/learncommerce/order.php', dashboard::get_recent_orders(1)[0]['url'],
            'Without Pro, the admin order link falls back to the buyer order page');
        $this->assertNull($awaiting['url'], 'The orders list is a Pro page');
        $this->assertNull($summary['purchasesurl'], 'Purchases is a Pro page');
        $this->assertTrue($DB->record_exists(order_manager::TABLE, ['status' => order_manager::STATUS_ONHOLD]));
    }
}
