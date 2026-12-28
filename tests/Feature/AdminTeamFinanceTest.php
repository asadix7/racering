<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\PaymentOrigin;
use App\Services\Team\Finance\TeamWalletLedger;
use App\Services\Team\Finance\TeamWalletWithdrawal;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\Seeded;
use Tests\TestCase;

final class AdminTeamFinanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_async_withdrawal_approval_does_not_capture_and_rejection_releases(): void
    {
        $owner = User::findOrFail(Seeded::ORGANIZER_ID);
        $admin = User::findOrFail(Seeded::GOD_ID);
        $team = Team::factory()->for($owner,'owner')->create();
        $owner->meta()->updateOrCreate(['key'=>'identified'],['value'=>'1']);
        $card = $owner->cards()->create(['name'=>'Test','iban'=>'IR062960000000100324200001','account_number'=>'100324200001','status'=>1]);
        config(['teams.withdrawal_min'=>10000,'teams.withdrawal_max'=>200000,'teams.withdrawal_daily_limit'=>2]);
        app(TeamWalletLedger::class)->credit($team,$owner,150000,PaymentOrigin::personal((int) $owner->id),'admin-fixture','admin-fixture');
        $request = app(TeamWalletWithdrawal::class)->request($owner,$team,(string) $card->id,100000,'admin-test');
        $url = route('admin.teams.finance.resolve',$request->id);
        $this->actingAs($owner)->post($url,['operation'=>'approve','consent'=>1])->assertRedirect();
        $this->assertDatabaseMissing('team_membership_events',['team_id'=>$team->id,'event'=>'wallet_withdraw_approved']);
        $this->actingAs($admin)->postJson($url,['operation'=>'settle','consent'=>1,'bank_reference'=>'admin-ref'],['X-Async-Form'=>'1'])->assertUnprocessable();
        $this->postJson($url,['operation'=>'approve'],['X-Async-Form'=>'1'])->assertUnprocessable();
        $this->postJson($url,['operation'=>'approve','consent'=>1],['X-Async-Form'=>'1'])->assertOk()->assertHeader('X-Async-Form','1')->assertJsonStructure(['notice','url']);
        $this->assertDatabaseHas('team_wallets',['team_id'=>$team->id,'available'=>50000,'reserved'=>100000]);
        $this->postJson($url,['operation'=>'reject','consent'=>1],['X-Async-Form'=>'1'])->assertOk();
        $this->assertDatabaseHas('team_wallets',['team_id'=>$team->id,'available'=>150000,'reserved'=>0]);
    }
}
