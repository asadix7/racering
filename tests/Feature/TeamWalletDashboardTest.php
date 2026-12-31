<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\PaymentOrigin;
use App\Services\Team\Finance\TeamWalletLedger;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeamWalletDashboardTest extends TestCase
{
    // CI seeds the shared test database before the suite. Roll back only our fixtures.
    use DatabaseTransactions;

    public function test_owner_sees_real_snapshot_and_only_own_team_entries(): void
    {
        config(['teams.dashboard_enabled' => true]);
        $this->withoutVite();
        $team = Team::factory()->create();
        $owner = $team->owner;
        $other = Team::factory()->create();
        $ledger = app(TeamWalletLedger::class);
        $ledger->credit($team, $owner, 500000, PaymentOrigin::personal((int) $owner->id), 'test-credit', 'test-credit');
        $ledger->reserve($team, $owner, 100000, 'test-reserve', 'test-reserve');
        $ledger->credit($other, $other->owner, 987654, PaymentOrigin::personal((int) $other->owner_id), 'test-other', 'test-other');

        $response = $this->actingAs($owner)->get(route('dashboard.teams.finance.wallet.dashboard', ['publicId' => $team->public_id, 'theme' => 'dark']));
        $response->assertOk()->assertSee('400,000')->assertSee('100,000')->assertSee('500,000')
            ->assertSee('data-team-wallet-summary', false)->assertSee('data-team-wallet-brand', false)
            ->assertSee('Team Wallet')->assertSee('برداشت و تسویه')
            ->assertDontSee('987,654')->assertDontSee('test-credit')->assertSee('modern-glass')->assertSee('data-theme="dark"', false);
        $this->assertSame(2, DB::table('team_wallet_entries')->where('team_id', $team->id)->count());
    }

    public function test_empty_wallet_does_not_create_financial_records(): void
    {
        config(['teams.dashboard_enabled' => true]);
        $this->withoutVite();
        $team = Team::factory()->create();
        $this->actingAs($team->owner)->get(route('dashboard.teams.finance.wallet.dashboard', $team->public_id))
            ->assertOk()->assertSee('هنوز گردش مالی ثبت نشده است.')
            ->assertSee('data-hero-variant="compact"', false)->assertDontSee('class="ui-kit-hero-cover"', false);
        $this->assertDatabaseMissing('team_wallets', ['team_id' => $team->id]);
    }

    public function test_unrelated_user_cannot_view_wallet(): void
    {
        config(['teams.dashboard_enabled' => true]);
        $team = Team::factory()->create();
        $user = User::factory()->state(['code_melli'=>'','cart_number'=>'','type'=>2])->create();
        $this->actingAs($user)->get(route('dashboard.teams.finance.wallet.dashboard', $team->public_id))->assertForbidden();
    }
}
