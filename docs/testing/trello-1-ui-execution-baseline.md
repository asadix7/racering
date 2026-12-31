# Team UI — approved execution baseline (2026-12-27)

> **مرجع جاری (2026-12-31)**: [وضعیت جاری و برنامه مصوب](trello-1-current-status.md) · [درخواست‌های تکمیلی کارفرما](trello-1-client-feedback-h7.md). هر تاریخ، درصد، وضعیت باز/انتظار یا ترتیب اجرای قدیمی در ادامه این فایل، سابقه تاریخی است؛ وضعیت ادغام و پذیرش فعلی فقط طبق این مرجع تعیین شود.

Status: approved plan; implementation and acceptance tracked separately. Supersedes the execution order of C/D, not historical evidence or domain requirements. Existing C.1.9a–c merged; C.1.9d maps to UI-00. No production acceptance claimed.

## Client design requirements
- Preserve approved palette; match original Atorit page background, surface transparency and glass/blur via shared scoped tokens, after comparing actual reference layouts in both themes. No arbitrary opacity values or per-page overrides.
- Team profile follows user profile structure, not a literal visual clone. Cover image like competitions; reuse profile-hero, entity-card, member-card, medal-card, tabs, series-chart and file-upload before adding primitives.
- Review /dashboard/head-to-head in one- and three-player modes for stats and honors. Show summary directly, tabs for deeper detail; no fake data in production.
- Journal/feed within profile: publishable content and permitted public fields directly visible; no button-only directory. Management remains separately authorized. Follow and join are role/state-aware actions, not navigation substitutes.
- Create/edit team follows competition creation or account settings; assess cover storage, validation, fallback, migration and compatibility first.
- Main authenticated sidebar groups competition, finance, teams and account/general existing entries. Inventory all legacy links and gates first; preserve route coverage, active states, RTL, mobile, keyboard, async shell and theme. Team-specific privileged operations remain contextual. No dead links to future features. Public guest navigation remains separate.
- Keep shared Blade/Tailwind 4/Alpine architecture, no new dependencies without approval; no broad domain rewrite. Preserve native finance/OTP operations, CSRF, permission boundaries and TD-TEAM-IBAN-01 deferral.

## Tasks (60; all pending under new baseline)
| ID | Deliverable |
| --- | --- |
| UI-00.1 | Audit async GET navigation, history, theme and existing sidebar/layout; regression checks and targeted fixes |
| UI-00.2 | Audit async forms, 422, submitter/uploads, duplicate prevention and unknown write outcomes |
| UI-00.3 | Realtime reconnect, burst, stale responses, permissions, unsaved input |
| UI-00.4 | Security, performance, responsive/browser regression and acceptance |
| UI-00.5 | Route/page/component/sidebar inventory, roles, public vs authenticated, reference theme comparison |
| UI-01.1 | Review user profile, head-to-head, competition creation and account settings |
| UI-01.2 | Shared logo/cover upload, crop/preview and persistence contract |
| UI-01.3 | Extend existing profile/header/cards/stats/honors/tabs; shared journal, visual tokens and grouped sidebar |
| UI-01.4 | Align create/edit team |
| UI-01.5 | Redesign public directory/search/filter/cards |
| UI-01.6 | Integrated public profile, direct content/members/summary, slots for future real features |
| UI-01.7 | Align team dashboard and integrate sidebar groups across authenticated layouts without losing legacy routes |
| UI-02.1 | Tariff management |
| UI-02.2 | Public membership terms |
| UI-02.3 | State-aware join flow |
| UI-02.4 | Paid membership/payment |
| UI-02.5 | Renewal/expiry |
| UI-02.6 | Paid transfer/refund |
| UI-02.7 | Membership/payment/revenue history |
| UI-02.8 | Wallet integration/security |
| UI-03.1 | Audit/complete follow backend contract |
| UI-03.2 | Follow/unfollow and count primitive |
| UI-03.3 | Integrate follow into cards/profile |
| UI-03.4 | Followed teams |
| UI-03.5 | Profile sharing |
| UI-03.6 | Team event notifications |
| UI-04.1 | Team identity in competition list/detail |
| UI-04.2 | Team registration |
| UI-04.3 | Lineup selection |
| UI-04.4 | Payment source/gateway |
| UI-04.5 | Cancellation/refund |
| UI-04.6 | Captain match operations |
| UI-04.7 | Results/prizes/revenue/settlement |
| UI-05.1 | Bind stats primitives to real read models |
| UI-05.2 | Team rankings |
| UI-05.3 | Match history/results |
| UI-05.4 | Team performance/charts |
| UI-05.5 | Player performance within team |
| UI-05.6 | Medals/honors using head-to-head pattern |
| UI-05.7 | Complete stats/honors in integrated profile/dashboard |
| UI-06.1 | Admin list/detail redesign |
| UI-06.2 | Module settings/limits |
| UI-06.3 | Tariff/membership oversight |
| UI-06.4 | Withdrawal queue/approval/rejection/settlement |
| UI-06.5 | Financial oversight/audit |
| UI-06.6 | Dissolution/final settlement |
| UI-07.1 | Visual and navigation consistency |
| UI-07.2 | Mobile/tablet/desktop |
| UI-07.3 | Light/dark |
| UI-07.4 | Motion/microinteractions |
| UI-07.5 | Loading/empty/error states |
| UI-07.6 | Remove proven duplicate/obsolete UI |
| UI-07.7 | Gallery review |
| UI-08.1 | Guest/member journey |
| UI-08.2 | Owner/captain journey |
| UI-08.3 | Finance/admin journey |
| UI-08.4 | Final security/performance |
| UI-08.5 | Full CI |
| UI-08.6 | Operational/client acceptance OP-01–20 |
| UI-08.7 | Release documentation/rollback readiness |

## Ordering and gates
00 -> 01 -> 02 and 03 (independent where possible); 02 -> 04 -> 05; 06 after required financial contracts; 07 -> 08. Essential admin operations needed for membership/competition must ship with those flows. C.2.4–6 maps to 02; C.3 to 04; C.4 to 05; C.5 to 03; C.6 to 01/07; C.7 to 06/07; D to 08. Existing UI is not rewritten just to satisfy numbering.
Every PR: scope, acceptance criteria, reusable component/gallery changes if needed, targeted tests and CI evidence, manual URLs/roles, remaining risk, next task with scope/dependencies/acceptance. Record implementation, CI, merge, deployed and operational acceptance independently. No production financial writes without authorization.
Progress: 0/60 accepted under this new plan. Existing implementation remains credited in historical checkpoint.

## First execution: UI-00.1
Inspect existing async-region, fragment allowlist, theme persistence and actual legacy/authenticated layout/sidebar consumers. Verify navigation without reload, back/forward, query/hash handling, stale request cancellation, loading/error fallback, local theme + redirects, active menu state and permission boundaries. Add focused regression tests/fix verified defects only. Do not redesign sidebar in this task. Browser acceptance at 320/375/768/1280, RTL and both themes; document unexecuted tests. Next UI-00.2: inspect async form negotiation, FormData/submitter/file preservation, 422 inline errors, pending state, unknown write outcome and native financial/OTP fallback.

### UI-00.1 implementation checkpoint
- Inspected legacy dashboard right sidebar (20 existing navigation links), left informational sidebar and modern team-panel segmented header; grouped sidebar migration remains UI-01.3/01.7. Preserve existing links, Pro gating, unread counts and mobile controls.
- Shared navigation now preserves relative skip links, carries theme on eligible absolute hash links, avoids fetch for same-document hash history, reconciles current URL and allows same-URL retry after error. Abort path emits idle to unblock listeners. Existing allowlist, native forms and authorization unchanged.
- Extended existing Playwright smoke with hash click/back/forward, no-fragment-fetch and normal navigation after hash. CI, full viewport matrix and authenticated live checks pending; do not mark accepted until verified. No new dependencies.
- Manual checks: /dashboard/teams, /dashboard/teams/membership, /dashboard/teams/captains and authorized /dashboard/teams/finance/wallet/{publicId}/dashboard; both themes, back/forward, skip link, failed GET/retry. No real financial writes.
- Next UI-00.2: inspect async-forms.js and negotiated server responses; test 422, multipart upload, submitter, duplicate clicks, network uncertainty, CSRF/authorization and native financial/OTP fallback. Fix demonstrated issues only.

### CI policy (approved 2026-12-27)
Use affected-test selection for each UI task; do not request [ci full] by default. Run relevant frontend/Modern UI, Blade rendering and backend/security tests according to changed contracts. At package boundaries run targeted integration checks; heavy browser coverage follows existing nightly policy. Full CI only with separate explicit approval. PR #143 initial full run 52100355129 failed four Surface assertions due to pre-existing missing wallet/admin UI-kit route mappings and stale static route snapshot. Registered five routes and three parameterized URI fixtures and reconciled static snapshot using actual failure diff. Dynamic route-matrix snapshots still require measured status/query results; do not fabricate or accept unauthorized access/500s. Targeted CI verification pending.

### UI-00.2 — async form stability (implementation pending verification)
- Respect submitter-level formtarget overrides so native/new-window actions are not intercepted. Preserve original FormData/submitter and disable image submitters while pending/uncertain, including external submitter controls.
- Added browser regression for multipart attachment and submitter, transport failure, retained text/file, blocked repeat submission. Existing validation/authorization/native finance/OTP behavior preserved.
- Stacked PR policy: one commit per task, each new branch/PR targets the previous task branch; defer merge and CI review to package checkpoint. No explicit full CI; automatic repository workflows may still run. Surface matrix reconciliation remains open from UI-00.1.
- Next UI-00.3: inspect live-invalidation and fragment patch lifecycle, test burst coalescing, reconnect, late response/access loss and unsaved form/modal protection; fix confirmed issues only.

### UI-00.3 — realtime stability (implementation pending verification)
- Shared panel invalidation now resumes after network recovery, excludes explicit GET filters from unsaved-write protection, and defers successful background responses while the document is hidden. Access-denied responses close open dialogs before clearing private content.
- Dashboard live consumer defers late successful responses while hidden; test extends burst/reconnect/revocation coverage with pending mutation and idle flush. Existing server authorization and private channel remain unchanged.
- No manual CI or merge; one stacked commit on UI-00.2. Real multi-account reconnect, late-response and unsaved-form acceptance remain open at package checkpoint.
- Next UI-00.4: review fragment/request security boundaries, permission failures, performance and responsive/browser acceptance; add targeted tests and fix confirmed issues without widening allowed routes.

### UI-00.4 — quality and security (implementation pending verification)
- Reviewed existing HTTP timeout, abort/dedupe, CSRF, same-origin, no-store, manual redirect, fragment media/header checks and wallet authorization coverage. Hardened shared URL and navigation eligibility against non-HTTP(S) URLs and embedded credentials; remove SVG attribute-animation elements and link ping from fragments. No routes, permissions or dependencies changed.
- Added targeted Node/browser regressions for URL rejection, SVG sanitation and preserving valid links. Responsive RTL 320/375/768/1280, both themes, request counts, permission matrix and real browser acceptance remain package gates; no benchmark or live acceptance claimed.
- Next UI-00.5: inventory actual public/authenticated/privileged routes, legacy sidebar entries and layout consumers, shared component catalog and original brand background/glass tokens; classify existing/redesign/missing and prepare UI-01.1 without redesigning yet.

### UI-00.5 — inventory and package checkpoint
Completed source inventory: [pages, sidebar, visual tokens and component reuse](trello-1-ui-inventory.md). All five tasks in package 00 now have implementation/inventory commits; acceptance remains pending. UI-01.1 reference review scope and package gate documented there. No runtime changes in this task, no manual CI or merge.

### Package 00 integrated CI correction (PR #148)
Run 52102777883 failed only at ambiguous Playwright button locator (file picker vs submit). Run 52102777868 passed backend/quality/frontend/audit/KnownBugs; Surface gallery failed on percent-encoded font paths in the test HTTP server, and route matrix snapshots differed by four GET entries and one POST entry. Decode asset paths before containment checking; keep actual font load assertions. Correct locator by accessible name; retain duplicate submission assertions. Reconcile only the new matrix entries from CI diff (wallet missing fixture returns 404, guest redirects, POST without CSRF 419, UI kit god-only 200); withdrawals tail cells follow the identical measured existing wallet fixture behavior and require rerun confirmation. Dedicated authorized wallet feature tests passed. Page fingerprints remain report-only; no blanket snapshot acceptance. No production code change. Re-run cumulative checkpoint before merge.

### Package 01 started — UI-01.1
PR #148 merged at f1e775d48d279cfa1a3158c3a652323a841547a0. User authorized deferring Surface failures until end of UI development; other unresolved acceptance evidence remains pending. Reference source review and composition contract: [UI-01.1](trello-1-ui-reference-design.md). No live authenticated visual review claimed. Next UI-01.2 media foundation. Use frozen package anchor and stacked PR targets to avoid intermediate automatic CI under existing workflow branch filters; aggregate at package end.

### UI-01.2 — cover and logo foundation
Nullable cover_path migration, explicit public profile projection, shared validated upload persistence and locked replacement cleanup after commit. Self-enrollment can upload logo/cover on creation; pending creation offers intentionally defer uploads until acceptance to avoid orphan public files. Existing owner authorization retained. Cover JPEG/PNG/WebP <=5 MB, 600x200–6000x6000; logo existing 2 MB contract. Opt-in local preview and explicit center crop (1:1 / 3:1), no dependency, native original file fallback, object URL teardown. Public cover is optional; full default hero styling in 01.3/01.6. Added feature regression for validation, access, public display, replacement/removal; browser verification and schema checks pending package checkpoint. No intermediate CI or merge. Next UI-01.3: shared hero/journal/stat composition, appearance tokens and grouped authenticated menu data/rendering adapters. Surface debt deferred to end of overall UI development.

### UI-01.3 — shared composition
Scoped glass canvas now follows original white / #0c0c0e, removes broad halos, reduces rim/reflection and floating blur; medium fills 80% light / 76% dark. These are source-based proposals, not pixel-verified client approval. Reused hero with optional profile ratio/heading/summary; shared stat grid and journal/entry integrated into existing public posts partial. Shared DashboardNavigation menu definition preserves 20 legacy destinations plus Head-to-Head and feature-gated team entries; grouped native details renderer and gallery examples. Legacy sidebar and actual team shell remain unchanged until 01.7, including counters/mobile behavior; native navigation only until active-state sync is integrated. Gallery catalog and regression assertions updated. Existing medal-card reused; actual sporting data 05. No intermediate CI or merge. Next 01.4: compose create/edit identity/media/about sections with shared hero, cover preview, clear save/cancel and existing async/native form contracts; retain consent flow. Surface deferred.

### UI-01.4 — team create/edit composition
Single existing form reorganized into identity, first-member consent (create only), media and about sections with shared cover hero, responsive settings-style layout and clear cancel/save actions. Existing field names, multipart/CSRF/PATCH/async response contract, owner gates and consent flow preserved. Individual local media previews remain in shared upload; hero shows saved identity (or neutral new-team placeholder), not a live unsaved composite preview. Existing compact hero on dashboard unchanged. Feature assertions cover create/edit and fragment contract. No CI or merge. Next UI-01.5: public directory card composition, search/filter, pagination and empty states using existing public projection; optional cover thumbnail only after projection and performance review, preserve URL canonicalization and fragment behavior.

### UI-01.5 — public directory redesign
Public team cards now compose shared entity-card with optional identity slot, profile ratio cover, lazy images, existing logo fallback, canonical link and membership status. Add only cover_path to explicit directory projection; no extra per-card queries or new private data. Preserve 24-item pagination, stable sorting, visibility, GET fallback, async filter/dedupe/history behavior. Filter heading, screen-reader announcement, Vary header and responsive card composition. Added full/fragment regression for visible cover, fallback and hidden team exclusion. No CI or merge. Next UI-01.6: integrate shared profile hero and journal with members/overview and existing membership CTA, preserve live header/snapshot and pagination contracts, no fake stats or follow button until actual capability. Surface deferred.

### UI-01.6 — public team profile redesign
Shared profile hero with real cover/logo or fallback, single H1, username/game/membership status, existing state-aware membership CTA unchanged, integrated overview/about/owner/region and actual visible-member total through stat-grid. Journal and members remain directly visible, without redundant section buttons. Preserve header/posts/members refs and snapshot fragment contract, native pagination/POST, authorization, visitor-specific state, and independent page parameters. Preserve server-rendered bdi on live header replacement; update document title only. Tests updated for new markup. No fake awards, sport metrics or inactive follow control; paid join/follow/sport data remain packages 02/03/05. No CI or merge. Next UI-01.7 integrate shared DashboardNavigation and grouped sidebar across authenticated shells, preserve legacy counters/Pro gating/mobile, contextual team tabs and async active-state semantics; verify guest/admin unaffected. Surface deferred.

### UI-01.7 — shared authenticated dashboard navigation
Both legacy right sidebar and modern team shell now consume DashboardNavigation. Legacy keeps its mobile wrapper, profile card, unread counters and Pro banner; modern uses grouped details and existing complaint/chat/notification count semantics on full shell only. Contextual four team tabs remain; shared team links participate in async navigation and active state updates, other destinations remain native. Selected team uses cover hero, duplicate general membership/ownership shortcuts removed; role-gated operations retained. Feature regression for visibility and fragment-only response. Existing theme stores remain separate; unified cross-shell theme persistence and actual mobile/focus/visual tests deferred to package verification. Modern unread counts are server-rendered at full shell load, not live-patched. All seven package 01 tasks implemented, pending integrated review/CI/merge; no intermediate CI or merge. Surface debt remains deferred until end of UI development. Next package 02: membership and finance, beginning owner tariff UI.

### Package 01 integrated CI correction (PR #156)
Racering CI 333 (52107097464): Feature 379 tests, two failures from old markup assertions (compact hero h2 class and replaced public profile heading); Unit 33 and Characterization 50 passed, Reverb passed. Schema check failed in both Backend and Surface for the intended nullable teams.cover_path migration; Surface 75 tests had this sole failure. Modern UI 114, frontend, quality, audit and KnownBugs passed. Updated the two assertions to the actual new markup, preserving bidi, cover/compact semantics and public privacy/visibility checks; added explicit profile heading/ratio assertion. Accepted only the exact observed schema diff for cover_path, not unrelated route/page snapshots. No runtime changes, test disabling or broad snapshot regeneration. Re-run cumulative CI; existing policy to defer unrelated Surface drift remains. Nightly Playwright separate.

### Package 02 — UI-02.1 owner annual membership tariff
Start from merged package 01 main 2a5945decba923b06181dda174eea12d66d09bcd. Frozen package anchor and stacked PRs; no intermediate CI/merge. Owner-only tariff card on selected team membership management, reads existing immutable quote and actual settings limits only for eligible active teams with enabled/published games. Reuse existing authenticated/throttled finance tariff route and domain service, preserve legacy JSON quote contract; native redirect and X-Async-Form receipt added. Whole tomans, zero free, stale revision rejection and domain locking retained, no payment or existing entitlement mutation. Client confirmation checkbox is UX only; service policy/revision validation is authoritative. Added regression coverage of visibility, non-owner denial, limits, stale revision, native/async/JSON success and no team wallet creation. No new schema/routes. Existing paid admission public UI is not yet available; owners setting a paid tariff should be aware until 02.4 completes. Next 02.2 public tariff and safe conditions projection, then 02.3 state-aware join CTA/modal and 02.4 actual paid flow. Surface debt deferred to end of overall UI development.

### UI-02.2 — public tariff and admission terms
Public directory gets current annual fee by one batched latest-revision query for visible page only; no revision IDs or audit payloads in cards. Shared price component, public profile shows current price and allowlisted human-readable game/team rules separately (intersection), resolves geographic and level names without visitor attributes, unknown configured level stays explicit. Header/snapshot share same projection; scoped posts/members do not query pricing. Paid open join does not submit misleading free form pending 02.4; approval request remains existing flow pending smart CTA. Tariff changes publish existing after-commit public refresh hint, not financial payload. Added full/fragment regression for latest price, free fallback, visibility and privacy. No migration/new route/CI/merge. Next UI-02.3 state-aware CTA and consent modal. Review routes: /teams, /teams/{username}, /dashboard/teams, /dashboard/teams/create, /dashboard/teams/{publicId}/edit, /dashboard/teams/membership?team={publicId}, /admin/ui-kit. Production deployment of package 02 not yet performed.

### UI-02.3 — state-aware membership action and confirmation
Shared public membership-action and join-confirmation components distinguish guest, member, pending/invited/transfer-ready, invite-only, eligible free and paid approval; paid open remains explicitly unavailable until 02.4 rather than submitting a free join. Viewer-specific same-game transfer hint does not reveal source team. Existing native/JSON join endpoint remains authoritative for eligibility, mode, price and transfer. Native dialog shared kit with accessible labels, explicit confirmation checkbox (UX only), cancellation, inline errors, successful close and focus on receipt. Non-JS fallback links to existing membership panel. Live updates deferred while dialog open, including late response; server still validates current state on submit. Public team lifecycle included in partial model. Added feature assertions for guest/member/mode/price; no intermediate CI or merge. Next UI-02.4 paid consent, quote/revision, idempotency, wallet and receipts including paid approval/invitation. Do not expose wallet or request data publicly.

### UI-02.4 — paid admission UI
Shared payment confirmation for paid open join, approved applications and invitations; current server quote, personal cash wallet balance, insufficiency notice, explicit accepted confirmation for UI calls and generated per-form operation key. Existing financial endpoint/service and atomic debit/credit/admission retained; legacy JSON responses preserved, native and async receipts added. Manager approval grants payment consent only, never charges applicant. Existing same-game membership blocks paid admission UI (paid transfer not yet supported; 02.6). No automatic retry; shared dashboard async form protects unknown outcomes, public payment uses native form submission. Scoped private request data and balances only for authorized viewers, no guest quote keys. Feature assertions for consent and replay added; no CI/merge. Next UI-02.5 renewal and expiry. Review remaining browser-level native payment errors and stale quote recovery in integrated acceptance.

### UI-02.5 — member validity and renewal
Private read-only MembershipRenewalView on selected dashboard and membership management, actual membership row only, latest period, scheduled future term, free/converted, grace and expired states, configured grace deadline, current quote and personal wallet. Shared payment confirmation reused with previous period ID, estimated start/end dates and existing idempotency/atomic financial service; no automatic charging. Renewal unavailable for a future reserved period, expired non-converted period or disabled team/game; zero tariff is not charged. Existing backend lifecycle worker and scheduling unchanged. New feature assertions for renewal/replay/future/grace/expiry. No CI or merge. Next 02.6 transfer and refund, verify paid-transfer domain availability rather than bypass existing restriction. Browser validation and integrated CI pending.

### UI-02.6 — paid transfer and exceptional refund
Connect existing paid SMS challenge to native transfer forms, bind exact quoted revision and amount to actor/challenge in session, require explicit consent at issue and confirm, preserve atomic departure/admission/debit and OTP handling. Open paid transfer linked from public profile; existing transfer-ready consent routes supported. No automatic prorating or refund; source payment history retained. Owner-only bounded departed-period refund UI with amount/reason/consent, existing single-refund service and native/async receipt. Paid pending invitations and approvals with same-game membership remain blocked until valid transfer-ready consent is obtained; no new consent policy added. Session loss requires a fresh challenge. Regression test added; CI and merge deferred. Next 02.7 financial history.

### UI-02.7 — private membership history and team revenue
Personal history on existing membership page (including departed members), allowlisted membership lifecycle events and paginated immutable paid periods with actual refund ledger entries. Wallet dashboard uses existing view policy to show membership gross receipts, refunds and net receipts, distinct from available balance and other revenue. Reusable payment table; bounded pages, no raw audit details/operation keys, no new routes or schema. Regression test added for former member access, scoped history, partial refund totals and wallet denial. No CI/merge. Next UI-02.8 integration/security and package acceptance.

### UI-02.8 — wallet integration and financial hardening
Completed source review of package 02: explicit quote, wallet balance, prior-period version, atomic domain services, refund actor and membership ownership, no auto-retry, private no-store views. Fixed paid approval for same-game transfers (consent only, no debit), paid invitation transfer continuation and public consent link, unavailable quote fail-closed UI, tariff component attribute forwarding, wallet remaining-balance estimate and private history link. Added early refund/renew authorization without replacing domain lock checks. Regression for approval transfer without charge and corrected stale public hero assertion. No migration/new route/CI/merge. Package 02 implementation complete; integrated CI, actual browser/OTP flows, stale quote and unknown-result acceptance remain mandatory. Surface debt remains deferred as agreed.

### Package 02 integrated CI correction
CI 336: backend, frontend, dependency audit and 75 Surface PHP contracts passed; PHPStan reported five relation-type errors, gallery at 320px overflowed by 63px. Modern UI 116 failed because the fake querySelector returned a profile identity for dialog[open], incorrectly suppressing refresh. Specify generic Game relation, fix selector-specific mock, constrain gallery/profile grids and cover sizing, retain document overflow assertion and add offending element diagnostics. Re-run full CI; no test exclusions or baseline suppression.

### Package 02 — CI 337 follow-up
CI 337 (52140995225): backend including Reverb, frontend, lint/PHPStan, dependency audit, KnownBugs and Surface regression contracts passed; Modern UI 117 passed. Gallery browser check failed at light/320px: document scrollWidth 383 vs 320, oversized tab-panel wrappers (350px intrinsic grid track). Constrain shared tab panel and strip widths, explicitly use shrinkable single-column gallery grid and min-width-zero children. Preserve local tab/table scrolling, keyboard controls, motion, existing viewport assertions; add all four tab variant containment checks in both themes and all viewports. No financial or domain changes. New CI verification pending; do not mark package green until rerun.

### Package 03 — UI-03.1 follow backend contract
Start from merged main 3450425ad5b8982a23214f3e56dcc6e1883e2673; frozen package anchor ui/package-03-base. Existing likeables polymorphic table, Like::FOLLOW and Team morph alias reused; no schema change and no changes to legacy user/competition toggle behavior. Shared Team::publiclyVisible scope used by public directory/profile and follow service. TeamFollowService explicit desired state under game/user/team row locks, same actor serialized, distinct follower count, bounded aggregate read and private viewer state, public visibility reapplied to followed query. POST /teams/{publicId}/follow with auth, CSRF, throttle and shared anti-spam quota (no duplicate fingerprint for explicit-state retries), private no-store JSON {following,count}. Only public ULID accepted, no actor override. Realtime minimal after-commit refresh only on changes. Suspended/disabled teams hidden and mutations denied; existing follows retained for possible restoration. Counts include stored distinct followers (no follower identities); filtering inactive followers and permanent dissolved-target cleanup may be reviewed at 03.6. Legacy routes do not accept Team. No DB uniqueness constraint added to mixed legacy table; all Team-follow writes must use service, protected by row locks. Added feature tests and route inventory/snapshot expectations, not executed. UI wiring, native fallback and final browser acceptance next in 03.2–03.4; notifications 03.6. No intermediate CI or merge.

### UI-03.2 — reusable follow control
Added x-modern.ui.follow-control with endpoint, initial following/count, guest link, disabled and explicitly isolated preview modes. Alpine registration uses shared same-origin HTTP/CSRF client, desired-state payload, validated server receipt (no speculative count), single in-flight lock per endpoint across duplicate mounted controls, shared updates and accessible pending/status/error/pressed states. Keep request alive across fragment destruction; no automatic retry. Live profile refresh defers while follow is pending. Local gallery preview never sends HTTP. Scoped theme-token styles, 44px shared buttons and reduced-motion support. Gallery catalog, render and browser preview regression assertions added. Public cards/profile wiring, directory fragment coordination and end-to-end HTTP browser acceptance remain 03.3; JS-disabled action is intentionally unavailable with explanation (no native POST fallback yet). No CI or merge.

### UI-03.3 — public follow integration
Directory projects distinct count and current authorized viewer follow state in one bounded aggregate + viewer query for current page; profile/header/snapshot share same projection, scoped posts/members do not query follows. Reusable public team-follow adapter renders shared control with relative stable ULID endpoint for authorized signed-in users, canonical profile login redirect for guests, disabled for restricted accounts; no follower identities or membership coupling. Public card and hero actions use same primitive; existing card usage without state remains unchanged. Directory cancels/restarts an in-flight search on confirmed follow to avoid stale replacement; profile invalidates late refresh and schedules header reconciliation even without realtime transport. Responsive scoped layout; added guest/actor/other viewer full/fragment visibility assertions. No new routes/schema, CI or merge. Live browser/API error and race acceptance pending; directory-wide realtime subscription intentionally not added. Next 03.4 followed teams list.

### UI-03.4 — followed teams dashboard
New authenticated /dashboard/teams/followed page in modern team panel and shared dashboard navigation, gated by public/dashboard flags and account policy. Query uses existing followedTeams service and public projection, bounded 24/page, name/username and game filters, canonical usernames, batched fees and follow states, private no-store full/fragment responses. Shared cards and follow control reused, scoped card styles generalized for panel; no duplicate follow implementation. Confirmed mutation triggers local async refresh even without websocket, late background replacement guarded while follow pending, last-page clamp on server. Existing shared navigation active mapping extended. Feature tests and route inventory/snapshot expectations added; runtime validation and browser race acceptance deferred until package CI. No schema change/merge/CI. Next UI-03.5 share profile.

### UI-03.5 — shared public profile sharing
Generic x-modern.ui.share-control accepts explicit absolute public HTTP(S) URL, unique dialog id and display title. Uses existing native dialog, button and theme tokens. Stable Team public_id URL redirects through existing canonical username registry, independent of current query/session/visitor, and stays subject to public visibility. No extra route, migration, tracking or server writes. Clipboard API with manual selection fallback and explicit success/error feedback; native Web Share only when supported, cancellation silent, no automatic external messaging, gallery preview never launches share sheet. JS-disabled manual URL input. Profile live refresh already defers while dialog is open. Added gallery catalog and preview, render/feature/browser assertions (mock clipboard success and denial, focus restore). Native device share and runtime acceptance pending; no intermediate CI/merge. Next UI-03.6 followed-team event/competition notifications.

### UI-03.6 — public followed-team inbox events
After-commit enqueue from published team post, completed team enrollment (all funding sources), scheduler transition SIGNING_UP -> IN_PROGRESS, and final team match settlement. Existing queue, notifications table and NotificationSent inbox broadcast reused. Worker resolves current public state, excludes removed content/private/fake/canceled competitions/hidden teams, queries followers in 100-user chunks, skips actor and later follows, rechecks permission/follow under user lock. Deterministic UUID per recipient/event/source and notification primary key prevent repeated stored notifications even when following both match sides. Database-only; no SMS, email, web push, private roster or finance payload. Existing channel settings are not reinterpreted as inbox opt-in; following is the subscription and unfollow stops future delivery. Public links to posts section or competition page. Start means actual competition status transition, not individual game kickoff (no authoritative kickoff event identified). No schema changes; enqueue is best effort after commit, not a transactional outbox; delivery not guaranteed during queue outage, deletion of stored notification removes deduplication marker. Added notification surface fixture/snapshot and feature coverage of post, deduplication, unfollow, removed content and escaping; competition hook/runtime/queue tests pending final integration CI. No intermediate merge/CI.

### Package 03 integrated CI correction (PR #172, run 340)
Use explicit attribute access for the follower aggregate; restore canonical write-route snapshot ordering without changing route values; add the notification category to the config shape and preserve existing numeric filter indexes; verify reduced-motion durations against the existing 0.01ms rule. No tests removed. Full CI rerun required.

### UI-04.1 — legacy competition bridge and team selection
Scope revised by product owner: no legacy redesign or modern bundle injection. Existing tournament listing and cards gain a team/individual filter and team capacity label using existing markup; existing team detail CTA links to authenticated team enrollment, individual modal/script omitted only for team competitions. Existing individual purchase authorization remains unchanged. New read-only team panel selection checks dashboard policy, visibility/private access, same game, active team, owner/captain permission, competition restrictions and deadline; existing registrations shown, no roster write or payment yet. Phase 04.2 will add roster and payment/withdrawal; 04.3 match operations/results/awards/settlement. No migration; no intermediate CI. Route snapshot expectations provisional until package integration.

### UI-04.2 — team registration, roster, wallet/gateway and withdrawal
Native authenticated enrollment form delegates to existing registration, roster, payment and gateway services; server validates selected team, exact consent and terms, and restricts intents to actor/team/competition. Gateway quote and pay are separate; bank return links to explicit completion, verified wallet credit remains authoritative. Existing legacy callback appearance preserved. Read model exposes selected team's eligible members, authorized funding balance, stored payment and revision only. Free withdrawal is idempotent and releases official locks without creating a payment; active capacity and draw/cycle exclude canceled participants while financial history stays intact. Existing paid refund rules preserved. Native payment handoff, async withdrawal/roster, no new schema. No intermediate CI. Full integration and browser verification pending.

### UI-04.3 — team competition operations
Team panel list/detail scoped to members, organizers/delegates and superadmin. Match cards for three formats, result links restricted to authorized side or organizer/delegate. Existing result forms use async response and schedule guard. Explicit organizer draw, progression, cancellation, award funding and allocation; superadmin settlement only under existing policy switches. Domain transactions remain authoritative. No legacy appearance changes or migrations. Match listing bounded to 100 per format; pagination refinement and integrated CI verification pending. Route snapshots provisional until CI. 

### UI-04.4 — package polish
Shared confirmation dialog wrapper and delegated form guard; exact roster counter and cross-selection exclusion, native bank handoff retained, ordinary registration/quote use existing Fetch/AsyncFormResponse. Match pagination per kind (15 per page), independent draw existence check, corrected payment-source consistency and award allocation guard. Existing async invalidation defers while dirty or dialog open. No legacy UI changes or schema changes. Added isolated roster-state test; full CI/browser and financial regression pending integration. 

### Package 04 integration checkpoint
All four stacked phases (PRs #173–176) are included in the integrated branch; original legacy competition presentation is retained. Full CI requested before merge. Implementation recorded, not acceptance: browser, financial, surface and regression results pending. Do not merge the stacked PRs individually if the integrated PR is merged.

### Package 04 CI #344 correction
Fix Blade inline PHP/block interaction in callback and match operations; explicit Eloquent relation return types for Larastan; restore ordered array route snapshot and insert five actual new routes; wait for animated tab panel visibility before assertion. No test removed or failure baselined. Full rerun required.

### Package 04 CI #345 correction
Keep pre-start result guard and test both closed and active match UI, use explicit typed Participant relations and distinct CompetitionAdmin::hasPermission method to avoid Larastan relation-builder ambiguity, preserve legacy has wrapper. Add exact numeric route constraints from CI diff. Wait for animated popover and wizard visibility without relaxing assertions. Full rerun pending.

### UI-05.1 — sporting reads and standings
Reuse existing TeamSportingRead for authorized team history and skill ratings. Public projection uses official public, approved, published nonfake team results only, with 3/1/0 standings per game; no private-result rating leakage, hidden teams excluded from standings and hidden opponent names withheld. Public ranking page and profile stats, dashboard official history using shared components. Public standings use ordinary GET filter/pagination with fragment response contract; full Fetch enhancement, chart and honors integration follow in 05.2/05.3. No schema changes. Route snapshots provisional until package CI. Public privacy and visibility regression added. 

### UI-05.2 — performance and async standings
Use existing chart, stat, table, avatar, notice and pagination components; scoped responsive two-column chart grid and rank identity styling. Latest 30 official rating events for authorized team and signed-in player's own game history; public bar series uses only public-result 3/1/0 points, no private rating leakage. Public standings reuse teamDirectory shared Fetch adapter with request cancellation, filter/pagination/history/error and native fallback. Profile header charts included in existing snapshot refresh. Player statistics are game-wide, not limited to the selected team. No migration; no intermediate CI. Browser and end-to-end regression remain pending.

### UI-05.3 — honors and head-to-head
Public official honors use finished approved public competitions only. Shared medal grid and match cards in public profile, private team and personal honor history with independent pagination. Profile Fetch section allowlist, page keys and realtime snapshot extended to honors and history. Public comparison resolves two visible teams in same game via username/public ID, public-only direct-match counts and history plus independent full public summaries; shared async interaction, native GET fallback, no private scores or ratings. Scoped responsive styles, tests extended for private exclusion. No migration or intermediate CI; integrated browser and backend checks required.

### UI-05.4 — technical and visual code review
Correct invalid entity-card avatar contract by using compact profile hero; prioritize management before long statistics; opt-in collapsed chart data disclosure preserving accessible table and gallery defaults; public ranking/comparison use a section instead of nested main landmarks. Scope public team aggregates before grouping, guard unused legacy aggregate skill leaderboard to superadmin, disambiguate comparison ULID vs username, protect late response DOM writes. Reuse existing TeamRealtime after committed result and sporting completion, no private-match public invalidation. Added hidden opponent comparison denial assertion. No migrations or test suppression. Static source review only; actual browser rendering, full CI, and public ranking policy approval remain pending.

### Package 05 integration checkpoint
All four phases #178–181 are included in the verified descendant abf4da3 of main 5215cd8; no missing main commits or deleted files in the comparison. Integrated full CI requested before merge. Prior main CI failed quality and Surface; these remain regression gates, not accepted exceptions. Browser rendering and public standings policy approval remain pending. No individual stacked merges required after aggregate merge.

### Package 05 CI #349 correction
Feature: assert private-inclusive leaderboard denial and authorized superadmin access rather than removing privacy guard. PHPStan: narrow polymorphic participants to User before individual meta/ban methods; non-user participants have no individual ban relation. Surface PHP suite passed 76/76; gallery browser strict locator corrected to target actual disclosure by visible label, not unrelated code documentation details. No snapshot changes, no test suppression. Full rerun required.

### Package 05 CI #350 correction
All PHP, PHPStan, Modern UI, dependency and Surface contract assertions passed (76/76). Remaining failure: wizard browser step never becomes visible, not an animation timing issue. Shared Alpine wizard now resolves panels from its component root rather than the event-bound button's $el; explicit x-on directives in Blade buttons; regression checks invalid required field, valid input and both successful transitions. Full rerun requested, no tests disabled or snapshots updated.

### Package 06 audit and UI-06.1
Main f9afc827 includes package 05. Existing Admin TeamController, TeamSettings, TeamLifecycle, paginated audit histories and policies reused. Admin team workspace opts into glass and shared async-region (GET filters, links, pagination, POST responses, error/retry/dirty handling); host admin theme remains authoritative; no changes to unrelated admin layout defaults. Shared stat-grid, profile-hero, status, table, confirmation and audit components. Lifecycle consent name preserved; settings optimistic revision retained. Correct outdated financial and dissolution copy. Team and member totals are global, filter count remains in list heading. Finance queues, settlement oversight and guarded dissolution deferred to 06.2/06.3. No route/schema changes. Full CI, browser and query-count review pending package integration.

### UI-06.2 — admin financial workspace
Superadmin-only wallet totals, ledger and withdrawal queue with status derived from immutable events; independently paginated, team-scoped filter, audit timeline and shared confirmation forms. Existing withdrawal service owns all reserve/release/capture transitions and authorization. No arbitrary balance edits, bank API, or exposure of full IBAN/digest. Settlement is manual external transfer confirmation only; bank destination must be verified outside this workspace. Suspended-team reservations remain blocked by existing domain guard and require explicit resolution in 06.3; no bypass introduced. Route contracts and regression test added; query-count estimates provisional until integrated CI. No migration.

### UI-06.3 — competition oversight and final clearance
Superadmin-only competition finance list/detail, batched payment/fund/settlement reads, historical cancellation and award audit, settlement through existing policy-gated domain services. Organizer award and cancellation authority unchanged. Team detail preliminary balances/reservations/rosters/paid periods, explicit typed public ID confirmation for dissolution, authoritative TeamDissolutionGuard under locks unchanged. No automatic payout or arbitrary balance clearing. Suspended teams may only reject an existing withdrawal and release its verified reservation, through a dedicated transaction-only ledger operation, no new spending/capture. Regression extends withdrawal test. Existing shared workspace and components reused. Route matrix query counts provisional; full CI/browser required. No migration.

### UI-06.4 — administration integration polish
Static review of the three admin phases. Shared segmented workspace tabs in both full and fragment rendering, active state refreshed via Fetch; responsive wrapping, separate clearance card and unique reason field IDs, corrected identity component description. Shared confirmation trigger clears stale opener metadata before validity checks. Withdrawal rejection release additionally checks immutable reserve entry and exact amount/reference; regression checks missing consent. No bank transfer API, no manual balance editing, no new permissions or migrations. Bank destination verification remains an authorized manual operational step, not automated by this UI. Browser rendering, route query counts and integrated security checks require CI; do not treat static review as acceptance.

### Package 06 integration checkpoint
All four phases #183–186 included in a single descendant of main, zero missing main commits. Full CI requested; route query-count expectations must be checked against actual test results. Manual bank destination verification, real browser acceptance and financial regression remain release gates. No automatic payout or schema changes. Do not merge individual stacked PRs after aggregate merge.

### Package 06 CI #353 correction
Surface PHP 76/76 passed; browser switch blocked by decorative track, fixed pointer-events without forcing clicks. PHPStan object guards on both DB result reads. Audit artifact confirmed GHSA-5gh6-chcf-gvwv affecting league/commonmark 2.11.2; targeted lock update to upstream 2.12.0 verified tag and unchanged runtime requirements. No audit exception. Composer install/audit and browser validation pending.

### Package 06 CI #354 correction
All other jobs passed, including PHPStan and dependency audit. Surface failure 1: exact package snapshot diff for the intentional CommonMark security update, update only that version. Failure 2: gallery search immediately read visibility before Alpine's reactive DOM update; wait for actual filtered result count, assert matching wallet entry, empty-state visibility and exact restoration of initial count. No arbitrary sleeps, forced clicks, removed assertions or suppressed checks. Browser rerun required to confirm timing diagnosis.

## H.7 release checkpoint — 2026-12-31
Merged #290 (45ead288) includes #266 baseline and H.5.2–H.7.5a-2. Historical pending UI tasks above must not trigger duplicate implementation. See [current status](trello-1-current-status.md) and [client feedback](trello-1-client-feedback-h7.md). Integrated CI 52926550798 passed including Surface; standalone Modern 52926550822 failed checkbox assertion; Playwright skipped. Post-merge targeted CI 52927444937 passed. Earlier nightly 52865996521 failed 16 browser tests. Visual review before new work, then a-3/a-4, scoped glass polish and final acceptance. No financial or permission policy changes implied.
