<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\PaymentOrigin;
use App\Services\Team\Finance\TeamWalletLedger;
use App\Services\Team\Finance\TeamWalletWithdrawal;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamWalletWithdrawalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_withdrawal_presets_respect_available_balance_and_owner_permissions(): void
    {
        config(['teams.dashboard_enabled' => true, 'teams.withdrawal_min' => 10000, 'teams.withdrawal_max' => 200000, 'teams.withdrawal_daily_limit' => 2]);
        $this->withoutVite();
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $member = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $team->members()->attach($member->id, ['game_id'=>$team->game_id]);
        $owner->meta()->updateOrCreate(['key'=>'identified'], ['value'=>'1']);
        $card = $owner->cards()->create(['name'=>'Test', 'iban'=>'IR062960000000100324200001', 'account_number'=>'100324200001', 'status'=>1]);
        app(TeamWalletLedger::class)->credit($team, $owner, 150000, PaymentOrigin::personal((int) $owner->id), 'presets-fixture', 'presets-fixture');
        $url = route('dashboard.teams.finance.wallet.withdrawals', $team->public_id);
        $this->actingAs($owner)->get($url)->assertOk()
            ->assertSee('data-team-wallet-brand', false)
            ->assertSee('data-wallet-amount="100000"', false)
            ->assertSee('data-wallet-amount="150000"', false)
            ->assertDontSee('data-wallet-amount="200000"', false)
            ->assertDontSee($card->iban);
        $this->actingAs($member)->get($url)->assertOk()
            ->assertDontSee('data-wallet-amount', false)
            ->assertDontSee($card->iban);
        $this->assertDatabaseHas('team_wallets', ['team_id'=>$team->id,'available'=>150000,'reserved'=>0]);
    }

    public function test_request_reserves_admin_approval_and_rejection_are_repeatable(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $admin = User::findOrFail(Seeded::GOD_ID);
        $outsider = User::findOrFail(Seeded::MEMBER_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $owner->meta()->updateOrCreate(['key' => 'identified'], ['value' => '1']);
        $card = $owner->cards()->create(['name' => 'Test', 'iban' => 'IR062960000000100324200001', 'account_number' => '100324200001', 'status' => 1]);
        config(['teams.withdrawal_min' => 10000, 'teams.withdrawal_max' => 200000, 'teams.withdrawal_daily_limit' => 2]);
        app(TeamWalletLedger::class)->credit($team, $owner, 150000, PaymentOrigin::personal((int) $owner->id), 'fixture', 'fixture');
        $service = app(TeamWalletWithdrawal::class);
        try {
            $service->request($outsider, $team, (string) $card->id, 100000, 'unauthorized');
            $this->fail('Unauthorized withdrawal accepted.');
        } catch (AuthorizationException $exception) {
            $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 150000, 'reserved' => 0]);
        }
        $request = $service->request($owner, $team, (string) $card->id, 100000, 'first');
        $this->assertEquals($request, $service->request($owner, $team, (string) $card->id, 100000, 'first'));
        // A modified verified destination must not be accepted as the same request.
        $originalIban = $card->iban;
        $card->update(['iban' => 'IR062960000000100324200002']);
        try {
            $service->request($owner, $team, (string) $card->id, 100000, 'first');
            $this->fail('Changed destination accepted on replay.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 50000, 'reserved' => 100000]);
        }
        $card->update(['iban' => $originalIban]);
        $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 50000, 'reserved' => 100000]);
        try {
            $service->settle($admin, $team, (int) $request->id, 'test-ref-1');
            $this->fail('Unapproved settlement accepted.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'reserved' => 100000]);
        }
        $approval = $service->approve($admin, $team, (int) $request->id);
        $this->assertEquals($approval, $service->approve($admin, $team, (int) $request->id));
        app(\App\Services\Team\TeamLifecycle::class)->suspend($admin,$team,'Review');
        $rejection = $service->reject($admin, $team, (int) $request->id);
        $this->assertEquals($rejection, $service->reject($admin, $team, (int) $request->id));
        $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 150000, 'reserved' => 0]);
        $this->assertDatabaseHas('teams',['id'=>$team->id,'lifecycle_status'=>'suspended']);
        // No additional spend is permitted while suspended.
        try {
            app(TeamWalletLedger::class)->debit($team,$admin,1,'suspended-test','suspended-test');
            $this->fail('Suspended wallet accepted spending.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseHas('team_wallets',['team_id'=>$team->id,'available'=>150000,'reserved'=>0]);
        }
        // Restore requires a current member.
        $team->members()->attach($owner->id,['game_id'=>$team->game_id]);
        app(\App\Services\Team\TeamLifecycle::class)->restore($admin,$team,'Review complete');
        $next = $service->request($owner, $team, (string) $card->id, 100000, 'second');
        $service->approve($admin, $team, (int) $next->id);
        $settled = $service->settle($admin, $team, (int) $next->id, 'test-ref-2');
        $this->assertEquals($settled, $service->settle($admin, $team, (int) $next->id, 'test-ref-2'));
        $this->assertDatabaseHas('team_wallets', ['team_id' => $team->id, 'available' => 50000, 'reserved' => 0]);
        $this->assertStringNotContainsString($card->iban, $request->details);
    }
}
