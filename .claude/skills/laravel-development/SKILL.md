---
name: laravel-development
description: "Use when implementing or changing Laravel backend, Blade, routes, models, migrations, services, tests, or Webpack/Sass assets in Atorit (racering). Load before editing to apply the project's actual stack, build and impact workflow, and local verification limits without duplicating Laravel Boost's generic rules."
---

# Laravel Development — Atorit (racering)

## Load first

- Read `AGENTS.md` (repository rules) and `CLAUDE.md` (mandatory front-end rules). Load the `impact-check` skill before every change. For UI/assets also read `docs/frontend-assets.md` and `docs/testing/README.md` when relevant.
- Use Boost's built-in skills instead of repeating them: `laravel-best-practices`, `testing-best-practices`, `socialite-development`, `infer-conventions`. For version-sensitive Laravel 13 APIs use Boost MCP `search-docs` rather than memory; if the hosted docs API errors (observed 500/400 upstream), fall back to installed `vendor/` source and official docs, then retry later.
- Verify versions from `composer.json`, `composer.lock`, and `package.json` before relying on a detail below.

## Actual stack (verified Dec 2026)

- Laravel `^13.46` (lock `v13.46.0`), PHP `^8.3` (Composer platform `8.3.12`; local CLI PHP 8.4.5 NTS), PHPUnit `^11`, Composer 2.10.3.
- No root Pint/PHPStan/Rector dependency. PHPStan + Larastan live in `tests/tools/phpstan/composer.json` and run in Docker via `tests/tools/phpstan/run.sh` against `phpstan.neon` + `phpstan-baseline.neon`.
- Frontend: Blade + Bootstrap 5 + jQuery + classic scripts; SCSS in `resources/sass`, JS in `resources/js`, CSS in `resources/css`. Webpack 5 + PostCSS + Sass build via root `build-assets.cjs` using entry maps in `asset-sources.cjs`; outputs go to `public/assets` and `public/mix-manifest.json`. Scripts: `npm run dev`, `npm run watch`, `npm run hot`, `npm run production` (`npm run build` is production). Never edit generated/minified files; edit sources and rebuild. Restart the watcher after build-config or dependency changes.
- No Livewire, Mary UI, Tailwind, or Alpine in the main app. `experiments/modern-ui` (Vite + Tailwind 4 + Alpine) is an isolated spike; do not copy its tooling into the app unless asked.
- Authoritative project overrides live in `.ai/guidelines/atorit-project.md` and are included ahead of Boost's vendor rules in every `boost:update`; trust manifests/lockfiles, `tests/bootstrap.php`, and current code over stale generic guidance. `docs/frontend-assets.md` and `docs/testing/` document extracted frontend and impact/CI tooling.
- Local environment: this checkout has no `.env` (never create it; never read or print credentials). No Redis/MongoDB and no guaranteed local DB. CI uses Docker Compose (`docker-compose.test.yml`, `.env.testing`) and owns full suites.
- Project policy overrides generic Superpowers steps: run only light, targeted local checks; do not run full local suites (`finishing-a-development-branch`, `executing-plans`, `subagent-driven-development` full-suite steps), create worktrees, or write planning documents for simple tasks. Quality, deep review, architecture analysis, and reading needed docs take priority over token savings; no artificial token caps.
- The project MCP configs (`opencode.json`, `.mcp.json`, `.codex/config.toml`) set `APP_ENV=local` for `php artisan boost:mcp` because Boost disables itself outside local/debug; keep that when regenerating MCP config. OpenCode v2 expects `mcp.servers.<name>` with no `enabled` field, but Boost 2.11 still generates the old flat `mcp.<name>` + `enabled` shape. `boost:update --no-discover` updates guidelines/skills only (not MCP); do not run `boost:install --mcp` without repairing OpenCode's shape afterward. Validate JSON/TOML and `opencode mcp list` shows `laravel-boost connected`. OpenCode uses `environment`, Claude Code `.mcp.json` uses `env`, Codex uses `[mcp_servers.laravel-boost.env]`. Skills are authored in `.ai/skills/<name>/SKILL.md` and synced to `.agents/skills` and `.claude/skills` via `php artisan boost:update --no-discover` (run with `APP_ENV=local`).

## Architecture

- Follow existing directories/patterns: controllers in `app/Http/Controllers`, models `app/Models`, policies `app/Policies`, services `app/Services`, ranking in `app/UniversalRanking`, events/listeners/jobs/observers/notifications, console commands in `app/Console`, view components in `app/View`.
- Routes are split by concern in `routes/` (`web`, `api`, `dashboard`, `admin`, `console`, `channels`). Check middleware, permissions (spatie/laravel-permission), and route names before adding routes.
- Helpers are autoloaded from `app/Helpers.php` and `app/CollectionHelper.php`. Do not add base folders or global abstractions without approval. Search for existing utilities with `rg`, `fd`, or `ast-grep` before writing new ones.
- Blade views live in `resources/views/`. For module assets prefer local `public/assets/modules/...` files loaded with `@push('page-styles')` / `@push('page-scripts')` as documented in `docs/frontend-assets.md`; keep shared/global SCSS/JS changes behind `impact-check`. Preserve RTL/Persian UI conventions.
- Migrations/seeders live in `database/migrations`, `database/seeders`; keep changes deploy-safe and review `docs/testing/00.9.6-deployment-migrations.md` for risky schema changes. Tests live under `tests/Unit`, `tests/Feature`, `tests/Characterization`, `tests/Surface`, `tests/KnownBugs`, `tests/e2e` (see Boost `testing-best-practices` and `docs/testing/`).

## Local workflow and verification

1. Check `git status` / `git diff`; preserve unrelated edits. Do not change product logic outside scope, install/change dependencies without approval, or edit `.github/workflows` CI/CD.
2. Map every consumer of what you touch before editing (`impact-check`); add or update tests for changed behavior in the matching suite.
3. Run only light checks for changed files: `php -l <file.php>`; targeted `php artisan test --filter=<TestClass>` only when the Docker test environment is available; `npm run dev` after JS/SCSS changes. Full PHPUnit/Playwright suites belong to GitHub Actions after push (or explicit `bin/impact` / manual workflow runs when Docker is available). A skipped or unrun check is not a pass.
4. Never run destructive DB commands on real data and never auto-accept snapshots/screenshots to hide diffs; CI verifies schema snapshots.
5. Before pruning context, keep objective/acceptance criteria, architecture decisions, verification results, and exact CI/test error evidence in the summary; if CI output was pruned, re-fetch with `gh run view <run-id> --log-failed`. Project DCP config disables automatic error-output purge; dedup and model-driven pruning remain.
6. Finish with the `code-review` skill. Report touched files, consumers checked, commands run, and anything unverified (especially visual/RTL checks).

## Tool habits

- Use scoped `rg`/`fd`/`ast-grep` for efficiency, not to skip relevant consumers or deep analysis. Read needed docs and skills fully; skip only clearly irrelevant or already-known material. Never read `.env` or display secrets.
