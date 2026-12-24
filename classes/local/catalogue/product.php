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
 * Products: a course's price, sale and access settings in the store.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local\catalogue;

use local_learncommerce\local\hooks;
use local_learncommerce\local\store\store;

/**
 * Products: a course's price, sale and access settings in the store.
 */
class product {
    /** @var string Table name. */
    public const TABLE = 'local_learncommerce_product';

    /** @var int Hidden from the store. */
    public const STATUS_DRAFT = 0;

    /** @var int Listed in the store and purchasable. */
    public const STATUS_PUBLISHED = 1;

    /**
     * The product selling the given course, if any.
     *
     * @param int $courseid
     * @return \stdClass|null
     */
    public static function get_by_course(int $courseid): ?\stdClass {
        global $DB;

        return $DB->get_record(self::TABLE, ['courseid' => $courseid]) ?: null;
    }

    /**
     * Products for several courses at once, keyed by course id.
     *
     * @param int[] $courseids
     * @return \stdClass[]
     */
    public static function get_by_courses(array $courseids): array {
        global $DB;

        if (!$courseids) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal(array_values($courseids));
        $products = [];

        foreach ($DB->get_records_select(self::TABLE, "courseid $insql", $params) as $product) {
            $products[$product->courseid] = $product;
        }

        return $products;
    }

    /**
     * Create or update the product for a course.
     *
     * @param \stdClass $data Must have courseid; other fields as in the product table.
     * @return \stdClass The saved record.
     */
    public static function save(\stdClass $data): \stdClass {
        global $DB, $USER;

        $existing = self::get_by_course((int) $data->courseid);
        $saleprice = isset($data->saleprice) && $data->saleprice !== '' && $data->saleprice !== null
            ? max(0, (float) $data->saleprice)
            : null;

        $record = (object) [
            'courseid' => (int) $data->courseid,
            'status' => empty($data->status) ? self::STATUS_DRAFT : self::STATUS_PUBLISHED,
            'price' => max(0, (float) ($data->price ?? 0)),
            'saleprice' => $saleprice,
            'salestart' => (int) ($data->salestart ?? 0),
            'saleend' => (int) ($data->saleend ?? 0),
            'durationdays' => max(0, (int) ($data->durationdays ?? 0)),
            'usermodified' => $USER->id,
            'timemodified' => time(),
        ];

        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record(self::TABLE, $record);
        } else {
            $record->timecreated = $record->timemodified;
            $record->id = $DB->insert_record(self::TABLE, $record);
        }

        \local_learncommerce\event\product_updated::create([
            'objectid' => $record->id,
            'context' => \core\context\course::instance($record->courseid),
        ])->trigger();

        return $DB->get_record(self::TABLE, ['id' => $record->id]);
    }

    /**
     * Remove a course from the store. Past orders are kept.
     *
     * @param int $courseid
     */
    public static function delete(int $courseid): void {
        global $DB;

        $DB->delete_records(self::TABLE, ['courseid' => $courseid]);
        $DB->delete_records('local_learncommerce_cart', ['courseid' => $courseid]);

        // Add-ons forget what they keep for the course, such as wishlist entries.
        hooks::dispatch(new \local_learncommerce\hook\catalogue\product_deleted($courseid));
    }

    /**
     * Whether the sale price applies right now.
     *
     * @param \stdClass $product
     * @param int|null $now
     * @return bool
     */
    public static function is_on_sale(\stdClass $product, ?int $now = null): bool {
        $now = $now ?? time();

        if ($product->saleprice === null || $product->saleprice === '' || (float) $product->saleprice >= (float) $product->price) {
            return false;
        }

        if ($product->salestart && $product->salestart > $now) {
            return false;
        }

        return !$product->saleend || $product->saleend >= $now;
    }

    /**
     * The price a buyer pays right now.
     *
     * @param \stdClass $product
     * @param int|null $now
     * @param string|null $currency Defaults to the buyer's currency.
     * @return float
     */
    public static function get_price(\stdClass $product, ?int $now = null, ?string $currency = null): float {
        return self::resolve_price($product, $now, $currency)['price'];
    }

    /**
     * What the current buyer pays, and the regular price it compares with, in a currency.
     *
     * Add-ons can change both through the product_price hook. A price in a currency other
     * than the store's that no add-on could work out is converted from the store price.
     *
     * @param \stdClass $product
     * @param int|null $now
     * @param string|null $currency Defaults to the buyer's currency.
     * @return array{price: float, regularprice: float, currency: string, note: string}
     */
    public static function resolve_price(\stdClass $product, ?int $now = null, ?string $currency = null): array {
        global $USER;

        $now = $now ?? time();
        $storecurrency = store::get_currency();
        $currency = $currency ?? store::get_active_currency();
        $price = self::is_on_sale($product, $now) ? (float) $product->saleprice : (float) $product->price;
        $regularprice = (float) $product->price;
        $instore = $currency === $storecurrency;

        $hook = new \local_learncommerce\hook\pricing\product_price(
            $product,
            $currency,
            (isloggedin() && !isguestuser()) ? (int) $USER->id : 0,
            $now,
            $instore ? $price : null,
            $instore ? $regularprice : null
        );
        \core\di::get(\core\hook\manager::class)->dispatch($hook);

        $price = $hook->get_price() ?? store::convert($price, $storecurrency, $currency);
        $regularprice = $hook->get_regular_price() ?? store::convert($regularprice, $storecurrency, $currency);

        return [
            'price' => store::round($price, $currency),
            'regularprice' => store::round(max($price, $regularprice), $currency),
            'currency' => $currency,
            'note' => $hook->get_note(),
            'access' => $hook->get_access(),
        ];
    }

    /**
     * Why the user can't buy the course right now, or '' when they can.
     *
     * @param int $courseid
     * @param int $userid 0 for a visitor.
     * @return string
     */
    public static function check_purchase(int $courseid, int $userid): string {
        $hook = new \local_learncommerce\hook\checkout\purchase_check($courseid, $userid);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);

        return $hook->get_reason();
    }

    /**
     * Whether the product is listed and its course still exists and is visible.
     *
     * @param \stdClass|null $product
     * @return bool
     */
    public static function is_available(?\stdClass $product): bool {
        global $DB;

        if (!$product || (int) $product->status !== self::STATUS_PUBLISHED || $product->courseid == SITEID) {
            return false;
        }

        return $DB->record_exists('course', ['id' => $product->courseid, 'visible' => 1]);
    }

    /**
     * Price data for templates.
     *
     * @param \stdClass $product
     * @return array
     */
    public static function export_price(\stdClass $product): array {
        $resolved = self::resolve_price($product);
        $amount = $resolved['price'];
        $onsale = $amount < $resolved['regularprice'];

        return [
            'amount' => $amount,
            'currency' => $resolved['currency'],
            'isfree' => $amount <= 0,
            'onsale' => $onsale,
            'price' => $amount <= 0
                ? get_string('free', 'local_learncommerce')
                : store::format_price($amount, $resolved['currency']),
            'regularprice' => $onsale ? store::format_price($resolved['regularprice'], $resolved['currency']) : '',
            'saleends' => ($onsale && self::is_on_sale($product) && $product->saleend)
                ? userdate($product->saleend, get_string('strftimedatefullshort', 'langconfig'))
                : '',
            'access' => $resolved['access'] ?? self::describe_access((int) $product->durationdays),
            'note' => $resolved['note'],
        ];
    }

    /**
     * "Lifetime access" or "90 days access".
     *
     * @param int $durationdays
     * @return string
     */
    public static function describe_access(int $durationdays): string {
        return $durationdays > 0
            ? get_string('accessdays', 'local_learncommerce', $durationdays)
            : get_string('accesslifetime', 'local_learncommerce');
    }
}
