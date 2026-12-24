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
 * Shopping cart.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\order;

use local_learncommerce\local\catalogue\catalogue;
use local_learncommerce\local\catalogue\product;
use local_learncommerce\local\store\pricing;
use local_learncommerce\local\store\store;
use moodle_exception;
use moodle_url;

/**
 * Shopping cart.
 *
 * Signed-in users' carts are stored in the database so they follow the user across
 * devices; visitors' carts live in the session and move into the database as soon as
 * the visitor signs in or creates an account at checkout. export() turns get_summary()'s
 * raw totals into the display-ready data the cart and checkout page templates use.
 */
class cart {
    /** @var string Table name. */
    public const TABLE = 'local_learncommerce_cart';

    /** @var int Owner, or 0 for a visitor's session cart. */
    protected $userid;

    /**
     * Constructor.
     *
     * @param int $userid Owner, or 0 for a visitor's session cart.
     */
    public function __construct(int $userid) {
        $this->userid = $userid;
    }

    /**
     * The current user's cart, with any visitor items moved in after sign in.
     *
     * @return self
     */
    public static function for_current_user(): self {
        global $USER;

        $userid = (isloggedin() && !isguestuser()) ? (int) $USER->id : 0;
        $cart = new self($userid);

        if ($userid) {
            $cart->merge_session_items();
        }

        return $cart;
    }

    /**
     * Owner, or 0 for a visitor's session cart.
     *
     * @return int
     */
    public function get_userid(): int {
        return $this->userid;
    }

    /**
     * Course ids in the cart, oldest first.
     *
     * @return int[]
     */
    public function get_courseids(): array {
        global $DB, $SESSION;

        if (!$this->userid) {
            return array_values(array_map('intval', $SESSION->local_learncommerce_cart ?? []));
        }

        return array_map('intval', array_values(
            $DB->get_fieldset_select(self::TABLE, 'courseid', 'userid = ? ORDER BY timecreated, id', [$this->userid])
        ));
    }

    /**
     * Number of courses in the cart.
     *
     * @return int
     */
    public function count(): int {
        return count($this->get_courseids());
    }

    /**
     * Whether the course is in the cart.
     *
     * @param int $courseid
     * @return bool
     */
    public function contains(int $courseid): bool {
        return in_array($courseid, $this->get_courseids(), true);
    }

    /**
     * Add a course.
     *
     * @param int $courseid
     * @throws moodle_exception When the course isn't for sale or the user already has access.
     */
    public function add(int $courseid): void {
        global $DB, $SESSION;

        if (!product::is_available(product::get_by_course($courseid))) {
            throw new moodle_exception('errornotforsale', 'local_learncommerce');
        }

        if ($this->userid && enrolment::is_enrolled($courseid, $this->userid)) {
            throw new moodle_exception('erroralreadyenrolled', 'local_learncommerce');
        }

        $reason = product::check_purchase($courseid, $this->userid);

        if ($reason !== '') {
            throw new moodle_exception('errorcannotbuy', 'local_learncommerce', '', $reason);
        }

        if ($this->contains($courseid)) {
            return;
        }

        if (!$this->userid) {
            $SESSION->local_learncommerce_cart = array_merge($this->get_courseids(), [$courseid]);

            return;
        }

        $DB->insert_record(self::TABLE, (object) [
            'userid' => $this->userid,
            'courseid' => $courseid,
            'timecreated' => time(),
        ]);
    }

    /**
     * Remove a course.
     *
     * @param int $courseid
     */
    public function remove(int $courseid): void {
        global $DB, $SESSION;

        if (!$this->userid) {
            $SESSION->local_learncommerce_cart = array_values(array_diff($this->get_courseids(), [$courseid]));

            return;
        }

        $DB->delete_records(self::TABLE, ['userid' => $this->userid, 'courseid' => $courseid]);
    }

    /**
     * Empty the cart.
     */
    public function clear(): void {
        global $DB, $SESSION;

        unset($SESSION->local_learncommerce_cart);

        if ($this->userid) {
            $DB->delete_records(self::TABLE, ['userid' => $this->userid]);
        }
    }

    /**
     * Move a visitor's session cart into this user's stored cart.
     */
    protected function merge_session_items(): void {
        global $SESSION;

        $sessionitems = $SESSION->local_learncommerce_cart ?? [];

        if (!$sessionitems) {
            return;
        }

        unset($SESSION->local_learncommerce_cart);

        foreach ($sessionitems as $courseid) {
            try {
                $this->add((int) $courseid);
            } catch (moodle_exception $e) {
                // Already owned or no longer for sale since it was added: just drop it.
                debugging('Cart item ' . (int) $courseid . ' not merged: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }

    /**
     * Everything the cart and checkout pages show: lines and totals.
     *
     * Courses that stopped being for sale, or that the user gained access to in the
     * meantime, are taken out of the cart here and listed in 'removed'.
     *
     * @return array{lines: array, totals: array, removed: string[], currency: string, tax: array}
     */
    public function get_summary(): array {
        $currency = store::get_active_currency();
        [$lines, $removed] = $this->get_lines($currency);
        $tax = store::get_tax_settings_for($this->userid, $currency);

        return [
            'lines' => $lines,
            'totals' => pricing::calculate($lines, $tax, $currency),
            'removed' => $removed,
            'currency' => $currency,
            'tax' => $tax,
        ];
    }

    /**
     * The cart's purchasable lines. Courses that can no longer be bought are taken out.
     *
     * @param string $currency
     * @return array{0: array[], 1: string[]} The lines, and the names of the courses removed.
     */
    protected function get_lines(string $currency): array {
        global $DB;

        $courseids = $this->get_courseids();
        $products = product::get_by_courses($courseids);
        $courses = $courseids ? $DB->get_records_list('course', 'id', $courseids, '', 'id, fullname, shortname, visible') : [];

        $lines = [];
        $removed = [];

        foreach ($courseids as $courseid) {
            $product = $products[$courseid] ?? null;
            $course = $courses[$courseid] ?? null;

            if (!$course || !$this->can_buy($courseid, $product)) {
                if ($course) {
                    $removed[] = format_string($course->fullname);
                }
                $this->remove($courseid);
                continue;
            }

            $price = product::resolve_price($product, null, $currency);

            $lines[] = [
                'courseid' => $courseid,
                'productid' => (int) $product->id,
                'coursename' => format_string($course->fullname, true, ['context' => \core\context\course::instance($courseid)]),
                'price' => $price['price'],
                'regularprice' => $price['regularprice'],
                'note' => $price['note'] ?? '',
                'durationdays' => (int) $product->durationdays,
            ];
        }

        $hook = new \local_learncommerce\hook\checkout\cart_lines($lines, $this->userid, $currency);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);

        return [$hook->get_lines(), $removed];
    }

    /**
     * Whether the cart's user can still buy an existing course: it is for sale,
     * they don't already have access, and no purchase restriction blocks them.
     *
     * @param int $courseid
     * @param \stdClass|null $product
     * @return bool
     */
    protected function can_buy(int $courseid, ?\stdClass $product): bool {
        if (!product::is_available($product)) {
            return false;
        }

        if ($this->userid && enrolment::is_enrolled($courseid, $this->userid)) {
            return false;
        }

        return product::check_purchase($courseid, $this->userid) === '';
    }

    /**
     * Export a cart summary for the cart and checkout page templates.
     *
     * @param array $summary From get_summary().
     * @return array
     */
    public static function export(array $summary): array {
        global $DB;

        $totals = $summary['totals'];
        $currency = $summary['currency'];
        $courseids = array_column($totals['lines'], 'courseid');
        $courses = $courseids ? $DB->get_records_list('course', 'id', $courseids) : [];

        $lines = [];

        foreach ($totals['lines'] as $line) {
            $course = $courses[$line['courseid']];
            $onsale = $line['price'] < $line['regularprice'];

            $lines[] = [
                'courseid' => $line['courseid'],
                'name' => $line['coursename'],
                'url' => (new moodle_url('/local/learncommerce/product.php', ['id' => $line['courseid']]))->out(false),
                'cover' => catalogue::export_cover($course, $line['coursename']),
                'access' => product::describe_access((int) $line['durationdays']),
                'isfree' => $line['price'] <= 0,
                'price' => $line['price'] <= 0
                    ? get_string('free', 'local_learncommerce')
                    : store::format_price($line['price'], $currency),
                'regularprice' => $onsale ? store::format_price($line['regularprice'], $currency) : '',
                'discount' => $line['discount'] > 0 ? store::format_price($line['discount'], $currency) : '',
                'note' => $line['note'] ?? '',
            ];
        }

        $tax = $summary['tax'];

        return [
            'lines' => $lines,
            'haslines' => !empty($lines),
            'itemcount' => catalogue::count_label(count($lines), 'coursecount'),
            'totals' => [
                'subtotal' => store::format_price($totals['subtotal'], $currency),
                'hasdiscount' => $totals['discount'] > 0,
                'discount' => store::format_price($totals['discount'], $currency),
                'hastax' => $tax['enabled'] && $totals['taxrate'] > 0 && $totals['subtotal'] > 0,
                'taxlabel' => $tax['label'],
                'taxrate' => format_float($totals['taxrate'], -1),
                'taxinclusive' => $totals['taxinclusive'],
                'tax' => store::format_price($totals['tax'], $currency),
                'total' => store::format_price($totals['total'], $currency),
                'isfree' => $totals['total'] <= 0,
            ],
        ];
    }
}
