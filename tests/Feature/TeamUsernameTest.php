<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamService;
use App\Services\Team\TeamUsernameService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamUsernameTest extends TestCase
{
    use DatabaseTransactions;

    private function service(): TeamService
    {
        return app(TeamService::class);
    }

    private function actor(): User
    {
        return User::findOrFail(Seeded::ORGANIZER_ID);
    }

    private function game(): Game
    {
        return Game::factory()->teamsEnabled()->create();
    }

    private function assertUsernameError(callable $callback, string $key = 'username'): void
    {
        try {
            $callback();
            $this->fail('Expected username validation to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors());
        }
    }

    public function test_creation_generates_username_when_blank_and_preserves_ulid(): void
    {
        $team = $this->service()->create($this->actor(), $this->game(), [
            'name' => 'Auto named team',
            'username' => '   ',
        ]);

        $this->assertMatchesRegularExpression('/\Ateam-[a-z0-9]{8}\z/', $team->username);
        $this->assertTrue(Str::isUlid($team->public_id));
        $this->assertDatabaseHas('teams', ['id' => $team->id, 'username' => $team->username]);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $team->id, 'username' => $team->username]);
        $this->assertSame($team->username, $team->fresh()->username);

        $team->refresh();
        $this->assertSame($team->username, app(TeamUsernameService::class)->ensure($team));
        $this->assertDatabaseCount('team_usernames', 1);
    }

    public function test_creation_accepts_and_normalizes_explicit_username(): void
    {
        $team = $this->service()->create($this->actor(), $this->game(), [
            'name' => 'Explicit team',
            'username' => '  Alpha_Team-1  ',
        ]);

        $this->assertSame('alpha_team-1', $team->username);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $team->id, 'username' => 'alpha_team-1']);
    }

    public function test_legacy_offer_cannot_reserve_or_claim_username_and_direct_creation_can(): void
    {
        $owner = $this->actor();
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $game = $this->game();

        $offer = DB::table('team_creation_offers')->insertGetId([
            'owner_id' => $owner->id, 'member_id' => $member->id, 'game_id' => $game->id,
            'attributes' => json_encode(['name' => 'Offered team', 'username' => 'offered_team'], JSON_THROW_ON_ERROR),
            'status' => 'pending', 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('team_usernames', 0);
        $this->assertUsernameError(fn () => $this->service()->resolveCreation($member, $offer, true), 'offer');
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('team_usernames', 0);
        $this->assertDatabaseHas('team_creation_offers', ['id' => $offer, 'status' => 'pending', 'team_id' => null]);

        $team = $this->service()->create($owner, $game, ['name' => 'Direct team', 'username' => 'offered_team']);
        $this->assertSame('offered_team', $team->username);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $team->id, 'username' => 'offered_team']);
        $this->assertDatabaseHas('team_memberships', ['team_id' => $team->id, 'user_id' => $owner->id]);
        $this->assertUsernameError(fn () => $this->service()->create($owner, $this->game(), [
            'name' => 'Duplicate', 'username' => 'offered_team',
        ]));
        $this->assertDatabaseCount('teams', 1);
        $this->assertDatabaseCount('team_usernames', 1);
    }

    public function test_creation_rejects_invalid_reserved_ulid_like_and_route_collision_usernames(): void
    {
        $actor = $this->actor();
        $game = $this->game();
        $invalid = [
            'ab',
            'bad name',
            '-leading',
            'trailing-',
            'create',
            'dashboard',
            'teams',
            '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            '123456',
            str_repeat('a', 31),
        ];

        foreach ($invalid as $username) {
            $this->assertUsernameError(fn () => $this->service()->create($actor, $game, [
                'name' => 'Rejected '.$username,
                'username' => $username,
            ]));
        }

        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('team_usernames', 0);
    }

    public function test_current_and_historical_names_are_unique_at_database_level(): void
    {
        $actor = $this->actor();
        $first = $this->service()->create($actor, $this->game(), ['name' => 'First', 'username' => 'alpha']);
        $second = $this->service()->create($actor, $this->game(), ['name' => 'Second', 'username' => 'beta']);

        $this->service()->update($actor, $first, ['username' => 'gamma']);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $first->id, 'username' => 'alpha']);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $first->id, 'username' => 'gamma']);

        try {
            DB::table('team_usernames')->insert([
                'team_id' => $second->id,
                'username' => 'alpha',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('The registry unique index must reject duplicate historical names.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('team_usernames_username_unique', $exception->getMessage());
        }

        $this->assertUsernameError(fn () => $this->service()->create($actor, $this->game(), [
            'name' => 'Third',
            'username' => 'alpha',
        ]));
        $this->assertUsernameError(fn () => $this->service()->update($actor, $second, ['username' => 'alpha']));
        $this->assertSame('beta', $second->fresh()->username);
        $this->assertDatabaseCount('teams', 2);
        $this->assertDatabaseCount('team_usernames', 3);
    }

    public function test_owner_can_reselect_own_historical_username_but_others_cannot_claim_it(): void
    {
        $actor = $this->actor();
        $first = $this->service()->create($actor, $this->game(), ['name' => 'First', 'username' => 'alpha']);
        $second = $this->service()->create($actor, $this->game(), ['name' => 'Second', 'username' => 'beta']);

        $this->service()->update($actor, $first, ['username' => 'gamma']);
        $this->service()->update($actor, $first, ['username' => 'alpha']);

        $this->assertSame('alpha', $first->fresh()->username);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $first->id, 'username' => 'alpha']);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $first->id, 'username' => 'gamma']);
        $this->assertDatabaseCount('team_usernames', 3);

        $this->assertUsernameError(fn () => $this->service()->update($actor, $second, ['username' => 'alpha']));
        $this->assertUsernameError(fn () => $this->service()->update($actor, $second, ['username' => 'gamma']));
        $this->assertSame('beta', $second->fresh()->username);
    }

    public function test_rename_and_history_are_atomic_when_rename_fails(): void
    {
        $actor = $this->actor();
        $first = $this->service()->create($actor, $this->game(), ['name' => 'Original name', 'username' => 'alpha']);
        $this->service()->create($actor, $this->game(), ['name' => 'Second', 'username' => 'beta']);

        $this->assertUsernameError(fn () => $this->service()->update($actor, $first, [
            'name' => 'Must roll back',
            'username' => 'create',
        ]));
        $this->assertUsernameError(fn () => $this->service()->update($actor, $first, [
            'name' => 'Must roll back too',
            'username' => 'beta',
        ]));

        $fresh = $first->fresh();
        $this->assertSame('Original name', $fresh->name);
        $this->assertSame('alpha', $fresh->username);
        $this->assertDatabaseCount('team_usernames', 2);
        $this->assertDatabaseMissing('team_usernames', ['team_id' => $first->id, 'username' => 'beta']);
    }

    public function test_only_owner_can_change_username(): void
    {
        $team = $this->service()->create($this->actor(), $this->game(), ['name' => 'Owned', 'username' => 'owned_team']);
        $outsider = User::findOrFail(Seeded::MEMBER_ID);

        try {
            $this->service()->update($outsider, $team, ['username' => 'stolen_team']);
            $this->fail('A non-owner must not change the username.');
        } catch (AuthorizationException) {
            $this->assertSame('owned_team', $team->fresh()->username);
        }
    }

    public function test_direct_model_username_mutation_is_blocked_and_failed_create_leaves_no_orphan(): void
    {
        $team = $this->service()->create($this->actor(), $this->game(), ['name' => 'Direct', 'username' => 'direct_team']);

        try {
            $team->username = 'changed_directly';
            $team->save();
            $this->fail('Direct username mutation must be blocked.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('TeamUsernameService', $exception->getMessage());
        }
        $this->assertSame('direct_team', $team->fresh()->username);

        $this->assertUsernameError(fn () => Team::factory()->create(['username' => 'direct_team']));
        $this->assertDatabaseCount('teams', 1);
        $this->assertDatabaseCount('team_usernames', 1);
    }

    public function test_legacy_team_without_username_is_backfilled_by_ensure(): void
    {
        $game = $this->game();
        $id = DB::table('teams')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'game_id' => $game->id,
            'owner_id' => Seeded::ORGANIZER_ID,
            'creator_id' => Seeded::ORGANIZER_ID,
            'name' => 'Legacy team',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $team = Team::query()->findOrFail($id);
        $this->assertNull($team->username);

        $username = app(TeamUsernameService::class)->ensure($team);

        $this->assertMatchesRegularExpression('/\Ateam-[a-z0-9]{8}\z/', $username);
        $this->assertSame($username, $team->fresh()->username);
        $this->assertDatabaseHas('team_usernames', ['team_id' => $id, 'username' => $username]);
    }
}
