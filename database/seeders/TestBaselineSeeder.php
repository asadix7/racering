<?php

namespace Database\Seeders;

use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Enums\UserRestrictionType;
use App\Enums\UserTypes;
use App\Models\ACL\Permission;
use App\Models\CompetitionAdmin;
use App\Models\Enums\CompetitionApprovalStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\Seeded;

/**
 * Deterministic baseline for the automated tests. Run only on a freshly migrated test database:
 *   php artisan migrate:fresh --seed --seeder=TestBaselineSeeder --force
 *
 * Rows are inserted with the query builder so that no observers, listeners or notifications run.
 * Ids, usernames and the password are listed in tests/Support/Seeded.php.
 */
class TestBaselineSeeder extends Seeder
{
    private const NOW    = '2026-01-01 12:00:00';
    private const FUTURE = '2035-01-01 12:00:00';

    public function run(): void
    {
        $database = DB::connection()->getDatabaseName();
        if (!app()->environment('testing', 'e2e') || !preg_match('/^atorit_(test|e2e)$/', $database)) {
            throw new RuntimeException("TestBaselineSeeder refuses to run on database \"{$database}\".");
        }

        $this->options();
        $this->geography();
        $this->users();
        $this->permissions();
        $this->defaultMedia();
        $this->catalog();
        $this->competitions();
        $this->content();
    }

    private function insert(string $table, array $rows, bool $timestamps = true): void
    {
        foreach ($rows as $row) {
            DB::table($table)->insert($row + ($timestamps ? ['created_at' => self::NOW, 'updated_at' => self::NOW] : []));
        }
    }

    private function options(): void
    {
        $this->call(OptionsSeeder::class);

        // Explicitly enable fake integrations only on the isolated test database.
        $this->option('appUrl', 'http://localhost');
        foreach (['google', 'discord', 'facebook'] as $provider) {
            $this->option("{$provider}ClientId", "test-{$provider}-id");
            $this->option("{$provider}ClientSecret", 'test-secret');
            $this->option("{$provider}ClientRedirect", "http://localhost/login/{$provider}/callback");
            $this->option('loginWith' . ucfirst($provider), '1');
        }
        $this->option('gateway', json_encode([
            'default' => 'idpay',
            'drivers' => ['idpay' => ['name' => 'IDPay', 'description' => 'test', 'config' => ['merchantId' => 'test-merchant']]],
        ]));

        $values = [
            'OTPtype'                       => '0',
            'RegularTypes'                  => json_encode([1, 2, 3]),
            'VipTypes'                      => json_encode([1, 2, 3]),
            'regularCapacity'               => '100',
            'VIPCapacity'                   => '500',
            'VIPEliminationCapacity'        => '128',
            'VIPGroupCapacity'              => '64',
            'VIPLeagueCapacity'             => '32',
            'regularEntryPrice'             => '1000000',
            'VIPEntryPrice'                 => '1000000',
            'regularMaxAwards'              => '10000000',
            'VIPMaxAwards'                  => '10000000',
            'regularMaxMonthlyCompetitions' => '10',
            'vipMaxMonthlyCompetitions'     => '50',
            'regularCommission'             => '10',
            'vipCommission'                 => '5',
            'SMSCommission'                 => '100',
            'cansel_time_range_online'      => '24',
            'cansel_time_range_offline'     => '48',
            'cansel_site_porsant'           => '5',
            'active_authentication'         => '0',
            'deactivate_system'             => '0',
            'search_console_meta'           => '',
            'analytics_meta'                => '',
        ];
        foreach ($values as $key => $value) {
            $this->option($key, $value);
        }
    }

    private function option(string $key, string $value): void
    {
        DB::table('options')->updateOrInsert(['key' => $key], ['value' => $value]);
    }

    private function geography(): void
    {
        $this->insert('countries', [['id' => Seeded::COUNTRY_ID, 'name' => 'ایران', 'code' => 'IR', 'phonecode' => 98]]);
        $this->insert('provinces', [
            ['id' => 1, 'name' => 'تهران', 'slug' => 'tehran', 'country_id' => 1],
            ['id' => 2, 'name' => 'اصفهان', 'slug' => 'isfahan', 'country_id' => 1],
        ]);
        $this->insert('cities', [
            ['id' => 1, 'name' => 'تهران', 'slug' => 'tehran', 'province_id' => 1],
            ['id' => 2, 'name' => 'ری', 'slug' => 'rey', 'province_id' => 1],
            ['id' => 3, 'name' => 'اصفهان', 'slug' => 'isfahan', 'province_id' => 2],
        ]);
    }

    private function users(): void
    {
        $users = [
            Seeded::GOD_ID        => [Seeded::GOD, UserTypes::GOD->value, 0],
            Seeded::MEMBER_ID     => [Seeded::MEMBER, UserTypes::USER->value, 1000000],
            Seeded::VERIFIED_ID   => [Seeded::VERIFIED, UserTypes::USER->value, 500000],
            Seeded::ORGANIZER_ID  => [Seeded::ORGANIZER, UserTypes::USER->value, 5000000],
            Seeded::DELEGATE_ID   => [Seeded::DELEGATE, UserTypes::USER->value, 0],
            Seeded::RESTRICTED_ID => [Seeded::RESTRICTED, UserTypes::USER->value, 0],
            Seeded::STAFF_NONE_ID => [Seeded::STAFF_NONE, UserTypes::ADMIN->value, 0],
            Seeded::STAFF_ID      => [Seeded::STAFF, UserTypes::ADMIN->value, 0],
        ];
        foreach (Seeded::PLAYER_IDS as $i => $id) {
            $users[$id] = ['test_player' . ($i + 1), UserTypes::USER->value, 0];
        }

        $password = Hash::make(Seeded::PASSWORD);
        foreach ($users as $id => [$username, $type, $wallet]) {
            $this->insert('users', [[
                'id'                => $id,
                'username'          => $username,
                'displayName'       => "کاربر {$username}",
                'fname'             => 'کاربر',
                'lname'             => 'آزمایشی',
                'email'             => "{$username}@example.test",
                'phone'             => sprintf('0900000%04d', $id),
                'phone_verified_at' => self::NOW,
                'email_verified_at' => self::NOW,
                'password'          => $password,
                'type'              => $type,
                'gender'            => 1,
                'birthday'          => '1995-03-21',
                'country_id'        => 1,
                'province_id'       => 1,
                'city_id'           => 1,
                'wallet'            => $wallet,
                'socials'           => '[]',
                'code_melli'        => '',
                'cart_number'       => '',
            ]]);
        }

        $this->insert('user_restrictions', [[
            'user_id'          => Seeded::RESTRICTED_ID,
            'restriction_type' => UserRestrictionType::FULL_BLOCK->value,
            'is_active'        => 1,
        ]]);

        // Organizer is Pro until the fixed future date.
        $this->meta('User', Seeded::ORGANIZER_ID, 'isPro', json_encode(['isPro' => true, 'expired_at' => self::FUTURE]));
        DB::table('users')->where('id', Seeded::ORGANIZER_ID)->update(['is_VIP' => 1]);

        // Verified member: approved identity and bank card.
        $this->meta('User', Seeded::VERIFIED_ID, 'identified', '1');
        foreach (['nationalCard', 'selfiePicture'] as $i => $key) {
            $this->insert('identity', [[
                'id'      => '00000000-0000-4000-8000-000000000a0' . ($i + 1),
                'user_id' => Seeded::VERIFIED_ID,
                'key'     => $key,
                'value'   => "identify/3/{$key}.jpg", // no file on disk
                'status'  => 1,
            ]]);
        }
        $this->insert('cards', [[
            'id'             => Seeded::CARD_UUID,
            'user_id'        => Seeded::VERIFIED_ID,
            'name'           => 'کاربر آزمایشی',
            'iban'           => 'IR000000000000000000000000',
            'account_number' => '0000000000000000',
            'status'         => 1,
        ]]);
    }

    private function meta(string $type, int $id, string $key, string $value): void
    {
        $this->insert('meta', [['metable_type' => $type, 'metable_id' => $id, 'key' => $key, 'value' => $value]]);
    }

    /** privileges and permissions come from the route names, as `sync:routes` does on a real install */
    private function permissions(): void
    {
        Artisan::call('sync:routes');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::create(['name' => Seeded::STAFF_ROLE, 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::query()->orderBy('name')->get()->filter(
            fn ($permission) => \Illuminate\Support\Str::startsWith($permission->name, Seeded::STAFF_PERMISSION_PREFIXES)
        ));
        $this->insert('model_has_roles', [[
            'role_id' => $role->id, 'model_type' => 'User', 'model_id' => Seeded::STAFF_ID,
        ]], false);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Fallback images that pages assume exist (see MediaSeeder). Rows only; no files are written. */
    private function defaultMedia(): void
    {
        foreach (['games', 'competitions', 'blogPosts', 'pages', 'events', 'users'] as $folder) {
            $this->insert('media', [[
                'id'          => "default-{$folder}",
                'user_id'     => Seeded::GOD_ID,
                'name'        => 'default-thumbnail.png',
                'description' => 'تصویر پیشفرض',
                'type'        => 'png',
                'path'        => json_encode(['original' => "{$folder}/default-thumbnail.png"]),
            ]]);
        }
    }

    private function catalog(): void
    {
        // id 1 is already taken by the "competition-review" department that a migration creates.
        $categories = [
            // id => [type, slug, name, parent]
            Seeded::GAME_CATEGORY_ID   => ['Game', 'test-strategy', 'استراتژی', null],
            Seeded::FAQ_CATEGORY_ID    => ['FAQ', 'test-faq-general', 'عمومی', null],
            Seeded::TICKET_CATEGORY_ID => ['Ticket', 'test-support', 'پشتیبانی', null],
            Seeded::TICKET_TOPIC_ID    => ['Ticket', 'test-support-general', 'سوال عمومی', Seeded::TICKET_CATEGORY_ID],
            Seeded::BLOG_CATEGORY_ID   => ['BlogPost', 'test-news', 'اخبار', null],
            8                          => ['BlogPost', 'test-guides', 'آموزش', null],
            9                          => ['BlogPost', 'test-events', 'رویدادها', null],
        ];
        foreach ($categories as $id => [$type, $slug, $name, $parent]) {
            $this->insert('categories', [[
                'id' => $id, 'type' => $type, 'slug' => $slug, 'name' => $name,
                'parent_id' => $parent, 'user_id' => Seeded::GOD_ID,
            ]]);
        }

        $games = [1 => ['Dota 2', 'دوتا ۲', Seeded::GAME_SLUG], 2 => ['FIFA', 'فیفا', 'fifa'], 3 => ['Chess', 'شطرنج', 'chess'], 4 => ['PUBG', 'پابجی', 'pubg']];
        foreach ($games as $id => [$name, $faName, $slug]) {
            $this->insert('games', [[
                'id' => $id, 'name' => $name, 'faName' => $faName, 'slug' => $slug, 'publish' => 1,
                'excerpt' => "معرفی بازی {$faName}", 'content' => '<p>متن آزمایشی</p>', 'gamePictures' => '[]',
                'rankingData' => json_encode(['win' => 10, 'lose' => 0, 'draw' => 5]), 'user_id' => Seeded::GOD_ID,
            ]]);
            $this->insert('categorizables', [['category_id' => Seeded::GAME_CATEGORY_ID, 'categorizable_type' => 'Game', 'categorizable_id' => $id]]);
        }

        $this->insert('consoles', [
            ['id' => 1, 'name' => 'PC', 'faName' => 'کامپیوتر', 'slug' => 'pc'],
            ['id' => 2, 'name' => 'PS5', 'faName' => 'پلی‌استیشن ۵', 'slug' => 'ps5'],
        ]);
        $this->insert('consolables', [['console_id' => 1, 'consolable_type' => 'Game', 'consolable_id' => 1]], false);

        $this->insert('plans', [
            ['id' => 1, 'name' => 'یک ماهه', 'amount' => 100000, 'days' => 30],
            ['id' => 2, 'name' => 'یک ساله', 'amount' => 900000, 'days' => 365],
        ]);

        $this->insert('chart_data', [
            ['chart_id' => '1', 'key' => 'capacity', 'value' => json_encode([['month' => 'دی', 'value' => 0]])],
            ['chart_id' => '1', 'key' => 'dataset', 'value' => json_encode([['month' => 'دی', 'value' => 0]])],
        ]);

        foreach (['main-menu' => 'منوی اصلی', 'quick-access' => 'دسترسی سریع', 'user-access' => 'دسترسی کاربران'] as $menuId => $name) {
            $parent = DB::table('lists')->insertGetId([
                'name' => $name, 'menu_id' => $menuId, 'user_id' => Seeded::GOD_ID,
                'created_at' => self::NOW, 'updated_at' => self::NOW,
            ]);
            $this->insert('lists', [['name' => 'مسابقات', 'parent_id' => $parent, 'url' => '/tournaments', 'user_id' => Seeded::GOD_ID]]);
        }
    }

    private function competitions(): void
    {
        $approved = CompetitionApprovalStatus::APPROVED;
        $pending  = CompetitionApprovalStatus::PENDING;
        $open     = ['status' => CompetitionStatus::SIGNING_UP, 'start_at' => self::FUTURE];
        $running  = ['status' => CompetitionStatus::IN_PROGRESS, 'start_at' => self::NOW];

        $competitions = [
            Seeded::COMPETITION_DRAFT       => ['مسابقه پیش‌نویس', ['status' => CompetitionStatus::DRAFT, 'publish' => 0, 'approval_status' => $pending]],
            Seeded::COMPETITION_PENDING     => ['مسابقه در انتظار تایید', $open + ['approval_status' => $pending]],
            Seeded::COMPETITION_OPEN        => ['مسابقه رایگان', $open],
            Seeded::COMPETITION_PAID        => ['مسابقه پولی', $open + ['entry_price' => '100000']],
            Seeded::COMPETITION_PRIVATE     => ['مسابقه خصوصی', $open + ['is_public' => 0]],
            Seeded::COMPETITION_ELIMINATION => ['مسابقه حذفی', $running],
            Seeded::COMPETITION_LEAGUE      => ['مسابقه لیگ', $running + ['type' => 2]],
            Seeded::COMPETITION_GROUP       => ['مسابقه گروهی', $running + ['type' => 3]],
            Seeded::COMPETITION_FINISHED    => ['مسابقه تمام شده', ['status' => CompetitionStatus::FINISHED, 'start_at' => self::NOW, 'end_at' => '2026-01-05 12:00:00']],
            Seeded::COMPETITION_CANCELED    => ['مسابقه لغو شده', ['status' => CompetitionStatus::CANCELED, 'start_at' => self::FUTURE]],
            Seeded::COMPETITION_UNOFFICIAL  => ['مسابقه غیررسمی', $running + ['is_fake' => 1]],
        ];

        foreach ($competitions as $id => [$title, $attributes]) {
            $this->insert('competitions', [$attributes + [
                'id'              => $id,
                'user_id'         => Seeded::ORGANIZER_ID,
                'game_id'         => Seeded::GAME_ID,
                'country_id'      => 1,
                'province_id'     => 1,
                'city_id'         => 1,
                'title'           => $title,
                'slug'            => Seeded::COMPETITION_SLUGS[$id],
                'excerpt'         => "توضیح کوتاه {$title}",
                'content'         => '<p>متن آزمایشی مسابقه</p>',
                'type'            => 1,
                'publish'         => 1,
                'approval_status' => $approved,
                'is_online'       => 1,
                'is_public'       => 1,
                'is_team'         => 0,
                'want_send_sms'   => 0,
                'capacity'        => 8,
                'entry_price'     => '0',
            ]]);
        }

        $this->insert('competition_admins', [[
            'competition_id' => Seeded::COMPETITION_OPEN,
            'user_id'        => Seeded::DELEGATE_ID,
            'inviter_id'     => Seeded::ORGANIZER_ID,
            'permissions'    => json_encode(Seeded::DELEGATE_PERMISSIONS),
            'status'         => CompetitionAdmin::STATUS_ACCEPTED,
        ]]);

        $players = [Seeded::MEMBER_ID, Seeded::VERIFIED_ID, ...array_slice(Seeded::PLAYER_IDS, 0, 2)];
        $this->participants(Seeded::COMPETITION_OPEN, [Seeded::PLAYER_IDS[0], Seeded::PLAYER_IDS[1]]);
        $this->participants(Seeded::COMPETITION_PRIVATE, [Seeded::VERIFIED_ID]);
        foreach ([Seeded::COMPETITION_ELIMINATION, Seeded::COMPETITION_LEAGUE, Seeded::COMPETITION_GROUP, Seeded::COMPETITION_FINISHED] as $id) {
            $this->participants($id, $players);
        }
        $p = fn (int $competition, int $index) => Seeded::participantUuid($competition, $players[$index]);

        // Running elimination: two unplayed semi-finals.
        $id = Seeded::COMPETITION_ELIMINATION;
        $this->insert('matches', [
            ['id' => Seeded::MATCH_ELIMINATION_UUID, 'competition_id' => $id, 'step' => 1, 'host_id' => $p($id, 0), 'guest_id' => $p($id, 1), 'status' => MatchStatus::SCHEDULE_PENDING->value],
            ['id' => '00000000-0000-4000-8000-000000000602', 'competition_id' => $id, 'step' => 1, 'host_id' => $p($id, 2), 'guest_id' => $p($id, 3), 'status' => MatchStatus::SCHEDULE_PENDING->value],
        ]);

        // Running league: one week, two matches.
        $id = Seeded::COMPETITION_LEAGUE;
        $this->insert('league_weeks', [['id' => 1, 'competition_id' => $id, 'week' => 1]]);
        $this->insert('league_matches', [
            ['id' => Seeded::LEAGUE_MATCH_ID, 'competition_id' => $id, 'league_weeks_id' => 1, 'host_id' => $p($id, 0), 'guest_id' => $p($id, 1)],
            ['id' => 2, 'competition_id' => $id, 'league_weeks_id' => 1, 'host_id' => $p($id, 2), 'guest_id' => $p($id, 3)],
        ]);

        // Running group stage: one group of four.
        $id = Seeded::COMPETITION_GROUP;
        $this->insert('competition_groups', [['id' => 1, 'competition_id' => $id, 'group_name' => 'A']]);
        foreach ($players as $index => $userId) {
            $this->insert('participant_group', [['participant_id' => $p($id, $index), 'user_id' => $userId, 'group_id' => 1]]);
        }
        $this->insert('group_matches', [
            ['id' => Seeded::GROUP_MATCH_ID, 'competition_id' => $id, 'group_competition_id' => 1, 'host_id' => $p($id, 0), 'guest_id' => $p($id, 1)],
            ['id' => 2, 'competition_id' => $id, 'group_competition_id' => 1, 'host_id' => $p($id, 2), 'guest_id' => $p($id, 3)],
        ]);

        // Finished elimination: semi-finals and final played, medals given.
        $id     = Seeded::COMPETITION_FINISHED;
        $played = ['competition_id' => $id, 'status' => MatchStatus::FINISHED->value, 'host_score' => '2', 'guest_score' => '1', 'start_at' => self::NOW, 'end_at' => '2026-01-02 12:00:00'];
        $this->insert('matches', [
            $played + ['id' => '00000000-0000-4000-8000-000000000901', 'step' => 1, 'host_id' => $p($id, 0), 'guest_id' => $p($id, 1), 'winner' => $p($id, 0), 'is_final' => 0],
            $played + ['id' => '00000000-0000-4000-8000-000000000902', 'step' => 1, 'host_id' => $p($id, 2), 'guest_id' => $p($id, 3), 'winner' => $p($id, 2), 'is_final' => 0],
            $played + ['id' => '00000000-0000-4000-8000-000000000903', 'step' => 2, 'host_id' => $p($id, 0), 'guest_id' => $p($id, 2), 'winner' => $p($id, 0), 'is_final' => 1],
        ]);
        foreach ([1 => 0, 2 => 2] as $placement => $index) {
            $this->insert('medals', [['competition_id' => $id, 'participant_id' => $p($id, $index), 'type' => 'winner', 'placement' => $placement, 'has_prize' => 0]]);
            DB::table('participants')->where('id', $p($id, $index))->update(['placement' => $placement]);
        }

        $this->insert('fake_matches', [[
            'id' => Seeded::FAKE_MATCH_ID, 'competition_id' => Seeded::COMPETITION_UNOFFICIAL, 'step' => 1,
            'host_name' => 'تیم الف', 'guest_name' => 'تیم ب', 'host_score' => 2, 'guest_score' => 0,
            'winner' => 'تیم الف', 'status' => MatchStatus::FINISHED->value, 'end_at' => self::NOW,
        ]]);

        $this->insert('announcement', [[
            'id' => Seeded::ANNOUNCEMENT_ID, 'competition_id' => Seeded::COMPETITION_OPEN,
            'title' => 'اطلاعیه آزمایشی', 'description' => 'متن اطلاعیه',
        ]]);

        foreach (Seeded::PLAYER_IDS as $index => $userId) {
            $this->meta('User', $userId, 'Game_Rank_' . Seeded::GAME_ID, (string) (40 - $index * 10));
        }
    }

    private function participants(int $competitionId, array $userIds): void
    {
        foreach ($userIds as $userId) {
            $this->insert('participants', [[
                'id'               => Seeded::participantUuid($competitionId, $userId),
                'competition_id'   => $competitionId,
                'participant_type' => 'User',
                'participant_id'   => $userId,
                'status'           => 1,
            ]]);
        }
    }

    private function content(): void
    {
        $posts = [
            Seeded::BLOG_PUBLISHED_ID => ['نوشته منتشر شده', Seeded::BLOG_PUBLISHED_SLUG, 1],
            Seeded::BLOG_DRAFT_ID     => ['نوشته پیش‌نویس', Seeded::BLOG_DRAFT_SLUG, 0],
        ];
        foreach ($posts as $id => [$title, $slug, $publish]) {
            $this->insert('blog_posts', [[
                'id' => $id, 'title' => $title, 'slug' => $slug, 'user_id' => Seeded::GOD_ID, 'publish' => $publish,
                'content' => '<p>متن آزمایشی وبلاگ</p>', 'excerpt' => 'خلاصه', 'postPictures' => '[]', 'active_comments' => 1,
            ]]);
            $this->insert('categorizables', [['category_id' => Seeded::BLOG_CATEGORY_ID, 'categorizable_type' => 'BlogPost', 'categorizable_id' => $id]]);
        }

        $this->insert('pages', [[
            'id' => Seeded::PAGE_ID, 'title' => 'برگه آزمایشی', 'slug' => Seeded::PAGE_SLUG, 'user_id' => Seeded::GOD_ID,
            'content' => '<p>متن برگه</p>', 'pagePictures' => '[]', 'publish' => 1,
        ]]);
        $this->insert('faq', [[
            'id' => Seeded::FAQ_ID, 'slug' => Seeded::FAQ_SLUG, 'question' => 'پرسش آزمایشی؟', 'answer' => 'پاسخ آزمایشی',
            'user_id' => Seeded::GOD_ID, 'responder_id' => Seeded::GOD_ID, 'status' => 1, 'important' => 1,
        ]]);
        $this->insert('categorizables', [['category_id' => Seeded::FAQ_CATEGORY_ID, 'categorizable_type' => 'FAQ', 'categorizable_id' => Seeded::FAQ_ID]]);
        $this->insert('rules', [[
            'id' => Seeded::RULE_ID, 'slug' => Seeded::RULE_SLUG, 'title' => 'قانون آزمایشی', 'content' => '<p>متن قانون</p>',
            'user_id' => Seeded::GOD_ID, 'status' => 1,
        ]]);

        $this->insert('tweets', [[
            'id' => Seeded::TWEET_ID, 'from_id' => Seeded::MEMBER_ID, 'to_id' => Seeded::MEMBER_ID, 'type' => 'text',
            'content' => json_encode(['text' => 'پست آزمایشی']), 'publish' => 1,
        ]]);
        $this->insert('comments', [[
            'id' => Seeded::COMMENT_ID, 'user_id' => Seeded::MEMBER_ID, 'content' => 'دیدگاه آزمایشی',
            'commentable_type' => 'BlogPost', 'commentable_id' => Seeded::BLOG_PUBLISHED_ID, 'publish' => 1,
        ]]);

        $this->insert('tickets', [['id' => Seeded::TICKET_ID, 'subject' => 'تیکت آزمایشی', 'user_id' => Seeded::MEMBER_ID, 'status' => 1]]);
        $this->insert('categorizables', [['category_id' => Seeded::TICKET_TOPIC_ID, 'categorizable_type' => 'Ticket', 'categorizable_id' => Seeded::TICKET_ID]]);
        $this->insert('ticket_messages', [['ticket_id' => Seeded::TICKET_ID, 'user_id' => Seeded::MEMBER_ID, 'content' => 'متن تیکت']]);

        $this->insert('chats', [[
            'id' => Seeded::CHAT_UUID, 'type' => 'private', 'status' => 1,
            'creator_id' => Seeded::MEMBER_ID, 'receiver_id' => Seeded::VERIFIED_ID,
        ]]);
        foreach ([Seeded::MEMBER_ID, Seeded::VERIFIED_ID] as $userId) {
            $this->insert('chatables', [['chat_id' => Seeded::CHAT_UUID, 'chatable_type' => 'User', 'chatable_id' => $userId]]);
        }
        $this->insert('messages', [[
            'id' => '00000000-0000-4000-8000-000000000c02', 'chat_id' => Seeded::CHAT_UUID, 'from_id' => Seeded::MEMBER_ID,
            'from_type' => 'User', 'contentType' => 'text', 'message' => json_encode(['text' => 'سلام']),
        ]]);

        $this->insert('shortlinks', [['code' => Seeded::SHORTLINK_CODE, 'link' => '/tournaments']]);
        $this->insert('discount', [[
            'name' => Seeded::DISCOUNT_CODE, 'value' => 10, 'start_at' => '2026-01-01', 'end_at' => '2035-01-01',
        ]]);
    }
}
