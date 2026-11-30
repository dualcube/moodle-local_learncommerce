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

namespace local_learncommerce\local;

/**
 * What the active theme takes over from the store.
 *
 * A theme opts in by defining, in its lib.php:
 *
 *     function theme_<name>_learncommerce_integration(): array {
 *         return ['tokens' => true];
 *     }
 *
 * - tokens: the theme sets the --lc-* colour tokens (accent, surfaces, text, status colours) in
 *   light and dark mode, so the store does not print its own accent colour and its "Accent colour"
 *   setting says the theme is in charge. See docs/developer/OUTPUT-AND-TEMPLATES.md.
 *
 * The theme itself is asked first, then its parents, so a child theme inherits its parent's answer.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class theme_integration {
    /** @var array What a theme takes over when it says nothing. */
    public const DEFAULTS = ['tokens' => false];

    /**
     * The integration a theme declares (defaults when it declares none).
     *
     * @param \theme_config $theme
     * @return array{tokens: bool}
     */
    public static function for_theme(\theme_config $theme): array {
        foreach (array_merge([$theme->name], $theme->parents ?? []) as $name) {
            $declared = component_callback('theme_' . $name, 'learncommerce_integration', [], null);
            if (is_array($declared)) {
                return ['tokens' => !empty($declared['tokens'])];
            }
        }
        return self::DEFAULTS;
    }

    /**
     * Whether the theme of the current page provides the store's colour tokens.
     *
     * @return bool
     */
    public static function theme_provides_tokens(): bool {
        global $PAGE, $CFG;

        if (during_initial_install()) {
            return false;
        }
        // The page's theme (it may be a course, category or user theme) once the page is set up;
        // otherwise the site theme (e.g. while the admin settings tree is built).
        $theme = $PAGE->has_set_url() ? $PAGE->theme : \theme_config::load($CFG->theme);

        return self::for_theme($theme)['tokens'];
    }
}
