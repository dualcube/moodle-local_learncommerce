# Privacy

How `classes/privacy/provider.php` implements Moodle's Privacy API, and what that means for code that stores personal data.

The provider implements `\core_privacy\local\metadata\provider`, `\core_privacy\local\request\plugin\provider` and `\core_privacy\local\request\core_userlist_provider`.

## 1. What is stored

Everything is stored against the **system context**.

| Table | Personal data | Why |
|---|---|---|
| `local_learncommerce_orders` | `userid`, amounts, payment method, gateway, payment id, `notes`, times | The order record and the store's accounting |
| `local_learncommerce_item` | Courses bought and access dates (through the order's `userid`) | What the buyer bought and until when |
| `local_learncommerce_cart` | `userid`, courses | The buyer's cart |
| `local_learncommerce_orders`, `_product` | `usermodified` | Which staff member last changed the record |

There is no `local_learncommerce_wishlist` or `local_learncommerce_coupon` table in the free plugin — both moved to LearnCommerce Pro along with the wishlist and coupon features, and Pro has its own privacy provider for its own tables.

Declared subsystem links: `core_payment` (payments made for orders) and `core_message` (store messages). Enrolments are created through the manual enrolment plugin and are covered by its own provider.

## 2. Export

`export_user_data()` writes, under **LearnCommerce** in the system context:

| Path | Contents |
|---|---|
| `LearnCommerce / Orders` | Every order of the user with its items, amounts, status, dates and notes |
| `LearnCommerce / Cart` | The courses in the user's cart |
| `LearnCommerce / Records last changed by you` | Orders and products where the user is `usermodified` |

## 3. Deletion

Deleting a user's data **keeps the orders for the store's accounting, with no person attached**:

| Data | On delete |
|---|---|
| Cart | Rows deleted |
| Orders | `userid` set to 0, `notes` cleared; amounts, items and dates kept |
| `usermodified` on orders, products | Set to 0 |

`delete_data_for_all_users_in_context()` does the same for every user at once. Code that reads orders must therefore handle `userid = 0`: `order_manager::grant_access()` skips such orders, the order page shows "deleted user", and events pass no `relateduserid`.

## 4. Adding personal data

When you add a column or table that holds user data:

1. Declare it in `get_metadata()` with a `privacy:metadata:…` string for the table and each field.
2. Include it in `user_has_data()` and `get_users_in_context()`.
3. Export it in `export_user_data()`.
4. Delete or unlink it in all three delete methods.
5. Extend `tests/privacy/provider_test.php`, which covers export and delete for one user, and delete for a list of users.

LearnCommerce Pro has its own provider for its own tables; see the Pro developer docs.
