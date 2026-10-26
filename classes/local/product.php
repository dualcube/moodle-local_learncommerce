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

namespace local_learncommerce\local;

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
        $DB->delete_records('local_learncommerce_wishlist', ['courseid' => $courseid]);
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
     * @return float
     */
    public static function get_price(\stdClass $product, ?int $now = null): float {
        $price = self::is_on_sale($product, $now) ? (float) $product->saleprice : (float) $product->price;

        return store::round($price);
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
        $onsale = self::is_on_sale($product);
        $amount = self::get_price($product);

        return [
            'amount' => $amount,
            'isfree' => $amount <= 0,
            'onsale' => $onsale,
            'price' => $amount <= 0 ? get_string('free', 'local_learncommerce') : store::format_price($amount),
            'regularprice' => $onsale ? store::format_price((float) $product->price) : '',
            'saleends' => ($onsale && $product->saleend)
                ? userdate($product->saleend, get_string('strftimedatefullshort', 'langconfig'))
                : '',
            'access' => self::describe_access((int) $product->durationdays),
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
