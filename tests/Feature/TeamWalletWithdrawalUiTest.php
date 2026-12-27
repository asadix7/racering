<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\PaymentOrigin;
use App\Services\Team\Finance\TeamWalletLedger;
use App\Services\Team\Finance\TeamWalletWithdrawal;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\Seeded;
use Tests\TestCase;

class TeamWalletWithdrawalUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_can_request_and_follow_withdrawal_without_exposing_bank_data(): void
    {
        config(['teams.dashboard_enabled'=>true, 'teams.withdrawal_min'=>10000, 'teams.withdrawal_max'=>200000, 'teams.withdrawal_daily_limit'=>2]);
        $this->withoutVite();
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $admin = User::findOrFail(Seeded::GOD_ID);
        $team = Team::factory()->for($owner, 'owner')->create();
        $owner->meta()->updateOrCreate(['key'=>'identified'], ['value'=>'1']);
        $card = $owner->cards()->create(['name'=>'Test', 'iban'=>'IR062960000000100324200001', 'account_number'=>'100324200001', 'status'=>1]);
        app(TeamWalletLedger::class)->credit($team, $owner, 150000, PaymentOrigin::personal((int) $owner->id), 'fixture-ui', 'fixture-ui');
        $url = route('dashboard.teams.finance.wallet.withdrawals', $team->public_id);
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('withdrawal-request')->assertDontSee($card->iban)->assertDontSee($card->account_number);
        $payload = ['card_id'=>(string) $card->id, 'amount'=>100000, 'key'=>'withdrawal-ui-1', 'confirmed'=>'1'];
        $this->post($url, $payload)->assertRedirect();
        $this->post($url, $payload)->assertRedirect();
        $this->assertDatabaseHas('team_wallets', ['team_id'=>$team->id, 'available'=>50000, 'reserved'=>100000]);
        $request = DB::table('team_membership_events')->where('team_id',$team->id)->where('event','wallet_withdraw_requested')->sole();
        $this->get($url)->assertOk()->assertSee('در انتظار بررسی')->assertDontSee($card->iban)->assertDontSee('withdrawal-ui-1');
        app(TeamWalletWithdrawal::class)->approve($admin, $team, (int) $request->id);
        $this->get($url)->assertOk()->assertSee('تأیید شده؛ در انتظار تسویه');
        app(TeamWalletWithdrawal::class)->reject($admin, $team, (int) $request->id);
        $this->get($url)->assertOk()->assertSee('رد شده')->assertSee('آزادسازی وجه');
        $this->assertDatabaseHas('team_wallets', ['team_id'=>$team->id, 'available'=>150000, 'reserved'=>0]);
    }

    public function test_outsider_cannot_read_or_submit_and_unconfigured_policy_is_closed(): void
    {
        config(['teams.dashboard_enabled'=>true, 'teams.withdrawal_min'=>null]);
        $this->withoutVite();
        $team = Team::factory()->create();
        $url = route('dashboard.teams.finance.wallet.withdrawals', $team->public_id);
        $this->actingAs($team->owner)->get($url)->assertOk()->assertSee('سیاست مبلغ و تعداد برداشت هنوز تنظیم نشده است.')->assertDontSee('id="withdrawal-request"', false);
        $this->post($url, ['card_id'=>'invalid', 'amount'=>10000, 'key'=>'test'])->assertSessionHasErrors('confirmed');
        $outsider = User::findOrFail(Seeded::MEMBER_ID);
        $this->actingAs($outsider)->get($url)->assertForbidden();
        $this->post($url, ['card_id'=>'invalid', 'amount'=>10000, 'key'=>'test', 'confirmed'=>'1'])->assertForbidden();
        $this->assertDatabaseMissing('team_wallets', ['team_id'=>$team->id]);
    }
}
