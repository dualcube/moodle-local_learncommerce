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
 * Page setup and shared template data for the storefront pages.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\store;

use local_learncommerce\local\order\cart;
use moodle_url;

/**
 * Page setup and shared template data for the storefront pages.
 */
class storefront {
    /**
     * Set up $PAGE for a storefront page.
     *
     * @param moodle_url $url
     * @param string $title Page title, before the store name.
     * @param string $navkey Key of the primary navigation link to highlight.
     */
    public static function setup_page(moodle_url $url, string $title, string $navkey = 'local_learncommerce_shop'): void {
        global $PAGE;

        $PAGE->set_context(\core\context\system::instance());
        $PAGE->set_url($url);
        $PAGE->set_pagelayout('standard');
        $PAGE->set_title($title . \moodle_page::TITLE_SEPARATOR . store::get_name());
        $PAGE->set_heading(store::get_name());
        $PAGE->set_primary_active_tab($navkey);
        $PAGE->add_body_class('local-learncommerce-page');
        $PAGE->navbar->add(get_string('shop', 'local_learncommerce'), new moodle_url('/local/learncommerce/index.php'));
    }

    /**
     * Data shared by every storefront template: the store bar, accent colour and sesskey.
     *
     * @param string $active Which store bar link is active: shop, cart, purchases or ''.
     * @param cart|null $cart Defaults to the current user's cart.
     * @return array
     */
    public static function base_context(string $active, ?cart $cart = null): array {
        $cart = $cart ?? cart::for_current_user();
        $logourl = store::get_logo_url();
        $loggedin = isloggedin() && !isguestuser();
        $purchasesurl = store::addon_url('purchases');
        $wishlisturl = store::addon_url('wishlist');

        return [
            'style' => store::get_style_attribute(),
            'sesskey' => sesskey(),
            'loggedin' => $loggedin,
            'haspurchases' => $purchasesurl !== null,
            'haswishlist' => $wishlisturl !== null,
            'header' => [
                'storename' => store::get_name(),
                'logourl' => $logourl ? $logourl->out(false) : '',
                'shopurl' => (new moodle_url('/local/learncommerce/index.php'))->out(false),
                'carturl' => (new moodle_url('/local/learncommerce/cart.php'))->out(false),
                'purchasesurl' => $purchasesurl ? $purchasesurl->out(false) : '',
                'haspurchases' => $purchasesurl !== null,
                'cartcount' => $cart->count(),
                'loggedin' => $loggedin,
                'isshop' => $active === 'shop',
                'iscart' => $active === 'cart',
                'ispurchases' => $active === 'purchases',
            ],
            'carturl' => (new moodle_url('/local/learncommerce/cart.php'))->out(false),
            'wishlisturl' => $wishlisturl ? $wishlisturl->out(false) : '',
        ];
    }

    /**
     * Extra HTML that add-ons put in a slot of a storefront page.
     *
     * @param string $page See \local_learncommerce\hook\storefront\storefront_html.
     * @param string $slot
     * @param array $params
     * @return string
     */
    public static function extra_html(string $page, string $slot, array $params = []): string {
        $hook = new \local_learncommerce\hook\storefront\storefront_html($page, $slot, $params);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);

        return $hook->get_html();
    }
}
