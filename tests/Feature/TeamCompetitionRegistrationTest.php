<?php

namespace Tests\Feature;

use App\Enums\TeamCaptainPermission;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Competition\TeamCompetitionRegistration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamCompetitionRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        $game = Game::findOrFail(Seeded::GAME_ID);
        $game->forceFill(['teams_enabled' => true, 'publish' => 1])->saveQuietly();
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->for($game)->create();
        foreach (Seeded::PLAYER_IDS as $id) {
            $team->members()->attach($id, ['game_id' => $game->id]);
        }
        $competition = Competition::findOrFail(Seeded::COMPETITION_OPEN);
        $competition->participants()->delete();
        $competition->meta()->delete();
        $competition->restrictions()->delete();
        $competition->bans()->delete();
        $competition->forceFill([
            'is_team' => 1, 'is_fake' => 0, 'is_public' => 1, 'publish' => 1,
            'entry_price' => 0, 'status' => 1, 'capacity' => 2, 'game_id' => $game->id,
            'start_at' => now()->addDays(2), 'registration_deadline' => now()->addDay(),
            'end_at' => null, 'team_starter_count' => 2, 'team_reserve_count' => 0,
            'team_refund_percentage' => 100,
        ])->saveQuietly();

        return [$owner, $team, $competition];
    }

    public function test_free_withdrawal_is_idempotent_and_releases_capacity(): void
    {
        [$owner,$team,$competition] = $this->fixture();
        $wallet = $owner->wallet;
        $participant = app(TeamCompetitionRegistration::class)->register($owner,$team,$competition,array_slice(Seeded::PLAYER_IDS,0,2));
        $service = app(\App\Services\Competition\TeamCompetitionPayment::class);
        $this->assertSame(0,$service->withdraw($owner,$participant));
        $this->assertSame(0,$service->withdraw($owner,$participant));
        $this->assertSame(4,(int) $participant->fresh()->getRawOriginal('status'));
        $this->assertSame(2,(int) $competition->remainingCapacity());
        $this->assertEquals($wallet,$owner->fresh()->wallet);
        $this->assertDatabaseMissing('team_competition_payments',['participant_id'=>$participant->id]);
        $this->assertSame(0,DB::table('team_roster_locks')->where('team_id',$team->id)->whereNull('released_at')->count());
    }

    public function test_owner_registers_team_with_numeric_id_and_uuid_participant(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $wallet = $owner->wallet;
        $participant = app(TeamCompetitionRegistration::class)->register($owner, $team, $competition, array_slice(Seeded::PLAYER_IDS, 0, 2));
        $this->assertTrue(Str::isUuid($participant->id));
        $this->assertSame('Team', $participant->participant_type);
        $this->assertSame((int) $team->id, (int) $participant->participant_id);
        $this->assertTrue($participant->fresh()->participant->is($team));
        $this->assertTrue($participant->fresh()->team->is($team));
        $this->assertNull($participant->user);
        $this->assertNull($participant->unregistered);
        $this->assertSame($team->name, $participant->displayName());
        $this->assertSame(1, (int) $competition->remainingCapacity());
        $this->assertEquals($wallet, $owner->fresh()->wallet);
        $this->expectException(ValidationException::class);
        app(TeamCompetitionRegistration::class)->register($owner, $team, $competition, array_slice(Seeded::PLAYER_IDS, 0, 2));
    }

    public function test_outsider_cannot_register(): void
    {
        [, $team, $competition] = $this->fixture();
        $this->expectException(AuthorizationException::class);
        app(TeamCompetitionRegistration::class)->register(User::findOrFail(Seeded::VERIFIED_ID), $team, $competition, array_slice(Seeded::PLAYER_IDS, 0, 2));
    }

    public function test_explicit_captain_permission_is_required(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $captain = User::findOrFail(Seeded::PLAYER_IDS[0]);
        $team->members()->updateExistingPivot($captain->id, [
            'game_id' => $team->game_id, 'captain_priority' => 1,
            'captain_permissions' => json_encode([]),
        ]);
        try {
            app(TeamCompetitionRegistration::class)->register($captain, $team, $competition, array_slice(Seeded::PLAYER_IDS, 0, 2));
            $this->fail('Unauthorized captain registered.');
        } catch (AuthorizationException) {
            $this->assertSame(0, $competition->participants()->count());
        }
        DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $captain->id)
            ->update(['captain_permissions' => json_encode([TeamCaptainPermission::RegisterCompetition->value])]);
        $this->assertTrue(app(TeamCompetitionRegistration::class)->register($captain, $team, $competition, array_slice(Seeded::PLAYER_IDS, 0, 2))->isTeam());
    }

    public function test_paid_closed_individual_and_full_competitions_are_rejected(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        foreach ([
            ['entry_price' => 100], ['registration_deadline' => now()->subMinute()],
            ['is_team' => 0], ['capacity' => 0], ['game_id' => null], ['publish' => 0],
        ] as $invalid) {
            $original = $competition->getRawOriginal();
            $competition->forceFill($invalid)->saveQuietly();
            try {
                app(TeamCompetitionRegistration::class)->register($owner, $team, $competition, array_slice(Seeded::PLAYER_IDS, 0, 2));
                $this->fail('Invalid competition accepted.');
            } catch (ValidationException) {
                $this->assertSame(0, $competition->participants()->count());
            }
            $competition->forceFill(array_intersect_key($original, $invalid))->saveQuietly();
        }
    }

    public function test_paid_enrollment_and_withdrawal_use_original_payer_and_policy(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $owner->forceFill(['wallet' => 100000])->saveQuietly();
        $competition->forceFill(['entry_price' => 20000, 'team_refund_percentage' => 50])->saveQuietly();
        $registration = app(TeamCompetitionRegistration::class);
        $ids = array_slice(Seeded::PLAYER_IDS, 0, 2);
        foreach ([[20001, 50, $ids], [20000, 50, [$ids[0], $ids[0]]]] as [$amount, $percentage, $players]) {
            try {
                $registration->registerPaid($owner, $team, $competition, $players, [], $amount, $percentage);
                $this->fail('Invalid payment accepted.');
            } catch (ValidationException) {
                $this->assertSame(100000, (int) $owner->fresh()->wallet);
                $this->assertDatabaseCount('team_competition_payments', 0);
                $this->assertSame(0, $competition->participants()->count());
            }
        }
        $participant = $registration->registerPaid($owner, $team, $competition, $ids, [], 20000, 50);
        $this->assertSame(80000, (int) $owner->fresh()->wallet);
        $this->assertDatabaseHas('team_competition_payments', ['participant_id' => $participant->id, 'payer_id' => $owner->id, 'amount' => 20000, 'refund_percentage' => 50, 'status' => 'held']);
        $competition->forceFill(['team_refund_percentage' => 100])->saveQuietly();
        $service = app(\App\Services\Competition\TeamCompetitionPayment::class);
        $this->assertSame(10000, $service->withdraw($owner, $participant));
        $this->assertSame(10000, $service->withdraw($owner, $participant));
        $this->assertSame(90000, (int) $owner->fresh()->wallet);
        $this->assertDatabaseHas('team_competition_payments', ['participant_id' => $participant->id, 'refunded_amount' => 10000, 'status' => 'withdrawn']);
        $this->assertSame(0, DB::table('team_roster_locks')->whereNull('released_at')->count());
        $this->assertSame(2, DB::table('wallet_transactions')->where('transactionable_id', $competition->id)
            ->whereIn('description', ['استرداد ورودی مسابقه تیمی', 'پرداخت ورودی مسابقه تیمی'])->count());
    }

    public function test_withdrawal_at_zero_and_full_refund_uses_persisted_contract(): void
    {
        foreach ([0, 100] as $rate) {
            DB::beginTransaction();
            try {
                [$owner, $team, $competition] = $this->fixture();
                $owner->forceFill(['wallet'=>100001])->saveQuietly();
                $competition->forceFill(['entry_price'=>20000,'team_refund_percentage'=>$rate])->saveQuietly();
                $participant = app(TeamCompetitionRegistration::class)->registerPaid($owner,$team,$competition,
                    array_slice(Seeded::PLAYER_IDS,0,2),[],20000,$rate);
                app(\App\Services\Team\TeamSettings::class)->updateDefaults(User::findOrFail(Seeded::GOD_ID),
                    ['competition_refund_percentage'=>100-$rate]);
                $expected = intdiv(20000*$rate,100);
                $payments = app(\App\Services\Competition\TeamCompetitionPayment::class);
                $this->assertSame($expected,$payments->withdraw($owner,$participant));
                $this->assertSame($expected,$payments->withdraw($owner,$participant));
                $this->assertSame(80001+$expected,(int) $owner->fresh()->wallet);
                $this->assertDatabaseHas('team_competition_payments',['participant_id'=>$participant->id,'refund_percentage'=>$rate,'refunded_amount'=>$expected]);
            } finally {
                DB::rollBack();
            }
        }
    }

    public function test_personal_entry_and_cancellation_preserve_exact_integer_cash_balance(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $owner->forceFill(['wallet' => '100001'])->saveQuietly();
        $competition->forceFill(['entry_price' => 20000, 'team_refund_percentage' => 50])->saveQuietly();
        $participant = app(TeamCompetitionRegistration::class)->registerPaid($owner, $team, $competition,
            array_slice(Seeded::PLAYER_IDS, 0, 2), [], 20000, 50);
        $this->assertSame('80001', (string) $owner->fresh()->wallet);
        $this->assertSame(10000, app(\App\Services\Competition\TeamCompetitionPayment::class)->withdraw($owner, $participant));
        $this->assertSame('90001', (string) $owner->fresh()->wallet);
        $organizer = User::findOrFail($competition->user_id);
        $service = app(\App\Services\Competition\TeamCompetitionCancellation::class);
        $result = $service->cancel($organizer, $competition, 'لغو');
        $this->assertSame($result, $service->cancel($organizer, $competition, 'لغو'));
        $this->assertSame('100001', (string) $owner->fresh()->wallet);
    }

    public function test_legacy_frozen_assets_block_free_and_paid_team_enrollment_without_mutation(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $owner->forceFill(['wallet' => '100001'])->saveQuietly();
        $id = DB::table('frozen_assets')->insertGetId([
            'competition_id' => $competition->id, 'user_id' => $competition->user_id,
            'amount' => '1000', 'type' => \App\Enums\FrozenAssetTypes::CANCELLATION_PRICE,
            'status' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $registration = app(TeamCompetitionRegistration::class);
        $ids = array_slice(Seeded::PLAYER_IDS, 0, 2);
        $transactions = DB::table('wallet_transactions')->count();
        foreach ([0, 20000] as $amount) {
            $competition->forceFill(['entry_price' => $amount])->saveQuietly();
            try {
                if ($amount === 0) {
                    $registration->register($owner, $team, $competition, $ids);
                } else {
                    $registration->registerPaid($owner, $team, $competition, $ids, [], $amount, 100);
                }
                $this->fail('Legacy escrow was accepted in team enrollment.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('awards', $exception->errors());
                $this->assertSame('100001', (string) $owner->fresh()->wallet);
                $this->assertSame(0, $competition->participants()->count());
                $this->assertDatabaseCount('team_competition_payments', 0);
                $this->assertSame($transactions, DB::table('wallet_transactions')->count());
                $this->assertDatabaseHas('frozen_assets', ['id' => $id, 'amount' => '1000', 'status' => 1]);
                $this->assertSame(0, DB::table('team_roster_locks')->where('team_id', $team->id)->whereNull('released_at')->count());
            }
        }
    }

    public function test_team_funded_entry_requires_explicit_delegation_and_refunds_original_team(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $captain = User::findOrFail(Seeded::PLAYER_IDS[0]);
        $team->members()->updateExistingPivot($captain->id, ['captain_priority' => 1,
            'captain_permissions' => json_encode([TeamCaptainPermission::RegisterCompetition->value])]);
        $competition->forceFill(['entry_price' => 20000, 'team_refund_percentage' => 50])->saveQuietly();
        $wallet = $captain->wallet;
        $ledger = app(\App\Services\Team\Finance\TeamWalletLedger::class);
        $ledger->credit($team, $owner, 100000, \App\Services\Team\Finance\PaymentOrigin::personal((int) $owner->id), 'fixture', 'fixture');
        $registration = app(TeamCompetitionRegistration::class);
        $ids = array_slice(Seeded::PLAYER_IDS, 0, 2);
        config(['teams.competition_team_funding' => false]);
        try {
            $registration->registerTeamFunded($owner, $team, $competition, $ids, [], 20000, 50);
            $this->fail('Unapproved team funding enabled.');
        } catch (AuthorizationException) {
            $this->assertSame(0, $competition->participants()->count());
        }
        config(['teams.competition_team_funding' => true]);
        try {
            $registration->registerTeamFunded($captain, $team, $competition, $ids, [], 20000, 50);
            $this->fail('Registration permission spent team funds.');
        } catch (AuthorizationException) {
            $this->assertSame(0, $competition->participants()->count());
        }
        $team->members()->updateExistingPivot($captain->id, ['captain_permissions' => json_encode([
            TeamCaptainPermission::RegisterCompetition->value, TeamCaptainPermission::SpendCompetitionWallet->value,
        ])]);
        $participant = $registration->registerTeamFunded($captain, $team, $competition, $ids, [], 20000, 50);
        $this->assertDatabaseHas('team_competition_payments', ['participant_id' => $participant->id,
            'source_kind' => 'team', 'source_team_id' => $team->id, 'debit_id' => null, 'payer_id' => $captain->id]);
        $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 80000]);
        $payment = app(\App\Services\Competition\TeamCompetitionPayment::class);
        $this->assertSame(10000, $payment->withdraw($captain, $participant));
        $this->assertSame(10000, $payment->withdraw($captain, $participant));
        $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 90000]);
        $organizer = User::findOrFail($competition->user_id);
        $cancel = app(\App\Services\Competition\TeamCompetitionCancellation::class);
        $result = $cancel->cancel($organizer, $competition, 'لغو');
        $this->assertSame(['participants' => 1, 'refunded' => 10000], $result);
        $this->assertSame($result, $cancel->cancel($organizer, $competition, 'لغو'));
        $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 100000]);
        $this->assertEquals($wallet, $captain->fresh()->wallet);
        $this->assertDatabaseCount('team_wallet_entries', 4);
    }

    public function test_cancellation_refunds_remaining_amount_to_original_payer_once(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $owner->forceFill(['wallet' => 100000])->saveQuietly();
        $competition->forceFill(['entry_price' => 20000, 'team_refund_percentage' => 50])->saveQuietly();
        $participant = app(TeamCompetitionRegistration::class)->registerPaid($owner, $team, $competition,
            array_slice(Seeded::PLAYER_IDS, 0, 2), [], 20000, 50);
        app(\App\Services\Competition\TeamCompetitionPayment::class)->withdraw($owner, $participant);
        $newOwner = User::findOrFail(Seeded::VERIFIED_ID);
        $team->forceFill(['owner_id' => $newOwner->id])->saveQuietly();
        $newWallet = $newOwner->wallet;
        $organizer = User::findOrFail($competition->user_id);
        $service = app(\App\Services\Competition\TeamCompetitionCancellation::class);
        try {
            $service->cancel($newOwner, $competition, 'لغو آزمایشی');
            $this->fail('Unauthorized cancellation.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('team_competition_cancellations', 0);
        }
        $result = $service->cancel($organizer, $competition, 'لغو آزمایشی');
        $this->assertSame(['participants' => 1, 'refunded' => 10000], $result);
        $this->assertSame($result, $service->cancel($organizer, $competition, 'لغو آزمایشی'));
        $this->assertSame(100000, (int) $owner->fresh()->wallet);
        $this->assertEquals($newWallet, $newOwner->fresh()->wallet);
        $this->assertSame(5, (int) $competition->fresh()->status);
        $this->assertDatabaseHas('team_competition_payments', ['participant_id' => $participant->id,
            'status' => 'canceled', 'refunded_amount' => 10000, 'cancellation_refunded_amount' => 10000]);
        $this->assertDatabaseCount('team_competition_cancellations', 1);
    }

    public function test_cancellation_releases_only_this_competition_roster_and_refunds_full_entry(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $owner->forceFill(['wallet' => 100000])->saveQuietly();
        $competition->forceFill(['entry_price' => 20000, 'team_refund_percentage' => 0])->saveQuietly();
        $ids = array_slice(Seeded::PLAYER_IDS, 0, 2);
        $participant = app(TeamCompetitionRegistration::class)->registerPaid($owner, $team, $competition, $ids, [], 20000, 0);
        app(\App\Services\Team\TeamRosterLocks::class)->acquire(User::findOrFail($ids[0]), $team, 'official:another-competition');
        $organizer = User::findOrFail($competition->user_id);
        $result = app(\App\Services\Competition\TeamCompetitionCancellation::class)->cancel($organizer, $competition, 'لغو آزمایشی');
        $this->assertSame(20000, $result['refunded']);
        $this->assertSame(100000, (int) $owner->fresh()->wallet);
        $this->assertDatabaseHas('participants', ['id' => $participant->id, 'status' => 4]);
        $this->assertSame(['official:another-competition'], DB::table('team_roster_locks')->whereNull('released_at')->pluck('roster_reference')->all());
    }

    public function test_corrupt_payment_origin_blocks_withdrawal_and_cancellation_atomically(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $owner->forceFill(['wallet' => 100000])->saveQuietly();
        $competition->forceFill(['entry_price' => 20000, 'team_refund_percentage' => 50])->saveQuietly();
        $participant = app(TeamCompetitionRegistration::class)->registerPaid($owner, $team, $competition,
            array_slice(Seeded::PLAYER_IDS, 0, 2), [], 20000, 50);
        DB::table('team_competition_payments')->where('participant_id', $participant->id)
            ->update(['payer_id' => Seeded::VERIFIED_ID]);
        $organizer = User::findOrFail($competition->user_id);
        foreach ([
            fn () => app(\App\Services\Competition\TeamCompetitionPayment::class)->withdraw($owner, $participant),
            fn () => app(\App\Services\Competition\TeamCompetitionCancellation::class)->cancel($organizer, $competition, 'لغو آزمایشی'),
        ] as $operation) {
            try {
                $operation();
                $this->fail('Corrupt origin accepted.');
            } catch (ValidationException) {
                $this->assertSame(80000, (int) $owner->fresh()->wallet);
                $this->assertSame(1, (int) $competition->fresh()->status);
                $this->assertDatabaseCount('team_competition_cancellations', 0);
                $this->assertSame(2, DB::table('team_roster_locks')->whereNull('released_at')->count());
                $this->assertDatabaseHas('team_competition_payments', ['participant_id' => $participant->id, 'status' => 'held', 'refunded_amount' => 0]);
            }
        }
    }

    public function test_roster_history_and_stale_revision(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $ids = Seeded::PLAYER_IDS;
        $participant = app(TeamCompetitionRegistration::class)->register($owner, $team, $competition, [$ids[0], $ids[1]]);
        $service = app(\App\Services\Competition\TeamCompetitionRoster::class);
        $this->assertSame(2, $service->replace($owner, $team, $competition, $participant, [$ids[2], $ids[3]], [], 1));
        $team->members()->detach($ids[0]);
        $this->assertDatabaseCount('team_competition_roster_revisions', 2);
        $old = DB::table('team_competition_roster_revisions')->where('participant_id', $participant->id)->where('revision', 1)->first();
        $this->assertSame([$ids[0], $ids[1]], json_decode($old->starters, true));
        $this->assertSame(2, DB::table('team_roster_locks')->whereNull('released_at')->count());
        $this->assertSame(2, DB::table('team_roster_locks')->whereNotNull('released_at')->count());
        $this->expectException(ValidationException::class);
        $service->replace($owner, $team, $competition, $participant, [$ids[2], $ids[3]], [], 1);
    }

    public function test_invalid_roster_rolls_back_registration(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        foreach ([[Seeded::PLAYER_IDS[0], Seeded::PLAYER_IDS[0]], [Seeded::PLAYER_IDS[0], Seeded::VERIFIED_ID], [Seeded::PLAYER_IDS[0]]] as $ids) {
            try {
                app(TeamCompetitionRegistration::class)->register($owner, $team, $competition, $ids);
                $this->fail('Invalid roster accepted.');
            } catch (ValidationException) {
                $this->assertSame(0, $competition->participants()->count());
                $this->assertDatabaseCount('team_competition_roster_revisions', 0);
                $this->assertDatabaseCount('team_roster_locks', 0);
            }
        }
    }

    public function test_team_match_result_preserves_personal_ranks_and_records_actual_players(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $ids = Seeded::PLAYER_IDS;
        $otherOwner = User::findOrFail(Seeded::VERIFIED_ID);
        $other = Team::factory()->for($otherOwner, 'owner')->for(Game::findOrFail($team->game_id))->create();
        foreach (array_slice($ids, 2, 2) as $id) {
            $team->members()->detach($id);
            $other->members()->attach($id, ['game_id' => $team->game_id]);
        }
        $registration = app(TeamCompetitionRegistration::class);
        $host = $registration->register($owner, $team, $competition, array_slice($ids, 0, 2));
        $guest = $registration->register($otherOwner, $other, $competition, array_slice($ids, 2, 2));
        $competition->forceFill(['status' => 3, 'start_at' => now()->subHour(), 'registration_deadline' => now()->subDay()])->saveQuietly();
        $match = \App\Models\Competition\Elimination\Matches::create([
            'competition_id' => $competition->id, 'host_id' => $host->id, 'guest_id' => $guest->id,
            'step' => 1, 'start_at' => now()->subMinute(), 'status' => 3,
        ]);
        $organizer = User::findOrFail($competition->user_id);
        $ranks = User::whereIn('id', $ids)->pluck('rank', 'id')->all();
        $service = app(\App\Services\Competition\TeamMatchService::class);
        try {
            $service->settle($owner, $match, 2, 1, array_slice($ids, 0, 2), array_slice($ids, 2, 2));
            $this->fail('Team owner cannot settle a competition result.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('team_match_appearances', 0);
        }
        try {
            $service->settle($organizer, $match, 2, 1, array_slice($ids, 0, 2), [$ids[0], $ids[3]]);
            $this->fail('Cross-team player accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('team_match_appearances', 0);
            $this->assertNull($match->fresh()->end_at);
        }
        $result = $service->settle($organizer, $match, 2, 1, array_slice($ids, 0, 2), array_slice($ids, 2, 2));
        $this->assertSame($host->id, $result->winner);
        $this->assertNotNull($result->end_at);
        $this->assertDatabaseCount('team_match_appearances', 2);
        $this->assertDatabaseCount('team_sporting_results', 1);
        $this->assertDatabaseCount('team_sporting_ratings', 6);
        $this->assertDatabaseCount('team_sporting_rating_events', 6);
        $this->assertDatabaseHas('team_sporting_ratings', ['subject_kind' => 'team', 'subject_id' => $team->id, 'played' => 1, 'wins' => 1]);
        $this->assertDatabaseHas('team_sporting_ratings', ['subject_kind' => 'player', 'subject_id' => $ids[0], 'played' => 1, 'wins' => 1]);
        $this->assertDatabaseHas('team_sporting_ratings', ['subject_kind' => 'player', 'subject_id' => $ids[2], 'played' => 1, 'losses' => 1]);
        $this->assertSame($ranks, User::whereIn('id', $ids)->pluck('rank', 'id')->all());
        $this->assertEqualsCanonicalizing(array_merge($ids, [$owner->id, $otherOwner->id]),
            app(\App\Services\Competition\TeamMatchNotifications::class)->recipients($competition, $result));
        $this->expectException(ValidationException::class);
        $service->settle($organizer, $match, 2, 1, array_slice($ids, 0, 2), array_slice($ids, 2, 2));
    }

    public function test_bilateral_result_proposal_and_dispute(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $ids = Seeded::PLAYER_IDS;
        $otherOwner = User::findOrFail(Seeded::VERIFIED_ID);
        $other = Team::factory()->for($otherOwner, 'owner')->for(Game::findOrFail($team->game_id))->create();
        foreach (array_slice($ids, 2, 2) as $id) {
            $team->members()->detach($id);
            $other->members()->attach($id, ['game_id' => $team->game_id]);
        }
        $registration = app(TeamCompetitionRegistration::class);
        $a = array_slice($ids, 0, 2);
        $b = array_slice($ids, 2, 2);
        $host = $registration->register($owner, $team, $competition, $a);
        $guest = $registration->register($otherOwner, $other, $competition, $b);
        $competition->forceFill(['status' => 3, 'start_at' => now()->subHour(), 'registration_deadline' => now()->subDay()])->saveQuietly();
        $proposals = app(\App\Services\Competition\TeamMatchProposals::class);
        $settlement = app(\App\Services\Competition\TeamMatchService::class);
        $match = \App\Models\Competition\Elimination\Matches::create([
            'competition_id' => $competition->id, 'host_id' => $host->id, 'guest_id' => $guest->id,
            'step' => 1, 'start_at' => now()->subMinute(), 'status' => 3,
        ]);
        $id = $proposals->propose($owner, $match, $host, 2, 1, $a, $b);
        $captain = User::findOrFail($ids[0]);
        DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $captain->id)->update([
            'captain_priority' => 1, 'captain_permissions' => json_encode([TeamCaptainPermission::ManageMatchResults->value]),
        ]);
        foreach ([$owner, $captain] as $actor) {
            try {
                $settlement->acceptProposal($actor, $match, $id);
                $this->fail('Same side accepted the proposal.');
            } catch (AuthorizationException) {
                $this->assertNull($match->fresh()->end_at);
            }
        }
        $proposals->reject($otherOwner, $match, $id, 'Result differs');
        $this->assertDatabaseHas('team_match_result_proposals', ['id' => $id, 'status' => 'disputed', 'reason' => 'Result differs']);
        try {
            $settlement->acceptProposal($otherOwner, $match, $id);
            $this->fail('Disputed proposal accepted.');
        } catch (ValidationException) {
            $this->assertNull($match->fresh()->end_at);
        }
        $organizer = User::findOrFail($competition->user_id);
        $settlement->settle($organizer, $match, 1, 2, $a, $b);
        $this->assertDatabaseHas('team_match_result_proposals', [
            'id' => $id, 'status' => 'resolved', 'responder_id' => $otherOwner->id,
            'resolved_by' => $organizer->id, 'reason' => 'Result differs',
        ]);
        $this->assertSame($guest->id, $match->fresh()->winner);
        $this->assertCount(2, app(\App\Services\Competition\TeamMatchHistory::class)->appearances($match->fresh()));

        $second = \App\Models\Competition\Elimination\Matches::create([
            'competition_id' => $competition->id, 'host_id' => $host->id, 'guest_id' => $guest->id,
            'step' => 2, 'start_at' => now()->subMinute(), 'status' => 3,
        ]);
        $proposalId = $proposals->propose($captain, $second, $host, 2, 1, $a, $b);
        $settlement->acceptProposal($otherOwner, $second, $proposalId);
        $this->assertSame($host->id, $second->fresh()->winner);
        $this->assertDatabaseHas('team_match_result_proposals', ['id' => $proposalId, 'status' => 'accepted']);
    }

    public function test_team_sporting_final_does_not_invoke_financial_finalization(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $ids = Seeded::PLAYER_IDS;
        $otherOwner = User::findOrFail(Seeded::VERIFIED_ID);
        $other = Team::factory()->for($otherOwner, 'owner')->for(Game::findOrFail($team->game_id))->create();
        foreach (array_slice($ids, 2, 2) as $id) {
            $team->members()->detach($id);
            $other->members()->attach($id, ['game_id' => $team->game_id]);
        }
        $registration = app(TeamCompetitionRegistration::class);
        $a = array_slice($ids, 0, 2);
        $b = array_slice($ids, 2, 2);
        $host = $registration->register($owner, $team, $competition, $a);
        $guest = $registration->register($otherOwner, $other, $competition, $b);
        $competition->forceFill(['type' => 1, 'status' => 3, 'start_at' => now()->subHour(),
            'registration_deadline' => now()->subDay()])->saveQuietly();
        $match = \App\Models\Competition\Elimination\Matches::create([
            'competition_id' => $competition->id, 'host_id' => $host->id, 'guest_id' => $guest->id,
            'step' => 1, 'start_at' => now()->subMinute(), 'status' => 3, 'is_final' => 1,
        ]);
        $organizer = User::findOrFail($competition->user_id);
        $cycle = app(\App\Services\Competition\TeamCompetitionCycle::class);
        $this->assertFalse($competition->endAction());
        try {
            $cycle->advance($organizer, $competition);
            $this->fail('Unfinished match advanced.');
        } catch (ValidationException) {
            $this->assertNull($competition->fresh()->end_at);
        }
        app(\App\Services\Competition\TeamMatchService::class)->settle($organizer, $match, 2, 1, $a, $b);
        $wallets = User::query()->pluck('wallet', 'id')->all();
        $ranks = User::query()->pluck('rank', 'id')->all();
        $transactions = DB::table('wallet_transactions')->count();
        $medals = DB::table('medals')->count();
        // A second independent commitment must survive finishing this tournament.
        $player = User::findOrFail($a[0]);
        app(\App\Services\Team\TeamRosterLocks::class)->acquire($player, $team, 'official:another-competition');
        $this->assertSame(['status' => 'finished'], $cycle->advance($organizer, $competition));
        $this->assertSame(1, DB::table('team_roster_locks')->whereNull('released_at')->count());
        $this->assertDatabaseHas('team_roster_locks', ['user_id' => $player->id, 'roster_reference' => 'official:another-competition', 'released_at' => null]);
        $this->assertSame(1, (int) $host->fresh()->placement);
        $this->assertSame(2, (int) $guest->fresh()->placement);
        $this->assertNotNull($competition->fresh()->end_at);
        $this->assertSame($wallets, User::query()->pluck('wallet', 'id')->all());
        $this->assertSame($ranks, User::query()->pluck('rank', 'id')->all());
        $this->assertDatabaseCount('wallet_transactions', $transactions);
        $this->assertDatabaseCount('medals', $medals);
        $this->assertDatabaseCount('team_sporting_honors', 6);
        $this->assertDatabaseHas('team_sporting_honors', ['subject_kind' => 'team', 'subject_id' => $team->id, 'medal' => 'gold']);
        $this->assertDatabaseHas('team_sporting_honors', ['subject_kind' => 'player', 'subject_id' => $a[0], 'team_id' => $team->id, 'medal' => 'gold']);
        $this->assertDatabaseHas('team_sporting_honors', ['subject_kind' => 'player', 'subject_id' => $b[0], 'team_id' => $other->id, 'medal' => 'silver']);
        DB::transaction(fn () => app(\App\Services\Competition\TeamSportingHonors::class)->record($competition->fresh()));
        $this->assertDatabaseCount('team_sporting_honors', 6);
        $read = app(\App\Services\Competition\TeamSportingRead::class);
        config(['teams.public_enabled' => true]);
        try {
            $read->leaderboard((int) $team->game_id);
            $this->fail('Private-inclusive skill ladder accessible without authorization.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(403,$exception->getStatusCode());
        }
        $this->actingAs(User::findOrFail(Seeded::GOD_ID));
        $this->assertSame(2, $read->leaderboard((int) $team->game_id)->total());
        $this->actingAs($owner);
        $this->assertSame(1, $read->team($owner, $team)['honors']->total());
        $this->assertSame(1, $read->player($player, (int) $team->game_id)['history']->total());
        $this->assertSame(1, $read->player($player, (int) $team->game_id)['honors']->total());
        try {
            $read->team($otherOwner, $team);
            $this->fail('Outsider read a private team history.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('team_sporting_honors', 6);
        }

        // Historical allocation preview only. No prize money was funded or posted.
        $competition->meta()->updateOrCreate(['key' => 'Prizes'], ['value' => json_encode([
            ['name' => 'First', 'amount' => 100000], ['name' => 'Second', 'amount' => 50000],
        ], JSON_THROW_ON_ERROR)]);
        $team->members()->detach($a[0]);
        $plan = app(\App\Services\Competition\TeamCompetitionAwardPlan::class);
        $allocation = [
            1 => ['mode' => 'players', 'shares' => [$a[0] => 60000, $a[1] => 40000]],
            2 => ['mode' => 'team'],
        ];
        $preview = $plan->build($competition, $allocation);
        $this->assertSame($host->id, $preview[0]['participant_id']);
        $this->assertSame(100000, $preview[0]['amount']);
        $this->assertSame(60000, $preview[0]['shares'][$a[0]]);
        $this->assertSame((int) $other->id, $preview[1]['team_id']);
        foreach ([
            [1 => ['mode' => 'players', 'shares' => [$a[0] => 90000]], 2 => ['mode' => 'team']],
            [1 => ['mode' => 'players', 'shares' => [$b[0] => 100000]], 2 => ['mode' => 'team']],
        ] as $invalid) {
            try {
                $plan->build($competition, $invalid);
                $this->fail('Invalid historical award allocation accepted.');
            } catch (ValidationException $exception) {
                $this->assertSame($wallets, User::query()->pluck('wallet', 'id')->all());
                $this->assertDatabaseCount('wallet_transactions', $transactions);
            }
        }
        $this->expectException(ValidationException::class);
        $cycle->advance($organizer, $competition);
    }

    public function test_pending_funded_team_rejection_returns_prize_once_and_cannot_be_approved(): void
    {
        [, , $competition] = $this->fixture();
        $organizer = User::findOrFail($competition->user_id);
        $organizer->forceFill(['wallet' => '300001'])->saveQuietly();
        $competition->forceFill(['approval_status' => \App\Models\Enums\CompetitionApprovalStatus::PENDING])->saveQuietly();
        $competition->meta()->updateOrCreate(['key' => 'Prizes'], ['value' => json_encode([
            ['name' => 'First', 'amount' => 100000],
        ], JSON_THROW_ON_ERROR)]);
        app(\App\Services\Competition\TeamCompetitionAwardFunding::class)->fund($organizer, $competition);
        $this->assertSame('200001', (string) $organizer->fresh()->wallet);
        $admin = User::findOrFail(Seeded::GOD_ID);
        $this->actingAs($admin);
        $approval = app(\App\Services\Competition\CompetitionApprovalService::class);
        $approval->reject($competition, $admin, 'رد آزمایشی');
        $this->assertTrue($competition->fresh()->isRejected());
        $balance = $organizer->fresh()->wallet;
        $this->assertGreaterThanOrEqual(300001, (float) $balance);
        $this->assertDatabaseHas('team_competition_award_funds', [
            'competition_id' => $competition->id, 'status' => 'refunded',
        ]);
        foreach (['reject', 'approve'] as $action) {
            try {
                $approval->{$action}($competition, $admin, 'تکرار');
                $this->fail('Stale administrative decision accepted.');
            } catch (AuthorizationException) {
                $this->assertEquals($balance, $organizer->fresh()->wallet);
            }
        }
        $this->assertSame(1, DB::table('wallet_transactions')->where('description', 'استرداد جایزه مسابقه تیمی')
            ->where('transactionable_id', $competition->id)->count());
    }

    public function test_pending_team_with_unfunded_awards_cannot_be_approved(): void
    {
        [, , $competition] = $this->fixture();
        $competition->forceFill(['approval_status' => \App\Models\Enums\CompetitionApprovalStatus::PENDING])->saveQuietly();
        $competition->meta()->updateOrCreate(['key' => 'Prizes'], ['value' => json_encode([
            ['name' => 'First', 'amount' => 100000],
        ], JSON_THROW_ON_ERROR)]);
        $admin = User::findOrFail(Seeded::GOD_ID);
        $this->actingAs($admin);
        try {
            app(\App\Services\Competition\CompetitionApprovalService::class)->approve($competition, $admin);
            $this->fail('Unfunded competition approved.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('awards', $exception->errors());
            $this->assertTrue($competition->fresh()->isPendingApproval());
        }
    }

    public function test_cancellation_returns_funded_prizes_once(): void
    {
        [, , $competition] = $this->fixture();
        $organizer = User::findOrFail($competition->user_id);
        $organizer->forceFill(['wallet' => 300000])->saveQuietly();
        $competition->meta()->updateOrCreate(['key' => 'Prizes'], ['value' => json_encode([
            ['name' => 'First', 'amount' => 100000],
        ], JSON_THROW_ON_ERROR)]);
        app(\App\Services\Competition\TeamCompetitionAwardFunding::class)->fund($organizer, $competition);
        $this->assertSame(200000, (int) $organizer->fresh()->wallet);
        $cancellation = app(\App\Services\Competition\TeamCompetitionCancellation::class);
        $result = $cancellation->cancel($organizer, $competition, 'لغو');
        $this->assertSame($result, $cancellation->cancel($organizer, $competition, 'لغو'));
        $this->assertSame(300000, (int) $organizer->fresh()->wallet);
        $this->assertDatabaseHas('team_competition_award_funds', ['competition_id' => $competition->id, 'status' => 'refunded']);
        $this->assertSame(1, DB::table('wallet_transactions')->where('description', 'استرداد جایزه مسابقه تیمی')
            ->where('transactionable_id', $competition->id)->count());
    }

    public function test_funded_awards_are_distributed_once_to_historical_players_and_team(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $organizer = User::findOrFail($competition->user_id);
        $organizer->forceFill(['wallet' => 300000])->saveQuietly();
        $competition->meta()->updateOrCreate(['key' => 'Prizes'], ['value' => json_encode([
            ['name' => 'First', 'amount' => 100000], ['name' => 'Second', 'amount' => 50000],
        ], JSON_THROW_ON_ERROR)]);
        $funding = app(\App\Services\Competition\TeamCompetitionAwardFunding::class);
        $fund = $funding->fund($organizer, $competition);
        $this->assertSame((int) $fund->debit_id, (int) $funding->fund($organizer, $competition)->debit_id);
        $this->assertSame(150000, (int) $organizer->fresh()->wallet);
        $otherOwner = User::findOrFail(Seeded::VERIFIED_ID);
        $other = Team::factory()->for($otherOwner, 'owner')->for(Game::findOrFail($team->game_id))->create();
        $a = array_slice(Seeded::PLAYER_IDS, 0, 2);
        $b = array_slice(Seeded::PLAYER_IDS, 2, 2);
        foreach ($b as $id) {
            $team->members()->detach($id);
            $other->members()->attach($id, ['game_id' => $team->game_id]);
        }
        $registration = app(TeamCompetitionRegistration::class);
        $host = $registration->register($owner, $team, $competition, $a);
        $guest = $registration->register($otherOwner, $other, $competition, $b);
        $competition->forceFill(['type' => 1, 'status' => 3, 'start_at' => now()->subHour(),
            'registration_deadline' => now()->subDay()])->saveQuietly();
        $match = \App\Models\Competition\Elimination\Matches::create([
            'competition_id' => $competition->id, 'host_id' => $host->id, 'guest_id' => $guest->id,
            'step' => 1, 'start_at' => now()->subMinute(), 'status' => 3, 'is_final' => 1,
        ]);
        app(\App\Services\Competition\TeamMatchService::class)->settle($organizer, $match, 2, 1, $a, $b);
        app(\App\Services\Competition\TeamCompetitionCycle::class)->advance($organizer, $competition);
        $before = (int) User::findOrFail($a[0])->wallet;
        $distribution = app(\App\Services\Competition\TeamCompetitionAwardDistribution::class);
        $allocation = [1 => ['mode' => 'players', 'shares' => [$a[0] => 60000, $a[1] => 40000]], 2 => ['mode' => 'team']];
        $result = $distribution->distribute($organizer, $competition, $allocation);
        $this->assertSame(['amount' => 150000, 'awards' => 2], $result);
        $this->assertSame($result, $distribution->distribute($organizer, $competition, $allocation));
        $this->assertSame($before + 60000, (int) User::findOrFail($a[0])->wallet);
        $this->assertDatabaseHas('team_wallets', ['team_id' => $other->id, 'available' => 50000]);
        $this->assertDatabaseHas('team_competition_award_funds', ['competition_id' => $competition->id, 'status' => 'distributed']);
        $this->assertDatabaseCount('team_competition_award_distributions', 1);
        $this->assertSame(0, DB::table('team_roster_locks')->whereNull('released_at')->count());

        $row = DB::table('team_competition_award_distributions')->where('competition_id', $competition->id)->first();
        $entries = json_decode($row->transactions, true, 512, JSON_THROW_ON_ERROR);
        $entries[0]['id'] = $entries[1]['id'];
        DB::table('team_competition_award_distributions')->where('competition_id', $competition->id)
            ->update(['transactions' => json_encode($entries, JSON_THROW_ON_ERROR)]);
        $wallets = User::query()->pluck('wallet', 'id')->all();
        $count = DB::table('wallet_transactions')->count();
        try {
            $distribution->distribute($organizer, $competition, $allocation);
            $this->fail('Corrupt payout history accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('awards', $exception->errors());
            $this->assertSame($wallets, User::query()->pluck('wallet', 'id')->all());
            $this->assertDatabaseCount('wallet_transactions', $count);
        }
    }

    public function test_initial_team_draw_and_private_operation_forms(): void
    {
        $this->withoutVite();
        [$owner, $team, $competition] = $this->fixture();
        $ids = Seeded::PLAYER_IDS;
        $otherOwner = User::findOrFail(Seeded::VERIFIED_ID);
        $other = Team::factory()->for($otherOwner, 'owner')->for(Game::findOrFail($team->game_id))->create();
        foreach (array_slice($ids, 2, 2) as $id) {
            $team->members()->detach($id);
            $other->members()->attach($id, ['game_id' => $team->game_id]);
        }
        $registration = app(TeamCompetitionRegistration::class);
        $host = $registration->register($owner, $team, $competition, array_slice($ids, 0, 2));
        $guest = $registration->register($otherOwner, $other, $competition, array_slice($ids, 2, 2));
        $competition->forceFill(['type' => 2, 'registration_deadline' => now()->subMinute()])->saveQuietly();
        $organizer = User::findOrFail($competition->user_id);
        $draw = app(\App\Services\Competition\TeamCompetitionDraw::class);
        $draw->draw($organizer, $competition);
        $this->assertSame(2, $competition->CompetitionLeagueMatches()->count());
        $matches = $competition->CompetitionLeagueMatches()->orderBy('id')->get();
        $this->assertSame($matches[0]->host_id, $matches[1]->guest_id);
        $this->assertSame($matches[0]->guest_id, $matches[1]->host_id);
        config(['teams.dashboard_enabled' => true]);
        $url = route('dashboard.teams.match-operations.show', ['kind' => 'league', 'id' => $matches[0]->id]);
        $this->actingAs(User::findOrFail(Seeded::PLAYER_IDS[0]))->get($url)->assertForbidden();
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('ثبت نتیجه در زمان مجاز بازی فعال می‌شود')->assertDontSee('ارسال پیشنهاد نتیجه');
        $competition->forceFill(['status' => 3, 'start_at' => now()->subHour()])->saveQuietly();
        $matches[0]->forceFill(['start_at' => now()->subMinute(), 'status' => 3])->saveQuietly();
        $this->get($url)->assertOk()->assertSee('ارسال پیشنهاد نتیجه');
        $competition->forceFill(['status' => 1, 'start_at' => now()->addDays(2)])->saveQuietly();
        $this->expectException(ValidationException::class);
        $draw->draw($organizer, $competition);
    }

    public function test_paid_sporting_completion_preserves_held_funds_and_obligations(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $ids = Seeded::PLAYER_IDS;
        $otherOwner = User::findOrFail(Seeded::VERIFIED_ID);
        $other = Team::factory()->for($otherOwner, 'owner')->for(Game::findOrFail($team->game_id))->create();
        foreach (array_slice($ids, 2, 2) as $id) {
            $team->members()->detach($id);
            $other->members()->attach($id, ['game_id' => $team->game_id]);
        }
        $owner->forceFill(['wallet' => 100000])->saveQuietly();
        $otherOwner->forceFill(['wallet' => 100000])->saveQuietly();
        $competition->forceFill(['entry_price' => 20000])->saveQuietly();
        $registration = app(TeamCompetitionRegistration::class);
        $a = array_slice($ids, 0, 2);
        $b = array_slice($ids, 2, 2);
        $host = $registration->registerPaid($owner, $team, $competition, $a, [], 20000, 100);
        $guest = $registration->registerPaid($otherOwner, $other, $competition, $b, [], 20000, 100);
        $competition->forceFill(['type' => 1, 'status' => 3, 'start_at' => now()->subHour(),
            'registration_deadline' => now()->subDay()])->saveQuietly();
        $match = \App\Models\Competition\Elimination\Matches::create([
            'competition_id' => $competition->id, 'host_id' => $host->id, 'guest_id' => $guest->id,
            'step' => 1, 'start_at' => now()->subMinute(), 'status' => 3, 'is_final' => 1,
        ]);
        $organizer = User::findOrFail($competition->user_id);
        $service = app(\App\Services\Competition\TeamMatchService::class);
        $payment = DB::table('team_competition_payments')->where('participant_id', $guest->id)->first();
        DB::table('team_competition_payments')->where('id', $payment->id)->update(['amount' => 10000]);
        try {
            $service->settle($organizer, $match, 2, 1, $a, $b);
            $this->fail('Result accepted corrupt payment.');
        } catch (ValidationException $exception) {
            $this->assertNull($match->fresh()->end_at);
            $this->assertDatabaseCount('team_match_appearances', 0);
        }
        DB::table('team_competition_payments')->where('id', $payment->id)->update(['amount' => 20000]);
        $service->settle($organizer, $match, 2, 1, $a, $b);
        $wallets = User::query()->pluck('wallet', 'id')->all();
        $transactions = DB::table('wallet_transactions')->count();
        $cycle = app(\App\Services\Competition\TeamCompetitionCycle::class);
        $this->assertSame(['status' => 'finished'], $cycle->advance($organizer, $competition));
        $this->assertSame(1, (int) $host->fresh()->placement);
        $this->assertSame(2, (int) $guest->fresh()->placement);
        $this->assertNotNull($competition->fresh()->end_at);
        $this->assertSame($wallets, User::query()->pluck('wallet', 'id')->all());
        $this->assertDatabaseCount('wallet_transactions', $transactions);
        $this->assertDatabaseHas('team_competition_payments', ['participant_id' => $host->id, 'status' => 'held']);
        $this->assertDatabaseHas('team_competition_payments', ['participant_id' => $guest->id, 'status' => 'held']);
        $this->assertSame(4, DB::table('team_roster_locks')->whereNull('released_at')->count());
        $settlement = app(\App\Services\Competition\TeamCompetitionSettlement::class);
        $admin = User::findOrFail(Seeded::GOD_ID);
        config(['teams.competition_full_return_settlement' => false]);
        try {
            $settlement->returnToOrigin($admin, $competition, 'Approved resolution');
            $this->fail('Unapproved settlement policy enabled.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('team_competition_settlements', 0);
        }
        config(['teams.competition_full_return_settlement' => true]);
        $result = $settlement->returnToOrigin($admin, $competition, 'Approved resolution');
        $this->assertSame(['amount' => 40000, 'participants' => 2], $result);
        $this->assertSame($result, $settlement->returnToOrigin($admin, $competition, 'Approved resolution'));
        DB::table('team_competition_settlements')->where('competition_id', $competition->id)->update(['amount' => 39999]);
        try {
            $settlement->returnToOrigin($admin, $competition, 'Approved resolution');
            $this->fail('Corrupt return aggregate accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('settlement', $exception->errors());
            $this->assertSame(100000, (int) $owner->fresh()->wallet);
            $this->assertSame(100000, (int) $otherOwner->fresh()->wallet);
        }
        DB::table('team_competition_settlements')->where('competition_id', $competition->id)->update(['amount' => 40000]);
        $this->assertSame(100000, (int) $owner->fresh()->wallet);
        $this->assertSame(100000, (int) $otherOwner->fresh()->wallet);
        $this->assertSame(0, DB::table('team_roster_locks')->whereNull('released_at')->count());
        $this->assertDatabaseHas('team_competition_payments', ['participant_id' => $host->id, 'status' => 'settled', 'settlement_amount' => 20000]);
        $this->expectException(ValidationException::class);
        $cycle->advance($organizer, $competition);
    }

    public function test_paid_draw_checks_payment_and_pre_kickoff_cancellation_refunds_without_deleting_schedule(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $ids = Seeded::PLAYER_IDS;
        $otherOwner = User::findOrFail(Seeded::VERIFIED_ID);
        $other = Team::factory()->for($otherOwner, 'owner')->for(Game::findOrFail($team->game_id))->create();
        foreach (array_slice($ids, 2, 2) as $id) {
            $team->members()->detach($id);
            $other->members()->attach($id, ['game_id' => $team->game_id]);
        }
        $owner->forceFill(['wallet' => 100000])->saveQuietly();
        $otherOwner->forceFill(['wallet' => 100000])->saveQuietly();
        $competition->forceFill(['type' => 2, 'entry_price' => 20000])->saveQuietly();
        $registration = app(TeamCompetitionRegistration::class);
        $host = $registration->registerPaid($owner, $team, $competition, array_slice($ids, 0, 2), [], 20000, 100);
        $guest = $registration->registerPaid($otherOwner, $other, $competition, array_slice($ids, 2, 2), [], 20000, 100);
        $competition->forceFill(['registration_deadline' => now()->subMinute()])->saveQuietly();
        $organizer = User::findOrFail($competition->user_id);
        $draw = app(\App\Services\Competition\TeamCompetitionDraw::class);
        $payment = DB::table('team_competition_payments')->where('participant_id', $guest->id)->first();
        DB::table('team_competition_payments')->where('id', $payment->id)->update(['amount' => 10000]);
        try {
            $draw->draw($organizer, $competition);
            $this->fail('Draw accepted corrupt payment.');
        } catch (ValidationException $exception) {
            $this->assertSame(0, $competition->CompetitionLeagueMatches()->count());
        }
        DB::table('team_competition_payments')->where('id', $payment->id)->update(['amount' => 20000]);
        $draw->draw($organizer, $competition);
        $matches = $competition->CompetitionLeagueMatches()->orderBy('id')->pluck('id')->all();
        $this->assertCount(2, $matches);
        $service = app(\App\Services\Competition\TeamCompetitionCancellation::class);
        $result = $service->cancel($organizer, $competition, 'لغو پس از قرعه‌کشی');
        $this->assertSame(['participants' => 2, 'refunded' => 40000], $result);
        $this->assertSame($result, $service->cancel($organizer, $competition, 'لغو پس از قرعه‌کشی'));
        $this->assertSame($matches, $competition->CompetitionLeagueMatches()->orderBy('id')->pluck('id')->all());
        $this->assertSame(100000, (int) $owner->fresh()->wallet);
        $this->assertSame(100000, (int) $otherOwner->fresh()->wallet);
        $this->assertDatabaseHas('team_competition_payments', ['participant_id' => $host->id, 'status' => 'canceled']);
        $this->assertDatabaseHas('team_competition_payments', ['participant_id' => $guest->id, 'status' => 'canceled']);
        $this->assertSame(0, DB::table('team_roster_locks')->whereNull('released_at')->count());
    }

    public function test_official_registration_blocks_new_team_after_departure(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $ids = array_slice(Seeded::PLAYER_IDS, 0, 2);
        $participant = app(TeamCompetitionRegistration::class)->register($owner, $team, $competition, $ids);
        $member = User::findOrFail($ids[0]);
        $target = Team::factory()->for($owner, 'owner')->for(Game::findOrFail($team->game_id))->create();
        $membership = app(\App\Services\Team\TeamMembershipService::class);
        $membership->configure($owner, $target, 'open');
        app(\App\Services\Team\TeamMembershipDeparture::class)->leave($member, $team);
        $this->assertDatabaseHas('team_roster_locks', [
            'user_id' => $member->id, 'team_id' => $team->id,
            'roster_reference' => \App\Services\Competition\TeamCompetitionObligations::reference($participant->id, 1),
            'released_at' => null,
        ]);
        $this->expectException(ValidationException::class);
        $membership->join($member, $target);
    }

    public function test_only_organizer_can_amend_closed_roster_with_audited_reason(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $ids = Seeded::PLAYER_IDS;
        $participant = app(TeamCompetitionRegistration::class)->register($owner, $team, $competition, [$ids[0], $ids[1]]);
        $competition->forceFill(['registration_deadline' => now()->subMinute()])->saveQuietly();
        $service = app(\App\Services\Competition\TeamCompetitionRoster::class);
        try {
            $service->replace($owner, $team, $competition, $participant, [$ids[1], $ids[2]], [], 1);
            $this->fail('Owner bypassed registration deadline.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('team_competition_roster_revisions', 1);
        }
        try {
            $service->replaceException($owner, $team, $competition, $participant, [$ids[1], $ids[2]], [], 1, 'Replacement');
            $this->fail('Owner used organizer exception.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('team_competition_roster_revisions', 1);
        }
        $organizer = User::findOrFail($competition->user_id);
        $this->assertSame(2, $service->replaceException($organizer, $team, $competition, $participant,
            [$ids[1], $ids[2]], [], 1, 'Approved replacement'));
        $this->assertDatabaseHas('team_competition_roster_revisions', [
            'participant_id' => $participant->id, 'revision' => 2, 'actor_id' => $organizer->id,
            'exception_reason' => 'Approved replacement',
        ]);
        $this->assertDatabaseHas('team_roster_locks', [
            'user_id' => $ids[2], 'roster_reference' => \App\Services\Competition\TeamCompetitionObligations::reference($participant->id, 2), 'released_at' => null,
        ]);
        $this->assertSame(0, DB::table('team_roster_locks')->where('user_id', $ids[0])->whereNull('released_at')->count());
        $this->assertSame(2, DB::table('team_roster_locks')->whereNull('released_at')->count());
        $this->expectException(ValidationException::class);
        $service->replaceException($organizer, $team, $competition, $participant, [$ids[1], $ids[3]], [], 1, 'Stale');
    }

    public function test_legacy_registration_rejects_team_even_with_stale_competition_instance(): void
    {
        [$owner, $team, $competition] = $this->fixture();
        $competition->is_team = 0;
        $this->expectExceptionMessage('ثبت‌نام مسابقات تیمی هنوز فعال نیست.');
        $competition->participateAction($owner);
    }
}
