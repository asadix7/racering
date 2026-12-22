<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamMembershipService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipTest extends TestCase
{
    use DatabaseTransactions;

    private function team(): Team
    {
        return Team::factory()->for(User::findOrFail(Seeded::ORGANIZER_ID), 'owner')->create();
    }

    public function test_open_membership_is_atomic_and_unique_per_game(): void
    {
        $team = $this->team();
        $other = Team::factory()->for($team->game)->create();
        $service = app(TeamMembershipService::class);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $service->configure($team->owner, $team, 'open');
        $service->configure($other->owner, $other, 'open');
        $service->join($member, $team);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('team_membership_events', ['team_id' => $team->id, 'user_id' => $member->id, 'event' => 'joined']);
        $this->expectException(ValidationException::class);
        $service->join($member, $other);
    }

    public function test_invitation_requires_recipient_consent_and_cannot_be_replayed(): void
    {
        $team = $this->team();
        $service = app(TeamMembershipService::class);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $id = $service->invite($team->owner, $member, $team);
        $this->assertDatabaseCount('team_memberships', 0);
        try {
            $service->resolve($team->owner, $id, true);
            $this->fail('Owner cannot accept on behalf of recipient.');
        } catch (AuthorizationException $exception) {
            $this->assertDatabaseCount('team_memberships', 0);
        }
        $service->resolve($member, $id, true);
        $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'accepted']);
        $this->assertDatabaseCount('team_memberships', 1);
        $this->expectException(ValidationException::class);
        $service->resolve($member, $id, true);
    }

    public function test_approval_rechecks_conditions_and_capacity(): void
    {
        $team = $this->team();
        $service = app(TeamMembershipService::class);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $service->configure($team->owner, $team, 'approval');
        $id = $service->request($member, $team);
        $service->configure($team->owner, $team, 'approval', ['min_rank' => 99999999]);
        try {
            $service->resolve($team->owner, $id, true);
            $this->fail('Changed conditions must be enforced.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'pending']);
        }
        $service->configure($team->owner, $team, 'approval');
        $service->resolve($team->owner, $id, true);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
    }

    public function test_expired_invitation_cannot_be_accepted(): void
    {
        $team = $this->team();
        $service = app(TeamMembershipService::class);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $id = $service->invite($team->owner, $member, $team);
        DB::table('team_membership_requests')->where('id', $id)->update(['expires_at' => now()->subDay()]);
        $this->expectException(ValidationException::class);
        $service->resolve($member, $id, true);
    }

    public function test_duplicate_pending_and_rejection(): void
    {
        $team = $this->team();
        $service = app(TeamMembershipService::class);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $id = $service->invite($team->owner, $member, $team);
        try {
            $service->invite($team->owner, $member, $team);
            $this->fail('Duplicate pending invitation accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseCount('team_membership_requests', 1);
        }
        $service->resolve($member, $id, false);
        $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'rejected']);
        $this->assertDatabaseCount('team_memberships', 0);
    }
}
