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
 * Admin tree: store management pages and settings.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

use local_learncommerce\local\notifier;
use local_learncommerce\local\store;

$ADMIN->add('localplugins', new admin_category('local_learncommerce', get_string('pluginname', 'local_learncommerce')));

// Management pages, each gated by its own capability so store staff don't need site config.
$pages = [
    'setup_wizard' => ['setupwizard', '/local/learncommerce/setup_wizard.php', 'moodle/site:config'],
    'products' => ['products', '/local/learncommerce/admin/products.php', 'local/learncommerce:manageproducts'],
    'orders' => ['orders', '/local/learncommerce/admin/orders.php', 'local/learncommerce:manageorders'],
    'coupons' => ['coupons', '/local/learncommerce/admin/coupons.php', 'local/learncommerce:managecoupons'],
    'reports' => ['reports', '/local/learncommerce/admin/reports.php', 'local/learncommerce:viewreports'],
    'import' => ['importfee', '/local/learncommerce/admin/import.php', 'local/learncommerce:manageproducts'],
];

foreach ($pages as $name => [$string, $path, $capability]) {
    $ADMIN->add('local_learncommerce', new admin_externalpage(
        'local_learncommerce_' . $name,
        get_string($string, 'local_learncommerce'),
        new moodle_url($path),
        $capability
    ));
}

// General.
$settings = new admin_settingpage('local_learncommerce_general', get_string('settings_general', 'local_learncommerce'));

if ($ADMIN->fulltree) {
    $settings->add(
        new admin_setting_heading(
            'local_learncommerce/wizardheading',
            '',
            html_writer::tag(
                'div',
                get_string('settings_intro', 'local_learncommerce') . ' ' .
                html_writer::link(
                    new moodle_url('/local/learncommerce/setup_wizard.php'),
                    get_string('runsetupwizard', 'local_learncommerce'),
                    ['class' => 'btn btn-primary ml-2 ms-2']
                ),
                ['class' => 'local-learncommerce-settings-intro']
            )
        )
    );

    $settings->add(new admin_setting_configtext(
        'local_learncommerce/storename',
        get_string('storename', 'local_learncommerce'),
        get_string('storename_desc', 'local_learncommerce'),
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configselect(
        'local_learncommerce/currency',
        get_string('currency', 'local_learncommerce'),
        get_string('currency_desc', 'local_learncommerce'),
        'USD',
        store::get_currency_choices()
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_learncommerce/storeaddress',
        get_string('storeaddress', 'local_learncommerce'),
        get_string('storeaddress_desc', 'local_learncommerce'),
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configstoredfile(
        'local_learncommerce/storelogo',
        get_string('storelogo', 'local_learncommerce'),
        get_string('storelogo_desc', 'local_learncommerce'),
        'storelogo',
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.gif']]
    ));

    $settings->add(new admin_setting_configtext(
        'local_learncommerce/receiptfooter',
        get_string('receiptfooter', 'local_learncommerce'),
        get_string('receiptfooter_desc', 'local_learncommerce'),
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_heading(
        'local_learncommerce/storefrontheading',
        get_string('storefront', 'local_learncommerce'),
        ''
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_learncommerce/showinnav',
        get_string('showinnav', 'local_learncommerce'),
        get_string('showinnav_desc', 'local_learncommerce'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'local_learncommerce/perpage',
        get_string('perpage', 'local_learncommerce'),
        '',
        12,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configcolourpicker(
        'local_learncommerce/accentcolor',
        get_string('accentcolor', 'local_learncommerce'),
        get_string('accentcolor_desc', 'local_learncommerce'),
        store::DEFAULT_ACCENT
    ));
}

$ADMIN->add('local_learncommerce', $settings);

// Checkout and payments.
$settings = new admin_settingpage('local_learncommerce_payments', get_string('settings_payments', 'local_learncommerce'));

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configselect(
        'local_learncommerce/paymentaccount',
        get_string('paymentaccount', 'local_learncommerce'),
        get_string('paymentaccount_desc', 'local_learncommerce', (new moodle_url('/payment/accounts.php'))->out()),
        0,
        store::get_payment_account_choices()
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_learncommerce/guestcheckout',
        get_string('guestcheckout', 'local_learncommerce'),
        get_string('guestcheckout_desc', 'local_learncommerce'),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_learncommerce/enableoffline',
        get_string('enableoffline', 'local_learncommerce'),
        get_string('enableoffline_desc', 'local_learncommerce'),
        0
    ));

    $settings->add(new admin_setting_confightmleditor(
        'local_learncommerce/offlineinstructions',
        get_string('offlineinstructions', 'local_learncommerce'),
        get_string('offlineinstructions_desc', 'local_learncommerce'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_learncommerce/pendingorderdays',
        get_string('pendingorderdays', 'local_learncommerce'),
        get_string('pendingorderdays_desc', 'local_learncommerce'),
        7,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_learncommerce/expiryreminderdays',
        get_string('expiryreminderdays', 'local_learncommerce'),
        get_string('expiryreminderdays_desc', 'local_learncommerce'),
        7,
        PARAM_INT
    ));
}

$ADMIN->add('local_learncommerce', $settings);

// Tax.
$settings = new admin_settingpage('local_learncommerce_tax', get_string('settings_tax', 'local_learncommerce'));

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configcheckbox(
        'local_learncommerce/taxenabled',
        get_string('taxenabled', 'local_learncommerce'),
        get_string('taxenabled_desc', 'local_learncommerce'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'local_learncommerce/taxrate',
        get_string('taxrate', 'local_learncommerce'),
        '',
        0,
        PARAM_FLOAT
    ));

    $settings->add(new admin_setting_configtext(
        'local_learncommerce/taxlabel',
        get_string('taxlabel', 'local_learncommerce'),
        '',
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_learncommerce/taxinclusive',
        get_string('taxinclusive', 'local_learncommerce'),
        get_string('taxinclusive_desc', 'local_learncommerce'),
        0
    ));
}

$ADMIN->add('local_learncommerce', $settings);

// Email templates.
$settings = new admin_settingpage('local_learncommerce_emails', get_string('settings_emails', 'local_learncommerce'));

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'local_learncommerce/emailsintro',
        '',
        get_string('emails_intro', 'local_learncommerce', implode(' ', notifier::PLACEHOLDERS))
    ));

    foreach (notifier::TEMPLATES as $template) {
        $settings->add(new admin_setting_heading(
            'local_learncommerce/email_' . $template . '_heading',
            get_string('email_' . $template, 'local_learncommerce'),
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_learncommerce/email_' . $template . '_subject',
            get_string('emailsubject', 'local_learncommerce'),
            '',
            get_string('email_' . $template . '_subject_default', 'local_learncommerce'),
            PARAM_TEXT
        ));

        $settings->add(new admin_setting_confightmleditor(
            'local_learncommerce/email_' . $template . '_body',
            get_string('emailbody', 'local_learncommerce'),
            '',
            get_string('email_' . $template . '_body_default', 'local_learncommerce')
        ));
    }
}

$ADMIN->add('local_learncommerce', $settings);

$settings = null;
