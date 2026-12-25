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

    public function test_publication_and_invalid_counts_are_rejected(): void
    {
        Game::findOrFail(Seeded::GAME_ID)->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        foreach (['publish' => 1, 'team_starter_count' => 0, 'team_reserve_count' => -1, 'team_refund_percentage' => 101, 'registration_deadline' => 0] as $field => $value) {
            try {
                TeamCompetitionSettings::validate(array_replace($this->payload(), [$field => $value]));
                $this->fail('Invalid field accepted: '.$field);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($field, $exception->errors());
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

    public function test_team_competition_is_not_purchasable(): void
    {
        $competition = new Competition(['is_team' => 1]);
        $this->assertFalse($competition->purchasable());
    }
}
