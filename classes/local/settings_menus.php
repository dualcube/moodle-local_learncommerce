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
 * Choices for the store's settings menus.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local;

use core_payment\helper as payment_helper;

/**
 * Choices for the store's settings menus (settings page and setup wizard).
 */
class settings_menus {
    /**
     * Currencies the core payment subsystem knows about, for settings menus.
     *
     * @return string[] Keyed by currency code.
     */
    public static function get_currency_choices(): array {
        $choices = [];

        foreach (payment_helper::get_supported_currencies() as $code) {
            $choices[$code] = get_string_manager()->string_exists($code, 'core_currencies')
                ? get_string($code, 'core_currencies') . ' (' . $code . ')'
                : $code;
        }

        \core_collator::asort($choices);

        return $choices;
    }

    /**
     * Core payment accounts, for settings menus, with a "none" choice first.
     *
     * @return string[] Keyed by account id.
     */
    public static function get_payment_account_choices(): array {
        $choices = [0 => get_string('nopaymentaccount', 'local_learncommerce')];

        return $choices + payment_helper::get_payment_accounts_menu(\core\context\system::instance());
    }

    /**
     * Sidebar linking our settings pages, for the styles.css ".lc-settings-nav" layout.
     *
     * @param string $active Section key of the current page ('general', 'payments' or 'emails').
     * @return string HTML, to pass as an admin_setting_heading's description.
     */
    public static function render_settings_sidebar(string $active): string {
        $haspro = get_config('local_learncommerce_pro', 'version') !== false;

        // "Configuration" always has our own three pages; License and Payment integrations
        // join it only if local_learncommerce_pro is installed, matching how they're grouped
        // in that plugin's own admin tree (admin_category 'local_learncommerce_pro_cat_configuration').
        $configuration = [
            ['general', 'settings_general', 'local_learncommerce'],
            ['payments', 'settings_payments', 'local_learncommerce'],
            ['emails', 'settings_emails', 'local_learncommerce'],
        ];

        $groups = [];

        if ($haspro) {
            $configurationlabel = get_string('catconfiguration', 'local_learncommerce_pro');
            $configuration[] = ['license', 'licensesetting', 'local_learncommerce_pro'];
            $configuration[] = ['integrations', 'integrations', 'local_learncommerce_pro'];
        } else {
            $configurationlabel = get_string('settings_sidebar_group', 'local_learncommerce');
        }

        $groups[$configurationlabel] = $configuration;

        // The management pages below live in local_learncommerce_pro, a separate plugin that
        // may not be installed; skip them entirely if it isn't, rather than link to pages
        // that don't exist. They're admin_externalpage entries (no "section" to activate).
        if ($haspro) {
            $groups[get_string('catsales', 'local_learncommerce_pro')] = [
                ['orders', 'orders', 'local_learncommerce_pro'],
                ['bulkpurchases', 'menu_bulkpurchases', 'local_learncommerce_pro'],
                ['coupons', 'coupons', 'local_learncommerce_pro'],
                ['plans', 'plans', 'local_learncommerce_pro'],
                ['upsells', 'upsells', 'local_learncommerce_pro'],
            ];
            $groups[get_string('catfinancial', 'local_learncommerce_pro')] = [
                ['commissions', 'menu_teachercommissions', 'local_learncommerce_pro'],
                ['payouts', 'menu_teacherpayouts', 'local_learncommerce_pro'],
                ['taxrates', 'menu_taxrates', 'local_learncommerce_pro'],
                ['refunds', 'refunds', 'local_learncommerce_pro'],
            ];
            $groups[get_string('catinsights', 'local_learncommerce_pro')] = [
                ['reports', 'reports', 'local_learncommerce_pro'],
            ];
        }

        // Only "license" and "integrations" are admin_settingpage sections (reached via
        // /admin/settings.php?section=...); the rest are admin_externalpage entries with
        // their own file under local_learncommerce_pro/admin/.
        $settingpagekeys = ['general', 'payments', 'emails', 'license', 'integrations'];

        $sections = '';
        foreach ($groups as $grouplabel => $items) {
            $links = '';
            foreach ($items as [$key, $string, $component]) {
                if (in_array($key, $settingpagekeys, true)) {
                    $section = $component === 'local_learncommerce'
                        ? 'local_learncommerce_' . $key
                        : 'local_learncommerce_pro_' . $key;
                    $url = new \moodle_url('/admin/settings.php', ['section' => $section]);
                } else {
                    $url = new \moodle_url('/local/learncommerce_pro/admin/' . $key . '.php');
                }
                $class = 'lc-settings-navlink' . ($key === $active ? ' active' : '');
                $links .= \html_writer::link($url, get_string($string, $component), ['class' => $class]);
            }

            $sections .= \html_writer::div($grouplabel, 'lc-settings-grouplabel') .
                \html_writer::div($links, 'lc-settings-links');
        }

        $brand = \html_writer::div(
            \html_writer::div('LC', 'lc-settings-brandmark') .
            \html_writer::div(
                \html_writer::div(get_string('pluginname', 'local_learncommerce'), 'lc-settings-brandname') .
                \html_writer::div(get_string('settings_sidebar_tagline', 'local_learncommerce'), 'lc-settings-brandsub')
            ),
            'lc-settings-brandrow'
        );

        return \html_writer::div($brand . $sections, 'lc-settings-nav');
    }

    /**
     * Opens the sidebar layout for a custom-rendered admin page (an admin_externalpage like
     * the Pro management pages, not an admin_settingpage): a flex row with the sidebar and a
     * main content column. Call right after $OUTPUT->header(); pair with sidebar_page_end().
     *
     * @param string $active Section key of the current page, as render_settings_sidebar() uses it.
     * @return string HTML to echo.
     */
    public static function sidebar_page_start(string $active): string {
        return \html_writer::start_div('lc-settings-page') .
            self::render_settings_sidebar($active) .
            \html_writer::start_div('lc-settings-pagemain');
    }

    /**
     * Closes the layout opened by sidebar_page_start(). Call right before $OUTPUT->footer().
     *
     * @return string HTML to echo.
     */
    public static function sidebar_page_end(): string {
        return \html_writer::end_div() . \html_writer::end_div();
    }
}
