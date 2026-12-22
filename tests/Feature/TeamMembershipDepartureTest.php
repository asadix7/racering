<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamCaptainService;
use App\Services\Team\TeamMembershipDeparture;
use App\Services\Team\TeamMembershipService;
use App\Services\Team\TeamRosterLocks;
use App\Services\Team\TeamService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipDepartureTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach([$owner->id, $member->id], ['game_id' => $team->game_id]);

        return [$owner, $member, $team];
    }

    public function test_leaving_revokes_captain_and_keeps_ownership_and_history(): void
    {
        [$owner, $member, $team] = $this->fixture();
        app(TeamCaptainService::class)->replace($owner, $team, [['user_id' => $member->id, 'priority' => 1]]);
        app(TeamMembershipDeparture::class)->leave($member, $team);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('team_membership_events', ['team_id' => $team->id, 'user_id' => $member->id, 'event' => 'left']);
        $this->assertDatabaseCount('team_captain_revisions', 2);
        $this->assertSame([], json_decode(DB::table('team_captain_revisions')->latest('id')->first()->new_values, true));
        $this->assertEquals($owner->id, $team->fresh()->owner_id);
    }

    public function test_unauthorized_kick_and_last_member_removal_are_rejected(): void
    {
        [$owner, $member, $team] = $this->fixture();
        $departure = app(TeamMembershipDeparture::class);
        try {
            $departure->kick(User::findOrFail(Seeded::VERIFIED_ID), $member, $team);
            $this->fail('Unauthorized kick.');
        } catch (AuthorizationException $exception) {
            $this->assertDatabaseCount('team_memberships', 2);
        }
        $departure->kick($owner, $member, $team);
        $this->assertDatabaseHas('team_membership_events', ['team_id' => $team->id, 'user_id' => $member->id, 'event' => 'kicked']);
        $this->expectException(ValidationException::class);
        $departure->leave($owner, $team);
    }

    public function test_roster_locks_survive_kick_and_only_final_release_allows_admission(): void
    {
        [$owner, $member, $team] = $this->fixture();
        $other = Team::factory()->for($team->game)->for($owner, 'owner')->create();
        $membership = app(TeamMembershipService::class);
        $membership->configure($owner, $other, 'open');
        $locks = app(TeamRosterLocks::class);
        $locks->acquire($member, $team, 'official:one');
        $locks->acquire($member, $team, 'official:two');
        app(TeamMembershipDeparture::class)->kick($owner, $member, $team);
        foreach (['official:one', 'official:two'] as $reference) {
            try {
                $membership->join($member, $other);
                $this->fail('Active roster must prevent admission.');
            } catch (ValidationException $exception) {
                $this->assertDatabaseMissing('team_memberships', ['user_id' => $member->id]);
            }
            $locks->release($member, $team, $reference);
        }
        $membership->join($member, $other);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $other->id, 'user_id' => $member->id]);
        $this->assertDatabaseCount('team_roster_locks', 2);
    }

    public function test_roster_prevents_bypass_through_first_member_offer(): void
    {
        [$owner, $member, $team] = $this->fixture();
        app(TeamRosterLocks::class)->acquire($member, $team, 'official:one');
        app(TeamMembershipDeparture::class)->leave($member, $team);
        $this->expectException(ValidationException::class);
        app(TeamService::class)->offerCreation($owner, $member, $team->game, ['name' => 'Bypass']);
    }

    public function test_departure_rolls_back_membership_and_audit_together(): void
    {
        [$owner, $member, $team] = $this->fixture();
        DB::beginTransaction();
        try {
            app(TeamMembershipDeparture::class)->leave($member, $team);
            $this->assertDatabaseMissing('team_memberships', ['user_id' => $member->id]);
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
        $this->assertDatabaseCount('team_membership_events', 0);
    }
}
