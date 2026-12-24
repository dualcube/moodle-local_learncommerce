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
 * Settings panel.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use core\output\notification;
use local_learncommerce\form\settings_panel_form;

$url = new moodle_url('/local/learncommerce/classes/pages/settings_panel.php');
$PAGE->set_url($url);

admin_externalpage_setup('local_learncommerce_settings_panel');
require_capability('moodle/site:config', \core\context\system::instance());

$adminroot = admin_get_root();
$corepages = [];

foreach (['general', 'payments', 'emails'] as $corekey) {
    $settingspage = $adminroot->locate('local_learncommerce_' . $corekey, true);

    if ($settingspage instanceof admin_settingpage && $settingspage->check_access()) {
        $corepages[$corekey] = $settingspage;
    }
}

$corefields = [];

foreach ($corepages as $corekey => $settingspage) {
    $corefields[] = [
        'key' => $corekey,
        'label' => get_string('settings_' . $corekey, 'local_learncommerce'),
        'html' => $settingspage->output_html(),
    ];
}

$form = new settings_panel_form($url, ['corefields' => $corefields]);

if ($form->is_cancelled()) {
    redirect($url);
} else if ($form->get_data()) {
    require_sesskey();
    admin_write_settings(data_submitted());

    if (empty($adminroot->errors)) {
        redirect($url, get_string('changessaved'), null, notification::NOTIFY_SUCCESS);
    }

    redirect($url, get_string('errorwithsettings', 'admin'), null, notification::NOTIFY_ERROR);
}

$PAGE->set_title(get_string('catsettings', 'local_learncommerce'));
$PAGE->set_heading(get_string('catsettings', 'local_learncommerce'));
$PAGE->add_body_class('lc-settings-panel');

$sectionids = array_column($corefields, 'key');
$requestedsection = optional_param('section', '', PARAM_ALPHA);
$activesection = in_array($requestedsection, $sectionids, true) ? $requestedsection : ($sectionids[0] ?? '');

$tabsnavcontext = ['tabs' => []];

foreach ($corefields as $corefield) {
    $tabsnavcontext['tabs'][] = [
        'label' => $corefield['label'],
        'url' => (new moodle_url($url, ['section' => $corefield['key']]))->out(false),
        'active' => $corefield['key'] === $activesection,
    ];
}

$hiddensectionids = array_diff($sectionids, [$activesection]);

echo $OUTPUT->header();

echo $OUTPUT->render_from_template('local_learncommerce/settings_tabs', $tabsnavcontext);

if ($hiddensectionids) {
    $hidecss = implode(', ', array_map(static fn($id) => '#id_' . $id . 'hdr', $hiddensectionids));
    echo html_writer::tag('style', $hidecss . ' { display: none; }');
}

$form->display();

foreach ($corepages as $settingspage) {
    if ($settingspage->has_dependencies()) {
        echo $OUTPUT->render_from_template('core_admin/settings_showhide', [
            'dependencies' => json_encode($settingspage->get_dependencies_for_javascript()),
        ]);
    }
}

echo $OUTPUT->footer();
