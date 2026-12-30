<?php

namespace Tests\Feature;

use App\Models\Competition\Competition;
use App\Models\Game;
use App\Services\Competition\TeamCompetitionSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamCompetitionSettingsTest extends TestCase
{
    use DatabaseTransactions;

    private function payload(): array
    {
        return [
            'is_team' => '1', 'game_id' => Seeded::GAME_ID, 'publish' => 0,
            'team_starter_count' => 5, 'team_reserve_count' => 2,
            'team_refund_percentage' => 50,
            'registration_deadline' => now()->addDay()->timestamp,
            'start_at' => now()->addDays(2)->timestamp,
        ];
    }

    public function test_enabled_game_accepts_draft_settings(): void
    {
        Game::findOrFail(Seeded::GAME_ID)->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        TeamCompetitionSettings::validate($this->payload());
        $this->assertSame([
            'is_team' => 1, 'team_starter_count' => 5,
            'team_reserve_count' => 2, 'team_refund_percentage' => 50,
        ], TeamCompetitionSettings::attributes($this->payload()));
    }

    public function test_disabled_game_is_rejected(): void
    {
        Game::findOrFail(Seeded::GAME_ID)->forceFill(['teams_enabled' => false])->save();
        $this->expectException(ValidationException::class);
        TeamCompetitionSettings::validate($this->payload());
    }

    public function test_invalid_publication_and_counts_are_rejected(): void
    {
        Game::findOrFail(Seeded::GAME_ID)->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        foreach (['publish' => 2, 'team_starter_count' => 0, 'team_reserve_count' => -1, 'team_refund_percentage' => 101, 'registration_deadline' => 0] as $field => $value) {
            try {
                TeamCompetitionSettings::validate(array_replace($this->payload(), [$field => $value]));
                $this->fail('Invalid field accepted: '.$field);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($field, $exception->errors());
            }
        }
    }

    public function test_only_free_public_team_publication_is_allowed(): void
    {
        Game::findOrFail(Seeded::GAME_ID)->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        $data = array_replace($this->payload(), ['publish' => 1, 'status' => 1, 'entry_price' => 0]);
        TeamCompetitionSettings::validate($data);
        foreach ([
            ['entry_price' => 1000], ['awards' => [1000]], ['hasRetryChances' => 1],
            ['retryChances' => [1000]], ['have_restrictions' => 1], ['is_private' => 1],
            ['want_send_sms' => 1], ['status' => 6],
        ] as $invalid) {
            try {
                TeamCompetitionSettings::validate(array_replace($data, $invalid));
                $this->fail('Unsupported publication accepted');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
    }

    public function test_individual_settings_remain_unchanged(): void
    {
        TeamCompetitionSettings::validate(['publish' => 1]);
        $this->assertSame(['is_team' => 0], TeamCompetitionSettings::attributes(['team_starter_count' => 5]));
    }

    public function test_team_settings_are_persisted_and_individual_columns_remain_nullable(): void
    {
        $competition = Competition::query()->firstOrFail();
        $competition->forceFill(TeamCompetitionSettings::attributes($this->payload()))->saveQuietly();
        $fresh = $competition->fresh();
        $this->assertSame(5, (int) $fresh->team_starter_count);
        $this->assertSame(2, (int) $fresh->team_reserve_count);
        $this->assertSame(50, (int) $fresh->team_refund_percentage);
        $this->assertTrue((bool) $fresh->is_team);
        $this->assertFalse($fresh->purchasable());
    }

    public function test_team_draft_form_restores_settings_and_individual_form_disables_them(): void
    {
        $owner = \App\Models\User::findOrFail(Seeded::ORGANIZER_ID);
        // The baseline organizer is Pro, but only the verified member has identity metadata.
        // Satisfy the real creation gate rather than bypassing authorization.
        $owner->meta()->updateOrCreate(['key' => 'identified'], ['value' => '1']);
        $owner->forceFill(['phone_verified_at' => now()])->saveQuietly();
        Game::findOrFail(Seeded::GAME_ID)->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        $draft = Competition::findOrFail(Seeded::COMPETITION_DRAFT);
        $draft->forceFill(TeamCompetitionSettings::attributes($this->payload()))->saveQuietly();

        $response = $this->actingAs($owner)->get(route('dashboard.competitions.edit', $draft->id));
        $response->assertOk()->assertViewIs('frontend.dashboard.create-tournament');
        $this->assertSame(1, (int) session()->getOldInput('is_team'));
        $this->assertSame(5, (int) session()->getOldInput('team_starter_count'));
        $this->assertSame(2, (int) session()->getOldInput('team_reserve_count'));
        $this->assertSame(50, (int) session()->getOldInput('team_refund_percentage'));
        $response->assertSee('data-ct-team-availability', false)
            ->assertSee('name="team_starter_count"', false)
            ->assertSee('function validateTeamSettings()', false);

        session()->forget('_old_input');
        $draft->forceFill(['is_team' => 0])->saveQuietly();
        $this->get(route('dashboard.competitions.edit', $draft->id))
            ->assertOk()->assertSee('data-ct-team-field', false)
            ->assertSee('name="is_team"', false);
        $this->assertSame(0, (int) session()->getOldInput('is_team'));
    }

    public function test_team_draft_rejects_missing_deadline_and_fractional_roster(): void
    {
        Game::findOrFail(Seeded::GAME_ID)->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        foreach (['registration_deadline' => null, 'team_starter_count' => '2.5', 'team_reserve_count' => 65536] as $field => $value) {
            try {
                TeamCompetitionSettings::validate(array_replace($this->payload(), [$field => $value]));
                $this->fail('Invalid field accepted: '.$field);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($field, $exception->errors());
            }
        }
    }

    public function test_team_competition_is_not_purchasable(): void
    {
        $competition = new Competition(['is_team' => 1]);
        $this->assertFalse($competition->purchasable());
    }
}
