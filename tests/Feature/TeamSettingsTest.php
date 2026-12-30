<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Options;
use App\Models\User;
use App\Services\Team\TeamSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamSettingsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_defaults_and_game_overrides_are_independent_and_reversible(): void
    {
        $settings = app(TeamSettings::class);
        $actor = User::findOrFail(Seeded::GOD_ID);
        $game = Game::findOrFail(Seeded::GAME_ID);
        $other = Game::factory()->create();

        $this->assertSame([
            'max_teams_created' => 6,
            'max_members' => 32,
            'renewal_grace_days' => 7,
            'annual_fee_min' => 100000,
            'annual_fee_max' => 2000000,
            'competition_refund_percentage' => 100,
        ], $settings->forGame($game));

        $settings->setGameOverrides($actor, $game, ['max_members' => '48']);
        $settings->updateDefaults($actor, ['max_members' => 40, 'renewal_grace_days' => 10]);
        $this->assertSame(48, $settings->forGame($game)['max_members']);
        $this->assertSame(40, $settings->forGame($other)['max_members']);
        $this->assertSame(10, $settings->forGame($game)['renewal_grace_days']);

        $settings->setGameOverrides($actor, $game, []);
        $this->assertSame(40, $settings->forGame($game)['max_members']);
        $this->assertDatabaseCount('team_setting_revisions', 3);
    }

    public function test_history_records_actor_and_old_and_new_values_without_rewriting_past(): void
    {
        $settings = app(TeamSettings::class);
        $actor = User::findOrFail(Seeded::GOD_ID);

        $settings->updateDefaults($actor, ['max_teams_created' => 8]);
        $first = DB::table('team_setting_revisions')->first();
        $settings->updateDefaults($actor, ['max_teams_created' => 9]);
        $settings->updateDefaults($actor, ['max_teams_created' => 9]);

        $this->assertDatabaseCount('team_setting_revisions', 2);
        $this->assertEquals($actor->id, $first->actor_id);
        $this->assertSame('teams.settings.defaults', $first->scope);
        $this->assertSame(6, json_decode($first->old_values, true)['max_teams_created']);
        $this->assertSame(8, json_decode($first->new_values, true)['max_teams_created']);
        $this->assertEquals($first, DB::table('team_setting_revisions')->find($first->id));
        $this->assertSame(9, $settings->defaults()['max_teams_created']);
    }

    public function test_invalid_changes_do_not_write_settings_or_history(): void
    {
        $settings = app(TeamSettings::class);
        $actor = User::findOrFail(Seeded::GOD_ID);
        $game = Game::findOrFail(Seeded::GAME_ID);

        foreach ([
            ['max_members' => 0],
            ['max_members' => true],
            ['max_members' => 1.5],
            ['max_members' => null],
            ['annual_fee_min' => 3000000],
            ['unexpected_key' => 10],
            ['competition_refund_percentage' => -1],
            ['competition_refund_percentage' => 101],
            ['competition_refund_percentage' => 1.5],
        ] as $invalid) {
            try {
                $settings->updateDefaults($actor, $invalid);
                $this->fail('Invalid settings must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }

        try {
            $settings->setGameOverrides($actor, $game, ['renewal_grace_days' => 3]);
            $this->fail('Global-only setting cannot be overridden.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        $this->assertSame(32, $settings->forGame($game)['max_members']);
        $this->assertDatabaseCount('team_setting_revisions', 0);
        $this->assertFalse(Options::where('key', 'like', 'teams.settings.%')->exists());
    }

    public function test_members_and_staff_cannot_modify_settings(): void
    {
        $settings = app(TeamSettings::class);
        $game = Game::findOrFail(Seeded::GAME_ID);
        foreach ([Seeded::MEMBER_ID, Seeded::STAFF_NONE_ID, Seeded::STAFF_ID] as $id) {
            $actor = User::findOrFail($id);
            foreach ([
                fn () => $settings->updateDefaults($actor, ['max_members' => 48]),
                fn () => $settings->setGameOverrides($actor, $game, ['max_members' => 48]),
            ] as $operation) {
                try {
                    $operation();
                    $this->fail('Unauthorized settings write.');
                } catch (AuthorizationException $exception) {
                    $this->assertNotEmpty($exception->getMessage());
                }
            }
        }

        $this->assertDatabaseCount('team_setting_revisions', 0);
        $this->assertFalse(Options::where('key', 'like', 'teams.settings.%')->exists());
    }

    public function test_refund_policy_is_global_admin_only_and_audited(): void
    {
        $settings = app(TeamSettings::class);
        $admin = User::findOrFail(Seeded::GOD_ID);
        $game = Game::findOrFail(Seeded::GAME_ID);
        $url = route('admin.teams.settings.save');
        $this->assertSame(100, $settings->defaults()['competition_refund_percentage']);
        $this->actingAs($admin)->get(route('admin.teams.settings'))->assertOk()
            ->assertSee('settings[competition_refund_percentage]', false);
        foreach ([0, 37, 100] as $rate) {
            $this->post($url, ['revision'=>$settings->revision(), 'settings'=>['competition_refund_percentage'=>$rate]])
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($rate, $settings->forGame($game)['competition_refund_percentage']);
        }
        $this->assertDatabaseCount('team_setting_revisions', 3);
        $this->postJson($url, ['game_id'=>$game->id, 'revision'=>$settings->revision($game),
            'settings'=>['competition_refund_percentage'=>50]])->assertUnprocessable();
        $this->actingAs(User::findOrFail(Seeded::MEMBER_ID))->postJson($url, [
            'revision'=>$settings->revision(), 'settings'=>['competition_refund_percentage'=>10],
        ])->assertForbidden();
        $this->assertSame(100, $settings->defaults()['competition_refund_percentage']);
    }

    public function test_settings_and_history_roll_back_together(): void
    {
        $settings = app(TeamSettings::class);
        $actor = User::findOrFail(Seeded::GOD_ID);

        DB::beginTransaction();
        try {
            $settings->updateDefaults($actor, ['max_members' => 45]);
            $this->assertDatabaseCount('team_setting_revisions', 1);
            $this->assertSame(45, $settings->defaults()['max_members']);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('team_setting_revisions', 0);
        $this->assertSame(32, $settings->defaults()['max_members']);
    }
}
