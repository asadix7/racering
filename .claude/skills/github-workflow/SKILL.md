---
name: github-workflow
description: "Use for Git/GitHub operations, branch or PR preparation, and CI failure analysis in Atorit (racering). Covers the repository's existing main-target PR flow, merge policy constraints, targeted CI levels, and minimal-diff fix workflow without changing CI/CD or GitHub settings."
---

# GitHub Workflow and CI Failure Analysis — Atorit (racering)

## Repository facts

- Remote: `asadix7/racering`; default branch: `main`. Branch naming follows `feature/...`, plus `fix/...` and `docs/...`; PRs target `main` (existing feature work used `feature/trello-1-teams-phase-*`).
- Existing repo merge settings allow merge commits, squash, and rebase; `deleteBranchOnMerge` is disabled. **Never change repository settings, branch protection, Actions workflows, secrets, or merge policy without explicit approval.**
- Recent commit subjects use short scopes like `feat(teams):`, `fix(teams):`, `test(surface):`, `refactor(teams):`, `docs(teams):`; older history uses short descriptive subjects (see `AGENTS.md`). Follow recent history with one focused subject per commit.
- No commit, push, PR, merge, force-push, or destructive git command without user approval. Preserve unrelated working-tree edits; never commit `.env`, logs, uploads, or secrets.

## Branch and PR preparation

1. Branch from up-to-date `main`; keep the diff scoped to the task and rebase/merge only per user instruction. Do not create worktrees or planning documents for simple tasks; use them only when the user asks or isolation/complexity genuinely requires it.
2. Project policy overrides generic Superpowers full-suite steps: run only light, targeted checks locally; GitHub Actions owns full PHPUnit/Playwright/impact suites after push. Quality, security, and complete architecture analysis take priority over token savings; no artificial token caps. Run `code-review` (and `impact-check` for UI/CSS/JS) before pushing. Ensure tests/docs for changed behavior are included; note migrations, env/config changes, and visual verification in the PR description.
3. Push to trigger CI; do not change `.github/workflows/ci.yml` or related CI files to bypass a failure. PR checks must be evaluated on the exact candidate SHA; skipped jobs are not passes.
4. Merge only after required checks pass and the user approves the merge method already configured for the repo. Do not auto-accept snapshots/screenshots or weaken tests to make CI green.

## CI execution policy (`.github/workflows/ci.yml`)

- Triggers: push `main`; PRs to `main` and `feature/trello-1-teams-phase-*`; nightly `30 23 * * *` (03:00 Tehran, next day); manual `workflow_dispatch` with `level` in `targeted` (default), `quick`, `standard`, `journeys`, `full`.
- `plan` (`Select affected tests`) runs `tests/tools/ci-select.py` to choose suites from changed files and prints reasons in the run summary. Docs: `docs/testing/ci-execution-policy.md`, `docs/testing/ci-targeted-execution.md`.
- Explicit push-message markers widen runs: `[ci quick]` = all business + schema + quality + frontend; `[ci standard]` / `[ci baseline]` = quick + Surface + dependency audits; `[ci journeys]` = standard + critical browser journeys; `[ci full]` / `[ci browser]` = all Playwright + KnownBugs. Manual dispatch uses `level=...` instead. Nightly is full. Broader marker wins; PR runs stay Standard even if a source commit has an opt-in marker (that push has its own run).
- Jobs: `plan`, `backend` (Backend / PHPUnit), `surface` (Nightly / Surface contracts), `known-bugs` (Nightly / KnownBugs, report-only), `quality` (Lint/PHPStan/Blade), `frontend` (Webpack/CSS impact), `browser` (Playwright), `audit` (Composer + npm, four lockfiles via `tests/tools/dependency-audit.sh`).
- Use Quick for ordinary feedback; Standard for review/routine integration; request Journeys for user-flow changes (auth, roles, payment, tournament entry, match scheduling); Full for visual changes, risky infrastructure, broad changes, or before release. KnownBugs is a separate report-only suite: a green job does not mean known bugs are fixed.

## CI failure analysis and fix workflow

1. **Identify the run and exact SHA:** `gh run list --workflow ci.yml --limit 5`, then `gh run view <run-id> --json headSha,status,conclusion,url,jobs` or `gh run view <run-id>`. Read the `plan` summary to see which suites were selected and why.
2. **Get only the failed evidence:** `gh run view <run-id> --log-failed` (pipe through a limited filter/head; never dump full logs or secrets). Note job name, failing test/rule, file:line, and whether jobs were skipped. Immediately preserve run ID, SHA, failing job/test, and error evidence in the current summary/note before any context pruning; project DCP disables automatic error-output purge, but model-driven pruning still requires these facts to be kept. If CI evidence is missing later, re-fetch with `gh run view <run-id> --log-failed` rather than guessing.
3. **Classify the failure:** selector/routing; PHP syntax/lint or PHPStan baseline; Blade/Surface snapshot; backend PHPUnit (DB/suite isolation, fixture); frontend Webpack/CSS; dependency audit advisory; Playwright/browser; KnownBugs report-only; or infrastructure/Docker cache. Do not treat skipped/unrun suites as passing.
4. **Reproduce locally with the narrowest check available:** read the failing test/rule and changed files; `php -l` changed PHP; run targeted PHPUnit only if the test environment is available (otherwise use project Docker test stack/CI scripts, e.g. `docker compose --env-file .env.testing -f docker-compose.test.yml ...` as used in the workflow); frontend via `npm run dev`; inspect snapshots instead of accepting them. Do not print `.env.testing` or secrets.
5. **Fix the root cause minimally:** keep the change scoped; add/adjust regression tests where behavior changed; never edit CI workflow, weaken assertions, skip tests, or auto-accept snapshots/screenshots just to pass. If failure is environmental/infrastructure, report evidence and ask before changing anything.
6. **Verify and hand off:** re-run the targeted check(s), run `code-review`, report files changed, checks run, and remaining skips. Commit/push only with approval; after push, review the new run on the exact SHA and request a heavier level (Journeys/Full) when risk warrants.

## Useful existing commands

- Local CI selector self-test: `python3 tests/tools/ci-select.py self-test` (no Docker needed).
- Manual run: `gh workflow run ci.yml --ref <branch> -f level=standard` (ask before triggering if it affects shared runs; never change settings).
- Impact/Docker-based local suite (if Docker is available): `bin/impact quick|standard|full` (see `docs/testing/README.md`).
