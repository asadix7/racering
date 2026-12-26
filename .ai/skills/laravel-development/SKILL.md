---
name: laravel-development
description: "Implement Laravel, Blade, routes, models, migrations, services or frontend assets in Atorit."
---

# Application development
AGENTS.md defines stack, safety, review and CI policy; do not reload it if already in context. Load impact-check and relevant Boost skills. Confirm versions in composer.lock/package manifests only when needed.
- Laravel uses legacy directory layout: controllers app/Http/Controllers, models app/Models, services app/Services, policies app/Policies, ranking app/UniversalRanking. Routes are split by concern; inspect middleware and permissions. Helpers in app/Helpers.php and app/CollectionHelper.php are autoloaded.
- Follow existing architecture, named routes and module conventions. Reuse existing services and utilities. Use migrations/seeders/factories and regression tests appropriate to the change; read docs/testing/00.9.6-deployment-migrations.md for risky migrations.
- Legacy assets: resources/js, resources/sass, resources/css; build-assets.cjs and asset-sources.cjs map inputs to public/assets and public/mix-manifest.json. Use npm run dev for preview, npm run build for production; preserve required generated outputs. For modern UI inspect bin/build-modern-ui and experiments/modern-ui manifests. For module assets consult docs/frontend-assets.md.
- Use Boost search-docs for version-sensitive Laravel APIs, database-schema for relevant schema inspection when connected. If unavailable use migrations, installed source and official docs; do not inspect secrets or real data.
- Add behavior tests in Unit, Feature, Characterization, Surface or e2e as appropriate. PHPUnit 11 and the isolated Docker stack enforce tests/bootstrap.php; never bypass. PHPStan/Larastan are isolated in tests/tools/phpstan; CI owns full checks.
- Review affected consumers and report unverified UI/RTL or functional behavior. Use github-workflow for CI failures.
