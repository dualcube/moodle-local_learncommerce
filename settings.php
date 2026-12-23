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

use local_learncommerce\local\order\notifier;
use local_learncommerce\local\store\store;

// Core only creates "Local plugins" for users with site config, so store staff get the pages under "Plugins".
$ADMIN->add(
    $ADMIN->locate('localplugins') ? 'localplugins' : 'modules',
    new admin_category('local_learncommerce', get_string('pluginname', 'local_learncommerce'))
);

// Management pages, each gated by its own capability so store staff don't need site config.
// Products has its own link in the primary navigation, beside "Shop", so its menu entry is
// hidden here; the page is still registered so admin_externalpage_setup() finds it.
$pages = [
    'setup_wizard' => ['setupwizard', '/local/learncommerce/setup_wizard.php', 'moodle/site:config', false],
    'products' => ['products', '/local/learncommerce/manageproducts.php', 'local/learncommerce:manageproducts', true],
];

foreach ($pages as $name => [$string, $path, $capability, $hidden]) {
    $ADMIN->add('local_learncommerce', new admin_externalpage(
        'local_learncommerce_' . $name,
        get_string($string, 'local_learncommerce'),
        new moodle_url($path),
        $capability,
        $hidden
    ));
}

if (!get_config('local_learncommerce_pro', 'version')) {
    $ADMIN->add('local_learncommerce', new admin_externalpage(
        'local_learncommerce_settings_panel',
        get_string('catsettings', 'local_learncommerce'),
        new moodle_url('/local/learncommerce/classes/pages/settings_panel.php'),
        'moodle/site:config'
    ));
}

// General.
$settings = new admin_settingpage(
    'local_learncommerce_general',
    get_string('settings_general', 'local_learncommerce'),
    'moodle/site:config',
    true
);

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

// Payments.
$settings = new admin_settingpage(
    'local_learncommerce_payments',
    get_string('settings_payments', 'local_learncommerce'),
    'moodle/site:config',
    true
);

if ($ADMIN->fulltree) {
    // What this whole page covers, read top to bottom: which payment methods are live,
    // whether this store takes one-time or recurring payment, how checkout behaves for
    // buyers, and - if LearnCommerce Pro is installed - how instructors are paid out.
    $settings->add(new admin_setting_heading(
        'local_learncommerce/paymentsintro',
        '',
        get_string('paymentsintro', 'local_learncommerce')
    ));

    // Payment mode gates the two settings below: Payment type and Payment account only
    // make sense once this store takes online payment at all. Uses core's own admin
    // setting dependency mechanism (admin_settingpage::hide_if()) - the same show/hide-on-
    // another-field's-value JS every core settings page with conditional fields uses.
    $settings->add(new admin_setting_configselect(
        'local_learncommerce/paymentmode',
        get_string('paymentmode', 'local_learncommerce'),
        get_string('paymentmode_desc', 'local_learncommerce'),
        'offline',
        [
            'online' => get_string('paymentmode_online', 'local_learncommerce'),
            'offline' => get_string('paymentmode_offline', 'local_learncommerce'),
        ]
    ));

    $settings->add(new admin_setting_configselect(
        'local_learncommerce/paymenttype',
        get_string('paymenttype', 'local_learncommerce'),
        get_string('paymenttype_desc', 'local_learncommerce'),
        'onetime',
        [
            'onetime' => get_string('paymenttype_onetime', 'local_learncommerce'),
            'recurring' => get_string('paymenttype_recurring', 'local_learncommerce'),
        ]
    ));

    // Same "Payment accounts" link the description already carries, plus "Manage payment
    // gateway plugins" alongside it for site admins - the two links the old Payment
    // methods status table offered, now folded into this one setting's description.
    $paymentaccountdesc = get_string(
        'paymentaccount_desc',
        'local_learncommerce',
        (new moodle_url('/payment/accounts.php'))->out()
    );

    if (has_capability('moodle/site:config', \core\context\system::instance())) {
        $paymentaccountdesc .= ' ' . html_writer::link(
            new moodle_url('/admin/settings.php', ['section' => 'managepaymentgateways']),
            get_string('managepaymentgateways', 'local_learncommerce')
        );
    }

    $settings->add(new admin_setting_configselect(
        'local_learncommerce/paymentaccount',
        get_string('paymentaccount', 'local_learncommerce'),
        $paymentaccountdesc,
        0,
        store::get_payment_account_choices()
    ));

    $settings->hide_if('local_learncommerce/paymenttype', 'local_learncommerce/paymentmode', 'eq', 'offline');
    $settings->hide_if('local_learncommerce/paymentaccount', 'local_learncommerce/paymentmode', 'eq', 'offline');

    // Recurring (subscription) payment needs a gateway plugin that can charge a buyer on a
    // schedule, not just once - core's own Stripe/PayPal gateways can't. Always show where
    // that stands once "Recurring payment" is chosen: which plugin is active, or that one
    // needs installing.
    if (get_config('local_learncommerce', 'paymenttype') === 'recurring') {
        $recurringgateways = [
            'paygw_stripe_pro' => 'Stripe (Pro)',
            'paygw_paypal_pro' => 'PayPal (Pro)',
            'paygw_stripesubscription' => 'Stripe Subscription',
            'paygw_paypalsubscription' => 'PayPal Subscription',
        ];
        $activerecurringgateways = [];

        foreach ($recurringgateways as $component => $displayname) {
            if (get_config($component, 'version')) {
                $activerecurringgateways[] = $displayname;
            }
        }

        if ($activerecurringgateways) {
            $settings->add(new admin_setting_description(
                'local_learncommerce/paymenttypenotice',
                '',
                $OUTPUT->notification(
                    get_string('paymenttyperecurring_active', 'local_learncommerce', implode(', ', $activerecurringgateways)),
                    'success'
                )
            ));
        } else {
            $settings->add(new admin_setting_description(
                'local_learncommerce/paymenttypenotice',
                '',
                $OUTPUT->notification(get_string('paymenttyperecurring_notice', 'local_learncommerce'), 'warning')
            ));
        }

        // Hidden along with Payment type itself when this store is Offline only.
        $settings->hide_if('local_learncommerce/paymenttypenotice', 'local_learncommerce/paymentmode', 'eq', 'offline');
    }

    // Checkout options: separate from the payment-methods status above, since these are
    // what buyers see and experience at checkout, not which gateways are wired up.
    $settings->add(new admin_setting_heading(
        'local_learncommerce/checkoutoptionsheading',
        get_string('checkoutoptionsheading', 'local_learncommerce'),
        get_string('checkoutoptionsheading_desc', 'local_learncommerce')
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

    // Instructor payouts: the other direction money moves, through LearnCommerce Pro.
    // Shown here, on the same Payments page, only when Pro is installed; these settings
    // still belong to and are read via the local_learncommerce_pro component, same as
    // every other Pro setting - this page just also offers them for editing in place.
    if (get_config('local_learncommerce_pro', 'version')) {
        $settings->add(new admin_setting_heading(
            'local_learncommerce/instructorpayoutsheading',
            get_string('instructorpayoutsheading', 'local_learncommerce'),
            '<strong>Stripe Connect.</strong> ' . get_string('stripeconnectsetting_desc', 'local_learncommerce_pro')
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_learncommerce_pro/stripeconnect',
            get_string('stripeconnectsetting', 'local_learncommerce_pro'),
            '',
            0
        ));
        $settings->add(new admin_setting_configpasswordunmask(
            'local_learncommerce_pro/stripesecret',
            get_string('stripesecret', 'local_learncommerce_pro'),
            get_string('stripesecret_desc', 'local_learncommerce_pro'),
            ''
        ));
        $stripereturnurl = new moodle_url('/local/learncommerce_pro/earnings.php', ['stripe' => 'return']);
        $settings->add(new admin_setting_configtext(
            'local_learncommerce_pro/stripeconnectclientid',
            get_string('stripeconnectclientid', 'local_learncommerce_pro'),
            get_string('stripeconnectclientid_desc', 'local_learncommerce_pro') . '<br>' .
                get_string('stripeconnectredirecturi_desc', 'local_learncommerce_pro', html_writer::tag(
                    'code',
                    $stripereturnurl->out(false)
                )),
            '',
            PARAM_RAW_TRIMMED
        ));

        $settings->add(new admin_setting_heading(
            'local_learncommerce/paypalpayoutsheading',
            'PayPal Payouts',
            get_string('paypalpayoutssetting_desc', 'local_learncommerce_pro')
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_learncommerce_pro/paypalpayouts',
            get_string('paypalpayoutssetting', 'local_learncommerce_pro'),
            '',
            0
        ));
        $settings->add(new admin_setting_configselect(
            'local_learncommerce_pro/paypalenvironment',
            get_string('paypalenvironment', 'local_learncommerce_pro'),
            '',
            'sandbox',
            [
                'sandbox' => get_string('paypalenvironment_sandbox', 'local_learncommerce_pro'),
                'live' => get_string('paypalenvironment_live', 'local_learncommerce_pro'),
            ]
        ));
        $settings->add(new admin_setting_configtext(
            'local_learncommerce_pro/paypalclientid',
            get_string('paypalclientid', 'local_learncommerce_pro'),
            get_string('paypalclientid_desc', 'local_learncommerce_pro'),
            '',
            PARAM_RAW_TRIMMED
        ));
        $settings->add(new admin_setting_configpasswordunmask(
            'local_learncommerce_pro/paypalsecret',
            get_string('paypalsecret', 'local_learncommerce_pro'),
            get_string('paypalsecret_desc', 'local_learncommerce_pro'),
            ''
        ));
    }
}

$ADMIN->add('local_learncommerce', $settings);

// Email templates.
$settings = new admin_settingpage(
    'local_learncommerce_emails',
    get_string('settings_emails', 'local_learncommerce'),
    'moodle/site:config',
    true
);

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
