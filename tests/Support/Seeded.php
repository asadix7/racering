<?php

namespace Tests\Support;

/**
 * What database/seeders/TestBaselineSeeder.php creates. Use these instead of literals.
 *
 * Web login is two steps: POST the username on /login, then the password on /login/confirm.
 * All users share PASSWORD. These are throwaway values for the isolated test database only.
 * After login only GOD is sent to /admin/home; staff land on /dashboard like members.
 * RESTRICTED passes the form and is logged out on the next request.
 */
final class Seeded
{
    public const PASSWORD = 'Atorit-Test-2026';

    // ── users: id + username ────────────────────────────────────
    /** Plain member, phone verified, wallet 1,000,000. */
    public const MEMBER_ID = 2;
    public const MEMBER = 'test_member';
    /** Member with approved identity documents and bank card. */
    public const VERIFIED_ID = 3;
    public const VERIFIED = 'test_verified';
    /** Pro member who owns every seeded tournament. */
    public const ORGANIZER_ID = 4;
    public const ORGANIZER = 'test_organizer';
    /** Accepted tournament admin of COMPETITION_OPEN with DELEGATE_PERMISSIONS only. */
    public const DELEGATE_ID = 5;
    public const DELEGATE = 'test_delegate';
    /** FULL_BLOCK restriction: gets logged out by CheckBanned. */
    public const RESTRICTED_ID = 6;
    public const RESTRICTED = 'test_restricted';
    /** Staff (type ADMIN) with no permissions. */
    public const STAFF_NONE_ID = 7;
    public const STAFF_NONE = 'test_staff_none';
    /** Staff (type ADMIN) with the STAFF_ROLE role: permissions matching STAFF_PERMISSION_PREFIXES. */
    public const STAFF_ID = 8;
    public const STAFF = 'test_staff';
    /** Super admin (type GOD). */
    public const GOD_ID = 1;
    public const GOD = 'test_god';
    /** Extra players who fill brackets: ids 9-12, test_player1..4. */
    public const PLAYER_IDS = [9, 10, 11, 12];

    public const DELEGATE_PERMISSIONS = ['set_time', 'set_result'];
    public const STAFF_ROLE = 'test-support';
    public const STAFF_PERMISSION_PREFIXES = ['admin.users', 'admin.tickets'];

    /** @return array<string,string> role => username, for per-role matrices (guest has none) */
    public static function roles(): array
    {
        return [
            'member'     => self::MEMBER,
            'verified'   => self::VERIFIED,
            'organizer'  => self::ORGANIZER,
            'delegate'   => self::DELEGATE,
            'restricted' => self::RESTRICTED,
            'staff_none' => self::STAFF_NONE,
            'staff'      => self::STAFF,
            'god'        => self::GOD,
        ];
    }

    // ── tournaments (owner: ORGANIZER). Slug is "test-<key>" ────
    public const COMPETITION_DRAFT = 1;        // test-draft
    public const COMPETITION_PENDING = 2;      // test-pending (awaiting admin review)
    public const COMPETITION_OPEN = 3;         // test-open (free, registration open, starts 2035)
    public const COMPETITION_PAID = 4;         // test-paid (entry 100,000, registration open)
    public const COMPETITION_PRIVATE = 5;      // test-private
    public const COMPETITION_ELIMINATION = 6;  // test-elimination (running, 4 players)
    public const COMPETITION_LEAGUE = 7;       // test-league (running)
    public const COMPETITION_GROUP = 8;        // test-group (running)
    public const COMPETITION_FINISHED = 9;     // test-finished (elimination, with medals)
    public const COMPETITION_CANCELED = 10;    // test-canceled
    public const COMPETITION_UNOFFICIAL = 11;  // test-unofficial (is_fake, one fake_matches row)

    public const COMPETITION_SLUGS = [
        1  => 'test-draft',
        2  => 'test-pending',
        3  => 'test-open',
        4  => 'test-paid',
        5  => 'test-private',
        6  => 'test-elimination',
        7  => 'test-league',
        8  => 'test-group',
        9  => 'test-finished',
        10 => 'test-canceled',
        11 => 'test-unofficial',
    ];

    public const MATCH_ELIMINATION_UUID = '00000000-0000-4000-8000-000000000601'; // unplayed semi-final
    public const LEAGUE_MATCH_ID = 1;
    public const GROUP_MATCH_ID = 1;
    public const FAKE_MATCH_ID = 1;

    // ── reference data ──────────────────────────────────────────
    public const COUNTRY_ID = 1;
    public const PROVINCE_ID = 1;
    public const CITY_ID = 1;
    public const GAME_ID = 1;
    public const GAME_SLUG = 'dota2';
    public const CONSOLE_ID = 1;
    public const REVIEW_CATEGORY_ID = 1;       // "competition-review" department, created by a migration
    public const GAME_CATEGORY_ID = 2;
    public const FAQ_CATEGORY_ID = 3;
    public const TICKET_CATEGORY_ID = 4;       // department
    public const TICKET_TOPIC_ID = 5;          // child of the department
    public const BLOG_CATEGORY_ID = 7;         // 7, 8, 9 are referenced by themeOptions
    public const PLAN_ID = 1;

    // ── content ─────────────────────────────────────────────────
    public const BLOG_PUBLISHED_ID = 1;
    public const BLOG_PUBLISHED_SLUG = 'test-published-post';
    public const BLOG_DRAFT_ID = 2;
    public const BLOG_DRAFT_SLUG = 'test-draft-post';
    public const PAGE_ID = 1;
    public const PAGE_SLUG = 'test-page';
    public const FAQ_ID = 1;
    public const FAQ_SLUG = 'test-faq';
    public const RULE_ID = 1;
    public const RULE_SLUG = 'test-rule';
    public const TWEET_ID = 1;                 // MEMBER's own wall
    public const COMMENT_ID = 1;               // on BLOG_PUBLISHED
    public const TICKET_ID = 1;                // opened by MEMBER
    public const CHAT_UUID = '00000000-0000-4000-8000-000000000c01'; // MEMBER <-> VERIFIED
    public const SHORTLINK_CODE = 'testlink';
    public const ANNOUNCEMENT_ID = 1;          // on COMPETITION_OPEN
    public const DISCOUNT_CODE = 'TEST10';
    public const CARD_UUID = '00000000-0000-4000-8000-000000000b01'; // VERIFIED

    /** Fixed uuid of the participant row for a user in a competition. */
    public static function participantUuid(int $competitionId, int $userId): string
    {
        return sprintf('00000000-0000-4000-8000-%06d%06d', $competitionId, $userId);
    }
}
