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
 * Guided setup wizard for opening the store.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_learncommerce\local\store\settings_menus;
use local_learncommerce\local\store\setup_wizard;
use local_learncommerce\local\store\store;
use local_learncommerce\settings\payments_form;
use local_learncommerce\settings\store_form;

global $CFG, $OUTPUT, $PAGE;

admin_externalpage_setup('local_learncommerce_setup_wizard');

$step = optional_param('step', '', PARAM_ALPHA);

if (!setup_wizard::is_valid_step($step)) {
    $stored = get_config('local_learncommerce', 'setup_progress');
    $step = $stored ? setup_wizard::get_next_step($stored) : '';

    if ($step === '') {
        $step = setup_wizard::get_first_step();
    }
}

$pageurl = new moodle_url('/local/learncommerce/setup_wizard.php', ['step' => $step]);
$PAGE->set_url($pageurl);
$PAGE->set_title(get_string('setupwizard', 'local_learncommerce'));
$PAGE->set_heading(get_string('setupwizard', 'local_learncommerce'));

if (data_submitted() && optional_param('restartwizard', 0, PARAM_BOOL)) {
    require_sesskey();
    unset_config('setup_progress', 'local_learncommerce');
    redirect(new moodle_url('/local/learncommerce/setup_wizard.php', ['step' => setup_wizard::get_first_step()]));
}

$nexturl = new moodle_url('/local/learncommerce/setup_wizard.php', ['step' => setup_wizard::get_next_step($step)]);
$content = '';

// Run a settings step's form: save what was submitted (through $save) and move on when asked,
// else show the $current values. Returns the "saved" notification, if any.
$savestep = static function (moodleform $form, array $current, callable $save) use ($step, $nexturl, $OUTPUT): string {
    $data = $form->get_data();

    if (!$data) {
        $form->set_data((object) $current);

        return '';
    }

    $save($data);

    if (!empty($data->saveandcontinue)) {
        setup_wizard::mark_step_complete($step);
        redirect($nexturl);
    }

    return $OUTPUT->notification(get_string('settingssaved', 'local_learncommerce'), 'success');
};

switch ($step) {
    case 'store':
        $paymentsurl = new moodle_url('/payment/accounts.php');
        $form = new store_form($pageurl, [
            'currencies' => settings_menus::get_currency_choices(),
            'accounts' => settings_menus::get_payment_account_choices(),
            'accountshelp' => get_string('paymentaccount_desc', 'local_learncommerce', $paymentsurl->out()),
        ]);
        $notification = $savestep($form, [
            'storename' => store::config('storename'),
            'currency' => store::get_currency(),
            'paymentaccount' => store::get_payment_account_id(),
        ], static function (\stdClass $data): void {
            set_config('storename', trim($data->storename), 'local_learncommerce');
            set_config('currency', $data->currency, 'local_learncommerce');
            set_config('paymentaccount', (int) $data->paymentaccount, 'local_learncommerce');
        });

        $content = $OUTPUT->render_from_template('local_learncommerce/step', [
            'heading' => get_string('step_store', 'local_learncommerce'),
            'intro' => get_string('store_intro', 'local_learncommerce'),
            'notification' => $notification,
            'formhtml' => $form->render(),
        ]);
        break;

    case 'payments':
        $form = new payments_form($pageurl);
        $notification = $savestep($form, [
            'guestcheckout' => (bool) store::config('guestcheckout', 0),
            'enableoffline' => store::offline_enabled(),
            'offlineinstructions' => store::config('offlineinstructions'),
        ], static function (\stdClass $data): void {
            set_config('guestcheckout', (int) !empty($data->guestcheckout), 'local_learncommerce');
            set_config('enableoffline', (int) !empty($data->enableoffline), 'local_learncommerce');
            set_config('offlineinstructions', trim($data->offlineinstructions), 'local_learncommerce');
        });

        $gatewaynote = store::has_online_payments()
            ? $OUTPUT->notification(get_string(
                'onlinepayments_ready',
                'local_learncommerce',
                implode(', ', store::get_online_gateways())
            ), 'success')
            : $OUTPUT->notification(get_string(
                'onlinepayments_missing',
                'local_learncommerce',
                (new moodle_url('/payment/accounts.php'))->out()
            ), 'warning');

        $content = $OUTPUT->render_from_template('local_learncommerce/step', [
            'heading' => get_string('step_payments', 'local_learncommerce'),
            'intro' => get_string('payments_intro', 'local_learncommerce'),
            'notification' => $notification . $gatewaynote,
            'formhtml' => $form->render(),
        ]);
        break;

    case 'summary':
        $rows = [];

        foreach (setup_wizard::get_checks() as $check) {
            $label = get_string($check['ok'] ? 'enabled' : 'disabled', 'local_learncommerce');
            $value = $OUTPUT->pix_icon($check['ok'] ? 'i/valid' : 'i/invalid', $label) . ' ' . $label;

            if ($check['fixurl']) {
                $value .= ' ' . html_writer::link($check['fixurl'], get_string('fixthis', 'local_learncommerce'));
            }

            $rows[] = ['label' => $check['label'], 'value' => $value];
        }

        $shopurl = new moodle_url('/local/learncommerce/index.php');
        $productsurl = new moodle_url('/local/learncommerce/manageproducts.php');
        $restarturl = new moodle_url('/local/learncommerce/setup_wizard.php', ['step' => $step, 'restartwizard' => 1]);

        setup_wizard::mark_step_complete($step);

        $content = $OUTPUT->render_from_template('local_learncommerce/summary', [
            'heading' => get_string('step_summary', 'local_learncommerce'),
            'intro' => get_string('summary_intro', 'local_learncommerce'),
            'rows' => $rows,
            'productsbutton' => $OUTPUT->single_button(
                $productsurl,
                get_string('manageproducts', 'local_learncommerce'),
                'get',
                ['type' => single_button::BUTTON_PRIMARY]
            ),
            'shopbutton' => $OUTPUT->single_button($shopurl, get_string('viewshop', 'local_learncommerce'), 'get'),
            'restartbutton' => $OUTPUT->single_button($restarturl, get_string('redosetup', 'local_learncommerce'), 'post'),
        ]);
        break;
}

echo $OUTPUT->header();
$tabdata = setup_wizard::get_tabs();
echo $OUTPUT->tabtree($tabdata['tabs'], $step, $tabdata['inactive']);
echo $OUTPUT->box_start('generalbox local-learncommerce-setup-wizard');
echo $content;
echo $OUTPUT->box_end();
echo $OUTPUT->footer();
