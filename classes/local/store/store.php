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
 * Store-wide settings and money helpers.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\store;

use core_payment\helper as payment_helper;
use local_learncommerce\local\catalogue\product;
use local_learncommerce\local\hooks;
use moodle_url;

/**
 * Store-wide settings and money helpers, plus account creation during checkout, the
 * settings menus' choice lists and the setup wizard's step registry and progress.
 *
 * Every other class reads configuration through here, so defaults live in one place.
 */
class store {
    /** @var string Frankenstyle component name. */
    public const COMPONENT = 'local_learncommerce';

    /** @var string Core payment area used for store orders. */
    public const PAYMENT_AREA = 'order';

    /** @var string Accent colour used when the admin has not chosen one (Educube accent). */
    public const DEFAULT_ACCENT = '#5b4ae6';

    /**
     * A plugin setting, or the given default when it has never been saved.
     *
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    public static function config(string $name, $default = '') {
        $value = get_config(self::COMPONENT, $name);

        return ($value === false || $value === null) ? $default : $value;
    }

    /**
     * A link to a page an add-on provides (purchases, wishlist, receipt, adminorder),
     * or null when none does. See \local_learncommerce\hook\storefront\store_url.
     *
     * @param string $name
     * @param array $params
     * @return moodle_url|null
     */
    public static function addon_url(string $name, array $params = []): ?moodle_url {
        $hook = new \local_learncommerce\hook\storefront\store_url($name, $params);
        hooks::dispatch($hook);

        return $hook->get_url();
    }

    /**
     * Store name shown on the storefront, emails and receipts.
     *
     * @return string
     */
    public static function get_name(): string {
        global $SITE;

        $name = trim((string) self::config('storename'));

        return $name !== '' ? $name : format_string($SITE->fullname);
    }

    /**
     * Store currency, a three letter ISO 4217 code.
     *
     * @return string
     */
    public static function get_currency(): string {
        $currency = (string) self::config('currency', 'USD');

        return $currency !== '' ? $currency : 'USD';
    }

    /**
     * The currency the current buyer shops in: the store currency, unless an add-on
     * lets buyers choose another one.
     *
     * @return string
     */
    public static function get_active_currency(): string {
        $hook = new \local_learncommerce\hook\pricing\active_currency(self::get_currency(), self::get_currency());
        hooks::dispatch($hook);

        return $hook->get_currency();
    }

    /**
     * Convert an amount between currencies. Without an add-on that knows exchange
     * rates, amounts are left unchanged.
     *
     * @param float $amount
     * @param string $from
     * @param string $to
     * @return float
     */
    public static function convert(float $amount, string $from, string $to): float {
        if ($from === $to || $amount == 0) {
            return $amount;
        }

        $hook = new \local_learncommerce\hook\pricing\currency_conversion($amount, $from, $to);
        hooks::dispatch($hook);

        return $hook->get_result() ?? $amount;
    }

    /**
     * Core payment account that online payments are paid into, or 0 when none is chosen.
     *
     * @param string|null $currency Payments in this currency; defaults to the store currency.
     * @return int
     */
    public static function get_payment_account_id(?string $currency = null): int {
        $accountid = (int) self::config('paymentaccount', 0);
        $currency = $currency ?? self::get_currency();

        if ($currency === self::get_currency()) {
            return $accountid;
        }

        $hook = new \local_learncommerce\hook\pricing\payment_account($currency, $accountid);
        hooks::dispatch($hook);

        return $hook->get_accountid();
    }

    /**
     * Whether buyers can pay online: an enabled payment account with at least one
     * enabled gateway that accepts the currency.
     *
     * @param string|null $currency Defaults to the buyer's currency.
     * @return bool
     */
    public static function has_online_payments(?string $currency = null): bool {
        return !empty(self::get_online_gateways($currency));
    }

    /**
     * Gateways of the payment account for a currency that can take that currency.
     *
     * @param string|null $currency Defaults to the buyer's currency.
     * @return string[] Gateway plugin names, e.g. ['paypal'].
     */
    public static function get_online_gateways(?string $currency = null): array {
        global $DB;

        $currency = $currency ?? self::get_active_currency();
        $accountid = self::get_payment_account_id($currency);

        if (!$accountid || !$DB->record_exists('payment_accounts', ['id' => $accountid, 'enabled' => 1, 'archived' => 0])) {
            return [];
        }

        $account = new \core_payment\account($accountid);
        $gateways = [];

        foreach ($account->get_gateways() as $plugin => $gateway) {
            if (!$gateway->get('enabled')) {
                continue;
            }

            $currencies = component_class_callback('\paygw_' . $plugin . '\gateway', 'get_supported_currencies', [], []);

            if (in_array($currency, $currencies, true)) {
                $gateways[] = $plugin;
            }
        }

        return $gateways;
    }

    /**
     * Whether buyers may choose bank transfer / offline payment, approved by an admin.
     *
     * @return bool
     */
    public static function offline_enabled(): bool {
        return (bool) self::config('enableoffline', 0);
    }

    /**
     * Whether visitors can create an account as part of checkout. Needs the store
     * setting and the site's self-registration, whose sign-up plugin creates the account.
     *
     * @return bool
     */
    public static function guest_checkout_enabled(): bool {
        global $CFG;

        require_once($CFG->libdir . '/authlib.php');

        // Older cores' signup_is_enabled() doesn't check the sign-up plugin is enabled.
        return self::config('guestcheckout', 0) && signup_is_enabled() && is_enabled_auth($CFG->registerauth);
    }

    /**
     * The store's own tax rule: none. This edition sells without tax; an add-on
     * listening to the tax_settings hook can supply a real rule.
     *
     * @return array{enabled: bool, rate: float, inclusive: bool, label: string}
     */
    public static function get_tax_settings(): array {
        return [
            'enabled' => false,
            'rate' => 0.0,
            'inclusive' => false,
            'label' => get_string('tax', 'local_learncommerce'),
        ];
    }

    /**
     * The tax rule for a buyer: none by default, unless an add-on picks one by
     * where the buyer is.
     *
     * @param int $userid Buyer, 0 for a visitor.
     * @param string|null $currency Defaults to the buyer's currency.
     * @return array{enabled: bool, rate: float, inclusive: bool, label: string}
     */
    public static function get_tax_settings_for(int $userid, ?string $currency = null): array {
        $hook = new \local_learncommerce\hook\pricing\tax_settings(
            self::get_tax_settings(),
            $userid,
            $currency ?? self::get_active_currency()
        );
        hooks::dispatch($hook);

        // Who the rule is for travels with it, for listeners taxing order lines.
        return ['userid' => $userid] + $hook->get_tax();
    }

    /**
     * Round an amount to the currency's minor unit (e.g. 2 decimals for USD, 0 for JPY).
     *
     * @param float $amount
     * @param string|null $currency Defaults to the store currency.
     * @return float
     */
    public static function round(float $amount, ?string $currency = null): float {
        return payment_helper::get_rounded_cost($amount, $currency ?? self::get_currency());
    }

    /**
     * Format an amount for display, e.g. "$49.00".
     *
     * @param float $amount
     * @param string|null $currency Defaults to the store currency.
     * @return string
     */
    public static function format_price(float $amount, ?string $currency = null): string {
        return payment_helper::get_cost_as_string($amount, $currency ?? self::get_currency());
    }

    /**
     * Storefront accent colour, as a CSS hex colour.
     *
     * @return string
     */
    public static function get_accent_color(): string {
        $colour = trim((string) self::config('accentcolor'));

        return preg_match('/^#[0-9a-fA-F]{3,8}$/', $colour) ? $colour : self::DEFAULT_ACCENT;
    }

    /**
     * Inline style that hands the accent colour to the storefront stylesheet. Add-ons can
     * change or clear it through the store_style hook.
     *
     * @return string
     */
    public static function get_style_attribute(): string {
        $hook = new \local_learncommerce\hook\storefront\store_style('--lc-accent: ' . self::get_accent_color() . ';');
        hooks::dispatch($hook);

        return $hook->get_style();
    }

    /**
     * The uploaded store logo, if any.
     *
     * @return \stored_file|null
     */
    public static function get_logo_file(): ?\stored_file {
        $fs = get_file_storage();
        $contextid = \core\context\system::instance()->id;
        $files = $fs->get_area_files($contextid, self::COMPONENT, 'storelogo', 0, 'itemid, filepath, filename', false);

        return $files ? reset($files) : null;
    }

    /**
     * Public URL of the uploaded store logo, if any.
     *
     * @return \moodle_url|null
     */
    public static function get_logo_url(): ?\moodle_url {
        $file = self::get_logo_file();

        if (!$file) {
            return null;
        }

        return \moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            $file->get_component(),
            $file->get_filearea(),
            null,
            $file->get_filepath(),
            $file->get_filename()
        );
    }

    /**
     * A free username based on the buyer's email address.
     *
     * The email itself is tried first, since that is what buyers expect to log in
     * with; a number is added only if another account already uses it as a username.
     *
     * @param string $email
     * @return string
     */
    public static function unique_username(string $email): string {
        global $CFG, $DB;

        $base = \core_user::clean_field(\core_text::strtolower(trim($email)), 'username');

        if ($base === '') {
            $base = 'buyer';
        }

        $candidate = $base;
        $suffix = 1;

        while ($DB->record_exists('user', ['username' => $candidate, 'mnethostid' => $CFG->mnet_localhost_id])) {
            $suffix++;
            $candidate = $base . $suffix;
        }

        return $candidate;
    }

    /**
     * Currencies the core payment subsystem knows about, for settings menus.
     *
     * @return string[] Keyed by currency code.
     */
    public static function get_currency_choices(): array {
        $choices = [];

        foreach (payment_helper::get_supported_currencies() as $code) {
            $choices[$code] = get_string_manager()->string_exists($code, 'core_currencies')
                ? get_string($code, 'core_currencies') . ' (' . $code . ')'
                : $code;
        }

        \core_collator::asort($choices);

        return $choices;
    }

    /**
     * Core payment accounts, for settings menus, with a "none" choice first.
     *
     * @return string[] Keyed by account id.
     */
    public static function get_payment_account_choices(): array {
        $choices = [0 => get_string('nopaymentaccount', 'local_learncommerce')];

        return $choices + payment_helper::get_payment_accounts_menu(\core\context\system::instance());
    }

    /**
     * Ordered list of setup wizard steps.
     *
     * @return array
     */
    public static function get_setup_steps(): array {
        return [
            'store' => get_string('step_store', 'local_learncommerce'),
            'payments' => get_string('step_payments', 'local_learncommerce'),
            'summary' => get_string('step_summary', 'local_learncommerce'),
        ];
    }

    /**
     * The setup wizard step to show when no step is requested and no progress is stored.
     *
     * @return string
     */
    public static function get_setup_first_step(): string {
        $steps = array_keys(self::get_setup_steps());
        return reset($steps);
    }

    /**
     * The setup wizard step after the given one, or '' if it was the last step.
     *
     * @param string $currentstep
     * @return string
     */
    public static function get_setup_next_step(string $currentstep): string {
        $steps = array_keys(self::get_setup_steps());
        $index = array_search($currentstep, $steps, true);

        if ($index === false || !isset($steps[$index + 1])) {
            return '';
        }

        return $steps[$index + 1];
    }

    /**
     * Whether the given key is a valid setup wizard step.
     *
     * @param string $step
     * @return bool
     */
    public static function is_valid_setup_step(string $step): bool {
        return array_key_exists($step, self::get_setup_steps());
    }

    /**
     * Build the setup wizard's step tabs, rendered via $OUTPUT->tabtree() so they use
     * the same markup as the rest of Moodle's admin UI and follow the active theme.
     *
     * @return array{tabs: \tabobject[], inactive: string[]} tabs for $OUTPUT->tabtree(),
     *         and the subset of step keys to render as inactive (not yet reachable).
     */
    public static function get_setup_tabs(): array {
        $steps = self::get_setup_steps();
        $stepkeys = array_keys($steps);

        $furthest = get_config('local_learncommerce', 'setup_progress');
        $furthestindex = $furthest ? array_search($furthest, $stepkeys, true) : -1;

        $tabs = [];
        $inactive = [];

        foreach ($stepkeys as $index => $key) {
            $url = new moodle_url('/local/learncommerce/setup_wizard.php', ['step' => $key]);
            $tabs[] = new \tabobject($key, $url, $steps[$key]);

            // A step can only be jumped to once the wizard has reached it at least once.
            if ($index > $furthestindex + 1) {
                $inactive[] = $key;
            }
        }

        return ['tabs' => $tabs, 'inactive' => $inactive];
    }

    /**
     * Record that the given setup wizard step has been completed, advancing stored progress.
     *
     * @param string $step
     */
    public static function mark_setup_step_complete(string $step): void {
        $steps = array_keys(self::get_setup_steps());
        $stored = get_config('local_learncommerce', 'setup_progress');
        $storedindex = $stored ? array_search($stored, $steps, true) : -1;
        $stepindex = array_search($step, $steps, true);

        if ($stepindex !== false && $stepindex > $storedindex) {
            set_config('setup_progress', $step, 'local_learncommerce');
        }
    }

    /**
     * Readiness checks shown on the setup wizard's Summary step.
     *
     * @return array[] Each with label, ok (bool) and an optional fix URL.
     */
    public static function get_setup_checks(): array {
        global $DB;

        $manualenabled = enrol_is_enabled('manual');
        $enrolsettingsurl = new moodle_url('/admin/settings.php', ['section' => 'manageenrols']);
        $paymentsurl = new moodle_url('/payment/accounts.php');
        $hasonline = self::has_online_payments();

        return [
            [
                'label' => get_string('check_currency', 'local_learncommerce', self::get_currency()),
                'ok' => true,
                'fixurl' => '',
            ],
            [
                'label' => get_string('check_onlinepayments', 'local_learncommerce'),
                'ok' => $hasonline,
                'fixurl' => $hasonline ? '' : $paymentsurl->out(false),
            ],
            [
                'label' => get_string('check_offlinepayments', 'local_learncommerce'),
                'ok' => self::offline_enabled(),
                'fixurl' => '',
            ],
            [
                'label' => get_string('check_manualenrol', 'local_learncommerce'),
                'ok' => $manualenabled,
                'fixurl' => $manualenabled ? '' : $enrolsettingsurl->out(false),
            ],
            [
                'label' => get_string('check_products', 'local_learncommerce'),
                'ok' => $DB->record_exists(product::TABLE, ['status' => product::STATUS_PUBLISHED]),
                'fixurl' => (new moodle_url('/local/learncommerce/manageproducts.php'))->out(false),
            ],
        ];
    }
}
