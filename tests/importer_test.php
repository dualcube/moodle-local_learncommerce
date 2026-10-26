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

namespace local_learncommerce;

use local_learncommerce\local\importer;
use local_learncommerce\local\product;

/**
 * Tests for importing courses from core "Enrolment on payment".
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_learncommerce\local\importer
 */
final class importer_test extends \advanced_testcase {
    /**
     * Add an "Enrolment on payment" instance to a course.
     *
     * @param \stdClass $course
     * @param float $cost
     * @param string $currency
     * @param int $enrolperiod Seconds.
     * @return int Enrol instance id.
     */
    private function add_fee_instance(\stdClass $course, float $cost, string $currency, int $enrolperiod = 0): int {
        $plugin = enrol_get_plugin('fee');

        return $plugin->add_instance($course, [
            'cost' => $cost,
            'currency' => $currency,
            'customint1' => 0,
            'enrolperiod' => $enrolperiod,
            'status' => ENROL_INSTANCE_ENABLED,
            'roleid' => 5,
        ]);
    }

    public function test_import_creates_products_and_disables_fee_instances(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('currency', 'USD', 'local_learncommerce');

        $usd = $this->getDataGenerator()->create_course();
        $eur = $this->getDataGenerator()->create_course();
        $usdinstance = $this->add_fee_instance($usd, 75, 'USD', 30 * DAYSECS);
        $this->add_fee_instance($eur, 60, 'EUR');

        $result = importer::import(false, true);

        $this->assertSame(['created' => 1, 'updated' => 0, 'skipped' => 0, 'currency' => 1], $result);

        $product = product::get_by_course($usd->id);
        $this->assertEqualsWithDelta(75.0, (float) $product->price, 0.001);
        $this->assertEquals(30, $product->durationdays);
        $this->assertEquals(product::STATUS_PUBLISHED, $product->status);
        $this->assertNull(product::get_by_course($eur->id));
        $this->assertEquals(ENROL_INSTANCE_DISABLED, $DB->get_field('enrol', 'status', ['id' => $usdinstance]));
    }

    public function test_existing_products_are_kept_unless_overwrite(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('currency', 'USD', 'local_learncommerce');

        $course = $this->getDataGenerator()->create_course();
        $this->add_fee_instance($course, 40, 'USD');
        $this->getDataGenerator()->get_plugin_generator('local_learncommerce')
            ->create_product(['courseid' => $course->id, 'price' => 99]);

        $this->assertSame(1, importer::import(false, false)['skipped']);
        $this->assertEqualsWithDelta(99.0, (float) product::get_by_course($course->id)->price, 0.001);

        $this->assertSame(1, importer::import(true, false)['updated']);
        $this->assertEqualsWithDelta(40.0, (float) product::get_by_course($course->id)->price, 0.001);
    }
}
