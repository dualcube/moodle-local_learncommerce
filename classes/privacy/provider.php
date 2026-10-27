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
 * Privacy Subsystem implementation for local_learncommerce.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\privacy;

use core\context\system as context_system;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_learncommerce\local\order_manager;

/**
 * Privacy Subsystem implementation for local_learncommerce.
 *
 * Orders, carts and wishlists are all stored against the system context. Deleting a
 * user's data removes their cart and wishlist outright, but only unlinks their orders
 * from them (the order amounts stay for the store's accounting, with no buyer attached).
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string[] Tables whose usermodified column records who last changed a row, keyed by export folder string. */
    protected const MODIFIER_TABLES = [
        'orders' => 'local_learncommerce_orders',
        'products' => 'local_learncommerce_product',
        'coupons' => 'local_learncommerce_coupon',
    ];

    /**
     * Returns meta data about this plugin.
     *
     * @param collection $collection The initialised collection to add items to.
     * @return collection A listing of user data stored through this plugin.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_learncommerce_orders', [
            'userid' => 'privacy:metadata:orders:userid',
            'status' => 'privacy:metadata:orders:status',
            'paymentmethod' => 'privacy:metadata:orders:paymentmethod',
            'currency' => 'privacy:metadata:orders:currency',
            'total' => 'privacy:metadata:orders:total',
            'couponcode' => 'privacy:metadata:orders:couponcode',
            'timecreated' => 'privacy:metadata:orders:timecreated',
            'timepaid' => 'privacy:metadata:orders:timepaid',
            'notes' => 'privacy:metadata:orders:notes',
            'usermodified' => 'privacy:metadata:orders:usermodified',
        ], 'privacy:metadata:orders');

        $collection->add_database_table('local_learncommerce_item', [
            'courseid' => 'privacy:metadata:item:courseid',
            'total' => 'privacy:metadata:item:total',
            'timestart' => 'privacy:metadata:item:timestart',
            'timeend' => 'privacy:metadata:item:timeend',
        ], 'privacy:metadata:item');

        $collection->add_database_table('local_learncommerce_cart', [
            'userid' => 'privacy:metadata:cart:userid',
            'courseid' => 'privacy:metadata:cart:courseid',
            'timecreated' => 'privacy:metadata:cart:timecreated',
        ], 'privacy:metadata:cart');

        $collection->add_database_table('local_learncommerce_wishlist', [
            'userid' => 'privacy:metadata:wishlist:userid',
            'courseid' => 'privacy:metadata:wishlist:courseid',
            'timecreated' => 'privacy:metadata:wishlist:timecreated',
        ], 'privacy:metadata:wishlist');

        $collection->add_database_table('local_learncommerce_product', [
            'usermodified' => 'privacy:metadata:product:usermodified',
        ], 'privacy:metadata:product');

        $collection->add_database_table('local_learncommerce_coupon', [
            'usermodified' => 'privacy:metadata:coupon:usermodified',
        ], 'privacy:metadata:coupon');

        $collection->add_subsystem_link('core_payment', [], 'privacy:metadata:core_payment');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid The user to search.
     * @return contextlist The contextlist containing the list of contexts used in this plugin.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        if (self::user_has_data($userid)) {
            $contextlist->add_system_context();
        }

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist containing the list of users who have data in this context/plugin combination.
     */
    public static function get_users_in_context(userlist $userlist): void {
        if (!$userlist->get_context() instanceof context_system) {
            return;
        }

        foreach (['local_learncommerce_orders', 'local_learncommerce_cart', 'local_learncommerce_wishlist'] as $table) {
            $userlist->add_from_sql('userid', "SELECT userid FROM {{$table}} WHERE userid > 0", []);
        }

        foreach (self::MODIFIER_TABLES as $table) {
            $userlist->add_from_sql('usermodified', "SELECT usermodified FROM {{$table}} WHERE usermodified > 0", []);
        }
    }

    /**
     * Export all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts to export information for.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        if (!self::includes_system_context($contextlist)) {
            return;
        }

        $userid = (int) $contextlist->get_user()->id;
        $context = context_system::instance();
        $component = get_string('pluginname', 'local_learncommerce');

        $orders = self::export_orders($userid);

        if ($orders) {
            writer::with_context($context)->export_data(
                [$component, get_string('orders', 'local_learncommerce')],
                (object) ['orders' => $orders]
            );
        }

        self::export_course_lists($userid, $context, $component);
        self::export_modified_records($userid, $context, $component);
    }

    /**
     * The user's orders and their items, for export.
     *
     * @param int $userid
     * @return array[]
     */
    protected static function export_orders(int $userid): array {
        $orders = [];

        foreach (order_manager::get_user_orders($userid) as $order) {
            $items = [];

            foreach (order_manager::get_items($order->id) as $item) {
                $items[] = [
                    'course' => format_string($item->coursename),
                    'price' => $item->price,
                    'discount' => $item->discount,
                    'total' => $item->total,
                    'accessstart' => $item->timestart ? transform::datetime($item->timestart) : '',
                    'accessend' => $item->timeend ? transform::datetime($item->timeend) : '',
                ];
            }

            $orders[] = [
                'reference' => order_manager::reference($order),
                'status' => order_manager::get_status_label($order->status),
                'paymentmethod' => order_manager::get_method_label($order->paymentmethod),
                'currency' => $order->currency,
                'subtotal' => $order->subtotal,
                'discount' => $order->discount,
                'tax' => $order->tax,
                'total' => $order->total,
                'couponcode' => $order->couponcode,
                'notes' => $order->notes ?? '',
                'timecreated' => transform::datetime($order->timecreated),
                'timepaid' => $order->timepaid ? transform::datetime($order->timepaid) : '',
                'items' => $items,
            ];
        }

        return $orders;
    }

    /**
     * Export the user's cart and wishlist.
     *
     * @param int $userid
     * @param context_system $context
     * @param string $component Translated plugin name, the top of the export path.
     */
    protected static function export_course_lists(int $userid, context_system $context, string $component): void {
        global $DB;

        foreach (['cart' => 'local_learncommerce_cart', 'wishlist' => 'local_learncommerce_wishlist'] as $name => $table) {
            $records = $DB->get_records_sql(
                "SELECT t.id, t.courseid, t.timecreated, c.fullname
                   FROM {{$table}} t
              LEFT JOIN {course} c ON c.id = t.courseid
                  WHERE t.userid = ?",
                [$userid]
            );

            if (!$records) {
                continue;
            }

            $courses = [];

            foreach ($records as $record) {
                $courses[] = [
                    'course' => format_string($record->fullname ?? (string) $record->courseid),
                    'timeadded' => transform::datetime($record->timecreated),
                ];
            }

            writer::with_context($context)->export_data(
                [$component, get_string($name, 'local_learncommerce')],
                (object) ['courses' => $courses]
            );
        }
    }

    /**
     * Export the orders, products and coupons the user was the last to change.
     *
     * @param int $userid
     * @param context_system $context
     * @param string $component Translated plugin name, the top of the export path.
     */
    protected static function export_modified_records(int $userid, context_system $context, string $component): void {
        global $DB;

        foreach (self::MODIFIER_TABLES as $name => $table) {
            $records = $DB->get_records($table, ['usermodified' => $userid], 'id', 'id, timemodified');

            if (!$records) {
                continue;
            }

            $rows = [];

            foreach ($records as $record) {
                $rows[] = ['id' => $record->id, 'timemodified' => transform::datetime($record->timemodified)];
            }

            $path = [
                $component,
                get_string('privacy:modifiedrecords', 'local_learncommerce'),
                get_string($name, 'local_learncommerce'),
            ];
            writer::with_context($context)->export_data($path, (object) ['records' => $rows]);
        }
    }

    /**
     * Delete all user data which matches the specified context.
     *
     * @param \context $context A user context.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if (!$context instanceof context_system) {
            return;
        }

        $DB->delete_records('local_learncommerce_cart');
        $DB->delete_records('local_learncommerce_wishlist');
        $DB->set_field_select('local_learncommerce_orders', 'notes', null, 'userid > 0');
        $DB->set_field_select('local_learncommerce_orders', 'userid', 0, 'userid > 0');

        foreach (self::MODIFIER_TABLES as $table) {
            $DB->set_field_select($table, 'usermodified', 0, 'usermodified > 0');
        }
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist The approved context and user information to delete information for.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if (!$userlist->get_context() instanceof context_system) {
            return;
        }

        foreach ($userlist->get_userids() as $userid) {
            self::delete_user((int) $userid);
        }
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts and user information to delete information for.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        if (self::includes_system_context($contextlist)) {
            self::delete_user((int) $contextlist->get_user()->id);
        }
    }

    /**
     * Remove one user's cart and wishlist, unlink their orders and clear the orders'
     * notes (which may name them), and forget them as the last editor of any record.
     *
     * @param int $userid
     */
    protected static function delete_user(int $userid): void {
        global $DB;

        $DB->delete_records('local_learncommerce_cart', ['userid' => $userid]);
        $DB->delete_records('local_learncommerce_wishlist', ['userid' => $userid]);
        $DB->set_field('local_learncommerce_orders', 'notes', null, ['userid' => $userid]);
        $DB->set_field('local_learncommerce_orders', 'userid', 0, ['userid' => $userid]);

        foreach (self::MODIFIER_TABLES as $table) {
            $DB->set_field($table, 'usermodified', 0, ['usermodified' => $userid]);
        }
    }

    /**
     * Whether the user has any rows in this plugin's tables.
     *
     * @param int $userid
     * @return bool
     */
    protected static function user_has_data(int $userid): bool {
        global $DB;

        foreach (['local_learncommerce_orders', 'local_learncommerce_cart', 'local_learncommerce_wishlist'] as $table) {
            if ($DB->record_exists($table, ['userid' => $userid])) {
                return true;
            }
        }

        foreach (self::MODIFIER_TABLES as $table) {
            if ($DB->record_exists($table, ['usermodified' => $userid])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the approved contexts include the system context, where all this plugin's data lives.
     *
     * @param approved_contextlist $contextlist
     * @return bool
     */
    protected static function includes_system_context(approved_contextlist $contextlist): bool {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_system) {
                return true;
            }
        }

        return false;
    }
}
