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

namespace local_learncommerce\privacy;

use core\context\system as context_system;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use local_learncommerce\local\cart;
use local_learncommerce\local\checkout;
use local_learncommerce\local\order_manager;
use local_learncommerce\local\wishlist;

/**
 * Privacy provider tests for local_learncommerce.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_learncommerce\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * A user with one completed free order, one course in their cart and one in their wishlist.
     *
     * @return \stdClass The user.
     */
    private function create_buyer(): \stdClass {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_learncommerce');
        $free = $this->getDataGenerator()->create_course();
        $paid = $this->getDataGenerator()->create_course();
        $generator->create_product(['courseid' => $free->id, 'price' => 0]);
        $generator->create_product(['courseid' => $paid->id, 'price' => 20]);

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $cart = cart::for_current_user();
        $cart->add($free->id);
        $sink = $this->redirectMessages();
        checkout::place_order($cart, order_manager::METHOD_ONLINE);
        $sink->close();

        $cart->add($paid->id);
        wishlist::toggle($user->id, $paid->id);

        return $user;
    }

    public function test_export_and_delete_for_user(): void {
        global $DB;

        $this->resetAfterTest();
        $this->preventResetByRollback();
        set_config('currency', 'USD', 'local_learncommerce');

        $user = $this->create_buyer();
        $other = $this->create_buyer();

        $contextlist = provider::get_contexts_for_userid($user->id);
        $this->assertEquals([context_system::instance()->id], $contextlist->get_contextids());

        $userlist = new userlist(context_system::instance(), 'local_learncommerce');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$user->id, $other->id], $userlist->get_userids());

        $approved = new approved_contextlist($user, 'local_learncommerce', [context_system::instance()->id]);
        provider::export_user_data($approved);
        $writer = writer::with_context(context_system::instance());
        $this->assertTrue($writer->has_any_data());

        $this->assertNotEmpty($writer->get_data([
            get_string('pluginname', 'local_learncommerce'),
            get_string('privacy:modifiedrecords', 'local_learncommerce'),
            get_string('orders', 'local_learncommerce'),
        ]));

        $DB->set_field('local_learncommerce_orders', 'notes', 'Refund for ' . fullname($user), ['userid' => $user->id]);

        provider::delete_data_for_user($approved);

        $this->assertFalse($DB->record_exists('local_learncommerce_cart', ['userid' => $user->id]));
        $this->assertFalse($DB->record_exists('local_learncommerce_wishlist', ['userid' => $user->id]));
        $this->assertFalse($DB->record_exists('local_learncommerce_orders', ['userid' => $user->id]));
        // The order itself stays for the store's accounting, just without a buyer or notes about them.
        $this->assertEquals(1, $DB->count_records('local_learncommerce_orders', ['userid' => 0]));
        $this->assertEquals(0, $DB->count_records_select('local_learncommerce_orders', 'userid = 0 AND notes IS NOT NULL'));
        // Nothing records the user as its last editor any more.
        foreach (['local_learncommerce_orders', 'local_learncommerce_product', 'local_learncommerce_coupon'] as $table) {
            $this->assertFalse($DB->record_exists($table, ['usermodified' => $user->id]));
        }
        // The other buyer is untouched.
        $this->assertTrue($DB->record_exists('local_learncommerce_orders', ['userid' => $other->id]));
    }

    public function test_delete_for_users_in_context(): void {
        global $DB;

        $this->resetAfterTest();
        $this->preventResetByRollback();
        set_config('currency', 'USD', 'local_learncommerce');

        $user = $this->create_buyer();
        $other = $this->create_buyer();

        provider::delete_data_for_users(
            new approved_userlist(context_system::instance(), 'local_learncommerce', [$user->id])
        );

        $this->assertFalse($DB->record_exists('local_learncommerce_cart', ['userid' => $user->id]));
        $this->assertTrue($DB->record_exists('local_learncommerce_cart', ['userid' => $other->id]));

        provider::delete_data_for_all_users_in_context(context_system::instance());

        $this->assertEquals(0, $DB->count_records('local_learncommerce_cart'));
        $this->assertEquals(0, $DB->count_records_select('local_learncommerce_orders', 'userid > 0'));
        $this->assertEquals(0, $DB->count_records_select('local_learncommerce_orders', 'usermodified > 0'));
    }
}
