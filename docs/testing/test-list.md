# Test list

Generated from the full run of 2026-12-11 (`build/impact/20261211-000308`).
Total: 371 tests.


## PHP tests (Unit, Feature, Surface, Characterization): 236

### tests/Characterization/LedgerScenarioTest.php (23)

- organizer publishes a paid tournament from the wallet
- organizer without money prepays a tournament through the gateway
- ticket paid from the wallet
- ticket paid through the gateway and the callback replayed
- ticket declined by the bank
- combined payment confirmed
- combined payment declined returns the wallet part once
- gift wallet is spent up to the weekly cap
- abandoned combined payment goes stale
- withdrawal long before the start is refunded
- withdrawal inside the no refund window
- withdrawal more than 48 hours after the start
- organizer cancels an offline tournament with three paid entrants
- admin rejects a pending tournament and everything returns to the organizer
- finishing with vacant prizes then running the return command twice
- wallet top up with cashback
- wallet top up with a site discount code
- pro subscription bought through the gateway
- payout requested and approved
- payout requested and rejected
- gift money transfer
- coupons created one used one deleted
- sms notification is charged to the organizer

### tests/Characterization/TournamentEngineTest.php (21)

- elimination draw places every entrant once with data set #0
- elimination draw places every entrant once with data set #1
- elimination draw places every entrant once with data set #2
- elimination draw places every entrant once with data set #3
- elimination draw places every entrant once with data set #4
- elimination draw places every entrant once with data set #5
- league draw is a complete double round robin with data set #0
- league draw is a complete double round robin with data set #1
- league draw is a complete double round robin with data set #2
- league draw is a complete double round robin with data set #3
- league draw is a complete double round robin with data set #4
- league draw is a complete double round robin with data set #5
- group draw puts every entrant in one group with data set #0
- group draw puts every entrant in one group with data set #1
- group draw puts every entrant in one group with data set #2
- group draw puts every entrant in one group with data set #3
- group draw puts every entrant in one group with data set #4
- group draw puts every entrant in one group with data set #5
- propose confirm reject and organizer override
- status job over a grid of states
- auto confirm command with and without dry run

### tests/Characterization/UpgradeSensitiveHelpersTest.php (6)

- jalali formatting and parsing
- money helpers
- time windows computed with carbon
- who may create tournaments
- html purifier on hostile input
- shape of uploaded media and cropped images

### tests/Feature/AccountDeactivationTest.php (10)

- deactivating logs the user out
- deleting logs the user out
- password login reactivates a deactivated account
- registering again after deactivation creates a new account
- registering again after deletion creates a new account
- registering with an active account signs into it
- a restricted account cannot be replaced by registering again
- forgot password keeps the deactivated account
- a deleted restricted account is not signed into or replaced
- login page shows the deactivation message

### tests/Feature/AccountSecurityTest.php (5)

- guest accounts receive distinct random passwords
- jwt profile only contains allowed fields and blocking revokes access
- missing permission denies admin route
- identity document is moved and only served to authorized users
- profile wizard marks the chosen password as set

### tests/Feature/AuthenticationHardeningTest.php (5)

- operations are not registered as web routes
- registration verifies session once and returns a jwt
- otp verification has a rate limit
- inactive restrictions do not block the account
- redirect only accepts local destinations

### tests/Feature/CommentReportMigrationTest.php (2)

- it backfills legacy comment reports and preserves existing associations
- fresh migrations support reports without a legacy comment id

### tests/Feature/CompetitionAdminTest.php (20)

- a stranger cannot run any manage action
- owner invites an admin and the user is notified
- full access is stored alone
- invite validation
- at most three admins and cancelling frees a slot
- a cancelled invite can be sent again
- a pending admin has no access until accepting
- reject and responding twice
- only the invited user can respond
- an admin only gets the permissions they were given
- draw controls require the draw permission
- the manage page opens for admins but not strangers
- owner sees admin section and modal
- non pro owner sees the locked feature but cannot invite an admin
- owner can add an admin after the competition has ended
- a full access admin manages other admins but not themselves
- competitions list includes competitions the user administers
- limited settings only change permitted fields
- limited settings without a matching permission are rejected
- limited settings on a visible competition wait for site approval

### tests/Feature/ExampleTest.php (1)

- example

### tests/Feature/FreshSchemaTest.php (1)

- a fresh migrate creates the tables and columns the code uses

### tests/Feature/GiftTransferAmountTest.php (4)

- the gift form refuses the amount with data set "negative"
- the gift form refuses the amount with data set "zero"
- confirming a session that carries the amount moves nothing with data set "negative"
- confirming a session that carries the amount moves nothing with data set "zero"

### tests/Feature/MatchDeadlineTest.php (20)

- an unanswered result is confirmed when the stage ends
- running again does not apply the rank twice
- a rejected result is left to the complaint
- a result sent after the deadline waits for the opponent
- the organizer is asked for a result nobody submitted
- only admins with the permission get the popups
- the organizer can record an overdue result without a match time
- a one sided time is confirmed an hour before the end
- two different proposals go to the organizer
- no proposal goes to the organizer in the last hour
- a proposal made in the last hour or for after the end is not confirmed
- dry run changes nothing
- offline and cancelled competitions are left alone
- each elimination step has its own deadline
- setting a league week deadline does not schedule its matches
- a group competition in its knockout phase stores the deadline per step
- only the organizer may schedule past the deadline
- the next league week is not asked about before the current one is over
- an expired league week does not hold back the next one
- the next group match waits for the scheduled one to have a result

### tests/Feature/PublicContentVisibilityTest.php (4)

- public test upload route is removed
- pending wall posts and private walls require access
- private competition hides details and iframe from uninvited visitor
- unpublished blog posts are hidden from search and slider

### tests/Feature/RouteTest.php (1)

- dashboard redirects guests to login

### tests/Feature/TicketPaymentSecurityTest.php (13)

- the client cannot choose the ticket price
- a zero amount does not register a user without money
- injected wallet and retry fields are ignored
- a closed competition cannot be bought
- cancelling refunds confirmed orders only and only once
- money confirmed by the bank is kept when the purchase fails
- a confirmed gateway payment registers once
- a non user participant never resolves to a user with the same id
- a serialized user has no password
- the registration form buys a ticket and withdrawing returns the money
- a combined payment sends only what the wallets do not cover to the gateway
- gift money over the weekly cap does not count as wallet balance
- a gift balance below the weekly cap is spent too

### tests/Feature/TweetCommentViewTest.php (1)

- deep replies render with unique reply targets and escaped text

### tests/Feature/UnawardedPrizeTest.php (3)

- finishing returns the vacant prize to the organizer
- the command settles old competitions once and only with apply
- nothing moves when every rank has a participant or ranks are missing

### tests/Surface/ApiContractTest.php (4)

- every api route has a contract
- api response shapes match the snapshot with data set "public"
- api response shapes match the snapshot with data set "jwt"
- api response shapes match the snapshot with data set "session"

### tests/Surface/FeatureMapTest.php (3)

- every route has a feature id
- every view has a feature id
- every feature id exists in the catalog

### tests/Surface/MailAndBroadcastContractTest.php (2)

- mail views match the snapshot
- broadcast events and channels match the snapshot

### tests/Surface/NotificationContractTest.php (53)

- every notification class has a contract
- notification output matches the snapshot with data set "Admin\Identify"
- notification output matches the snapshot with data set "Admin\IdentifyRequestAcceptedNotification"
- notification output matches the snapshot with data set "Admin\Notice"
- notification output matches the snapshot with data set "Admin\WithdrawRequest"
- notification output matches the snapshot with data set "BlogCommentInteraction"
- notification output matches the snapshot with data set "EndCompetition"
- notification output matches the snapshot with data set "InactiveUserNotification"
- notification output matches the snapshot with data set "InvitedNotifications"
- notification output matches the snapshot with data set "Match\DeadLineOfMatchesSet"
- notification output matches the snapshot with data set "Match\MatchResultAnswered"
- notification output matches the snapshot with data set "Match\MatchResultProposed"
- notification output matches the snapshot with data set "Match\MatchTimeSet"
- notification output matches the snapshot with data set "Match\SetMatchStartTimeByOwnerNotification"
- notification output matches the snapshot with data set "Match\SetResultCompetitionNotification"
- notification output matches the snapshot with data set "NewAnnouncement"
- notification output matches the snapshot with data set "NewTweetProfile"
- notification output matches the snapshot with data set "NewTweetProfileFlowers"
- notification output matches the snapshot with data set "Payments"
- notification output matches the snapshot with data set "Restricted"
- notification output matches the snapshot with data set "SendToAll"
- notification output matches the snapshot with data set "SetMatchStartTimeByCompetitor"
- notification output matches the snapshot with data set "StartCompetition"
- notification output matches the snapshot with data set "TweetReply"
- notification output matches the snapshot with data set "UnRestricted"
- notification output matches the snapshot with data set "User\AuthNotifications"
- notification output matches the snapshot with data set "User\AwardsNotifications"
- notification output matches the snapshot with data set "User\FAQChangedNotification"
- notification output matches the snapshot with data set "User\FollowNotifications"
- notification output matches the snapshot with data set "User\FollowRequestNotification"
- notification output matches the snapshot with data set "User\LikeDislikeNotifications"
- notification output matches the snapshot with data set "User\LoseTheMatchNotifications"
- notification output matches the snapshot with data set "User\TicketChangedNotification"
- notification output matches the snapshot with data set "User\UserIdentifiedNotification"
- notification output matches the snapshot with data set "User\UserSettingsChangedNotification"
- notification output matches the snapshot with data set "UserHashtag"
- notification output matches the snapshot with data set "WithdrawFailed"
- notification output matches the snapshot with data set "WithdrawSuccess"
- notification output matches the snapshot with data set "competition\CapacityPercentageCompetitionNotification"
- notification output matches the snapshot with data set "competition\CompetitionAdminInvitedNotification"
- notification output matches the snapshot with data set "competition\CompetitionAdminRespondedNotification"
- notification output matches the snapshot with data set "competition\CompetitionAnnouncements"
- notification output matches the snapshot with data set "competition\CompetitionApprovalNotification"
- notification output matches the snapshot with data set "competition\CompetitionCancelledOrganizerNotification"
- notification output matches the snapshot with data set "competition\CompetitionChangedNotification"
- notification output matches the snapshot with data set "competition\CompetitionLog"
- notification output matches the snapshot with data set "competition\CompetitionReport"
- notification output matches the snapshot with data set "competition\CreateCompetition"
- notification output matches the snapshot with data set "competition\RegisteredCompetitionNotification"
- notification output matches the snapshot with data set "competition\WithdrawCompetitionNotification"
- notification output matches the snapshot with data set "ticket\MessageAddedNotification"
- notification output matches the snapshot with data set "ticket\TicketSavedAnnouncement"
- sms delivery and wallet debit match the snapshot

### tests/Surface/RouteMatrixTest.php (2)

- get routes for every role
- write routes as a guest with an empty body

### tests/Surface/SchemaSnapshotTest.php (1)

- database schema matches the snapshot

### tests/Surface/StaticSurfaceTest.php (8)

- routes match the snapshot
- schedule matches the snapshot
- events listeners and observers match the snapshot
- morph map matches the snapshot
- config shape matches the snapshot
- container bindings match the snapshot
- locked package versions match the snapshot
- environment summary matches the snapshot

### tests/Unit/CompetitionLogLinkNormalizerTest.php (2)

- it converts stored tournament and user links to relative urls
- it leaves external and already relative links unchanged

### tests/Unit/CompetitionRevisionDisplayTest.php (1)

- review values ignore empty list entries and platform order

### tests/Unit/EliminationFinalMatchTest.php (6)

- identifies unmarked legacy final after third place match
- identifies final and legacy two player draws with data set "marked final"
- identifies final and legacy two player draws with data set "legacy two-player final"
- identifies final and legacy two player draws with data set "first round of larger bracket"
- identifies final and legacy two player draws with data set "bye"
- identifies final and legacy two player draws with data set "later unmarked match"

### tests/Unit/HandleCompetitionUpdateNotificationTest.php (2)

- notifies participants and followers and logs a reschedule
- notifies participants and followers and logs a cancellation

### tests/Unit/HeadToHeadResultsTest.php (1)

- pair records combine entries across competitions and only recent form is limited

### tests/Unit/IdpayCompatibilityTest.php (3)

- SandboxPurchaseAndVerificationPreserveTheIdpayContract
- UnsuccessfulVerificationThrows with data set "cancelled or not paid"
- UnsuccessfulVerificationThrows with data set "provider returned an error"

### tests/Unit/InviteRegisteredUserStrategyTest.php (1)

- mail transport failure preserves successful invitation result

### tests/Unit/ReopenAutoByesTest.php (2)

- reopening a bye only clears its automatic start time with data set #0
- reopening a bye only clears its automatic start time with data set #1

### tests/Unit/TournamentWithdrawalDrawTest.php (3)

- withdrawal does not draw an undrawn competition with data set #0
- withdrawal does not draw an undrawn competition with data set #1
- withdrawal does not draw an undrawn competition with data set #2

### tests/Unit/UserObserverTest.php (2)

- UserUpdateTriggersNotificationForPhoneAndPasswordMock
- UserUpdateTriggersNotificationForPhoneAndPasswordNotif

## Known bugs (expected to fail until fixed): 38

### tests/KnownBugs/ApplicationKnownBugsTest.php (29)

- kb03 a guest request to test changes no ranks
- kb06 a payment without a csrf token is refused
- kb10 the sms key comes only from the environment
- kb12 the scheduler does not run migrations
- kb13 the status job leaves drafts alone
- kb14 a guest profile action does not crash
- kb15 a guest on dashboard tournament is sent to login
- kb16 rejecting a result locks the proposal
- kb18 an unverified user may not create tournaments unless the option is one
- kb19 the route points to a method that exists with data set "tournament participate"
- kb19 the route points to a method that exists with data set "tournament terms"
- kb19 the route points to a method that exists with data set "api tournament show"
- kb19 the route points to a method that exists with data set "api tournament action"
- kb19 the route points to a method that exists with data set "chat archive"
- kb20 a state change is not reachable by get with data set "block.user"
- kb20 a state change is not reachable by get with data set "unblock.user"
- kb20 a state change is not reachable by get with data set "dashboard.competitions.cansel"
- kb20 a state change is not reachable by get with data set "dashboard.payments.cancelWithdraws"
- kb20 a state change is not reachable by get with data set "admin.competitions.delete"
- kb20 a state change is not reachable by get with data set "blog.single.comment.delete"
- kb21 every inactive user with unread notifications is reminded
- kb22 a receiver without a phone gets no fallback number
- kb23 a failed otp send does not dump and die
- kb24 the database seeder only uses classes that exist
- kb25 the visits connection is defined
- kb26 an asset referenced by a view exists with data set "persian-date"
- kb26 an asset referenced by a view exists with data set "icon-192"
- kb26 an asset referenced by a view exists with data set "styles.css"
- kb27 the checkouts relation resolves

### tests/KnownBugs/MoneyKnownBugsTest.php (9)

- kb02 withdrawing after the start gives no refund
- kb04 an abandoned combined payment returns the wallet part
- kb05 the held entrance money is recorded for the organizer
- kb05 a bank callback without a session still registers the buyer
- kb07 two simultaneous coupon requests cannot spend the same balance
- kb07 two simultaneous payout confirmations cannot spend the same balance
- kb08 the payout code stops working after repeated wrong guesses
- kb09 a coupon held by a pending order cannot be used again
- kb17 no sms is sent when the wallet does not cover it

## Browser tests: 97

### auth.setup.ts (6)

- @AUTH-01 login as member
- @AUTH-01 login as verified
- @AUTH-01 login as organizer
- @AUTH-01 login as delegate
- @AUTH-01 login as staff
- @AUTH-01 login as god

### crawl.spec.ts (1)

- @INF-07 console and network crawl

### journeys/approval.spec.ts (1)

- @TRN-03 @ADM-08 admin approves a pending tournament and a guest can see it

### journeys/delegate.spec.ts (1)

- @TRN-09 delegate manages only the assigned tournament and loses access when removed

### journeys/match-time.spec.ts (1)

- @MAT-01 @MAT-02 one player proposes a match time and the opponent accepts it

### journeys/paid-entry.spec.ts (2)

- paid tournament › @TRN-04 @PAY-02 member buys a ticket from the wallet and it survives a reload
- paid tournament › @TRN-06 @PAY-02 organizer cancels and the entry fee is refunded

### journeys/roles.spec.ts (4)

- @ADM-03 @AUTH-05 giving a staff member a role opens exactly the allowed admin pages
- @AUTH-05 a member cannot open the admin panel
- @AUTH-05 a guest is sent to the login page
- @AUTH-05 a fully blocked account cannot stay logged in

### journeys/ticket.spec.ts (1)

- @SUP-01 member opens a ticket with an attachment and a stranger cannot read it

### visual.spec.ts (80)

- @PUB-01 visual home desktop
- @PUB-02 visual tournaments desktop
- @PUB-03 visual tournament-open desktop
- @PUB-03 @TRN-04 visual tournament-paid-member desktop
- @PUB-03 @TRN-10 visual tournament-elimination desktop
- @PUB-03 @TRN-10 visual tournament-league desktop
- @PUB-03 @TRN-10 visual tournament-group desktop
- @PUB-03 @TRN-11 visual tournament-finished desktop
- @PUB-03 @TRN-06 visual tournament-canceled desktop
- @PUB-04 visual game desktop
- @PUB-05 visual rankings desktop
- @COM-01 visual profile desktop
- @CNT-01 visual blog desktop
- @CNT-01 visual blog-single desktop
- @CNT-03 visual faq desktop
- @CNT-04 visual rules desktop
- @PUB-08 @PAY-07 visual tariffs desktop
- @AUTH-01 visual login desktop
- @AUTH-02 visual register desktop
- @ACC-01 visual onboarding-games desktop
- @DASH-01 visual dashboard desktop
- @PAY-06 visual wallet desktop
- @PAY-10 visual payments desktop
- @MAT-01 visual my-matches desktop
- @SUP-01 visual tickets desktop
- @SUP-01 visual ticket-single desktop
- @COM-06 visual chats desktop
- @NOT-01 visual notifications desktop
- @ACC-02 visual settings desktop
- @DASH-05 visual my-tournaments desktop
- @TRN-01 visual create-tournament desktop
- @TRN-01 @TRN-13 visual manage-tournament-open desktop
- @TRN-11 @MAT-03 visual manage-tournament-elimination desktop
- @ADM-01 visual admin-dashboard desktop
- @ADM-02 visual admin-users desktop
- @ADM-02 visual admin-user-edit desktop
- @ADM-13 visual admin-settings desktop
- @ADM-08 visual admin-tournaments desktop
- @ADM-08 @TRN-03 visual admin-review desktop
- @ADM-10 visual admin-tickets desktop
- @PUB-01 visual home mobile
- @PUB-02 visual tournaments mobile
- @PUB-03 visual tournament-open mobile
- @PUB-03 @TRN-04 visual tournament-paid-member mobile
- @PUB-03 @TRN-10 visual tournament-elimination mobile
- @PUB-03 @TRN-10 visual tournament-league mobile
- @PUB-03 @TRN-10 visual tournament-group mobile
- @PUB-03 @TRN-11 visual tournament-finished mobile
- @PUB-03 @TRN-06 visual tournament-canceled mobile
- @PUB-04 visual game mobile
- @PUB-05 visual rankings mobile
- @COM-01 visual profile mobile
- @CNT-01 visual blog mobile
- @CNT-01 visual blog-single mobile
- @CNT-03 visual faq mobile
- @CNT-04 visual rules mobile
- @PUB-08 @PAY-07 visual tariffs mobile
- @AUTH-01 visual login mobile
- @AUTH-02 visual register mobile
- @ACC-01 visual onboarding-games mobile
- @DASH-01 visual dashboard mobile
- @PAY-06 visual wallet mobile
- @PAY-10 visual payments mobile
- @MAT-01 visual my-matches mobile
- @SUP-01 visual tickets mobile
- @SUP-01 visual ticket-single mobile
- @COM-06 visual chats mobile
- @NOT-01 visual notifications mobile
- @ACC-02 visual settings mobile
- @DASH-05 visual my-tournaments mobile
- @TRN-01 visual create-tournament mobile
- @TRN-01 @TRN-13 visual manage-tournament-open mobile
- @TRN-11 @MAT-03 visual manage-tournament-elimination mobile
- @ADM-01 visual admin-dashboard mobile
- @ADM-02 visual admin-users mobile
- @ADM-02 visual admin-user-edit mobile
- @ADM-13 visual admin-settings mobile
- @ADM-08 visual admin-tournaments mobile
- @ADM-08 @TRN-03 visual admin-review mobile
- @ADM-10 visual admin-tickets mobile
