# Trello #1 — Teams and team competitions

- Card: https://trello.com/c/BWlURb0z
- Working branch: `feature/trello-1-teams`
- Baseline source: `03174a863ebde52d2a8083ba212b014fc81e6de8`
- Date: 2026-12-15
- Status: Phase 00.5 targeted security upgrades committed; Full validation and merge approval pending.

## Scope and engineering rules

Continue the existing Atorit application, not the paused rewrite. Preserve Laravel 13,
Blade/Bootstrap/jQuery/SCSS and the existing Webpack build, the two existing panels,
the Options model, and existing site ACL. Use native Laravel policies for team-scoped
permissions. Do not introduce packages or alter unrelated product behavior.
Use risk-based TDD, with real RED/GREEN evidence for business logic and financial
operations, and concurrent implementation/testing for presentation and schema work.
All work is reviewed on the task branch before a PR; no deployment or changes to main
are part of Phase 00.

## Pre-answer phases

| Phase | Deliverable | Acceptance |
|---|---|---|
| 00 | Isolated CI, execution baseline, task plan | Workflow committed; actual job outcomes recorded; pre-existing failures classified; no production access |
| 01 | Confirmed-only team schema, models, relations, factories | Fresh migration and rollback checks; integrity tests; no assumptions about game cardinality or unconfirmed limits |
| 02 | Basic team management and access policy | Authorized operations succeed; unauthorized requests fail; no unapproved creation fee/limits exposed |
| 03 | Invitation/request states and membership foundation | Valid transitions and duplicate/concurrent request protection; defer policy-dependent actions |
| 04 | Existing dashboard/public team UI foundation | Existing layouts and assets reused; routes, forms and authorization tested; no incomplete public features enabled |
| 05 | Admin team listing and review | Existing ACL integration and regression tests; review of all changes |

Do not finalize any schema or enable a user-facing operation that depends on a pending
business decision. Game association cardinality, team ownership/membership limits,
creation cost, admission rules, captain permissions, ownership transfer, dissolution,
tournament roster and eligibility, payments/refunds/prizes/ranking, and team post
permissions remain open until the customer answers. Track replies against Trello #1
and the historical Q-211 question. Competition/financial integration is subsequent work.

## CI baseline protocol

- Workflow: `.github/workflows/ci.yml`.
- Quick: every feature/fix push (Unit, Feature, Characterization, schema
  snapshot, quality, frontend).
- Standard: pull requests to main, main pushes, or push with `[ci standard]`;
  includes all Quick checks, all Surface contracts, Playwright journeys (with
  setup), and all four dependency lockfile audits.
- Nightly: schedule `30 23 * * *` UTC (03:00 Asia/Tehran next day), runs all
  Standard checks plus all Playwright projects (including visual and crawl)
  and KnownBugs. GitHub runs scheduled workflows on the default branch only;
  scheduling is inactive until the reviewed workflow exists on main.
- Full: push with `[ci full]` (or `[ci browser]`) or manual dispatch level full.
  Same coverage as Nightly, required for review before release. Manual dispatch
  becomes available after the workflow exists on the default branch.
  A nightly run is not cancelled by ordinary pushes; superseded interactive
  runs on the same ref are cancelled. A skipped job is not a pass.
- PHP 8.3, MySQL 8.0, existing Docker Compose internal test network and test-only
  database, Composer lock and isolated vendor volume. Node 24 (compatible with the
  locked cssnano requirement), npm lock, existing Playwright runner/image.
- Backend suites run in separate processes with fresh seeded databases. Surface
  runs in the Standard job; KnownBugs is a separate Nightly/Full job
  after a fresh seed. Known-bug assertion failures and the exact existing
  KB-27 missing Checkout model error are reported without failing that step.
  Unexpected runtime errors, skipped tests, missing/invalid reports, and
  inconsistent exit codes fail. The main regression suites remain strict.
  See [CI baseline report](ci-baseline.md).
- Cache Docker build layers, Composer downloads and npm downloads only; never
  cache the database, test reports or generated autoload files. Install from locks
  on every runner. Browser remains single-worker with the existing isolated DB.
- Quality: PHP lint, PHPStan/Larastan against existing baseline, Blade compilation.
- Frontend: production build and existing CSS/asset snapshot checks.
- Dependency audit: Composer app and isolated PHPStan lockfiles; npm app and
  isolated Playwright lockfiles. Read-only audit, no install, no scripts, no
  automatic upgrades or fixes. Nonzero audit exits or invalid JSON fail the
  audit job; all four checks still execute. Review vulnerabilities separately.
  Audit reports retained 30 days. Failed scheduled runs are visible in Actions;
  GitHub notification delivery depends on repository/account settings.
- Artifacts: JUnit, snapshot differences, quality and browser reports, retained
  for 14 days. Never automatically accept snapshots or upload environment files.
- No production secrets, no deployment, no pull_request_target, read-only token
  and no persisted checkout credentials. No branch protection changes yet.
- Baseline reference (not a newly verified result): docs/testing/baseline.md records
  109 passing tests on an earlier working tree; docs/testing/test-list.md lists
  236 main PHP, 38 known-bug and 97 browser tests (371 total), not all verified passing.

## Phase 00 exit criteria

1. Confirm actual workflow execution on GitHub (a committed YAML is not proof of CI).
2. Record commit, run URL, job results, counts and original failures with evidence.
3. Investigate CI-only problems; report unrelated existing defects rather than
   silently fixing them, weakening tests or refreshing snapshots.
4. Only after an independently verified baseline, decide required merge checks.
5. Start Phase 01 only when the test runner provides a reliable feedback loop.

No implementation or production schema changes are authorized by this document.
