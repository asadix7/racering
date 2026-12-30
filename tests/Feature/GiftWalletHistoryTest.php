<?php

namespace Tests\Feature;

use App\Enums\PaymentStatuses;
use App\Models\Order;
use App\Models\User;
use App\Services\Order\OrderRefundService;
use App\Services\Order\OrderWalletRefund;
use App\Services\Payment\GiftWalletLedger;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Characterization\Concerns\MoneyFixtures;
use Tests\TestCase;

class GiftWalletHistoryTest extends TestCase
{
    use DatabaseTransactions;
    use MoneyFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMoney();
    }

    private function history(User $user, array $query = [])
    {
        return $this->actingAs($user)->getJson(route('dashboard.payments.ajax', $query + ['ListType' => 3]))->assertOk();
    }

    private function legacyOrder(User $user, int $amount, int $status): Order
    {
        $this->actingAs($user);
        return Order::create([
            'user_id' => $user->id,
            'payment_id' => Str::random(32),
            'payed_for' => 'Competitions',
            'payed_for_id' => $this->competition('legacy', $this->user('organizer'))->id,
            'real_amount' => $amount,
            'payed' => 0,
            'gift_withdraw' => $amount,
            'wallet_used' => 0,
            'driver' => 'wallet',
            'status' => $status,
        ]);
    }

    public function test_credits_are_visible_only_to_their_owner_without_changing_cash_history(): void
    {
        $buyer = $this->user('buyer', 7000);
        $other = $this->user('other');
        $ledger = app(GiftWalletLedger::class);
        $ledger->post($buyer, 100000, 'admin_credit', 'adjustment:1', 'adjustment:1');
        $ledger->post($buyer, 20000, 'transfer_received', 'sender:2', 'gift:1');
        $ledger->post($other, 50000, 'admin_credit', 'adjustment:2', 'adjustment:2');

        $this->history($buyer)->assertJsonPath('countAll', 2)
            ->assertJsonPath('payments.0.title', 'دریافت هدیه')
            ->assertJsonPath('payments.0.amount', '20,000')
            ->assertJsonPath('payments.0.color', 'green')
            ->assertJsonPath('payments.1.title', 'افزایش هدیه توسط مدیریت');
        $this->history($other)->assertJsonPath('countAll', 1)
            ->assertJsonPath('payments.0.amount', '50,000');
        $this->history($buyer, ['ListType' => 1])->assertJsonPath('countAll', 0);
        $this->assertSame(7000, (int) $buyer->fresh()->wallet);
        $this->assertSame(120000.0, $buyer->fresh()->getGiftWallet());
    }

    public function test_legacy_refunded_order_keeps_both_history_rows(): void
    {
        $buyer = $this->user('buyer');
        $order = $this->legacyOrder($buyer, 40000, PaymentStatuses::REFUNDED->value);
        $this->history($buyer)->assertJsonPath('countAll', 2)
            ->assertJsonPath('payments.0.id', $order->id)
            ->assertJsonPath('payments.0.amount', '40,000')
            ->assertJsonPath('payments.1.amount', '40,000');
        $this->assertSame(0.0, $buyer->fresh()->getGiftWallet());
    }

    public function test_legacy_partial_refund_then_full_refund_preserves_original_debit_once(): void
    {
        $buyer = $this->user('buyer');
        $order = $this->legacyOrder($buyer, 40000, PaymentStatuses::CONFIRMED->value);
        DB::transaction(fn () => app(OrderRefundService::class)->refund($order, 'partial', 15000));
        $this->history($buyer)->assertJsonPath('countAll', 2)
            ->assertJsonPath('payments.0.amount', '15,000')
            ->assertJsonPath('payments.1.amount', '40,000');
        DB::transaction(fn () => app(OrderRefundService::class)->refund($order, 'full'));
        $this->history($buyer)->assertJsonPath('countAll', 3)
            ->assertJsonPath('payments.0.amount', '25,000')
            ->assertJsonPath('payments.1.amount', '15,000')
            ->assertJsonPath('payments.2.amount', '40,000');
        $this->assertSame(40000.0, $buyer->fresh()->getGiftWallet());
    }

    public function test_failed_legacy_order_with_recorded_refund_keeps_both_events(): void
    {
        $buyer = $this->user('buyer');
        $order = $this->legacyOrder($buyer, 30000, PaymentStatuses::FAILED->value);
        app(OrderWalletRefund::class)->refund($order);
        $this->history($buyer)->assertJsonPath('countAll', 2)
            ->assertJsonPath('payments.0.amount', '30,000')
            ->assertJsonPath('payments.0.color', 'green')
            ->assertJsonPath('payments.1.color', 'read');
        $this->assertSame(30000.0, $buyer->fresh()->getGiftWallet());
    }

    public function test_history_does_not_expire_pending_orders_or_mutate_balances(): void
    {
        $buyer = $this->user('buyer');
        $order = $this->legacyOrder($buyer, 30000, PaymentStatuses::PENDING->value);
        $this->travel(4)->hours();
        $this->history($buyer)->assertJsonPath('countAll', 1);
        $this->assertSame(PaymentStatuses::PENDING->value, (int) DB::table('orders')->where('id', $order->id)->value('status'));
        $this->assertSame(0.0, $buyer->fresh()->getGiftWallet());
        $this->assertSame(0, DB::table('gift_wallet_transactions')->where('user_id', $buyer->id)->count());
    }

    public function test_pagination_is_stable_for_equal_timestamps_and_search_uses_filtered_count(): void
    {
        $buyer = $this->user('buyer');
        $ledger = app(GiftWalletLedger::class);
        for ($i = 1; $i <= 12; $i++) {
            $ledger->post($buyer, $i * 1000, 'admin_credit', 'adjustment:'.$i, 'adjustment:'.$i);
        }
        $this->history($buyer)->assertJsonPath('countAll', 12)
            ->assertJsonCount(10, 'payments')->assertJsonPath('payments.0.amount', '12,000');
        $this->history($buyer, ['page' => 2])->assertJsonPath('countAll', 12)
            ->assertJsonCount(2, 'payments')->assertJsonPath('payments.0.amount', '2,000');
        $this->history($buyer, ['s' => '۱۲,۰۰۰'])->assertJsonPath('countAll', 1)
            ->assertJsonPath('payments.0.amount', '12,000');
    }

    public function test_mixed_legacy_and_journal_history_has_no_duplicate_debits_or_invented_credits(): void
    {
        $buyer = $this->user('buyer', 7000);
        $buyer->updateGiftWallet(125000.25);
        $legacy = $this->legacyOrder($buyer, 40000, PaymentStatuses::CONFIRMED->value);
        $ledger = app(GiftWalletLedger::class);
        $ledger->post($buyer, 20000, 'transfer_received', 'sender:1', 'gift:1');
        $this->history($buyer)->assertJsonPath('countAll', 2);

        // Refund the legacy purchase without fabricating any old journal rows.
        DB::transaction(fn () => app(OrderRefundService::class)->refund($legacy, 'legacy refund'));
        $this->history($buyer)->assertJsonPath('countAll', 3);
        $this->assertSame(185000.25, $buyer->fresh()->getGiftWallet());
        $this->assertSame(7000, (int) $buyer->fresh()->wallet);
        $this->assertSame(2, DB::table('gift_wallet_transactions')->where('user_id', $buyer->id)->count());
        $this->history($buyer, ['s' => '۴۰٬۰۰۰'])->assertOk(); // Unicode input must not mutate state.
        $this->history($buyer, ['s' => '40000'])->assertJsonPath('countAll', 2);
        $this->history($buyer, ['page' => 2])->assertJsonPath('countAll', 3)->assertJsonCount(0, 'payments');
        $this->assertSame(185000.25, $buyer->fresh()->getGiftWallet());
        $this->assertSame(2, DB::table('gift_wallet_transactions')->where('user_id', $buyer->id)->count());
    }

    public function test_large_journal_history_is_stably_paginated_and_account_scoped(): void
    {
        $buyer = $this->user('buyer', 7000);
        $other = $this->user('other');
        $now = now();
        $rows = [];
        for ($i = 1; $i <= 1000; $i++) {
            $rows[] = [
                'user_id' => $buyer->id,
                'delta' => 1,
                'balance_before' => (string) ($i - 1),
                'balance_after' => (string) $i,
                'kind' => 'transfer_received',
                'reference' => 'sender:1',
                'operation_key' => 'fixture:'.$i,
                'created_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('gift_wallet_transactions')->insert($chunk);
        }
        $buyer->updateGiftWallet(1000);
        app(GiftWalletLedger::class)->post($other, 99, 'transfer_received', 'sender:1', 'gift:other');

        $first = $this->history($buyer)->assertJsonPath('countAll', 1000)
            ->assertJsonCount(10, 'payments')->json('payments');
        $last = $this->history($buyer, ['page' => 100])->assertJsonPath('countAll', 1000)
            ->assertJsonCount(10, 'payments')->json('payments');
        $this->assertSame($first, $this->history($buyer)->json('payments'));
        $this->assertEmpty(array_intersect(array_column($first, 'id'), array_column($last, 'id')));
        $this->history($buyer, ['page' => 101])->assertJsonCount(0, 'payments');
        $this->history($other)->assertJsonPath('countAll', 1)->assertJsonCount(1, 'payments');
        $this->assertSame(1000.0, $buyer->fresh()->getGiftWallet());
        $this->assertSame(7000, (int) $buyer->fresh()->wallet);
        $this->assertSame(1000, DB::table('gift_wallet_transactions')->where('user_id', $buyer->id)->count());
    }
}
