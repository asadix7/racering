---
name: github-workflow
description: "Prepare branches and PRs, inspect GitHub Actions and fix failures in Atorit."
---

# GitHub workflow
Target main in asadix7/racering using a focused feature/, fix/, docs/ or chore/ branch. Keep changes scoped; follow user authorization for writes/merge. Do not change settings or bypass checks.
- CI source of truth: .github/workflows/ci.yml and tests/tools/ci-select.py. Routine PR/main changes use targeted selection; unknown paths or missing diff widen conservatively. Nightly runs full. Manual dispatch levels: targeted, quick, standard, journeys, full. Browser runs on schedule/manual dispatch; full Surface contracts are separate. Do not assume skipped jobs passed or report-only KnownBugs are resolved.
- For high-risk authentication, money, permissions, migrations or UI journeys, request the appropriate explicit coverage before merge. Check the actual run plan, not an outdated policy table.
- After push inspect exact candidate SHA and run (local compact helper: python3 tests/tools/ai-ci.py <run-id> --sha <candidate-sha>): gh run view <run-id> --json headSha,status,conclusion,url,jobs. Read failed job/step only with gh run view <run-id> --log-failed or --job <job-id> --log-failed; use concise CI diagnostic summaries/artifacts when available. Expand the relevant failure context if needed; never dump secrets or truncate essential evidence.
- Preserve run ID, SHA, job, test/rule, file:line and error before pruning. Classify code, fixture, snapshot, asset, audit or infrastructure failure; fix root cause with minimal changes and regression coverage. Never weaken assertions, skip required tests or auto-accept snapshots.
- Use light local checks only if useful; no full suite by default. Review diff and rerun required CI on the new candidate. Report actual checks and unresolved risks.
- Selector self-test: python3 tests/tools/ci-select.py self-test. Manual dispatch: gh workflow run ci.yml --ref <branch> -f level=standard (when authorized).
