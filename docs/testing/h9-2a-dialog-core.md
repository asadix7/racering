# H.9.2a — Shared native dialog core

Related: #344. Scope: enhance the existing Blade/native dialog; no route, database, payment, policy or domain changes.

- Existing sizes and presentations remain. Responsive presentation uses sheet motion on small screens; reduced motion is respected.
- User close controls, Escape, and native method=dialog dismissal share a guard. Pending async-region/public mutations, busy forms (including external form-associated controls), and explicit data-ui-kit-pending markers block dismissal and announce the reason.
- Explicit data-ui-kit-dirty="true" asks for confirmation before user dismissal. Consumers own dirty state and form data; automatic field tracking and route/history integration are deferred to H.9.2b. Closing does not cancel server operations or automatically reset forms.
- Programmatic close() remains available to confirmed-success and security cleanup; it is not blocked by UI guards.
- One kit dialog at a time. Native focus trapping and inertness remain; focus returns to the connected enabled opener or its action-menu summary where applicable.
- Optional :scroll-body="true" bounds the body scroll and keeps header and actions visible. Existing layout remains default to avoid clipping popovers and existing form layouts.
- Native withdrawal submission exposes aria-busy without changing its POST contract. Public join already exposes data-public-mutation; async forms expose aria-busy and data-async-mutation-pending.

Tests: ModernUiGalleryRenderTest and modern-gallery-smoke (both themes and viewports). Added coverage for busy Escape and close controls, associated external form, dirty decline/accept, programmatic close bypass, and rendered native semantics. Full CI is the execution authority. No history/modal deep-link or async-content implementation in this PR.
