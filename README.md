LearnCommerce for Moodle
==============================================

# Table of Contents

- [Description](#description)
- [Features](#features)
- [Plugin Version](#plugin-version)
- [Required version of Moodle](#required-version-of-moodle)
- [Free Software](#free-software)
- [Support](#support)
- [Installation](#installation)
- [Uninstallation](#uninstallation)
- [Files Information](#files-information)
- [History](#history)
- [Author](#author)
- [Provided by](#provided-by)

# Description

LearnCommerce is a native Moodle store: it lets you sell your Moodle courses from a storefront on
your own Moodle site, with a cart and checkout - no WordPress or external shop needed.

It takes payments through Moodle's own payment subsystem, so every payment gateway installed on
your site (PayPal ships with Moodle; community gateways such as Stripe and Razorpay plug in the
same way) works with the store out of the box. Buyers are enrolled automatically as soon as they
pay.

This is the free edition. LearnCommerce Pro adds coupons, tax, sales reports, staff order
management, PDF receipts, buyer purchase history and wishlists, importing courses from core
"Enrolment on payment", subscriptions, bundles, B2B seat sales, instructor revenue sharing,
multi-currency pricing and more.

1. <a href="https://github.com/dualcube/moodle-local_learncommerce">LearnCommerce - Moodle Add On</a>

Already selling with WooCommerce? See
<a href="https://wordpress.org/plugins/moowoodle/">MooWoodle</a>.

[(Back to top)](#table-of-contents)

# Features

* **Storefront** - a shop page with search, category filters and sorting, and a product page per
  course with its summary, a syllabus preview (sections and activity names), instructors and
  course image. Works with Boost, Moove, RemUI and other Boost-based themes, in light and dark
  mode. No limit on products or orders.
* **Buy path** - learners who open a store course they are not enrolled in see its product page
  instead of Moodle's enrolment options (teachers and managers still get the enrolment page).
* **Theme integration** - a theme can provide the store's colours through a one-function API, so
  the store matches it exactly in light and dark mode (see docs/developer/OUTPUT-AND-TEMPLATES.md).
* **Dashboard data** - themes can show a learner's purchases (access ending, orders waiting) and
  the store's recent orders, approvals and expiring access on their own dashboards (same document).
* **Cart and checkout** - a multi-course cart; free and paid courses in one order; visitors can
  create their Moodle account during checkout; mobile-first layout.
* **Payments** - every core Moodle payment gateway, through a Moodle payment account; plus bank
  transfer / offline payment with admin approval. LearnCommerce takes no fee.
* **Pricing** - one-time price, a scheduled sale price, and free courses through the store.
* **Enrolment** - automatic enrolment on payment, lifetime or N-day access, an expiry reminder
  before access ends, and manual grant / remove access from the order.
* **Orders** - every purchase is recorded and tracked through to payment, approval and enrolment;
  stale unpaid orders are cancelled automatically. Browsing, approving offline payments,
  cancelling, refunding and PDF receipts are a LearnCommerce Pro feature.
* **Emails** - order placed (with payment instructions), enrolment and expiry reminder, each
  editable with placeholders, sent through Moodle's messaging so users keep control of their
  notification preferences. The order-paid email links to a receipt when LearnCommerce Pro is
  installed.
* **Platform** - Privacy API (export and delete), capability-based permissions for store staff,
  events in the site logs, and a guided setup wizard.

[(Back to top)](#table-of-contents)

# Plugin Version

v1.0.0 (Build: 2026113000) - Beta

[(Back to top)](#table-of-contents)

# Required version of Moodle

This plugin requires Moodle 4.5 LTS and above, and is tested and supported through the Moodle 5.2
series, per the `$plugin->requires` and `$plugin->supported` declarations in `version.php`. It
runs on standard PHP hosting; no Composer step is needed.

[(Back to top)](#table-of-contents)

# Free Software

LearnCommerce is free software under the terms of the GNU General Public License v3, or (at your
option) any later version - see the license header in any plugin file, or
http://www.gnu.org/copyleft/gpl.html.

If you are unsure about anything, the FAQ at http://www.gnu.org/licenses/gpl-faq.html is a good
place to look.

[(Back to top)](#table-of-contents)

# Support

For issues or questions about this plugin, please use the GitHub issue tracker at
https://github.com/dualcube/moodle-local_learncommerce.

[(Back to top)](#table-of-contents)

# Installation

= Minimum Requirements =
* Moodle 4.5 or higher (see [Required version of Moodle](#required-version-of-moodle))
* "Manual enrolments" enabled (it is by default) - buyers are enrolled through it
* For online payments: a payment gateway plugin enabled under Site administration > Plugins >
  Payment gateways

= Moodle Plugin Automatic Installation =
* Go to Site administration > Plugins > Install plugins.
* Upload the plugin zip file.
* Click "Install plugin from the ZIP file".

= Moodle Plugin Manual Installation =
* Unzip the plugin and upload the resulting folder as `local/learncommerce` in your Moodle
  installation, using the FTP application of your choice.
* Visit Site administration > Notifications to complete the install.

= Moodle Configuration =
Right after installation finishes, the next page an admin loads redirects straight into the
setup wizard at Site administration > Plugins > Local plugins > LearnCommerce > Setup wizard.
Until the wizard is completed, a reminder also appears on Site administration pages for anyone
with the `moodle/site:config` capability.

The wizard walks through:

1. **Store** - the store name, currency, and the Moodle payment account that online payments
   are paid into (set up accounts under Site administration > General > Payments > Payment
   accounts).
2. **Checkout** - whether visitors can create an account at checkout, and whether to accept
   bank transfer / offline payment, with the instructions buyers see.
3. **Summary** - a readiness check, with links to fix anything missing.

Then add courses to the store from LearnCommerce > Products (or "Sell in store" in a course's
More menu). The shop is at `/local/learncommerce/index.php` and linked as "Shop" in the main
menu.

Store staff who are not site administrators can be given the `local/learncommerce:manageproducts`
capability; the Manager role has it by default. Managing orders (approving offline payments,
cancelling, refunding) requires LearnCommerce Pro and the `moodle/site:config` capability.

[(Back to top)](#table-of-contents)

# Uninstallation

Go to Site administration > Plugins > Plugin overview, find LearnCommerce under Local plugins,
and click Uninstall. This deletes the store's products, orders and carts; enrolments already
granted to buyers are kept. Then remove the `local/learncommerce` folder from your Moodle
installation.

[(Back to top)](#table-of-contents)

# Files Information

Languages
---------
`lang/en` contains the language strings for this plugin.

Classes
-------
`classes/local` contains the store logic (products, cart, pricing, orders, enrolment,
notifications and the setup wizard); `classes/payment` holds the
callbacks for Moodle's payment subsystem; `classes/form` and `classes/settings` contain the
Moodle forms; `classes/event`, `classes/task` and `classes/privacy` hold the events, scheduled
tasks and Privacy API provider.

`classes/hook` holds the hooks other plugins (such as LearnCommerce Pro) use to extend the
store, through Moodle's hook API: the buyer's currency (`active_currency`), currency conversion
and the payment account per currency, a course's price (`product_price`), the cart's lines
before any add-on discount and tax are worked out (`cart_lines`) - this is how LearnCommerce Pro
adds coupons without any coupon code in this edition - the tax rule for a buyer (`tax_settings`)
- how LearnCommerce Pro adds tax - whether a course can be bought (`purchase_check`), delivering
a paid line some other way than enrolling the buyer (`before_access_granted`), and extra HTML in
named slots of the storefront pages (`storefront_html`). Without listeners the store sells
courses with no coupons and no tax, exactly as described above.

Pages
-----
The storefront pages (`index.php`, `product.php`, `cart.php`, `checkout.php`, `order.php`) are at
the plugin root; `admin/` has the product management pages. Order browsing, approval, refunds,
receipts, buyer purchase history and wishlists are LearnCommerce Pro pages.

Templates and styles
--------------------
`templates` contains the Mustache templates. The storefront's look is defined in `styles.css`,
scoped under `.local-learncommerce` so it never changes the theme's own pages.

Documentation
-------------
`docs/user` has plain-language guides for site administrators and store staff, starting with
`docs/user/GETTING-STARTED.md`. `docs/developer` has the code-level documentation (architecture,
order lifecycle, hooks and events, database, testing), starting with `docs/developer/README.md`.
`docs` also holds the product plan this edition is built from. The folder is not included in
release zips.

[(Back to top)](#table-of-contents)

# History

See the commit history at https://github.com/dualcube/moodle-local_learncommerce/commits.

[(Back to top)](#table-of-contents)

# Author

DualCube

[(Back to top)](#table-of-contents)

# Provided by

DualCube (https://dualcube.com)

[(Back to top)](#table-of-contents)
