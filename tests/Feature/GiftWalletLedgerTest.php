<?php

namespace Tests\Feature;

use App\Services\Payment\GiftWalletLedger;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Characterization\Concerns\MoneyFixtures;
use Tests\TestCase;

class GiftWalletLedgerTest extends TestCase
{
    use DatabaseTransactions;
    use MoneyFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMoney();
    }

    public function test_existing_balance_is_preserved_and_operations_are_recorded(): void
    {
        $user = $this->user('buyer', 7000);
        $user->updateGiftWallet(10000.25);
        $ledger = app(GiftWalletLedger::class);

        $credit = $ledger->post($user, 100000, 'transfer_received', 'transfer:1', 'transfer:1:credit');
        $debit = $ledger->post($user, -20000, 'ticket_spend', 'order:2', 'order:2:spend');
        $refund = $ledger->post($user, 5000, 'ticket_refund', 'order:2', 'order:2:refund:1');

        $this->assertSame('10000.250000', (string) $credit->balance_before);
        $this->assertSame('110000.250000', (string) $credit->balance_after);
        $this->assertSame('110000.250000', (string) $debit->balance_before);
        $this->assertSame('90000.250000', (string) $debit->balance_after);
        $this->assertSame('95000.250000', (string) $refund->balance_after);
        $this->assertSame(95000.25, $user->fresh()->getGiftWallet());
        $this->assertSame(7000, (int) $user->fresh()->wallet);
        $this->assertSame(0, $user->wallTransactions()->count());
        $this->assertSame(3, DB::table('gift_wallet_transactions')->where('user_id', $user->id)->count());
    }

    public function test_same_operation_replayed_does_not_change_balance_twice(): void
    {
        $user = $this->user('buyer');
        $ledger = app(GiftWalletLedger::class);

        $first = $ledger->post($user, 1000, 'transfer_received', 'transfer:1', 'transfer:1:credit');
        $second = $ledger->post($user, 1000, 'transfer_received', 'transfer:1', 'transfer:1:credit');

        $this->assertSame((int) $first->id, (int) $second->id);
        $this->assertSame(1000.0, $user->fresh()->getGiftWallet());
        $this->assertSame(1, DB::table('gift_wallet_transactions')->where('user_id', $user->id)->count());
    }

    public function test_same_key_with_different_payload_is_rejected(): void
    {
        $user = $this->user('buyer');
        $ledger = app(GiftWalletLedger::class);
        $ledger->post($user, 1000, 'admin_credit', 'adjustment:1', 'adjustment:1');

        try {
            $ledger->post($user, 2000, 'admin_credit', 'adjustment:1', 'adjustment:1');
            $this->fail('Conflicting replay must be rejected.');
        } catch (DomainException) {
            $this->assertSame(1000.0, $user->fresh()->getGiftWallet());
            $this->assertSame(1, DB::table('gift_wallet_transactions')->where('user_id', $user->id)->count());
        }
    }

    public function test_debit_cannot_make_balance_negative(): void
    {
        $user = $this->user('buyer');
        $user->updateGiftWallet(500);

        try {
            app(GiftWalletLedger::class)->post($user, -501, 'ticket_spend', 'order:1', 'order:1:spend');
            $this->fail('Insufficient balance must be rejected.');
        } catch (DomainException) {
            $this->assertSame(500.0, $user->fresh()->getGiftWallet());
            $this->assertSame(0, DB::table('gift_wallet_transactions')->where('user_id', $user->id)->count());
        }
    }

    public function test_outer_transaction_rolls_back_balance_and_ledger_together(): void
    {
        $user = $this->user('buyer');
        $user->updateGiftWallet(500);

        try {
            DB::transaction(function () use ($user) {
                app(GiftWalletLedger::class)->post($user, 1000, 'transfer_received', 'transfer:1', 'transfer:1:credit');
                throw new RuntimeException('simulated failure');
            });
            $this->fail('Outer transaction must fail.');
        } catch (RuntimeException $e) {
            $this->assertSame('simulated failure', $e->getMessage());
        }

        $this->assertSame(500.0, $user->fresh()->getGiftWallet());
        $this->assertSame(0, DB::table('gift_wallet_transactions')->where('user_id', $user->id)->count());
    }

    public function test_operation_keys_are_scoped_to_account(): void
    {
        $first = $this->user('first');
        $second = $this->user('second');
        $ledger = app(GiftWalletLedger::class);
        $ledger->post($first, 1000, 'admin_credit', 'adjustment:1', 'adjustment:1');
        $ledger->post($second, 2000, 'admin_credit', 'adjustment:1', 'adjustment:1');

        $this->assertSame(1000.0, $first->fresh()->getGiftWallet());
        $this->assertSame(2000.0, $second->fresh()->getGiftWallet());
        $this->assertSame(2, DB::table('gift_wallet_transactions')->whereIn('user_id', [$first->id, $second->id])->count());
    }

    public function test_ambiguous_legacy_balance_is_not_silently_rewritten(): void
    {
        $user = $this->user('buyer');
        $user->updateGiftWallet(500);
        $user->meta()->create(['key' => 'giftWallet', 'value' => '600']);

        try {
            app(GiftWalletLedger::class)->post($user, 1000, 'transfer_received', 'transfer:1', 'transfer:1:credit');
            $this->fail('Ambiguous legacy balance must be rejected.');
        } catch (DomainException) {
            $this->assertSame(['500', '600'], $user->meta()->where('key', 'giftWallet')->orderBy('id')->pluck('value')->all());
            $this->assertSame(0, DB::table('gift_wallet_transactions')->where('user_id', $user->id)->count());
        }
    }

    public function test_missing_legacy_balance_is_created_only_on_successful_credit(): void
    {
        $user = $this->user('buyer', 7000);
        $this->assertSame(0, $user->meta()->where('key', 'giftWallet')->count());

        try {
            app(GiftWalletLedger::class)->post($user, -1, 'ticket_spend', 'order:1', 'order:1:spend');
            $this->fail('Missing balance must not allow a debit.');
        } catch (DomainException) {
            $this->assertSame(0, $user->meta()->where('key', 'giftWallet')->count());
            $this->assertSame(0, DB::table('gift_wallet_transactions')->where('user_id', $user->id)->count());
        }

        $entry = app(GiftWalletLedger::class)->post($user, 1000, 'transfer_received', 'sender:1', 'gift:1');
        $this->assertSame('0.000000', (string) $entry->balance_before);
        $this->assertSame('1000.000000', (string) $entry->balance_after);
        $this->assertSame(1, $user->meta()->where('key', 'giftWallet')->count());
        $this->assertSame(7000, (int) $user->fresh()->wallet);
    }

    public function test_six_decimal_legacy_precision_survives_credit_and_debit(): void
    {
        $user = $this->user('buyer');
        $user->meta()->create(['key' => 'giftWallet', 'value' => '123.456789']);
        $ledger = app(GiftWalletLedger::class);
        $credit = $ledger->post($user, 1000, 'transfer_received', 'sender:1', 'gift:1');
        $debit = $ledger->post($user, -1000, 'ticket_spend', 'order:1', 'order:1:spend');

        $this->assertSame('123.456789', (string) $credit->balance_before);
        $this->assertSame('1123.456789', (string) $credit->balance_after);
        $this->assertSame('1123.456789', (string) $debit->balance_before);
        $this->assertSame('123.456789', (string) $debit->balance_after);
        $this->assertSame('123.456789', $user->meta()->where('key', 'giftWallet')->value('value'));
    }

    public function test_unsupported_legacy_values_are_preserved_without_creating_entries(): void
    {
        $user = $this->user('buyer', 7000);
        foreach (['-1', '1.1234567', 'not-a-number', '1000000000000'] as $value) {
            $user->meta()->where('key', 'giftWallet')->delete();
            $user->meta()->create(['key' => 'giftWallet', 'value' => $value]);
            try {
                app(GiftWalletLedger::class)->post($user, 1, 'transfer_received', 'sender:1', 'gift:1');
                $this->fail('Unsupported balance must not be silently converted.');
            } catch (DomainException) {
                $this->assertSame($value, $user->meta()->where('key', 'giftWallet')->value('value'));
                $this->assertSame(0, DB::table('gift_wallet_transactions')->where('user_id', $user->id)->count());
                $this->assertSame(7000, (int) $user->fresh()->wallet);
            }
        }
    }

    public function test_upper_balance_limit_is_atomic(): void
    {
        $user = $this->user('buyer');
        $user->meta()->create(['key' => 'giftWallet', 'value' => '999999999999.999999']);
        try {
            app(GiftWalletLedger::class)->post($user, 1, 'transfer_received', 'sender:1', 'gift:1');
            $this->fail('Balance overflow must be rejected.');
        } catch (DomainException) {
            $this->assertSame('999999999999.999999', $user->meta()->where('key', 'giftWallet')->value('value'));
            $this->assertSame(0, DB::table('gift_wallet_transactions')->where('user_id', $user->id)->count());
        }
    }
}
