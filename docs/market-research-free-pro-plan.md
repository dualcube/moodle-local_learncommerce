# Native Moodle Ecommerce Plugin — Market Research & Free/Pro Plan

Oct 26, 2026 · @VuloPilot

## Executive summary

**Recommendation: build it, as a freemium plugin with a generous free tier, launched on the new Moodle Marketplace in Q1 2027.** The native-Moodle commerce category is only months old and nobody owns it yet: Edwiser Store reports 34 installations and Modern Commerce reports 13.

The two existing players leave a clear gap between them:

- **Edwiser Store** is paid-only ($199–$957), with no free tier, so it cannot win the long tail of small Moodle sites.
- **Modern Commerce** gives every feature away free under GPL, but it runs only on Moodle 5.2 with PHP 8.3 and Composer, and is maintained by one developer.

DualCube can take the middle: a free tier that beats Moodle's built-in "Enrolment on payment" and matches Edwiser's Starter basics, plus a Pro tier built around things neither competitor offers — B2B seat sales, instructor revenue sharing, multi-currency pricing, installments, Moodle 4.5 LTS support, and a hybrid mode that works with MooWoodle/WooCommerce.

The main risks are Modern Commerce's "everything free" pricing, cannibalising MooWoodle Pro, and the support load that payments bring. Each has a mitigation in the Risks section.

## Market context

**The audience is large and mostly small sites, and Moodle just opened a paid sales channel.**

- **Size.** Moodle counts about 161,000 registered sites in 242 countries. Roughly 134,500 of them have under 1,000 users — small trainers and institutes who want to sell courses cheaply. ([Moodle stats](https://moodle.org/stats/))
- **Where.** The top countries by registered sites are Spain, the US, Germany, Mexico, Brazil, Russia, France, Indonesia, Colombia and Italy. That makes Spanish/Portuguese translations and local gateways (Mercado Pago, Pix, Mollie, SEPA) commercially important, not optional.
- **Distribution.** The Plugins Directory became [Moodle Marketplace](https://moodle.org/news/) in July 2026, and developers can now list paid plugins with built-in payments and invoicing. Early paid listings get launch-period visibility.
- **What core Moodle gives today.** Since Moodle 3.10, "Enrolment on payment" plus payment-gateway plugins lets an admin put a price on one course at a time. There is no cart, no storefront, no coupons, no bundles, no subscriptions and no sales reporting in core. Community plugins fill single gaps: [enrol\_cart](https://moodle.org/plugins/enrol_cart) (multi-course cart, single currency), [Gateway Payments](https://sebsoft.nl/en/moodle-payment-plugins/) (coupons) and Wunderbyte's [Shopping Cart](https://moodle.org/plugins/local_shopping_cart) (needs its booking plugin to sell anything).
- **The existing gateway ecosystem is an asset.** Moodle's payment-gateway plugin type already has community gateways such as [Stripe](https://moodle.org/plugins/paygw_stripe) (943 sites). A store built on that API inherits every gateway someone has already written.

## Competitors

**Both direct rivals have strong feature lists but weak reach: one is expensive, the other is hard to install and single-maintainer.**

|  | [Edwiser Store](https://marketplace.moodle.com/plugins/4029) | [Modern Commerce](https://marketplace.moodle.com/plugins/3955) | Core "Enrolment on payment" |
| --- | --- | --- | --- |
| Maker | Edwiser (WisdmLabs, India) — also makes RemUI theme and Edwiser Bridge | Agunfon Interactivity (one lead maintainer) | Moodle HQ |
| Price | $199–$379/yr or $597–$957 lifetime; tiers differ only by site count (2/10/20) | Free GPL; $999/yr buys support for one site | Free |
| Free tier | None | Everything | Yes |
| Moodle versions | 5.0–5.3 | 5.2 only, PHP 8.3+, Composer 2 | All since 3.10 |
| Installs (Oct 2026) | 34 | 13 | Built in |
| Gateways | Stripe, PayPal, Razorpay, PayU, Payfast, offline invoice | Stripe, PayPal, Paystack, Flutterwave | Any paygw plugin |
| Cart / storefront | Yes, conversion-styled; best with RemUI theme | Yes, widget-based page builder | No |
| Bundles / programs | Bundles listed in docs | Bundles + programs | No |
| Subscriptions / memberships | Yes | Yes, with trials, retries, plan changes | No |
| Coupons | Yes, plus pricing tiers | Yes, plus prepaid enrolment keys | No |
| Tax | Automatic tax calculation | Not advertised | No |
| Invoices / refunds | Orders, refunds, receipts | PDF invoices, refunds | No |
| Abandoned cart | Not advertised | Yes (cron) | No |
| Reporting | Live sales, LTV, MRR | Order console | Payments report only |
| Wishlist, reviews, related courses | Yes | Wishlist | No |
| Team alerts | No | Slack and Teams webhooks | No |
| Instructor revenue share | On roadmap | No | No |

**Edwiser's weak spots:** no free entry, no migration path for its own Bridge users other than a re-purchase, and a storefront designed around its own theme. Its pricing is the anchor buyers will compare against.

**Modern Commerce's weak spots:** Moodle 5.2-only with Composer is out of reach for most of the 134,000 small sites, many of which we expect to stay on the 4.5 LTS line or on basic hosting (worth validating with MooWoodle users). Its gateways lean towards Africa (Paystack, Flutterwave). Its paid tier is $999/yr support, priced for institutions, not small trainers.

**Other routes buyers use today:** WordPress bridges (MooWoodle, Edwiser Bridge, LMSACE Connect) and hosted carts such as Course Merchant (custom, from roughly $10,000/yr per [Edwiser's comparison](https://edwiser.org/blog/course-merchant-vs-edwiser-store/)) and Arlo.

## Pros and cons for DualCube

**The upside is a land-grab in an empty category; the downside is that payments software is support-heavy and one rival already gives everything away.**

**Pros**

- **Category is wide open.** The two leaders have 47 installs between them; there is no default choice yet.
- **We already know both sides.** MooWoodle (800+ active WordPress installs, 4.3 stars) gives us Moodle enrolment, user sync and WooCommerce commerce know-how, plus a list of customers to sell to.
- **Freemium beats Edwiser's model.** Edwiser has no free tier; a free plugin listed on Moodle Marketplace collects installs that a $199 product cannot.
- **Paid listings now exist.** Moodle Marketplace handles payments and invoicing for paid plugins, which lowers our sales overhead.
- **Defends MooWoodle.** Edwiser is clearly moving its customers from Bridge to Store. Without a native option, MooWoodle users who want to drop WordPress leave us.
- **Recurring revenue.** Annual licences plus add-ons, renewing with Moodle's twice-yearly release cycle.

**Cons**

- **Modern Commerce is free and feature-rich.** We cannot win on "more features for $0"; we must win on reach, polish, support and the B2B/marketplace features it lacks.
- **Cannibalisation.** Some MooWoodle Pro buyers may switch to a native Pro instead of renewing.
- **Payments carry liability.** Failed webhooks, refunds, tax errors and duplicate enrolments become our support tickets, and real money is involved.
- **Moodle moves fast.** Two releases a year, React foundations arriving in 5.2, and a new Design System mean ongoing UI rework.
- **Gateway maintenance.** Every gateway we ship natively must track its provider's API changes.
- **Edwiser's ecosystem.** RemUI theme users get a matched storefront; we need to look good on Boost, Moove and RemUI alike.
- **Moodle HQ could add commerce to core.** Not announced, but it would shrink the free-tier value.

## Positioning and differentiation

**Position: "the free native store that grows into a B2B and multi-instructor business" — cheaper to start than Edwiser, easier to run than Modern Commerce.**

&#91;embedded content: positioning map · entry cost vs commerce depth\]

Positions are qualitative, from each product's listing. Six differentiators carry the position:

1. **Built on Moodle's payment API.** Use the core payment-gateway plugin type, so every existing community gateway works on day one; ship polished native Stripe, PayPal and Razorpay on top. Neither rival markets this.
2. **Wide version support.** Moodle 4.5 LTS through 5.x, normal PHP hosting, no Composer step. This reaches the sites Modern Commerce cannot.
3. **Works on any theme.** Storefront designed for Boost and Moove first, and tested on RemUI, so the plugin is not tied to a theme.
4. **B2B and marketplace in Pro.** Seat purchases for companies, manager dashboards, and instructor revenue sharing — the features training businesses pay for and neither rival ships today.
5. **Hybrid with MooWoodle.** One product that runs fully native or syncs orders with WooCommerce, plus a one-click migration from MooWoodle. Turns our installed base into a moat.
6. **Region-ready.** Spanish, Portuguese, German and French at launch; Mercado Pago, Mollie and Razorpay gateways; GST and EU VAT in Pro.

## Free vs Pro features

**Rule for the split: Free must let a solo trainer run a real store with no limits and no transaction fees; Pro sells growth — recurring revenue, scale, B2B and automation.** Free is deliberately richer than Edwiser's entry point so we win installs; Pro leans on features neither rival has (marked ★).

### Free — "a complete store, not a demo"

| Area | Free features |
| --- | --- |
| Catalogue and storefront | Shop page, category filters, search, product page with course summary, syllabus preview, instructor and media; works on Boost, Moove and RemUI; unlimited products and orders |
| Cart and checkout | Multi-course cart, guest checkout that creates the Moodle account, free and paid items in one cart, mobile-first checkout |
| Payments | Every core Moodle payment gateway, plus native Stripe, PayPal and Razorpay; offline / bank transfer with admin approval; 0% fee from us |
| Pricing | One-time price, sale price with dates, free courses through the store |
| Enrolment | Auto-enrol on payment, access duration (lifetime or N days), expiry emails, manual enrol / unenrol from the order |
| Discounts | Coupons: percentage or fixed, expiry, usage limit, per-course or site-wide |
| Tax | One store-wide tax rate, prices shown inclusive or exclusive |
| Orders | Order list, status, manual refund marking, PDF receipt with store branding |
| Learner account | "My purchases" page: orders, receipts, course access, wishlist |
| Emails | Order confirmation, enrolment, receipt; editable templates |
| Reports | Sales by day, by course, top courses, revenue total |
| Platform | Moodle 4.5 LTS to 5.x, Privacy API (GDPR export/delete), capability-based permissions, logs, 4 languages + AMOS translations |
| Migration | Import courses and prices from core "Enrolment on payment" in one click |

### Pro — "grow, automate, sell to businesses"

| Area | Pro features |
| --- | --- |
| Recurring revenue | Subscriptions and memberships (monthly/annual, trials, grace periods, dunning retries, upgrade/downgrade, pause), access synced to subscription status |
| Packaging | Bundles, programs / learning paths with ordered unlock, cohort and group products, course variations (e.g. self-paced vs live) |
| Flexible pricing | Installment plans ★, tiered and quantity pricing, early-bird and scheduled prices, pay-what-you-want, price by country / geo pricing ★ |
| Multi-currency ★ | Several currencies with per-product prices or auto conversion, currency switcher, per-currency gateway routing |
| B2B and seats ★ | Buy N seats, company manager dashboard to assign/reassign seats, bulk enrolment keys, PO and invoice billing, net terms, cohort auto-creation per company |
| Multi-instructor marketplace ★ | Instructor storefronts, commission rules per instructor or course, payout reports and statements, Stripe Connect split payments |
| Conversion tools | Abandoned-cart emails, upsells and order bumps, "customers also bought", countdown sales, gift a course ★, waitlist and seat limits for live sessions |
| Advanced tax and invoicing | EU VAT with VAT-ID validation, India GST with GSTIN on invoices, US sales-tax rules by state, custom invoice numbering and templates, credit notes |
| Refunds | Gateway refunds via API (full/partial) with automatic unenrol, refund policy windows |
| Extra gateways | Mercado Pago, Mollie, PayU, Paystack, Flutterwave, Authorize.net, Square, Apple Pay / Google Pay via Stripe |
| Analytics | MRR, churn, LTV, cohort retention, coupon performance, revenue by instructor, completion vs purchase ★, scheduled email reports, CSV/Excel export |
| Automation and integrations | REST API and webhooks, Zapier/Make, Mailchimp, HubSpot, Slack/Teams alerts, affiliate and referral tracking ★ |
| Moodle-specific power ★ | Moodle Workplace multi-tenant stores, certificate-triggered upsells ("finished A, buy B at 20% off"), sell access to a single activity or section, Moodle mobile app purchase flow |
| AI helpers ★ | Generate product descriptions and SEO text from course content using Moodle's AI subsystem |
| MooWoodle hybrid ★ | Run native, or sync orders and customers with an existing WooCommerce store; one-click migration from MooWoodle |
| Support | Priority support, setup call, white-label option on Agency tier |

**Why this beats both rivals:** Free already covers what most small sites buy Edwiser Starter for, at $0. Against Modern Commerce, Free runs on far more Moodle sites, and Pro adds B2B seats, revenue sharing, installments, multi-currency, GST/VAT invoicing and Workplace support that it does not offer.

## Pricing recommendation

**Price below Edwiser's annual price at every tier, and give Pro buyers a reason Edwiser can't match: all Pro features in every tier, tiers differing only by site count.**

| Plan | Sites | Annual | Lifetime | Includes |
| --- | --- | --- | --- | --- |
| Free | Unlimited | $0 | — | All Free features, community forum |
| Pro Personal | 1 | $149 | $449 | All Pro features, 1 year updates and support |
| Pro Business | 5 | $229 | $649 | All Pro features, priority support, setup call |
| Pro Agency | 25 | $349 | $899 | All Pro features, white-label, partner listing |

Edwiser for comparison: $199 / $279 / $379 per year for 2 / 10 / 20 sites ([pricing](https://marketplace.moodle.com/plugins/4029/prices)).

- **MooWoodle Pro customers** get the native Pro at 50% off for the first year, which turns cannibalisation into an upgrade path.
- **Launch offer:** early-bird pricing for the first 90 days on Moodle Marketplace, while paid listings still get launch traffic.
- **Regional pricing:** consider purchasing-power discounts for India, Latin America and Southeast Asia, where many small sites sit.
- **Avoid** a percentage fee on sales; it is the first objection buyers raise against hosted carts.

## Roadmap and risks

**Ship the free store in about one quarter, then add Pro in two waves, each gated on a demand signal.**

&#91;embedded content: roadmap · 4 phases, 3 gates\]

Dates and gate numbers are proposals to adjust against team capacity. Shipping Free first matters because install counts on Marketplace are the social proof both rivals currently lack.

| Risk | Mitigation |
| --- | --- |
| Modern Commerce gives every feature away free | Compete on reach (4.5 LTS, no Composer), polish and support; put Pro value in B2B, marketplace and integrations it lacks |
| MooWoodle Pro customers switch instead of renewing | 50% upgrade discount; hybrid mode keeps WooCommerce users with us either way |
| Payment bugs cause lost money or duplicate enrolments | Idempotent webhook handling, payment event log, reconciliation report, sandbox test suite per gateway |
| Support load from tax and gateways | Rely on core gateways where possible; ship native gateways only for the top 3; clear docs and setup wizard |
| Moodle UI changes (React, Design System) | Isolate storefront templates; track Moodle's roadmap; test against each release's beta |
| Edwiser bundles RemUI with Store | Theme-neutral design, plus a RemUI-tested skin |
| Moodle HQ adds commerce to core | Build on core payment APIs so any core feature becomes a base, not a replacement |

**Open questions:** team size available for the MVP; whether to keep the MooWoodle brand (e.g. "MooWoodle Store") or launch a new name; which three countries to target first.

## Sources

- [Edwiser Store — Moodle Marketplace listing](https://marketplace.moodle.com/plugins/4029) and [pricing](https://marketplace.moodle.com/plugins/4029/prices)
- [Edwiser Store documentation](https://remui-docs.edwiser.org/edwiser-store)
- [Edwiser: Course Merchant vs Edwiser Store](https://edwiser.org/blog/course-merchant-vs-edwiser-store/)
- [Modern Commerce — Moodle Marketplace listing](https://marketplace.moodle.com/plugins/3955) and [pricing](https://marketplace.moodle.com/plugins/3955/prices)
- [Moodle statistics](https://moodle.org/stats/)
- [Moodle community news: Moodle Marketplace and paid plugins](https://moodle.org/news/)
- [Moodle docs: Enrolment on payment](https://docs.moodle.org/402/en/Enrolment_on_payment) and [Payment gateways](https://docs.moodle.org/404/en/Payment_gateways)
- [enrol\_cart](https://moodle.org/plugins/enrol_cart), [local\_shopping\_cart](https://moodle.org/plugins/local_shopping_cart), [paygw\_stripe](https://moodle.org/plugins/paygw_stripe), [Sebsoft Gateway Payments](https://sebsoft.nl/en/moodle-payment-plugins/)
- [MooWoodle on WP Mayor Plugin Pulse](https://plugins.wpmayor.com/plugin/moowoodle)
