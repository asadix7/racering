<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamDissolutionGuard;
use App\Services\Team\TeamLifecycle;
use App\Services\Team\TeamMembershipService;
use App\Services\Team\TeamRosterLocks;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $admin = User::findOrFail(Seeded::GOD_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach([$owner->id, $member->id], ['game_id' => $team->game_id]);

        return [$owner, $member, $admin, $team];
    }

    public function test_only_admin_can_suspend_and_restore(): void
    {
        [$owner, $member, $admin, $team] = $this->fixture();
        $service = app(TeamLifecycle::class);
        try {
            $service->suspend($owner, $team, 'Review');
            $this->fail('Owner suspended team.');
        } catch (AuthorizationException $exception) {
            $this->assertSame('active', $team->fresh()->lifecycle_status);
        }
        $service->suspend($admin, $team, 'Review');
        $service->suspend($admin, $team, 'Review');
        $this->assertSame('suspended', $team->fresh()->lifecycle_status);
        $this->assertDatabaseCount('team_lifecycle_revisions', 1);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
        $service->restore($admin, $team, 'Resolved');
        $this->assertSame('active', $team->fresh()->lifecycle_status);
        $this->assertDatabaseCount('team_lifecycle_revisions', 2);
    }

    public function test_suspension_invalidates_invitation_and_blocks_admission(): void
    {
        [$owner, $member, $admin, $team] = $this->fixture();
        $candidate = User::findOrFail(Seeded::VERIFIED_ID);
        $membership = app(TeamMembershipService::class);
        $id = $membership->invite($owner, $candidate, $team);
        app(TeamLifecycle::class)->suspend($admin, $team, 'Review');
        $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('team_membership_events', ['request_id' => $id, 'event' => 'cancelled']);
        $this->expectException(ValidationException::class);
        $membership->resolve($candidate, $id, true);
    }

    public function test_dissolution_fails_closed_with_unsettled_wallet(): void
    {
        [$owner, $member, $admin, $team] = $this->fixture();
        app(\App\Services\Team\Finance\TeamWalletLedger::class)->credit(
            $team, $owner, 100000, \App\Services\Team\Finance\PaymentOrigin::personal((int) $owner->id), 'fixture', 'fixture'
        );
        try {
            app(TeamLifecycle::class)->dissolve($owner, $team, 'Close');
            $this->fail('Unsettled wallet bypassed.');
        } catch (ValidationException $exception) {
            $this->assertSame('active', $team->fresh()->lifecycle_status);
            $this->assertDatabaseCount('team_lifecycle_revisions', 0);
            $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
        }
    }

    public function test_active_roster_blocks_dissolution_even_with_clearance_adapter(): void
    {
        [$owner, $member, $admin, $team] = $this->fixture();
        app(TeamRosterLocks::class)->acquire($member, $team, 'official:lifecycle');
        $this->mock(TeamDissolutionGuard::class, fn ($mock) => $mock->shouldNotReceive('assertClear'));
        try {
            app(TeamLifecycle::class)->dissolve($admin, $team, 'Close');
            $this->fail('Roster bypassed.');
        } catch (ValidationException $exception) {
            $this->assertSame('active', $team->fresh()->lifecycle_status);
        }
    }

    public function test_cleared_dissolution_preserves_identity_and_history(): void
    {
        [$owner, $member, $admin, $team] = $this->fixture();
        $service = app(TeamLifecycle::class);
        $service->dissolve($owner, $team, 'Close');
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'lifecycle_status' => 'dissolved', 'owner_id' => $owner->id]);
        $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id]);
        $this->assertDatabaseHas('team_membership_events', ['team_id' => $team->id, 'user_id' => $member->id, 'event' => 'team_dissolved']);
        $this->assertDatabaseHas('team_lifecycle_revisions', ['team_id' => $team->id, 'new_status' => 'dissolved']);
        $this->expectException(ValidationException::class);
        $service->restore($admin, $team, 'Reopen');
    }
}
