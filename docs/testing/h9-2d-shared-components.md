# H.9.2d — Shared interactive compositions and gallery
Refs #344; stacked on #347, #346 and #345.

- C05: context-picker uses server-authorized links and native details/summary, no JS required for links; existing team-picker remains a distinct form-field control with unchanged API.
- C07: compact/selected variants of public.team-card compose team-panel.team-context-card. The context component accepts explicitly supplied authorized facts; no implicit financial or role discovery. Missing counts are omitted, zero is visible. Separate action link and content; no nested interactive link.
- C04/C17/C18: reuse existing action-menu, glass filters, filter-bar, data-table and drawer. Gallery transaction detail uses the shared dialog, not a new finance endpoint.
- C01/C02/C03: gallery demonstrates opt-in dirty/history and existing wizard; async GET transport exercised by the H.9.2b browser fixture, no fabricated production endpoint.
- Gallery samples are synthetic and local; no product screen migration, permission changes, database changes or live mutations.
- Tests: Blade render, existing gallery browser suite with context keyboard navigation, selected state, absence of role facts not supplied by the caller and drawer focus restore. Test execution pending CI.

After stacked PRs are reviewed and merged in order, verify /admin/ui-kit in both themes and mobile/desktop before H.9.3. Server-side consumers must filter team links and facts by current authorization, not infer access from UI.
