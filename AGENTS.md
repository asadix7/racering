# Repository Guidelines

## Project Structure & Module Organization

Atorit is a Laravel 8 application requiring PHP 8.1 or newer, with Webpack and Sass for frontend assets.

- `app/` contains controllers, models, services, events, and ranking logic in `app/UniversalRanking/`.
- `routes/` separates web, API, dashboard, admin, console, and broadcast routes.
- `resources/views/` holds Blade templates; `resources/js/`, `resources/sass/`, and `resources/css/` hold frontend sources.
- `public/assets/` contains compiled bundles, images, and third-party assets. Check `asset-sources.cjs` for bundle inputs, then change the source and rebuild.
- `database/` contains migrations, seeders, and factories. Tests live in `tests/Unit/` and `tests/Feature/`.

## Build, Test, and Development Commands

Run commands from the repository root:

- `composer install`: install PHP dependencies.
- `npm install`: install frontend dependencies.
- `php artisan serve`: start the local application server after configuring the environment and database.
- `php artisan migrate`: apply migrations to the configured development database.
- `npm run dev`: compile development assets.
- `npm run watch`: rebuild assets as sources change.
- `npm run hot`: rebuild assets and reload the browser on changes through the local server on port 8080.
- `npm run prod`: create production bundles and update `public/mix-manifest.json`.
- `php artisan test`: run PHPUnit suites; use `--filter=ExampleTest` for a focused run.

## Coding Style & Naming Conventions

Follow surrounding formatting and use four-space indentation for PHP. Match PHP namespaces to directories and use PascalCase class names, camelCase methods, and descriptive migration names. Preserve existing Blade and asset naming patterns, such as `single-blog.blade.php` and `script-panel.js`. No root formatter or lint script is configured; avoid unrelated formatting changes.

## Testing Guidelines

PHPUnit 9 is configured in `phpunit.xml`. Name test files `*Test.php` and methods `test_*`. Put isolated logic checks in Unit and application behavior checks in Feature. Add regression coverage for changed behavior; no minimum coverage percentage is enforced. Configure a separate test database before database-dependent tests: SQLite overrides are currently commented out. For UI changes, verify affected pages, responsive layouts, and Persian/RTL rendering.

## Commit & Pull Request Guidelines

History uses short descriptive subjects such as `Add views` and `Redesign Part I`, without a consistent Conventional Commits prefix. Write focused, informative subjects. PRs should explain behavior changes, link relevant issues, list validation performed, and include screenshots for visual changes. Note migrations and configuration requirements.

## Configuration & Workspace Safety

Keep credentials out of commits and documentation. Do not include `.env`, runtime logs, or user uploads in changes. Preserve unrelated working-tree edits and review staged files before committing.
