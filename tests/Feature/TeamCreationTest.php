<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamService;
use App\Services\Team\TeamSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamCreationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pro_creates_free_team_and_initial_membership_atomically(): void
    {
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $orders = $actor->orders()->count();

        $team = app(TeamService::class)->create($actor, $game, [
            'name' => '  Racers  ',
            'description' => ' ',
        ]);

        $this->assertSame('Racers', $team->name);
        $this->assertNull($team->description);
        $this->assertEquals($actor->id, $team->creator_id);
        $this->assertEquals($actor->id, $team->owner_id);
        $this->assertEquals($game->id, $team->game_id);
        $this->assertSame(1, $team->members()->count());
        $this->assertDatabaseHas('team_memberships', [
            'team_id' => $team->id,
            'game_id' => $game->id,
            'user_id' => $actor->id,
        ]);
        $this->assertSame($orders, $actor->orders()->count());
    }

    public function test_creation_denies_non_pro_and_disabled_game_without_writes(): void
    {
        $service = app(TeamService::class);
        $game = Game::factory()->teamsEnabled()->create();
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $pro = User::findOrFail(Seeded::ORGANIZER_ID);

        try {
            $service->create($member, $game, ['name' => 'Denied']);
            $this->fail('Non-Pro creation must be denied.');
        } catch (AuthorizationException $exception) {
            $this->assertNotEmpty($exception->getMessage());
        }

        $game->forceFill(['teams_enabled' => false])->save();
        $this->assertValidation(fn () => $service->create($pro, $game, ['name' => 'Denied']), 'game');
        $game->forceFill(['teams_enabled' => true, 'publish' => 0])->save();
        $this->assertValidation(fn () => $service->create($pro, $game, ['name' => 'Denied']), 'game');

        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('team_memberships', 0);
    }

    public function test_creation_rechecks_actor_and_rejects_identity_injection(): void
    {
        $service = app(TeamService::class);
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $this->assertValidation(fn () => $service->create($actor, $game, [
            'name' => 'Invalid', 'owner_id' => Seeded::MEMBER_ID,
        ]), 'team');
        $this->assertValidation(fn () => $service->create($actor, $game, ['name' => '  ']), 'name');
        DB::table('users')->where('id', $actor->id)->update(['inactive' => 1]);

        $this->expectException(AuthorizationException::class);
        $service->create($actor, $game, ['name' => 'Denied']);
    }

    public function test_creation_limit_counts_creator_not_owner_and_is_per_game(): void
    {
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $other = Game::factory()->teamsEnabled()->create();
        $settings = app(TeamSettings::class);
        $settings->setGameOverrides(User::findOrFail(Seeded::GOD_ID), $game, ['max_teams_created' => 1]);

        Team::factory()->for($game)->for($owner, 'owner')->create(['creator_id' => $actor->id]);
        $service = app(TeamService::class);
        $this->assertValidation(fn () => $service->create($actor, $game, ['name' => 'Limit']), 'game');
        $this->assertDatabaseCount('team_memberships', 0);

        $team = $service->create($actor, $other, ['name' => 'Allowed']);
        $this->assertEquals($other->id, $team->game_id);
    }

    public function test_one_membership_per_game_and_minimum_capacity(): void
    {
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $other = Game::factory()->teamsEnabled()->create();
        app(TeamSettings::class)->setGameOverrides(User::findOrFail(Seeded::GOD_ID), $game, ['max_members' => 1]);
        $service = app(TeamService::class);
        $service->create($actor, $game, ['name' => 'First']);
        $this->assertValidation(fn () => $service->create($actor, $game, ['name' => 'Second']), 'membership');
        $this->assertDatabaseCount('teams', 1);
        $this->assertDatabaseCount('team_memberships', 1);
        $service->create($actor, $other, ['name' => 'Other game']);
        $this->assertDatabaseCount('team_memberships', 2);
    }

    public function test_database_rejects_duplicate_membership_and_wrong_team_game(): void
    {
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $other = Game::factory()->teamsEnabled()->create();
        $first = app(TeamService::class)->create($actor, $game, ['name' => 'First']);
        $second = Team::factory()->for($game)->create();

        foreach ([
            ['team_id' => $second->id, 'game_id' => $game->id, 'user_id' => $actor->id],
            ['team_id' => $first->id, 'game_id' => $other->id, 'user_id' => Seeded::MEMBER_ID],
        ] as $invalid) {
            try {
                DB::table('team_memberships')->insert($invalid);
                $this->fail('Database must enforce the membership constraint.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('team_memberships_', $exception->getMessage());
            }
        }

        $this->assertDatabaseCount('team_memberships', 1);
    }

    public function test_owner_can_edit_after_pro_expiry_but_cannot_change_identity(): void
    {
        $actor = User::findOrFail(Seeded::ORGANIZER_ID);
        $game = Game::factory()->teamsEnabled()->create();
        $service = app(TeamService::class);
        $team = $service->create($actor, $game, ['name' => 'Before']);
        $actor->meta()->create(['key' => 'isPro', 'value' => json_encode(['isPro' => true, 'expired_at' => now()->subDay()->toDateTimeString()])]);
        $this->assertFalse($actor->fresh()->isVIP());
        $updated = $service->update($actor, $team, ['name' => 'After']);
        $this->assertSame('After', $updated->name);
        $this->assertSame($team->public_id, $updated->public_id);
        $this->assertValidation(fn () => $service->update($actor, $team, ['creator_id' => Seeded::MEMBER_ID]), 'team');

        try {
            $updated->creator_id = Seeded::MEMBER_ID;
            $updated->save();
            $this->fail('Creator must be immutable.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('cannot change', $exception->getMessage());
        }

        $this->assertEquals($actor->id, $team->fresh()->creator_id);
        $this->expectException(AuthorizationException::class);
        $service->create($actor, Game::factory()->teamsEnabled()->create(), ['name' => 'Expired']);
    }

    public function test_other_users_and_admin_cannot_edit_owner_team(): void
    {
        $team = Team::factory()->for(User::findOrFail(Seeded::MEMBER_ID), 'owner')->create();
        $service = app(TeamService::class);
        foreach ([Seeded::VERIFIED_ID, Seeded::GOD_ID] as $id) {
            try {
                $service->update(User::findOrFail($id), $team, ['name' => 'Unauthorized']);
                $this->fail('Cross-team editing must be denied.');
            } catch (AuthorizationException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
        $this->assertSame($team->name, $team->fresh()->name);
    }

    public function test_creation_and_membership_rollback_together(): void
    {
        DB::beginTransaction();
        try {
            $actor = User::findOrFail(Seeded::ORGANIZER_ID);
            $game = Game::factory()->teamsEnabled()->create();
            app(TeamService::class)->create($actor, $game, ['name' => 'Rollback']);
            $this->assertDatabaseCount('teams', 1);
            $this->assertDatabaseCount('team_memberships', 1);
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('team_memberships', 0);
    }

    private function assertValidation(callable $operation, string $key): void
    {
        try {
            $operation();
            $this->fail('Expected validation failure: ' . $key);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors());
        }
    }
}
