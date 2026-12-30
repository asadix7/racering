<?php

namespace Tests\Feature;

use App\Competition\Commands\CancelCompetitionCommand;
use App\Enums\PaymentStatuses;
use App\Models\WalletTransaction;
use App\Models\Order;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Receipt;
use Shetabit\Payment\Facade\Payment;
use App\Services\Order\OrderRefundService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Characterization\Concerns\MoneyFixtures;
use Tests\TestCase;

/** G.1: preserve financial outcomes before changing the gift history implementation. */
#[Group('PAY-09')]
class GiftWalletBaselineTest extends TestCase
{
    use DatabaseTransactions;
    use MoneyFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMoney();
    }

    public function test_gift_transfer_preserves_cash_and_gift_separation(): void
    {
        $sender = $this->verify($this->user('sender', 500000));
        $receiver = $this->verify($this->user('receiver', 7000));
        $receiver->updateGiftWallet(10000);

        $this->actingAs($sender)->post(route('dashboard.payments.checkAddGift'), [
            'requestAmount' => 100000, 'userInfo' => $receiver->username,
        ])->assertSessionHasNoErrors();
        $this->confirmOtp($sender)->assertSessionHasNoErrors();

        $this->assertSame(400000, (int) $sender->fresh()->wallet);
        $this->assertSame(0, (int) $sender->fresh()->getGiftWallet());
        $this->assertSame(7000, (int) $receiver->fresh()->wallet);
        $this->assertSame(110000, (int) $receiver->fresh()->getGiftWallet());
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $sender->id, 'amount' => 100000,
            'type' => WalletTransaction::DEBIT,
            'transactionable_id' => $receiver->id,
            'description' => 'کسر مبلغ   برای شارژ هدیه',
        ]);
        $this->assertSame(1, $sender->wallTransactions()->count());
        $this->assertSame(0, $receiver->wallTransactions()->count());
        $this->assertDatabaseHas('gift_wallet_transactions', ['user_id' => $receiver->id, 'delta' => 100000, 'kind' => 'transfer_received']);
        $this->assertSame(1, DB::table('gift_wallet_transactions')->where('user_id', $receiver->id)->count());
    }

    public function test_gift_only_purchase_and_cancellation_restore_the_original_source(): void
    {
        $cup = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer');
        $buyer->updateGiftWallet(120000);

        $this->buyTicket($buyer, $cup)->assertJson(['ok' => true]);
        $order = $this->lastOrder($buyer);
        $this->assertSame(100000, (int) $order->gift_withdraw);
        $this->assertSame(0, (int) $order->payed);
        $this->assertSame(20000, (int) $buyer->fresh()->getGiftWallet());

        $command = app(CancelCompetitionCommand::class);
        $command->refundParticipantsRegistration($cup);
        $command->refundParticipantsRegistration($cup);

        $this->assertSame(120000, (int) $buyer->fresh()->getGiftWallet());
        $this->assertSame(0, (int) $buyer->fresh()->wallet);
        $this->assertSame(0, $buyer->wallTransactions()->count());
        $this->assertDatabaseHas('gift_wallet_transactions', ['user_id' => $buyer->id, 'delta' => -100000, 'kind' => 'ticket_spend', 'reference' => 'order:'.$order->id]);
        $this->assertDatabaseHas('gift_wallet_transactions', ['user_id' => $buyer->id, 'delta' => 100000, 'kind' => 'ticket_refund', 'reference' => 'order:'.$order->id]);
        $this->assertSame(2, DB::table('gift_wallet_transactions')->where('user_id', $buyer->id)->count());
        $this->assertSame(PaymentStatuses::REFUNDED->value, (int) $order->fresh()->status);
    }

    public function test_partial_refund_preserves_remaining_order_and_original_sources(): void
    {
        $cup = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer', 60000);
        $buyer->updateGiftWallet(40000);

        $this->buyTicket($buyer, $cup)->assertJson(['ok' => true]);
        $order = $this->lastOrder($buyer);
        $this->assertSame(60000, (int) $order->payed);
        $this->assertSame(40000, (int) $order->gift_withdraw);

        $stale = $order->fresh();
        DB::transaction(fn () => app(OrderRefundService::class)->refund($order, 'partial refund test', 80000));
        $this->assertSame(0, DB::transaction(fn () => app(OrderRefundService::class)->refund($stale, 'partial refund test', 80000)));
        $this->assertDatabaseHas('gift_wallet_transactions', ['user_id' => $buyer->id, 'delta' => 20000, 'kind' => 'ticket_refund']);
        $this->assertSame(2, DB::table('gift_wallet_transactions')->where('user_id', $buyer->id)->count());
        $this->assertSame(60000, (int) $buyer->fresh()->wallet);
        $this->assertSame(20000, (int) $buyer->fresh()->getGiftWallet());
        $this->assertSame(0, (int) $order->fresh()->payed);
        $this->assertSame(20000, (int) $order->fresh()->gift_withdraw);
        $this->assertSame(PaymentStatuses::CONFIRMED->value, (int) $order->fresh()->status);
    }

    public function test_declined_combined_payment_returns_both_sources_once(): void
    {
        $cup = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer', 40000);
        $buyer->updateGiftWallet(30000);
        $this->gatewayAcceptsPurchase();
        $this->buyTicket($buyer, $cup)->assertJson(['ok' => true]);
        $order = $this->lastOrder($buyer);
        $this->assertSame(30000, (int) $order->gift_withdraw);
        $this->assertSame(40000, (int) $order->wallet_used);
        $this->assertSame(0, (int) $buyer->fresh()->getGiftWallet());
        $this->assertSame(0, (int) $buyer->fresh()->wallet);

        $this->bankDeclines();
        $this->bankReturns($order)->assertOk();
        $this->bankReturns($order)->assertOk();

        $this->assertSame(30000, (int) $buyer->fresh()->getGiftWallet());
        $this->assertSame(40000, (int) $buyer->fresh()->wallet);
        $this->assertSame(0, $cup->participants()->count());
        $this->assertSame(1, $buyer->wallTransactions()->where('type', WalletTransaction::CREDIT)->count());
        $this->assertDatabaseHas('gift_wallet_transactions', ['user_id' => $buyer->id, 'delta' => -30000, 'kind' => 'ticket_spend']);
        $this->assertDatabaseHas('gift_wallet_transactions', ['user_id' => $buyer->id, 'delta' => 30000, 'kind' => 'failed_refund']);
        $this->assertSame(2, DB::table('gift_wallet_transactions')->where('user_id', $buyer->id)->count());
    }

    public function test_history_keeps_existing_order_entries_and_is_account_scoped(): void
    {
        $cup = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer');
        $buyer->updateGiftWallet(100000);
        $other = $this->user('other');

        $this->buyTicket($buyer, $cup)->assertJson(['ok' => true]);
        $order = $this->lastOrder($buyer);

        $url = route('dashboard.payments.ajax', ['ListType' => 3]);
        $this->actingAs($buyer)->getJson($url)->assertOk()
            ->assertJsonPath('countAll', 1)
            ->assertJsonPath('payments.0.id', $order->id)
            ->assertJsonPath('payments.0.amount', '100,000')
            ->assertJsonPath('payments.0.color', 'read');
        $this->actingAs($other)->getJson($url)->assertOk()
            ->assertJsonPath('countAll', 0)->assertJsonPath('payments', []);

        app(CancelCompetitionCommand::class)->refundParticipantsRegistration($cup);
        $this->actingAs($buyer)->getJson($url)->assertOk()
            ->assertJsonPath('countAll', 2)
            ->assertJsonCount(2, 'payments');
        $this->assertSame(100000, (int) $buyer->fresh()->getGiftWallet());
    }

    public function test_verified_combined_callback_returns_gateway_money_if_expiry_wins(): void
    {
        $cup = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer', 40000);
        $buyer->updateGiftWallet(30000);
        $this->gatewayAcceptsPurchase();
        $this->buyTicket($buyer, $cup)->assertJson(['ok' => true]);
        $order = $this->lastOrder($buyer);
        $gateway = (int) $order->payed;
        $this->assertGreaterThan(0, $gateway);
        $this->assertSame(30000, (int) $order->gift_withdraw);
        $this->assertSame(40000, (int) $order->wallet_used);

        // Deterministic interleaving: the real expiry command runs after the
        // callback loaded a pending order, but before bank verification returns.
        Payment::shouldReceive('via->amount->transactionId->verify')->once()->andReturnUsing(function () use ($order) {
            DB::table('orders')->where('id', $order->id)->update(['created_at' => now()->subHours(4)]);
            $this->artisan('orders:expire-pending')->assertSuccessful();

            return new Receipt('idpay', 'test-ref');
        });

        $this->bankReturns($order)->assertOk();
        $this->bankReturns($order)->assertOk();

        $this->assertSame(PaymentStatuses::FAILED->value, (int) $order->fresh()->getRawOriginal('status'));
        $this->assertSame(0, $cup->participants()->count());
        $this->assertSame(30000, (int) $buyer->fresh()->getGiftWallet());
        $this->assertSame(40000 + $gateway, (int) $buyer->fresh()->wallet);
        $this->assertSame(2, $buyer->wallTransactions()->where('type', WalletTransaction::CREDIT)->count());
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $buyer->id,
            'transactionable_id' => $order->id,
            'amount' => $gateway,
            'description' => 'واریز مبلغ پرداختی به کیف پول (خرید ناموفق)',
        ]);
        $this->assertSame(1, DB::table('gift_wallet_transactions')->where('user_id', $buyer->id)->where('kind', 'failed_refund')->count());
        $this->assertSame(2, DB::table('gift_wallet_transactions')->where('user_id', $buyer->id)->count());
    }

    public function test_stale_declined_callback_does_not_demote_a_confirmed_gift_order(): void
    {
        $cup = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer', 40000);
        $buyer->updateGiftWallet(30000);
        $this->gatewayAcceptsPurchase();
        $this->buyTicket($buyer, $cup)->assertJson(['ok' => true]);
        $order = $this->lastOrder($buyer);

        // Simulate the committed terminal status observed by a late decline.
        // This is a status interleaving test, not a second actual bank purchase.
        Payment::shouldReceive('via->amount->transactionId->verify')->once()->andReturnUsing(function () use ($order) {
            Order::query()->whereKey($order->id)->update(['status' => PaymentStatuses::CONFIRMED->value]);
            throw new InvalidPaymentException('declined', 0);
        });

        $this->bankReturns($order)->assertOk();

        $this->assertSame(PaymentStatuses::CONFIRMED->value, (int) $order->fresh()->getRawOriginal('status'));
        $this->assertSame(30000, (int) $order->fresh()->gift_withdraw);
        $this->assertSame(0, (int) $buyer->fresh()->wallet);
        $this->assertSame(0, (int) $buyer->fresh()->getGiftWallet());
        $this->assertSame(0, $buyer->wallTransactions()->where('type', WalletTransaction::CREDIT)->count());
        $this->assertSame(1, DB::table('gift_wallet_transactions')->where('user_id', $buyer->id)->count());
    }
}
