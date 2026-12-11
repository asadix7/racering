# Test baseline (Phase 1)

Recorded 2026-12-10 on the working tree (`d87e4ef52` plus uncommitted work). PHP 8.3.37, Laravel 13.45.0, PHPUnit 11.5.58, MySQL 8.0, dependencies from the `atorit-test-vendor` volume.

## How to reproduce

```
C="docker compose -p atorit-schema --env-file .env.testing -f docker-compose.test.yml"
$C run --rm php php artisan migrate:fresh --seed --seeder=TestBaselineSeeder --force
$C run --rm php vendor/bin/phpunit --testsuite Unit
$C run --rm php vendor/bin/phpunit --testsuite Feature
$C run --rm php vendor/bin/phpunit --testsuite Surface --filter SchemaSnapshotTest
$C down
```

## Results

| Suite | Tests | Assertions | Passed | Failed |
|---|---|---|---|---|
| Unit | 23 | 51 | 23 | 0 |
| Feature | 85 | 358 | 85 | 0 |
| Surface: `SchemaSnapshotTest` only | 1 | 2 | 1 | 0 |

With the repair migrations and the seeder in place nothing fails, so there are no failures to classify. The earlier state (without them) was not run as a test baseline.

Changes to the tests: `CommentReportMigrationTest` now restores the default connection; `tests/Unit/ExampleTest.php` was deleted.

An earlier attempt used the host `vendor/`, which holds Laravel 8.83.29 while `composer.lock` says 13.45.0. No result from it is recorded here.

## Schema gaps repaired

All definitions are **inferred from code and must be compared with a production schema dump** (not available, so the production parity check in plan 5.2 is still open). Each migration is guarded and does nothing where the table or column exists.

| Migration (`2026_12_10_*`) | Adds |
|---|---|
| `000001` | table `announcement` |
| `000002` | table `fake_matches` |
| `000003` | `chats.creator_id`, `chats.receiver_id` |
| `000004` | `orders.wallet_used` |
| `000005` | `discount.quantity`, `min_age`, `max_age`; tables `competition_discount`, `discount_province`, `city_discount` |

### Referenced by code but not added

No working code path was found that needs them. Check each against production.

- `complaint_categories` table (model only)
- `tariffs` table: validation rules in `Admin/TariffController`, which no route uses
- Relations pointing at nothing: `Page::user` (`page_user`), `Game::events` (`events.game_id`), `Game::users` (`user_profile_games.game_id`), `participant()` on the three match models, `User::checkouts` (no `Checkout` class)
- `$fillable`/`$casts` names with no column: `users.country`, `events.tags`, `competitions.plans`/`tags`, `tweets.reply_id`, `complaints.category_id`/`description`, `competition_bans.start_at`, `matches.host_type`/`guest_type`/`should_finish_at`, `messages.to_id`/`to_type`/`reply`, `password_resets.id`

## Real application problems seen (not fixed)

Found by requesting the GET routes as guest, member, organizer and super admin against the seeded data (a one-off check, not part of the suites; routes that look state-changing were skipped).

| Problem | Where |
|---|---|
| PHP parse error; loading the class is fatal | `app/Models/ComplaintCategory.php:12` |
| 500: controller method does not exist | `GET /api/tournaments/{slug}`, `GET /api/chat/archive`, `GET /tournament/{id}/participate` |
| 500: route `games.category` is not defined | `GET /api/games`, `/api/games/{id}`, `/api/games/{id}/categories` |
| 500 for guests: null user | `GET /dashboard/tournament` (`routes/web.php:215`), `GET /callback/1` (dashboard sidebar view) |
| 500 instead of 404 for a missing record | `GET /admin/reports/1` |
| 500 without a Google Analytics property id | `GET /admin/visits` |
| Logging out with no signed-in user crashes | `app/Listeners/UserLoginLogoutListener.php:38` |
| Credential-looking values committed | `database/seeders/OptionsSeeder.php` (OAuth secrets, gateway id); the test seeder overwrites them |

## Seed data

`database/seeders/TestBaselineSeeder.php`; ids, usernames and the shared password are constants in `tests/Support/Seeded.php`. All eight signed-in roles pass the two-step login form (the restricted user is logged out on the next request, as designed).

Limits:

- Default images are database rows without files, so browser runs will see 404s for `uploads/*/default-thumbnail.png`.
- Identity documents have no files on disk.
- Dates are fixed: "open" tournaments start in 2035, running ones started 2026-01-01.
- The existing tests create their own records and use `Game::query()->value('id')`, so they need at least one seeded game.
