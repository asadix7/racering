<?php

namespace Tests\Surface;

use App\Models\Announcement;
use App\Models\BlogPost;
use App\Models\Comment;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Leauge\LeagueWeek;
use App\Models\CompetitionAdmin;
use App\Models\FAQ;
use App\Models\FrozenAssets;
use App\Models\Invite;
use App\Models\MatchResultProposal;
use App\Models\Ticket;
use App\Models\Tweet;
use App\Models\User;
use App\Notifications as N;
use App\Notifications\Channels\SmsChannel;
use App\Services\SMSService;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\Seeded;
use Tests\Support\Snapshot;
use Tests\Surface\Concerns\DescribesOutput;
use Tests\TestCase;
use Throwable;

/**
 * What every notification sends: channels, in-app payload, mail text, SMS pattern and log row
 * (testing plan 6.4). A "THROWS ..." value is current behaviour that is broken, not expected.
 */
#[Group('NOT-01')]
class NotificationContractTest extends TestCase
{
    use DatabaseTransactions;
    use DescribesOutput;
    use Snapshot;

    private const NOW = '2026-02-01 12:00:00';
    private const INVITE_ID = '00000000-0000-4000-8000-000000000f01';

    /** class (below App\Notifications) => feature ids */
    private const CLASSES = [
        'Admin\Identify'                                          => ['ADM-07', 'ACC-03'],
        'Admin\IdentifyRequestAcceptedNotification'               => ['ADM-07', 'NOT-02'],
        'Admin\Notice'                                            => ['ADM-01'],
        'Admin\WithdrawRequest'                                   => ['PAY-08', 'NOT-02'],
        'BlogCommentInteraction'                                  => ['CNT-02'],
        'EndCompetition'                                          => ['TRN-11'],
        'InactiveUserNotification'                                => ['JOB-06', 'NOT-04'],
        'InvitedNotifications'                                    => ['TRN-07'],
        'Match\DeadLineOfMatchesSet'                              => ['TRN-11'],
        'Match\MatchResultAnswered'                               => ['MAT-03'],
        'Match\MatchResultProposed'                               => ['MAT-03'],
        'Match\MatchTimeSet'                                      => ['MAT-02', 'NOT-02'],
        'Match\SetMatchStartTimeByOwnerNotification'              => ['MAT-02'],
        'Match\SetResultCompetitionNotification'                  => ['MAT-03', 'NOT-02'],
        'Match\TeamMatchNotice' => ['MAT-03', 'NOT-01'],
        'Team\TeamMembershipFinanceNotice' => ['NOT-01'],
        'Team\TeamMembershipNotice' => ['NOT-01'],
        'Team\TeamFollowerNotice' => ['NOT-01', 'COM-04'],
        'NewAnnouncement'                                         => ['ADM-10'],
        'NewTweetProfile'                                         => ['COM-02'],
        'NewTweetProfileFlowers'                                  => ['COM-02', 'COM-04'],
        'Payments'                                                => ['PAY-10'],
        'Restricted'                                              => ['TRN-07'],
        'SendToAll'                                               => ['ADM-01'],
        'SetMatchStartTimeByCompetitor'                           => ['MAT-02'],
        'StartCompetition'                                        => ['TRN-11'],
        'TweetReply'                                              => ['COM-02'],
        'UnRestricted'                                            => ['TRN-07'],
        'User\AuthNotifications'                                  => ['AUTH-01'],
        'User\AwardsNotifications'                                => ['TRN-11', 'DASH-02'],
        'User\FAQChangedNotification'                             => ['CNT-03'],
        'User\FollowNotifications'                                => ['COM-04'],
        'User\FollowRequestNotification'                          => ['COM-04'],
        'User\LikeDislikeNotifications'                           => ['COM-03'],
        'User\LoseTheMatchNotifications'                          => ['MAT-03'],
        'User\TicketChangedNotification'                          => ['SUP-01', 'NOT-02'],
        'User\UserIdentifiedNotification'                         => ['ACC-03', 'NOT-02'],
        'User\UserSettingsChangedNotification'                    => ['ACC-02'],
        'UserHashtag'                                             => ['COM-02'],
        'WithdrawFailed'                                          => ['PAY-08', 'ADM-04', 'NOT-02'],
        'WithdrawSuccess'                                         => ['PAY-08', 'ADM-04', 'NOT-02'],
        'competition\CapacityPercentageCompetitionNotification'   => ['TRN-04'],
        'competition\CompetitionAdminInvitedNotification'         => ['TRN-09'],
        'competition\CompetitionAdminRespondedNotification'       => ['TRN-09'],
        'competition\CompetitionAnnouncements'                    => ['TRN-13', 'NOT-02'],
        'competition\CompetitionApprovalNotification'             => ['TRN-03', 'NOT-02', 'NOT-04'],
        'competition\CompetitionCancelledOrganizerNotification'   => ['TRN-06'],
        'competition\CompetitionChangedNotification'              => ['TRN-01', 'NOT-02'],
        'competition\CompetitionLog'                              => ['TRN-13'],
        'competition\CompetitionReport'                           => ['TRN-13'],
        'competition\CreateCompetition'                           => ['TRN-01'],
        'competition\RegisteredCompetitionNotification'           => ['TRN-04', 'NOT-02'],
        'competition\WithdrawCompetitionNotification'             => ['TRN-05', 'NOT-02'],
        'ticket\MessageAddedNotification'                         => ['SUP-01', 'ADM-10', 'NOT-02'],
        'ticket\TicketSavedAnnouncement'                          => ['SUP-01', 'NOT-02'],
    ];

    /** Methods that cannot be called without killing the test process. */
    private const NEVER_CALL = [
        'SendToAll' => ['toArray' => 'not called: toArray() runs dd() and would end the process'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(self::NOW);
        // SMS code writes log files; keep them out of the project's storage/ folder.
        $this->app->useStoragePath('/tmp/atorit-surface-storage');
        $this->arrange();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_every_notification_class_has_a_contract(): void
    {
        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path('Notifications'), \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $class = str_replace('/', '\\', substr($file->getPathname(), strlen(app_path('Notifications')) + 1, -4));
            if ($file->getExtension() === 'php' && !str_starts_with($class, 'Channels\\')) {
                $found[] = $class;
            }
        }
        sort($found);
        $listed = array_keys(self::CLASSES);
        sort($listed);

        $this->assertSame($listed, $found, 'Add the new notification to CLASSES and fixture().');
    }

    public static function classes(): array
    {
        $cases = [];
        foreach (self::CLASSES as $class => $features) {
            $cases[$class] = [$class, $features];
        }

        return $cases;
    }

    #[DataProvider('classes')]
    public function test_notification_output_matches_the_snapshot(string $class, array $features): void
    {
        [$notification, $notifiable] = $this->fixture($class);

        $output = [];
        foreach (['via', 'toDatabase', 'toArray', 'toMail', 'toSms', 'toLog'] as $method) {
            if (!method_exists($notification, $method)) {
                continue;
            }
            // a fresh object per method: several of them keep state between calls
            [$notification, $notifiable] = $this->fixture($class);
            $output[$method] = self::NEVER_CALL[$class][$method]
                ?? $this->attempt(fn () => $this->describe($notification->{$method}($notifiable)));
        }

        $this->assertMatchesSnapshot('notifications/' . str_replace('\\', '.', $class), $output, $features);
    }

    /**
     * Every SMS goes through the real SmsChannel with a recording provider: who gets which pattern,
     * and what is taken from whose wallet (NOT-02).
     */
    #[Group('NOT-02')]
    public function test_sms_delivery_and_wallet_debit_match_the_snapshot(): void
    {
        $provider = new class extends SMSService {
            public array $sent = [];

            public function setSMSInstance($api_key): SMSService
            {
                return $this;
            }

            public function get_balance()
            {
                return 1000;
            }

            public function send_sms_with_pattern($pattern, $patternValues, $receiver)
            {
                $this->sent[] = compact('pattern', 'patternValues', 'receiver');

                return 1;
            }

            public function setLastMessageCost(string $messageId): void
            {
            }
        };
        $this->app->instance(SMSService::class, $provider);

        $log = [];
        foreach (array_keys(self::CLASSES) as $class) {
            [$notification, $notifiable] = $this->fixture($class);
            if (!method_exists($notification, 'toSms')) {
                continue;
            }

            DB::beginTransaction();
            $wallets = DB::table('users')->pluck('wallet', 'username');
            $lastTransaction = (int) DB::table('wallet_transactions')->max('id');
            $earnings = DB::table('site_earn_log')->count();
            $provider->sent = [];

            // as in production, the channel only runs when via() asks for it
            $error = $this->attempt(function () use ($notification, $notifiable) {
                if (in_array(SmsChannel::class, $notification->via($notifiable), true)) {
                    $this->app->make(SmsChannel::class)->send($notifiable, $notification);
                }

                return null;
            });

            $debits = [];
            foreach (DB::table('users')->pluck('wallet', 'username') as $username => $wallet) {
                if ($wallet != $wallets[$username]) {
                    $debits[$username] = $wallets[$username] - $wallet;
                }
            }

            $log[$class] = array_filter([
                'features'            => self::CLASSES[$class],
                'sent'                => array_map(fn (array $sms) => [
                    'to'      => $this->owner($sms['receiver']),
                    'pattern' => (string) $sms['pattern'],
                    'values'  => $this->stable($sms['patternValues']),
                ], $provider->sent),
                'wallet_debits'       => $debits,
                'wallet_transactions' => DB::table('wallet_transactions')->where('id', '>', $lastTransaction)->count(),
                'site_earnings'       => DB::table('site_earn_log')->count() - $earnings,
                'error'               => $error,
            ], fn ($value) => $value !== null);

            DB::rollBack();
        }

        $this->assertMatchesSnapshot('sms-log', $log, ['NOT-02']);
    }

    private function owner(int|string $number): string
    {
        $user = DB::table('users')->where('phone', 'like', '%' . ltrim((string) $number, '0'))->value('username');

        return $user ?? 'a number that belongs to no seeded user';
    }

    private function attempt(callable $call): mixed
    {
        try {
            return $call();
        } catch (Throwable $e) {
            return 'THROWS ' . get_class($e) . ': ' . $this->stable($e->getMessage());
        }
    }

    private function describe(mixed $result): mixed
    {
        if ($result instanceof MailMessage) {
            return $this->stable([
                'subject'  => $result->subject,
                'greeting' => $result->greeting,
                'lines'    => array_map('strval', [...$result->introLines, ...$result->outroLines]),
                'action'   => $result->actionText ? ['text' => $result->actionText, 'url' => $result->actionUrl] : null,
                'rendered' => $this->plainText((string) $result->render()),
            ]);
        }
        if ($result instanceof \Illuminate\Database\Eloquent\Model) {
            return class_basename($result) . ' record';
        }
        if (is_array($result)) {
            return array_map(function ($value) {
                // whole models inside a payload: their column names are the contract
                if ($value instanceof \Illuminate\Database\Eloquent\Model) {
                    $columns = array_keys($value->toArray());
                    sort($columns);

                    return [class_basename($value) . ' with' => $columns];
                }

                return is_array($value) || is_object($value) ? $this->describe((array) $value) : $this->stable($value);
            }, $result);
        }
        if (is_string($result) && class_exists($result)) {
            return class_basename($result);
        }

        return $this->stable($result);
    }

    private function plainText(string $html): string
    {
        $html = preg_replace('#<(style|head)\b.*?</\1>#is', ' ', $html);

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);
    }

    /** Rows the notifications need on top of the baseline seed. Rolled back after each test. */
    private function arrange(): void
    {
        // Several notifications charge their SMS to the user literally named "admin".
        DB::table('users')->insert([
            'id' => 900, 'username' => 'admin', 'displayName' => 'مدیر سایت', 'password' => 'unused',
            'phone' => '09000000900', 'wallet' => 1000000, 'code_melli' => '', 'cart_number' => '',
        ]);
        DB::table('meta')->insert([
            'metable_type' => 'User', 'metable_id' => Seeded::MEMBER_ID, 'key' => 'receive_sms', 'value' => '1',
        ]);
        DB::table('competitions')->where('id', Seeded::COMPETITION_ELIMINATION)->update(['want_send_sms' => 1]);
        DB::table('invites')->insert([
            'id' => self::INVITE_ID, 'user_id' => Seeded::ORGANIZER_ID, 'competition_id' => Seeded::COMPETITION_OPEN,
            'invited_type' => 'User', 'invited_id' => Seeded::MEMBER_ID, 'status' => 1,
        ]);
    }

    /** @return array{0: \Illuminate\Notifications\Notification, 1: User} */
    private function fixture(string $class): array
    {
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $organizer = User::findOrFail(Seeded::ORGANIZER_ID);
        $competition = Competition::findOrFail(Seeded::COMPETITION_ELIMINATION);
        $match = Matches::findOrFail(Seeded::MATCH_ELIMINATION_UUID);
        $ticket = Ticket::findOrFail(Seeded::TICKET_ID);
        $announcement = Announcement::findOrFail(Seeded::ANNOUNCEMENT_ID);
        $tweet = Tweet::findOrFail(Seeded::TWEET_ID);
        $checkout = (object) ['amount' => 150000, 'created_at' => '2026-01-01 12:00:00'];
        $at = '2026-02-03 18:30:00';
        $name = 'App\\Notifications\\' . $class;

        if ($class === 'Match\\TeamMatchNotice') {
            $competition = (new Competition())->forceFill(['id' => 999, 'title' => 'مسابقه تیمی آزمایشی', 'is_team' => 1]);
            $match = (new Matches())->forceFill(['id' => '00000000-0000-4000-8000-000000000a99',
                'host_score' => 2, 'guest_score' => 1, 'start_at' => '2026-02-03 18:30:00']);
            foreach (['host' => 'تیم میزبان', 'guest' => 'تیم مهمان'] as $side => $title) {
                $team = (new \App\Models\Team())->forceFill(['name' => $title]);
                $participant = (new \App\Models\Participant())->forceFill(['quota' => 1, 'participant_type' => 'Team']);
                $participant->setRelation('participant', $team);
                $match->setRelation($side, $participant);
            }
        }

        $arguments = match ($class) {
            'Admin\Identify', 'Admin\IdentifyRequestAcceptedNotification', 'Payments', 'SendToAll' => [],
            'Admin\Notice' => ['عنوان اعلان', 'متن اعلان', 'object'],
            'Admin\WithdrawRequest' => [(new FrozenAssets())->forceFill(['id' => 1, 'amount' => 150000]), $member, 'User'],
            'BlogCommentInteraction' => [N\BlogCommentInteraction::REPLY, $organizer, Comment::findOrFail(Seeded::COMMENT_ID), BlogPost::findOrFail(Seeded::BLOG_PUBLISHED_ID)],
            'EndCompetition', 'StartCompetition', 'competition\CreateCompetition' => [$competition],
            'InactiveUserNotification' => [3],
            'InvitedNotifications' => [Invite::findOrFail(self::INVITE_ID)],
            'Match\DeadLineOfMatchesSet' => [$competition, $at, LeagueWeek::findOrFail(1)],
            'Match\MatchResultAnswered' => [$competition, $match, true, 'حریف'],
            'Match\MatchResultProposed' => [$competition, $match, (new MatchResultProposal())->forceFill(['id' => 1, 'host_score' => 2, 'guest_score' => 1]), 'حریف'],
            'Match\MatchTimeSet' => [$competition, $at, $match],
            'Match\SetMatchStartTimeByOwnerNotification' => [$competition, $match, new Collection()],
            'Match\SetResultCompetitionNotification' => [$competition, $match],
            'Match\TeamMatchNotice' => [$competition, $match, 'result'],
            'Team\TeamMembershipFinanceNotice' => ['پرداخت عضویت تیم', 'پرداخت عضویت موفق بود.', 'purchased'],
            'Team\TeamMembershipNotice' => ['دعوت به عضویت تیم', 'برای عضویت دعوت شده‌اید.', 'invite_received', '/dashboard/teams/membership#invitations', 42],
            'Team\TeamFollowerNotice' => ['پست جدید تیم', 'محتوای عمومی جدید منتشر شد.', 'post', '/teams/01ARZ3NDEKTSV4RRFFQ69G5FAV'],
            'NewAnnouncement' => ['عنوان', 'متن'],
            'NewTweetProfile', 'NewTweetProfileFlowers' => [$tweet, $organizer, $member],
            'TweetReply' => [$tweet, $tweet, $member],
            'Restricted' => [$competition, 'دلیل آزمایشی', $member],
            'UnRestricted' => [$competition, $member],
            'SetMatchStartTimeByCompetitor' => [$competition, $at, 'حریف', $match],
            'User\AuthNotifications' => [new Login('web', $member, false)],
            'User\AwardsNotifications' => [$competition, 'مقام اول'],
            'User\FAQChangedNotification' => [FAQ::findOrFail(Seeded::FAQ_ID), []],
            'User\FollowNotifications', 'User\FollowRequestNotification' => [$organizer],
            'User\LikeDislikeNotifications' => [$organizer, 'لایک', $tweet],
            'User\LoseTheMatchNotifications', 'competition\RegisteredCompetitionNotification', 'competition\WithdrawCompetitionNotification' => [$competition],
            'User\TicketChangedNotification' => [$ticket, true],
            'User\UserIdentifiedNotification' => [$member],
            'User\UserSettingsChangedNotification' => [$member, ['password' => 'password', 'phone' => 'phone'], []],
            'UserHashtag' => ['عنوان', 'متن', 'نوع', '/u/test_member'],
            'WithdrawFailed', 'WithdrawSuccess' => [$checkout],
            'competition\CapacityPercentageCompetitionNotification' => [$competition, '50%'],
            'competition\CompetitionAdminInvitedNotification', 'competition\CompetitionAdminRespondedNotification' => [CompetitionAdmin::query()->where('competition_id', Seeded::COMPETITION_OPEN)->firstOrFail()],
            'competition\CompetitionAnnouncements' => [$announcement, $competition],
            'competition\CompetitionApprovalNotification' => [$competition, false, false, 'اطلاعات ناقص است'],
            'competition\CompetitionCancelledOrganizerNotification' => [$competition, 25000],
            'competition\CompetitionChangedNotification' => [$competition, ['rules' => 'متن جدید']],
            'competition\CompetitionLog' => ['متن', 'عنوان'],
            'competition\CompetitionReport' => ['متن گزارش'],
            'ticket\MessageAddedNotification', 'ticket\TicketSavedAnnouncement' => [$announcement, $ticket],
        };

        return [new $name(...$arguments), $member];
    }
}
