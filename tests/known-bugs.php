<?php

/*
 * Known-bug register (docs/automated-testing-plan-v2.md, sections 3.3 and 13).
 *
 * status:
 *   open     reproduced: the test asserts the correct behavior and fails today
 *   fixed    the test passes and is part of the gate
 *   untested no test
 * evidence:
 *   behavior   the test runs the code and observes the wrong result
 *   simulated  concurrency reproduced with stale objects in one process, not two real connections
 *   structural the test inspects routes, source, config or files; the effect itself is not executed
 *
 * Lines are where the defect was when registered (the plan's references).
 * When a known-bug test starts passing: set status to fixed and move the test to tests/Feature.
 */

$money = 'Tests\\KnownBugs\\MoneyKnownBugsTest::';
$app = 'Tests\\KnownBugs\\ApplicationKnownBugsTest::';

return [
    'KB-01' => [
        'feature' => ['PAY-09'], 'severity' => 'critical', 'status' => 'fixed', 'evidence' => 'behavior',
        'location' => 'app/Http/Controllers/Dashboard/PaymentsController.php:114',
        'description' => 'A negative gift transfer increased the sender\'s withdrawable wallet.',
        'tests' => ['Tests\\Feature\\GiftTransferAmountTest'],
    ],
    'KB-02' => [
        'feature' => ['TRN-05'], 'severity' => 'high', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Models/Competition/Competition.php:545',
        'description' => 'The ticket is refunded when withdrawing more than 48h after the tournament started.',
        'tests' => [$money . 'test_kb02_withdrawing_after_the_start_gives_no_refund'],
    ],
    'KB-03' => [
        'feature' => ['INF-01'], 'severity' => 'high', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'routes/web.php:51',
        'description' => 'Public GET /test rewrites users.rank for ids 101 and 202 and dumps internals.',
        'tests' => [$app . 'test_kb03_a_guest_request_to_test_changes_no_ranks'],
    ],
    'KB-04' => [
        'feature' => ['PAY-04', 'PAY-05'], 'severity' => 'high', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Services/Payment/CombinedPayment.php:56',
        'description' => 'An abandoned combined payment fails without returning the wallet part.',
        'tests' => [$money . 'test_kb04_an_abandoned_combined_payment_returns_the_wallet_part'],
    ],
    'KB-05' => [
        'feature' => ['PAY-03', 'TRN-04'], 'severity' => 'high', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Observers/FrozenAssetsObserver.php:25',
        'description' => 'Observers use the session user: wrong owner in financials, and a bank callback without a session crashes.',
        'tests' => [
            $money . 'test_kb05_the_held_entrance_money_is_recorded_for_the_organizer',
            $money . 'test_kb05_a_bank_callback_without_a_session_still_registers_the_buyer',
        ],
    ],
    'KB-06' => [
        'feature' => ['PAY-01', 'TRN-04', 'COM-03', 'COM-06'], 'severity' => 'high', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Http/Middleware/VerifyCsrfToken.php:14',
        'description' => 'A cross-site POST without a CSRF token can buy a ticket through /api/pay.',
        'tests' => [$app . 'test_kb06_a_payment_without_a_csrf_token_is_refused'],
    ],
    'KB-07' => [
        'feature' => ['PAY-08', 'PAY-11'], 'severity' => 'high', 'status' => 'open', 'evidence' => 'simulated',
        'location' => 'app/Http/Controllers/Dashboard/PaymentsController.php:298, app/Services/Vip/DiscountCodeVIPService.php:92',
        'description' => 'Payout and coupon freeze check and debit the balance without a row lock (double spend).',
        'tests' => [
            $money . 'test_kb07_two_simultaneous_coupon_requests_cannot_spend_the_same_balance',
            $money . 'test_kb07_two_simultaneous_payout_confirmations_cannot_spend_the_same_balance',
        ],
    ],
    'KB-08' => [
        'feature' => ['PAY-08'], 'severity' => 'high', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Http/Controllers/Dashboard/PaymentsController.php:282',
        'description' => 'The 4-digit payout code is still accepted after 30 wrong guesses.',
        'tests' => [$money . 'test_kb08_the_payout_code_stops_working_after_repeated_wrong_guesses'],
    ],
    'KB-09' => [
        'feature' => ['PAY-11', 'PAY-12'], 'severity' => 'high', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Services/DiscountService.php:152',
        'description' => 'One single-use coupon discounts several pending orders.',
        'tests' => [$money . 'test_kb09_a_coupon_held_by_a_pending_order_cannot_be_used_again'],
    ],
    'KB-10' => [
        'feature' => ['INF-01'], 'severity' => 'high', 'status' => 'open', 'evidence' => 'structural',
        'location' => 'config/app.php:116',
        'description' => 'Credentials are committed to the repository. The test covers only the SMS key; the other places in plan 13.1 are not tested.',
        'tests' => [$app . 'test_kb10_the_sms_key_comes_only_from_the_environment'],
    ],
    'KB-11' => [
        'feature' => ['INF-02'], 'severity' => 'high', 'status' => 'fixed', 'evidence' => 'behavior',
        'location' => 'database/migrations',
        'description' => 'A fresh migrate missed announcement, fake_matches, chats.creator_id/receiver_id and orders.wallet_used.',
        'tests' => ['Tests\\Feature\\FreshSchemaTest'],
    ],
    'KB-12' => [
        'feature' => ['JOB-03', 'JOB-04', 'JOB-05'], 'severity' => 'medium', 'status' => 'open', 'evidence' => 'structural',
        'location' => 'app/Console/Kernel.php:41',
        'description' => 'The scheduler runs migrate --force every minute. The sitemap frequency and chart query in plan 13.1 are not tested.',
        'tests' => [$app . 'test_kb12_the_scheduler_does_not_run_migrations'],
    ],
    'KB-13' => [
        'feature' => ['JOB-01'], 'severity' => 'medium', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Jobs/UpdateCompetitionStatusJob.php:36',
        'description' => 'The status job marks a draft without a start time as finished.',
        'tests' => [$app . 'test_kb13_the_status_job_leaves_drafts_alone'],
    ],
    'KB-14' => [
        'feature' => ['COM-02'], 'severity' => 'medium', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Http/Controllers/Frontend/ProfileController.php:119',
        'description' => 'A guest POST /u/{username}/action returns 500.',
        'tests' => [$app . 'test_kb14_a_guest_profile_action_does_not_crash'],
    ],
    'KB-15' => [
        'feature' => ['DASH-01'], 'severity' => 'medium', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'routes/web.php:214',
        'description' => 'A guest GET /dashboard/tournament returns 500 instead of going to login.',
        'tests' => [$app . 'test_kb15_a_guest_on_dashboard_tournament_is_sent_to_login'],
    ],
    'KB-16' => [
        'feature' => ['MAT-03'], 'severity' => 'medium', 'status' => 'open', 'evidence' => 'structural',
        'location' => 'app/Services/Match/MatchResponseService.php:630',
        'description' => 'Rejecting a match result takes no row lock, unlike confirming it.',
        'tests' => [$app . 'test_kb16_rejecting_a_result_locks_the_proposal'],
    ],
    'KB-17' => [
        'feature' => ['NOT-02'], 'severity' => 'medium', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Traits/NotifiableSmsTrait.php:96',
        'description' => 'An SMS is sent although the wallet holds less than its cost. The missing lock is not tested.',
        'tests' => [$money . 'test_kb17_no_sms_is_sent_when_the_wallet_does_not_cover_it'],
    ],
    'KB-18' => [
        'feature' => ['TRN-01'], 'severity' => 'medium', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Helpers.php:492',
        'description' => 'Operator precedence: any truthy active_authentication value lets everyone create tournaments.',
        'tests' => [$app . 'test_kb18_an_unverified_user_may_not_create_tournaments_unless_the_option_is_one'],
    ],
    'KB-19' => [
        'feature' => ['TRN-04', 'TRN-01', 'PUB-02', 'COM-06'], 'severity' => 'medium', 'status' => 'open', 'evidence' => 'structural',
        'location' => 'routes/web.php:552, routes/dashboard.php:177, routes/api.php:24',
        'description' => 'Five routes point to controller methods that do not exist.',
        'tests' => [$app . 'test_kb19_the_route_points_to_a_method_that_exists'],
    ],
    'KB-20' => [
        'feature' => ['COM-05', 'TRN-05', 'PAY-08', 'ADM-08', 'CNT-02'], 'severity' => 'medium', 'status' => 'open', 'evidence' => 'structural',
        'location' => 'routes/web.php:463, routes/web.php:473, routes/dashboard.php:86, routes/admin.php:237',
        'description' => 'Six state-changing actions are reachable by GET.',
        'tests' => [$app . 'test_kb20_a_state_change_is_not_reachable_by_get'],
    ],
    'KB-21' => [
        'feature' => ['JOB-06'], 'severity' => 'low', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Jobs/SendInactiveUserNotificationJob.php:38',
        'description' => 'The inactive-user job only looks at user id 10.',
        'tests' => [$app . 'test_kb21_every_inactive_user_with_unread_notifications_is_reminded'],
    ],
    'KB-22' => [
        'feature' => ['NOT-02'], 'severity' => 'low', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Traits/NotifiableSmsTrait.php:55',
        'description' => 'An SMS for a receiver without a phone goes to a hardcoded number.',
        'tests' => [$app . 'test_kb22_a_receiver_without_a_phone_gets_no_fallback_number'],
    ],
    'KB-23' => [
        'feature' => ['AUTH-02'], 'severity' => 'low', 'status' => 'open', 'evidence' => 'structural',
        'location' => 'app/Services/SMSService.php:74',
        'description' => 'A failed OTP send calls dd().',
        'tests' => [$app . 'test_kb23_a_failed_otp_send_does_not_dump_and_die'],
    ],
    'KB-24' => [
        'feature' => ['INF-02'], 'severity' => 'low', 'status' => 'open', 'evidence' => 'structural',
        'location' => 'database/seeders/DatabaseSeeder.php:19',
        'description' => 'DatabaseSeeder uses the classes Cat and Movie, which do not exist.',
        'tests' => [$app . 'test_kb24_the_database_seeder_only_uses_classes_that_exist'],
    ],
    'KB-25' => [
        'feature' => ['ADM-01'], 'severity' => 'low', 'status' => 'open', 'evidence' => 'structural',
        'location' => 'config/visits.php:14',
        'description' => 'The visits package names an undefined connection.',
        'tests' => [$app . 'test_kb25_the_visits_connection_is_defined'],
    ],
    'KB-26' => [
        'feature' => ['INF-03'], 'severity' => 'low', 'status' => 'open', 'evidence' => 'structural',
        'location' => 'resources/views/frontend/chats.blade.php:480, resources/views/auth/layouts/helmet.blade.php:19',
        'description' => 'Views link to persian-date.min.js, icon-192.png and styles.css, which do not exist.',
        'tests' => [$app . 'test_kb26_an_asset_referenced_by_a_view_exists'],
    ],
    'KB-27' => [
        'feature' => ['PAY-10'], 'severity' => 'low', 'status' => 'open', 'evidence' => 'behavior',
        'location' => 'app/Models/User.php:947',
        'description' => 'User::checkouts() points to a missing Checkout model.',
        'tests' => [$app . 'test_kb27_the_checkouts_relation_resolves'],
    ],
    'KB-28' => [
        'feature' => ['INF-06'], 'severity' => 'low', 'status' => 'untested', 'evidence' => null,
        'location' => 'AGENTS.md:5, liara.json',
        'description' => 'Documentation and hosting config name old Laravel, PHPUnit and PHP versions.',
        'tests' => [],
    ],
];
