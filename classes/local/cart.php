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

namespace local_learncommerce\local;

use moodle_exception;

/**
 * Shopping cart.
 *
 * Signed-in users' carts are stored in the database so they follow the user across
 * devices; visitors' carts live in the session and move into the database as soon as
 * the visitor signs in or creates an account at checkout.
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
     * Empty the cart and forget any coupon.
     */
    public function clear(): void {
        global $DB, $SESSION;

        unset($SESSION->local_learncommerce_cart, $SESSION->local_learncommerce_coupon);

        if ($this->userid) {
            $DB->delete_records(self::TABLE, ['userid' => $this->userid]);
        }
    }

    /**
     * Remember a coupon code for this session's cart.
     *
     * @param string $code Empty to remove the coupon.
     */
    public function set_coupon_code(string $code): void {
        global $SESSION;

        $code = coupon::normalise_code($code);

        if ($code === '') {
            unset($SESSION->local_learncommerce_coupon);
        } else {
            $SESSION->local_learncommerce_coupon = $code;
        }
    }

    /**
     * The coupon code entered for this cart, or ''.
     *
     * @return string
     */
    public function get_coupon_code(): string {
        global $SESSION;

        return (string) ($SESSION->local_learncommerce_coupon ?? '');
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
     * Everything the cart and checkout pages show: lines, coupon and totals.
     *
     * Courses that stopped being for sale, or that the user gained access to in the
     * meantime, are taken out of the cart here and listed in 'removed'.
     *
     * @return array{lines: array, totals: array, coupon: ?\stdClass, couponerror: string, removed: string[],
     *               currency: string, tax: array}
     */
    public function get_summary(): array {
        $currency = store::get_active_currency();
        [$lines, $removed] = $this->get_lines($currency);
        [$coupon, $couponerror] = $this->resolve_coupon($lines);
        $tax = store::get_tax_settings_for($this->userid, $currency);

        return [
            'lines' => $lines,
            'totals' => pricing::calculate($lines, $coupon, $tax, $currency),
            'coupon' => $coupon,
            'couponerror' => $couponerror,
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
                'durationdays' => (int) $product->durationdays,
            ];
        }

        $hook = new \local_learncommerce\hook\cart_lines($lines, $this->userid, $currency);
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
     * The coupon applied to the cart, if its code is still valid for these lines.
     * An invalid code is cleared from the cart.
     *
     * @param array[] $lines
     * @return array{0: ?\stdClass, 1: string} The coupon, and why the code was rejected.
     */
    protected function resolve_coupon(array $lines): array {
        $coupon = null;
        $couponerror = '';
        $code = $this->get_coupon_code();

        if ($code !== '' && $lines) {
            try {
                $coupon = coupon::validate($code, array_column($lines, 'courseid'));
            } catch (moodle_exception $e) {
                $couponerror = $e->getMessage();
                $this->set_coupon_code('');
            }
        }

        return [$coupon, $couponerror];
    }
}
