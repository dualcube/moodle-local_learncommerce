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
 * Payment methods: every way a buyer can pay, in one place, with its status and a
 * configure link - the store's chosen account's gateways, plus bank transfer / offline.
 *
 * Enabling and configuring a gateway (API keys, etc.) stays on core's own gateway edit
 * page; this page is a store-scoped summary of what core's payment accounts page would
 * otherwise bury behind an extra click, so staff don't need moodle/site:config to see it.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_learncommerce\local\store;

admin_externalpage_setup('local_learncommerce_paymentmethods');

$context = context_system::instance();
$canmanage = has_capability('moodle/payment:manageaccounts', $context);
$accountsurl = new moodle_url('/payment/accounts.php');
$settingsurl = new moodle_url('/admin/settings.php', ['section' => 'local_learncommerce_payments']);

$statusicon = static function (bool $enabled) use ($OUTPUT): string {
    return $enabled
        ? $OUTPUT->pix_icon('i/valid', get_string('gatewayenabled', 'payment')) . ' ' . get_string('enabled', 'local_learncommerce')
        : $OUTPUT->pix_icon('i/invalid', get_string('gatewaydisabled', 'payment')) . ' ' . get_string('disabled', 'local_learncommerce');
};

$table = new html_table();
$table->head = [get_string('paymentmethod', 'local_learncommerce'), get_string('status'), get_string('actions')];
$table->attributes['class'] = 'generaltable local-learncommerce-paymentmethods';

// Bank transfer / offline is this store's own setting, not a core payment gateway.
$table->data[] = [
    get_string('methodoffline', 'local_learncommerce'),
    $statusicon((bool) store::config('enableoffline', 0)),
    $canmanage ? html_writer::link($settingsurl, get_string('configure', 'local_learncommerce')) : '',
];

$accountid = store::get_payment_account_id();
$account = $accountid ? new \core_payment\account($accountid) : null;

if ($account && !$DB->record_exists('payment_accounts', ['id' => $accountid])) {
    $account = null;
}

if ($account) {
    foreach ($account->get_gateways() as $gateway) {
        $table->data[] = [
            $gateway->get_display_name(),
            $statusicon((bool) $gateway->get('enabled')),
            $canmanage ? html_writer::link($gateway->get_edit_url(), get_string('configure', 'local_learncommerce')) : '',
        ];
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('paymentmethods', 'local_learncommerce'));
echo html_writer::div(get_string('paymentmethods_desc', 'local_learncommerce'), 'pb-2');
echo html_writer::table($table);

if (!$account) {
    echo $OUTPUT->notification(
        get_string('nopaymentaccountset', 'local_learncommerce', $settingsurl->out(false)),
        'info'
    );
}

if ($canmanage) {
    $links = [html_writer::link($accountsurl, get_string('managepaymentaccounts', 'local_learncommerce'))];

    if (has_capability('moodle/site:config', $context)) {
        $links[] = html_writer::link(
            new moodle_url('/admin/settings.php', ['section' => 'managepaymentgateways']),
            get_string('managepaymentgateways', 'local_learncommerce')
        );
    }

    echo html_writer::div(implode(' &middot; ', $links), 'pt-2');
}

echo $OUTPUT->footer();
