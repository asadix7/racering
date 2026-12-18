# Frontend assets — incremental development

Keep the existing Blade/jQuery frontend and shared bundles. For a new module, prefer local assets and push them only from the views that need them:

```blade
@push('page-styles')
    <link rel="stylesheet" href="{{ asset('assets/modules/example/page.css') }}">
@endpush

@push('page-scripts')
    <script src="{{ asset('assets/modules/example/page.js') }}"></script>
@endpush
```

These stacks are supported in the public, dashboard and auth layouts. Keep module styles scoped to a module root; do not rely on new global selectors or globals. Files referenced with asset() must exist under public/. Existing legacy resources and @section('head') / @section('script') remain unchanged.

Development: npm run watch rebuilds only affected JS bundles or styles; npm run hot also reloads on Blade changes without rebuilding assets. Restart the watcher after changing the build configuration or dependency installation. Production: npm run production generates a full build and a hashed manifest without CSS source maps. Development builds retain maps. Production builds remove stale generated CSS maps. Liara's buildAssets setting must remain enabled.

## Extracted public and home styles (phase 1)

The seven former inline CSS blocks live in `public/assets/css/frontend/` as readable, standalone CSS sources. Webpack builds separately named `.min.css` files through the existing PostCSS/autoprefixer/cssnano pipeline; the source files are never overwritten. Generated variants and their maps are ignored by Git. The production build writes their versioned entries to the existing mix manifest. The Blade stylesheet partial chooses a built asset when both the manifest entry and file exist; a clean checkout without a frontend build serves the readable source with a content hash instead. No Node runtime is needed to render PHP views.

The first helmet stylesheet stays before vendor/shared styles; its two override sheets stay after them. Header, home and conditional section sheets retain their previous template positions and cascade order. URLs formerly produced by Blade are relative to the CSS directory. No selector pruning, JS extraction, HTML minification or redesign is included. Do not edit the generated variants. Run `npm ci && npm run production` before deployment, and rebuild after a source change. Existing shared assets retain their build behavior.

The production asset gate checks all seven entries, their size budgets, local image/font URLs and absence of restored inline CSS in these templates. The visual suite includes desktop/mobile and dark/light homepage loading checks; existing screenshot baselines are not changed. Review the real browser and screenshots before merging. Existing realtime PRs may require a small header/template reconciliation, preserving both changes.

## Extracted frontend behavior (phase 2)

Header, shared public/dashboard behavior, authenticated rating/match reminders, homepage sliders and section scripts, and public search now use ten classic script entries from `public/assets/js/frontend/`. Each keeps its original template position and execution order; production Terser builds independent hashed `.min.js` files. Clean checkouts have readable fallback files. Do not edit generated variants. Header/home/global runtime configuration is rendered as JSON using Blade's escaping, not interpolated into executable JavaScript. Authenticated-only routes and handlers remain gated. The tiny early theme script and web-push configuration remain inline intentionally.

The home/master template markup is tidied without a global HTML response minifier: such a minifier may alter meaningful inline whitespace, preformatted text or dynamic scripts. Existing Nginx gzip/Brotli settings must be inspected on the actual deployment before tuning compression. This is not a change to the server config. Production CI verifies script syntax, compiled sizes, manifest coverage, references, and a small inline script budget. Browser coverage checks the new assets and theme behavior. Existing realtime PRs need reconciliation of the extracted header code before merging.

## Runflare deployment

Runflare's Laravel image invokes `npm run --if-present build` after dependency installation. The `build` script is an explicit alias for `npm run production`, so the deployment now compiles and versions all frontend assets during image construction. Both CI production and browser build steps use `npm run build` to validate this same entry point. Keep development dependencies available during image construction; do not install or compile Node assets in the running application container. After deployment, verify `public/mix-manifest.json` contains the extracted `.min.css` and `.min.js` entries and check HTTP responses for the built assets. This fixes a skipped build, not a confirmed cause of any runtime container crash.
