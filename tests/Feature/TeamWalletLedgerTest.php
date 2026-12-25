<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\PaymentOrigin;
use App\Services\Team\Finance\TeamWalletLedger;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamWalletLedgerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_atomic_ledger_reservation_replay_and_independent_personal_wallet(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $ledger = app(TeamWalletLedger::class);
        $personal = $owner->wallet;
        $origin = PaymentOrigin::personal($owner->id);
        $first = $ledger->credit($team, $owner, 100000, $origin, 'test:deposit', 'credit:1');
        $this->assertSame($first->id, $ledger->credit($team, $owner, 100000, $origin, 'test:deposit', 'credit:1')->id);
        $ledger->reserve($team, $owner, 70000, 'ticket:1', 'reserve:1');
        foreach ([
            fn () => $ledger->debit($team, $owner, 30001, 'test:debit', 'debit:1'),
            fn () => $ledger->credit($team, $owner, 1, $origin, 'test:deposit', 'credit:1'),
            fn () => $ledger->release($team, $owner, 70000, 'ticket:2', 'release:2'),
            fn () => $ledger->credit($team, $owner, 1.5, $origin, 'fraction', 'fraction:1'),
        ] as $invalid) {
            try {
                $invalid();
                $this->fail('Invalid financial operation accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('team_wallet_entries', 2);
            }
        }
        $ledger->capture($team, $owner, 70000, 'ticket:1', 'capture:1');
        $ledger->reserve($team, $owner, 10000, 'ticket:2', 'reserve:2');
        $ledger->release($team, $owner, 10000, 'ticket:2', 'release:2');
        $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 30000, 'reserved' => 0]);
        $this->assertSame(30000, (int) DB::table('team_wallet_entries')->where('team_id', $team->id)->sum('available_delta'));
        $this->assertSame(0, (int) DB::table('team_wallet_entries')->where('team_id', $team->id)->sum('reserved_delta'));
        $this->assertEquals($personal, $owner->fresh()->wallet);
        $this->assertDatabaseHas('team_wallet_entries', ['id' => $first->id, 'source_kind' => 'personal', 'source_user_id' => $owner->id, 'source_team_id' => null]);
        $this->expectException(ValidationException::class);
        $ledger->release($team, $owner, 70000, 'ticket:1', 'release:captured');
    }

    public function test_outer_transaction_rollback_reverts_wallet_and_ledger(): void
    {
        $owner = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        DB::beginTransaction();
        try {
            app(TeamWalletLedger::class)->credit($team, $owner, 100, PaymentOrigin::personal($owner->id), 'rollback:1', 'rollback:1');
            $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 100]);
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseMissing('team_wallets', ['team_id' => $team->id]);
        $this->assertDatabaseCount('team_wallet_entries', 0);
    }
}
