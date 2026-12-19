<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class TeamIdentityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_team_has_numeric_identity_a_public_ulid_and_independent_owner(): void
    {
        $team = Team::factory()->create();
        $second = Team::factory()->for($team->game)->for($team->owner, 'owner')->create();

        $this->assertIsInt($team->id);
        $this->assertTrue(Str::isUlid($team->public_id));
        $this->assertNotSame($team->public_id, $second->public_id);
        $this->assertTrue($team->game->teams_enabled);
        $this->assertTrue($team->game->teams()->whereKey($team->id)->exists());
        $this->assertTrue($team->owner->ownedTeams()->whereKey($second->id)->exists());
        $this->assertSame($team->game_id, $second->game_id);
        $this->assertSame($team->owner_id, $second->owner_id);
    }

    public function test_team_cannot_change_its_game(): void
    {
        $team = Team::factory()->create();
        $original = $team->game_id;
        $other = Game::factory()->teamsEnabled()->create();

        try {
            $team->update(['game_id' => $other->id]);
            $this->fail('Changing the game must be rejected.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('cannot change', $exception->getMessage());
        }

        $this->assertSame($original, $team->fresh()->game_id);
    }

    public function test_public_identity_is_immutable_and_unique(): void
    {
        $team = Team::factory()->create();
        $original = $team->public_id;

        try {
            $team->public_id = (string) Str::ulid();
            $team->save();
            $this->fail('Changing the public identity must be rejected.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('cannot change', $exception->getMessage());
        }
        $this->assertSame($original, $team->fresh()->public_id);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('teams_public_id_unique');
        DB::table('teams')->insert([
            'public_id' => $original,
            'game_id' => $team->game_id,
            'owner_id' => $team->owner_id,
            'creator_id' => $team->creator_id,
            'name' => 'Duplicate identity',
        ]);
    }

    public function test_database_rejects_missing_game_and_owner(): void
    {
        $team = Team::factory()->create();

        foreach (['game_id', 'owner_id'] as $column) {
            try {
                DB::table('teams')->insert(array_replace([
                    'public_id' => (string) Str::ulid(),
                    'game_id' => $team->game_id,
                    'owner_id' => $team->owner_id,
                    'creator_id' => $team->creator_id,
                    'name' => 'Invalid reference',
                ], [$column => 0]));
                $this->fail('Missing reference must be rejected: ' . $column);
            } catch (QueryException $exception) {
                $this->assertStringContainsString('teams_' . $column . '_foreign', $exception->getMessage());
            }
        }
    }

    public function test_deleting_game_or_owner_cannot_cascade_into_team(): void
    {
        $team = Team::factory()->create();

        foreach (['games' => $team->game_id, 'users' => $team->owner_id] as $table => $id) {
            try {
                DB::table($table)->where('id', $id)->delete();
                $this->fail('Referenced record must be protected: ' . $table);
            } catch (QueryException $exception) {
                $this->assertMatchesRegularExpression($table === 'games' ? '/teams_game_id_foreign/' : '/teams_(owner|creator)_id_foreign/', $exception->getMessage());
            }
        }

        $this->assertDatabaseHas('teams', ['id' => $team->id]);
    }

    public function test_soft_deleted_owner_remains_resolvable_for_history(): void
    {
        $team = Team::factory()->create();
        DB::table('users')->where('id', $team->owner_id)->update(['deleted_at' => now()]);

        $this->assertNull(User::find($team->owner_id));
        $this->assertTrue($team->fresh()->owner->trashed());
    }
}
