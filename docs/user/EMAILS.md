# Emails and Notifications

## What it does

LearnCommerce sends buyers a message when they place a bank transfer order, when an order is paid (their receipt), when they get access to a course, and before time-limited access ends. Store managers get a message when a bank transfer order needs approving. You can rewrite the four buyer messages.

## Why it matters

- Buyers know what to do next (pay, start learning) without contacting you.
- The bank transfer email carries your payment instructions, so buyers have them in their inbox.
- Expiry reminders give learners time to finish, and prompt them to buy again.

**In this guide**

1. [The messages](#the-messages)
2. [Edit a message](#edit-a-message)
3. [Placeholders](#placeholders)
4. [Email, popup or both](#email-popup-or-both)
5. [Settings explained](#settings-explained)

## The messages

| Message | Sent to | When | Editable |
|---|---|---|---|
| Order placed (bank transfer) | Buyer | They place a bank transfer order | Yes |
| Order paid | Buyer | An order is completed: online payment, approved transfer or free order | Yes |
| Course access granted | Buyer | For each course they got access to | Yes |
| Access expiry reminder | Buyer | **Expiry reminder** days before time-limited access ends (7 by default) | Yes |
| Order awaiting approval | Site administrators (anyone with `moodle/site:config`) | A bank transfer order is placed | No |

The expiry reminder is sent once per course purchase, by a task that runs every morning. Lifetime access never sends one.

The **order awaiting approval** notification links to the order page, where a site administrator can approve or cancel the order. With LearnCommerce Pro active, it links to Pro's order management page instead. The order-paid email links to a PDF receipt only when LearnCommerce Pro is installed.

## Edit a message

1. Go to **Site administration → Plugins → Local plugins → LearnCommerce → Emails**.
2. Each message has a **Subject** and a **Body**. The body is edited with the HTML editor.
3. Use the placeholders below; they are replaced with the buyer's and order's details when the message is sent.
4. Click **Save changes**.

**Leave a field empty to use the default text.** The default text is translated into each user's language, so keep the defaults if your buyers use several languages.

## Placeholders

| Placeholder | Becomes |
|---|---|
| `{firstname}`, `{lastname}`, `{fullname}` | The buyer's name |
| `{storename}` | Your store name |
| `{siteurl}` | Your site's address |
| `{orderref}` | The order number, such as LC-000042 |
| `{orderdate}` | The date the order was placed |
| `{ordertotal}` | The order total with currency |
| `{orderitems}` | A list of the courses in the order |
| `{orderurl}` | Link to the buyer's order page |
| `{paymentinstructions}` | Your bank transfer instructions |
| `{coursename}`, `{courseurl}` | The course (access and expiry messages) |
| `{accessend}` | When access ends, or that it is lifetime (access and expiry messages) |

## Email, popup or both

The messages go through Moodle's messaging system, not straight to email. That means:

- Each user chooses how they get each kind of message under **Preferences → Notification preferences**: email, a popup notification in Moodle, or both.
- You set the defaults for everyone under **Site administration → Messaging → Notification settings**. Look for the LearnCommerce entries.
- Emails use your site's outgoing mail settings (**Site administration → Server → Email → Outgoing mail configuration**).

## Settings explained

| Setting | Where | What it does |
|---|---|---|
| Subject and body of each buyer message | LearnCommerce → Emails | Your text; empty uses the default |
| Expiry reminder | LearnCommerce → Checkout and payments | Days before access ends to remind; 0 turns reminders off |
| Payment instructions | LearnCommerce → Checkout and payments | Fills `{paymentinstructions}` |
| Store name | LearnCommerce → General | Fills `{storename}` |

## Related

- [PAYMENTS](PAYMENTS.md#accept-bank-transfer) - bank transfer instructions.
- [TROUBLESHOOTING](TROUBLESHOOTING.md#emails-are-not-arriving) - when emails don't arrive.
