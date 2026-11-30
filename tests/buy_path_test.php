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

use local_learncommerce\local\buy_path;
use local_learncommerce\local\product;
use local_learncommerce\local\store;
use local_learncommerce\local\theme_integration;

/**
 * Enrolment-page redirect to the product page, and theme integration.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_learncommerce\local\buy_path
 * @covers     \local_learncommerce\local\theme_integration
 */
final class buy_path_test extends \advanced_testcase {
    /**
     * Visitors and non-enrolled users go to the product page; others stay.
     */
    public function test_product_url_for(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $draft = $gen->create_course();
        $plain = $gen->create_course();
        $lc = $gen->get_plugin_generator('local_learncommerce');
        $lc->create_product(['courseid' => $course->id]);
        $lc->create_product(['courseid' => $draft->id, 'status' => product::STATUS_DRAFT]);

        $buyer = $gen->create_user();
        $student = $gen->create_and_enrol($course, 'student');
        $teacher = $gen->create_and_enrol($course, 'editingteacher');

        $expected = (new \moodle_url('/local/learncommerce/product.php', ['id' => $course->id]))->out(false);
        $this->assertSame($expected, buy_path::product_url_for($course->id, 0)->out(false));
        $this->assertSame($expected, buy_path::product_url_for($course->id, $buyer->id)->out(false));
        $this->assertNull(buy_path::product_url_for($course->id, $student->id));
        $this->assertNull(buy_path::product_url_for($course->id, $teacher->id));
        $this->assertNull(buy_path::product_url_for($draft->id, $buyer->id));
        $this->assertNull(buy_path::product_url_for($plain->id, $buyer->id));
        $this->assertNull(buy_path::product_url_for(SITEID, $buyer->id));

        set_config('productredirect', 0, 'local_learncommerce');
        $this->assertNull(buy_path::product_url_for($course->id, $buyer->id));
    }

    /**
     * Without a declaration the store keeps its own accent; Boost declares nothing.
     */
    public function test_theme_integration_defaults(): void {
        $this->resetAfterTest();
        $this->assertSame(theme_integration::DEFAULTS, theme_integration::for_theme(\theme_config::load('boost')));
        set_config('accentcolor', '#0f766e', 'local_learncommerce');
        $this->assertSame('--lc-accent: #0f766e;', store::get_style_attribute());
    }
}
