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

use local_learncommerce\hook\product_form\product_form_fields;
use local_learncommerce\local\catalogue\product;
use local_learncommerce\local\hooks;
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
        $courseid = (int) ($this->_customdata['courseid'] ?? 0);

        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);

        // A listener (e.g. subscriptions) can add more options to this element directly,
        // since it gets the same $mform below.
        $mform->addElement(
            'select',
            'paymenttype',
            get_string('paymenttype', 'local_learncommerce'),
            ['onetime' => get_string('paymenttype_onetime', 'local_learncommerce')]
        );
        $mform->addHelpButton('paymenttype', 'paymenttype', 'local_learncommerce');
        $mform->setDefault('paymenttype', 'onetime');

        $mform->addElement(
            'select',
            'status',
            get_string('productstatus', 'local_learncommerce'),
            [
                product::STATUS_PUBLISHED => get_string('productpublished', 'local_learncommerce'),
                product::STATUS_DRAFT => get_string('productdraft', 'local_learncommerce'),
            ]
        );
        $mform->setType('status', PARAM_INT);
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

        // The "Show in store" field applies to every payment type; the rest only make sense
        // for a one-time price. A listener adds its own fields and hides them the other way
        // round (paymenttype eq 'onetime').
        foreach (['price', 'saleheader', 'saleprice', 'salestart', 'saleend', 'accessheader', 'durationdays'] as $name) {
            $mform->hideIf($name, 'paymenttype', 'neq', 'onetime');
        }

        // The hideIf() calls above only hide these visually - the inputs still submit and still get
        // validated (e.g. "sale price must be below price"), so without also disabling
        // them, switching to a non-one-time payment type could fail validation on a
        // field the buyer can no longer even see. disabledIf has no effect on headers.
        foreach (['price', 'saleprice', 'salestart', 'saleend', 'durationdays'] as $name) {
            $mform->disabledIf($name, 'paymenttype', 'neq', 'onetime');
        }

        hooks::dispatch(new product_form_fields($courseid, $mform));

        $removeurl = $this->_customdata['removeurl'] ?? null;

        if ($removeurl) {
            // On the same row as Save/Cancel, not a separate button below the form.
            $buttons = [
                $mform->createElement('submit', 'submitbutton', get_string('savechanges')),
                $mform->createElement('cancel'),
                $mform->createElement(
                    'static',
                    'removebutton',
                    '',
                    \html_writer::link($removeurl, get_string('removefromstore', 'local_learncommerce'), [
                        'class' => 'btn btn-danger ms-2',
                    ])
                ),
            ];
            $mform->addGroup($buttons, 'buttonar', '', [' '], false);
            $mform->closeHeaderBefore('buttonar');
        } else {
            $this->add_action_buttons();
        }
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

        if (($data['paymenttype'] ?? 'onetime') !== 'onetime') {
            // These fields are disabled (so not even submitted) for any other payment type -
            // a listener validates its own fields instead.
            return $errors;
        }

        if ((float) ($data['price'] ?? 0) < 0) {
            $errors['price'] = get_string('errornegative', 'local_learncommerce');
        }

        $salepriceerror = self::validate_saleprice($data);

        if ($salepriceerror !== null) {
            $errors['saleprice'] = $salepriceerror;
        }

        if (!empty($data['salestart']) && !empty($data['saleend']) && $data['saleend'] <= $data['salestart']) {
            $errors['saleend'] = get_string('errorsaleend', 'local_learncommerce');
        }

        if ((int) ($data['durationdays'] ?? 0) < 0) {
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
