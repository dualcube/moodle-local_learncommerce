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
 * Store tax form, used by the setup wizard.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\settings;

use moodleform;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Store tax form, used by the setup wizard.
 */
class tax_form extends moodleform {
    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('advcheckbox', 'taxenabled', get_string('taxenabled', 'local_learncommerce'));
        $mform->addElement('static', 'taxenabled_desc', '', get_string('taxenabled_desc', 'local_learncommerce'));

        $mform->addElement('float', 'taxrate', get_string('taxrate', 'local_learncommerce'));
        $mform->hideIf('taxrate', 'taxenabled');

        $mform->addElement('text', 'taxlabel', get_string('taxlabel', 'local_learncommerce'));
        $mform->setType('taxlabel', PARAM_TEXT);
        $mform->hideIf('taxlabel', 'taxenabled');

        $mform->addElement('advcheckbox', 'taxinclusive', get_string('taxinclusive', 'local_learncommerce'));
        $mform->hideIf('taxinclusive', 'taxenabled');
        $mform->addElement('static', 'taxinclusive_desc', '', get_string('taxinclusive_desc', 'local_learncommerce'));
        $mform->hideIf('taxinclusive_desc', 'taxenabled');

        $buttonarray = [
            $mform->createElement('submit', 'savesettings', get_string('save', 'local_learncommerce')),
            $mform->createElement('submit', 'saveandcontinue', get_string('saveandcontinue', 'local_learncommerce')),
        ];
        $mform->addGroup($buttonarray, 'buttonar', '', ' ', false);
    }

    /**
     * Keep the rate between 0 and 100 percent.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (!empty($data['taxenabled']) && ((float) $data['taxrate'] < 0 || (float) $data['taxrate'] > 100)) {
            $errors['taxrate'] = get_string('errorpercent', 'local_learncommerce');
        }

        return $errors;
    }
}
