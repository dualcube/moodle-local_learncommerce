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
 * Edit a course's price and access in the store.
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
 * Edit a course's price and access in the store.
 */
class product_form extends moodleform {
    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;
        $currency = $this->_customdata['currency'];

        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);

        $mform->addElement(
            'advcheckbox',
            'status',
            get_string('productstatus', 'local_learncommerce'),
            get_string('productpublished', 'local_learncommerce')
        );
        $mform->addHelpButton('status', 'productstatus', 'local_learncommerce');

        $mform->addElement('float', 'price', get_string('price', 'local_learncommerce', $currency));
        $mform->addHelpButton('price', 'price', 'local_learncommerce');
        $mform->setDefault('price', 0);

        $mform->addElement('header', 'saleheader', get_string('sale', 'local_learncommerce'));

        $mform->addElement('text', 'saleprice', get_string('saleprice', 'local_learncommerce', $currency));
        $mform->setType('saleprice', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('saleprice', 'saleprice', 'local_learncommerce');

        $mform->addElement('date_time_selector', 'salestart', get_string('salestart', 'local_learncommerce'), ['optional' => true]);
        $mform->addElement('date_time_selector', 'saleend', get_string('saleend', 'local_learncommerce'), ['optional' => true]);

        $mform->addElement('header', 'accessheader', get_string('access', 'local_learncommerce'));

        $mform->addElement('text', 'durationdays', get_string('durationdays', 'local_learncommerce'), ['size' => 6]);
        $mform->setType('durationdays', PARAM_INT);
        $mform->setDefault('durationdays', 0);
        $mform->addHelpButton('durationdays', 'durationdays', 'local_learncommerce');

        $this->add_action_buttons();
    }

    /**
     * Validate prices and sale dates.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if ((float) $data['price'] < 0) {
            $errors['price'] = get_string('errornegative', 'local_learncommerce');
        }

        $salepriceerror = self::validate_saleprice($data);

        if ($salepriceerror !== null) {
            $errors['saleprice'] = $salepriceerror;
        }

        if (!empty($data['salestart']) && !empty($data['saleend']) && $data['saleend'] <= $data['salestart']) {
            $errors['saleend'] = get_string('errorsaleend', 'local_learncommerce');
        }

        if ((int) $data['durationdays'] < 0) {
            $errors['durationdays'] = get_string('errornegative', 'local_learncommerce');
        }

        return $errors;
    }

    /**
     * Check the optional sale price: a valid, non-negative number below the regular price.
     *
     * @param array $data
     * @return string|null The error, or null when the sale price is fine or empty.
     */
    protected static function validate_saleprice(array $data): ?string {
        if ($data['saleprice'] === '') {
            return null;
        }

        $saleprice = unformat_float($data['saleprice'], true);

        if ($saleprice === false || $saleprice === null || $saleprice < 0) {
            return get_string('errornegative', 'local_learncommerce');
        }

        if ($saleprice >= (float) $data['price']) {
            return get_string('errorsaleprice', 'local_learncommerce');
        }

        return null;
    }
}
