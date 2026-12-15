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
