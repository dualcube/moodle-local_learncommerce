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
 * Create or edit a coupon.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\form;

use local_learncommerce\local\coupon;
use moodleform;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Create or edit a coupon.
 */
class coupon_form extends moodleform {
    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'code', get_string('couponcode', 'local_learncommerce'), ['maxlength' => 100]);
        $mform->setType('code', PARAM_ALPHANUMEXT);
        $mform->addRule('code', null, 'required', null, 'client');
        $mform->addHelpButton('code', 'couponcode', 'local_learncommerce');

        $mform->addElement('select', 'discounttype', get_string('discounttype', 'local_learncommerce'), [
            coupon::TYPE_PERCENT => get_string('discounttype_percent', 'local_learncommerce'),
            coupon::TYPE_FIXED => get_string('discounttype_fixed', 'local_learncommerce', $this->_customdata['currency']),
        ]);

        $mform->addElement('float', 'amount', get_string('discountamount', 'local_learncommerce'));
        $mform->addRule('amount', null, 'required', null, 'client');

        $mform->addElement('select', 'courseid', get_string('couponcourse', 'local_learncommerce'), $this->_customdata['courses']);
        $mform->addHelpButton('courseid', 'couponcourse', 'local_learncommerce');

        $mform->addElement('text', 'maxuses', get_string('maxuses', 'local_learncommerce'), ['size' => 6]);
        $mform->setType('maxuses', PARAM_INT);
        $mform->setDefault('maxuses', 0);
        $mform->addHelpButton('maxuses', 'maxuses', 'local_learncommerce');

        $mform->addElement('date_time_selector', 'timestart', get_string('validfrom', 'local_learncommerce'), ['optional' => true]);
        $mform->addElement('date_time_selector', 'timeend', get_string('validuntil', 'local_learncommerce'), ['optional' => true]);

        $mform->addElement('advcheckbox', 'enabled', get_string('enabled', 'local_learncommerce'));
        $mform->setDefault('enabled', 1);

        $this->add_action_buttons();
    }

    /**
     * Validate the code is unique and the amount sensible.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $existing = coupon::get_by_code($data['code']);

        if ($existing && (int) $existing->id !== (int) $data['id']) {
            $errors['code'] = get_string('errorcouponexists', 'local_learncommerce');
        }

        $amounterror = self::validate_amount($data);

        if ($amounterror !== null) {
            $errors['amount'] = $amounterror;
        }

        if ((int) $data['maxuses'] < 0) {
            $errors['maxuses'] = get_string('errornegative', 'local_learncommerce');
        }

        if (!empty($data['timestart']) && !empty($data['timeend']) && $data['timeend'] <= $data['timestart']) {
            $errors['timeend'] = get_string('errorsaleend', 'local_learncommerce');
        }

        return $errors;
    }

    /**
     * Check the discount amount: positive, and at most 100 for a percentage.
     *
     * @param array $data
     * @return string|null The error, or null when the amount is fine.
     */
    protected static function validate_amount(array $data): ?string {
        if ((float) $data['amount'] <= 0) {
            return get_string('errorpositive', 'local_learncommerce');
        }

        if ($data['discounttype'] === coupon::TYPE_PERCENT && (float) $data['amount'] > 100) {
            return get_string('errorpercent', 'local_learncommerce');
        }

        return null;
    }
}
