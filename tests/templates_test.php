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

/**
 * Every template renders its own example context cleanly.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class templates_test extends \advanced_testcase {
    /**
     * A "}}" inside the doc comment's example ends the comment early and prints the
     * rest of the example on the page.
     */
    public function test_templates_render_their_examples_without_leaking_the_comment(): void {
        global $OUTPUT, $PAGE;

        $this->resetAfterTest();
        $PAGE->set_url('/');
        $PAGE->set_context(\core\context\system::instance());

        $files = glob(__DIR__ . '/../templates/*.mustache');
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $name = basename($file, '.mustache');
            $source = file_get_contents($file);

            $found = preg_match('/Example context \(json\):\s*(\{.*?\n    \})\s*\n\}\}/s', $source, $matches);
            $this->assertSame(1, $found, "$name has no example context.");

            $context = json_decode($matches[1]);
            $this->assertNotNull($context, "$name's example context is not valid JSON.");

            $html = $OUTPUT->render_from_template('local_learncommerce/' . $name, $context);

            $this->assertStringNotContainsString('}}', $html, $name);
            $this->assertStringNotContainsString('Example context', $html, $name);
            $this->assertDoesNotMatchRegularExpression('/^\s*[\]\}]/', $html, $name);
        }
    }
}
