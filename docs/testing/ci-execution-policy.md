# CI execution policy — routine feedback and nightly coverage

- Reconciliation candidate after upstream sync `9a2ec3d75569b51a42eb193bdd16dda7b61303e0`; original scheduling changes from `fix/ci-nightly-browser` (Standard run 49628359995 passed).
- Baseline: [PR #2](https://github.com/DenaSon/atorit/pull/2), merge `98cd88706cf2cb06f29f76454f133b417440390a`.
- Evidence: [Full run 49614181500](https://github.com/DenaSon/atorit/actions/runs/49614181500) succeeded on `39d1700`: 177 backend tests (including the schema test), 73 Surface contracts (including schema again), 97 Playwright tests (9.5 minutes for the tests alone), all seven jobs successful. KnownBugs is a separate report-only suite; its green job does not mean all known defects are fixed.
- This policy supersedes earlier CI scheduling descriptions in the development plan and historical baseline report after merge. No tests, assertions, browser configuration, retries, or snapshots are weakened by this change.

## Execution matrix

| Trigger | Backend + schema | Lint/PHPStan/Blade | Webpack/CSS | Surface | Four lockfile audits | Playwright | KnownBugs |
|---|---|---|---|---|---|---|---|
| Feature/fix push without opt-in; manual quick | Yes | Yes | Yes | No | No | No | No |
| PR to main; main push; [ci standard]; [ci baseline]; manual standard | Yes | Yes | Yes | Yes | Yes | No | No |
| Push [ci journeys]; manual journeys | Yes | Yes | Yes | Yes | Yes | Setup + journeys | No |
| Push [ci full] or [ci browser]; manual full | Yes | Yes | Yes | Yes | Yes | All projects | Yes |
| Nightly 23:30 UTC (03:00 Iran next day) | Yes | Yes | Yes | Yes | Yes | All projects | Yes |

For push messages containing multiple markers, the broader scope wins. Manual quick on main remains Quick. PRs run Standard even if the latest source commit has an opt-in marker; the opt-in push itself has its own execution. GitHub schedules the default branch only. Existing concurrency keeps nightly separate from interactive runs; superseded interactive runs on the same ref may be cancelled.

The main regression suites and security audits remain strict. Playwright moves off the routine PR/main critical path: all 97 tests remain in Full/Nightly, with setup + 10 critical journey tests (16 tests total at the verified baseline) explicitly available during UI and flow development. No parallel browser workers are introduced because tests share an isolated database. Existing cache and fresh installation/seed controls are retained.

## Required developer practice

- Use Quick for ordinary implementation feedback; Standard for review and routine integration.
- Explicitly request Journeys for changes to user-facing flows such as auth, roles, payment, tournament entry, and match scheduling. Request Full for visual changes, risk-sensitive infrastructure, broad cross-module changes, and before release. Review actual results on the exact candidate SHA; a skipped job is not a pass.
- A green Standard no longer proves browser behavior. Nightly failures are actionable and not waived by a routine green PR.
- Never access production data or secrets, weaken assertions, or auto-accept snapshots to make CI green.

## Verification before merging this workflow change

1. Check Quick/Standard routing (browser and KnownBugs skipped; Standard Surface and audits run).
2. Check explicit Journeys routing (setup + journeys only, no KnownBugs).
3. Confirm Full still runs every browser project and KnownBugs. Prior Full on the application is evidence of coverage, not execution of the changed workflow.
4. Verify actual Actions results before claiming timing improvements or complete validation; do not merge on a failed required job.

No new package, dependency, product code, deployment, or branch protection change is included.
