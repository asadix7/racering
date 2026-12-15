# Trello #1 — Teams and team competitions

- Card: https://trello.com/c/BWlURb0z
- Working branch: `feature/trello-1-teams`
- Baseline source: `03174a863ebde52d2a8083ba212b014fc81e6de8`
- Date: 2026-12-15
- Status: Phase 00 CI foundation merged; Phase 00.7 initial client responses reconciled. Implementation gated by post-merge backend failure and pending business decisions.
- Current baseline: `e7c0796d77d66ac79076bd75c82ac81f0a15fc45` (PR #1 merged; Full CI passed on `56372fc`).
- Current requirements: [Phase 00.7 reconciliation and acceptance criteria](trello-1-requirements-reconciliation.md).

## Scope and engineering rules

Continue the existing Atorit application, not the paused rewrite. Preserve Laravel 13,
Blade/Bootstrap/jQuery/SCSS and the existing Webpack build, the two existing panels,
the Options model, and existing site ACL. Use native Laravel policies for team-scoped
permissions. Do not introduce packages or alter unrelated product behavior.
Use risk-based TDD, with real RED/GREEN evidence for business logic and financial
operations, and concurrent implementation/testing for presentation and schema work.
All implementation work is reviewed on the task branch before a PR; no deployment.
Phase 00 CI foundation was explicitly merged in PR #1. Phase 00.7 is documentation-only on the task branch.

## Reconciled phases (after initial client answers)

| Phase | Deliverable | Acceptance / gate |
|---|---|---|
| 00 | Isolated CI, execution baseline, task plan | Full CI #9 passed on 56372fc; PR #1 merged. Post-merge Standard has one backend failure; investigate before product coding. |
| 00.7 | Reconcile initial client responses | All Q01–12, introduction and five closing notes mapped to TM-R01–15 and TM-AC01–15; Q13–23 remain open; see linked reconciliation. |
| 01.1 | Team-competition eligibility in existing game administration | Admin-only configuration; preserve existing games; no automatic enablement (proposed safe default); unresolved disable/limit policy not implemented. |
| 01.2 | Confirmed-only team identity, game relation, historical foundations | Incremental migration/rollback, model/factory and integrity tests; do not finalize ownership/membership, capacity or financial schema dependent on unresolved decisions. |
| 01.3 | Team-scoped access policy foundation | Existing ACL plus native Laravel Policies; deny unspecified operations; test cross-team isolation. No ambiguous role powers exposed. |
| 01.4 | Foundation tests and review | Migration/rollback, integrity, authorization; Quick during work and Full before phase exit; review evidence. |
| 02 | Basic team management | Resolve creation/Pro, owner/member and capacity decisions before enabling creation; no unapproved fee. |
| 03 | Invitation/request and membership management | Approved transitions, eligibility, concurrency, history; SMS/transfer and paid-membership dependencies resolved before activation. |
| 04 | Existing dashboard/public team UI | Existing layouts/assets; authorization and forms tested; incomplete features not publicly enabled. |
| 05 | Admin team listing and review | Existing ACL integration and regression tests; review of all changes. |
| 06 (proposed) | Team competition registration and independent roster | Approved registration eligibility, starter/reserve counts, deadline/exceptions and persistent roster history. |
| 07 (proposed) | Team financial flows, membership dues, prizes and ranking | Explicit financial policy approval, payment/refund, authorization, idempotency, ledger/audit and regression tests. |
| 08 (proposed) | Integrated testing and delivery | Full CI, security and financial regression, reviewed acceptance and authorized handoff. |

The initial answers establish single-game teams, one membership per game, Pro-only
normally free creation, owner/captain roles, roster independence, personal entry
payment, prize options and team content. The opening statement adds the team wallet,
annual membership dues and anti-money-laundering controls. These are not all ready
for implementation: see the reconciliation for contradictions, pending questions,
acceptance criteria, and the precise scope allowed per phase.

Technical gate: post-merge Standard run
[49607303787](https://github.com/DenaSon/atorit/actions/runs/49607303787) failed
one Feature test in MatchDeadlineTest (line 199, expected unconfirmed, actual none).
No root cause verified. Do not start implementation until this baseline failure is
investigated and a reliable feedback loop re-established. Phase 00.7 is documentation
only. Do not alter unrelated product behavior or weaken tests.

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
  the workflow now exists on main; actual scheduled execution has not yet been verified.
- Full: push with `[ci full]` (or `[ci browser]`) or manual dispatch level full.
  Same coverage as Nightly, required for review before release. The workflow is now on the default branch; manual execution has not been verified here.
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

No unresolved business rule, production schema change, release or deployment is authorized by this document. The agreed preliminary implementation scope is conditional on the technical gate above.
