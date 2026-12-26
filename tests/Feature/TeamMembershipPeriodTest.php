<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Team\Finance\PaymentOrigin;
use App\Services\Team\Finance\TeamMembershipPeriod;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\Finance\TeamWalletLedger;
use App\Services\Team\TeamMembershipDeparture;
use App\Services\Team\TeamMembershipService;
use App\Services\Team\TeamMembershipTransfer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamMembershipPeriodTest extends TestCase
{
    use DatabaseTransactions;

    private function setupPaidTeam(): array
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        app(TeamMembershipService::class)->configure($owner, $team, 'open');
        $quote = app(TeamMembershipTariff::class)->configure($owner, $team, 100000, 0);

        return [$owner, $member, $team, $quote['revision_id']];
    }

    public function test_paid_open_enrollment_and_renewal_are_atomic_and_replay_safe(): void
    {
        $this->travelTo(now()->setDate(2028, 2, 29)->setTime(12, 0));
        [$owner, $member, $team, $revision] = $this->setupPaidTeam();
        $service = app(TeamMembershipService::class);
        $periods = app(TeamMembershipPeriod::class);
        $before = (int) $member->wallet;
        $first = $service->joinPaid($member, $team, $revision, 100000, 'join-1');
        $membership = DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $member->id)->first();
        $this->assertSame((int) $membership->id, (int) $first->membership_id);
        $this->assertSame('2028-02-29 12:00:00', $first->starts_at);
        $this->assertSame('2029-02-28 12:00:00', $first->ends_at);
        $this->assertSame($before - 100000, (int) $member->fresh()->wallet);
        $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 100000, 'reserved' => 0]);
        $this->assertDatabaseHas('wallet_transactions', ['id' => $first->debit_id, 'user_id' => $member->id, 'type' => WalletTransaction::DEBIT]);
        $this->assertDatabaseHas('team_wallet_entries', ['id' => $first->credit_id, 'source_user_id' => $member->id, 'amount' => 100000]);
        $new = app(TeamMembershipTariff::class)->configure($owner, $team, 200000, $revision);
        $this->assertEquals($first, $service->joinPaid($member, $team, $revision, 100000, 'join-1'));
        $this->assertSame($before - 100000, (int) $member->fresh()->wallet);

        foreach ([
            fn () => $periods->purchase($member, $team, $revision, 100000, (int) $first->id, 'stale'),
            fn () => $periods->purchase($member, $team, $new['revision_id'], 200000, 0, 'old-period'),
            fn () => $service->joinPaid($member, $team, $revision, 100000, 'another-join'),
        ] as $invalid) {
            try {
                $invalid();
                $this->fail('Invalid duplicate or outdated payment accepted.');
            } catch (ValidationException $exception) {
                $this->assertSame($before - 100000, (int) $member->fresh()->wallet);
                $this->assertDatabaseCount('team_membership_periods', 1);
            }
        }

        $second = $periods->purchase($member, $team, $new['revision_id'], 200000, (int) $first->id, 'renew-1');
        $this->assertSame($first->ends_at, $second->starts_at);
        $this->assertSame('2030-02-28 12:00:00', $second->ends_at);
        $this->assertSame((int) $first->id, (int) $second->previous_period_id);
        $this->assertEquals($first, DB::table('team_membership_periods')->find($first->id));
        $this->assertEquals($second, $periods->purchase($member, $team, $new['revision_id'], 200000, (int) $first->id, 'renew-1'));
        try {
            $periods->purchase($member, $team, $new['revision_id'], 200000, (int) $second->id, 'future-2');
            $this->fail('A second future period was accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame($before - 300000, (int) $member->fresh()->wallet);
        }
        $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 300000]);
        $this->assertDatabaseCount('team_membership_periods', 2);
        // Rollback must refuse to discard actual paid history before any DDL.
        $migration = require database_path('migrations/2026_12_26_000001_create_team_membership_periods.php');
        try {
            $migration->down();
            $this->fail('Rollback deleted paid membership history.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Preserve paid membership history', $exception->getMessage());
        }
        $this->assertDatabaseCount('team_membership_periods', 2);
        $this->assertSame(2, DB::table('team_wallet_entries')->where('team_id', $team->id)->count());
        $this->assertEquals($membership, DB::table('team_memberships')->find($membership->id));
    }

    public function test_paid_admission_fails_closed_and_insufficient_balance_rolls_back(): void
    {
        [$owner, $member, $team, $revision] = $this->setupPaidTeam();
        $service = app(TeamMembershipService::class);
        $member->wallet = 99999;
        $member->saveQuietly();

        foreach ([
            fn () => $service->join($member, $team),
            fn () => $service->joinPaid($member, $team, $revision, 100000, 'no-funds'),
            fn () => $service->joinPaid($member, $team, $revision, '100000', 'bad-amount'),
            fn () => $service->joinPaid($member, $team, $revision, 100001, 'bad-quote'),
        ] as $invalid) {
            try {
                $invalid();
                $this->fail('Invalid paid admission accepted.');
            } catch (ValidationException $exception) {
                $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
                $this->assertDatabaseMissing('team_membership_events', ['team_id' => $team->id, 'user_id' => $member->id, 'event' => 'joined']);
                $this->assertSame(99999, (int) $member->fresh()->wallet);
                $this->assertDatabaseCount('team_membership_periods', 0);
                $this->assertDatabaseMissing('team_wallets', ['team_id' => $team->id]);
            }
        }

        $service->configure($owner, $team, 'invite');
        $invite = $service->invite($owner, $member, $team);
        try {
            $service->resolve($member, $invite, true);
            $this->fail('Paid invitation bypassed payment.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_membership_requests', ['id' => $invite, 'status' => 'pending']);
            $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
        }
    }

    public function test_credit_failure_rolls_back_personal_debit_and_membership(): void
    {
        [$owner, $member, $team, $revision] = $this->setupPaidTeam();
        $before = (int) $member->wallet;
        $debits = WalletTransaction::where('user_id', $member->id)->count();
        app(TeamWalletLedger::class)->credit($team, $owner, TeamWalletLedger::MAX_AMOUNT,
            PaymentOrigin::personal((int) $owner->id), 'test:capacity', 'test:capacity');
        try {
            app(TeamMembershipService::class)->joinPaid($member, $team, $revision, 100000, 'overflow');
            $this->fail('Overflowing credit succeeded.');
        } catch (ValidationException $exception) {
            $this->assertSame($before, (int) $member->fresh()->wallet);
            $this->assertSame($debits, WalletTransaction::where('user_id', $member->id)->count());
            $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
            $this->assertDatabaseCount('team_membership_periods', 0);
            $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => TeamWalletLedger::MAX_AMOUNT]);
            $this->assertSame(1, DB::table('team_wallet_entries')->where('team_id', $team->id)->count());
        }
    }

    public function test_departure_preserves_history_and_new_membership_cannot_replay_old_purchase(): void
    {
        [$owner, $member, $team, $revision] = $this->setupPaidTeam();
        $team->members()->attach($owner->id, ['game_id' => $team->game_id]);
        $service = app(TeamMembershipService::class);
        $before = (int) $member->wallet;
        $first = $service->joinPaid($member, $team, $revision, 100000, 'old-join');
        app(TeamMembershipDeparture::class)->leave($member, $team);
        $this->assertDatabaseMissing('team_memberships', ['id' => $first->membership_id]);
        $this->assertEquals($first, DB::table('team_membership_periods')->find($first->id));
        $this->assertSame($before - 100000, (int) $member->fresh()->wallet);

        try {
            app(TeamMembershipPeriod::class)->purchase($member, $team, $revision, 100000, (int) $first->id, 'no-membership');
            $this->fail('Former member renewed.');
        } catch (AuthorizationException $exception) {
            $this->assertDatabaseCount('team_membership_periods', 1);
        }
        try {
            $service->joinPaid($member, $team, $revision, 100000, 'old-join');
            $this->fail('Old payment was reused for a different membership.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseMissing('team_memberships', ['team_id' => $team->id, 'user_id' => $member->id]);
            $this->assertSame($before - 100000, (int) $member->fresh()->wallet);
        }
        $second = $service->joinPaid($member, $team, $revision, 100000, 'new-join');
        $this->assertNotEquals($first->membership_id, $second->membership_id);
        $this->assertSame(0, (int) $second->previous_period_id);
        $this->assertDatabaseCount('team_membership_periods', 2);
        $this->assertSame($before - 200000, (int) $member->fresh()->wallet);
    }

    public function test_tampered_history_and_expired_period_reject_renewal_without_payment(): void
    {
        $this->travelTo(now()->setDate(2028, 1, 1)->setTime(12, 0));
        [$owner, $member, $team, $revision] = $this->setupPaidTeam();
        $first = app(TeamMembershipService::class)->joinPaid($member, $team, $revision, 100000, 'join-1');
        $periods = app(TeamMembershipPeriod::class);
        $balance = (int) $member->fresh()->wallet;
        $debit = WalletTransaction::findOrFail($first->debit_id);
        $debit->forceFill(['user_id' => $owner->id])->saveQuietly();
        try {
            $periods->purchase($member, $team, $revision, 100000, 0, 'join-1');
            $this->fail('Tampered debit accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame($balance, (int) $member->fresh()->wallet);
        }
        $debit->forceFill(['user_id' => $member->id])->saveQuietly();
        $this->travelTo(now()->addYear()->addSecond());
        try {
            $periods->purchase($member, $team, $revision, 100000, (int) $first->id, 'late-renewal');
            $this->fail('Expired period silently revived.');
        } catch (ValidationException $exception) {
            $this->assertSame($balance, (int) $member->fresh()->wallet);
            $this->assertDatabaseCount('team_membership_periods', 1);
        }
    }

    public function test_paid_transfer_is_blocked_and_runtime_is_not_enabled(): void
    {
        [$owner, $member, $team, $revision] = $this->setupPaidTeam();
        $source = Team::factory()->for($owner, 'owner')->for($team->game)->create();
        $source->members()->attach($member->id, ['game_id' => $source->game_id]);
        $source->members()->attach($owner->id, ['game_id' => $source->game_id]);
        try {
            app(TeamMembershipTransfer::class)->issue($member, $source, $team);
            $this->fail('Paid transfer bypassed payment.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_memberships', ['team_id' => $source->id, 'user_id' => $member->id]);
            $this->assertDatabaseCount('team_membership_transfers', 0);
        }
        $environment = app()->environment();
        $this->app->instance('env', 'production');
        try {
            foreach ([
                fn () => app(TeamMembershipService::class)->joinPaid($member, $team, $revision, 100000, 'production'),
                fn () => app(TeamMembershipPeriod::class)->purchase($member, $source, $revision, 100000, 0, 'production'),
            ] as $operation) {
                try {
                    $operation();
                    $this->fail('Paid membership enabled outside testing.');
                } catch (AuthorizationException $exception) {
                    $this->assertNotEmpty($exception->getMessage());
                }
            }
        } finally {
            $this->app->instance('env', $environment);
        }
        $this->assertDatabaseCount('team_membership_periods', 0);
    }
}
