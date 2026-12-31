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
            'team_reserve_count' => 2, 'team_refund_percentage' => 100,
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
        foreach (['publish' => 2, 'team_starter_count' => 0, 'team_reserve_count' => -1, 'registration_deadline' => 0] as $field => $value) {
            try {
                TeamCompetitionSettings::validate(array_replace($this->payload(), [$field => $value]));
                $this->fail('Invalid field accepted: '.$field);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($field, $exception->errors());
            }
        }
    }

    public function test_only_supported_public_team_publication_is_allowed(): void
    {
        Game::findOrFail(Seeded::GAME_ID)->forceFill(['teams_enabled' => true, 'publish' => 1])->save();
        $data = array_replace($this->payload(), ['publish' => 1, 'status' => 1, 'entry_price' => 0]);
        TeamCompetitionSettings::validate($data);
        TeamCompetitionSettings::validate(array_replace($data, ['entry_price' => 1000, 'awards' => [1000]]));
        foreach ([
            ['entry_price' => -1], ['awards' => [-1000]], ['hasRetryChances' => 1],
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

    public function test_free_team_submission_approval_enrollment_and_cancellation(): void
    {
        $game = Game::findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled' => true, 'publish' => 1])->saveQuietly();
        $organizer = \App\Models\User::findOrFail(Seeded::ORGANIZER_ID);
        $organizer->meta()->updateOrCreate(['key' => 'identified'], ['value' => '1']);
        $organizer->forceFill(['phone_verified_at' => now()])->saveQuietly();
        $slug = 'free-team-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(10));
        $data = array_replace($this->payload(), [
            'publish' => '1', 'game_type' => 1, 'title' => 'Free team competition',
            'description' => '<p>Free team competition</p>', 'slug' => $slug, 'capacity' => 4,
            'entry_price' => 0, 'team_starter_count' => 2, 'team_reserve_count' => 0,
            'Acceptrules' => '1',
        ]);
        $this->actingAs($organizer);
        $before = $organizer->wallet;
        $quote = $this->postJson(route('dashboard.competitions.prepay'), $data)->assertOk()
            ->assertJsonPath('cost.awards', 0)->assertJsonPath('cost.cancellation', 0)->json('cost.total');
        $this->postJson(route('dashboard.competitions.prepay'), array_replace($data, ['entry_price' => -1000]))
            ->assertUnprocessable()->assertJsonValidationErrors('entry_price');
        $response = $this->post(route('dashboard.competitions.store'), $data);
        $response->assertSessionHasNoErrors();
        $competition = Competition::where('slug', $slug)->sole();
        $response->assertRedirect(route('dashboard.competitions.edit', $competition->id));
        $this->assertTrue($competition->isPendingApproval());
        $this->assertSame(100, (int) $competition->team_refund_percentage);
        $this->assertFalse($competition->isVisible());
        $this->assertEquals($before - $quote, $organizer->fresh()->wallet);
        $this->assertDatabaseMissing('frozen_assets', ['competition_id' => $competition->id]);
        $this->assertDatabaseMissing('team_competition_award_funds', ['competition_id' => $competition->id]);
        $this->assertFalse($competition->purchasable());

        $owner = \App\Models\User::findOrFail(Seeded::MEMBER_ID);
        $team = \App\Models\Team::factory()->for($owner, 'owner')->for($game)->create();
        $starters = array_slice(Seeded::PLAYER_IDS, 0, 2);
        foreach ($starters as $id) {
            $team->members()->attach($id, ['game_id' => $game->id]);
        }
        $registration = app(\App\Services\Competition\TeamCompetitionRegistration::class);
        try {
            $registration->register($owner, $team, $competition, $starters);
            $this->fail('Pending competition accepted enrollment.');
        } catch (ValidationException $exception) {
            $this->assertSame(0, $competition->participants()->count());
        }

        $admin = \App\Models\User::findOrFail(Seeded::GOD_ID);
        $this->actingAs($admin);
        app(\App\Services\Competition\CompetitionApprovalService::class)->approve($competition, $admin);
        $this->assertTrue($competition->fresh()->isVisible());
        $wallet = $owner->wallet;
        $participant = $registration->register($owner, $team, $competition, $starters);
        $this->assertTrue($participant->isTeam());
        $this->assertEquals($wallet, $owner->fresh()->wallet);
        $this->assertDatabaseMissing('team_competition_payments', ['participant_id' => $participant->id]);

        app(\App\Services\Competition\TeamCompetitionCancellation::class)->cancel($organizer, $competition, 'Test cancellation');
        $this->assertSame(\App\Enums\CompetitionStatus::CANCELED, (int) $competition->fresh()->status);
        $this->assertEquals($wallet, $owner->fresh()->wallet);
        $this->assertDatabaseMissing('frozen_assets', ['competition_id' => $competition->id]);
    }

    public function test_paid_team_submission_funds_prizes_and_rejection_restores_exact_balance(): void
    {
        Game::findOrFail(Seeded::GAME_ID)->forceFill(['teams_enabled' => true, 'publish' => 1])->saveQuietly();
        $organizer = \App\Models\User::findOrFail(Seeded::ORGANIZER_ID);
        $organizer->meta()->updateOrCreate(['key' => 'identified'], ['value' => '1']);
        $organizer->forceFill(['phone_verified_at' => now(), 'wallet' => '300001'])->saveQuietly();
        $slug = 'paid-team-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(10));
        $data = array_replace($this->payload(), [
            'publish' => '1', 'game_type' => 1, 'title' => 'Paid team competition',
            'description' => '<p>Paid team competition</p>', 'slug' => $slug, 'capacity' => 4,
            'entry_price' => 1000, 'awards' => [1000], 'team_starter_count' => 2,
            'team_reserve_count' => 0, 'Acceptrules' => '1',
        ]);
        $this->actingAs($organizer);
        // Explicitly set the policy under test rather than assuming a seeded VIP limit.
        $awardLimit = $organizer->isVIP() ? 'VIPMaxAwards' : 'regularMaxAwards';
        $option = \App\Models\Options::where('key', $awardLimit)->firstOrFail();
        $option->update(['value' => '500']);
        $this->assertSame(500.0, app(\App\Services\Vip\VIPService::class)->getMaxTotalAwards());
        $this->postJson(route('dashboard.competitions.prepay'), array_replace($data, ['maxTotalAwards' => 999999]))
            ->assertUnprocessable()->assertJsonValidationErrors('awards');
        $option->update(['value' => '2000']);
        $this->assertSame(2000.0, app(\App\Services\Vip\VIPService::class)->getMaxTotalAwards());
        $this->postJson(route('dashboard.competitions.prepay'), array_replace($data, ['awards' => [3000]]))
            ->assertUnprocessable()->assertJsonValidationErrors('awards');
        app(\App\Services\Team\TeamSettings::class)->updateDefaults(\App\Models\User::findOrFail(Seeded::GOD_ID), ['competition_refund_percentage'=>37]);
        $this->postJson(route('dashboard.competitions.prepay'), array_replace($data, ['team_refund_policy_quote'=>100]))
            ->assertUnprocessable()->assertJsonValidationErrors('team_refund_policy_quote');
        $quote = $this->postJson(route('dashboard.competitions.prepay'), $data)->assertOk()
            ->assertJsonPath('team_refund_policy_quote', 37)->assertJsonPath('cost.awards', 1000)->assertJsonPath('cost.cancellation', 0)->json('cost.total');
        $this->post(route('dashboard.competitions.store'), $data)->assertSessionHasNoErrors();
        $competition = Competition::where('slug', $slug)->sole();
        $this->assertTrue($competition->isPendingApproval());
        $this->assertFalse($competition->purchasable());
        $this->assertSame(37, (int) $competition->team_refund_percentage);
        app(\App\Services\Team\TeamSettings::class)->updateDefaults(\App\Models\User::findOrFail(Seeded::GOD_ID), ['competition_refund_percentage'=>0]);
        $this->assertSame(37, (int) $competition->fresh()->team_refund_percentage);
        $this->assertSame((string) (300001 - $quote), (string) $organizer->fresh()->wallet);
        $this->assertDatabaseHas('team_competition_award_funds', [
            'competition_id' => $competition->id, 'amount' => 1000, 'status' => 'held',
        ]);
        $this->assertDatabaseMissing('frozen_assets', ['competition_id' => $competition->id]);

        $admin = \App\Models\User::findOrFail(Seeded::GOD_ID);
        $this->actingAs($admin);
        app(\App\Services\Competition\CompetitionApprovalService::class)->reject($competition, $admin, 'Test rejection');
        $this->assertTrue($competition->fresh()->isRejected());
        $this->assertSame('300001', (string) $organizer->fresh()->wallet);
        $this->assertDatabaseHas('team_competition_award_funds', [
            'competition_id' => $competition->id, 'status' => 'refunded',
        ]);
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
        $this->assertSame(100, (int) $fresh->team_refund_percentage);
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
        $this->assertNull(session()->getOldInput('team_refund_percentage'));
        $response->assertDontSee('name="team_refund_percentage"', false)->assertSee('سیاست مدیریت');
        $response->assertSeeInOrder(['id="ct-game"', 'id="ct-team-availability"', 'data-ct-team-settings', 'name="is_team"', 'name="team_starter_count"', 'name="team_reserve_count"'], false)
            ->assertSee('شیوه شرکت در مسابقه')
            ->assertSee('تعداد بازیکنان ذخیره تیم')
            ->assertDontSee('حداکثر تعداد بازیکنان ذخیره تیم')
            ->assertSee('data-ct-team-availability', false)
            ->assertSee('name="team_starter_count"', false)
            ->assertSee('function validateTeamSettings()', false);

        session()->forget('_old_input');
        $draft->forceFill(['is_team' => 0])->saveQuietly();
        $this->get(route('dashboard.competitions.edit', $draft->id))
            ->assertOk()->assertSee('data-ct-team-field', false)
            ->assertSee('name="is_team"', false);
        $this->assertSame(0, (int) session()->getOldInput('is_team'));
    }

    public function test_server_policy_ignores_organizer_input_and_rejects_stale_publication_quote(): void
    {
        Game::findOrFail(Seeded::GAME_ID)->forceFill(['teams_enabled'=>true,'publish'=>1])->saveQuietly();
        $settings = app(\App\Services\Team\TeamSettings::class);
        $admin = \App\Models\User::findOrFail(Seeded::GOD_ID);
        $data = array_replace($this->payload(), ['publish'=>1, 'entry_price'=>1000]);
        foreach ([0, 37, 100] as $rate) {
            $settings->updateDefaults($admin, ['competition_refund_percentage'=>$rate]);
            TeamCompetitionSettings::validate(array_replace($data, ['team_refund_percentage'=>999]));
            $this->assertSame($rate, TeamCompetitionSettings::attributes($data)['team_refund_percentage']);
        }
        $this->expectException(ValidationException::class);
        TeamCompetitionSettings::validate(array_replace($data, ['team_refund_policy_quote'=>37]));
    }

    public function test_draft_policy_is_replaced_at_publication_without_mutating_previous_contract(): void
    {
        $settings = app(\App\Services\Team\TeamSettings::class);
        $admin = \App\Models\User::findOrFail(Seeded::GOD_ID);
        $game = Game::findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled'=>true,'publish'=>1])->saveQuietly();
        $owner = \App\Models\User::findOrFail(Seeded::ORGANIZER_ID);
        $owner->meta()->updateOrCreate(['key'=>'identified'],['value'=>'1']);
        $owner->forceFill(['phone_verified_at'=>now(),'wallet'=>1000000])->saveQuietly();
        $draft = Competition::findOrFail(Seeded::COMPETITION_DRAFT);
        $draft->forceFill(['is_team'=>1,'team_starter_count'=>2,'team_reserve_count'=>0,'team_refund_percentage'=>50])->saveQuietly();
        $old = Competition::findOrFail(Seeded::COMPETITION_OPEN);
        $old->forceFill(['is_team'=>1,'team_refund_percentage'=>25])->saveQuietly();
        $settings->updateDefaults($admin,['competition_refund_percentage'=>0]);
        $slug = 'policy-draft-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(10));
        $data = array_replace($this->payload(), [
            'publish'=>'1','game_type'=>1,'title'=>'Policy draft','description'=>'<p>Policy draft</p>',
            'slug'=>$slug,'capacity'=>4,'entry_price'=>0,'team_starter_count'=>2,'team_reserve_count'=>0,
            'draft'=>$draft->id,'Acceptrules'=>'1','team_refund_policy_quote'=>0,'team_refund_percentage'=>100,
        ]);
        $this->actingAs($owner)->post(route('dashboard.competitions.store'),$data)->assertSessionHasNoErrors();
        $published = Competition::where('slug',$slug)->sole();
        $this->assertSame(0,(int) $published->team_refund_percentage);
        $this->assertSame(25,(int) $old->fresh()->team_refund_percentage);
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
