<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Payment\GiftWalletLedger;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\Support\Seeded;
use Tests\TestCase;

class GiftHistoryCounterpartTest extends TestCase
{
    use DatabaseTransactions;

    private function history(User $user, int $page = 1): array
    {
        return app(PaymentService::class)->showList(new Request(['ListType' => 3, 'page' => $page]), $user);
    }

    public function test_transfer_history_resolves_only_recorded_counterparts(): void
    {
        $sender = User::findOrFail(Seeded::ORGANIZER_ID);
        $receiver = User::findOrFail(Seeded::GOD_ID);
        $sender->forceFill(['displayName' => '<b>Sender</b>', 'profile_visibility' => 0])->saveQuietly();
        $receiver->forceFill(['displayName' => 'Receiver', 'profile_visibility' => User::PRIVATE_PROFILE])->saveQuietly();
        $ledger = app(GiftWalletLedger::class);
        $key = 'gift:'.\Illuminate\Support\Str::uuid();
        $ledger->post($receiver, 12345, 'transfer_received', 'sender:'.$sender->id, $key);
        WalletTransaction::create([
            'user_id' => $sender->id, 'amount' => 12345, 'type' => WalletTransaction::DEBIT,
            'description' => 'کسر مبلغ   برای شارژ هدیه',
            'transactionable_id' => $receiver->id, 'transactionable_type' => morphName($receiver),
            'data' => '{}',
        ]);
        $incoming = collect($this->history($receiver)['payments'])->first(fn ($row) => $row->title === 'دریافت هدیه' && $row->amount === '12,345');
        $outgoing = collect($this->history($sender)['payments'])->first(fn ($row) => $row->title === 'ارسال هدیه' && $row->amount === '12,345');
        $this->assertNotNull($incoming);
        $this->assertNotNull($outgoing);
        $this->assertSame(['role' => 'sender', 'name' => '<b>Sender</b>', 'url' => route('users.profile', $sender->username)], $incoming->giftCounterpart);
        $this->assertSame(['role' => 'receiver', 'name' => 'Receiver', 'url' => null], $outgoing->giftCounterpart);
        $this->assertSame('green', $incoming->color);
        $this->assertSame('read', $outgoing->color);
        $this->assertSame($receiver->id, $incoming->user_id);
        $this->assertSame($sender->id, $outgoing->user_id);

        $ledger->post($receiver, 12346, 'transfer_received', 'legacy:unknown', 'gift:'.\Illuminate\Support\Str::uuid());
        $ledger->post($receiver, 12347, 'admin_credit', 'admin:1', 'gift:'.\Illuminate\Support\Str::uuid());
        $rows = collect($this->history($receiver)['payments']);
        $unknown = $rows->first(fn ($row) => $row->amount === '12,346');
        $system = $rows->first(fn ($row) => $row->amount === '12,347');
        $this->assertSame(['role' => 'sender', 'name' => 'نامشخص', 'url' => null], $unknown->giftCounterpart);
        $this->assertNull($system->giftCounterpart);
        $this->assertFalse($rows->contains(fn ($row) => $row->title === 'ارسال هدیه' && $row->amount === '12,345'));
    }
}
