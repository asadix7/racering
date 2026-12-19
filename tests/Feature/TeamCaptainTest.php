<?php

namespace Tests\Feature;

use App\Enums\TeamCaptainPermission;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamCaptainService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamCaptainTest extends TestCase
{
    use DatabaseTransactions;

    private function teamWithMembers(): Team
    {
        $team = Team::factory()->for(User::findOrFail(Seeded::MEMBER_ID), 'owner')->create();
        foreach (Seeded::PLAYER_IDS as $id) {
            $team->members()->attach($id, ['game_id' => $team->game_id]);
        }

        return $team;
    }

    public function test_non_pro_owner_can_assign_swap_and_revoke_captains_with_history(): void
    {
        $team = $this->teamWithMembers();
        $owner = $team->owner;
        $service = app(TeamCaptainService::class);
        [$one, $two, $three] = Seeded::PLAYER_IDS;
        $assignments = [
            ['user_id' => $one, 'priority' => 1],
            ['user_id' => $two, 'priority' => 2, 'permissions' => []],
            ['user_id' => $three, 'priority' => 3],
        ];
        $service->replace($owner, $team, $assignments);
        $service->replace($owner, $team, array_reverse($assignments));
        $this->assertDatabaseCount('team_captain_revisions', 1);
        $this->assertTrue(Gate::forUser(User::findOrFail($one))->allows('hasCaptainCapability', [$team, TeamCaptainPermission::PublishContent]));
        $this->assertFalse(Gate::forUser(User::findOrFail($two))->allows('hasCaptainCapability', [$team, TeamCaptainPermission::PublishContent]));
        $service->replace($owner, $team, [
            ['user_id' => $one, 'priority' => 2],
            ['user_id' => $two, 'priority' => 1],
        ]);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $one, 'captain_priority' => 2]);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $three, 'captain_priority' => null]);
        $service->replace($owner, $team, []);
        $this->assertDatabaseCount('team_captain_revisions', 3);
        $this->assertFalse(Gate::forUser(User::findOrFail($one))->allows('view', $team));
    }

    public function test_invalid_assignments_never_change_roles_or_history(): void
    {
        $team = $this->teamWithMembers();
        [$one, $two, $three, $four] = Seeded::PLAYER_IDS;
        $service = app(TeamCaptainService::class);
        foreach ([
            [['user_id' => $one, 'priority' => 4]],
            [['user_id' => $one, 'priority' => 1], ['user_id' => $two, 'priority' => 1]],
            [['user_id' => $one, 'priority' => 1], ['user_id' => $one, 'priority' => 2]],
            [['user_id' => $one, 'priority' => 1], ['user_id' => $two, 'priority' => 2], ['user_id' => $three, 'priority' => 3], ['user_id' => $four, 'priority' => 4]],
            [['user_id' => Seeded::VERIFIED_ID, 'priority' => 1]],
            [['user_id' => $one, 'priority' => 1, 'permissions' => ['withdraw']]],
        ] as $invalid) {
            try {
                $service->replace($team->owner, $team, $invalid);
                $this->fail('Invalid captain assignment accepted.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $this->assertDatabaseCount('team_captain_revisions', 0);
        $this->assertFalse(DB::table('team_memberships')->whereNotNull('captain_priority')->exists());
    }

    public function test_captain_cannot_manage_roles_or_access_other_team(): void
    {
        $team = $this->teamWithMembers();
        $other = Team::factory()->create();
        $captain = User::findOrFail(Seeded::PLAYER_IDS[0]);
        $service = app(TeamCaptainService::class);
        $service->replace($team->owner, $team, [['user_id' => $captain->id, 'priority' => 1]]);
        $gate = Gate::forUser($captain);
        $this->assertTrue($gate->allows('view', $team));
        $this->assertFalse($gate->allows('view', $other));
        $this->assertFalse($gate->allows('hasCaptainCapability', [$other, TeamCaptainPermission::PublishContent]));
        foreach (['update', 'manageCaptains', 'transferOwnership', 'withdraw', 'registerCompetition'] as $ability) {
            $this->assertFalse($gate->allows($ability, $team));
        }
        $this->expectException(AuthorizationException::class);
        $service->replace($captain, $team, []);
    }

    public function test_inactive_captain_loses_capability_and_cannot_be_assigned(): void
    {
        $team = $this->teamWithMembers();
        $id = Seeded::PLAYER_IDS[0];
        $service = app(TeamCaptainService::class);
        $assignment = [['user_id' => $id, 'priority' => 1]];
        $service->replace($team->owner, $team, $assignment);
        DB::table('users')->where('id', $id)->update(['inactive' => 1]);
        $this->assertFalse(Gate::forUser(User::findOrFail($id))->allows('hasCaptainCapability', [$team, TeamCaptainPermission::PublishContent]));
        $this->expectException(ValidationException::class);
        $service->replace($team->owner, $team, $assignment);
    }

    public function test_assignment_and_history_rollback_together(): void
    {
        $team = $this->teamWithMembers();
        DB::beginTransaction();
        try {
            app(TeamCaptainService::class)->replace($team->owner, $team, [['user_id' => Seeded::PLAYER_IDS[0], 'priority' => 1]]);
            $this->assertDatabaseCount('team_captain_revisions', 1);
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseCount('team_captain_revisions', 0);
        $this->assertFalse(DB::table('team_memberships')->whereNotNull('captain_priority')->exists());
    }
}
