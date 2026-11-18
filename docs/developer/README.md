# LearnCommerce Developer Documentation

Code-level documentation for developers who extend or maintain the free plugin (`local_learncommerce`). End-user guides are in [../user](../user/README.md).

## Start here

1. [ARCHITECTURE](ARCHITECTURE.md) - folders, pages, the class map and how a request flows from shop to enrolment.
2. [ORDER-LIFECYCLE](ORDER-LIFECYCLE.md) - cart, checkout, payment callbacks, statuses, enrolment, tasks.
3. [DATABASE](DATABASE.md) - tables and columns.

## By area

| Area | Document | Covers |
|---|---|---|
| Orders | [ORDER-LIFECYCLE](ORDER-LIFECYCLE.md) | `cart`, `checkout`, `order_manager`, `enrolment`, `payment\service_provider`, transactions and messages |
| Money | [ARCHITECTURE](ARCHITECTURE.md#4-class-map), [DATABASE](DATABASE.md) | `product` prices and sales, `pricing::calculate`, rounding, currency. Coupons and tax are implemented in LearnCommerce Pro, applied through the free plugin's `cart_lines` and `tax_settings` hooks |
| Extending | [HOOKS-AND-EVENTS](HOOKS-AND-EVENTS.md) | The nine LearnCommerce hooks, storefront slots, events, core hooks used |
| Output | [OUTPUT-AND-TEMPLATES](OUTPUT-AND-TEMPLATES.md) | Storefront page setup, templates, styles (PDF receipts are a LearnCommerce Pro feature) |
| Configuration | [SETTINGS-SYSTEM](SETTINGS-SYSTEM.md) | Config keys and defaults, the admin tree, capabilities, message providers, tasks |
| Privacy | [PRIVACY](PRIVACY.md) | What is stored, export, deletion |
| Quality | [TESTING-AND-CI](TESTING-AND-CI.md) | PHPUnit, the CI pipeline, coding-standard gotchas, releases |

## Working on the code

There is no build step: the plugin is plain PHP, Mustache and one CSS file, with no AMD modules and no Composer dependencies.

```bash
# Install into a Moodle checkout (5.1+ uses public/local).
ln -s "$PWD" /path/to/moodle/public/local/learncommerce
php /path/to/moodle/admin/cli/upgrade.php --non-interactive

# After changing db/install.xml, db/access.php, db/hooks.php, db/tasks.php or db/messages.php,
# bump $plugin->version in version.php and run the upgrade again.

# PHPUnit (from the Moodle root, after php admin/tool/phpunit/cli/init.php)
vendor/bin/phpunit --testsuite local_learncommerce_testsuite
```

Checklist before a release: `php -l` on changed files, the CI workflow green (phpcs with `--max-warnings 0`, PHPDoc, Mustache lint, PHPUnit, savepoints), and a manual purchase in a clean site with debugging on. See [TESTING-AND-CI](TESTING-AND-CI.md).

## Conventions

- **Namespaces.** Store logic in `local_learncommerce\local`, forms in `\form` and `\settings`, events, hooks, tasks, privacy and payment callbacks in their Moodle-standard namespaces.
- **Configuration** is read through `store::config()` only, so defaults live in one place.
- **Money** is always worked out by `pricing::calculate()` from plain values, so the cart, checkout and stored order agree.
- **Enrolment** always goes through `enrolment` (the course's manual instance). Never call an enrol plugin directly from elsewhere.
- **Output** is Mustache. PHP builds context arrays; `html_writer` is limited to tables, links and short text.
- **Pro and other add-ons** extend the store through hooks and events, never by editing these classes. If an add-on needs a new extension point, add a hook here.

## Generated sections

Tables titled "Columns", "Config keys", "Hooks" and "Class map" were generated from `db/install.xml`, `settings.php`, `db/*.php` and class docblocks. If a description looks stale, fix the source comment and regenerate.
