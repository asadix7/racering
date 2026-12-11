# Atorit automated testing plan, v2: change-impact visibility

Basis: `main` at `d87e4ef52` plus uncommitted work, reviewed 2026-12-10. Inputs: the original plan (`docs/automated-testing-plan.md`, kept as is), a 104-feature catalog, and five exploration reports, with key claims re-checked in the code.

**Nothing in this plan has been run.** No tests, migrations, installs or builds were run, no database was touched and no `.env` was opened. Every statement about runtime behavior comes from reading the code. Items marked *(unverified)* still need a run or an answer from you.

---

## 0. The goal in one paragraph

After any change, whether a one-line SCSS tweak, a controller fix, a package bump or a Laravel/PHP upgrade, you run **one command** and get **one readable report**. The report lists which features (by ID, such as `PAY-03`), which pages, which API responses, which emails/SMS and which screenshots changed, what broke, and which known bugs are still open. Reviewed changes are accepted with a second command. The report is built from cheap whole-project "safety nets" first, then deeper tests added over time.

```
bin/impact quick      # minutes: static snapshots, code analysis, Blade compile, asset build, CSS impact
bin/impact standard   # + fresh test DB, PHPUnit, every-route-per-role matrix, API/mail/SMS/ledger snapshots
bin/impact full       # + browser console crawl, RTL desktop/mobile screenshot diffs, known-bug run
bin/impact accept     # after reviewing the report, make the new snapshots the baseline
```

Output: `build/impact/<timestamp>/report.md` (plus raw diffs and screenshots next to it).

---

## 1. What changed from the original plan

| Original | v2 |
|---|---|
| Coverage built feature by feature, so a full safety net arrives late. | **Whole-surface snapshots first** (routes, middleware, schedule, events, schema, views, API shapes, notifications, assets, screenshots). These catch breakage across the whole project in the first weeks. |
| Test DB isolation was one bullet point. | **A hard gate, done first, enforced three ways**: a separate Docker MySQL, a bootstrap guard that aborts on a wrong DB, and a Docker network with no route to production or the internet. Even `route:list` reads the database at boot, so nothing runs before the gate exists. |
| Assumed PHP and CI. | **Docker-only toolchain** for this Mac. No CI is required: the report is a local pre-deploy gate. CI is optional and comes last. |
| "Fresh migrations" was treated as routine. | **Five verified schema gaps** that a fresh migrate cannot create, each with a specific fix (section 5). |
| No way to tell which feature a failure belongs to. | **Feature-ID tagging** on every test, snapshot entry and screenshot, so the report groups results by feature. |
| No upgrade procedure. | **Upgrade playbook** (baseline, upgrade, diff, triage, accept) and a **change-type to suite matrix**. |
| Known bugs not addressed. | **Known-bug register**: tests assert the correct behavior and run in a separate expected-failure lane. A snapshot never accepts a bug as correct. |
| Defects mentioned in passing. | Prioritized list of **verified** defects, kept separate from **unverified** ones (section 13). |
| Kept from the original | Test layers, domain coverage map, browser journeys, the coverage-register idea and its Definition of Done. They are folded into Phases 5 and 6 and Appendix A. |

---

## 2. Ground truth (verified by reading files)

- Stack: Laravel `v13.45.0`, PHP `^8.3` (platform pinned 8.3.12, `composer.json:87`), PHPUnit `11.5.58`. App still uses the old skeleton (`app/Http/Kernel.php`, `app/Console/Kernel.php`, classic `bootstrap/app.php`), which upgrades tend to break.
- `AGENTS.md:5,33` still says Laravel 8 / PHPUnit 9. `liara.json` says PHP 8.1 (stale).
- Tests: 12 Feature and 11 Unit files. `phpunit.xml` sets **no DB values** (SQLite lines commented out), there is no `.env.testing`, and the default connection is MySQL (`config/database.php:18`). **So the existing tests run against whatever database `.env` points to.** Nine files write rows inside rolled-back transactions. `MatchDeadlineTest` processes every overdue match in that DB, and `CommentReportMigrationTest.php:22` switches the default connection to SQLite without restoring it.
- Machine: `php`, `composer` and `mysql` are not installed. Docker `29.7.2` is installed and its daemon responds. These local images exist: `atorit-php83:latest` (created 2026-12-04, contents unknown), `atorit-php:latest`, `php:8.3-cli`, `mysql:8.0`. Node and npm are installed on the host.
- Assets: custom `build-assets.cjs` (webpack 5 and sass) driven by `asset-sources.cjs`, which writes `public/assets/{css,js}` and `public/mix-manifest.json`. Laravel Mix is gone (`webpack.mix.js` deleted).
- Scheduler (`app/Console/Kernel.php`) runs every minute: `migrate --force` for four named migrations (one moves and deletes chat files), `sitemap:generate --ping`, a chart-data closure with reversed `whereBetween` bounds, `UpdateCompetitionStatusJob`, and `matches:auto-confirm`.
- CSRF exemptions: `api/*`, `callback/*`, `/t/*/action` (`app/Http/Middleware/VerifyCsrfToken.php:14-18`).
- Deploy: manual zip upload to ParsPack (`.claude/skills/deploy/`). `vendor/` is not shipped, so a Composer change needs a server-side install.
- Unknown: the production PHP version, MySQL/MariaDB version, SQL mode and collation. **Ask the host or check cPanel.** These set the versions for the test containers.

---

## 3. Architecture of impact visibility

Five layers, cheapest first. Every layer writes to the same report, tagged by feature ID.

| Layer | What it catches | Cost to build | Where |
|---|---|---|---|
| **A. Static surface snapshots** | Any change to routes/middleware/names, schedule, events/listeners/observers, morph map, config shape, package versions, PHP-level breakage (removed methods/classes), Blade compile errors, asset build output, CSS selectors | Low | `tests/Surface/`, `phpstan.neon`, `tests/tools/` |
| **B. Every-route-per-role matrix** | Status/redirect/exception changes on **every** route for guest, member, organizer, staff without permission, and admin | Low–medium (needs fixtures) | `tests/Surface/RouteMatrixTest.php` |
| **C. Output contract snapshots** | API JSON shapes, outgoing mail/SMS/database-notification payloads, page "fingerprints" (title, h1, forms, main text hash), DB schema | Medium | `tests/Surface/*SnapshotTest.php` |
| **D. Characterization and deep tests** | Money ledgers after scripted scenarios, bracket/ranking outcomes, jobs/commands, then full behavior tests per feature (the original plan's layers) | Medium–high, ongoing | `tests/Characterization/`, `tests/Feature/`, `tests/Unit/`, `tests/KnownBugs/` |
| **E. Browser** | JS console errors and failed asset requests on every page, RTL desktop+mobile screenshot diffs, critical journeys | Medium | `tests/e2e/` (Playwright) |

### 3.1 How snapshots work (one mechanism for everything)

- Each snapshot is a normalized, sorted, pretty-printed JSON or text file committed in `tests/__snapshots__/`. Normalized means volatile values are removed: ids, timestamps, CSRF tokens, hashes, random strings.
- When a run differs, the test writes `<name>.new` next to the file and fails with a diff. Nothing is overwritten.
- `bin/impact accept` (or `UPDATE_SNAPSHOTS=1`) replaces the file with `.new`. Then **`git diff tests/__snapshots__` is the reviewed record of what changed**, and it goes into the commit with the change.
- Implementation: a ~60-line helper `tests/Support/Snapshot.php` (`assertMatchesSnapshot($name, $data, $featureIds)`). No new package is needed. `spatie/phpunit-snapshot-assertions` is an alternative *(unverified: PHPUnit 11 compatibility)*.
- Each snapshot entry carries its feature ID(s), so the report can say "`/api/tournaments` response lost key `price` → PUB-02, API-03".

### 3.2 Feature-ID tagging

- PHPUnit: `#[Group('PAY-03')]` and `#[Group('P0')]` on every test class or method. Existing tests get tags in Phase 2 (mapping in Appendix A).
- Routes: `tests/feature-map.php` maps route URI and method to feature ID. Generate it once from the catalog's route appendix (320 routes, all mapped), then keep it up to date by hand. A test fails if a route has no feature ID, so new routes cannot go untracked.
- Views: `tests/feature-map.php` also maps view folders to feature IDs (catalog section 2.4) and lists the shared layouts that affect many features (`frontend/layouts/helmet`, `header2`, `global-scripts`, `frontend/layouts/master`, `frontend/dashboard/layouts/master`, `admin/layouts/*`).
- Playwright: put the tag in the title, e.g. `test('@PAY-03 paid entry', …)`, and give screenshot names a feature prefix.
- The report reads JUnit XML plus snapshot `.new` files plus `feature-map.php` and prints a per-feature table: **broken / changed / unchanged / not covered**.

### 3.3 Known bugs: record, never bless

- `tests/known-bugs.php` lists `KB-01 … KB-nn`: feature ID, file:line, a one-line description, and the test that reproduces it.
- Each known bug gets a test in `tests/KnownBugs/` that asserts the **correct** behavior, tagged `#[Group('known-bug')]` and `#[Group('KB-07')]`. The gate run excludes the group (`--exclude-group known-bug`). A separate lane runs it, and the report shows "still broken" or **"now passing: fixed? remove from register"**.
- Characterization tests that pass through buggy code record the current output with a `// KB-07: current behavior is wrong` comment next to that assertion. When the bug is fixed, that snapshot changes on purpose and the report links it to the KB.
- Rule: if a snapshot diff matches a known bug's wrong behavior, the `.new` file is **not** accepted. Fix the bug or leave the test failing.
- Broken routes (section 13) appear in the route matrix as `500 KNOWN-BUG KB-xx`, not as an expected status.

---

## 4. Phase 0: safety gate and toolchain (hard prerequisite; do this before running anything)

Nothing may run until all four parts exist. This includes the existing tests, `route:list` and `view:cache`, because `AppServiceProvider` reads the `options` table at boot.

### 4.1 Separate test database in Docker

Proposed `docker-compose.test.yml` at the repo root (sketch):

```yaml
services:
  mysql-test:
    image: mysql:8.0            # set to the production engine/version once known (MariaDB if the host uses it)
    environment:
      MYSQL_DATABASE: atorit_test
      MYSQL_ALLOW_EMPTY_PASSWORD: "yes"   # reachable only on the internal network, data on tmpfs
    tmpfs: [/var/lib/mysql]
    command: --sql-mode="" --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci  # match production (unverified values)
    networks: [testnet]
  php:
    build: docker/test           # php:8.3-cli + pdo_mysql gd intl zip bcmath exif pcntl
    working_dir: /app
    volumes: [".:/app"]
    env_file: .env.testing       # real env vars override .env (Laravel loads env immutably)
    networks: [testnet]
networks:
  testnet:
    internal: true               # no internet, no route to production DB or providers
```

- `docker/test/Dockerfile`: pin the PHP minor to production once known. Reuse `atorit-php83` only after checking what it contains *(unverified)*.
- Composer installs run in a separate step **with** network access: `docker compose -f docker-compose.test.yml run --rm --network bridge php composer install`. The existing `vendor/` may have been built on macOS, so reinstall inside the container.
- Add a second database, `atorit_e2e`, for browser tests (Phase 5).

### 4.2 Force the test environment

- New `.env.testing`, committed, with **no secrets**: `APP_ENV=testing`, `DB_HOST=mysql-test`, `DB_DATABASE=atorit_test`, `DB_USERNAME=root`, empty password, `BROADCAST_DRIVER=log`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`, `CACHE_DRIVER=array`, and empty provider keys.
- `phpunit.xml`: add `<env name="DB_DATABASE" value="atorit_test" force="true"/>` (also host and connection), and change `bootstrap` to `tests/bootstrap.php`.
- `bootstrap/cache/config.php` must not exist during tests, because a cached config ignores env. The guard checks for it.

### 4.3 Bootstrap guard: `tests/bootstrap.php`

Before any test runs, abort unless all of these hold:
- the default connection is `mysql` (or the configured SQLite for isolated tests), and `database` matches `/^atorit_(test|e2e)$/`
- the host is `mysql-test` or `127.0.0.1` with the compose port
- `bootstrap/cache/config.php` is absent
- `APP_ENV` is `testing`

The base `TestCase::setUp()` repeats the check at runtime (`DB::connection()->getDatabaseName()`) because a test can switch connections. Also add `Http::preventStrayRequests()` there.

### 4.4 External providers: fake by default, network-blocked as backstop

A real SMS key is hardcoded at `config/app.php:116`, so an empty env does **not** stop real sends. The internal Docker network is the only guarantee that holds when a fake is missed.

| Provider | Used by | Test strategy |
|---|---|---|
| IDPay via shetabit/payment + custom `Drivers/Idpay` | PAY-01..07, TRN-02/04 | Existing patterns: `Payment::shouldReceive` (TicketPaymentSecurityTest) and Guzzle `MockHandler` (IdpayCompatibilityTest). Add a `FakeGateway` helper with purchase/verify outcomes: success, fail, replay, timeout. |
| IPPanel SMS, Kavenegar | AUTH-02/03, PAY-08/09, NOT-02, TRN-03/07 | In `TestCase`, bind `SmsChannel` and `SMSService` to recording fakes. The fakes capture recipient and text for **SMS payload snapshots** (section 6.4) and count wallet debits. |
| SMTP | NOT-04, OTP mail | `MAIL_MAILER=array` (already set). Mail payload snapshots. |
| Socialite (Google/Facebook/Discord) | AUTH-04 | Mockery on the `Socialite` facade. Whether this Socialite version has a built-in fake is *(unverified)*. |
| Pusher/Soketi | TRN-15, COM-06, INF-05 | `BROADCAST_DRIVER=log` for PHPUnit. Assert dispatches with `Event::fake([CompetitionUpdated::class, …])`. Channel auth tested through `/broadcasting/auth`. |
| Web push (minishlink) | NOT-03 | Bind a fake `WebPushService`. |
| Sitemap ping, Google Analytics | CNT-05, ADM-01 | Run `sitemap:generate` without `--ping` in tests. Turn analytics config off. |
| map.ir, CDNs (TinyMCE, fonts) in the browser | PUB-03, editors | Playwright `page.route` stubs. The internal network blocks the rest, and the report lists blocked requests. |

### 4.5 Fix two test-hygiene problems before the first run

- `tests/Feature/CommentReportMigrationTest.php:22`: restore the previous default connection in `tearDown()`.
- Remove `tests/Unit/ExampleTest.php` (asserts `true`). Keep `tests/Feature/ExampleTest.php` until the route matrix replaces it.

**Phase 0 exit criteria**
1. `docker compose -f docker-compose.test.yml run --rm php php -r 'echo PHP_VERSION;'` prints the pinned version.
2. A deliberate negative test passes: running with `DB_DATABASE=atorit` (any non-test name) **aborts in the guard before the app boots**.
3. A deliberate `curl https://example.com` from the `php` container fails, which proves there is no outbound route.
4. You have confirmed the production PHP version, DB engine/version, SQL mode and collation, and pinned them in compose.

---

## 5. Phase 1: a schema the tests can build, plus a baseline seed

### 5.1 Verified fresh-migrate gaps

Code uses these, but no migration creates them:

| Missing | Used at | Effect on a fresh DB |
|---|---|---|
| table `announcement` | `app/Models/Announcement.php:11`, `Frontend/CompetitionController.php:227`, `app/Support/CompetitionLive.php` | Tournament page (PUB-03) fails |
| table `fake_matches` | `app/Models/FakeMatch.php`, `Dashboard/CompetitionController.php:578`. The only migration (`2026_11_12_000001`) is guarded by `hasTable` and creates nothing | Manage-tournament pages fail |
| columns `chats.creator_id`, `chats.receiver_id` | `app/Models/Chat.php:19-20`, `api/ChatController.php:456-457,557` | Chat (COM-06) fails or denies access |
| column `orders.wallet_used` | `app/Models/Order.php:39,51`, `CallbackController.php:400`, `S/Order/OrderService.php:54,143` | Combined payment/refund (PAY-04) fails |
| table `complaint_categories` | model only, no usage found | none (record only) |

The last three were found because `tests/Support/verify-laravel9-mysql.sh:51-54` adds them by hand.

**Fix.** Take column definitions from production, not by guessing:
1. Export a **schema-only** dump from production: phpMyAdmin → Export → Structure only, no data. Save it outside the repo or in `tests/fixtures/prod-schema.sql`. It holds no rows, but review it before committing.
2. Add guarded repair migrations, for example `database/migrations/2026_12_xx_000001_create_announcement_table_if_missing.php`, `…_create_fake_matches_table_if_missing.php`, `…_add_chat_participants_and_order_wallet_used_if_missing.php`. Each uses `if (!Schema::hasTable/hasColumn)`, so it does nothing on production.
3. On production these run only when you migrate manually after deploying (the scheduler only migrates its four hard-coded paths).

### 5.2 Schema snapshot and production parity

- `tests/Surface/SchemaSnapshotTest.php` reads `information_schema` (tables, columns with type/null/default, indexes, foreign keys) after the fresh migrate and compares it with `tests/__snapshots__/schema.json`. Any migration change shows up as a readable diff.
- Once in Phase 1, and again before each upgrade, load `prod-schema.sql` into a scratch database in the same container and compare its snapshot with the fresh-migrate snapshot. Every difference is either fixed with a migration or listed as accepted. Known expected differences: foreign keys intended but never created (`->references()->on()` without `->foreign()` in `2022_02_13_093157_invites.php:19-20`, `2022_05_21_155745_financials.php:19`, `2022_06_11_034637_cards.php:19`, `2022_06_11_034806_identity.php:19`, `2022_03_28_095357_media.php:19`).

### 5.3 Seeds

- `database/seeders/DatabaseSeeder.php:19-32` references non-existent `Cat` and `Movie` models, so leave it alone in tests.
- New `database/seeders/TestBaselineSeeder.php`, deterministic with fixed ids:
  - `options`: about 25 keys read at boot (`AppServiceProvider::cacheOptions`) with safe test values. Take the key list from `OptionsSeeder` and from `verify-laravel9-mysql.sh`.
  - `countries` id 1, provinces/cities sample, games/consoles/categories, `chart_data` rows for chart 1, Spatie roles/permissions, and `privileges` from route names.
  - **One user per role**: guest (none), member, member with a verified identity and card, organizer (Pro), delegate (accepted, limited permissions), restricted (FULL_BLOCK), staff ADMIN with no permissions, staff ADMIN with selected permissions, GOD admin.
  - **One tournament per state and format**: draft, pending review, published with registration open, running elimination/league/group, finished, cancelled, private, paid and free.
  - Content: published and draft blog post, page, FAQ, rule, tweet, comment, ticket, chat between two members, short link.
- Factories: add `CompetitionFactory`, `ParticipantFactory`, `OrderFactory`, `TweetFactory`, `TicketFactory`, `ChatFactory` as needed. Only `UserFactory` exists today.
- Runner flow: `migrate:fresh --seed --seeder=TestBaselineSeeder` once per run, then tests keep using `DatabaseTransactions`. Existing tests stay compatible and runs stay fast.

### 5.4 Run the existing suite for the first time

`bin/impact standard --only=phpunit` → record pass/fail per test in `tests/__snapshots__/baseline-phpunit.json`. Sort each failure into **setup** (missing fixture) or **app** (real regression). App failures become KB entries.

**Phase 1 exit criteria:** fresh migrate and seed succeed in the container. The schema snapshot is committed, and the production diff is resolved or explained. The existing 23 test files have a recorded baseline with every failure classified.

---

## 6. Phase 2: whole-surface safety nets (most of the value)

Build the pieces in this order. Each one is a test in a new `Surface` suite (add `<testsuite name="Surface">` to `phpunit.xml`).

### 6.1 Static snapshots (layer A)

| Snapshot | Source | Catches |
|---|---|---|
| `routes.json` | `Route::getRoutes()`: method, URI, name, action, **resolved middleware list**, where-constraints | Renamed routes. These also **remove ADMIN access**, because `Privileges` middleware matches route names. Dropped auth/throttle middleware, changed load order (`/api/{slug}` shadowing) |
| `schedule.json` | `Schedule` events: command, expression, overlap flag | Lost or changed cron jobs (JOB-01..06) |
| `events.json` | `Event::getRawListeners()` and observers from `EventServiceProvider` | Lost listeners, such as bracket creation `CreateEliminationMatch` or the ledger observers |
| `morph-map.json` | `Relation::morphMap()` | Renamed aliases that orphan stored polymorphic rows (PAY, COM, tickets, meta) |
| `config-shape.json` | Config **keys only**, plus whitelisted non-secret values (drivers, timezone, locale, session flags, CSRF exceptions). **Never values of keys/secrets** | Config renamed across Laravel versions, session `same_site` changes |
| `container.json` | Concrete class resolved for ~30 key abstracts (`CommandHandler`, payment, SMS, `Kernel`s) | Changed bindings after package upgrades |
| `packages.json` | `composer show --locked --format=json` and `npm ls --json --depth=0`, name and version only | Exactly which dependencies moved |
| `about.json` | `php artisan about --json` (versions, drivers) with paths stripped | Environment drift |
| PHP lint | `find app config database routes -name '*.php' -exec php -l` | Syntax that a new PHP version rejects |
| **PHPStan/Larastan** | `phpstan.neon` at level 1–2, with today's errors in `phpstan-baseline.neon` | Calls to removed or renamed framework/package methods **anywhere**, including code without tests. It would already flag the broken routes and `User::checkouts()` → missing `Checkout`. For upgrades this is the cheapest whole-project net. Only **new** errors appear in the report |
| Blade compile | `php artisan view:cache` (compiles every view), then `view:clear` | Syntax errors and unknown components in all ~300 views *(component resolution at compile time unverified)* |

### 6.2 Every-route-per-role matrix (layer B)

`tests/Surface/RouteMatrixTest.php`:
- **Every GET route** × roles {guest, member, organizer, delegate, restricted, staff-no-perm, GOD}. Route parameters come from `tests/Support/RouteParams.php`, which maps parameter names (`{slug}`, `{id}`, `{username}`, `{competition_id}`, `{ticket_id}`, `{code}` …) to seeded records. Each cell records status, normalized redirect target, exception class (with `withoutExceptionHandling` off), and the number of DB queries.
- **Every POST/PATCH/DELETE route** as guest with an empty body: expect 302 to login, 401, 419 or 422. This finds unauthenticated writes and CSRF changes cheaply. It does not exercise business logic.
- Result: `route-matrix.json`, about 320 routes × 7 roles. One diff line looks like `GET /dashboard/wallet [member] 200 → 500 (Error) · PAY-06`.
- **Excluded** with the reason recorded: `GET /test` (writes `users.rank`, KB), `GET /dev-login/{id}` (local only), logout routes (run last), state-changing GETs (block/unblock, withdrawal, ban delete, admin tournament delete, cancelWithdraws). Those get dedicated tests instead.
- Query count per cell catches N+1 regressions and lazy-loading changes after upgrades. The report shows only changes above ±20 %.

### 6.3 Page fingerprints (layer C, HTML)

For every 200 HTML response in the matrix, store a fingerprint: `<title>`, `<html dir>`, first `h1`, form actions and methods, the list of `mix()` asset URLs without the `?id=`, link count, and a hash of the visible main text with dates and numbers masked. File: `pages.json`. A Blade or controller change then shows **which pages' content or forms changed**, without a browser.

### 6.4 Output contracts (layer C)

| Snapshot | How | Features |
|---|---|---|
| `api/*.json` | Every `/api/*` route (JWT routes with a JWT; session-auth `/api/*` in `routes/web.php` with a session) → **shape**: keys, types, list item shape, status code, plus pagination meta. Values only where stable (seeded) | API-01..04, PUB-02, COM-03/06, PAY-01 |
| `notifications/*.json` | For each class in `app/Notifications/**`, build it with a seeded notifiable and fixture models, then snapshot `via()`, `toMail()` rendered (subject, text body with links normalized), `toArray()/toDatabase()`, SMS text | NOT-01..04, TRN-03/07/11, MAT-02, PAY-08 |
| `mail/*.txt` | Rendered `resources/views/mail/*` with fixture data | AUTH-02/03, NOT-04 |
| `sms-log.json` | Recording SMS fake, captured during the route matrix and characterization runs: recipient role, template, text with digits masked, and the sender wallet debit | NOT-02 |
| `broadcasts.json` | Event name, channel, payload keys | TRN-15, COM-06 |

### 6.5 Assets and CSS impact (layer A, no PHP needed)

- `npm ci && npm run prod` must succeed. Snapshot the output file list, byte sizes (flag > ±5 %) and `mix-manifest.json` keys. Also check that every file that views reference with `asset()`/`mix()` exists. Three are missing today: `assets/js/persian-date.min.js`, `assets/img/icon-192.png`, `assets/css/styles.css` (KB entries).
- **CSS impact** (`tests/tools/css-impact.mjs`, Node on the host): build before and after, format both `style.css` files with postcss, and diff them **by selector**. Changed selectors → class names → grep `resources/views` and `resources/js` → Blade files → feature IDs via `feature-map.php`. One report line looks like: "`.tournament-card .price` changed → `components/tournament-card.blade.php`, used on `/tournaments`, `/`, `/g/{slug}` → PUB-01/02/04". This checks the CLAUDE.md impact rule mechanically for every CSS change.
- JS: list the order of concatenated sources in `app.js`/`header.js`. One thrown error stops every later file, so the browser crawl in 7.1 is the real check.

**Phase 2 exit criteria:** `bin/impact quick` and `bin/impact standard` run end to end. All snapshots are committed. A deliberate test change, such as renaming one admin route or removing one CSS rule, shows up in `report.md` under the right feature ID.

---

## 7. Phase 3: browser safety nets (layer E)

Runner: Playwright in its pinned official Docker image (`mcr.microsoft.com/playwright:<version>`) on the same internal network. The fixed fonts and renderer keep screenshots stable. The app runs in the `php` container (`php artisan serve --host=0.0.0.0`) against `atorit_e2e`, seeded with `TestBaselineSeeder`. Location: `tests/e2e/`.

### 7.1 Console and network crawl: `tests/e2e/crawl.spec.ts`

- URL list = all 200 GET pages from `route-matrix.json`, per role. Logins use the real login form with seeded users and are saved as `storageState` per role.
- For each page, record: uncaught exceptions, `console.error`, failed or 4xx/5xx requests (missing assets), requests the network blocked, `html[dir]` (must be `rtl`), and horizontal overflow at 390 px width.
- Snapshot: `tests/__snapshots__/console.json`, per page per role. New errors show in the report with feature IDs.

### 7.2 RTL screenshot diffs: `tests/e2e/visual.spec.ts`

- About 40 high-value pages at 1440×900 and 390×844: home, tournament list/detail (each format and state), iframe, game, rankings, profile, blog/single, login/register, onboarding, dashboard home, wallet, payments, my matches, create/manage tournament, tickets, chats, admin dashboard/users/settings/review.
- Make them stable with: a fixed clock (a test-only middleware, registered only when `APP_ENV=e2e`, that reads `E2E_NOW` and calls `Carbon::setTestNow`), seeded data, CSS that disables animations (AOS, Swiper autoplay, transitions), and masks for remaining dynamic regions (relative times, counters, captcha).
- Baselines live in `tests/e2e/__screenshots__/`, with a diff threshold of `maxDiffPixelRatio` about 0.002 *(tune after the first runs)*. The report embeds before/after/diff images.

### 7.3 Critical journeys (from the original plan, in this order)

1. `@TRN-01 @TRN-03` draft → submit → admin approves → guest sees it.
2. `@TRN-04 @PAY-03` paid entry through the gateway stub → receipt → reload.
3. `@TRN-10 @MAT-03` entry → draw → two participants submit/confirm in separate contexts → advancement.
4. `@MAT-04 @MAT-05` disputed result → organizer resolves.
5. `@TRN-09` delegate invited → allowed and denied actions → revoked.
6. `@TRN-06 @PAY-*` organizer cancels → refunds visible.
7. `@ACC-03 @SUP-01 @COM-06` ticket with attachment, private-file access denial for a stranger.
8. `@ADM-03 @AUTH-05` new staff role → allowed/denied admin pages.

The gateway stub is a small route served only when `APP_ENV=e2e`, which emulates the IDPay redirect and callback with chosen outcomes.

**Phase 3 exit criteria:** `bin/impact full` produces console and screenshot sections. Two consecutive runs with no code change produce **zero** diffs, which proves the results are stable.

---

## 8. Phase 4: characterization before any upgrade (layer D)

These tests record what the system does now, so an upgrade that changes a result shows up as a diff even where nobody wrote a specific assertion.

### 8.1 Ledger scenarios: `tests/Characterization/LedgerScenarioTest.php`

Each scenario runs real code paths with fakes at the edges. Afterwards it dumps a **normalized ledger** (`users.wallet`, gift-wallet meta, `wallet_transactions`, `frozen_assets`, `orders`, `orderables`, `financials`, `site_earn_log`, `participants`, with ids replaced by seeded labels) to `ledger/<scenario>.json`:

- Organizer creates a paid tournament from the wallet: commission plus prize freeze plus cancel-fee freeze (TRN-02), and the same through prepay with the gateway.
- Ticket by wallet, by gateway (success/fail/replay), by combined payment, and with the gift-wallet weekly cap (PAY-01..05, TRN-04).
- Pending order goes stale (PAY-05). Records KB for the abandoned combined payment.
- Participant withdraws before the window, inside it, and after the start (TRN-05; records KB-02).
- Organizer cancels with N paid entrants (TRN-06). Admin rejects a pending tournament (TRN-03 refund).
- Finish with vacant prizes, then run `competitions:return-unawarded-prizes --apply` twice (TRN-12).
- Wallet top-up with/without cashback and discount (PAY-06). Pro purchase (PAY-07).
- Payout request → admin approve, and → admin reject (PAY-08, ADM-04). Gift transfer (PAY-09; KB-01 for the negative case).
- Coupon create → use → delete (PAY-11). SMS notification debit (NOT-02).

### 8.2 Tournament engine

- Draws: the `shuffle` randomness source is *(unverified)*. Elimination, groups and league with 2, 3, 5, 8, 9 and 16 entrants. Assert **invariants** (every entrant placed once, byes count, no duplicate pairings, league round-robin complete), and snapshot the full structure only if the RNG can be seeded.
- Result flows: propose → confirm/reject → organizer override, then advancement and `users.rank` deltas (MAT-03, UniversalRanking). Snapshot the resulting bracket and rank table.
- `UpdateCompetitionStatusJob` across a grid of (status, approval, `start_at`, `end_at`, now). This records KB-16: drafts are included, and a null `start_at` becomes FINISHED.
- `matches:auto-confirm` with and without `--dry-run` at fixed clocks (extends the existing `MatchDeadlineTest`).

### 8.3 Upgrade-sensitive helpers

Table-driven unit tests with snapshot output for: Jalali formatting/parsing (morilog, verta), `priceCurrencyCorrection` and money formatting, Carbon diffs used for deadlines/OTP/refund windows (`diffInHours` behavior changed across Carbon majors), `allow_to_create_tournaments` (KB-18), HTML purifier output for a fixed set of hostile inputs (`CleanHtml`), and the shapes of `uploadMedia`/`cropper` output (Intervention 3).

**Phase 4 exit criteria:** every P0 money feature (TRN-02/04/05/06/12, PAY-01..12, NOT-02, ADM-04) has at least one ledger scenario. The engine invariants pass. Known bugs are registered.

---

## 9. Phase 5 and later: deep coverage per feature (the original plan, by priority)

Work through Appendix A in priority order: P0 (45 features), then P1 (29), then P2 (30). For each feature, aim for the original plan's Definition of Done: an authorized success case, a denied role, validation, resulting state, side effects, and replay/concurrency where money moves. Keep the original layer choices: Unit for rules, Feature for HTTP, Integration (`tests/Integration/`, real MySQL with separate connections) for locks and concurrency (defects 6 and 20), contract tests for providers, and Vitest only for complex JS widgets (bracket, chat, Jalali inputs) once the crawl is green.

Mark each register row: `none → surface → characterized → covered`.

---

## 10. Change type → what to run

`Q` = `bin/impact quick`, `S` = `standard`, `F` = `full`. ✓ = must look at that section of the report.

| Change | Run | Look first at |
|---|---|---|
| SCSS/CSS only | Q + screenshots only (`bin/impact full --only=visual`) | CSS impact list, screenshot diffs on the affected pages, mobile and RTL |
| JS in `resources/js` | Q + crawl + journeys touching that page | console.json, journeys |
| Blade view or partial | S + crawl + visual | pages.json, view compile, screenshots. Shared layouts (`helmet`, `header2`, `global-scripts`, masters) → full |
| Controller, request, route | S | route-matrix, routes.json (names/middleware), API shapes, related KB lane |
| Model, observer, listener, trait | S + characterization | events.json, ledger snapshots, notification payloads |
| Migration | S, plus the production-schema diff | schema.json, prod parity, ledger |
| Money code (`app/Services/{Order,Payment}`, `CallbackController`, `PaymentsController`, wallet traits) | F | ledger snapshots, Integration concurrency, KB lane |
| `options` keys / `AppServiceProvider` / config | S | config-shape, route matrix (boot failures show as 500s everywhere) |
| Composer package minor/patch | S + PHPStan | packages.json, PHPStan new errors, area-specific suites (see catalog section 3) |
| npm package | Q + F (visual, crawl) | asset build, CSS impact, console.json |
| **Laravel minor/major, PHP version** | F + upgrade playbook (section 11) | everything |
| DB engine/version | S on the new container image, plus the prod-schema diff | schema.json, ledger, query counts |
| Pre-deploy (any) | at least S. F if money, layouts or upgrades changed | the whole report summary |

---

## 11. Upgrade playbook (Laravel, PHP, major packages)

1. **Baseline on the current version.** On a clean branch, run `bin/impact full`. Everything must be green or already listed as KB. Commit snapshots. Tag `pre-upgrade-<name>`.
2. **Read the upgrade guide.** List the expected breaking items next to catalog section 3 (old skeleton: Kernels, `$routeMiddleware`, `RouteServiceProvider`; Carbon; Spatie permission; tymon/jwt; shetabit; laravel/ui; intervention).
3. **Upgrade in the container only.** Bump the PHP image or `composer.json`, then `composer update <scope> -W` with network access. Update the `config.platform.php` pin.
4. **Run `bin/impact full`.** Expect diffs. Triage every one in `report.md` into:
   - **Intended** (e.g., a new framework default): accept.
   - **Regression**: fix the code and rerun.
   - **Exposes a known bug**: leave it failing and update the KB entry.
   - **Snapshot too strict** (noise): improve normalization. Do not just accept it.
5. **Check against production.** Run `standard` against a database loaded from `prod-schema.sql` with the repair migrations applied, to catch upgrade failures specific to production. A sanitized data dump would be better still, but only if you produce it and confirm it has no personal data.
6. **Accept.** `bin/impact accept`, then commit code and snapshot diffs together. The commit message lists the features that changed on purpose.
7. **Deploy checklist.** Server PHP version matches. Run `composer install --no-dev` on the server (the deploy package does not include `vendor/`), run migrations, clear config/views, and smoke-check `/`, `/login`, `/admin` and one tournament page by hand.

---

## 12. `bin/impact`: what it does

A bash script (`bin/impact`) wraps `docker compose -f docker-compose.test.yml`:

```
quick:     guard → php -l → phpstan → Surface static snapshots (routes, schedule, events, morph, config, container, packages, about)
           → view:cache → npm ci && npm run prod (host) → asset/CSS impact
standard:  quick + migrate:fresh --seed=TestBaselineSeeder → schema snapshot
           → phpunit --testsuite Surface,Unit,Feature,Characterization --exclude-group known-bug --log-junit
           → phpunit --group known-bug --log-junit (expected-failure lane)
full:      standard + php artisan serve (e2e DB) → playwright crawl, visual, journeys
report:    node tests/tools/impact-report.mjs → build/impact/<ts>/report.md
accept:    move every *.new over its snapshot; playwright --update-snapshots for reviewed screenshots
```

**`report.md` layout**
1. One-line verdict: `12 features changed, 2 broken, 0 new console errors, 3 known bugs still open, 1 KB now passing`.
2. Per-feature table, sorted P0 first: ID · status (broken/changed/ok/uncovered) · evidence links.
3. Broken: failing tests with feature IDs and the first assertion message.
4. Changed: snapshot diffs grouped by type (routes, matrix, pages, API, notifications, schema, ledger, packages, CSS selectors → views).
5. Browser: new console errors and failed requests, screenshot diffs (thumbnails).
6. Known-bug lane: still failing / now passing.
7. Not covered: features touched by the diff (via `git diff --name-only` → feature map) that only have surface coverage.

Add `build/` to `.gitignore`. The report helper runs on host Node, so it needs no PHP.

Optional, last: once the repository is on GitHub, a GitHub Actions workflow that runs `bin/impact standard` on push. The same compose file works there. The deploy skill can then require "latest `report.md` verdict green or reviewed" before packaging. That is a later edit to `.claude/skills/deploy/SKILL.md`, not part of this plan's first steps.

---

## 13. Defects

### 13.1 Verified, prioritized

Static reading only, nothing executed. Items marked ★ were re-checked in code during this review, the rest come from the earlier verified pass. Each becomes a `KB-xx` test.

| # | Sev | Defect | Location | Feature |
|---|---|---|---|---|
| KB-01 ★ | Critical | **Negative gift transfer increases the sender's withdrawable wallet.** `requestAmount` is `required|integer` with no `min`; later `wallet -= value` | `C/Dashboard/PaymentsController.php:114`, `:396-399` | PAY-09 |
| KB-02 ★ | High | **Withdrawal refunds after the tournament started**: refund window uses absolute `diffInHours`, only guard is "not ended" | `app/Models/Competition/Competition.php:545-551`, `CC/User/TournamentWithdrawalPolicyCommand.php:52-55,76-81` | TRN-05 |
| KB-03 ★ | High | **Public `GET /test` writes `users.rank`** for ids 101/202 and dumps internals | `routes/web.php:51`, `S/RankingService.php:80-81` | INF |
| KB-04 | High | Abandoned combined payment: wallet debited before redirect, stale order flipped to FAILED on read, no refund unless callback is hit | `S/Payment/CombinedPayment.php:56-76`, `app/Models/Order.php:83-108`, `CallbackController.php:398` | PAY-04/05 |
| KB-05 | High | Observers use the session user: the organizer's frozen-asset `financials` row is attributed to the buyer, and a callback without a session throws `\Error` (not caught by `catch (\Exception)`) | `app/Observers/FrozenAssetsObserver.php:25`, `OrderObserver.php:17`, `Competition.php:654-669`, `CallbackController.php:86` | PAY-03, TRN-04 |
| KB-06 ★ | High | CSRF exemptions on cookie-authenticated money and state routes (`/api/pay`, ticket purchase, chat, follow); `same_site => null` | `VerifyCsrfToken.php:14-18`, `config/session.php:200` | PAY-01, TRN-04, COM-03/06 |
| KB-07 | High | Payout request and coupon freeze: balance check and debit without row lock (double spend under concurrency) | `PaymentsController.php:251-318,380-410`, `S/Vip/DiscountCodeVIPService.php:92-110` | PAY-08/11 |
| KB-08 | High | Payout OTP: 4 digits, no attempt counter, no route throttle | `PaymentsController.php:281-295`, `routes/dashboard.php:85` | PAY-08 |
| KB-09 | High | Coupon reusable across pending orders: reservation commented out, `reservedCode()` has no caller | `S/DiscountService.php` (`handeDiscountCodeCalculate`, `:152`) | PAY-11/12 |
| KB-10 | High | Credentials in the repo (rotate them, move to env; values not reproduced here) | `config/app.php:116`; `C/Admin/SettingController.php:26`; `config/payment.php:59-60,115` (may be placeholders); `config/mail.php:49` (commented); `resources/views/frontend/dashboard/layouts/master.blade.php:194` | INF |
| KB-11 ★ | High (testability) | Fresh schema missing `announcement`, `fake_matches`, `chats.creator_id/receiver_id`, `orders.wallet_used` | section 5.1 | PUB-03, TRN-10, COM-06, PAY-04 |
| KB-12 ★ | Medium | Scheduler runs `migrate --force` and `sitemap:generate --ping` every minute; chart closure has reversed `whereBetween` bounds and ungrouped `orWhere` | `app/Console/Kernel.php:41,43,50,64` | JOB-03/04/05 |
| KB-13 | Medium | `UpdateCompetitionStatusJob` includes drafts/unapproved; null `start_at` → FINISHED | `app/Jobs/UpdateCompetitionStatusJob.php:36-52` | JOB-01 |
| KB-14 | Medium | Guest `POST /u/{username}/action` crashes (null user in `is_phone_active`) | `ProfileController.php:119`, `app/Helpers.php:484-486` | COM-02 |
| KB-15 | Medium | `GET /dashboard/tournament` has no auth and dereferences `auth()->user()` | `routes/web.php:214` | DASH-01 |
| KB-16 | Medium | `rejectResult` has no lock/transaction (confirm has one) | `S/Match/MatchResponseService.php:630-643` | MAT-03 |
| KB-17 | Medium | SMS debit without lock, only checks `wallet > 0`; unsigned column plus non-strict mode clamps overdraft to 0 | `app/Traits/NotifiableSmsTrait.php:96-105`, `database/migrations/2021_05_22_074429_users.php:43` | NOT-02 |
| KB-18 | Medium | `allow_to_create_tournaments()` operator precedence: any truthy option allows | `app/Helpers.php:492-502` | TRN-01 |
| KB-19 | Medium | Broken routes (method missing): `GET /tournament/{unique_id}/participate`, `POST /dashboard/tournaments/terms`, `GET /api/tournaments/{slug}`, `POST /api/tournaments/{id}/action`, `ANY /api/chat/archive` | `routes/web.php:559,552`, `routes/dashboard.php:177`, `routes/api.php:24-25` | TRN-04, TRN-01, PUB-02, COM-06 |
| KB-20 | Medium | State-changing GETs: block/unblock, tournament withdrawal, cancel withdraw, admin tournament delete, blog comment delete | `routes/web.php:463-464,473`, `routes/dashboard.php:86,155`, `routes/admin.php:237` | COM-05, TRN-05, PAY-08, ADM-08, CNT-02 |
| KB-21 | Low | Inactive-user job filters to user id 10 | `app/Jobs/SendInactiveUserNotificationJob.php:38` | JOB-06 |
| KB-22 | Low | SMS falls back to a hardcoded phone number | `app/Traits/NotifiableSmsTrait.php:55` | NOT-02 |
| KB-23 | Low | `dd()` on OTP send failure | `S/SMSService.php:74` | AUTH-02 |
| KB-24 | Low | `DatabaseSeeder` uses non-existent `Cat`/`Movie` | `database/seeders/DatabaseSeeder.php:19-32` | INF-02 |
| KB-25 | Low | `config/visits.php:14` names an undefined connection `laravel-visits` | | ADM-01 |
| KB-26 | Low | Views reference missing files `assets/js/persian-date.min.js`, `assets/img/icon-192.png`, `assets/css/styles.css` | | INF-03 |
| KB-27 | Low | `User::checkouts()` points to a missing `Checkout` model | `app/Models/User.php:947-949` | PAY-10 |
| KB-28 | Low (docs) | `AGENTS.md:5,33` says Laravel 8/PHPUnit 9; `liara.json` PHP 8.1 | | INF-06 |

Suggested fix order: KB-01, KB-03, KB-10 (rotate), KB-02, KB-08, KB-07, KB-04, KB-05, KB-06, KB-09. Each fix should land with its KB test turning green.

### 13.2 Unverified (reported or suspected; needs a test or a run)

- `OrderService` (`S/Order/OrderService.php:45-94`): a failed-purchase `status=0` write may be lost by the outer rollback, and the gateway HTTP call is made while holding the user row lock.
- `CallbackController::refundWalletUsed` has no lock, so parallel callbacks might double-refund.
- Equal scores may store the string `host`/`guest` as `winner` (`CC/SetResultCompetitionCommand.php:216`).
- Wallet top-up with a site discount may credit the pre-discount amount, so 100 % codes would credit free money (`CallbackController.php:249-262`). **Ask the owner if intended.**
- Creator wallet updates without locks in cancel/approval/award code. Bracket re-creation is not transactional, and a withdrawal redraws the whole bracket.
- OTP brute force on registration routes (no route throttle; service-level limits not read).
- `GET /api/{slug}` (`routes/api.php:85`, loaded first) may shadow single-segment `/api/*` web routes. The route matrix will show this.
- A guest on `/admin/*` may get a 500 instead of a redirect, depending on middleware order. Same question for a guest on `/dashboard` and on private broadcast channels.
- `use Api\BlogController` (`routes/api.php:3`) vs folder `api/`: works on macOS, may fail on a case-sensitive host.
- Whether IDPay's return request carries the session cookie (decides how often KB-05 hits).
- Whether `atorit-php83` contains the right extensions; production PHP/MySQL versions.

---

## 14. First three actions (this week)

1. **Build the safety gate (section 4).** Write `docker-compose.test.yml`, `docker/test/Dockerfile`, `.env.testing`, `tests/bootstrap.php` and the `phpunit.xml` changes. Run the two negative checks (wrong DB aborts, no outbound network). Ask the host for production PHP/DB versions and pin them.
2. **Make a fresh schema possible (section 5).** Export the production structure-only dump. Write the guarded repair migrations and `TestBaselineSeeder`. Run fresh migrate and the existing suite once, and record the baseline.
3. **Turn on the first whole-surface nets (6.1 and 6.2).** Routes, middleware, schedule, events, morph map, PHPStan baseline, `view:cache`, and the every-route-per-role matrix, plus a minimal `bin/impact` and `report.md`. Fix KB-01 and KB-03 next, each with its test.

---

## 15. Proposed file layout

```
docker-compose.test.yml
docker/test/Dockerfile
.env.testing                        # no secrets
phpunit.xml                         # forced DB env, Surface/Characterization suites, tests/bootstrap.php
phpstan.neon, phpstan-baseline.neon
bin/impact
tests/bootstrap.php                 # DB guard
tests/TestCase.php                  # runtime DB check, preventStrayRequests, provider fakes
tests/feature-map.php               # route + view folder → feature IDs
tests/known-bugs.php                # KB register
tests/Support/{Snapshot,RouteParams,FakeGateway,RecordingSmsChannel}.php
tests/Surface/                      # snapshots, route matrix, API/notification contracts, schema
tests/Characterization/             # ledger scenarios, engine, helpers
tests/KnownBugs/                    # correct-behavior tests, group known-bug
tests/Integration/                  # concurrency, locks (later)
tests/__snapshots__/                # committed baselines
tests/e2e/{crawl,visual}.spec.ts, tests/e2e/journeys/, tests/e2e/__screenshots__/
tests/tools/{impact-report,css-impact}.mjs
database/seeders/TestBaselineSeeder.php, database/factories/*
database/migrations/2026_12_xx_*_if_missing.php
build/impact/                       # reports (git-ignored)
```

---

## Appendix A. Feature coverage register

Status today: **none** unless an existing test is listed. Layers: S = surface snapshot/matrix, C = characterization, U = unit, F = feature, I = integration, K = contract, E = browser. Target status for every row: `covered`.

| ID | P | Feature | Target layers | Existing tests |
|---|---|---|---|---|
| PUB-01 | P1 | Home page | S F E | Feature/ExampleTest (GET / 200) |
| PUB-02 | P1 | Tournament list, filters | S K F E | — |
| PUB-03 | P1 | Tournament detail, embed, tabs | S F E | PublicContentVisibilityTest (private iframe/details) |
| PUB-04 | P2 | Games pages | S F | — |
| PUB-05 | P2 | Rankings | S F | — |
| PUB-06 | P2 | Organizer directory | S F | — |
| PUB-07 | P2 | Search, tags | S F | PublicContentVisibilityTest (drafts hidden) |
| PUB-08 | P2 | Static pages, 404 | S F | — |
| PUB-09 | P2 | Short links | S F | — |
| AUTH-01 | P0 | Web login/logout/captcha/confirm | S F E | AccountDeactivationTest (reactivation, message) |
| AUTH-02 | P0 | Registration with OTP | S F K | AccountDeactivationTest, AuthenticationHardeningTest |
| AUTH-03 | P0 | Password reset | S F | AccountDeactivationTest (forgot keeps account) |
| AUTH-04 | P1 | Social login | S F | — |
| AUTH-05 | P0 | Access control, restrictions | S F I | AccountSecurityTest, AuthenticationHardeningTest, RouteTest |
| ACC-01 | P1 | Onboarding, profile wizard | S F E | AccountSecurityTest (wizard password) |
| ACC-02 | P0 | Account settings | S F | Unit/UserObserverTest (weak) |
| ACC-03 | P0 | Identity (KYC), cards, private files | S F I | AccountSecurityTest (privatize, owner-only) |
| ACC-04 | P0 | Deactivate/delete account | S F | AccountDeactivationTest |
| DASH-01 | P1 | Dashboard home, feeds | S F E | — |
| DASH-02 | P2 | My awards | S F | — |
| DASH-03 | P2 | Followings, saved | S F | — |
| DASH-04 | P2 | Head-to-head | S U F | Unit/HeadToHeadResultsTest |
| DASH-05 | P1 | My tournaments, history | S F | — |
| TRN-01 | P1 | Create/draft/edit tournament | S F E | — |
| TRN-02 | P0 | Organizer money (commission, freezes, prepay) | C F I | — |
| TRN-03 | P1 | Approval, revisions | S F E | CompetitionAdminTest (revision pending), Unit/CompetitionRevisionDisplayTest |
| TRN-04 | P0 | Ticket purchase, registration | C F I E | TicketPaymentSecurityTest |
| TRN-05 | P0 | Withdrawal from tournament | C F | TicketPaymentSecurityTest (refund), Unit/TournamentWithdrawalDrawTest |
| TRN-06 | P0 | Cancel tournament | C F E | TicketPaymentSecurityTest (cancel refunds once) |
| TRN-07 | P1 | Invitations, unregistered players | S F | Unit/InviteRegisteredUserStrategyTest |
| TRN-08 | P0 | Ban list | S F | — |
| TRN-09 | P0 | Delegated tournament admins | S F E | CompetitionAdminTest |
| TRN-10 | P1 | Draws, brackets | C U F E | Unit/EliminationFinalMatchTest, Unit/ReopenAutoByesTest |
| TRN-11 | P1 | Lifecycle, stages, medals | C F | Unit/HandleCompetitionUpdateNotificationTest |
| TRN-12 | P0 | Unawarded prize return | C F | UnawardedPrizeTest |
| TRN-13 | P2 | Announcements, gallery, log | S F | Unit/CompetitionLogLinkNormalizerTest |
| TRN-14 | P2 | Tournament comments, rating | S F | — |
| TRN-15 | P1 | Live updates | S K E | — |
| MAT-01 | P1 | My matches, pending tasks | S F E | MatchDeadlineTest (pendingActions) |
| MAT-02 | P1 | Propose/accept match time | S F | MatchDeadlineTest (one-sided times) |
| MAT-03 | P0 | Result entry, confirmation, rank | C F I E | MatchDeadlineTest (rank once) |
| MAT-04 | P1 | Complaints | S F E | — |
| MAT-05 | P0 | Deadline auto-confirm | C F | MatchDeadlineTest |
| PAY-01 | P0 | Order pipeline | C F I K | TicketPaymentSecurityTest |
| PAY-02 | P0 | Wallet, gift wallet | C F | TicketPaymentSecurityTest (gift cap) |
| PAY-03 | P0 | Gateway payment, callback | C F K | TicketPaymentSecurityTest, Unit/IdpayCompatibilityTest |
| PAY-04 | P0 | Combined payment | C F I | TicketPaymentSecurityTest (split) |
| PAY-05 | P0 | Retry pending order | C F | — |
| PAY-06 | P0 | Wallet top-up, cashback | C F | — |
| PAY-07 | P0 | Pro subscription | C F | — |
| PAY-08 | P0 | Payout request | C F I | — |
| PAY-09 | P0 | Gift money transfer | C F | — |
| PAY-10 | P1 | Financial history | S F | — |
| PAY-11 | P0 | Organizer coupons | C F I | — |
| PAY-12 | P0 | Site discount codes | C F | — |
| COM-01 | P1 | Public profile, avatar/banner | S F E | — |
| COM-02 | P1 | Wall posts | S F | PublicContentVisibilityTest, TweetCommentViewTest |
| COM-03 | P2 | Like/vote/rate/save | S F | — |
| COM-04 | P1 | Follow, requests | S F | — |
| COM-05 | P0 | Block users | S F | — |
| COM-06 | P0 | Private chat | S F I E | — |
| COM-07 | P2 | User/comment reports | S F | CommentReportMigrationTest |
| COM-08 | P2 | Anti-spam, bad words | U F | — |
| CNT-01 | P2 | Blog | S F | PublicContentVisibilityTest (drafts) |
| CNT-02 | P2 | Blog comments | S F | — |
| CNT-03 | P2 | FAQ | S F | — |
| CNT-04 | P2 | Rules | S F | — |
| CNT-05 | P2 | SEO, sitemap | S F | — |
| SUP-01 | P1 | Support tickets (user) | S F E | — |
| NOT-01 | P1 | In-app notifications | S K F | Unit/HandleCompetitionUpdateNotificationTest |
| NOT-02 | P0 | SMS, charged to sender | C K F | — |
| NOT-03 | P2 | Web push | K F | — |
| NOT-04 | P2 | Email | K | — |
| ADM-01 | P2 | Admin dashboard, visits, optimize | S F | — |
| ADM-02 | P0 | Users CRUD | S F E | — |
| ADM-03 | P0 | Roles, permissions | S F E | AccountSecurityTest (no-permission redirect) |
| ADM-04 | P0 | Payout approval/reject | C F | — |
| ADM-05 | P0 | Plans, discount codes | S F | — |
| ADM-06 | P1 | Financial reports | S F | — |
| ADM-07 | P0 | Identity review | S F | — |
| ADM-08 | P1 | Tournament admin, approval | S F E | — |
| ADM-09 | P2 | Moderation | S F | — |
| ADM-10 | P1 | Staff tickets, departments | S F | — |
| ADM-11 | P2 | CMS | S F | — |
| ADM-12 | P2 | Catalog | S F | — |
| ADM-13 | P0 | Site settings, theme, menus | S F | — |
| API-01 | P0 | JWT auth | S K F | AccountSecurityTest, AuthenticationHardeningTest |
| API-02 | P2 | Reference data | S K | — |
| API-03 | P2 | Public content | S K | — |
| API-04 | P1 | Authenticated dashboard data | S K F | — |
| JOB-01 | P0 | Competition status job | C F | — |
| JOB-02 | P0 | `matches:auto-confirm` | C F | MatchDeadlineTest |
| JOB-03 | P0 | Scheduled `migrate --force` | S I | — |
| JOB-04 | P2 | Sitemap job | S F | — |
| JOB-05 | P2 | Chart data closure | C | — |
| JOB-06 | P2 | Inactive-user notification | C F | — |
| JOB-07 | P0 | Manual commands (prizes, privatize, route sync) | C F | UnawardedPrizeTest, AccountSecurityTest |
| INF-01 | P0 | Boot, DB-driven config | S | — |
| INF-02 | P0 | Schema, seeders, factories | S | CommentReportMigrationTest |
| INF-03 | P1 | Asset build | S E | — |
| INF-04 | P0 | File storage, uploads | C F I | AccountSecurityTest (private disk) |
| INF-05 | P1 | Realtime, channels | S K F | — |
| INF-06 | P1 | Deploy packaging | manual checklist | — |
| INF-07 | P0 | Test harness itself | Phase 0 | — |

Totals: 104 features (45 P0, 29 P1, 30 P2). With existing tests: 40 features have some coverage, most of it partial (counted from the table above). Covered by the route matrix once Phase 2 lands: every feature that has a route (about 90 of 104).
