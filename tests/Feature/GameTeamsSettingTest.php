<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\Support\Seeded;
use Tests\TestCase;

class GameTeamsSettingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_new_and_existing_games_default_to_disabled(): void
    {
        $this->assertFalse(Game::findOrFail(Seeded::GAME_ID)->teams_enabled);

        $this->actingAs(User::findOrFail(Seeded::GOD_ID));
        $this->post(route('admin.games.store'), $this->payload('teams-default'))
            ->assertSessionHasNoErrors();

        $this->assertFalse(Game::where('slug', 'teams-default')->firstOrFail()->teams_enabled);
        $id = DB::table('games')->insertGetId(['name' => 'Database default', 'slug' => 'teams-db-default']);
        $this->assertFalse(Game::findOrFail($id)->teams_enabled);
    }

    public function test_authorized_admin_can_create_enable_disable_and_preserve_setting(): void
    {
        $admin = User::findOrFail(Seeded::STAFF_NONE_ID);
        $admin->givePermissionTo(
            Permission::findOrCreate('admin.games.store', 'web'),
            Permission::findOrCreate('admin.games.update', 'web')
        );
        $this->actingAs($admin);

        $this->post(route('admin.games.store'), $this->payload('teams-enabled') + ['teams_enabled' => '1'])
            ->assertSessionHasNoErrors();
        $game = Game::where('slug', 'teams-enabled')->firstOrFail();
        $this->assertTrue($game->teams_enabled);
        $url = route('admin.games.update', $game->id);

        $this->post($url, $this->payload($game->slug))->assertSessionHasNoErrors();
        $this->assertTrue($game->fresh()->teams_enabled);

        $this->post($url, $this->payload($game->slug) + ['teams_enabled' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($game->fresh()->teams_enabled);

        $this->post($url, $this->payload($game->slug) + ['teams_enabled' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($game->fresh()->teams_enabled);
    }

    public function test_invalid_values_are_rejected_without_writing(): void
    {
        $this->actingAs(User::findOrFail(Seeded::GOD_ID));
        $game = Game::findOrFail(Seeded::GAME_ID);

        foreach (['yes', '2', null, ['1']] as $invalid) {
            $this->post(route('admin.games.store'), $this->payload('teams-invalid') + ['teams_enabled' => $invalid])
                ->assertSessionHasErrors('teams_enabled');
            $this->assertDatabaseMissing('games', ['slug' => 'teams-invalid']);

            $this->post(route('admin.games.update', $game->id), $this->payload($game->slug) + ['teams_enabled' => $invalid])
                ->assertSessionHasErrors('teams_enabled');
            $this->assertFalse($game->fresh()->teams_enabled);
        }
    }

    public function test_guest_member_and_staff_without_permissions_cannot_change_setting(): void
    {
        $game = Game::findOrFail(Seeded::GAME_ID);
        foreach ([null, Seeded::MEMBER_ID, Seeded::STAFF_NONE_ID] as $userId) {
            if ($userId !== null) {
                $this->actingAs(User::findOrFail($userId));
            }
            $this->post(route('admin.games.store'), $this->payload('teams-forbidden') + ['teams_enabled' => '1'])
                ->assertRedirect();
            $this->post(route('admin.games.update', $game->id), $this->payload($game->slug) + ['teams_enabled' => '1'])
                ->assertRedirect();
            $this->assertDatabaseMissing('games', ['slug' => 'teams-forbidden']);
            $this->assertFalse($game->fresh()->teams_enabled);
        }
    }

    public function test_internal_setting_does_not_change_existing_game_serialization(): void
    {
        $game = Game::findOrFail(Seeded::GAME_ID);
        $this->assertArrayNotHasKey('teams_enabled', $game->toArray());
        $this->assertFalse($game->teams_enabled);
    }

    public function test_admin_game_forms_contain_the_setting(): void
    {
        $this->actingAs(User::findOrFail(Seeded::GOD_ID));

        $this->get(route('admin.games.add'))->assertOk()->assertSee('name="teams_enabled"', false);
        $this->get(route('admin.games.edit', Seeded::GAME_ID))->assertOk()->assertSee('name="teams_enabled"', false);
    }

    private function payload(string $slug): array
    {
        return [
            'title' => 'Teams setting test game',
            'slug' => $slug,
            'publish' => '1',
            'winRank' => '1',
            'loseRank' => '1',
            'drawRank' => '1',
            'gallery' => '[]',
            'rules' => 'Test rules',
        ];
    }
}
