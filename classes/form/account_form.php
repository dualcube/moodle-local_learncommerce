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
 * Create an account during checkout.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\form;

use moodleform;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Create an account during checkout.
 */
class account_form extends moodleform {
    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('text', 'firstname', get_string('firstname'), ['autocomplete' => 'given-name']);
        $mform->setType('firstname', PARAM_NOTAGS);
        $mform->addRule('firstname', null, 'required', null, 'client');

        $mform->addElement('text', 'lastname', get_string('lastname'), ['autocomplete' => 'family-name']);
        $mform->setType('lastname', PARAM_NOTAGS);
        $mform->addRule('lastname', null, 'required', null, 'client');

        $mform->addElement('text', 'email', get_string('email'), ['autocomplete' => 'email']);
        $mform->setType('email', PARAM_RAW_TRIMMED);
        $mform->addRule('email', null, 'required', null, 'client');

        $mform->addElement('passwordunmask', 'password', get_string('password'), ['autocomplete' => 'new-password']);
        $mform->setType('password', PARAM_RAW);
        $mform->addRule('password', null, 'required', null, 'client');

        $policy = print_password_policy();

        if ($policy) {
            $mform->addElement('static', 'passwordpolicyinfo', '', $policy);
        }

        $this->add_action_buttons(false, get_string('createaccountcontinue', 'local_learncommerce'));
    }

    /**
     * Validate email and password the way core signup does.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $CFG, $DB;

        $errors = parent::validation($data, $files);

        if (!validate_email($data['email'])) {
            $errors['email'] = get_string('invalidemail');
        } else if (
            $DB->record_exists_select(
                'user',
                'LOWER(email) = LOWER(:email) AND deleted = 0 AND mnethostid = :mnethostid',
                ['email' => $data['email'], 'mnethostid' => $CFG->mnet_localhost_id]
            )
        ) {
            $errors['email'] = get_string('erroremailexists', 'local_learncommerce');
        } else if ($error = email_is_not_allowed($data['email'])) {
            $errors['email'] = $error;
        }

        $passworderror = '';

        if (!check_password_policy($data['password'], $passworderror)) {
            $errors['password'] = $passworderror;
        }

        return $errors;
    }
}
