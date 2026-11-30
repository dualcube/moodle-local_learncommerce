# Order Lifecycle

From a course in the cart to a buyer enrolled in it, and what happens afterwards: cancellation, refunds, access changes and the scheduled tasks.

Classes: `local\cart`, `local\checkout`, `local\order_manager`, `local\enrolment`, `local\notifier`, `payment\service_provider`, `task\cancel_stale_orders`, `task\send_expiry_reminders`.

## 1. States

```
                 place_order()
cart ──────────────────────────────┐
                                   ▼
         ┌────────────── pending (online) ──── cancel / cron ──► cancelled
         │                   │
         │            deliver_order()
         │                   ▼
free ────┼──────────────► completed ──── mark_refunded() ──► refunded
         │                   ▲
         │            complete_order() ("Approve payment")
         │                   │
         └────────────── onhold (offline) ──── cancel ────────► cancelled
```

| Status | Set by | Access granted |
|---|---|---|
| `pending` | `checkout::place_order()` for `online` | No |
| `onhold` | `checkout::place_order()` for `offline` | No |
| `completed` | `order_manager::complete_order()` | Yes, per item |
| `cancelled` | `order_manager::cancel_order()` (admin or task) | No |
| `refunded` | `order_manager::mark_refunded()` | Optionally revoked |

Only `pending` and `onhold` can be completed or cancelled; only `completed` can be refunded. The methods return `false` instead of throwing when the order is in another state, so a retried callback is harmless.

## 2. The cart

- `cart::for_current_user()` returns the signed-in user's cart, after moving any visitor items from `$SESSION->local_learncommerce_cart` into it. Items that can no longer be bought are dropped with a developer debug message.
- `cart::add()` throws `moodle_exception` when the course isn't for sale (`errornotforsale`), the user already has access (`erroralreadyenrolled`) or a `purchase_check` listener blocks it (`errorcannotbuy`, with the listener's reason).
- `cart::get_summary()` prices every line, **removes** lines that stopped being buyable (returned in `removed`), dispatches `cart_lines` (a listener such as Pro's coupon logic can set a per-line discount here) and calls `pricing::calculate()`. Cart and checkout pages both use it, so they always agree. The free plugin stores no coupon code of its own — there is nothing here to validate or clear.

## 3. Placing the order

`checkout::place_order(cart $cart, string $method): stdClass`

1. Requires a signed-in cart owner (`errorloginrequired`) and at least one line (`errorcartempty`).
2. Resolves the method: a total of 0 is always `free`; otherwise the requested method must be available (`online` needs `store::has_online_payments($currency)`, `offline` needs `store::offline_enabled()`), or it throws `errormethodunavailable`.
3. Inserts the order and one item per line in a delegated transaction, with copies of the course name, prices, discount, tax rate and currency.
4. Clears the cart, and triggers `order_created`.
5. `free` orders are completed immediately. `offline` orders send `order_placed` to the buyer and `order_awaiting_approval` to everyone with `moodle/site:config` (the free plugin no longer has a `manageorders` capability of its own — that moved to LearnCommerce Pro along with the screen that actually approves the order).

## 4. Online payment

Payment uses Moodle's payment subsystem with component `local_learncommerce`, payment area `order` (`store::PAYMENT_AREA`) and the order id as item id. The order page renders the core `core_payment/gateways_modal` button.

| Callback | Behaviour |
|---|---|
| `get_payable()` | The order's total and currency, and `store::get_payment_account_id($currency)` (which dispatches `payment_account`). Throws `errororder` for an unknown order or area. |
| `get_success_url()` | `order.php?id=…&paid=1`; for an unknown area, falls back to `/local/learncommerce/purchases.php` — **note:** that page no longer exists in the free plugin (purchases moved to LearnCommerce Pro's `purchases.php`); this fallback path is effectively dead code left over from the move and should be fixed to point at Pro's page (gated on `store::pro_installed()`) or to `index.php` |
| `deliver_order()` | Checks the area and that the payer is the order's buyer, reads the gateway name from `payments`, calls `complete_order()`. Returns `true` when the order is completed, including when an earlier retry already completed it. Exceptions are caught and reported with `debugging()` so the gateway gets `false`, not a crash. |

## 5. Completing an order

`order_manager::complete_order(stdClass $order, int $paymentid = 0, string $gateway = ''): bool`

1. Starts a delegated transaction and re-reads the order row (so two concurrent callbacks can't both complete it).
2. Returns `false` unless the status is `pending` or `onhold`.
3. Sets `completed`, `timepaid`, `paymentid`, `gateway`. The free plugin keeps no coupon-usage count of its own; if Pro's coupon class tracks usage, it does so on its own data, not through this method.
4. Calls `grant_access()` for each item:
   - skips items whose buyer or course no longer exists;
   - dispatches `before_access_granted`; a listener that calls `skip()` takes over delivery of that item (Pro uses this for gifts, programs and units);
   - otherwise `enrolment::enrol()` and stores `enrolled`, `timestart`, `timeend`.
5. Commits with `notifier::commit($transaction)`.
6. Triggers `order_paid`, sends the order-paid email (linking to a PDF receipt only when `store::pro_installed()` is true), and sends an access message per enrolled item.

### Why `notifier::commit()`

Enrolling a user can queue a course welcome message. Inside a transaction Moodle buffers messages and sends them when the transaction commits; if a message processor fails, `allow_commit()` throws `moodle_exception('Message was not sent')` **after the data is already committed**. `notifier::commit()` rethrows database errors but turns message failures into a `DEBUG_DEVELOPER` debugging message, so a broken mail server never shows an error page for a payment that succeeded. `notifier::send()` does the same for each message the store sends itself.

## 6. Enrolment

`enrolment` always uses the course's **manual** enrolment instance:

- `get_manual_instance()` finds the first manual instance, or adds the default one if the course has none. Manual enrolment is installed on every site, supports an end date per user enrolment, and appears in the course's Participants page.
- `enrol($courseid, $userid, $durationdays)` enrols with the instance's role (or the first `student` archetype role), `timestart` now and `timeend` now + days (0 for lifetime). It then sets the user enrolment active explicitly, because `enrol_user()` leaves an existing suspended enrolment's status alone.
- `unenrol()` removes the user from the manual instance only. Enrolments by other methods are untouched.
- `is_enrolled()` checks access by any method; the cart uses it to stop buyers buying what they already have.
- `can_grant_access()` powers the admin warning when manual enrolment is disabled site-wide or in the course.

## 7. Cancel, refund and manual access

| Method | Allowed from | Effects |
|---|---|---|
| `cancel_order($order, $notes)` | `pending`, `onhold` | Status `cancelled`, notes appended, event `order_cancelled` |
| `mark_refunded($order, $revokeaccess, $notes)` | `completed` | Optionally `revoke_access()` for every enrolled item; status `refunded`; event `order_refunded` with `other.revokeaccess` |
| `grant_access($order, $item)` | Admin action on completed orders | Enrols again for the item's duration from now |
| `revoke_access($order, $item)` | Admin action on completed orders | Unenrols from the manual instance, `enrolled = 0` |

All four methods are core `order_manager` API, used directly by the automatic flows above (`task\cancel_stale_orders` calls `cancel_order()`) and, for the admin-initiated cases, by LearnCommerce Pro's `admin/order.php`/`admin/orders.php` — the free plugin has no admin screen of its own that calls `cancel_order()`, `mark_refunded()`, `grant_access()` or `revoke_access()` by hand; without Pro installed those actions are simply unreachable, not broken.

The free plugin never contacts a gateway to refund; Pro's `refunds` class does that and then calls `mark_refunded()`.

## 8. Scheduled tasks

| Task | Schedule | Does |
|---|---|---|
| `task\cancel_stale_orders` | Daily, 03:xx | Cancels `pending` **online** orders older than `pendingorderdays` (default 7; 0 disables). `onhold` orders are never touched. |
| `task\send_expiry_reminders` | Daily, 06:xx | For items with `enrolled = 1`, `expirynotified = 0` and `timeend` within the next `expiryreminderdays` (default 7; 0 disables), sends the reminder and sets `expirynotified`. |

`xx` is a random minute chosen at install (`'minute' => 'R'`).

## 9. Messages

All sent through `message_send()` with `local_learncommerce` providers (see [SETTINGS-SYSTEM](SETTINGS-SYSTEM.md#5-message-providers)). Buyer messages are built by `notifier::render_template()` from the editable `email_<template>_subject` and `_body` settings, falling back to language strings. Placeholders are listed in `notifier::PLACEHOLDERS`; values are escaped except the ones that are HTML by design (`{orderitems}`, `{paymentinstructions}`). The `orderawaitingapproval` provider is capability-gated on `moodle/site:config`, not a plugin-specific capability.
