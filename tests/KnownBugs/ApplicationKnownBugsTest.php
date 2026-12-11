<?php

namespace Tests\KnownBugs;

use App\Enums\CompetitionStatus;
use App\Http\Middleware\VerifyCsrfToken;
use App\Jobs\SendInactiveUserNotificationJob;
use App\Jobs\UpdateCompetitionStatusJob;
use App\Models\MatchResultProposal;
use App\Models\Options;
use App\Models\User;
use App\Notifications\InactiveUserNotification;
use App\Notifications\competition\RegisteredCompetitionNotification;
use App\Services\Match\MatchResponseService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Characterization\Concerns\MoneyFixtures;
use Tests\Support\Seeded;
use Tests\TestCase;

/**
 * Security, routing, job and housekeeping defects. Every test asserts the CORRECT behavior.
 * Register: tests/known-bugs.php.
 */
#[Group('known-bug')]
class ApplicationKnownBugsTest extends TestCase
{
    use DatabaseTransactions;
    use MoneyFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMoney();
    }

    #[Group('KB-03')]
    #[Group('INF-01')]
    public function test_kb03_a_guest_request_to_test_changes_no_ranks()
    {
        $this->user('first', 0, ['id' => 101, 'rank' => 1520]);
        $this->user('second', 0, ['id' => 202, 'rank' => 1675]);

        // The route ends in dd(), which would kill PHPUnit, so stop it at the first rank write.
        $writes = 0;
        DB::listen(function ($query) use (&$writes) {
            if (str_starts_with($query->sql, 'update `users` set `rank`')) {
                $writes++;
                throw new \RuntimeException('stop before dd()');
            }
        });

        ob_start(); // the route dump()s straight to output
        $this->get('/test');
        ob_end_clean();

        $this->assertSame(0, $writes, 'KB-03: an anonymous GET /test rewrites users.rank (now ' . User::find(101)->rank . ', was 1520)');
    }

    #[Group('KB-06')]
    #[Group('PAY-01')]
    public function test_kb06_a_payment_without_a_csrf_token_is_refused()
    {
        // the framework skips CSRF checks in tests, so switch the check back on
        $this->app->bind(VerifyCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends VerifyCsrfToken {
            protected function runningUnitTests()
            {
                return false;
            }
        });
        $competition = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer', 100000);
        $crossSite = ['Origin' => 'https://attacker.test', 'Sec-Fetch-Site' => 'cross-site'];

        // control: a protected route is refused, so the check is really on
        $this->actingAs($buyer)->post(route('dashboard.payments.check'), [], $crossSite)->assertStatus(419);

        $response = $this->actingAs($buyer)->post(route('api.pay'), [
            'orderable_type' => 'Competitions', 'orderable_id' => $competition->id, 'wallet' => 1,
        ], $crossSite);

        $this->assertSame(419, $response->status(), 'KB-06: a cross-site POST without a token bought a ticket');
    }

    #[Group('KB-10')]
    #[Group('INF-01')]
    public function test_kb10_the_sms_key_comes_only_from_the_environment()
    {
        // the real .env is not mounted and .env.testing sets no SMS key, so anything here is in the repository.
        // assertTrue keeps the value out of the output.
        $this->assertTrue(blank(config('app.IPPanel_sms_key')), 'KB-10: config/app.php carries an SMS key of its own');
    }

    #[Group('KB-12')]
    #[Group('JOB-03')]
    public function test_kb12_the_scheduler_does_not_run_migrations()
    {
        $this->app->make(Kernel::class)->bootstrap();
        $commands = collect($this->app->make(Schedule::class)->events())->map(fn ($event) => (string) $event->command);
        $this->assertTrue($commands->contains(fn ($c) => str_contains($c, 'matches:auto-confirm')), 'the schedule was not loaded');

        $this->assertFalse(
            $commands->contains(fn ($c) => preg_match('/\bmigrate\b/', $c) === 1),
            'KB-12: the scheduler runs `migrate --force` every minute'
        );
    }

    #[Group('KB-13')]
    #[Group('JOB-01')]
    public function test_kb13_the_status_job_leaves_drafts_alone()
    {
        $draft = $this->competition('draft', $this->user('organizer'), [
            'status' => CompetitionStatus::DRAFT, 'publish' => 0, 'start_at' => null,
        ]);

        (new UpdateCompetitionStatusJob())->handle();

        $this->assertSame(CompetitionStatus::DRAFT, (int) $draft->fresh()->status, 'KB-13: a draft without a start time was marked finished');
    }

    #[Group('KB-14')]
    #[Group('COM-02')]
    public function test_kb14_a_guest_profile_action_does_not_crash()
    {
        $response = $this->postJson(route('users.profile.action', Seeded::MEMBER), ['action' => 'tweets']);

        $this->assertLessThan(500, $response->status(), 'KB-14: ' . $response->exception?->getMessage());
    }

    #[Group('KB-15')]
    #[Group('DASH-01')]
    public function test_kb15_a_guest_on_dashboard_tournament_is_sent_to_login()
    {
        $response = $this->get('/dashboard/tournament');

        $this->assertSame(302, $response->status(), 'KB-15: ' . $response->exception?->getMessage());
        $response->assertRedirect(route('login'));
    }

    /** Structural check: the race itself needs two database connections. */
    #[Group('KB-16')]
    #[Group('MAT-03')]
    public function test_kb16_rejecting_a_result_locks_the_proposal()
    {
        $competition = $this->competition('cup', $this->user('organizer'), ['is_online' => 1, 'status' => CompetitionStatus::IN_PROGRESS]);
        [$host, $guest] = [$this->user('host'), $this->user('guest')];
        $match = $competition->matches()->create([
            'step'     => 1,
            'host_id'  => $competition->participants()->create(['participant_type' => 'User', 'participant_id' => $host->id])->id,
            'guest_id' => $competition->participants()->create(['participant_type' => 'User', 'participant_id' => $guest->id])->id,
        ]);
        $match->resultProposals()->save(new MatchResultProposal([
            'competition_id' => $competition->id, 'user_id' => $host->id, 'host_score' => 1, 'guest_score' => 0,
            'winner' => 'host', 'status' => MatchResultProposal::PENDING,
        ]));
        $this->actingAs($guest);

        DB::enableQueryLog();
        app(MatchResponseService::class)->rejectResult($guest, $match->fresh());
        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();
        $this->assertNotSame(MatchResultProposal::PENDING, (int) $match->resultProposals()->value('status'), 'the rejection did not run');

        $this->assertTrue(
            $queries->contains(fn ($q) => str_contains($q, 'for update')),
            'KB-16: the result is rejected without a row lock, so it can overwrite a simultaneous confirmation'
        );
    }

    #[Group('KB-18')]
    #[Group('TRN-01')]
    public function test_kb18_an_unverified_user_may_not_create_tournaments_unless_the_option_is_one()
    {
        Options::query()->where('key', 'active_authentication')->update(['value' => '2']);
        $this->actingAs($this->user('unverified', 0, ['phone_verified_at' => null]));

        $this->assertFalse((bool) allow_to_create_tournaments(), 'KB-18: `$value ?? 0 == 1` allows everyone for any truthy value');
    }

    public static function brokenRoutes(): array
    {
        return [
            'tournament participate' => ['GET', 'tournament/{unique_id}/participate'],
            'tournament terms'       => ['POST', 'dashboard/tournaments/terms'],
            'api tournament show'    => ['GET', 'api/tournaments/{slug}'],
            'api tournament action'  => ['POST', 'api/tournaments/{id}/action'],
            'chat archive'           => ['POST', 'api/chat/archive'],
        ];
    }

    #[Group('KB-19')]
    #[Group('TRN-04')]
    #[DataProvider('brokenRoutes')]
    public function test_kb19_the_route_points_to_a_method_that_exists(string $method, string $uri)
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($r) => ltrim($r->uri(), '/') === $uri && in_array($method, $r->methods(), true));
        if (!$route) {
            $this->addToAssertionCount(1); // removing the route is a valid fix

            return;
        }
        [$class, $action] = Str::parseCallback($route->getActionName(), '__invoke');

        $this->assertTrue(method_exists($class, $action), "KB-19: {$method} /{$uri} points to missing {$class}@{$action}");
    }

    public static function stateChangingRoutes(): array
    {
        return array_map(fn ($name) => [$name], array_combine($names = [
            'block.user', 'unblock.user', 'dashboard.competitions.cansel', 'dashboard.payments.cancelWithdraws',
            'admin.competitions.delete', 'blog.single.comment.delete',
        ], $names));
    }

    #[Group('KB-20')]
    #[Group('TRN-05')]
    #[DataProvider('stateChangingRoutes')]
    public function test_kb20_a_state_change_is_not_reachable_by_get(string $name)
    {
        $route = Route::getRoutes()->getByName($name);
        $this->assertNotNull($route, "route {$name} no longer exists; update this test");

        $this->assertNotContains('GET', $route->methods(), "KB-20: {$name} changes data on GET");
    }

    #[Group('KB-21')]
    #[Group('JOB-06')]
    public function test_kb21_every_inactive_user_with_unread_notifications_is_reminded()
    {
        $user = $this->user('inactive', 0, ['last_seen' => now()->subDays(30)]);
        // control: id 10 is the one user the job looks at today
        $ten = User::findOrFail(10);
        $ten->forceFill(['last_seen' => now()->subDays(30)])->saveQuietly();
        foreach ([$user, $ten] as $receiver) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(), 'type' => config('app.dashboard.notificationTypes')[0],
                'notifiable_type' => $receiver->getMorphClass(), 'notifiable_id' => $receiver->id, 'data' => '{}',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->assertGreaterThan(0, $user->getUnreadNotifications()->count());

        (new SendInactiveUserNotificationJob())->handle();

        Notification::assertSentTo($ten, InactiveUserNotification::class);
        Notification::assertSentTo($user, InactiveUserNotification::class);
    }

    #[Group('KB-22')]
    #[Group('NOT-02')]
    public function test_kb22_a_receiver_without_a_phone_gets_no_fallback_number()
    {
        $notification = new RegisteredCompetitionNotification($this->competition('cup', $this->user('organizer')));
        $notification->setReceiverData($this->user('nophone', 0, ['phone' => null]));

        // assertTrue keeps the number out of the output
        $this->assertTrue(empty($notification->getReceiverNumber()), 'KB-22: the SMS would go to a hardcoded phone number');
    }

    /** Structural check: executing the path would dd() and kill the test run. */
    #[Group('KB-23')]
    #[Group('AUTH-02')]
    public function test_kb23_a_failed_otp_send_does_not_dump_and_die()
    {
        $method = new \ReflectionMethod(\App\Services\SMSService::class, 'send_code_with_pattern');
        $source = implode('', array_slice(
            file($method->getFileName()), $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1
        ));

        // not assertDoesNotMatchRegularExpression: that would print the method body
        $this->assertSame(0, preg_match('/\bdd\s*\(/', $source), 'KB-23: dd() on SMS failure');
    }

    /** Structural check: running the seeder would write to the database. */
    #[Group('KB-24')]
    #[Group('INF-02')]
    public function test_kb24_the_database_seeder_only_uses_classes_that_exist()
    {
        $source = file_get_contents(database_path('seeders/DatabaseSeeder.php'));
        $source = preg_replace('~//[^\n]*|/\*.*?\*/~s', '', $source);
        preg_match_all('/^use\s+([\w\\\\]+);/m', $source, $imports);
        $imports = collect($imports[1])->keyBy(fn ($class) => class_basename($class));
        preg_match_all('/(?<![\\\\\w])([A-Z]\w*)::/', $source, $used);

        $missing = collect($used[1])->unique()
            ->reject(fn ($name) => in_array($name, ['self', 'static'], true))
            ->reject(fn ($name) => class_exists($imports[$name] ?? "Database\\Seeders\\{$name}") || class_exists($name))
            ->values()->all();

        $this->assertSame([], $missing, 'KB-24: DatabaseSeeder references classes that do not exist');
    }

    #[Group('KB-25')]
    #[Group('ADM-01')]
    public function test_kb25_the_visits_connection_is_defined()
    {
        $name = config('visits.connection');

        $this->assertTrue(
            !is_null(config("database.connections.{$name}")) || !is_null(config("database.redis.{$name}")),
            "KB-25: config/visits.php names the undefined connection \"{$name}\""
        );
    }

    public static function referencedAssets(): array
    {
        return [
            'persian-date' => ['assets/js/persian-date.min.js'],
            'icon-192'     => ['assets/img/icon-192.png'],
            'styles.css'   => ['assets/css/styles.css'],
        ];
    }

    #[Group('KB-26')]
    #[Group('INF-03')]
    #[DataProvider('referencedAssets')]
    public function test_kb26_an_asset_referenced_by_a_view_exists(string $path)
    {
        $this->assertFileExists(public_path($path), "KB-26: views link to missing {$path}");
    }

    #[Group('KB-27')]
    #[Group('PAY-10')]
    public function test_kb27_the_checkouts_relation_resolves()
    {
        $this->assertCount(0, User::findOrFail(Seeded::MEMBER_ID)->checkouts()->get());
    }
}
