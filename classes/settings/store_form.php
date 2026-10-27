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
 * Store details form, used by the setup wizard.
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
 * Store details form, used by the setup wizard.
 */
class store_form extends moodleform {
    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('text', 'storename', get_string('storename', 'local_learncommerce'), ['size' => 40]);
        $mform->setType('storename', PARAM_TEXT);
        $mform->addElement('static', 'storename_desc', '', get_string('storename_desc', 'local_learncommerce'));

        $mform->addElement('select', 'currency', get_string('currency', 'local_learncommerce'), $this->_customdata['currencies']);
        $mform->addElement('static', 'currency_desc', '', get_string('currency_desc', 'local_learncommerce'));

        $mform->addElement(
            'select',
            'paymentaccount',
            get_string('paymentaccount', 'local_learncommerce'),
            $this->_customdata['accounts']
        );
        $mform->addElement('static', 'paymentaccount_desc', '', $this->_customdata['accountshelp']);

        $buttonarray = [
            $mform->createElement('submit', 'savesettings', get_string('save', 'local_learncommerce')),
            $mform->createElement('submit', 'saveandcontinue', get_string('saveandcontinue', 'local_learncommerce')),
        ];
        $mform->addGroup($buttonarray, 'buttonar', '', ' ', false);
    }
}
