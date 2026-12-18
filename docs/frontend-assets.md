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
