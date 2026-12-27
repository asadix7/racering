# UI-00.5 — Team UI inventory and package 01 handoff
Reviewed source at d552e2adfbc54de30d5939de42dde186b8c74771. Static inventory, not deployed browser acceptance. Route placeholders are not literal test URLs; use an authorized fixture. Preserve authorization and public field projections.

## Page inventory
| Audience | GET route / surface | Current implementation | Planned work |
| --- | --- | --- | --- |
| Guest/member | /teams | modern/teams/public/index, results partial | redesign 01.5 |
| Guest/member | /teams/{publicId} (canonical username in view) | public/show, header/posts/members/snapshot partials, direct content already present | redesign 01.6, paid join 02, follow 03, statistics 05 |
| Signed-in | /dashboard/teams | modern/teams/index, selected team query | align 01.7 |
| Signed-in | /dashboard/teams/create | modern/teams/form | redesign 01.4, cover 01.2 |
| Owner/authorized | /dashboard/teams/{publicId}/edit | same form | redesign 01.4 |
| Signed-in | /dashboard/teams/membership | membership view + invitations, requests, join, manage, offers partials | preserve, extend paid flows 02 |
| Authorized | /dashboard/teams/captains | captains view | preserve |
| Authorized | /dashboard/teams/transfer | transfer view | preserve, paid transfer 02.6 |
| Authorized | /dashboard/teams/ownership | ownership view | preserve |
| Authorized | /dashboard/teams/content | content and content-manage | retain management, integrated journal 01.6 |
| Authorized | /dashboard/teams/match-operations/{kind}/{id} | match-operations | extend 04.6 |
| Authorized finance | /dashboard/teams/finance/wallet/{publicId} | legacy wallet entry/controller | preserve compatibility; check redirect/contract |
| Authorized finance | /dashboard/teams/finance/wallet/{publicId}/dashboard | wallet-dashboard | preserve, 02/04 integration |
| Authorized finance | /dashboard/teams/finance/wallet/{publicId}/transactions | wallet-transactions | preserve, 02/04 integration |
| Authorized finance | /dashboard/teams/finance/wallet/{publicId}/withdrawals | wallet-withdrawals + POST | preserve, native financial safety |
| Global admin | /admin/teams, /admin/teams/settings, /admin/teams/{publicId} | modern/teams/admin index/settings/show | redesign 06 |
| Global admin | /admin/ui-kit | component gallery | maintain with each component change |

Missing or incomplete user-facing flows (not implied new GET routes): tariff/paid membership, renewal/refund/revenue history (02); follow, followed teams, notifications (03); registration/lineup/payment/cancellation/prizes (04); ranking/history/performance/honors (05); admin oversight/settlement/dissolution (06). Existing POST finance routes and domain services must be reused after contract verification. Do not expose new links until actual routes/features exist.

## Sidebar inventory and migration
Legacy dashboard master includes right sidebar, left informational sidebar, top header, footer and chat widget; modern team panel has isolated segmented tabs; public layout has separate navigation. Group the right navigation only, not left recommendations. Preserve all 20 legacy entries, existing routeIs checks, Pro lock, unread counters, logout behavior, profile compact card and upgrade banner. Proposed grouping (route names from sidebar):
- General: dashboard, dashboard.user.profile.
- Competition: dashboard.competitions.plays, dashboard.competitions, dashboard.competitionCoupon.list (Pro lock), dashboard.banUsers, dashboard.matches, dashboard.complaints (badge), dashboard.awards, dashboard.competitions.followings. Add dashboard.head-to-head as existing route after reference review.
- Finance: dashboard.wallet, dashboard.payments. Team wallet remains contextual unless an authorized team is selected.
- Teams: teams.public.index, dashboard.teams.index, dashboard.teams.membership.index. Followed teams only when implemented. Create/edit/captain/content/ownership/transfer remain contextual or within team workspace; existing team tabs must remain reachable.
- Social/support/account: dashboard.blogs.followings, dashboard.followings, dashboard.notifications (badge), chats (badge), dashboard.tickets, dashboard.settings, dashboard.block.list, dashboard.logout.
Use authenticated viewer identity rather than viewed profile owner for navigation counters and privileges; verify current controller semantics before migration. One shared menu data contract, separate scoped render adapters if necessary for legacy Mix/jQuery and modern Vite/Alpine; avoid loading both full asset bundles. Preserve keyboard, focus, active group, mobile overlay and all existing destinations. Do not change global admin navigation or guest header in this task.

## Visual comparison (source values, not computed browser styles)
| Token | Original | Modern glass |
| --- | --- | --- |
| Body canvas | helmet-base: dark #0c0c0e, light #fff; panel.scss uses --bg-all | dark #0a0b0d, light #f0f2f7 plus two radial halos |
| Card | helmet-base gradient red alpha .12 dark/.06 light, black .20/.03; solid fallback #131316/#f9fafb | glass fill dark rgba(31,33,39,.58), light white .56; dense .94 both |
| Border | helmet-base white .04 dark / black .05 light; panel uses --border-color-hard | glass rim white .20 dark / rgb(100,110,135) .20 light |
| Blur | profile local 24px; other legacy contexts vary | 24px card, 36px floating, 16px dense |
| Theme persistence | legacy and modern public use site_theme (light flag; otherwise dark public) | team panel uses atorit_team_panel_theme and theme query |

Sources: public/assets/css/frontend/helmet-base.css, resources/sass/panel/panel.scss, resources/sass/panel/dashboard.scss, resources/views/frontend/dashboard/user-profile.blade.php, experiments/modern-ui/src/glass-theme.css, public-layout.css. Legacy cascade also includes helmet-components/overrides and Mix style.css; final token values require computed style comparison on actual reference pages. Do not equate public card gradient with all dashboard cards or blindly copy login-specific blur. Preserve approved palette, reduce halo/opacity mismatch via scoped tokens, no whole-card opacity, maintain contrast and reduced-transparency fallback. Theme bridging needs explicit contract, avoid divergent theme stores.

## Component reuse map
| Need | Existing component | Gap / task |
| --- | --- | --- |
| Team identity/header | ui/profile-hero, ui/entity-card, public/team-identity, ui/avatar | cover + direct profile action slots 01.2–3 |
| Upload | forms/file-upload, existing avatar field | cover persistence, validation, removal, crop/preview 01.2 |
| Members | ui/member-card, avatar-group | integrated profile 01.6 |
| Stats/honors | ui/stat-card, medal-card, series-chart, match-card, timeline | reference adaptation 01.3, actual data 05 |
| Sections | navigation/tabs, tab-panels, section-links | direct summary + deep tabs 01.6 |
| Journal | public posts partial, content/content-manage | reusable feed composition 01.3/6, preserve escaped content |
| Search/filter | public/search, filters, forms/filter-bar, pagination | reuse 01.5 |
| Forms/feedback | field/input/select/textarea/checkbox/wizard, dialog/notice/skeleton/empty-state | reuse; avoid duplicate primitives |
| Navigation | team-panel/layout, modern/admin/sidebar, legacy dashboard/sidebar | shared authenticated menu contract 01.3/7; admin separate |

Team model fillable includes avatar_path, not cover_path; form exposes avatar only. Verify complete schema and storage/service contract in 01.2 before adding nullable cover, authorization, file constraints, replacement cleanup, default and public projection. No migration in 00.5.

## UI-01.1 next task
Inspect actual reference views and styles: /@{username} authenticated user profile (user-profile.blade.php, competitions/posts/honors tabs), /dashboard/head-to-head (index/script, one and three player states, award partials), dashboard.competitions.create and custom type (create-tournament-new / create-tournament), /dashboard/settings (settings.blade.php). Confirm actual controller selection, responsive layout and computed styles in both themes. Deliver reference-to-component mapping, profile content hierarchy, common shell/menu contract, visual token proposal and cover contract handoff. No new UI or fake data in 01.1.

## Package 00 checkpoint
PRs 143 -> 144 -> 145 -> 146 -> this inventory branch. Five tasks implemented or statically documented, none accepted yet. At checkpoint inspect latest heads, reconcile dynamic route-matrix snapshots from measured results (not guessed), targeted Modern UI/Surface tests and browser checks at 320/375/768/1280 RTL both themes, role/access loss and async flows. No explicit full CI. Merge in dependency order, preserve branches until children retargeted or merge chain resolved; do not treat successful automatic CI as live acceptance.
