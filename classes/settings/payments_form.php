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
 * Checkout and offline payment form, used by the setup wizard.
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
 * Checkout and offline payment form, used by the setup wizard.
 */
class payments_form extends moodleform {
    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement(
            'advcheckbox',
            'guestcheckout',
            get_string('guestcheckout', 'local_learncommerce'),
            get_string('recommendedyes', 'local_learncommerce')
        );
        $mform->addElement('static', 'guestcheckout_desc', '', get_string('guestcheckout_desc', 'local_learncommerce'));

        $mform->addElement('advcheckbox', 'enableoffline', get_string('enableoffline', 'local_learncommerce'));
        $mform->addElement('static', 'enableoffline_desc', '', get_string('enableoffline_desc', 'local_learncommerce'));

        $mform->addElement(
            'textarea',
            'offlineinstructions',
            get_string('offlineinstructions', 'local_learncommerce'),
            ['rows' => 5, 'cols' => 60]
        );
        $mform->setType('offlineinstructions', PARAM_RAW);
        $mform->hideIf('offlineinstructions', 'enableoffline');
        $mform->addElement('static', 'offlineinstructions_desc', '', get_string('offlineinstructions_desc', 'local_learncommerce'));
        $mform->hideIf('offlineinstructions_desc', 'enableoffline');

        $buttonarray = [
            $mform->createElement('submit', 'savesettings', get_string('save', 'local_learncommerce')),
            $mform->createElement('submit', 'saveandcontinue', get_string('saveandcontinue', 'local_learncommerce')),
        ];
        $mform->addGroup($buttonarray, 'buttonar', '', ' ', false);
    }
}
