# Project: Atorit — Front-End Development Rules

Project-specific overrides for Boost, Superpowers, DCP, PHP 8.3 compatibility, and Webpack/Sass are maintained in `.ai/guidelines/atorit-project.md` and synced into the Boost guidelines below; that override is authoritative on conflicts.

## MANDATORY: Impact Assessment on EVERY Change

This applies to every request, every agent and subagent, with no exceptions (CSS, JS, Blade, PHP, routes, migrations, config — anything).

Before editing, and again before reporting done, follow the `impact-check` skill (`.claude/skills/impact-check/SKILL.md`). In short:
1. **Find every consumer** of what you touch (grep for the class, id, selector, SCSS variable/mixin, Blade partial/component, JS function, route name, model method, config key) — do not assume a change is local.
2. **Scope the change** to the target component. Never edit shared/global code (`general.scss`, `styles.scss`, `responsive.scss`, shared partials, layouts, base JS, models, middleware) without checking every page that uses it. Prefer a new scoped class over modifying a shared one.
3. **Verify** visually (all affected pages, desktop + mobile, RTL) and functionally (forms, AJAX, modals, auth/permissions, redirects) — and rebuild assets with `npm run dev`.
4. **Report** in your final message: what you touched, what else uses it, what you checked, and anything unverified. If you could not verify something, say so — never claim "no side effects" without evidence.

## MANDATORY: Figma-to-Code Workflow

**Before implementing ANY Figma design**, you MUST invoke the `figma-pixel-perfect` skill:
```
/figma-pixel-perfect
```
This is non-negotiable. Do not write Blade, SCSS, or JS from a Figma design without loading this skill first. It enforces the exact extraction and verification protocol required for pixel-perfect output.


## Stack
- Laravel 13 (`^13.46`), PHP `^8.3` compatible (CI runs `php:8.3-cli`; local CLI may be 8.4); no Livewire/Tailwind/Mary UI in the main app
- Main app frontend: Webpack 5 + Sass + PostCSS via `build-assets.cjs` and `asset-sources.cjs`; there is no Vite manifest in the main app. `experiments/modern-ui` is an isolated Vite/Tailwind/Alpine spike—keep it isolated.
- SCSS (resources/sass/), compiled to public/assets/css/
- JS (resources/js/), compiled to public/assets/js/
- Blade templates (resources/views/)
- Bootstrap 5, jQuery, SASS

## Front-End Pixel-Perfect Rules

### When implementing from Figma or any design reference

Extract and apply **every** value explicitly. Never approximate or guess.

**Typography**
- `font-size` — exact px/rem from design
- `font-weight` — exact numeric value (400, 500, 600, 700…)
- `line-height` — exact value (unitless or px)
- `letter-spacing` — exact value
- `font-family` — exact family name; verify it's loaded
- `text-align` — left / right / center (RTL: default right)
- `text-transform`, `text-decoration` — if present in design

**Colors**
- Use the exact HEX / RGBA from the design tool; never round or pick "close enough"
- Match opacity values exactly

**Spacing**
- `margin` and `padding` — every side individually, exact px/rem
- `gap` in flex/grid — exact value

**Layout & Sizing**
- `width`, `height`, `min-width`, `max-width`, `min-height`, `max-height` — exact values
- `border-radius` — per corner if they differ
- `border` — width, style, color
- `box-shadow` — x, y, blur, spread, color, inset flag

**Backgrounds**
- `background-color`, `background-image`, gradients — exact values
- `background-size`, `background-position`, `background-repeat`

**Flex / Grid**
- `flex-direction`, `justify-content`, `align-items`, `align-self`
- `flex-wrap`, `order`, `flex-grow`, `flex-shrink`
- `grid-template-columns/rows`, `grid-column/row` spans

**Direction (RTL/LTR)**
- This project is **RTL** (Persian). Default: `direction: rtl`, `text-align: right`
- For any component: check design for direction explicitly
- Use `margin-right`/`padding-right` instead of left equivalents where RTL applies
- Use logical CSS properties (`margin-inline-start`) when consistent with codebase

**Icons & Images**
- Never use remote CDN icon URLs in production code
- Download every icon/image to the appropriate local directory:
  - SVG icons → `public/assets/img/icons/`
  - Raster images → `public/assets/img/`
  - Background images → `public/assets/img/bg/`
- Reference them with the correct relative path or Laravel `asset()` helper
- Preserve original filename; if ambiguous, use a descriptive kebab-case name

**States**
- Implement `:hover`, `:focus`, `:active`, `:disabled` exactly as designed
- Match transition duration and easing if specified

**Responsive**
- Apply breakpoints exactly as defined in the design
- Mobile-first or desktop-first — follow the existing project convention (check resources/sass/responsive.scss)

## Code Conventions

- SCSS goes in `resources/sass/`; JS goes in `resources/js/`
- After changing SCSS/JS, run `npm run dev` (or `npm run prod` for production)
- Blade components/partials live under `resources/views/`
- Use existing SCSS variables from the project before hardcoding new values
- Do not add unused CSS rules or dead JS

## Asset Pipeline
- Compiled CSS: `public/assets/css/style.css`
- Compiled JS: `public/assets/js/app.js`
- Mix manifest: `public/mix-manifest.json`

===

<laravel-boost-guidelines>
=== .ai/atorit-project rules ===

# Atorit Project Overrides (Authoritative)

These project-specific rules take precedence over generic Laravel Boost and Superpowers guidance whenever they conflict. Verify current facts from `composer.json`, `composer.lock`, `package.json`, `phpunit.xml`, `docker/test/Dockerfile`, `tests/bootstrap.php`, and `docs/`.

## Runtime, dependencies, and architecture

- Application: Laravel `^13.46` (locked `v13.46.0`), PHP requirement `^8.3` (Composer platform `8.3.12`), PHPUnit `^11`, Composer 2.10.x. Local CLI may run PHP 8.4.5, but all code must stay PHP 8.3 compatible for CI (`docker/test/Dockerfile` uses `php:8.3-cli`) and production. Do not use PHP 8.4-only syntax or features, and do not treat the local PHP version as the deployment target.
- No Livewire, Mary UI, Tailwind, or Alpine in the main application. `experiments/modern-ui` is an isolated Vite + Tailwind 4 + Alpine spike; keep it isolated and do not copy its tooling into the main app unless the user asks.
- Main frontend: Blade + Bootstrap 5 + jQuery + classic JS; Webpack 5 + Sass + PostCSS built by `build-assets.cjs` with entry maps in `asset-sources.cjs`. Outputs go to `public/assets` and `public/mix-manifest.json`. Use `npm run dev` / `watch` / `hot` / `production` (`build` and `prod` alias production); never edit generated/minified files. There is no Vite manifest in the main app—ignore Vite manifest guidance in generic Boost guidelines.
- PHPStan + Larastan are isolated in `tests/tools/phpstan/` and run through Docker (`tests/tools/phpstan/run.sh`); no root Pint/PHPStan/Rector dependency. Do not install tools or change dependencies, CI/CD, or GitHub settings without explicit approval.
- Tests: PHPUnit `^11` configured by `phpunit.xml` (suites Unit, Feature, Surface, Characterization, KnownBugs, plus `tests/e2e` Playwright). `tests/bootstrap.php` refuses to run outside the throwaway MySQL test stack (`APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=mysql-test`, `DB_DATABASE=atorit_test` or `atorit_e2e`, no cached config). Use the Docker/CI test stack when available; never bypass that gate or run against real data.

## Quality and workflow precedence (overrides generic Superpowers steps)

- Quality, correctness, security, completeness, and understanding the architecture and business logic take priority over token reduction. Do not impose artificial token/output caps or truncate necessary code review, architecture analysis, or learning. Read relevant project docs, Boost skills, and Superpowers skills fully when needed; use the model's full capacity for deep analysis. Skip reads only when clearly irrelevant or already known.
- Local verification is light and targeted to changed files only: `php -l <changed.php>`, targeted test file/filter only when the test environment is available, and `npm run dev` for JS/SCSS changes. GitHub Actions owns full PHPUnit, Playwright, impact, and dependency-audit suites after push. Generic Superpowers requirements for a full local test suite (for example `finishing-a-development-branch`, `executing-plans`, or `subagent-driven-development`) are overridden: do not run full local suites unless the user explicitly asks. A specific targeted check may require the project Docker stack, but that never justifies running a full local suite.
- Do not create git worktrees, planning documents, or multi-stage planning/execution ceremonies for simple, well-scoped tasks. Use a worktree only when the user requests it or isolation is genuinely necessary; write plan docs only when asked or for a genuinely complex multi-session task. For simple tasks, start directly after the mandatory `impact-check`; never skip impact-check or safety checks.
- The mandatory `impact-check` workflow in `CLAUDE.md` still applies. Preserve unrelated edits; never read/print `.env` or secrets; never commit, push, change dependencies, CI/CD, or GitHub settings without approval.

## Context pruning (DCP) preservation

- Before compressing/pruning context, explicitly preserve the user's objective, constraints, acceptance criteria, architecture decisions and rationale, exact failing CI/test evidence (run ID, SHA, job, test/rule, file:line, error), verification results, open risks, and next steps in the current summary/note. Do not drop unresolved work or invent details; distinguish verified facts from assumptions.
- Project DCP configuration keeps deduplication and model-driven pruning but disables automatic error-output purge, so failed test/CI evidence is not replaced early with placeholders. If CI evidence is missing or pruned, re-fetch only the failed evidence with GitHub CLI (`gh run view <run-id> --log-failed`, or `gh run view <run-id> --json headSha,status,conclusion,url,jobs`); full session history remains stored.
- Do not add blanket tool-output protection. Preserve only relevant facts in the summary; skip irrelevant/repeated tool output and duplicate docs.

## Boost, MCP, and skill maintenance

- Canonical shared skills live in `.ai/skills/<name>/SKILL.md`; sync them to `.agents/skills` (OpenCode/Codex) and `.claude/skills` (Claude Code) with `APP_ENV=local php artisan boost:update --no-discover`, then keep the generated copies in sync.
- Authoritative project rules live in `.ai/guidelines/atorit-project.md`. Boost includes `.ai/guidelines` in every guideline composition ahead of vendor guideline rules, so future `boost:update` runs preserve this override instead of restoring stale PHP 8.4/Vite assumptions. Edit this file rather than the generated `<laravel-boost-guidelines>` block.
- Do not run `boost:install --mcp` or rewrite MCP config without repair: Boost 2.11's OpenCode adapter emits the obsolete flat `mcp.<name>` + `enabled` shape. OpenCode v2 requires `mcp.servers.laravel-boost` with `type: "local"`, `command: ["php", "artisan", "boost:mcp"]`, `environment: { "APP_ENV": "local" }`, and no `enabled` field. `.mcp.json` uses `mcpServers.laravel-boost.env.APP_ENV=local`; `.codex/config.toml` uses `[mcp_servers.laravel-boost.env]` with `APP_ENV = "local"`. After any Boost/MCP update, validate JSON/TOML and confirm `opencode mcp list` shows `laravel-boost connected`.
- `boost:update --no-discover` updates guidelines and skills only (not MCP). If Boost's hosted `search-docs` returns 500/400 (observed upstream), use installed `vendor/` source and official docs, then retry later.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v13 rules ===

# Laravel 13

- Use `search-docs` for version-specific Laravel documentation and code examples before changes that depend on Laravel APIs or behavior.
- This project upgraded from Laravel 10 without migrating to the new streamlined Laravel file structure.
- This is perfectly fine and recommended by Laravel. Follow the existing structure from Laravel 10. We do not need to migrate to the new Laravel structure unless the user explicitly requests it.

## Laravel 10 Structure

- Middleware typically lives in `app/Http/Middleware/` and service providers in `app/Providers/`.
- There is no `bootstrap/app.php` application configuration in a Laravel 10 structure:
    - Middleware registration happens in `app/Http/Kernel.php`
    - Exception handling is in `app/Exceptions/Handler.php`
    - Console commands and scheduled tasks register in `app/Console/Kernel.php`
    - Rate limits likely exist in `RouteServiceProvider` or `app/Http/Kernel.php`

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
