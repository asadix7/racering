# Issue #66 — Team username and permanent public address

## Scope

Each team keeps its immutable ULID `public_id` and gains an editable, unique public `username`. The username is the primary public address; ULID and historical username links redirect directly to the current username URL. Existing visibility, publication, membership and ownership rules are unchanged.

## Data model and atomicity

- `team_usernames` is the authoritative registry for every current and historical username. Its unique index on `username` is the database-level guarantee that no two teams can hold the same current or historical name, including concurrent requests.
- `teams.username` is a nullable mirror of the current username for queries, listings and forms. It has its own unique index as a second guard.
- `TeamUsernameService` owns creation, rename and legacy backfill. A rename locks the team row, validates the candidate, claims the registry row and updates the mirror inside the caller's transaction. `TeamService::update()` wraps profile changes and the username rename in one transaction, so a failed rename rolls back both.
- Historical rows are never deleted. The registry keeps every name for the same team, which permanently reserves it for that team and allows only that team's owner to re-select it.
- `Team` model hooks normalize the username on create, generate/register a blank username at actual team creation (including accepted creation offers), and block direct username mutation. `public_id`, `game_id` and `creator_id` remain immutable.
- Generated names use `team-` plus eight lowercase alphanumeric characters. Explicit names are trimmed, lowercased and validated as 3–30 lowercase ASCII letters, digits, hyphens or underscores, starting and ending with a letter or digit. Reserved route words, all-numeric values and 26-character ULID-like values are rejected. Reserved words live in `config/teams.php`.

## Routing, canonical URL and redirect policy

- `GET /teams/{username}` renders the public profile with `<link rel="canonical" href=".../teams/{username}">`.
- `GET /teams/{public_id}` resolves the visible team and responds `301` directly to its current username URL.
- A historical username resolves through `team_usernames` and responds `301` directly to the team's current username URL. It never redirects to another historical name, so repeated renames and re-selection cannot create chains or loops.
- Redirect responses send `Cache-Control: no-store, private`, `Pragma: no-cache` and `Expires: 0`. `301` is retained as the required permanent redirect status, while these headers tell compliant browsers and CDNs not to pin the old target. A CDN that ignores origin cache headers must purge `/teams/{old}` on rename/reselection; this is an operational deployment note, not an application dependency.
- Redirects are only issued for teams that would be publicly visible. Suspended/dissolved teams, disabled public teams, unpublished games and games with teams disabled return `404` for current, historical and ULID URLs alike.
- Public directory and dashboard links use the current username. The signed-in membership/login redirect also uses the current username.

## Deployment and compatibility

- Migration `2026_12_24_110000_add_team_usernames.php` is additive: it creates `team_usernames`, adds nullable `teams.username` with a unique index, and backfills existing teams in chunks with generated names and registry rows.
- Old application instances can continue inserting teams without a username during rollout because the column is nullable. New instances backfill such rows lazily through `TeamUsernameService::ensure()` on public lookup/directory/dashboard access, or through the migration when run after old writers stop.
- `down()` refuses to drop the registry or column while username data exists. There is no destructive rollback path and no production migration was run from this repository.
- Deployment should follow `docs/testing/00.9.6-deployment-migrations.md`: backup, isolated rehearsal, stop writers, run `php artisan migrate --force` once, verify `migrate:status`, then start the new version.

## Verification

- Service/database tests: `tests/Feature/TeamUsernameTest.php` cover automatic generation, normalization, reserved/ULID/route-collision rejection, atomic current+historical uniqueness, same-team historical re-selection, blocked cross-team claims, rename rollback, owner-only authorization, direct mutation guard, orphan prevention and legacy backfill.
- HTTP tests: `tests/Feature/TeamDashboardTest.php` cover dashboard create/edit, canonical URLs, direct `301` redirects for ULID/historical names, repeated renames, historical re-selection, non-cacheable redirect headers, visibility restrictions, legacy ULID redirect, directory links and duplicate-username validation.
- Migration tests: `tests/Feature/TeamIdentityMigrationTest.php` cover rollback/reapply and legacy backfill/rollback refusal.
- Snapshots updated intentionally: `tests/__snapshots__/schema.json` and `tests/__snapshots__/config-shape.json`. No route, CI/CD or dependency changes.

## Operational acceptance links

After deployment, test with an active public team and an owner account:

1. `/dashboard/teams/create` — create with blank username (automatic) and with an explicit username.
2. `/dashboard/teams/{public_id}/edit` — rename, then re-select an earlier username.
3. `/teams/{username}` — current profile and canonical link.
4. `/teams/{public_id}` — should redirect `301` directly to the current username URL.
5. `/teams/{historical-username}` — should redirect `301` directly to the current username URL, including after multiple renames and re-selection.
6. `/teams` — directory links should use usernames.
7. Suspend/unpublish the team/game or disable public teams — all current, historical and ULID URLs should return `404`.

Issue #66 stays open until these operational checks are confirmed by the user.
