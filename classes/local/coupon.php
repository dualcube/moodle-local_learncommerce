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
 * Coupon storage and validation.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local;

use moodle_exception;

/**
 * Coupon storage and validation.
 */
class coupon {
    /** @var string Table name. */
    public const TABLE = 'local_learncommerce_coupon';

    /** @var string Percentage off. */
    public const TYPE_PERCENT = 'percent';

    /** @var string Fixed amount off, in the store currency. */
    public const TYPE_FIXED = 'fixed';

    /**
     * Codes are matched case-insensitively, so they are stored upper case.
     *
     * @param string $code
     * @return string
     */
    public static function normalise_code(string $code): string {
        return \core_text::strtoupper(trim($code));
    }

    /**
     * Find a coupon by code.
     *
     * @param string $code
     * @return \stdClass|null
     */
    public static function get_by_code(string $code): ?\stdClass {
        global $DB;

        $code = self::normalise_code($code);

        if ($code === '') {
            return null;
        }

        return $DB->get_record(self::TABLE, ['code' => $code]) ?: null;
    }

    /**
     * Check a code can be used for a cart holding the given courses.
     *
     * @param string $code
     * @param int[] $courseids Courses in the cart.
     * @param int|null $now Defaults to the current time.
     * @return \stdClass The coupon record.
     * @throws moodle_exception With a buyer-facing reason when the code can't be used.
     */
    public static function validate(string $code, array $courseids, ?int $now = null): \stdClass {
        $now = $now ?? time();
        $coupon = self::get_by_code($code);

        if (!$coupon || empty($coupon->enabled)) {
            throw new moodle_exception('couponnotfound', 'local_learncommerce');
        }

        self::check_usable($coupon, $now);

        if (!self::applies_to_any($coupon, $courseids)) {
            throw new moodle_exception('couponnotapplicable', 'local_learncommerce');
        }

        return $coupon;
    }

    /**
     * Check the coupon is within its dates and has uses left.
     *
     * @param \stdClass $coupon
     * @param int $now
     * @throws moodle_exception With a buyer-facing reason when the coupon can't be used now.
     */
    protected static function check_usable(\stdClass $coupon, int $now): void {
        if ($coupon->timestart && $coupon->timestart > $now) {
            throw new moodle_exception('couponnotstarted', 'local_learncommerce');
        }

        if ($coupon->timeend && $coupon->timeend < $now) {
            throw new moodle_exception('couponexpired', 'local_learncommerce');
        }

        if ($coupon->maxuses && $coupon->usedcount >= $coupon->maxuses) {
            throw new moodle_exception('couponusedup', 'local_learncommerce');
        }
    }

    /**
     * Whether the coupon discounts at least one of the given courses.
     *
     * @param \stdClass $coupon
     * @param int[] $courseids
     * @return bool
     */
    protected static function applies_to_any(\stdClass $coupon, array $courseids): bool {
        foreach ($courseids as $courseid) {
            if (self::applies_to($coupon, (int) $courseid)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the coupon discounts the given course.
     *
     * @param \stdClass $coupon
     * @param int $courseid
     * @return bool
     */
    public static function applies_to(\stdClass $coupon, int $courseid): bool {
        return empty($coupon->courseid) || (int) $coupon->courseid === $courseid;
    }

    /**
     * Short description of the discount, e.g. "20% off" or "$10.00 off".
     *
     * @param \stdClass $coupon
     * @param string|null $currency Defaults to the store currency.
     * @return string
     */
    public static function describe(\stdClass $coupon, ?string $currency = null): string {
        if ($coupon->discounttype === self::TYPE_PERCENT) {
            $amount = format_float((float) $coupon->amount, -1);
        } else {
            $currency = $currency ?? store::get_currency();
            $amount = store::format_price(store::convert((float) $coupon->amount, store::get_currency(), $currency), $currency);
        }

        return get_string('couponoff_' . $coupon->discounttype, 'local_learncommerce', $amount);
    }

    /**
     * Create or update a coupon.
     *
     * @param \stdClass $data Form data; with an id to update.
     * @return int Coupon id.
     */
    public static function save(\stdClass $data): int {
        global $DB, $USER;

        $record = (object) [
            'code' => self::normalise_code($data->code),
            'discounttype' => $data->discounttype === self::TYPE_FIXED ? self::TYPE_FIXED : self::TYPE_PERCENT,
            'amount' => max(0, (float) $data->amount),
            'courseid' => (int) ($data->courseid ?? 0),
            'maxuses' => max(0, (int) ($data->maxuses ?? 0)),
            'timestart' => (int) ($data->timestart ?? 0),
            'timeend' => (int) ($data->timeend ?? 0),
            'enabled' => empty($data->enabled) ? 0 : 1,
            'usermodified' => $USER->id,
            'timemodified' => time(),
        ];

        if ($record->discounttype === self::TYPE_PERCENT) {
            $record->amount = min(100, $record->amount);
        }

        if (!empty($data->id)) {
            $record->id = (int) $data->id;
            $DB->update_record(self::TABLE, $record);

            return $record->id;
        }

        $record->usedcount = 0;
        $record->timecreated = $record->timemodified;

        return $DB->insert_record(self::TABLE, $record);
    }

    /**
     * Delete a coupon. Orders keep their own copy of the code.
     *
     * @param int $id
     */
    public static function delete(int $id): void {
        global $DB;

        $DB->set_field('local_learncommerce_orders', 'couponid', null, ['couponid' => $id]);
        $DB->delete_records(self::TABLE, ['id' => $id]);
    }

    /**
     * Count one more completed order against the coupon's usage limit.
     *
     * @param int $id
     */
    public static function record_use(int $id): void {
        global $DB;

        $DB->execute('UPDATE {' . self::TABLE . '} SET usedcount = usedcount + 1 WHERE id = ?', [$id]);
    }
}
