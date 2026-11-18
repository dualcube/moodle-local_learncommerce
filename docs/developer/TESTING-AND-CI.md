# Testing, CI and Releases

How the plugin is tested, what the CI pipeline checks, the coding-standard rules that most often fail it, and how a release zip is built.

## 1. PHPUnit

| File | Tests | Covers |
|---|---|---|
| `tests/order_manager_test.php` | 6 | Free, online and offline orders through `cart`, `checkout`, `order_manager` and `payment\service_provider`; refunds and access |
| `tests/pricing_test.php` | 6 | `pricing::calculate()`: per-line discount, tax, rounding |
| `tests/guest_checkout_test.php` | 10 | `store::guest_checkout_enabled()`, `account_form` validation, `account::unique_username()` |
| `tests/privacy/provider_test.php` | 2 | Export and delete |
| `tests/templates_test.php` | 1 | Every template renders its example without leaking the doc comment |

There is no `tests/importer_test.php` in the free plugin — import moved to LearnCommerce Pro, which has its own test for it. `tests/generator/lib.php` provides only `create_product(array $record)` now (no `create_coupon()` — coupons are Pro's own entity with Pro's own generator):

```php
$generator = $this->getDataGenerator()->get_plugin_generator('local_learncommerce');
$generator->create_product(['courseid' => $course->id, 'price' => 49]);
```

Run them from the Moodle root:

```bash
php admin/tool/phpunit/cli/init.php
vendor/bin/phpunit --testsuite local_learncommerce_testsuite
vendor/bin/phpunit public/local/learncommerce/tests/pricing_test.php   # one file (5.1+ path)
```

Notes for new tests:

- Order tests that complete orders call `$this->preventResetByRollback()`, because `complete_order()` uses delegated transactions.
- Wrap code that sends messages in `$this->redirectMessages()` and assert on the sink.
- Add `@covers` for the classes under test, and keep tests `final`.
- Don't use PHPUnit data providers: CI runs Moodle 4.5 (PHPUnit 9) to 5.2 (newer PHPUnit), and the provider syntax differs. Loop inside one test instead.

## 2. The CI pipeline

`.github/workflows/moodle-plugin-ci.yml` runs on every push and on manual dispatch. The matrix:

| Moodle | PHP | Databases |
|---|---|---|
| 5.2 | 8.4 | PostgreSQL, MariaDB |
| 5.1 | 8.3 | PostgreSQL, MariaDB |
| 5.0 | 8.3 | PostgreSQL |
| 4.5 LTS | 8.1 | PostgreSQL |
| 4.5 LTS | 8.3 | MariaDB |

| Step | Blocking | Notes |
|---|---|---|
| PHP Lint | Yes | |
| Moodle Code Checker (phpcs) | Yes | `--max-warnings 0`: a warning fails the build |
| Moodle PHPDoc Checker | Yes | `--max-warnings 0` |
| PHP Mess Detector | **No** (`continue-on-error`) | Advisory, but keep it clean |
| Mustache Lint | Yes | Renders each template's example and validates the HTML |
| Grunt | Yes | Checks AMD builds; the plugin has none today |
| Validate Plugin | Yes | |
| Check Upgrade Savepoints | Yes | |
| PHPUnit Tests | Yes | |
| Behat | Yes | No feature files yet |

The `create_tag_and_release` job runs only on **manual dispatch**, after the test job passes. It builds the zip and creates a GitHub release tagged `v<release>`.

## 3. Rules that most often fail CI

| Rule | What to do |
|---|---|
| Line length (phpcs) | 132 characters maximum, including in tests |
| Multi-line `if` conditions (PSR-12) | Don't spread a function call over several lines inside `if (...)`; assign it to a variable first |
| Unused parameters | moodle-cs rejects `@SuppressWarnings` tags. For fixed callback signatures, drop trailing unused parameters or `unset()` them with a comment |
| Method names | Lowercase with underscores. Interface methods you can't rename (`isPropagationStopped`) get `// phpcs:ignore moodle.NamingConventions.ValidFunctionName.LowercaseMethod` |
| PHPMD thresholds | Cyclomatic complexity 10, NPath 200, class complexity 50, coupling 13. They trigger **at** the threshold, not above it. Type hints count towards coupling |
| Mustache: `cellpadding` | Use CSS `padding` on the table or cells |
| Mustache: `}}` in doc comments | Write `} }` in JSON examples |
| Mustache: inline handlers | No `onclick`/`onchange`; use `{{#js}}` or AMD |

## 4. Releases

1. Set `$plugin->version` (`YYYYMMDDXX`) and `$plugin->release` in `version.php`, and the version line in `README.md`.
2. Push, wait for CI to pass, then run the workflow manually to release.

The release job builds `learncommerce.zip` with the folder `learncommerce/` at its root (the component's name without the `local_` prefix, as the plugin installer expects), leaves out everything in `exclude.lst` (`.git`, `.github`, `tests`, `docs`, Composer and npm files) and checks the result before publishing. The `docs` folder, including these pages, is never shipped.

## 5. Manual checks before a release

On a clean site with debugging set to DEVELOPER:

1. Run the setup wizard (Store → Payments → Summary); the summary has no failures.
2. Buy a paid course online with a sandbox gateway; the order completes and the buyer is enrolled.
3. Buy a free course; confirm no tax or coupon field appears in the free-only cart (install LearnCommerce Pro separately to test those).
4. Create an account at checkout with self-registration on; confirm the email and pay.
5. Delete a test buyer through **Site administration → Users → Privacy and policies → Data requests**; their orders remain without a buyer.

With LearnCommerce Pro also installed, additionally: approve a bank transfer order and confirm the buyer gets the receipt; apply a percent and a fixed coupon on a two-course cart; refund with and without removing access; check reports.
