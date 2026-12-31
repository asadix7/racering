<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Events\TeamDashboardUpdated;
use Illuminate\Support\Facades\Event;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamMembershipExpiry;
use App\Services\Team\TeamMembershipService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipExpiryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_command_expires_only_overdue_pending_rows_and_is_idempotent(): void
    {
        $game = Game::factory()->teamsEnabled()->create();
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($game)->for($owner, 'owner')->create();
        $service = app(TeamMembershipService::class);
        $expired = $service->invite($owner, $member, $team);
        $live = $service->invite($owner, $other, $team);
        $offer = $this->legacyOffer($owner, $member, $game);
        DB::table('team_membership_requests')->where('id', $expired)->update(['expires_at' => now()->subMinute()]);
        DB::table('team_creation_offers')->where('id', $offer)->update(['expires_at' => now()->subMinute()]);

        $this->artisan('teams:expire-membership-requests')->assertExitCode(0);
        $this->assertDatabaseHas('team_membership_requests', ['id' => $expired, 'status' => 'expired']);
        $this->assertDatabaseHas('team_membership_requests', ['id' => $live, 'status' => 'pending']);
        $this->assertDatabaseHas('team_creation_offers', ['id' => $offer, 'status' => 'expired']);
        $this->assertDatabaseHas('team_membership_events', ['request_id' => $expired, 'event' => 'expired']);
        $this->assertSame(['requests' => 0, 'offers' => 0], app(TeamMembershipExpiry::class)->run());
        $this->assertSame(1, DB::table('team_membership_events')->where('request_id', $expired)->where('event', 'expired')->count());
        $this->assertDatabaseCount('team_memberships', 0);
    }

    public function test_accepted_request_cannot_be_expired_and_join_event_is_linked(): void
    {
        $team = Team::factory()->create(['owner_id' => Seeded::ORGANIZER_ID]);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $service = app(TeamMembershipService::class);
        $id = $service->invite($team->owner, $member, $team);
        $service->resolve($member, $id, true);
        DB::table('team_membership_requests')->where('id', $id)->update(['expires_at' => now()->subMinute()]);
        $this->assertSame(['requests' => 0, 'offers' => 0], app(TeamMembershipExpiry::class)->run());
        $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'accepted']);
        $this->assertDatabaseHas('team_membership_events', ['request_id' => $id, 'event' => 'joined']);
        $this->assertDatabaseMissing('team_membership_events', ['request_id' => $id, 'event' => 'expired']);
    }

    public function test_expired_request_is_never_admitted_even_before_scheduler_runs(): void
    {
        $team = Team::factory()->create(['owner_id' => Seeded::ORGANIZER_ID]);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $service = app(TeamMembershipService::class);
        $id = $service->invite($team->owner, $member, $team);
        DB::table('team_membership_requests')->where('id', $id)->update(['expires_at' => now()]);
        try {
            $service->resolve($member, $id, true);
            $this->fail('Deadline must be enforced before the scheduler runs.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseCount('team_memberships', 0);
        }
        $this->assertSame(['requests' => 1, 'offers' => 0], app(TeamMembershipExpiry::class)->run());
    }

    public function test_expiry_refreshes_only_affected_users_and_is_idempotent(): void
    {
        $game = Game::factory()->teamsEnabled()->create();
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $other = User::findOrFail(Seeded::VERIFIED_ID);
        $team = Team::factory()->for($game)->for($owner, 'owner')->create();
        $team->members()->attach($other->id, ['game_id' => $game->id]);
        $request = app(TeamMembershipService::class)->invite($owner, $member, $team);
        $offer = $this->legacyOffer($owner, $member, $game);
        DB::table('team_membership_requests')->where('id', $request)->update(['expires_at' => now()->subSecond()]);
        DB::table('team_creation_offers')->where('id', $offer)->update(['expires_at' => now()->subSecond()]);
        Event::fake([TeamDashboardUpdated::class]);
        $this->assertSame(['requests' => 1, 'offers' => 1], app(TeamMembershipExpiry::class)->run());
        $this->assertRefreshAudience([$owner->id, $member->id]);
        Event::fake([TeamDashboardUpdated::class]);
        $this->assertSame(['requests' => 0, 'offers' => 0], app(TeamMembershipExpiry::class)->run());
        Event::assertNotDispatched(TeamDashboardUpdated::class);
    }

    // Historical records remain subject to expiry even though new offers are disabled.
    private function legacyOffer(User $owner, User $member, Game $game): int
    {
        return DB::table('team_creation_offers')->insertGetId([
            'owner_id' => $owner->id, 'member_id' => $member->id, 'game_id' => $game->id,
            'attributes' => json_encode(['name' => 'Pending'], JSON_THROW_ON_ERROR),
            'status' => 'pending', 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function assertRefreshAudience(array $ids): void
    {
        $actual = Event::dispatched(TeamDashboardUpdated::class)
            ->flatMap(fn ($args) => array_map(fn ($channel) => $channel->name, $args[0]->broadcastOn()))
            ->unique()->sort()->values()->all();
        $expected = array_map(fn ($id) => 'private-App.Models.User.'.$id, $ids);
        sort($expected);
        $this->assertSame($expected, $actual);
    }
}
