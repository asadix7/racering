# Atorit feature catalog and test-planning map

Basis: the five exploration reports in this folder plus targeted reads of the working tree (2026-12-10, `d87e4ef52` + uncommitted changes). Static only: nothing was run, no database, no `.env`.

104 features: 45 P0, 29 P1, 30 P2.  Priority: **P0** money, authentication/authorization, data loss or leak. **P1** core user journeys. **P2** the rest.

Paths are relative to `/Users/hoseinsh/Desktop/Projects/atorit`. Short forms: `C/` = `app/Http/Controllers/`, `S/` = `app/Services/`, `CC/` = `app/Competition/Commands/`, `V/` = `resources/views/`, `JS/` = `resources/js/`, `FD/` = `resources/views/frontend/dashboard/`.

Table and class lists name the main ones, not every one.

Contents: 1 Feature catalog. 2 Completeness check. 3 Dependency map. 4 Defects and risks. 5 Test-database safety.

---

## 1. Feature catalog

### 1.1 Public site and discovery (PUB)

**PUB-01 · P1 · Home page.** Hero, popular games, rankings slider, best players, top hosts, blog posts. Roles: all. Why: landing page, widest set of queries.
- Routes `GET /`, `GET /api` · Code `Frontend\HomeController`, `api\HomeController` · UI `V/frontend/home`, `home/partials/*`, `JS/script-index.js`, `header-and-footer-script.js` · Tables competitions, games, users, blog_posts, options.

**PUB-02 · P1 · Tournament list and filters.** Paged list with AJAX search and price range; only visible (published + approved) and public. Roles: all. Why: main way to find a tournament; must not leak drafts.
- Routes `GET|POST /tournaments`, `GET /api/tournaments`, `/api/tournaments/search` · Code `Frontend\CompetitionController@index,ajaxSearch`, `api\CompetitionController` · UI `V/frontend/competitions`, `components/competition-card`, `tournament-card`, `JS/cat-tournoment-script.js` · Tables competitions, games, consoles.

**PUB-03 · P1 · Tournament detail page, embed and tabs.** Detail, bracket/league/group tabs, logs, gallery, announcements, short ids, iframe; private tournaments hidden from uninvited visitors. Roles: all. Why: central page of the product; privacy.
- Routes `GET /t/{slug}`, `/t/AT{id}`, `/t/at{id}`, `/t/AT{id}/iframe`, `POST /t/AT{id}/action` (logs, gallery, announcements) · Code `Frontend\CompetitionController`, `CC/Frontend/{Logs,Gallery,Announcements}Command` · UI `V/frontend/single-tournament`, `iframe-tournament`, `layouts/tournament`, `layouts/Competition/*`, `JS/tournament-live.js`, Leaflet/Mapir · Tables competitions, participants, matches, group_matches, league_matches, announcement, competition_logs, meta, media · Ext Pusher/Soketi, map.ir.

**PUB-04 · P2 · Games pages.** Game page and its best players. Roles: all.
- Routes `GET /g/{slug}`, `/g/{slug}/players`, `ANY /api/games*` · Code `Frontend\GameController`, `api\GameController` · UI `V/frontend/single-game*`, `JS/script-games.js` · Tables games, consoles, categories, user_profile_games.

**PUB-05 · P2 · Rankings and leaderboard.** Player ranking list with search. Roles: all.
- Routes `GET|POST /rankings` · Code `Frontend\RankingController`, `UniversalRanking` (data) · UI `V/frontend/leaderboard/*`, `rankings` (standalone) · Tables users (rank), meta (`Game_Rank_*`).

**PUB-06 · P2 · Organizer (moderator) directory.** Roles: all.
- Routes `GET|POST /moderators` (declared twice, web.php:198 view and web.php:400 controller) · Code `Frontend\ModeratorController` · UI `V/frontend/moderators`, `components/moderator-card`.

**PUB-07 · P2 · Search and tags.** Roles: all. Why P2, but must hide drafts.
- Routes `GET /search`, `/search/{slug}`, `/tag/{slug}`, `/user-suggestions`, `/api/users/search` · Code `Frontend\SearchController`, `Frontend\TagController`, `suggestController`, `api\UsersController` · UI `V/frontend/search`, `blog-tags`, `hashtag/suggest`.

**PUB-08 · P2 · Static pages and error page.** About, contact, tariffs, CMS pages, 404.
- Routes `GET /about-us`, `/contact-us`, `/tariffs`, `/{slug}`, `/api/{slug}` · Code `Frontend\PageController`, `api\PageController` · UI `V/frontend/{about,contact,tariffs,page}`, `errors/404`, `JS/about.js` · Tables pages, plans, options.

**PUB-09 · P2 · Short links.** Roles: all.
- Routes `GET /r/{code}` · Code `ShortLinkController` · Tables shortlinks.

### 1.2 Authentication and account (AUTH, ACC)

**AUTH-01 · P0 · Web login, logout, remember, captcha, confirm step.** Password login; reactivates a deactivated account; blocked users refused. Roles: guest. Why: entry to everything.
- Routes `/login` (GET/POST), `POST /logout`, `/login/confirm` (throttle 5/min), `/refresh-captcha`, `/dashboard/logout` · Code `Auth\LoginController`, `Dashboard\LogoutController`, listeners `UserLoginLogoutListener`, `ActiveUserAfterLogin` · UI `V/auth/login*`, `JS/script-login.js` · Tables users, activity_log · Ext mews/captcha, Kavenegar.

**AUTH-02 · P0 · Registration with OTP (phone/email).** Send, verify, create account; replaces a deactivated/deleted account holding the same phone. Roles: guest. Why: account creation and takeover surface.
- Routes `/register`, `/SendToken`, `/VerifyToken`, `/ConfirmToken`, `/WithToken` · Code `Auth\RegisterController`, `S/OTPService`, `S/SMSService`, model `SmsToken` · UI `V/auth/{register,send_token,verify*}`, `mail/*` · Tables users, sms_token, options (`OTPtype`) · Ext IPPanel, SMTP.

**AUTH-03 · P0 · Password reset and confirm.** Roles: guest/user.
- Routes `/password/*` · Code `Auth\{ForgotPassword,ResetPassword,ConfirmPassword}Controller`, `OTPService` · UI `V/auth/passwords/*` · Tables password_resets, sms_token.

**AUTH-04 · P1 · Social login (Google, Facebook, Discord).** Roles: guest. Why P1: auth path, provider-dependent.
- Routes `/login/{google,facebook,discord}[/callback]` · Code `Auth\LoginController`; credentials come from `options` via `AppServiceProvider::cacheOptions` · Ext Socialite, SocialiteProviders.

**AUTH-05 · P0 · Access control and restrictions.** Admin type gate, route-name permissions for ADMIN users, full block logs out, ban checks, CSRF exemptions. Roles: all. Why: every protected action depends on it.
- Code middleware `Authenticate`, `RedirectIfAuthenticated`, `AdminMiddleware`, `Privileges`, `CheckBanned`, `CheckParticipantIsBan`, `CheckSystemStatus`, `VerifyCsrfToken`, `UserActivity`, `canAddComment` (unused); `userRestriction`, Spatie permission; command `SyncRoutesToTable` · Tables user_restrictions, roles, permissions, privileges, competition_bans.

**ACC-01 · P1 · Onboarding and profile wizard.** Username, name, avatar, password, favorite games, players to follow. Roles: user.
- Routes `/profile-wizard/*`, `/onboarding/*` · Code `ProfileWizardController`, `OnboardingController` · UI `V/frontend/profile-wizard`, `onboarding/*`, `sass/onboarding.scss`.

**ACC-02 · P0 · Account settings.** Profile data, password change, phone/email verification, game ids, status, SMS preference. Roles: user. Why: credentials and contact changes.
- Routes `/dashboard/settings` (+ `/update`, `/updateUsernameGames`, `/update-password`, `/verify-data`, `/set-token/{type}`, `/verify-token`, `/games`), `PATCH /dashboard/status`, `GET /api/dashboard/settings` · Code `Dashboard\SettingController`, `api\Dashboard\SettingController`, `UserObserver`, `SettingsUpdateListener` · UI `FD/settings`, `usergames`, `complete-profile` · Tables users, meta, user_profile_games, user_logs.

**ACC-03 · P0 · Identity (KYC) and bank cards.** Upload ID documents to private disk; admin review; verified status gates withdrawals. Roles: user, admin. Why: sensitive documents; gate for payouts.
- Routes `POST /dashboard/settings/identify`, `GET /identity-media/{identity}/{variant}`, `GET /private/{user_id}/{file_name}`, `GET /admin/identify` · Code `Dashboard\SettingController@identify`, `PrivateStorageController`, `Admin\IdentifyController`, command `identity:privatize-documents` · Tables identity, cards, meta · Ext disk `private`.

**ACC-04 · P0 · Deactivate / delete account.** Deactivate sets `inactive`, delete soft-deletes. Why: data loss.
- Routes `POST /dashboard/settings/deactivateAccount` · Code `Dashboard\SettingController` · Tables users, meta (`released_phone`).

### 1.3 User dashboard (DASH)

**DASH-01 · P1 · Dashboard home and feeds.** Home, tournament summary, suggested users, single post page. Roles: user.
- Routes `/dashboard`, `/dashboard/tournament`, `/dashboard/suggested-users`, `/dashboard/tweets/{id}` · Code `Dashboard\HomeController`, two closures in `routes/web.php:214,255` · UI `FD/{dashboard,tournament,suggested-users,tweet}`, `layouts/*`.

**DASH-02 · P2 · My awards.** `/dashboard/awards[/ajax]` · `Dashboard\AwardsController` · `FD/awards` · tables medals.

**DASH-03 · P2 · Followings, followers, saved items.** `/dashboard/followings*`, `/dashboard/tournaments/followings*` · `Dashboard\FollowingController` · `FD/{following-users,favorite-blogs,favorite-matches}` · likeables.

**DASH-04 · P2 · Head-to-head comparison.** `/dashboard/head-to-head[/players]` · `Dashboard\HeadToHeadController`, `S/Match/HeadToHeadResults` · `FD/head-to-head/*`.

**DASH-05 · P1 · My tournaments and play history.** `/dashboard/tournaments[/ajax]`, `/plays[/ajax]` · `Dashboard\CompetitionController@myCompetitions,myPlays` · `FD/{myCompetitions,history-game}`.

### 1.4 Tournaments (TRN)

**TRN-01 · P1 · Create, draft and edit a tournament.** Three formats (elimination, league, group), VIP limits, media, restrictions, location. Roles: user/organizer, admin. Why: core journey (money part is TRN-02).
- Routes `/dashboard/tournaments/create[/{type}]`, `/ajaxForm`, `/store`, `GET /dashboard/tournaments/AT{id}`, `POST .../AT{id}` action `update-settings`, `upload-media`, `remove-media`, `media-info`; `/dashboard/tournaments/terms`; `/api/competitions[/{slug}]` · Code `Dashboard\CompetitionController`, `api\Dashboard\CompetitionController`, `S/CompetitionService`, `app/Competition/{Strategies,abstracts,Validator,CompetitionDependencies}`, managers (`Awards/Platform/Restrictions/Location/WinnerRules/RetryChances`), `StoreCompetitionRequest`, `S/Vip/*Features`, `VIPService` · UI `FD/{create-tournament*,draft-tournament,edit-tournament,manage-tournament/*}`, `Js/*` · Tables competitions, competition_restrictions, meta, media, consolables, taggables.

**TRN-02 · P0 · Organizer money: commission, prize freeze, cancel-fee freeze, prepay.** Charges commission and freezes prizes and cancellation fee from the wallet; "pay then create" through the gateway. Why: moves money.
- Routes `/dashboard/tournaments/prepay`, `/store`, edit action; `/callback/{payment_id}` · Code `Traits/CompetitionDependencyGetters@siteCommissionProcess`, `Traits/CancellationAssets`, `Traits/SiteOptions`, `S/AwardsManager`, `S/IncomeService`, `CallbackController@createPrepaidCompetition` · Tables users.wallet, wallet_transactions, frozen_assets, site_earn_log; cache.

**TRN-03 · P1 · Approval and revisions.** New tournaments and edits to live ones wait for admin; reject refunds fees; approve announces. Roles: organizer, admin. Why: publication gate; reject path is P0 money.
- Routes `/admin/tournaments/{id}/review`, `/approval` · Code `S/Competition/CompetitionApprovalService`, `Admin\CompetitionController` · UI `V/admin/competition-review` · Tables competition_revisions, tickets · Ext SMS, mail.

**TRN-04 · P0 · Ticket purchase and registration.** Server decides price and eligibility (visibility, status, deadline, ban, restrictions, platform id, capacity under lock, retry shares). Roles: user. Why: money + slot integrity.
- Routes `POST /t/AT{id}/action` action `ticket`, `POST /t/AT{id}/platform-id-check`, `ANY /api/pay` · Code `CC/Frontend/BuyTicketCommand`, `S/Competition/TicketPurchaseGuard`, `Competition::participateAction/completePurchase/freezeEntrance`, `app/Rules/{Restrictions,CheckBanUser}`, `Rules/api/itsFirstOrder` · UI registration popup in `single-tournament` · Tables participants, orders, orderables, frozen_assets, user_profile_games.

**TRN-05 · P0 · Withdrawal from a tournament.** Full or partial refund before the window; frees slot or forfeits matches; may redraw. Roles: participant. Why: refunds.
- Routes `GET /dashboard/tournaments/cansel/{id}` · Code `CC/User/TournamentWithdrawalPolicyCommand`, `S/Order/OrderRefundService`.

**TRN-06 · P0 · Cancel tournament.** Refunds all tickets, releases prize/cancel freezes, applies penalty. Roles: organizer, delegate, admin.
- Action `cancel` · Code `CC/CancelCompetitionCommand`, `OrderRefundService` · UI manage page.

**TRN-07 · P1 · Invitations and unregistered players.** Invite by username/phone, accept/decline, cancel, restrict/unrestrict (ban) a player.
- Actions `invite`, `cancel-invite`, `restrict`, `unrestrict`; `POST /dashboard/notifications/inviteResponse` · Code `CC/InvitePlayerCommand`, `CC/InviteUser/*`, `InviteObserver`, `RestrictCompetitionCommand`, `UnRestrictCompetitionCommand` · Tables invites, unregistered_users, competition_bans.

**TRN-08 · P0 · Ban list.** Organizer views and removes bans. P0 as authorization.
- Routes `/dashboard/ban-users*` · Code `Dashboard\UserBansController` · UI `FD/ban-users`.

**TRN-09 · P0 · Delegated tournament admins.** Invite up to 3, per-permission gating, limited settings. Roles: owner, delegate. Why: authorization over money actions.
- Actions `invite-admin`, `cancel-admin-invite`, `update-admin`, `remove-admin`, `update-settings-limited`; `POST /dashboard/notifications/adminInviteResponse` · Code `CC/Admin/*`, `S/Competition/LimitedSettingsService`, `CompetitionAdminPermission`, `Dashboard\CompetitionController::ACTION_PERMISSIONS` · UI `manage-tournament/_admins`, `_settings-limited` · Tables competition_admins.

**TRN-10 · P1 · Draws and brackets.** Shuffle/elimination, groups, league weeks, manual matches. Why: core.
- Actions `shuffle`, `makeGroups`, `drawLeague`, `add-match`, `showMatches` · Code `CC/{Shuffle,MakeGroups,DrawLeague,AddMatch,ShowMatches}CompetitionCommand`, `GameOrganizer`, listener `Match/CreateEliminationMatch` · UI `FD/CompetitionsTypes/*` · Tables matches, group_matches, league_matches, league_weeks, competition_groups, participant_group, fake_matches.

**TRN-11 · P1 · Lifecycle: start, next stage, schedule, finish, medals.**
- Actions `start`, `new-step`, `set-time`; job JOB-01 · Code `CC/{Start,NewStep,SetTimeCompetition}Command`, `Traits/Match/GroupRanking`, listener `MedalCompetitionListener`, `TournamentAwardTab` · Tables competitions, matches_step_dead_line, medals.

**TRN-12 · P0 · Unawarded prize return.** Returns vacant prize money to organizer once. Why: money.
- Command `competitions:return-unawarded-prizes {id?} {--apply}`; `Competition::returnUnawardedPrizes`.

**TRN-13 · P2 · Announcements, gallery, activity log.**
- Routes `POST /dashboard/tournaments/announcement` · Code `Dashboard\CompetitionController@storeAnnouncement`, `S/CompetitionLogger`, listener `AnnouncementCompetitionListener` · Tables announcement, competition_logs.

**TRN-14 · P2 · Tournament comments and rating.**
- Actions `comments`, `new-comment`, `delete-comment`; `/api/competition-rating[/pending]` · Code `CC/Frontend/{Comments,AddNewComment,DeleteComment}Command`, `api\CompetitionRatingController` · UI `components/comments`, popup in `global-scripts` · Tables comments, meta.

**TRN-15 · P1 · Live updates.** Public channel `competition.{id}` refreshes bracket/results.
- Code `app/Support/CompetitionLive`, `Events\CompetitionUpdated` · UI `JS/tournament-live.js`, `manage-tournament/_script` · Ext Pusher/Soketi.

### 1.5 Matches and disputes (MAT)

**MAT-01 · P1 · My matches and pending tasks.** List, popups for pending time/result.
- Routes `/dashboard/matches[/ajax]`, `/pending-time-offer`, `/respond` · Code `Dashboard\MatchesController`, `S/Match/{MatchService,MatchFilter,MatchResponseService,ButtonRenderer}` · UI `FD/myMatches`, `JS/matches.js`, popups in `global-scripts`, `header2`.

**MAT-02 · P1 · Propose / accept match time.**
- Routes `POST /dashboard/matches/{competition_id}` actions `set-match-time`, `accept-match-time` · Code `CC/{SetTimeMatch,AcceptMatchTime}Command`, `MatchTimeConversationObserver`, listeners `Match/UpdateFinalTimeForMatch`, `SendNotificationAndSelCompetitionLogToParticipants` · Tables match_time_conversations · component `match-time-conversation-b-t-n`.

**MAT-03 · P0 · Result entry, confirmation, rating.** Player proposes, opponent confirms/rejects, organizer sets directly; updates winner, rank, advancement. Why: decides who wins prizes; irreversible rank writes.
- Action `set-result`, `/dashboard/matches/respond` · Code `CC/SetResultCompetitionCommand`, `MatchResponseService`, `app/UniversalRanking/*`, listener `Match/SetMatchResultListener` · Tables matches*, match_result_proposals, users.rank, meta.

**MAT-04 · P1 · Complaints and resolution.** Raised from a rejected result; owner decides or escalates to admin.
- Routes `/dashboard/complaint*` · Code `Dashboard\ComplaintController`, `S/Complaint/*` · UI `FD/Complaint/*`, `JS/complaints.js` · Tables complaints, tickets, ticket_messages.

**MAT-05 · P0 · Deadline auto-confirm.** Confirms unanswered times/results after deadlines. Why: unattended result writes.
- Command `matches:auto-confirm [--dry-run]` · `S/Match/MatchDeadlineService`.

### 1.6 Payments and wallet (PAY)

**PAY-01 · P0 · Order pipeline.** One entry: transaction + user lock, validation, discount, choose wallet / gateway / combined.
- Routes `ANY /api/pay` · Code `api\WalletController@pay`, `S/Order/{OrderService,OrderValidator,OrderableFactory,OrderHandlerFactory,*Handler}`, `S/Payment/PaymentService`, `OrderObserver` · Tables orders, financials.

**PAY-02 · P0 · Wallet and gift-wallet payment.** Weekly caps, 30% gift share.
- `S/Payment/WalletPayment`, `User::amountPayFrom*`, `usableGiftAmount` · users.wallet, meta `giftWallet`, wallet_transactions.

**PAY-03 · P0 · Gateway payment and callback.** IDPay purchase, verify, one-time processing, failed purchase credited to wallet.
- Routes `ANY /callback/{payment_id}` · Code `S/Payment/{GatewayPayment,Drivers/Idpay}`, `Frontend\CallbackController` · UI `FD/callback` · Ext IDPay (shetabit); gateway config from `options.gateway`.

**PAY-04 · P0 · Combined wallet + gateway payment.** `S/Payment/CombinedPayment`; refund on failure.

**PAY-05 · P0 · Retry pending order.** `ANY /api/pay/{order_id}/complete` · `OrderService::rePayOrder`; pending orders expire on read (`Order::getStatusAttribute`).

**PAY-06 · P0 · Wallet top-up and cashback.** `/dashboard/wallet`, `/api/pay` · `Dashboard\WalletController`, `CallbackController@increaseWallet` · `FD/wallet`, `JS/script-panel.js` · options `cashBack`, `feePercentage`.

**PAY-07 · P0 · Pro subscription.** Buy plan, set VIP with expiry. `/dashboard/pro` · `Dashboard\ProController`, `CallbackController@doProAction` · `FD/pro`, `partials/pro-lock` · plans, meta `isPro`, users.is_VIP.

**PAY-08 · P0 · Withdrawal (payout) request.** OTP-confirmed, verified card only, daily cap, funds frozen.
- Routes `/dashboard/payments/{check,checkopt,cancelWithdraws}`, `GET /dashboard/checkout/request/{user}` (legacy `as_wallet` path) · Code `Dashboard\PaymentsController`, `Dashboard\CheckoutController`, `Rules\isIdentified` · UI `FD/partials/fin-*` · frozen_assets, cards, sms_token.

**PAY-09 · P0 · Gift money transfer between users.** OTP, per-day/week/month limits.
- Routes `POST /dashboard/payments/checkAddGift`, `/checkopt` · `PaymentsController@withdrawGiftRequest,invokeGiftRequest`.

**PAY-10 · P1 · Financial history.** Payments, wallet ledger, withdrawals.
- Routes `/dashboard/payments[/walletTransactions,/checkouts,/ajax]` · `PaymentService`, `PaymentDTO` · `FD/{financial-records,wallet-financial-records,checkout-financial-records}` · financials.

**PAY-11 · P0 · Organizer discount coupons.** Create (freezes money), delete (refunds), single use.
- Routes `/dashboard/competitionCoupon*` · `Dashboard\CompetitionCouponController`, `S/Vip/DiscountCodeVIPService`, `Dashboard/CompetitionDiscountRequest` · `FD/CompetitionCoupon/*`, `CompetitionDiscount/*` · competition_discount_codes.

**PAY-12 · P0 · Site discount codes.** `/dashboard/checkoff`, `/remove-off` (user), applied in `DiscountService`; admin CRUD in ADM-05. tables discount.

### 1.7 Community (COM)

**COM-01 · P1 · Public profile and avatar/banner.** `GET /u/{username}`, `GET /@{username}`, `POST /u/{id}/action` · `Frontend\ProfileController`, `Dashboard\UserProfileController` · `V/frontend/profile`, `FD/user-profile`, `JS/profile.js`.

**COM-02 · P1 · Wall posts (tweets).** Post, media, reply, repost, approve, delete, close comments. Why P1: main social loop; ownership checks.
- Routes `POST /u/{username}/action`, `POST /api/repost` · `ProfileController`, `api\LikeController@repost`, `TweetObserver`, listeners `TweetTagedSendNotif`, `PostSendNotif` · `V/frontend/layouts/tweets/*`, `FD/partials/posts-feed` · tweets, media, views.

**COM-03 · P2 · Like, dislike, vote, rate, save.** `/api/{toggleLike,toggleDislike,vote,rate,save}` · `api\LikeController`, `LikeablesObserver`, `LikeTableListener` · likeables.

**COM-04 · P1 · Follow / follow requests / remove follower.** `/api/toggleFollow`, `/api/unfollow`, `/dashboard/followings/remove-follower`, `/dashboard/notifications/followRequestResponse`.

**COM-05 · P0 · Block users.** Privacy control. `/u/block/{user}`, `/u/unblock/{user}`, `/dashboard/block/list` · `Profile\BlockController` · blocks.

**COM-06 · P0 · Private chat.** Conversations, messages, attachments on private disk, read receipts, presence. Why: private data.
- Routes `/chats`, `/api/chat/*`, `/chat-media/{message}/{variant}`; channels `iChat.{userId}`, `online` · `Frontend\ChatController`, `api\ChatController`, events `messageSent`, `MessageSeen` · `V/frontend/chats`, `JS/chats.js`, dashboard master sidebar chat · chats, chatables, messages · Ext Pusher/Soketi.

**COM-07 · P2 · User reports and comment reports.** `add-report` action, `/api/reportcomment`; admin side ADM-09 · `S/UserReport/*` · user_reports, comment_report · component `profile/report-btn`.

**COM-08 · P2 · Anti-spam and bad-word filter.** `S/AntiSpamService`, `Rules/Filtering` · bad_words, options `antiSpam*`.

### 1.8 Content (CNT)

**CNT-01 · P2 · Blog.** List, videos, category, single; drafts hidden. `/blog*`, `/api/blog*` · `Frontend\BlogController`, `api\BlogController` · `V/frontend/{blog*,single-blog}`, `partials/blog-*`, `components/blog/*`, `JS/{blog,single-blog}.js` · blog_posts, categories, tags.

**CNT-02 · P2 · Blog comments.** Post, delete, report. `/blog/{slug}/comments`, `/blog/delete/{commentId}`, `/api/blog/...` · `CommentObserver`, `BlogCommentInteraction` · `components/comments` · comments.

**CNT-03 · P2 · FAQ.** Browse, search, ask. `/faq*` · `Frontend\FAQController` · `V/frontend/faq*` · faq.

**CNT-04 · P2 · Rules pages.** `/rules*` · `Frontend\RuleController` · `V/frontend/rule*` · rules.

**CNT-05 · P2 · SEO: sitemap, meta, analytics tags.** `sitemap:generate [--ping]` · `S/SitemapService`, helpers `get_*_meta`, `helmet`.

### 1.9 Support and notifications (SUP, NOT)

**SUP-01 · P1 · Support tickets (user).** Create, reply with attachments, delete own. `/dashboard/tickets*` · `Dashboard\TicketController`, `S/Ticket/TicketService`, `ChangeTicketStatus` observer · `FD/{tickets,ticket}`, `JS/support.js` · tickets, ticket_messages.

**NOT-01 · P1 · In-app notifications.** Header menu, list, mark read, respond to invites. `/dashboard/notifications*` · `Dashboard\NotificationController`, `app/Notifications/*`, listeners in `EventServiceProvider` · `header2`, `FD/notifications` · notifications.

**NOT-02 · P0 · SMS notifications, charged to sender wallet.** Why: spends money, sends to phones.
- `Notifications/Channels/SmsChannel`, `Traits/NotifiableSmsTrait`, `S/SMSService` · wallet_transactions, site_earn_log · Ext IPPanel.

**NOT-03 · P2 · Web push.** `/dashboard/push/{subscribe,unsubscribe}` · `PushSubscriptionController`, `S/WebPushService`, `SendWebPushForNotification` · `public/sw.js`, `public/assets/js/web-push.js` · push_subscriptions.

**NOT-04 · P2 · Email.** OTP and notification mail; SMTP settings from `options`. `V/mail/*`.

### 1.10 Admin back office (ADM) — all `/admin/*`, roles GOD/ADMIN, views `V/admin/*` (own assets, no `app.js`)

| ID | P | Behavior | Routes | Controller | Main tables |
|---|---|---|---|---|---|
| ADM-01 | P2 | Dashboard, visit stats, notices, cache optimize, icons | `/admin`, `/home`, `/visits`, `/notifications*`, `/optimize`, `/icons` | HomeController, VisitController, NotificationController, OptimizeController, IconController | adminNotifications, visits, chart_data |
| ADM-02 | P0 | Users: create, edit (incl. wallet/restriction fields), delete | `/users*` | UserController | users, user_restrictions |
| ADM-03 | P0 | Roles and permissions | `/groups*` | ACL\RoleController, `S/ACL/ACLService` | roles, permissions, model_has_* |
| ADM-04 | P0 | Withdrawal approval / rejection with refund | `/checkouts*` | CheckoutController | frozen_assets, wallet_transactions |
| ADM-05 | P0 | Plans and discount codes | `/plans*`, `/discount*` | PlanController, DiscountController | plans, discount |
| ADM-06 | P1 | Financial, ledger, frozen assets, income reports | `/financial`, `/frozenAssets`, `/wallTransactions`, `/income` | FinancialController, IncomeController | orders, wallet_transactions, site_earn_log |
| ADM-07 | P0 | Identity review | `/identify` | IdentifyController (see ACC-03) | identity |
| ADM-08 | P1 | Tournament list, slider, approval, delete | `/tournaments*` | CompetitionController (see TRN-03) | competitions |
| ADM-09 | P2 | Moderation: comments, comment reports, user reports, bad words | `/comments*`, `/reports*`, `/badwords*` | CommentController, UserReportController, BadWordsController | comments, user_reports, bad_words |
| ADM-10 | P1 | Support tickets (staff), departments, announcements | `/tickets*` | TicketController | tickets, categories, announcement |
| ADM-11 | P2 | CMS: blog, pages, FAQ, rules, tags, media upload | `/blog*`, `/pages*`, `/faq*`, `/rules`, `/tags*`, `/media/uploadImages` | BlogController, PageController, FAQController, RuleController, MediaController, Frontend\TagController | blog_posts, pages, faq, rules, media |
| ADM-12 | P2 | Catalog: games, categories, consoles, locations | `/games*`, `/locations` | GameController, LocationController | games, consoles, countries, provinces, cities |
| ADM-13 | P0 | Site settings (gateway, SMTP, OAuth, fees, limits), theme, menus | `/settings`, `/theme-options`, `/nav-menus` | SettingController, ThemeOptions, MenuController | options, lists |

ADM-13 is P0 because `AppServiceProvider` turns these rows into live payment, mail and OAuth config on every boot.

### 1.11 Public JSON API (API) — consumers unknown

| ID | P | Behavior | Routes | Controllers |
|---|---|---|---|---|
| API-01 | P0 | JWT register/verify/login/logout/me | `/api/{register,register/verify,login,logout,user}` | api\RegisterController, api\LoginController, JwtMiddleware |
| API-02 | P2 | Reference data | `/api/{countries,provinces,cities}`, `/api/games*`, `/api/users/search` | api\{Countries,Provinces,Cities,Game,Users}Controller |
| API-03 | P2 | Public content | `/api`, `/api/blog*`, `/api/{slug}`, `/api/tournaments*` | api\{Home,Blog,Page,Competition}Controller |
| API-04 | P1 | Authenticated dashboard data | `/api/competitions*`, `/api/dashboard/settings`, blog comment writes | api\Dashboard\*, api\BlogController |

`/api/pay`, `/api/save|vote|rate|toggle*|follow|repost`, `/api/chat/*`, `/api/competition-rating*`, `/api/reportcomment` live in `routes/web.php`: session auth, not JWT, and CSRF-exempt.

### 1.12 Background jobs (JOB), scheduler `app/Console/Kernel.php:31-83`

| ID | P | Behavior | Trigger |
|---|---|---|---|
| JOB-01 | P0 | `UpdateCompetitionStatusJob`: status by clock (fires CompetitionUpdated notifications) | every minute |
| JOB-02 | P0 | `matches:auto-confirm` (= MAT-05) | every minute |
| JOB-03 | P0 | `migrate --force` for four named migrations, one of which moves and deletes chat files | every minute |
| JOB-04 | P2 | `sitemap:generate --ping` (= CNT-05) | every minute |
| JOB-05 | P2 | Chart data closure (`chart_data`) | every minute |
| JOB-06 | P2 | `SendInactiveUserNotificationJob` | daily |
| JOB-07 | P0 | Manual commands: `competitions:return-unawarded-prizes`, `identity:privatize-documents` (deletes public files), `SyncRoutesToTable` (writes permissions) | manual |

### 1.13 Infrastructure (INF)

| ID | P | What it covers |
|---|---|---|
| INF-01 | P0 | App boot and DB-driven config: `AppServiceProvider` (morph map, options, gateway, SMTP, menus; errors swallowed), `RouteServiceProvider` (load order, rate limits), Kernel middleware |
| INF-02 | P0 | Schema: 118 migrations, seeders, `UserFactory` |
| INF-03 | P1 | Asset build: `build-assets.cjs`, `asset-sources.cjs`, `public/mix-manifest.json`, layouts using `mix()` |
| INF-04 | P0 | File storage and uploads: `uploadMedia`/`cropper` (Intervention 3), disks, private files, `Admin\MediaController` |
| INF-05 | P1 | Realtime: broadcasting config, `BroadcastServiceProvider`, `routes/channels.php` (`App.Models.User.{id}`, `iChat.{userId}`, `online`), Soketi |
| INF-06 | P1 | Deploy: `.claude/skills/deploy/package.sh` to ParsPack (does not ship `vendor/`); `liara.json`, `Procfile` stale |
| INF-07 | P0 | Test harness: `phpunit.xml`, 12 Feature + 11 Unit files, `tests/Support/verify-laravel9-mysql.sh`; no CI, no browser runner |

---

## 2. Completeness check

### 2.1 Route coverage
Appendix A (generated by script from `routes.json`) assigns all 320 parsed routes to feature IDs. The 11 routes from `Auth::routes()` (web.php:40) map to AUTH-01 (login, logout), AUTH-02 (register) and AUTH-03 (password/*). `/broadcasting/auth` maps to INF-05.

### 2.2 Controllers
All routed controllers are named in section 1 (admin ones omit the `Admin\` prefix in the table).

Orphans, confirmed by grep of `routes/*.php` (no reference): `Admin\ACL\RolController`, `Admin\RoleController`, `Admin\EventController`, `Admin\IconSelectorController`, `Admin\TariffController`, `Admin\UserRestrictionType`, `Auth\VerificationController`, `Dashboard\CreateUserReportsTableController`, `Dashboard\UserReportController`, `Dashboard\UserReportsController`, `Frontend\CreateUserReportsTableController`, `Frontend\EventController`, `Profile\UserController`, `PrivateFileController`, `TestAPI`, `api\BanksController`. (`Controller` is the base class.) `Dashboard\PushSubscriptionController`, `suggestController` are routed (NOT-03, PUB-07).

### 2.3 Commands, jobs, channels
- Commands: AutoConfirmMatches (MAT-05), GenerateSitemaps (CNT-05), PrivatizeIdentityDocuments (ACC-03), ReturnUnawardedPrizes (TRN-12), SyncRoutesToTable (AUTH-05). `routes/console.php` only has `inspire`.
- Jobs: UpdateCompetitionStatusJob (JOB-01), SendInactiveUserNotificationJob (JOB-06).
- Channels: `App.Models.User.{id}` (NOT-01/INF-05), `iChat.{userId}`, `online` (COM-06), public `competition.{id}` (TRN-15).
- Competition command actions: ticket TRN-04; cancel TRN-06; start/new-step/set-time TRN-11; shuffle/makeGroups/drawLeague/add-match/showMatches TRN-10; set-result MAT-03; set-match-time/accept-match-time MAT-02; invite/cancel-invite/restrict/unrestrict TRN-07; *-admin + update-settings-limited TRN-09; update-settings/upload-media/remove-media/media-info TRN-01; withdraw-from-tournament TRN-05; logs/gallery/announcements TRN-13; comments/new-comment/delete-comment TRN-14. `SetTimeCompetitionCommand` = set-time.

### 2.4 View folders

| Folder | IDs |
|---|---|
| `admin/` root, `ACL`, `User`, `badwords`, `blog`, `discount`, `financials`, `frozenAssets`, `plans`, `report`, `role`, `settings`, `ticket`, `visits`, `layouts` | ADM-01..13 |
| `auth/`, `auth/layouts`, `auth/passwords` | AUTH-01..03 |
| `components/`, `components/blog`, `profile`, `tournament` | PUB-02, CNT-01/02, COM-07, MAT-02, TRN-14 |
| `errors/` | PUB-08 |
| `frontend/` root | PUB-*, CNT-*, COM-01, COM-06, ACC-01 |
| `frontend/home`, `leaderboard`, `onboarding`, `partials`, `hashtag` | PUB-01, PUB-05, ACC-01, PUB/CNT, PUB-07 |
| `frontend/layouts`, `layouts/Competition/*`, `layouts/tweets/*` | shared (section 3), PUB-03, COM-02 |
| `frontend/dashboard/` root | DASH, ACC-02, PAY, SUP-01, NOT-01, TRN-01/08, COM |
| `dashboard/CompetitionCoupon`, `CompetitionDiscount` | PAY-11 |
| `dashboard/CompetitionsTypes[/Matches]`, `create-tournament`, `manage-tournament`, `Js` | TRN-01, TRN-09..11, MAT |
| `dashboard/Complaint`, `head-to-head`, `partials`, `layouts` | MAT-04, DASH-04, shared |
| `mail/` | NOT-04, AUTH-02/03 |

### 2.5 Broken, dead and duplicate code

Broken routes (verified: method not found by grep):
- `GET /tournament/{unique_id}/participate` (web.php:559): no `participate`.
- `POST /dashboard/tournaments/terms` (dashboard.php:177): no `storeTerms`.
- `GET /api/tournaments/{slug}`, `POST /api/tournaments/{id}/action` (api.php:24-25): no `show` / `actionHandler` in `api\CompetitionController`.
- `ANY /api/chat/archive` (web.php:552): no `archiveAction`.

Likely broken (reasoned, not run): `GET /api/blog/{slug}` and `DELETE /api/blog/delete/{id}` import `Api\BlogController` (api.php:3) while the folder is `api/`; resolves on macOS, probably not on a case-sensitive host.

Dead / duplicate (from the domain and frontend reports, grep-level, not all re-verified): `app/Services/OrderService.php` (legacy), `Order/OrderValidate.php`, `Vip/DiscountCodeService.php`, `Competition/Traits/CancekkationAssests.php`, `CompetitionDependencyGetters::decreaseSiteCommission` (verified: no caller), `DiscountService::reservedCode` (verified: no caller), `RankingService` (only `/test`), `Observers/MatchesObserver` (verified: not registered), `Observers/WalletTransaction.php`, `Events/updateBracket`, `Events/User/FollowActions`, `Listeners/test.php` (redeclares `PostSendNotif`), `CreateEliminationMatch.php.bak`, `Enums/SiteEarnEnum.php` (redeclares `ReportStatusEnum`), two `UserReport` stacks, `JS/braket.js` (not bundled), `V/frontend/chat.blade.php` (debug), `frontend/form.blade.php`, `User::checkouts()` points at a missing `Checkout` model (User.php:947-949), `ComplaintCategory` model (no table, no use outside models).

---

## 3. Cross-cutting dependency map: "if X changes, these are at risk"

| X | Features at risk | Why / how to detect |
|---|---|---|
| Laravel framework version | everything; especially AUTH-05, PAY-*, JOB-*, INF-05 | Old-style bootstrap (Kernel, `RouteServiceProvider`, `$routeMiddleware`), facade mocks, scheduler, broadcasting. Route smoke + feature suite |
| PHP version | everything; ezyang, morilog, verta, jenssegers/agent, tymon | `composer.json` ^8.3; `liara.json` says 8.1 |
| MySQL version / engine / strict mode | PAY, TRN, PUB-02, DASH, ADM-06 | `strict=false`; `users.wallet` unsigned; `CAST AS UNSIGNED`, `->after()`, raw `ALTER ... MODIFY`; `lockForUpdate` semantics |
| `User` model | all sections | wallet, gift wallet, types, restrictions, `isVIP`, JWT subject, soft delete, notification routing |
| `Competition` model + `CompetitionModelTrait` | TRN-*, MAT-*, PAY-01..05, PUB-01..03, JOB-01 | 2000+ lines; visibility scope, capacity lock, cancel/refund rules |
| `Participant`, `MatchModelTrait` | TRN-04/05/10/11, MAT-* | accessors write on read; UUID keys; model events fire time notifications |
| Morph map (`AppServiceProvider`) | PAY (payed_for, transactionable, financialable), COM likes, comments, tickets, meta | renaming an alias orphans stored rows |
| `options` table / `AppServiceProvider::boot` | AUTH-02/04, PAY-03/06, NOT-04, PUB layouts, TRN limits | missing row silently skips the rest of config (try/catch) |
| Observers (`EventServiceProvider`) | PAY ledger, TRN notifications, COM, SUP | `Order`/`FrozenAssets` observers require a logged-in user |
| `EventServiceProvider` listener map | NOT-*, TRN-11, MAT-02/03 | bracket creation is a listener (`CreateEliminationMatch`) |
| `CommandHandler` + `CustomCommandServiceProvider` | TRN-04..14, MAT-02/03 | every tournament action goes through it |
| `app/Helpers.php` | all views and uploads | `priceCurrencyCorrection` (money units), `uploadMedia`, `isAdmin`, `morphName`, Jalali helpers, `getAdmins` |
| Middleware `Privileges` + permission names = route names | all `/admin/*`, `/dashboard/*` | renaming a route removes ADMIN access |
| `VerifyCsrfToken` / session config | PAY-01/03, TRN-04, COM-03/06 | `api/*`, `callback/*`, `/t/*/action` exempt |
| Spatie permission | AUTH-05, ADM-* | |
| tymon/jwt-auth | API-01, API-04 | |
| laravel/ui | AUTH-01..03 (`Auth::routes`, traits) | |
| Socialite + providers | AUTH-04 | |
| shetabit/multipay + payment | PAY-01..07, TRN-02/04 | custom `Drivers/Idpay`; covered by `IdpayCompatibilityTest` |
| IPPanel / Kavenegar | AUTH-02/03, PAY-08/09, NOT-02, TRN-03/07 | |
| intervention/image | COM-01/02, COM-06, TRN-01, ACC-03, ADM-11 | v3 API |
| morilog/jalali, verta | dates everywhere: TRN forms, MAT deadlines, ADM filters, logs | |
| Carbon | JOB-01, MAT-05, TRN-05/06, PAY-05, OTP | `diffInHours` sign/absolute behavior changed across majors |
| pusher-php-server + `pusher.min.js` | COM-06, TRN-15, chat sidebar | |
| minishlink/web-push | NOT-03 | |
| htmlpurifier / `CleanHtml`, `HTMLContent` | SUP-01, CNT, TRN-13 (XSS) | |
| `frontend/layouts/helmet` (3000 lines incl. CSS, scripts) | every non-admin page | visual regression across public, dashboard, auth, onboarding, chats, iframe |
| `frontend/layouts/header2` | public, dashboard, auth, onboarding, chats | notification menu AJAX (NOT-01, MAT-01, COM-04) |
| `frontend/global-scripts` | public, dashboard, onboarding, iframe | like/follow/rate/save/report, toasts, rating and match popups, push |
| `frontend/layouts/master` | ~25 public pages + 404 | search keyup depends on per-page globals |
| `frontend/dashboard/layouts/master` (~1100 lines) | ~38 dashboard pages | sidebar chat, Pusher, TinyMCE |
| `admin/layouts/*` | ~52 admin pages | separate asset stack |
| `app.js` bundle (33 sources concatenated) | all non-admin pages | one JS error breaks later files; no per-page guard |
| `header.js` (jQuery, Swiper, Popper, Tippy) | all non-admin pages | |
| `styles.scss`, `general.scss`, `responsive.scss` | all non-admin pages | |
| Bootstrap (vendored copy, not npm) | all pages | |
| webpack/sass/loaders | INF-03 | compare built CSS |
| Queue driver (env) | JOB-01/06, queued notifications | default `sync` |
| Scheduler/cron on host | JOB-01..06 | |
| `private`/`public` disks | ACC-03, COM-06, SUP-01, INF-04 | |

---

## 4. Confirmed defects and risks

"Verified" = I read the code path at the cited lines. Nothing was executed, so runtime effects are static reasoning.

### 4.1 Verified — critical / high

1. **Negative gift transfer credits the sender's cash wallet.** `C/Dashboard/PaymentsController.php:114` validates `requestAmount` as `required|integer` with no `min`. The balance check (:138, :347) and all caps (:141-180) pass for negative values; `invokeGiftRequest` runs `wallet -= value` (:399) and `giftWallet += value` (:396). A negative value therefore raises the sender's withdrawable wallet. Requires an identified account and an OTP to the sender's own phone. Not found in any Haiku report. Should be fixed first.
2. **Withdrawal from a tournament refunds long after it started.** `app/Models/Competition/Competition.php:545-551` uses absolute `diffInHours`; `CC/User/TournamentWithdrawalPolicyCommand.php:52-55` refunds when true, and the only guard (:76-81) is "not ended". A tournament that started more than 48 h ago and is still running refunds the ticket.
3. **Abandoned combined payment keeps the wallet money.** `S/Payment/CombinedPayment.php:56-76` debits wallet/gift before the redirect. `app/Models/Order.php:83-108` flips stale pending orders to FAILED on read with no refund. The refund (`CallbackController.php:398`) runs only if the callback URL is hit; no scheduled job does it.
4. **Observers depend on the session user.** `app/Observers/FrozenAssetsObserver.php:25` and `OrderObserver.php:17` call `auth()->user()->financials()`. A ticket purchase creates the organizer's frozen asset (`Competition.php:654-669`), so the `financials` row is attributed to the buyer, not the organizer (verified). If the gateway returns without the session cookie, this is a null call (`\Error`, not caught by `catch (\Exception)` at `CallbackController.php:86`). Whether IDPay's return carries the cookie is unverified; existing tests always call the callback with `actingAs`.
5. **CSRF-exempt money and state routes with cookie auth.** `app/Http/Middleware/VerifyCsrfToken.php:14-18` exempts `api/*` and `/t/*/action`; these include `/api/pay`, ticket purchase, chat send/delete, follow. `config/session.php:200` `same_site => null`, so protection depends on browser defaults.
6. **Withdrawal request has no row lock.** `PaymentsController.php:251-318`, `:380-410`: balance check, then `wallet -=` outside any `lockForUpdate`. Concurrent submits can spend twice. The coupon freeze (`S/Vip/DiscountCodeVIPService.php:92-110`) has the same pattern. Race not reproduced.
7. **No attempt limit on the payout OTP.** `PaymentsController.php:281-295` compares a 4-digit token; a wrong code is not counted and the route (`routes/dashboard.php:85`) has no throttle.
8. **Unguarded `GET /test`** (`routes/web.php:51`): public; calls `RankingService::applyMatch`, which writes `users.rank` for ids 101/202 (`S/RankingService.php:80-81`) and dumps internals.
9. **Coupon can be used twice.** `DiscountCodeVIPService::getValueOfDiscount` rejects only USED; the reservation call is commented out in `S/DiscountService.php` (`handeDiscountCodeCalculate`) and `reservedCode()` (:152) has no caller. Pending gateway orders can share one code.
10. **Hardcoded credentials in the repo** (values not reproduced): `config/app.php:116` (SMS API key); `C/Admin/SettingController.php:26` (gateway merchant id literal in defaults); `config/payment.php:59-60,115` (look like gateway credential fields; may be placeholders); `config/mail.php:49` (commented password, per data report); `resources/views/frontend/dashboard/layouts/master.blade.php:194` (TinyMCE CDN key).

### 4.2 Verified — medium / low

11. `app/Jobs/SendInactiveUserNotificationJob.php:38` filters to user id 10.
12. `app/Traits/NotifiableSmsTrait.php:55` falls back to a hardcoded phone number when the receiver has none.
13. SMS debit (`NotifiableSmsTrait.php:96-105`) has no lock and only checks `wallet > 0`. Because `users.wallet` is unsigned (`database/migrations/2021_05_22_074429_users.php:43`) and strict mode is off (data report), an overdraft would clamp to 0 rather than go negative.
14. `S/SMSService.php:74` `dd()` on OTP send failure.
15. `app/Console/Kernel.php:41` runs `migrate --force` every minute; `:43` sitemap with search-engine ping every minute; `:50` and `:64` `whereBetween` bounds are reversed and `orWhere` is ungrouped.
16. `app/Jobs/UpdateCompetitionStatusJob.php:36-52`: includes drafts/unapproved; `start_at` null becomes FINISHED.
17. Guest `POST /u/{username}/action` crashes: `ProfileController.php:119` calls `is_phone_active()` (`app/Helpers.php:484-486`) which reads `auth()->user()->…` on null.
18. `allow_to_create_tournaments()` (`app/Helpers.php:492-502`): `->value ?? 0 == 1` precedence, so any truthy option allows.
19. `GET /dashboard/tournament` (`routes/web.php:214`) has no auth and dereferences `auth()->user()`.
20. `MatchResponseService::rejectResult` (`S/Match/MatchResponseService.php:630-643`) has no lock/transaction, unlike confirm.
21. Tables `announcement` and `fake_matches` are never created by migrations (grep: the only mention is an ALTER guarded by `hasTable`), yet `Frontend/CompetitionController.php:227` queries `Announcement` on the tournament page and `Dashboard/CompetitionController.php:578` queries `FakeMatch`. A freshly migrated test database will fail on these pages.
22. `database/seeders/DatabaseSeeder.php:19-32` uses non-existent `Cat` and `Movie` models; `db:seed` fails.
23. `config/visits.php:14` names connection `laravel-visits`, which `config/database.php` does not define.
24. Missing public files referenced by views: `assets/js/persian-date.min.js`, `assets/img/icon-192.png`, `assets/css/styles.css` (existence checked).
25. State-changing GETs: block/unblock, tournament withdrawal, cancel withdraw OTP, admin tournament delete (`routes/admin.php:237`), blog comment delete (ownership is checked, `Comment.php:175-178`).
26. `AGENTS.md:5,33` says Laravel 8 / PHPUnit 9; `composer.json` requires Laravel ^13, PHP ^8.3, PHPUnit ^11.

### 4.3 Haiku claims that are wrong or overstated

- "`docs/automated-testing-plan.md` repeats the Laravel 8 note" — wrong. The doc states Laravel 13 / PHP ^8.3 / PHPUnit 11 and says the *repository notes* are outdated.
- "Site-commission refund not persisted" and "`dd()` in commission path" — both are in `decreaseSiteCommission`, which has no caller. The live path is `siteCommissionProcess`.
- "Social login methods are protected, likely 500" — unlikely: `Illuminate\Routing\Controller::callAction` calls `$this->{$method}` from a parent class, which PHP allows for protected child methods.
- "OAuth secrets are literal placeholders so OAuth is broken" — `AppServiceProvider::cacheOptions` overrides them from the `options` table at boot.
- "`removeBan` / coupon delete ownership unchecked" — both filter by owner (`UserBansController.php:32-37`, `DiscountCodeVIPService::deleteDiscountCode`). Ticket show/reply/delete and private/chat media also check ownership.
- "`complaint_categories` used by controllers" — no use found outside models.
- "Combined-payment refund is discarded, money at risk" — the rollback also discards the debit and the order, so balances stay consistent; the real gap is item 3.

### 4.4 Unverified (reported or suspected; needs a test or runtime)

- Failed-purchase `status=0` write lost by outer rollback; gateway HTTP call made while holding the user row lock (`S/Order/OrderService.php:45-94`, structure read, effect not run).
- `CallbackController::refundWalletUsed` has no lock; parallel callbacks might double-refund.
- Equal scores may store the string `host`/`guest` as `winner` (`CC/SetResultCompetitionCommand.php:216`).
- Wallet top-up with a site discount credits the pre-discount `real_amount` (`CallbackController.php:249-262`, `DiscountService::applyDiscount`); 100% codes credit money for free. Possibly intended — ask the owner.
- Creator wallet updates without locks in cancel/approval/award code; bracket re-creation not transactional; withdrawal redraws the whole bracket.
- OTP brute force on registration routes (no route throttle; service limits not read).
- `GET /api/{slug}` (api.php:85, loaded first) shadows GETs to single-segment `/api/*` web routes.
- Guest on `/admin/*` may get 500 instead of redirect (middleware order); guest on `/dashboard`, private broadcast channel.
- Case-sensitivity break of `Api\BlogController` on the host.
- Foreign keys silently missing on invites, financials, cards, identity, media.

---

## 5. Could tests touch a real database?

**Yes.** Verified:
- `phpunit.xml` sets no `DB_*` value (the SQLite lines are commented out).
- No `.env.testing`, no cached config; `.env` exists (not opened), so tests use whatever database it points to. `config/database.php` defaults to MySQL.
- 9 test files use `DatabaseTransactions` on that connection (8 Feature + `Unit/UserObserverTest`): they write rows and rely on rollback. None uses `RefreshDatabase`, so nothing wipes the DB today. Adding `RefreshDatabase` without first isolating the DB would destroy data.
- `ExampleTest`, `RouteTest` boot the app, and `AppServiceProvider` reads the DB at boot.
- `MatchDeadlineTest` runs `MatchDeadlineService::run()` (line 358) with the clock at 2030, which processes every overdue match in that database (inside the transaction), taking row locks on real rows.
- `CommentReportMigrationTest.php:22` switches the default connection to in-memory SQLite and never restores it, so results depend on test order.

External side effects: `AccountSecurityTest`, `AuthenticationHardeningTest`, `PublicContentVisibilityTest` and some Unit tests do not call `Notification::fake()` globally. The SMS key is hardcoded and SMTP config comes from the DB, so a real send is possible if a covered path notifies (not traced). Test runs should block outbound HTTP.

Required before any whole-project run: a dedicated DB forced in `phpunit.xml`/`.env.testing`, a bootstrap guard that aborts unless the database name is a test name, fakes for SMS/mail/gateway/push, migrations for `announcement` and `fake_matches`, and a seed for `options` (boot reads ~25 keys), `countries`, `games`, `chart_data`.

---

## Appendix A. Route to feature mapping (320 of 320 parsed routes, 0 unmapped)

- **ACC-01** (12): GET /profile-wizard (web.php:206); POST /profile-wizard/username (web.php:207); POST /profile-wizard/name (web.php:208); POST /profile-wizard/avatar (web.php:209); POST /profile-wizard/complete (web.php:210); POST /profile-wizard/skip (web.php:211); GET /profile-wizard/username/check (web.php:212); GET /onboarding (web.php:361); GET /onboarding/games (web.php:362); POST /onboarding/games (web.php:363); GET /onboarding/players (web.php:364); GET /onboarding/done (web.php:365)
- **ACC-02** (9): PATCH /dashboard/status (dashboard.php:28); GET /dashboard/settings (dashboard.php:91); ANY /dashboard/settings/games (dashboard.php:92); POST /dashboard/settings/update (dashboard.php:93); POST /dashboard/settings/updateUsernameGames (dashboard.php:94); POST /dashboard/settings/update-password (dashboard.php:96); POST /dashboard/settings/verify-data (dashboard.php:97); GET /dashboard/settings/set-token/{type} (dashboard.php:98); POST /dashboard/settings/verify-token (dashboard.php:99)
- **ACC-03** (3): GET /identity-media/{identity}/{variant} (web.php:504); GET /private/{user_id}/{file_name} (web.php:507); POST /dashboard/settings/identify (dashboard.php:95)
- **ACC-04** (1): POST /dashboard/settings/deactivateAccount (dashboard.php:100)
- **ADM-01** (10): GET /admin (admin.php:33); POST /admin/optimize (admin.php:35); POST /admin/icons (admin.php:36); GET /admin/visits (admin.php:38); GET /admin/home (admin.php:43); GET /admin/notifications (admin.php:88); POST /admin/notifications/add (admin.php:91); GET /admin/notifications/read-all (admin.php:93); GET /admin/notifications/add (admin.php:96); POST /admin/notifications/read (admin.php:97)
- **ADM-02** (5): GET /admin/users (admin.php:144); POST /admin/users/{id}/delete (admin.php:147); GET /admin/users/{id}/edit (admin.php:150); POST /admin/users/add (admin.php:153); POST /admin/users/{id}/edit (admin.php:156)
- **ADM-03** (6): GET /admin/groups (admin.php:297); POST /admin/groups/categories (admin.php:299); GET /admin/groups/permissions/{roleId} (admin.php:302); GET /admin/groups/adduser/{roleId} (admin.php:305); POST /admin/groups/syncPermissionsToRole (admin.php:312); POST /admin/groups/syncUserToRole (admin.php:316)
- **ADM-04** (2): GET /admin/checkouts (admin.php:79); POST /admin/checkouts/action (admin.php:83)
- **ADM-05** (10): GET /admin/plans (admin.php:116); POST /admin/plans/store (admin.php:119); DELETE /admin/plans/destroy/{id} (admin.php:121); GET /admin/plans/edit/{plan} (admin.php:123); PATCH /admin/plans/update/{plan} (admin.php:127); GET /admin/discount (admin.php:132); POST /admin/discount/store (admin.php:134); DELETE /admin/discount/destroy/{id} (admin.php:136); GET /admin/discount/edit/{plan} (admin.php:138); PATCH /admin/discount/update/{plan} (admin.php:141)
- **ADM-06** (4): GET /admin/financial (admin.php:47); GET /admin/frozenAssets (admin.php:51); GET /admin/wallTransactions (admin.php:55); GET /admin/income (admin.php:60)
- **ADM-07** (1): GET /admin/identify (admin.php:101)
- **ADM-08** (5): GET /admin/tournaments (admin.php:225); POST /admin/tournaments/{id}/slider (admin.php:228); GET /admin/tournaments/{id}/review (admin.php:231); POST /admin/tournaments/{id}/approval (admin.php:234); GET /admin/tournaments/{id} (admin.php:237)
- **ADM-09** (9): GET /admin/badwords (admin.php:66); POST /admin/badwords (admin.php:70); POST /admin/badwords/destroy/{badWord} (admin.php:74); GET /admin/comments (admin.php:105); POST /admin/comments/action (admin.php:108); GET /admin/comments/reports (admin.php:111); GET /admin/reports (admin.php:203); GET /admin/reports/{id} (admin.php:205); PATCH /admin/reports/{id} (admin.php:207)
- **ADM-10** (11): GET /admin/tickets (admin.php:250); POST /admin/tickets (admin.php:254); POST /admin/tickets/messages (admin.php:255); POST /admin/tickets/sendMessage (admin.php:256); POST /admin/tickets/deleteMessage (admin.php:259); POST /admin/tickets/editMessage (admin.php:260); POST /admin/tickets/createTicket (admin.php:261); POST /admin/tickets/setStatus (admin.php:265); GET /admin/tickets/categories (admin.php:268); POST /admin/tickets/categories (admin.php:271); GET /admin/tickets/{id} (admin.php:274)
- **ADM-11** (22): POST /admin/blog/add (admin.php:180); POST /admin/blog/post/{id}/edit (admin.php:181); GET /admin/blog (admin.php:184); GET /admin/blog/add (admin.php:186); GET /admin/blog/post/{id}/edit (admin.php:188); GET /admin/blog/categories (admin.php:191); POST /admin/blog/categories (admin.php:194); GET /admin/tags/load (admin.php:198); POST /admin/tags/tags (admin.php:199); GET /admin/tags (admin.php:200); POST /admin/pages/add (admin.php:212); POST /admin/pages/{id}/edit (admin.php:213); GET /admin/pages (admin.php:216); GET /admin/pages/add (admin.php:218); GET /admin/pages/{id}/edit (admin.php:220); GET /admin/faq/questions (admin.php:280); POST /admin/faq/questions (admin.php:283); GET /admin/faq/categories (admin.php:286); POST /admin/faq/categories (admin.php:289); GET /admin/rules (admin.php:325); POST /admin/rules (admin.php:328); POST /admin/media/uploadImages (admin.php:359)
- **ADM-12** (11): POST /admin/games/add (admin.php:160); POST /admin/games/{id}/edit (admin.php:161); GET /admin/games (admin.php:164); GET /admin/games/add (admin.php:166); GET /admin/games/{id}/edit (admin.php:168); GET /admin/games/categories (admin.php:170); POST /admin/games/categories (admin.php:172); GET /admin/games/consoles (admin.php:174); POST /admin/games/consoles (admin.php:176); GET /admin/locations (admin.php:333); POST /admin/locations (admin.php:336)
- **ADM-13** (6): GET /admin/nav-menus (admin.php:242); POST /admin/nav-menus (admin.php:244); GET /admin/settings (admin.php:341); POST /admin/settings (admin.php:344); GET /admin/theme-options (admin.php:350); POST /admin/theme-options (admin.php:353)
- **API-01** (5): POST /api/register (api.php:36); POST /api/register/verify (api.php:37); POST /api/login (api.php:41); POST /api/logout (api.php:42); GET /api/user (api.php:45)
- **API-02** (7): ANY /api/countries (api.php:47); ANY /api/provinces (api.php:48); ANY /api/cities (api.php:49); GET /api/users/search (api.php:52); ANY /api/games (api.php:57); ANY /api/games/{game_id} (api.php:58); ANY /api/games/{game_id}/categories (api.php:59)
- **API-04** (3): GET /api/dashboard/settings (api.php:63); GET /api/competitions (api.php:67); GET /api/competitions/{slug} (api.php:68)
- **AUTH-01** (5): GET /refresh-captcha (web.php:42); GET /dev-login/{id} (web.php:45); GET /login/confirm (web.php:487); POST /login/confirm (web.php:489); GET /dashboard/logout (dashboard.php:189)
- **AUTH-02** (6): GET /VerifyToken (web.php:175); POST /ConfirmToken (web.php:179); POST /WithToken (web.php:183); GET /WithToken (web.php:184); GET /SendToken (web.php:189); POST /SendToken (web.php:192)
- **AUTH-04** (6): ANY /login/google (web.php:491); ANY /login/google/callback (web.php:492); ANY /login/facebook (web.php:494); ANY /login/facebook/callback (web.php:495); ANY /login/discord (web.php:497); ANY /login/discord/callback (web.php:498)
- **CNT-01** (6): GET /api/blog (api.php:78); GET /api/blog/{slug} (api.php:81); GET /blog (web.php:470); GET /blog/videos (web.php:471); GET /blog/{slug} (web.php:476); GET /blog/category/{slug} (web.php:477)
- **CNT-02** (7): POST /api/blog/{slug}/comments (api.php:71); ANY /api/blog/{slug}/report (api.php:72); DELETE /api/blog/delete/{commentId} (api.php:73); GET /api/blog/{slug}/comments (api.php:79); GET /blog/{slug}/comments (web.php:472); GET /blog/delete/{commentId} (web.php:473); POST /blog/{slug}/comments (web.php:475)
- **CNT-03** (6): GET /faq/category/{slug} (web.php:371); GET /faq (web.php:372); POST /faq (web.php:373); GET /faq/create (web.php:374); POST /faq/create (web.php:375); GET /faq/{slug} (web.php:376)
- **CNT-04** (3): GET /rules (web.php:381); POST /rules (web.php:382); GET /rules/{slug} (web.php:383)
- **COM-01** (2): GET /u/{username} (web.php:460); GET /@{username} (web.php:567)
- **COM-02** (2): POST /u/{id}/action (web.php:461); POST /api/repost (web.php:543)
- **COM-03** (5): ANY /api/save (web.php:534); ANY /api/vote (web.php:535); ANY /api/rate (web.php:536); ANY /api/toggleLike (web.php:539); ANY /api/toggleDislike (web.php:540)
- **COM-04** (4): ANY /api/toggleFollow (web.php:541); ANY /api/unfollow (web.php:542); POST /dashboard/notifications/followRequestResponse (dashboard.php:43); POST /dashboard/followings/remove-follower (dashboard.php:60)
- **COM-05** (3): GET /u/block/{user} (web.php:463); GET /u/unblock/{user} (web.php:464); GET /dashboard/block/list (dashboard.php:29)
- **COM-06** (9): GET /chat-media/{message}/{variant} (web.php:508); GET /chats (web.php:509); ANY /api/chat/list (web.php:547); ANY /api/chat/sendMessage (web.php:548); ANY /api/chat/fetchMessages (web.php:549); ANY /api/chat/deleteMessage (web.php:550); ANY /api/chat/seenMessage (web.php:551); ANY /api/chat/archive (web.php:552); ANY /api/chat/create/{id} (web.php:553)
- **COM-07** (1): ANY /api/reportcomment (web.php:524)
- **DASH-01** (4): GET /dashboard (web.php:204); GET /dashboard/tournament (web.php:214); GET /dashboard/tweets/{id} (web.php:254); GET /dashboard/suggested-users (web.php:255)
- **DASH-02** (2): GET /dashboard/awards (dashboard.php:32); GET /dashboard/awards/ajax (dashboard.php:33)
- **DASH-03** (7): GET /dashboard/followings (dashboard.php:58); GET /dashboard/followings/ajax (dashboard.php:59); GET /dashboard/tournaments/followings (dashboard.php:165); GET /dashboard/tournaments/followings/blogs (dashboard.php:166); GET /dashboard/tournaments/followings/ajax (dashboard.php:167); GET /dashboard/tournaments/followings/ajax/blogs (dashboard.php:168); GET /dashboard/tournaments/followings/ajax/posts (dashboard.php:169)
- **DASH-04** (2): GET /dashboard/head-to-head/players (dashboard.php:23); GET /dashboard/head-to-head (dashboard.php:24)
- **DASH-05** (4): GET /dashboard/tournaments (dashboard.php:154); GET /dashboard/tournaments/ajax (dashboard.php:159); GET /dashboard/tournaments/plays (dashboard.php:161); GET /dashboard/tournaments/plays/ajax (dashboard.php:162)
- **JOB/INF (debug route, defect 8)** (1): GET /test (web.php:51)
- **MAT-01** (4): GET /dashboard/matches (dashboard.php:107); GET /dashboard/matches/ajax (dashboard.php:110); GET /dashboard/matches/pending-time-offer (dashboard.php:111); POST /dashboard/matches/respond (dashboard.php:112)
- **MAT-02** (1): POST /dashboard/matches/{competition_id} (dashboard.php:113)
- **MAT-04** (4): GET /dashboard/complaint (dashboard.php:129); GET /dashboard/complaint/ajax (dashboard.php:131); GET /dashboard/complaint/{complaint_id} (dashboard.php:132); POST /dashboard/complaint/{complaint_id} (dashboard.php:134)
- **NOT-01** (5): GET /dashboard/notifications (dashboard.php:37); GET|POST /dashboard/notifications/readAll (dashboard.php:38); GET /dashboard/notifications/ajax (dashboard.php:39); GET /dashboard/notifications/menu (dashboard.php:40); PATCH /dashboard/notifications/mark (dashboard.php:42)
- **NOT-03** (2): POST /dashboard/push/subscribe (dashboard.php:48); POST /dashboard/push/unsubscribe (dashboard.php:49)
- **PAY-01** (1): ANY /api/pay (web.php:516)
- **PAY-03** (1): ANY /callback/{payment_id} (web.php:482)
- **PAY-05** (1): ANY /api/pay/{order_id}/complete (web.php:519)
- **PAY-06** (1): GET /dashboard/wallet (dashboard.php:51)
- **PAY-07** (1): GET /dashboard/pro (dashboard.php:186)
- **PAY-08** (4): GET /dashboard/checkout/request/{user} (dashboard.php:26); POST /dashboard/payments/check (dashboard.php:83); POST /dashboard/payments/checkopt (dashboard.php:85); GET /dashboard/payments/cancelWithdraws (dashboard.php:86)
- **PAY-09** (1): POST /dashboard/payments/checkAddGift (dashboard.php:84)
- **PAY-10** (4): GET /dashboard/payments (dashboard.php:74); GET /dashboard/payments/walletTransactions (dashboard.php:75); GET /dashboard/payments/checkouts (dashboard.php:77); GET /dashboard/payments/ajax (dashboard.php:80)
- **PAY-11** (5): GET /dashboard/competitionCoupon (dashboard.php:139); GET /dashboard/competitionCoupon/add (dashboard.php:140); POST /dashboard/competitionCoupon/add (dashboard.php:141); GET /dashboard/competitionCoupon/ajax (dashboard.php:142); GET /dashboard/competitionCoupon/{id} (dashboard.php:143)
- **PAY-12** (2): GET /dashboard/checkoff (dashboard.php:53); GET /dashboard/remove-off (dashboard.php:55)
- **PUB-01** (2): GET /api (api.php:20); GET / (web.php:202)
- **PUB-02** (6): GET /api/tournaments (api.php:22); GET /api/tournaments/search (api.php:23); GET /api/tournaments/{slug} (api.php:24); POST /api/tournaments/{id}/action (api.php:25); GET /tournaments (web.php:389); POST /tournaments (web.php:390)
- **PUB-03** (4): GET /t/AT{id} (web.php:408); GET /t/AT{id}/iframe (web.php:418); GET /t/at{id} (web.php:426); GET /t/{slug} (web.php:431)
- **PUB-04** (2): GET /g/{slug} (web.php:438); GET /g/{slug}/players (web.php:439)
- **PUB-05** (2): GET /rankings (web.php:395); POST /rankings (web.php:396)
- **PUB-06** (3): GET|HEAD /moderators (web.php:198); GET /moderators (web.php:400); POST /moderators (web.php:401)
- **PUB-07** (4): GET /user-suggestions (web.php:196); GET /search (web.php:443); GET /search/{slug} (web.php:448); GET /tag/{slug} (web.php:453)
- **PUB-08** (5): GET /api/{slug} (api.php:85); GET /about-us (web.php:564); GET /contact-us (web.php:565); GET /tariffs (web.php:566); GET /{slug} (web.php:569)
- **PUB-09** (1): GET /r/{code} (web.php:571)
- **SUP-01** (7): GET /dashboard/tickets (dashboard.php:119); GET /dashboard/tickets/ajax (dashboard.php:120); GET /dashboard/tickets/create (dashboard.php:121); POST /dashboard/tickets/store (dashboard.php:122); GET /dashboard/tickets/{ticket_id} (dashboard.php:123); DELETE /dashboard/tickets/{ticket_id} (dashboard.php:124); POST /dashboard/tickets/{ticket_id} (dashboard.php:125)
- **TRN-01** (7): GET /dashboard/tournaments/create (dashboard.php:171); GET /dashboard/tournaments/create/{type} (dashboard.php:172); GET /dashboard/tournaments/ajaxForm (dashboard.php:173); POST /dashboard/tournaments/store (dashboard.php:175); POST /dashboard/tournaments/terms (dashboard.php:177); GET /dashboard/tournaments/AT{id} (dashboard.php:179); POST /dashboard/tournaments/AT{id} (dashboard.php:182)
- **TRN-02** (1): POST /dashboard/tournaments/prepay (dashboard.php:174)
- **TRN-04** (2): POST /t/AT{id}/action (web.php:421); POST /t/AT{id}/platform-id-check (web.php:422)
- **TRN-04 (broken)** (1): GET /tournament/{unique_id}/participate (web.php:559)
- **TRN-05** (1): GET /dashboard/tournaments/cansel/{id} (dashboard.php:155)
- **TRN-07** (1): POST /dashboard/notifications/inviteResponse (dashboard.php:44)
- **TRN-08** (3): GET /dashboard/ban-users (dashboard.php:65); GET /dashboard/ban-users/delete/{id} (dashboard.php:66); GET /dashboard/ban-users/ajax (dashboard.php:67)
- **TRN-09** (1): POST /dashboard/notifications/adminInviteResponse (dashboard.php:45)
- **TRN-13** (1): POST /dashboard/tournaments/announcement (dashboard.php:176)
- **TRN-14** (2): GET /api/competition-rating/pending (web.php:537); POST /api/competition-rating (web.php:538)
