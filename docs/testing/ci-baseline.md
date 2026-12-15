# CI baseline — Phase 00 / 00.1

Date: 2026-12-15. Source: `03174a863ebde52d2a8083ba212b014fc81e6de8`.
CI-only commit: `4aecb3fd16b5887e103aa34ba0950d5b72b3beae`.
[Run #1](https://github.com/DenaSon/atorit/actions/runs/49581849415), completed with failure.

## Verified outcomes (not the older local test list)

| Job | Outcome | Evidence |
|---|---|---|
| Backend / PHPUnit | Failed | [job log](https://github.com/DenaSon/atorit/actions/runs/49581849415/job/152675132641): 245 tests, 795 assertions, 6 failures, 239 passed; no errors in primary suite |
| KnownBugs (separate step) | Failed under initial workflow | 38 tests, 59 assertions, 37 assertion failures, 1 runtime error (KB-27: missing App\\Models\\Checkout); PHPunit exit 2 |
| Quality | Passed | [job](https://github.com/DenaSon/atorit/actions/runs/49581849415/job/152675132844): PHP lint, PHPStan/Larastan against existing baseline, Blade compile |
| Frontend | Passed | [job](https://github.com/DenaSon/atorit/actions/runs/49581849415/job/152675132839): npm ci, production build, CSS/asset snapshots |
| Browser | Infrastructure failure; no browser test executed | [job](https://github.com/DenaSon/atorit/actions/runs/49581849415/job/152675132696): Docker could not create /app/vendor mount point inside read-only source checkout |

Artifacts: backend, frontend and quality uploaded. No browser report existed.
PHP 8.3.37, MySQL 8.0.46, PHPUnit 11.5.58 were observed. Dependency installation,
fresh migration, and TestBaselineSeeder passed. All product source and existing
tests/snapshots were unchanged from the baseline commit.

## Six ordinary regression failures (not quarantined)

| Test | Observed mismatch | Classification |
|---|---|---|
| MatchDeadlineTest::test_two_different_proposals_go_to_the_organizer | expected disagreed; got none | pre-team behavior/test discrepancy; cause unconfirmed |
| MatchDeadlineTest::test_a_proposal_made_in_the_last_hour_or_for_after_the_end_is_not_confirmed | expected unconfirmed; got none | pre-team behavior/test discrepancy; cause unconfirmed |
| MatchDeadlineTest::test_dry_run_changes_nothing | expected matching dry-run output; empty filtered array | pre-team behavior/test discrepancy; cause unconfirmed |
| NotificationContractTest::test_notification_output_matches_the_snapshot (BlogCommentInteraction) | notification text additionally contains actor/reply prefix | snapshot discrepancy; review existing notification behavior |
| RouteMatrixTest::test_get_routes_for_every_role | existing route output/status/query-count differences (including pre-existing 500s) | snapshot and behavior discrepancies; review individually |
| StaticSurfaceTest::test_config_shape_matches_the_snapshot | additional app.media.competitions.proMaxVideoSize key | snapshot discrepancy; review existing configuration |

The three deadline tests freeze application time and create proposals for test
participants. Their expectations depend on match selection, proposal relations,
and deadline handling. The full run does not establish whether the failures are
test-order dependent or product defects. Phase 00.1 requests an isolated
MatchDeadlineTest run after a fresh seed to distinguish these possibilities.
No product fix or snapshot acceptance is authorized for these failures.

## Phase 00.1 changes and verification required

- Prepare nested mount points in the CI checkout before the read-only browser
  service starts, keeping the existing isolation and dependency volume.
- Classify the KnownBugs report using PHPUnit's JUnit XML and exit code. Only
  the already reproduced KB-27 missing Checkout class runtime error is recognized;
  any other error or invalid/inconsistent report fails the step. All assertions
  remain unchanged, and all primary-suite failures still fail CI.
- Explicit browser run on push via `[ci browser]`; isolated deadline diagnostics
  on a failing baseline push via `[ci baseline]`.
- Repeat CI and inspect browser execution, diagnostic results and all job reports.
  Phase 00 stays open until actual verification and a decision on the existing
  red regression baseline. Do not set branch protection or begin Phase 01 yet.

No production database, application logic, dependency versions, tests, or
committed snapshot expectations were changed in this stabilization.

## Run #2 — verified stabilization (2026-12-15)

[Run #2](https://github.com/DenaSon/atorit/actions/runs/49583980907), commit
`dd6ba2b8633b4a43663cf673340c24a9dd757881`: backend failed; quality, frontend and browser passed.

- Main PHPUnit: 245 tests, 798 assertions, 3 failures, 242 passed. All three
  deadline tests passed in the full run and all 20 passed on the isolated
  fresh database (56 assertions). The earlier failure cause remains unproven;
  avoid retries or weakening assertions. Separate suites/processes and fresh
  databases are introduced to reduce cross-suite contamination.
- KnownBugs: 38 cases, 37 assertion failures, one exact KB-27 runtime error;
  the new report classifier succeeded.
- Browser: 97 passed, one worker; 7.2 minutes actual tests, 10m53s job.
  Crawl took 3.4m, visual took 2.9m. No browser engine change.
- Backend job 7m01s (4m17s main suite); quality 2m46s; frontend 40s.

## Phase 00.2 — reviewed snapshot corrections and CI speed

Two deterministic snapshot discrepancies were reviewed against the source at
the unchanged pre-team commit and both CI logs:
- BlogCommentInteraction: the existing implementation intentionally prefixes
  text with the actor and action because the bell menu shows text only. Update
  only the one expected text field, keeping the complete contract assertions.
- Config shape: the existing config/app.php defines
  app.media.competitions.proMaxVideoSize; add only that key to the expected list.

RouteMatrixTest remains strict and unchanged. Run #2 has 49 changed diff lines
on each side in the reported route matrix, principally existing 500 responses
with query-count reductions; further review of both route and page snapshots
is required. Do not blanket-accept the generated snapshots. This is a known
pre-team blocker for a green Standard/Full baseline.

Performance changes: GitHub Actions cache for Docker build layers (one publisher),
Composer package downloads keyed by lockfiles and Dockerfile, and npm download
cache (including browser dependencies). Fresh installs, fresh schemas and
all assertions remain in place; no database, vendor autoload files, credentials
or test results are cached. Quick runs Unit, Feature, Characterization,
quality and frontend. Standard additionally runs Surface and KnownBugs;
Full also runs all Playwright tests. Superseded same-ref runs are cancelled.
Browser tests retain one worker because their DB is shared. Cold cache runs
may not be faster; compare an actual warm run before claiming a speedup.

Run #3 verification pending. No product files changed.

## Run #3 — optimization verified (2026-12-15)

[Run #3](https://github.com/DenaSon/atorit/actions/runs/49587576425),
commit `f9e5143090215cca1bde932ef53dc24672e41b5c`: four of five jobs passed.

| Suite | Tests | Passed | Failed |
|---|---:|---:|---:|
| Unit | 23 | 23 | 0 |
| Feature | 99 | 99 | 0 |
| Characterization | 50 | 50 | 0 |
| Surface | 73 | 72 | 1 |
| Playwright | 97 | 97 | 0 |
| Total (excluding KnownBugs) | 342 | 341 | 1 |

KnownBugs: 37 failures and one registered error; reporting step passed.
Quality and frontend passed. Backend 4m14s; Surface 6m44s;
quality 3m26s; frontend 55s; browser 13m48s (actual tests 9.6m).
Docker cache export completed; Composer downloads cache was saved by the
quality job; npm cache hit was observed for frontend and browser cache saved.
A second execution is needed to measure warm cache performance.
Docker actions emitted Node 20 deprecation warnings but ran successfully
on the runner's Node 24; this is maintenance follow-up, not a test failure.

## Phase 00.3 — narrowly reviewed route matrix discrepancy

Compared the complete reported PHPUnit diff for the remaining failure
([Surface log](https://github.com/DenaSon/atorit/actions/runs/49587576425/job/152695659808))
against the committed JSON. Exactly 49 role/route cells changed, all belonging
to seven variants of `GET /t/AT{id}/iframe`. Every changed cell has the same
HTTP 500, exception type and KNOWN-BROKEN marker as before, with exactly
18 fewer SQL queries. No changed status, redirect, access rule or exception
type was present in that diff. The same query-count pattern appeared in
the previous runs. This is not a successful HTTP response or proof of a
performance improvement in the product.

The existing embed failure is documented as PUB-03 in
[browser-findings.md](browser-findings.md): the iframe controller does not
supply `$bracketTabView`, which the tournament Blade view references.
This is corroborated by the controller and view at the unchanged source
baseline. Other iframe error variants are not assumed to have that cause.
No fix to the controller or view is authorized in the current team task.

Reconcile only the 49 observed query-count fields, preserving all status,
exception and KNOWN-BROKEN labels and every other snapshot cell. This
records the observed pre-team query-count baseline, not acceptance of 500
as correct product behavior. Do not blanket-accept pages.json or other
snapshots. The original matrix test collects both route and page snapshot
failures but reports the first; the page comparison could not be independently
confirmed from that first failure log. Add a CI diagnostic that lists the
changed snapshot keys without printing page contents. The existing assertions
and query-count tolerance are unchanged.

Run #4: full push with existing caches; verify both route and page assertions,
all five jobs and compare preparation timings. No application source changes.
Phase 00 remains open until the result has been checked.

## Run #4 — warm-cache verification (2026-12-15)

[Run #4](https://github.com/DenaSon/atorit/actions/runs/49592015009),
commit `96c5fdf4b8a2c7a99b6729e7802d9fb3e5efdcca`: backend 172/172, browser 97/97, frontend and quality passed.
Surface 72/73. Route matrix now matches; only the page fingerprint comparison
fails in the combined RouteMatrixTest. The generated pages.json.new differs
at 18 routes; changes include text hashes and three fewer links on league/group
public pages. These hashes are not sufficient evidence that the changes are
intended. No page snapshot update is authorized merely to turn CI green.
The remaining discrepancy must be reviewed separately.

Observed warm-cache job durations (run #3 -> #4): backend 4m14s -> 1m55s;
quality 3m26s -> 2m05s; Surface 6m44s -> 4m40s; frontend 55s -> 59s;
browser 13m48s -> 13m34s (97 tests, 10.4m actual browser execution).
Docker layer reuse and Composer/npm cache hits verified in logs.
The browser suite remains costly even with cached preparation.

## Phase 00.4 — risk-based schedules and dependency audit

Quick retains Unit, Feature, Characterization, schema, PHPStan, lint, Blade
and Webpack/CSS checks. Standard adds all Surface contracts, browser journeys,
and audit of Composer app, isolated PHPStan, npm app and Playwright lockfiles.
Nightly (23:30 UTC / 03:00 Iran) and Full add visual/crawl and KnownBugs.
No test assertions, application files, package manifests, locks, or snapshots
changed in Phase 00.4. No automatic dependency fix or upgrade.
Audit failures are explicit; four reports, stderr logs and exit codes are
collected independently, with 30-day retention. The first audit determines
the dependency advisory baseline. The current page snapshot failure remains
visible in Standard and Full; moving expensive visual/crawl tests to Nightly
does not hide it.

The scheduled event and manual dispatch require the workflow on the default
branch. No change to main or branch protection is authorized. Validate on
the feature branch with [ci standard]; full execution remains available via
[ci full]. Scheduled failure notifications use GitHub's normal Actions
settings, not an unconfigured external notification integration.

## Run #5 and security dependency candidate

[Standard #5](https://github.com/DenaSon/atorit/actions/runs/49596055960): backend 173/173 (schema included), journeys 16/16, quality and frontend passed. Surface 72/73 (18 page fingerprints); the dependency audit failed for Composer application and Playwright, while PHPStan and application npm passed. KnownBugs was intentionally skipped in Standard.

[Security lock resolution](https://github.com/DenaSon/atorit/actions/runs/49598272155) succeeded on `15bfff8e62980fd69fe0bd8f29ca51a7b9acaa3d`: Composer resolved only Laravel 13.45.0 -> 13.46.0, npm resolved only the three Playwright packages 1.49.1 -> 1.55.1, the image manifest exists, and both resolved lockfile audits returned zero advisories. Candidate artifact ID 16908161936. The four committed manifest/lock blobs are byte-identical to that generated artifact (verified Git blob SHA). The browser runner and compose image use the same Playwright version. No other dependency versions, product code or snapshot expectations changed. Temporary resolver workflow removed after successful generation.

The Quick run on the resolver commit passed but skipped Surface, browser, audit and KnownBugs; it is not acceptance of these upgraded dependencies. Run Full on the actual upgraded commit before merging. Existing page-fingerprint discrepancies and potential visual changes due to the newer Chromium require review. Main remains unchanged until acceptance.

## Full run #6 — security verified; snapshot reconciliation

[Full #6](https://github.com/DenaSon/atorit/actions/runs/49599835514), commit
`aa3923941f2a7e8be057119a40a86e0c45f283b9`: all four dependency audits exited 0; backend 172/172 and
the separately repeated schema check passed. Quality and frontend passed.
KnownBugs reporting passed (37 expected failures plus the registered runtime
error). Surface 70/73; browser 95/97. No new application source changes.

The two version snapshots differ only by Laravel 13.45.0 -> 13.46.0.
The page fingerprint diff is byte-for-byte identical in its changed lines
across runs #4, #5, and #6: 81 text hashes at 18 tournament routes, and 16
link counts reduced by three on public league/group pages. No title, heading,
forms, assets or route-matrix changes. The original source commit
`03174a8` includes changed tournament gallery upload-limit wording,
cancellation button handling, and suppression of provisional podium winners
in frontend/layouts/tournament.blade.php. These are relevant existing
source changes, not changes introduced by the team task. The prior hash
cannot be reversed into original text; reconciliation records the stable
existing source behavior, not proof of semantic equivalence to the older
render. The exact reviewed JSON snapshots match the generated Surface
artifact (16907179912) by Git blob SHA. No assertion or query tolerance changed.

Two screenshots after the Playwright upgrade differ: admin-users-desktop
(6212 pixels) and admin-dashboard-mobile (2668 pixels). Expected and actual
images from artifact 16908154594 were compared side by side: dimensions,
table rows, primary controls and panel layout remain present; differences
include minor text/edge positioning and rendering. The exact cause of
each pixel is not proven. Only these two images are candidates for the
new browser baseline; retain the strict existing threshold and every
other screenshot. A temporary read-only workflow extracts only those
two previously reviewed images and checks their SHA-256 before transfer.
Remove the temporary workflow before merge and run Full again.

Exact reviewed screenshot bytes have now been transferred from artifact
16908154594 using the read-only verification run 49603902858. Both SHA-256
checks passed; both committed Git blob SHAs match the independently downloaded
and reviewed images. Temporary transfer workflow removed. Full CI is required
on this final candidate; no automatic snapshot update or tolerance change.
