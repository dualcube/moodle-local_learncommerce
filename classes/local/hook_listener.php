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
 * Listeners for core hooks, registered in db/hooks.php.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local;

use core\hook\navigation\primary_extend;
use core\hook\output\before_standard_top_of_body_html_generation;

/**
 * Listeners for core hooks, registered in db/hooks.php.
 */
class hook_listener {
    /**
     * Right after a fresh install, send the next admin who loads a page straight to the
     * setup wizard. This runs on every single request, so it must return immediately
     * once the one-time flag set by db/install.php is gone.
     *
     * Registered in db/hooks.php against \core\hook\after_config, which carries no
     * payload to act on, so the callback takes no parameter.
     */
    public static function after_config(): void {
        global $USER;

        self::redirect_enrolment_page();

        if (self::should_skip_setup_wizard_prompt()) {
            return;
        }

        if (empty($USER->id) || isguestuser()) {
            return;
        }

        // Avoid redirecting away from the plugin's own pages.
        if (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/local/learncommerce/') !== false) {
            return;
        }

        if (!has_capability('moodle/site:config', \core\context\system::instance())) {
            return;
        }

        unset_config('promptsetupwizard', 'local_learncommerce');
        redirect(new \moodle_url('/local/learncommerce/setup_wizard.php'));
    }

    /**
     * Sends a GET of enrol/index.php for a store course to its product page (see buy_path).
     */
    private static function redirect_enrolment_page(): void {
        global $CFG, $USER;
        if (
            self::is_non_interactive_request() || !empty($CFG->upgraderunning)
            || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET'
            || !str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', '/enrol/index.php')
            || !get_config('local_learncommerce', 'version')
        ) {
            return;
        }
        $url = buy_path::product_url_for(optional_param('id', 0, PARAM_INT), (int) ($USER->id ?? 0));
        if ($url) {
            redirect($url);
        }
    }

    /**
     * Whether after_config() should bail out before touching the database or redirecting.
     *
     * @return bool
     */
    private static function should_skip_setup_wizard_prompt(): bool {
        global $CFG;

        // Hooks give no guard against running before the DB is ready.
        if (self::is_non_interactive_request()) {
            return true;
        }

        if (empty(get_config('local_learncommerce', 'promptsetupwizard'))) {
            return true;
        }

        // Don't jump in mid-upgrade; wait until the whole site (all plugins) is up to date.
        return !empty($CFG->upgraderunning) || moodle_needs_upgrading();
    }

    /**
     * Whether the current request is a context this hook should never act in
     * (CLI, AJAX, a web service call, mid-install, or a test/cookieless run).
     *
     * @return bool
     */
    private static function is_non_interactive_request(): bool {
        return CLI_SCRIPT || AJAX_SCRIPT || WS_SERVER || during_initial_install()
            || (defined('PHPUNIT_TEST') && PHPUNIT_TEST)
            || (defined('NO_MOODLE_COOKIES') && NO_MOODLE_COOKIES);
    }

    /**
     * Reminder banner shown to admins on Site administration pages until the
     * LearnCommerce setup wizard has been completed, so a fresh install doesn't go unnoticed.
     *
     * @param before_standard_top_of_body_html_generation $hook
     */
    public static function before_standard_top_of_body_html(before_standard_top_of_body_html_generation $hook): void {
        global $PAGE;

        if ($PAGE->pagelayout !== 'admin') {
            return;
        }

        if (!has_capability('moodle/site:config', \core\context\system::instance())) {
            return;
        }

        if ((string) get_config('local_learncommerce', 'setup_progress') === 'summary') {
            return;
        }

        $wizardurl = new \moodle_url('/local/learncommerce/setup_wizard.php');

        if ($PAGE->url->compare($wizardurl, URL_MATCH_BASE)) {
            return;
        }

        $link = \html_writer::link($wizardurl, get_string('runsetupwizard', 'local_learncommerce'), ['class' => 'alert-link']);

        // A page notification: themes show it inside the page, not above a fixed header.
        \core\notification::info(get_string('setupwizard_reminder', 'local_learncommerce', $link));
    }

    /**
     * Add the "Shop" link to the primary navigation.
     *
     * @param primary_extend $hook
     */
    public static function primary_extend(primary_extend $hook): void {
        global $CFG;

        if (during_initial_install() || !get_config('local_learncommerce', 'version')) {
            return;
        }

        if (!store::config('showinnav', 1) || (!empty($CFG->forcelogin) && !isloggedin())) {
            return;
        }

        $hook->get_primaryview()->add(
            get_string('shop', 'local_learncommerce'),
            new \moodle_url('/local/learncommerce/index.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'local_learncommerce_shop'
        );

        if (has_capability('local/learncommerce:manageproducts', \core\context\system::instance())) {
            $hook->get_primaryview()->add(
                get_string('products', 'local_learncommerce'),
                new \moodle_url('/local/learncommerce/admin/products.php'),
                \navigation_node::TYPE_CUSTOM,
                null,
                'local_learncommerce_products'
            );
        }
    }
}
