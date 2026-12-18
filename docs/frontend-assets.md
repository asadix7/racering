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
