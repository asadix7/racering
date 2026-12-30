<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamGameMembershipSettings;
use App\Services\Team\TeamMembershipService;
use App\Services\Team\TeamService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipConditionsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_game_rules_cannot_be_weakened_by_team_or_direct_creation(): void
    {
        $game = Game::factory()->teamsEnabled()->create();
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($game)->for($owner, 'owner')->create();
        $settings = app(TeamGameMembershipSettings::class);
        $service = app(TeamMembershipService::class);
        $settings->replace(User::findOrFail(Seeded::GOD_ID), $game, ['min_rank' => 99999999]);
        $service->configure($owner, $team, 'open');
        foreach ([
            fn () => $service->join($member, $team),
            fn () => app(TeamService::class)->create($owner, $game, ['name' => 'Denied']),
        ] as $operation) {
            try {
                $operation();
                $this->fail('Game conditions must be enforced.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('membership', $exception->errors());
            }
        }
        try {
            app(TeamService::class)->offerCreation($owner, $member, $game, ['name' => 'Denied']);
            $this->fail('Retired creation offers must not bypass game conditions.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('offer', $exception->errors());
        }
        $this->assertDatabaseCount('team_memberships', 0);
        $this->assertDatabaseCount('team_creation_offers', 0);
        $settings->replace(User::findOrFail(Seeded::GOD_ID), $game, []);
        $service->join($member, $team);
        $this->assertDatabaseCount('team_memberships', 1);
    }

    public function test_optional_gender_and_age_conditions_are_checked_at_acceptance(): void
    {
        $team = Team::factory()->create(['owner_id' => Seeded::ORGANIZER_ID]);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $service = app(TeamMembershipService::class);
        $service->configure($team->owner, $team, 'invite', ['gender' => 1, 'min_age' => 18]);
        DB::table('users')->where('id', $member->id)->update(['gender' => 1, 'birthday' => '1995-03-21']);
        $id = $service->invite($team->owner, $member, $team);
        DB::table('users')->where('id', $member->id)->update(['gender' => 0]);
        try {
            $service->resolve($member, $id, true);
            $this->fail('Missing gender does not satisfy an explicit condition.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseCount('team_memberships', 0);
        }
        $service->configure($team->owner, $team, 'invite', ['min_age' => 18]);
        DB::table('users')->where('id', $member->id)->update(['birthday' => '1374-01-01']);
        $service->resolve($member, $id, true);
        $this->assertDatabaseCount('team_memberships', 1);
    }

    public function test_only_super_admin_changes_game_conditions_and_noop_is_not_a_revision(): void
    {
        $game = Game::factory()->teamsEnabled()->create();
        $settings = app(TeamGameMembershipSettings::class);
        try {
            $settings->replace(User::findOrFail(Seeded::MEMBER_ID), $game, ['min_age' => 18]);
            $this->fail('Non-admin cannot edit game rules.');
        } catch (AuthorizationException $exception) {
            $this->assertDatabaseCount('team_setting_revisions', 0);
        }
        $admin = User::findOrFail(Seeded::GOD_ID);
        $settings->replace($admin, $game, ['min_age' => 18]);
        $settings->replace($admin, $game, ['min_age' => '18']);
        $this->assertDatabaseCount('team_setting_revisions', 1);
        $this->assertArrayNotHasKey('team_membership_conditions', $game->fresh()->toArray());
    }

    public function test_history_links_request_and_records_settings_changes_only_once(): void
    {
        $team = Team::factory()->create(['owner_id' => Seeded::ORGANIZER_ID]);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $service = app(TeamMembershipService::class);
        $service->configure($team->owner, $team, 'approval');
        $service->configure($team->owner, $team, 'approval');
        $this->assertSame(1, DB::table('team_membership_events')->where('event', 'settings_changed')->count());
        $id = $service->request($member, $team);
        $service->resolve($team->owner, $id, false);
        foreach (['request', 'rejected'] as $event) {
            $this->assertDatabaseHas('team_membership_events', ['request_id' => $id, 'event' => $event]);
        }
    }

    public function test_capacity_is_rechecked_after_invitation(): void
    {
        $team = Team::factory()->create(['owner_id' => Seeded::ORGANIZER_ID]);
        $service = app(TeamMembershipService::class);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $id = $service->invite($team->owner, $member, $team);
        app(\App\Services\Team\TeamSettings::class)->setGameOverrides(User::findOrFail(Seeded::GOD_ID), $team->game, ['max_members' => 1]);
        $team->members()->attach(Seeded::VERIFIED_ID, ['game_id' => $team->game_id]);
        try {
            $service->resolve($member, $id, true);
            $this->fail('Capacity must be rechecked.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseCount('team_memberships', 1);
            $this->assertDatabaseHas('team_membership_requests', ['id' => $id, 'status' => 'pending']);
        }
    }
}
