# Payments

## What it does

LearnCommerce takes payment in three ways:

| Way | When it is offered | What happens |
|---|---|---|
| **Pay online** | A payment account with a working gateway is set up for the store currency | The buyer pays through the gateway (PayPal, Stripe, Razorpay and others). The order completes and the buyer is enrolled as soon as the gateway confirms payment. |
| **Bank transfer** (offline) | You turn it on | The order waits **On hold** until a store manager approves it. |
| **Free** | The order total is 0 | Nothing to pay. The order completes straight away. |

## Why it matters

- Online payment is the only fully automatic way: no manual work between payment and access.
- Bank transfer lets you sell to buyers and organisations that can't pay by card.
- Getting the payment account right is the most common thing to check before launch.

**In this guide**

1. [Set up online payments](#set-up-online-payments)
2. [Accept bank transfer](#accept-bank-transfer)
3. [Free courses](#free-courses)
4. [Let visitors create an account at checkout](#let-visitors-create-an-account-at-checkout)
5. [Unpaid orders](#unpaid-orders)
6. [Settings explained](#settings-explained)

## Set up online payments

LearnCommerce uses Moodle's own payment subsystem, the same one "Enrolment on payment" uses. You set gateways up once in Moodle, then point the store at them.

1. **Enable a gateway plugin.** Go to **Site administration → Plugins → Payment gateways → Manage payment gateways** and enable one. PayPal comes with Moodle; others (Stripe, Razorpay, ...) are installed like any plugin.
2. **Create a payment account.** Go to **Site administration → General → Payments → Payment accounts → Create payment account**, give it a name, then click the gateway's name in the account's row to enter its credentials and enable it.
3. **Point the store at it.** In **LearnCommerce → Checkout and payments**, choose that account under **Payment account**, or pick it in step 1 of the setup wizard.
4. **Check the currency.** The store currency (**LearnCommerce → General → Store currency**) must be one that the gateway supports. If it isn't, **Pay online** is not offered at checkout.

**Test before launch.** Most gateways have a sandbox or test mode in their settings. Buy a course with a test user, check that the order turns **Completed** and that the user is enrolled, then switch the gateway to live mode.

### How an online payment completes

```
Buyer clicks Pay  ->  Gateway's payment window  ->  Gateway confirms to Moodle  ->  Order Completed, buyer enrolled, receipt email
```

If the buyer closes the payment window, the order stays **Pending** and they can pay later from its order page or from **My purchases**.

## Accept bank transfer

1. In **LearnCommerce → Checkout and payments**, tick **Bank transfer / offline payment**.
2. Fill in **Payment instructions**: your bank details, and ask buyers to quote the order number (for example `LC-000042`).
3. When a buyer chooses bank transfer, their order is **On hold**. They see your instructions on the order page and in the **Order placed** email, and site administrators get an **order awaiting approval** notification.
4. When the money arrives, open the link in that notification and click **Approve payment**. The buyer is enrolled straight away. If the money never arrives, click **Cancel order**.

Orders on hold are never cancelled automatically, however long the transfer takes. A site administrator or the buyer can cancel them from the order page.

## Free courses

A course priced at 0 is checked out like any other: the buyer clicks **Complete enrolment** instead of paying. Free orders count in your orders list and reports (with a total of 0), and the buyer gets the same emails. A cart with free and paid courses together is one paid order.

## Let visitors create an account at checkout

By default, visitors must log in or sign up before checkout. With **Create accounts at checkout** on, the checkout page shows a sign-up form instead.

This only works while **self-registration** is enabled for the site (**Site administration → Plugins → Authentication → Manage authentication → Self registration**, usually set to "Email-based self-registration"). The form then follows the same rules as your site's sign-up page:

- the password policy, and allowed or denied email domains;
- custom profile fields marked to show on the sign-up page;
- reCAPTCHA, if it is set up for sign-up;
- your site policy, if one must be agreed to.

The new buyer must **confirm their email address**. The confirmation link brings them back to checkout to pay. If they confirm in another browser, their cart is not there: the visitor cart lives in the browser session.

An email address that already has an account is always asked to log in instead, so a person's purchases stay in one account.

## Unpaid orders

An online order that is never paid stays **Pending**. A daily task cancels pending online orders older than **Cancel unpaid orders after** days (7 by default), so your order list doesn't fill with abandoned orders. Set it to 0 to keep them.

## Settings explained

These are on **LearnCommerce → Checkout and payments**.

| Setting | What it does | Why you might change it |
|---|---|---|
| Payment account | The Moodle payment account that online payments go into | Required for online payments |
| Create accounts at checkout | Visitors sign up during checkout (needs site self-registration); off by default | Fewer steps for new buyers |
| Bank transfer / offline payment | Offer offline payment with manual approval; off by default | Buyers who pay by invoice or transfer |
| Payment instructions | Shown to buyers who choose bank transfer, on the order page and in the email | Your bank details |
| Cancel unpaid orders after | Days before a pending online order is cancelled; 0 to never cancel; default 7 | Shorter for fast-moving stock, longer for slow payers |
| Expiry reminder | Days before time-limited access ends to remind the buyer; 0 turns it off; default 7 | See [EMAILS](EMAILS.md) |

The store currency is on **LearnCommerce → General**.

## Related

- [ORDERS](ORDERS.md) - what free tracks on its own, and what requires LearnCommerce Pro.
- [TROUBLESHOOTING](TROUBLESHOOTING.md#pay-online-is-not-offered-at-checkout) - when online payment doesn't show.
