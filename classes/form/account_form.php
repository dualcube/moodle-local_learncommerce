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

use local_learncommerce\local\store\account;
use moodleform;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->libdir . '/authlib.php');
require_once($CFG->dirroot . '/login/lib.php');
require_once($CFG->dirroot . '/user/editlib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');

/**
 * Create an account during checkout, under the same rules as the site's own sign-up
 * page: custom profile fields, reCAPTCHA, the site policy, and anything other plugins
 * add to the sign-up form. Only used while self-registration is enabled.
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

        profile_signup_fields($mform);

        if (signup_captcha_enabled()) {
            $mform->addElement('recaptcha', 'recaptcha_element', get_string('security_question', 'auth'));
            $mform->addHelpButton('recaptcha_element', 'recaptcha', 'auth');
        }

        core_login_extend_signup_form($mform);

        $manager = new \core_privacy\local\sitepolicy\manager();
        $manager->signup_form($mform);

        $this->add_action_buttons(false, get_string('createaccountcontinue', 'local_learncommerce'));
    }

    /**
     * Validate the way core sign-up does. Buyers whose email already has an account
     * are always asked to log in, so their purchases end up in one place.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $CFG, $DB;

        $errors = parent::validation($data, $files);

        // Core sign-up asks for a username and the email twice; checkout derives both.
        $data['username'] = account::unique_username($data['email']);
        $data['email2'] = $data['email'];

        $errors += signup_validate_data($data, $files);
        $errors += core_login_validate_extend_signup_form($data);

        $emailtaken = $DB->record_exists_select(
            'user',
            'LOWER(email) = LOWER(:email) AND deleted = 0 AND mnethostid = :mnethostid',
            ['email' => $data['email'], 'mnethostid' => $CFG->mnet_localhost_id]
        );

        if (!isset($errors['email']) && $emailtaken) {
            $errors['email'] = get_string('erroremailexists', 'local_learncommerce');
        }

        if (signup_captcha_enabled()) {
            $errors += $this->validate_captcha();
        }

        return $errors;
    }

    /**
     * Check the reCAPTCHA answer, as core sign-up does.
     *
     * @return array Errors keyed by element name.
     */
    protected function validate_captcha(): array {
        $response = $this->_form->_submitValues['g-recaptcha-response'] ?? '';

        if ($response === '') {
            return ['recaptcha_element' => get_string('missingrecaptchachallengefield')];
        }

        if (!$this->_form->getElement('recaptcha_element')->verify($response)) {
            return ['recaptcha_element' => get_string('incorrectpleasetryagain', 'auth')];
        }

        return [];
    }
}
