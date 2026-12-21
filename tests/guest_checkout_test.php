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

use local_learncommerce\form\account_form;
use local_learncommerce\local\store\account;
use local_learncommerce\local\store\store;

/**
 * Tests for creating an account at checkout.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_learncommerce\local\store\store::guest_checkout_enabled
 * @covers     \local_learncommerce\form\account_form
 * @covers     \local_learncommerce\local\store\account::unique_username
 */
final class guest_checkout_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        set_config('auth', 'email');
        set_config('registerauth', 'email');
    }

    /**
     * Valid sign-up data for a new buyer.
     *
     * @param array $overrides
     * @return array
     */
    private function signup_data(array $overrides = []): array {
        return $overrides + [
            'firstname' => 'Ada',
            'lastname' => 'Lovelace',
            'email' => 'ada@example.com',
            'password' => 'Analytical-Engine-1843',
        ];
    }

    /**
     * Run the form's validation on the given data.
     *
     * @param array $data
     * @return array Errors keyed by field.
     */
    private function validate(array $data): array {
        return (new account_form())->validation($data, []);
    }

    public function test_guest_checkout_is_off_by_default(): void {
        $this->assertFalse(store::guest_checkout_enabled());
    }

    public function test_guest_checkout_needs_site_self_registration(): void {
        set_config('guestcheckout', 1, 'local_learncommerce');
        $this->assertTrue(store::guest_checkout_enabled());

        set_config('registerauth', '');
        $this->assertFalse(store::guest_checkout_enabled());
    }

    public function test_guest_checkout_needs_the_signup_plugin_enabled(): void {
        set_config('guestcheckout', 1, 'local_learncommerce');
        set_config('auth', '');

        $this->assertFalse(store::guest_checkout_enabled());
    }

    public function test_new_buyer_passes_validation(): void {
        $this->assertSame([], $this->validate($this->signup_data()));
    }

    public function test_existing_email_is_rejected_whatever_its_case(): void {
        $this->getDataGenerator()->create_user(['email' => 'ada@example.com']);

        $errors = $this->validate($this->signup_data(['email' => 'ADA@Example.com']));

        $this->assertArrayHasKey('email', $errors);
    }

    public function test_existing_email_is_rejected_even_when_the_site_allows_shared_emails(): void {
        set_config('allowaccountssameemail', 1);
        $this->getDataGenerator()->create_user(['email' => 'ada@example.com']);

        $errors = $this->validate($this->signup_data());

        $this->assertSame(get_string('erroremailexists', 'local_learncommerce'), $errors['email']);
    }

    public function test_invalid_email_is_rejected(): void {
        $errors = $this->validate($this->signup_data(['email' => 'not-an-email']));

        $this->assertArrayHasKey('email', $errors);
    }

    public function test_site_password_policy_applies(): void {
        set_config('passwordpolicy', 1);

        $errors = $this->validate($this->signup_data(['password' => 'a']));

        $this->assertArrayHasKey('password', $errors);
    }

    public function test_email_domain_restrictions_apply(): void {
        set_config('allowemailaddresses', 'example.org');

        $errors = $this->validate($this->signup_data());

        $this->assertArrayHasKey('email', $errors);
    }

    public function test_username_comes_from_the_email_and_avoids_taken_ones(): void {
        $this->assertSame('ada@example.com', account::unique_username(' Ada@Example.com '));

        $this->getDataGenerator()->create_user(['username' => 'ada@example.com']);
        $this->assertSame('ada@example.com2', account::unique_username('ada@example.com'));
    }
}
