# UI-07.1 — Public team experience audit

Baseline: main f6daffcfd4a9b8f0f50b282934ba79bcfe67b654. Scope: /teams, /teams/{publicId}, /teams/rankings, /teams/compare and their public shell. Evidence: user screenshots of directory and comparison before package 06 merge; source review at baseline. Not a live browser audit. No application changes in this phase. Private/dashboard/admin appearance and unrelated legacy pages excluded.

## Findings and priorities

| ID | Severity | Source evidence | Required outcome |
|---|---|---|---|
| PUB-01 | Critical | components/modern/public/layout.blade.php opts into appearance=public; components/modern/layout.blade.php emits mutually exclusive modern-public / modern-glass classes. glass-theme.css selectors require modern-glass. public-layout.css sets shadow:none, opaque surfaces, small radii and forces a red gradient. | Establish composable public shell + glass appearance with explicit team-only opt-in, shared tokens and specificity tests. Preserve existing public header/footer contracts and other modules. |
| PUB-02 | High | ui/button.blade.php only exposes variant/href/type; app.css sets 44px min-height and fixed padding. public-layout.css overrides primary background with gradient. follow-control.blade.php uses primary for non-following. | Shared size/density API with accessible hit areas, icon/quiet/secondary variants, one dominant action per composition, avoid red gradient. Keep existing default contract in private/admin. |
| PUB-03 | High | public-layout.css directory heading clamp(2rem,5vw,3.75rem); four fixed columns >=1200px; entity-card + team-card identity/action slots, margin overlap and auto footer; conditional tagline, region, follow feedback. | Compact discovery header/filter, adaptive grid with deliberate sparse-results behavior; coherent cover/avatar/name, consistent card action rows and restrained follow action, graceful missing image/long name. |
| PUB-04 | Critical | public/partials/header.blade.php puts introduction, six stats, chart, two links, membership terms inside profile-hero summary; show.blade.php places honors/history before journal/members in separate grids. | Identity-first hero, dedicated membership action, compact stats, journal/members/history/honors navigation and independent sections; avoid nested blurred cards, preserve realtime and pagination contracts. |
| PUB-05 | Critical | compare/index.blade.php uses ui-sporting-grid for two text inputs and button, producing equal-width stretched controls. TeamComparisonController resolves username/ULID or returns 404. | Shared accessible async team picker (avatar, name, game, keyboard, empty/error states), same-game restriction server-side, selection via public identity, swap/clear, compact centered compare action, meaningful initial state. |
| PUB-06 | High | compare/results.blade.php renders two profile heroes with five stat cards each, then four more stats; ranking results uses generic table and long rules description. | Symmetric comparison, readable direct-match metrics, labeled win ratio and match history; compact rankings with identity/position/points emphasis, mobile readable table and useful no-results state. |
| PUB-07 | High | directory uses shared teamDirectory debounce/cancel/pagination; compare uses createAsyncInteraction but handwritten adapter. Public profile uses header/snapshot and section refs. | Reuse existing request/fragment layer; validate loading, empty, failure/retry, stale response, back/forward, native GET fallback, follow/join state, keyboard and realtime refresh. Do not introduce parallel transport. |
| PUB-08 | High | public-layout.css uses opaque header/footer, legacy-style gradient CTA, independent font tokens; app.css imports multiple overlapping style layers. | Audit token cascade and actual computed styles; public team shell polished without changing unrelated legacy pages. Unify typography, spacing, borders, shadow and focus; RTL logical properties. |
| PUB-09 | High | tests/e2e/modern-gallery-smoke.mjs tests gallery light/dark 320/375/768/1280 and glass colors, not proof of actual public team page composition. | Add deterministic populated/empty public page screenshots and functional assertions; visually review before acceptance. Gallery must exercise actual public compositions and glass variant, not isolated primitives only. |

## Next phases
07.2 gallery and shared design tokens: audit button, card, profile hero, entity card, follow, avatar, filters, team picker, stat, medal, chart, table, empty/skeleton, dialog, navigation. Establish public opt-in compatibility. 07.3 directory. 07.4 profile. 07.5 ranking/comparison. 07.6 async/motion integration. 07.7 visual review and regression. No admin redesign unless a shared regression is identified.

## Acceptance gates
- 320,375,768,1280,1440 CSS px, light/dark, guest/member/owner; no horizontal viewport overflow, clipped actions or unreadable mixed RTL/LTR names. Local table overflow permitted.
- Test 0/1/3/many teams, missing cover/avatar, long names, free/paid/invite membership, no sporting results and populated history. Use deterministic fixtures, never fabricated production stats.
- Shared glass tokens actually applied (computed style), translucent layered surfaces with opaque fallback, restrained brand red, consistent visual hierarchy. Compact controls with accessible touch targets and visible focus.
- Keyboard picker, loading/skeleton without layout jump, no-result/error/retry, canceled requests, stale response protection, history navigation, no duplicate writes; reduced motion/transparency and contrast checks.
- No new disclosure of private data, no weakened permissions, no schema or unrelated legacy/admin visual change.
- Capture full-page and key component screenshots in CI; human visual review required in addition to green CI. Record before/after and acceptance checklist. No claim of visual acceptance from source review.

## Limitations
No browser session or deployed authenticated screenshots verified in this audit. Screenshot evidence is supplied by user and may predate current deployment. Exact visual regression attribution needs browser capture. Changes deferred to following phases.

## 07.2 shared design foundation
Added opt-in public-glass composition (no consumer page switched yet), compact size variants and quiet action, configurable follow idle variant, shared discovery card/grid styling, reusable Alpine picker with preview data and shared HTTP adapter endpoint contract, gallery compositions and browser assertions. Production picker endpoint, selected-game synchronization and native flow integration belong to 07.5; no public route added. Existing default button/follow and private/admin appearance unchanged. Actual screenshots and CI pending. Gallery sample data explicitly synthetic.

## 07.3 public directory
Opted /teams into public-glass, reused entity cards and compact follow controls with explicit discovery opt-in (dashboard defaults preserved), compacted search, added existing compare navigation, and used auto-fill tracks for sparse results. Existing GET/fragment contracts, visibility, follow permissions and name ordering unchanged. No new sorting or per-card comparison selection; comparison flow belongs to 07.5. CI and visual acceptance remain pending. Verify guest and signed-in states, native GET, empty/sparse/many results, mixed-direction names and both themes at 320–1440px.

## 07.4 public profile
Opted profile into public-glass; identity hero separated from introduction/statistics, performance and membership terms; membership remains the dominant action, follow/share compact. Added native section links and moved journal/members before honors/history. Kept header/snapshot fragment boundaries, refs, membership forms and authorization intact. No controller, route or schema changes. Full CI deferred to consolidated 07 PR. Visual review and guest/member/paid/invite/transfer/live refresh regression checks pending.

## 07.5 public sporting
Glass ranking and comparison, compact controls, symmetric metrics table, rank emphasis, public team search limited to 12 visible teams, optional game constraint and throttling. Picker reuses shared HTTP adapter and cancels stale requests; server still enforces distinct teams of same game. Native identifier fallback retained; back/forward restores server labels by reload. New GET /teams/search route only; no schema changes. CI deferred. Browser and endpoint regression checks pending.

## 07.6 public interactions
Connected the production comparison picker (07.5 input replacement had not applied), restored server-resolved selection and game metadata on browser history navigation without full reload, canceled obsolete directory searches immediately during debounce, added picker waiting state and shared async-region progress and restrained motion with reduced-motion support. Native GET and existing live profile contracts retained. CI deferred to integrated PR; runtime verification pending.

## 07.7 final polish and verification gates
Reserved comparison and ranking route names for new usernames, corrected comparison retry/history synchronization, guarded picker invalidation, refined wrapping and small-screen layout. Expanded gallery to 1440px and added picker invalidation/escape assertions. Added real guest directory/rankings/comparison screenshot and overflow checks at five widths in both themes. These browser contracts run in full browser suite; consolidated PR full CI also runs gallery checks. Actual browser execution, screenshots, populated profile/member scenarios and human visual acceptance are still pending; do not treat source review as visual sign-off. Check existing username collisions before deployment.
