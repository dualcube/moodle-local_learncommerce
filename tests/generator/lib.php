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
 * Data generator for local_learncommerce tests.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_learncommerce\local\coupon;
use local_learncommerce\local\product;

/**
 * Data generator for local_learncommerce tests.
 */
class local_learncommerce_generator extends component_generator_base {
    /**
     * Put a course in the store.
     *
     * @param array $record Must include courseid; price defaults to 10, status to published.
     * @return stdClass The product record.
     */
    public function create_product(array $record): stdClass {
        return product::save((object) ($record + [
            'status' => product::STATUS_PUBLISHED,
            'price' => 10,
            'saleprice' => null,
            'salestart' => 0,
            'saleend' => 0,
            'durationdays' => 0,
        ]));
    }

    /**
     * Create a coupon.
     *
     * @param array $record Must include code; defaults to 10% off site-wide.
     * @return stdClass The coupon record.
     */
    public function create_coupon(array $record): stdClass {
        global $DB;

        $id = coupon::save((object) ($record + [
            'discounttype' => coupon::TYPE_PERCENT,
            'amount' => 10,
            'courseid' => 0,
            'maxuses' => 0,
            'timestart' => 0,
            'timeend' => 0,
            'enabled' => 1,
        ]));

        return $DB->get_record(coupon::TABLE, ['id' => $id]);
    }
}
