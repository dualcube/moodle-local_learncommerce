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
 * English strings for local_learncommerce.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'LearnCommerce';

// Capabilities.
$string['learncommerce:managecoupons'] = 'Manage store coupons';
$string['learncommerce:manageorders'] = 'Manage store orders, approve payments and mark refunds';
$string['learncommerce:manageproducts'] = 'Manage which courses are sold in the store, and their prices';
$string['learncommerce:viewreports'] = 'View store sales reports';

// Message providers.
$string['messageprovider:enrolment'] = 'Access granted to a course you bought';
$string['messageprovider:expiryreminder'] = 'Reminder that your access to a course you bought is ending';
$string['messageprovider:orderawaitingapproval'] = 'Store orders waiting for payment approval';
$string['messageprovider:orderpaid'] = 'Store order receipts';
$string['messageprovider:orderplaced'] = 'Store orders placed with bank transfer';

// Events and tasks.
$string['event_ordercancelled'] = 'Store order cancelled';
$string['event_ordercreated'] = 'Store order placed';
$string['event_orderpaid'] = 'Store order paid';
$string['event_orderrefunded'] = 'Store order refunded';
$string['event_productupdated'] = 'Store product updated';
$string['task_cancelstaleorders'] = 'Cancel unpaid store orders';
$string['task_sendexpiryreminders'] = 'Send course access expiry reminders';

// Admin tree and settings.
$string['accentcolor'] = 'Accent colour';
$string['accentcolor_desc'] = 'Colour of buttons, links and highlights on the storefront.';
$string['coupons'] = 'Coupons';
$string['currency'] = 'Store currency';
$string['currency_desc'] = 'All prices are in this currency. Your payment gateways must support it.';
$string['emailbody'] = 'Message';
$string['emails_intro'] = 'Edit the messages buyers receive. You can use these placeholders: {$a}. Leave a field empty to use the default text.';
$string['emailsubject'] = 'Subject';
$string['enableoffline'] = 'Bank transfer / offline payment';
$string['enableoffline_desc'] = 'Let buyers place an order and pay by bank transfer, cash or another offline method. Their order waits "On hold" until a store manager approves it, and access is granted then.';
$string['expiryreminderdays'] = 'Expiry reminder';
$string['expiryreminderdays_desc'] = 'Days before time-limited course access ends to send the buyer a reminder. 0 turns reminders off.';
$string['guestcheckout'] = 'Create accounts at checkout';
$string['guestcheckout_desc'] = 'Let visitors without an account create one as part of checkout, instead of having to sign up first. This only works while self-registration is enabled for the site (Site administration > Plugins > Authentication > Self registration). Accounts are created by that sign-up method under the same rules as the site\'s sign-up page, including email confirmation; the buyer comes back to checkout once they confirm.';
$string['importfee'] = 'Import from Enrolment on payment';
$string['manageproducts'] = 'Manage products';
$string['nopaymentaccount'] = 'None - online payments off';
$string['offlineinstructions'] = 'Payment instructions';
$string['offlineinstructions_desc'] = 'Shown to buyers who choose bank transfer, on their order page and in their order email. Include your bank details and ask them to quote the order number.';
$string['orders'] = 'Orders';
$string['paymentaccount'] = 'Payment account';
$string['paymentaccount_desc'] = 'The Moodle payment account that online payments are paid into. Set up accounts and their gateways (PayPal, Stripe and others) under <a href="{$a}">Payment accounts</a>.';
$string['pendingorderdays'] = 'Cancel unpaid orders after';
$string['pendingorderdays_desc'] = 'Days after which an online order that was never paid is cancelled automatically. Orders on hold for bank transfer are never cancelled automatically. 0 turns this off.';
$string['perpage'] = 'Courses per page';
$string['products'] = 'Products';
$string['receiptfooter'] = 'Receipt footer';
$string['receiptfooter_desc'] = 'A short line printed at the bottom of PDF receipts, such as your company registration or tax number.';
$string['reports'] = 'Reports';
$string['settings_emails'] = 'Emails';
$string['settings_general'] = 'General';
$string['settings_intro'] = 'Sell your Moodle courses from a storefront on this site. Use the setup wizard for a guided, step-by-step configuration.';
$string['settings_payments'] = 'Checkout and payments';
$string['settings_tax'] = 'Tax';
$string['showinnav'] = 'Show "Shop" in the main menu';
$string['showinnav_desc'] = 'Adds a link to the storefront to the site\'s primary navigation.';
$string['storeaddress'] = 'Store address';
$string['storeaddress_desc'] = 'Printed on receipts.';
$string['storefront'] = 'Storefront';
$string['storelogo'] = 'Store logo';
$string['storelogo_desc'] = 'Shown in the storefront bar and on receipts. PNG or JPG works best.';
$string['storename'] = 'Store name';
$string['storename_desc'] = 'Shown on the storefront, emails and receipts. Leave empty to use the site name.';
$string['tax'] = 'Tax';
$string['taxenabled'] = 'Charge tax';
$string['taxenabled_desc'] = 'Apply one tax rate to every sale in the store.';
$string['taxinclusive'] = 'Prices include tax';
$string['taxinclusive_desc'] = 'If ticked, course prices already include tax and the receipt shows the tax part. If not, tax is added on top at checkout.';
$string['taxlabel'] = 'Tax name';
$string['taxrate'] = 'Tax rate (%)';

// Setup wizard.
$string['check_currency'] = 'Store currency: {$a}';
$string['check_manualenrol'] = 'Manual enrolments enabled (used to give buyers access)';
$string['check_offlinepayments'] = 'Bank transfer / offline payment';
$string['check_onlinepayments'] = 'Online payments (payment account with an enabled gateway)';
$string['check_products'] = 'At least one course published in the store';
$string['disabled'] = 'Disabled';
$string['enabled'] = 'Enabled';
$string['fixthis'] = 'Fix this';
$string['import_intro'] = 'Courses that use Moodle\'s "Enrolment on payment" method can be added to the store in one step, with the same price and enrolment duration.';
$string['onlinepayments_missing'] = 'No online payments yet: the store needs a payment account with an enabled gateway that accepts the store currency. Set one up under <a href="{$a}">Payment accounts</a>, then choose it in the Store step. Free courses and bank transfer work without it.';
$string['onlinepayments_ready'] = 'Online payments are ready through: {$a}.';
$string['payments_intro'] = 'Choose how visitors check out and whether they can pay offline.';
$string['recommendedyes'] = 'Recommended: yes';
$string['redosetup'] = 'Restart wizard';
$string['runsetupwizard'] = 'Run setup wizard';
$string['save'] = 'Save';
$string['saveandcontinue'] = 'Save and continue';
$string['settingssaved'] = 'Settings saved.';
$string['setupwizard'] = 'Setup wizard';
$string['setupwizard_reminder'] = 'LearnCommerce is installed but your store is not set up yet. {$a} to start selling courses.';
$string['skipstep'] = 'Skip';
$string['step_import'] = 'Import';
$string['step_payments'] = 'Checkout';
$string['step_store'] = 'Store';
$string['step_summary'] = 'Summary';
$string['step_tax'] = 'Tax';
$string['store_intro'] = 'Name your store, choose its currency, and pick the payment account that online payments go to.';
$string['summary_intro'] = 'Your store is set up. Review the checks below, then add courses to the store from the Products page.';
$string['tax_intro'] = 'If you need to charge tax, set one store-wide rate here.';
$string['viewshop'] = 'View shop';

// Products.
$string['access'] = 'Access';
$string['accessdays'] = '{$a} days access';
$string['accessended'] = 'Access ended {$a}';
$string['accessgranted'] = 'Access granted.';
$string['accesslifetime'] = 'Lifetime access';
$string['accessremoved'] = 'Access removed';
$string['accessrevoked'] = 'Access removed.';
$string['accessuntil'] = 'Access until {$a}';
$string['confirmremoveproduct'] = 'Remove "{$a}" from the store? Buyers keep the access they already paid for, and past orders are kept.';
$string['durationdays'] = 'Access length (days)';
$string['durationdays_help'] = 'How many days of access each purchase gives. 0 gives lifetime access. Buyers get a reminder before time-limited access ends.';
$string['editproduct'] = 'Edit product';
$string['filter_all'] = 'All courses';
$string['filter_instore'] = 'In the store';
$string['filter_notinstore'] = 'Not in the store';
$string['filter_published'] = 'Published';
$string['nocoursesfound'] = 'No courses found.';
$string['notinstore'] = 'Not in the store';
$string['price'] = 'Price ({$a})';
$string['price_help'] = 'Regular price. Set 0 to offer the course free through the store, so learners still check out and appear in your reports.';
$string['productdraft'] = 'Draft';
$string['productpublished'] = 'Published';
$string['productremoved'] = '"{$a}" was removed from the store.';
$string['productsaved'] = '"{$a}" was saved.';
$string['productstatus'] = 'Show in store';
$string['productstatus_help'] = 'Published courses appear in the shop and can be bought. Drafts are hidden from buyers; store managers can still preview them.';
$string['removefromstore'] = 'Remove from store';
$string['sale'] = 'Sale';
$string['saleend'] = 'Sale ends';
$string['saleprice'] = 'Sale price ({$a})';
$string['saleprice_help'] = 'Optional. While the sale is on, buyers pay this instead of the regular price, which is shown crossed out. Leave empty for no sale.';
$string['salestart'] = 'Sale starts';
$string['sellinstore'] = 'Sell in store';
$string['viewinstore'] = 'View in store';
$string['warncoursehidden'] = 'This course is hidden from students, so it won\'t appear in the store until you make it visible.';
$string['warnmanualenrol'] = 'Buyers are enrolled through the "Manual enrolments" method, which is disabled site-wide or in this course. Enable it, or buyers won\'t get access after paying.';

// Coupons.
$string['active'] = 'Active';
$string['addcoupon'] = 'Add coupon';
$string['confirmdeletecoupon'] = 'Delete coupon {$a}? Orders that used it keep their discount.';
$string['couponapplied'] = 'Coupon applied.';
$string['couponappliedcode'] = '{$a->code}: {$a->description}';
$string['couponcode'] = 'Coupon code';
$string['couponcode_help'] = 'The code buyers type at checkout. Letters, numbers, hyphens and underscores; not case sensitive.';
$string['couponcourse'] = 'Applies to';
$string['couponcourse_help'] = 'A site-wide coupon discounts every paid course in the cart. A course coupon discounts only that course.';
$string['coupondeleted'] = 'Coupon {$a} deleted.';
$string['couponexpired'] = 'This coupon has expired.';
$string['couponnotapplicable'] = 'This coupon doesn\'t apply to any course in your cart.';
$string['couponnotfound'] = 'That coupon code isn\'t valid.';
$string['couponnotstarted'] = 'This coupon isn\'t active yet.';
$string['couponoff_fixed'] = '{$a} off';
$string['couponoff_percent'] = '{$a}% off';
$string['couponsaved'] = 'Coupon saved.';
$string['couponusedup'] = 'This coupon has reached its usage limit.';
$string['discountamount'] = 'Amount';
$string['discounttype'] = 'Discount type';
$string['discounttype_fixed'] = 'Fixed amount ({$a})';
$string['discounttype_percent'] = 'Percentage';
$string['editcoupon'] = 'Edit coupon';
$string['expired'] = 'Expired';
$string['maxuses'] = 'Usage limit';
$string['maxuses_help'] = 'How many paid orders can use this coupon in total. 0 means unlimited.';
$string['nocoupons'] = 'No coupons yet.';
$string['sitewide'] = 'All courses';
$string['usedup'] = 'Used up';
$string['uses'] = 'Uses';
$string['validfrom'] = 'Valid from';
$string['validuntil'] = 'Valid until';

// Orders.
$string['allstatuses'] = 'All statuses';
$string['approve_desc'] = 'Approve once you have received payment. The buyer gets access to the courses and a receipt.';
$string['approveorder'] = 'Approve payment';
$string['backtoorders'] = 'Back to orders';
$string['buyer'] = 'Buyer';
$string['cancelledbybuyer'] = 'Cancelled by the buyer.';
$string['cancelledunpaid'] = 'Cancelled automatically: not paid within {$a} days.';
$string['datepaid'] = 'Paid';
$string['deleteduser'] = 'Deleted user';
$string['grantaccess'] = 'Grant access';
$string['manageorder'] = 'Manage this order';
$string['markrefunded'] = 'Mark as refunded';
$string['method_free'] = 'Free';
$string['method_offline'] = 'Bank transfer';
$string['method_offline_desc'] = 'Place the order now and pay by bank transfer. You get access as soon as your payment is confirmed.';
$string['method_online'] = 'Pay online';
$string['method_online_desc'] = 'Pay securely now and get instant access.';
$string['noorders'] = 'No orders yet.';
$string['notes'] = 'Notes';
$string['order'] = 'Order';
$string['orderapproved'] = 'Payment approved. The buyer now has access.';
$string['ordercancelled'] = 'Order cancelled.';
$string['orderref'] = 'Order {$a}';
$string['orderrefunded'] = 'Order marked as refunded.';
$string['paymentid'] = 'Payment ID';
$string['paymentmethod'] = 'Payment method';
$string['reason'] = 'Reason (optional)';
$string['refund_desc'] = 'Refund the money in your payment gateway\'s dashboard or by bank transfer first; LearnCommerce records the refund but does not move money.';
$string['revokeaccess'] = 'Remove access';
$string['revokeaccessonrefund'] = 'Also remove the buyer\'s access to these courses';
$string['searchorders'] = 'Order number, name or email';
$string['status_cancelled'] = 'Cancelled';
$string['status_completed'] = 'Completed';
$string['status_onhold'] = 'On hold';
$string['status_pending'] = 'Awaiting payment';
$string['status_refunded'] = 'Refunded';
$string['viewasbuyer'] = 'View as buyer';

// Reports.
$string['averageorder'] = 'Average order';
$string['coursessold'] = 'Courses sold';
$string['daterange'] = 'Period';
$string['netsales'] = 'Net sales';
$string['nosales'] = 'No sales in this period.';
$string['ordersawaiting'] = '{$a} order(s) are waiting for payment approval.';
$string['range_7'] = 'Last 7 days';
$string['range_30'] = 'Last 30 days';
$string['range_90'] = 'Last 90 days';
$string['range_365'] = 'Last 12 months';
$string['range_all'] = 'All time';
$string['refunds'] = 'Refunds';
$string['reportsnote'] = 'Sales are completed orders in {$a}. Revenue includes tax; net sales by course are after discounts and before tax.';
$string['revenue'] = 'Revenue';
$string['revenuebyday'] = 'Revenue by day';
$string['revenuebymonth'] = 'Revenue by month';
$string['reviewnow'] = 'Review now';
$string['salesbycourse'] = 'Sales by course';
$string['sold'] = 'Sold';

// Import.
$string['import_disablefee'] = 'Disable the imported "Enrolment on payment" methods';
$string['import_disablefee_help'] = 'Recommended, so learners only see the store\'s checkout. Existing enrolments are not affected.';
$string['import_found'] = '{$a} course(s) use Enrolment on payment.';
$string['import_none'] = 'No course uses Enrolment on payment, so there is nothing to import.';
$string['import_overwrite'] = 'Update prices of courses already in the store';
$string['import_overwrite_help'] = 'If ticked, courses that are already in the store get the price and access length from Enrolment on payment. If not, they are left as they are.';
$string['import_result'] = 'Import finished: {$a->created} added, {$a->updated} updated, {$a->skipped} already in the store, {$a->currency} skipped because of a different currency.';
$string['import_run'] = 'Import courses';
$string['import_status_currency'] = 'Skipped: priced in {$a}';
$string['import_status_instore'] = 'Already in the store';
$string['import_status_ready'] = 'Ready to import';

// Storefront.
$string['aboutcourse'] = 'About this course';
$string['activitycount'] = '{$a} activities';
$string['activitycount_one'] = '1 activity';
$string['addedtocart'] = 'Added to your cart.';
$string['addedtowishlist'] = 'Saved to your wishlist.';
$string['addtocart'] = 'Add to cart';
$string['addtowishlist'] = 'Save to wishlist';
$string['allcourses'] = 'All';
$string['alreadyenrolled'] = 'You already have access to this course.';
$string['apply'] = 'Apply';
$string['awaitingpayment'] = 'Waiting for your payment';
$string['awaitingpayment_desc'] = 'Your order is reserved. You will get access as soon as we confirm your payment.';
$string['browsecourses'] = 'Browse courses';
$string['buynow'] = 'Buy now';
$string['byteachers'] = 'By {$a}';
$string['cancelorder'] = 'Cancel order';
$string['cart'] = 'Cart';
$string['cartcount'] = '{$a} courses in cart';
$string['cartempty'] = 'Your cart is empty';
$string['cartempty_desc'] = 'Browse the shop to find your next course.';
$string['catalogue'] = 'Catalogue';
$string['checkout'] = 'Checkout';
$string['clearfilters'] = 'Clear filters';
$string['completeenrolment'] = 'Complete enrolment';
$string['continueshopping'] = 'Continue shopping';
$string['coursecount'] = '{$a} courses';
$string['coursecount_one'] = '1 course';
$string['createaccount'] = 'Create your account';
$string['createaccountcontinue'] = 'Create account';
$string['discount'] = 'Discount';
$string['discountcode'] = 'Discount ({$a})';
$string['discountline'] = '{$a} off';
$string['downloadreceipt'] = 'Download receipt';
$string['draftpreview'] = 'This course is not published in the store. Only store managers can see this preview.';
$string['editcart'] = 'Edit cart';
$string['enrolfree'] = 'Enrol for free';
$string['enrolled'] = 'Enrolled';
$string['free'] = 'Free';
$string['freeorder'] = 'Nothing to pay';
$string['freeorder_desc'] = 'Everything in your cart is free. Complete your enrolment to start learning.';
$string['gotocourse'] = 'Go to course';
$string['haveaccount'] = 'Already have an account?';
$string['howtopay'] = 'How to pay';
$string['included'] = 'included';
$string['instructors'] = 'Instructors';
$string['mypurchases'] = 'My purchases';
$string['nomatches'] = 'No courses match';
$string['nomatches_desc'] = 'Try other words, or clear the filters to see everything.';
$string['noproducts'] = 'No courses for sale yet';
$string['noproducts_desc'] = 'Courses will appear here once they are published in the store.';
$string['nopurchases'] = 'No courses yet';
$string['nopurchases_desc'] = 'Courses you buy will appear here.';
$string['onsale'] = 'Sale';
$string['ordersummary'] = 'Order summary';
$string['paymentdescription'] = '{$a->store} order {$a->order}';
$string['paymentprocessing'] = 'Your payment is being confirmed';
$string['paymentprocessing_desc'] = 'This usually takes a few seconds. Refresh this page in a moment; we will also email you when it is done.';
$string['paynow'] = 'Pay {$a}';
$string['placeorder'] = 'Place order';
$string['pricecol'] = 'Price';
$string['proceedtocheckout'] = 'Proceed to checkout';
$string['quotereference'] = 'Please quote {$a} with your payment.';
$string['receipt'] = 'Receipt';
$string['billedto'] = 'Billed to';
$string['removedfromcart'] = '"{$a}" was removed from your cart because it is no longer available or you already have access.';
$string['removedfromwishlist'] = 'Removed from your wishlist.';
$string['removefromwishlist'] = 'Remove from wishlist';
$string['saleends'] = 'Sale ends {$a}';
$string['searchcourses'] = 'Search courses';
$string['sectioncount'] = '{$a} sections';
$string['sectioncount_one'] = '1 section';
$string['shop'] = 'Shop';
$string['sort_newest'] = 'Newest';
$string['sort_pricehigh'] = 'Price: high to low';
$string['sort_pricelow'] = 'Price: low to high';
$string['sort_title'] = 'A to Z';
$string['sortby'] = 'Sort by';
$string['startson'] = 'Starts {$a}';
$string['storenavigation'] = 'Store';
$string['subtotal'] = 'Subtotal';
$string['syllabus'] = 'Course content';
$string['tab_courses'] = 'My courses';
$string['tab_orders'] = 'Orders';
$string['tab_wishlist'] = 'Wishlist';
$string['taxadded'] = '{$a->label} ({$a->rate}%)';
$string['taxincluded'] = 'Includes {$a->label} ({$a->rate}%)';
$string['thankyou'] = 'Thank you for your order!';
$string['thankyou_desc'] = 'Your payment went through and your courses are ready.';
$string['thiscourseincludes'] = 'This course includes';
$string['total'] = 'Total';
$string['viewcart'] = 'View cart';
$string['wishlist'] = 'Wishlist';
$string['wishlistempty'] = 'Your wishlist is empty';
$string['wishlistempty_desc'] = 'Tap the heart on a course to save it for later.';

// Errors.
$string['erroralreadyenrolled'] = 'You already have access to this course.';
$string['errorcannotbuy'] = '{$a}';
$string['errorcartempty'] = 'Your cart is empty.';
$string['errorcouponexists'] = 'Another coupon already uses this code.';
$string['erroremailexists'] = 'An account with this email already exists. Please log in to continue.';
$string['errorloginrequired'] = 'Please log in to place an order.';
$string['errormethodunavailable'] = 'That payment method isn\'t available.';
$string['errornegative'] = 'Enter 0 or more.';
$string['errornoenrolinstance'] = 'Manual enrolment is not available in course {$a}, so access could not be granted.';
$string['errornopaymentmethod'] = 'The store isn\'t set up to take payments yet. Please contact the site administrator.';
$string['errornotforsale'] = 'This course isn\'t for sale.';
$string['errororder'] = 'Order not found.';
$string['errorpercent'] = 'Enter a percentage between 0 and 100.';
$string['errorpositive'] = 'Enter an amount greater than 0.';
$string['errorreceiptunpaid'] = 'A receipt is available once the order is paid.';
$string['errorsaleend'] = 'The end must be after the start.';
$string['errorsaleprice'] = 'The sale price must be lower than the regular price.';

// Emails.
$string['email_awaitingapproval_body'] = '<p>{$a->buyer} placed order {$a->orderref} for {$a->total} and chose bank transfer.</p><p>When the payment arrives, approve the order so they get access: <a href="{$a->url}">{$a->url}</a></p>';
$string['email_awaitingapproval_subject'] = 'Order {$a->orderref} is waiting for payment approval';
$string['email_enrolment'] = 'Course access granted';
$string['email_enrolment_body_default'] = '<p>Hi {firstname},</p><p>You now have access to <strong>{coursename}</strong> ({accessend}).</p><p><a href="{courseurl}">Start learning</a></p><p>{storename}</p>';
$string['email_enrolment_subject_default'] = 'You\'re enrolled in {coursename}';
$string['email_expiryreminder'] = 'Access expiry reminder';
$string['email_expiryreminder_body_default'] = '<p>Hi {firstname},</p><p>Your access to <strong>{coursename}</strong> ends on {accessend}. Make sure you finish what you need before then.</p><p><a href="{courseurl}">Go to the course</a></p><p>{storename}</p>';
$string['email_expiryreminder_subject_default'] = 'Your access to {coursename} ends soon';
$string['email_orderpaid'] = 'Receipt (order paid)';
$string['email_orderpaid_body_default'] = '<p>Hi {firstname},</p><p>Thank you for your order {orderref}. Your payment of {ordertotal} was received.</p>{orderitems}<p><a href="{orderurl}">View your order and download the receipt</a></p><p>{storename}</p>';
$string['email_orderpaid_subject_default'] = 'Your receipt for order {orderref}';
$string['email_orderplaced'] = 'Order placed (bank transfer)';
$string['email_orderplaced_body_default'] = '<p>Hi {firstname},</p><p>Thank you for your order {orderref} for {ordertotal}.</p>{orderitems}<p>To complete it, please pay using the details below and quote {orderref}. You will get access as soon as we confirm your payment.</p>{paymentinstructions}<p><a href="{orderurl}">View your order</a></p><p>{storename}</p>';
$string['email_orderplaced_subject_default'] = 'Order {orderref} received - payment instructions';

// Privacy.
$string['privacy:metadata:cart'] = 'Courses a signed-in user has added to their cart.';
$string['privacy:metadata:cart:courseid'] = 'The course in the cart.';
$string['privacy:metadata:cart:timecreated'] = 'When the course was added.';
$string['privacy:metadata:cart:userid'] = 'The user whose cart it is.';
$string['privacy:metadata:coupon'] = 'Discount codes set up by store managers.';
$string['privacy:metadata:coupon:usermodified'] = 'The user who last changed the coupon.';
$string['privacy:metadata:core_message'] = 'Order confirmations, receipts and access reminders are sent through the messaging system.';
$string['privacy:metadata:core_payment'] = 'Online payments for orders are taken through the payment subsystem.';
$string['privacy:metadata:item'] = 'The courses bought in each order and the access each one granted.';
$string['privacy:metadata:item:courseid'] = 'The course bought.';
$string['privacy:metadata:item:timeend'] = 'When access to the course ends.';
$string['privacy:metadata:item:timestart'] = 'When access to the course started.';
$string['privacy:metadata:item:total'] = 'The amount charged for the course.';
$string['privacy:metadata:orders'] = 'Orders placed in the store. When a buyer\'s data is deleted, their orders are kept for accounting but no longer linked to them.';
$string['privacy:metadata:orders:couponcode'] = 'The coupon code used, if any.';
$string['privacy:metadata:orders:currency'] = 'The order currency.';
$string['privacy:metadata:orders:notes'] = 'Notes added by store managers, such as a refund or cancellation reason.';
$string['privacy:metadata:orders:paymentmethod'] = 'How the order was paid.';
$string['privacy:metadata:orders:status'] = 'The order status.';
$string['privacy:metadata:orders:timecreated'] = 'When the order was placed.';
$string['privacy:metadata:orders:timepaid'] = 'When the order was paid.';
$string['privacy:metadata:orders:total'] = 'The order total.';
$string['privacy:metadata:orders:userid'] = 'The buyer.';
$string['privacy:metadata:orders:usermodified'] = 'The user who last changed the order, such as the store manager who approved or refunded it.';
$string['privacy:metadata:product'] = 'Courses offered for sale, set up by store managers.';
$string['privacy:metadata:product:usermodified'] = 'The user who last changed the product.';
$string['privacy:metadata:wishlist'] = 'Courses a user has saved to their wishlist.';
$string['privacy:metadata:wishlist:courseid'] = 'The saved course.';
$string['privacy:metadata:wishlist:timecreated'] = 'When the course was saved.';
$string['privacy:metadata:wishlist:userid'] = 'The user whose wishlist it is.';
$string['privacy:modifiedrecords'] = 'Records last changed by you';
