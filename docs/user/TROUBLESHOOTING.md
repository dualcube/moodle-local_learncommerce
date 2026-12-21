# Troubleshooting and FAQ

Find what is going wrong, then follow the steps. Each answer points to the guide with more detail.

**Jump to**

- [A course is not in the shop](#a-course-is-not-in-the-shop)
- [Pay online is not offered at checkout](#pay-online-is-not-offered-at-checkout)
- [A buyer paid but is not enrolled](#a-buyer-paid-but-is-not-enrolled)
- [The order is stuck on Pending](#the-order-is-stuck-on-pending)
- ["Message was not sent" when approving an order](#message-was-not-sent-when-approving-an-order)
- [Emails are not arriving](#emails-are-not-arriving)
- [Visitors can't create an account at checkout](#visitors-cant-create-an-account-at-checkout)
- [The Shop or Products link is missing](#the-shop-or-products-link-is-missing)
- [Expiry reminders or order clean-up don't run](#expiry-reminders-or-order-clean-up-dont-run)
- [Coupons, tax and reports (LearnCommerce Pro)](#coupons-tax-and-reports-learncommerce-pro)
- [Remove LearnCommerce](#remove-learncommerce)

## A course is not in the shop

Check all three:

1. The course has a product: **Products** (next to **Shop** in the main menu), filter **In store**.
2. The product is **published**: **Show in store** is ticked.
3. The **course** is visible to students (course settings → Course visibility: Show).

Buyers who already have access see **Go to course** instead of a price, which is expected.

## Pay online is not offered at checkout

Online payment is only offered when all of these are true:

1. A **payment account** is chosen in **LearnCommerce → Checkout and payments**.
2. That account is **enabled** and not archived (**Site administration → General → Payments → Payment accounts**).
3. At least one **gateway** in that account is configured and enabled.
4. That gateway **supports the store currency**. For example, a gateway that only takes USD can't take a store priced in EUR.

The setup wizard's **Summary** step checks this for you. See [PAYMENTS](PAYMENTS.md#set-up-online-payments).

## A buyer paid but is not enrolled

1. Open the order (from its own order page, or from **LearnCommerce Pro → Orders** if Pro is installed).
   - **Completed**, but a course line shows the buyer is not enrolled: with Pro, click **Grant access** on that line; without Pro, enrol them from the course's **Participants** page.
   - **Pending**: the gateway never confirmed the payment to Moodle. Check the payment in the gateway's dashboard, and the gateway's settings in the payment account (live or test mode, credentials, webhooks).
2. Check **Manual enrolments**: it must be enabled site-wide (**Site administration → Plugins → Enrolments → Manage enrol plugins**) and not disabled in the course (**Course → Participants → Enrolment methods**). The product form warns you when it isn't.

Online orders can't be approved by hand. If a Pending online order really was paid, enrol the buyer from the course's **Participants** page, then cancel the pending order (requires LearnCommerce Pro) with a note explaining why, and find out from your gateway why its confirmation didn't reach Moodle.

## The order is stuck on Pending

- **Online order:** the buyer hasn't finished paying, or the gateway didn't confirm. The buyer can pay from their order page. Unpaid orders are cancelled after **Cancel unpaid orders after** days.
- **Bank transfer orders** are **On hold**, not Pending: once the money arrives, approve them from the link in the **order awaiting approval** notification.

## "Message was not sent" when approving an order

Moodle could not deliver one of the messages that go with the order, such as the course welcome message, usually because outgoing email is not set up or is failing. Early development builds of LearnCommerce stopped with this error page; the current version notes the failed message in the developer debug log and the order still completes.

Fix email delivery (**Site administration → Server → Email → Outgoing mail configuration**, then **Test outgoing mail configuration**). On a test site without email, add `$CFG->noemailever = true;` to `config.php`.

## Emails are not arriving

1. Send yourself a test: **Site administration → Server → Email → Test outgoing mail configuration**.
2. Check the buyer's **Notification preferences**: they may have chosen popup only for store messages.
3. Check the site defaults under **Site administration → Messaging → Notification settings**.
4. Check spam folders, and that your mail server is allowed to send for your domain (SPF/DKIM).

See [EMAILS](EMAILS.md#email-popup-or-both).

## Visitors can't create an account at checkout

**Create accounts at checkout** only works while the site allows **self-registration**. Turn on **Email-based self-registration** under **Site administration → Plugins → Authentication → Manage authentication**, and choose it under **Self registration** on the same page.

The new buyer has to confirm their email address before they can pay. If they don't get the confirmation email, see [Emails are not arriving](#emails-are-not-arriving). A visitor whose email already has an account is asked to log in instead.

## The Shop or Products link is missing

- **Shop**: tick **Show "Shop" in the main menu** in **LearnCommerce → General**.
- **Products**: only shows for users with `local/learncommerce:manageproducts`.
- With **Force users to log in** on, both links only show to signed-in users.
- Some themes replace the primary navigation; link to `yoursite/local/learncommerce/index.php` (shop) or `yoursite/local/learncommerce/manageproducts.php` (products) from the theme's own menu instead.

## Expiry reminders or order clean-up don't run

Both are Moodle scheduled tasks, so they need Moodle's cron:

- **Send expiry reminders** - daily at 06:00.
- **Cancel stale orders** - daily at 03:00.

Check **Site administration → Server → Tasks → Scheduled tasks**: both should show a recent "Last run". If cron isn't running at all, ask your host to run `admin/cli/cron.php` every minute.

## Coupons, tax and reports (LearnCommerce Pro)

Coupons, tax and sales reports are LearnCommerce Pro features; the free edition has no coupon codes, charges no tax, and has no reports page. If a coupon doesn't work, a tax line doesn't show, or revenue figures look wrong, check that LearnCommerce Pro is installed and see Pro's own troubleshooting documentation.

## Remove LearnCommerce

**Site administration → Plugins → Plugins overview**, find LearnCommerce under Local plugins, click **Uninstall**. This deletes the store's products, orders and carts. **Enrolments already given to buyers are kept.** Then remove the `local/learncommerce` folder from the server.

If LearnCommerce Pro is also installed, uninstall it separately to remove its coupons, receipts, wishlists and other data. Keep what you need first, such as receipts for your accounts: the orders are not stored anywhere else.
