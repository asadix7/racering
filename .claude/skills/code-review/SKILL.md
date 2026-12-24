---
name: code-review
description: "Use before every commit or push and whenever reviewing a diff or pull request in Atorit (racering). Runs a focused pre-push review of architecture and standards, security and access control, regressions, Eloquent performance/N+1, conditional Livewire/Mary UI, validation, migrations, and targeted tool checks on changed files only."
---

# Pre-Push / Diff Code Review — Atorit

Review the diff plus every direct consumer and architecture interaction; do not skip relevant files, deep analysis, or full-capacity reasoning to save tokens. Scope searches for efficiency, not as an artificial cap (`rg -m`, `fd --max-results`, pipe long output through `Select-Object -First`/`head`). Quality, security, and completeness outrank token reduction. Project policy overrides generic Superpowers full-suite/worktree/planning steps: local checks are light and targeted, full suites belong to GitHub Actions. Never print `.env` values, tokens, or full logs; redact findings.

## 1. Git hygiene and readable diff

- `git status --short`; check staged, unstaged, and untracked files. Do not include runtime logs (`storage/logs/*.log`), `.env*`, uploads, local build artifacts, or unrelated formatting.
- Compare against the base: `git diff --name-only <base>...HEAD` and `git diff --name-only` for working changes. Read the diff with `git diff <base>...HEAD -- <paths> | delta --paging=never`.
- Confirm generated assets are rebuilt from sources, not hand-edited, and no snapshot/screenshot was blindly accepted.

## 2. Laravel architecture and standards

- Follow sibling conventions and Boost's `laravel-best-practices`; avoid introducing a second pattern for the same job.
- Check controller/service/action boundaries, form requests/validation, policies/Gates or permission middleware, route names/guards, events/listeners/jobs/notifications side effects, and config/cache usage. Look for dead code and unrelated refactors.
- Blade: escaped `{{ }}` for untrusted data, no unsafe `{!! !!}`, no new global SCSS/JS without `impact-check`, RTL/Persian text preserved. Docs/comments accurate, no secrets.

## 3. Security and access control

- Every changed route/controller/action has authentication and authorization; check ownership/tenant/team checks (IDOR), role/permission names, policy coverage, and signed/expiring URLs.
- Verify validation rules, file upload path/type/size restrictions, mass-assignment safety (`$fillable`/`$guarded`, avoid `$request->all()`), raw SQL, SSRF/open redirect, rate limits, and CSRF/session handling. Do not log sensitive data.
- Targeted secret scan on changed directories only: `gitleaks detect --no-git --source <changed-dir> --redact=100` (repeat for other changed dirs). If it flags anything, inspect the redacted finding and fix/rotate; never paste the secret.
- Structural checks (scoped): `ast-grep run -l php -p '$REQ->all()' <changed-paths>`, patterns for `DB::raw($$$)`, `withoutMiddleware($$$)`, `eval($$$)`; `rg` for `\{!!` in changed Blade files. Triage every hit in context.

## 4. Logic, regressions, and performance

- Trace changed behavior, edge cases (null/empty/zero), transactions around multi-step writes, concurrency/race/idempotency, cache invalidation, queues, events/listeners, notifications, time/Jalali/Verta handling, and money/ledger logic.
- Eloquent/N+1: inspect loops and Blade for lazy-loaded relations, add `with()`/`withCount()`/`load()`; avoid queries in accessors; select only needed columns; use `chunk`/`cursor` for large sets; check new where/order/join columns have suitable indexes.
- Check migrations for compatibility with existing data and deploy order: additive/nullable defaults, no destructive `down()`, safe backfill/index strategy, MySQL/PostgreSQL portability where relevant. CI owns schema snapshots; do not weaken or auto-accept them.

## 5. Livewire / Mary UI (conditional)

- Current main app has no Livewire or Mary UI. If the diff adds or touches them, verify authorization and validation inside actions, `#[Locked]` for immutable IDs, computed property caching, N+1 queries, stable `wire:key`, event names, loading/disabled states, and RTL/accessibility of Mary components.

## 6. Tests and dependency audits (targeted)

- Confirm changed behavior has matching tests in the relevant suite; read new tests to ensure assertions prove behavior.
- Only if `composer.lock` changes: `composer audit --locked --no-interaction` (read-only). Only if `package-lock.json` changes: `npm audit --package-lock-only --json --ignore-scripts --audit-level=low`.
- Only if Docker/Compose/IaC/config files change: `trivy config --skip-check-update --severity HIGH,CRITICAL <changed-config-dir>`. Do not run whole-repo or whole-drive scans.
- Local checks stay light and scoped to changed files (`php -l`, targeted tests only when the test environment is available, `npm run dev`); the GitHub Actions workflow runs the full suite after push. Do not edit CI/CD or weaken tests to get green.

## Output

- Report findings ordered by severity (blocking / major / minor) with file:line, evidence, and concrete fix. Distinguish verified facts from unverified risks.
- List the exact checks run and anything skipped (including visual/RTL checks). Do not commit or push without explicit approval.
- Before pruning context, preserve findings (file:line, evidence, severity), acceptance criteria, and any CI error evidence in the summary. If CI logs were pruned, re-fetch failed evidence with `gh run view <run-id> --log-failed`; project DCP disables automatic error-output purge while keeping dedup and model-driven pruning.
