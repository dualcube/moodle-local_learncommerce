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
 * One-click import of courses and prices from core "Enrolment on payment".
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local;

/**
 * One-click import of courses and prices from core "Enrolment on payment".
 */
class importer {
    /**
     * Enabled "Enrolment on payment" instances, one per course (the cheapest when a
     * course has several), with whether the course is already in the store.
     *
     * @return \stdClass[] Keyed by course id.
     */
    public static function get_candidates(): array {
        global $DB;

        $sql = "SELECT e.id, e.courseid, e.cost, e.currency, e.enrolperiod, e.status, c.fullname,
                       p.id AS productid
                  FROM {enrol} e
                  JOIN {course} c ON c.id = e.courseid
             LEFT JOIN {local_learncommerce_product} p ON p.courseid = e.courseid
                 WHERE e.enrol = :enrol AND e.status = :enabled AND e.courseid <> :siteid
              ORDER BY c.fullname, e.id";

        $candidates = [];
        $records = $DB->get_records_sql($sql, ['enrol' => 'fee', 'enabled' => ENROL_INSTANCE_ENABLED, 'siteid' => SITEID]);

        foreach ($records as $record) {
            $existing = $candidates[$record->courseid] ?? null;

            if (!$existing || (float) $record->cost < (float) $existing->cost) {
                $candidates[$record->courseid] = $record;
            }
        }

        return $candidates;
    }

    /**
     * Create store products from the candidates.
     *
     * @param bool $overwrite Update the price of courses already in the store.
     * @param bool $disablefee Disable the imported "Enrolment on payment" instances, so
     *                         buyers only see the store's checkout.
     * @return array{created: int, updated: int, skipped: int, currency: int}
     */
    public static function import(bool $overwrite, bool $disablefee): array {
        global $DB;

        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'currency' => 0];
        $storecurrency = store::get_currency();
        $feeplugin = enrol_get_plugin('fee');

        foreach (self::get_candidates() as $candidate) {
            if ($candidate->currency !== $storecurrency) {
                // Converting prices is guesswork; leave these for the admin to price by hand.
                $result['currency']++;
                continue;
            }

            if ($candidate->productid && !$overwrite) {
                $result['skipped']++;
                continue;
            }

            $existing = product::get_by_course((int) $candidate->courseid);

            product::save((object) [
                'courseid' => $candidate->courseid,
                'status' => product::STATUS_PUBLISHED,
                'price' => (float) $candidate->cost,
                'saleprice' => $existing->saleprice ?? null,
                'salestart' => $existing->salestart ?? 0,
                'saleend' => $existing->saleend ?? 0,
                'durationdays' => $candidate->enrolperiod ? (int) ceil($candidate->enrolperiod / DAYSECS) : 0,
            ]);

            $result[$existing ? 'updated' : 'created']++;

            if ($disablefee && $feeplugin) {
                $feeplugin->update_status($DB->get_record('enrol', ['id' => $candidate->id]), ENROL_INSTANCE_DISABLED);
            }
        }

        return $result;
    }
}
