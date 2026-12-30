<?php

namespace Tests\Feature;

use App\Competition\Commands\CancelCompetitionCommand;
use App\Enums\CompetitionStatus;
use App\Enums\FrozenAssetTypes;
use App\Enums\PaymentStatuses;
use App\Models\Competition\Competition;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\Game;
use App\Models\Order;
use App\Models\User;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Shetabit\Payment\Facade\Payment;
use Tests\TestCase;

/**
 * Ticket purchase: the server decides price and eligibility, refunds return exactly what was paid.
 * Runs against the configured database inside a rolled-back transaction.
 */
class TicketPaymentSecurityTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private Competition $competition;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Event::fake([\App\Events\Competition\RegisterCompetition::class]);

        $this->owner       = $this->makeUser();
        $this->competition = $this->makeCompetition($this->owner);
    }

    public function test_the_client_cannot_choose_the_ticket_price()
    {
        $user = $this->makeUser(['wallet' => 150000]);

        $this->pay($user, ['amount' => 1, 'wallet' => 1])->assertJson(['ok' => true]);

        $this->assertSame(50000, (int) $user->fresh()->wallet);
        $this->assertSame(1, $this->competition->participants()->count());
        $order = Order::where('user_id', $user->id)->sole();
        $this->assertSame(100000, (int) $order->payed);
        $this->assertSame(100000, $this->frozenEntrance());
    }

    public function test_a_zero_amount_does_not_register_a_user_without_money()
    {
        $user = $this->makeUser(['wallet' => 0]);

        $this->pay($user, ['amount' => 0, 'wallet' => 1]);

        $this->assertSame(0, $this->competition->participants()->count());
        $this->assertSame(0, $this->frozenEntrance());
    }

    public function test_injected_wallet_and_retry_fields_are_ignored()
    {
        $user = $this->makeUser(['wallet' => 150000]);

        $this->pay($user, ['wallet' => 1, 'wallet_used' => 900000, 'data' => ['retries' => 5], 'tariffId' => 1])
            ->assertJson(['ok' => true]);

        $order = Order::where('user_id', $user->id)->sole();
        $this->assertSame(0, (int) $order->wallet_used);
        $this->assertSame(100000, (int) $order->payed);
        $this->assertSame(1, $this->competition->participants()->count());
    }

    public function test_team_competition_rejects_individual_ticket_and_direct_payment_without_debit()
    {
        $this->competition->forceFill(['is_team' => 1, 'team_starter_count' => 2,
            'team_reserve_count' => 0, 'team_refund_percentage' => 100])->saveQuietly();
        $user = $this->makeUser(['wallet' => 150000]);

        $this->actingAs($user)->postJson(route('competitions.single.action', $this->competition->id),
            ['action' => 'ticket', 'wallet' => 1, 'amount' => 100000])->assertJson(['ok' => false]);
        $this->pay($user, ['wallet' => 1, 'amount' => 100000]);

        $this->assertSame(150000, (int) $user->fresh()->wallet);
        $this->assertSame(0, $this->competition->participants()->count());
        $this->assertSame(0, $this->frozenEntrance());
        $this->assertFalse(Order::where('user_id', $user->id)->exists());
    }

    public function test_a_closed_competition_cannot_be_bought()
    {
        $this->competition->forceFill(['status' => CompetitionStatus::CANCELED])->saveQuietly();
        $user = $this->makeUser(['wallet' => 150000]);

        $this->pay($user, ['wallet' => 1]);

        $this->assertSame(150000, (int) $user->fresh()->wallet);
        $this->assertSame(0, $this->competition->participants()->count());
    }

    public function test_cancelling_refunds_confirmed_orders_only_and_only_once()
    {
        $user = $this->makeUser(['wallet' => 100000]);
        $this->pay($user, ['wallet' => 1])->assertJson(['ok' => true]);

        $pendingBuyer = $this->makeUser(['wallet' => 0]);
        $pending      = $this->makeOrder($pendingBuyer, ['status' => PaymentStatuses::PENDING->value, 'payed' => 100000]);
        $this->competition->orders()->attach(['order_id' => $pending->id]);

        $command = app(CancelCompetitionCommand::class);
        $command->refundParticipantsRegistration($this->competition);
        $command->refundParticipantsRegistration($this->competition);

        $this->assertSame(100000, (int) $user->fresh()->wallet);
        $this->assertSame(0, (int) $pendingBuyer->fresh()->wallet);
        $this->assertSame(0, $this->frozenEntrance());
    }

    public function test_money_confirmed_by_the_bank_is_kept_when_the_purchase_fails()
    {
        $user  = $this->makeUser(['wallet' => 0]);
        $order = $this->makeOrder($user, ['status' => PaymentStatuses::PENDING->value, 'payed' => 101000, 'driver' => 'zarinpal']);
        $this->competition->forceFill(['status' => CompetitionStatus::CANCELED])->saveQuietly();
        $this->fakeBankConfirmation();

        $this->actingAs($user)->get(route('gateway.callback', ['payment_id' => $order->payment_id]))->assertOk();
        $this->actingAs($user)->get(route('gateway.callback', ['payment_id' => $order->payment_id]))->assertOk();

        $this->assertSame(101000, (int) $user->fresh()->wallet);
        $this->assertSame(0, $this->competition->participants()->count());
    }

    public function test_a_confirmed_gateway_payment_registers_once()
    {
        $user  = $this->makeUser(['wallet' => 0]);
        $order = $this->makeOrder($user, ['status' => PaymentStatuses::PENDING->value, 'payed' => 101000, 'driver' => 'zarinpal']);
        $this->fakeBankConfirmation();

        $this->actingAs($user)->get(route('gateway.callback', ['payment_id' => $order->payment_id]))->assertOk();
        $this->actingAs($user)->get(route('gateway.callback', ['payment_id' => $order->payment_id]))->assertOk();

        $this->assertSame(1, $this->competition->participants()->count());
        $this->assertSame(PaymentStatuses::CONFIRMED->value, (int) $order->fresh()->status);
        $this->assertSame($order->fresh()->netAmount(), $this->frozenEntrance());
        $this->assertSame(0, (int) $user->fresh()->wallet);
    }

    public function test_a_non_user_participant_never_resolves_to_a_user_with_the_same_id()
    {
        $user        = $this->makeUser();
        $participant = $this->competition->participants()->create([
            'participant_type' => 'Unregistered',
            'participant_id'   => $user->id,
        ]);

        $this->assertNull($participant->fresh()->user);
        $this->assertNull($this->competition->participants()->with('user')->first()->user);
    }

    public function test_a_serialized_user_has_no_password()
    {
        $this->assertArrayNotHasKey('password', $this->makeUser()->toArray());
    }

    public function test_the_registration_form_buys_a_ticket_and_withdrawing_returns_the_money()
    {
        $this->competition->forceFill(['start_at' => now()->addDays(30)])->saveQuietly();
        $user = $this->makeUser(['wallet' => 100000]);

        $this->actingAs($user)
            ->postJson(route('competitions.single.action', $this->competition->id), ['action' => 'ticket', 'wallet' => 1, 'amount' => 0])
            ->assertJson(['ok' => true]);

        $this->assertSame(0, (int) $user->fresh()->wallet);
        $this->assertSame(100000, $this->frozenEntrance());

        $this->actingAs($user)->get(route('dashboard.competitions.cansel', ['id' => $this->competition->id]));

        $this->assertSame(0, $this->competition->participants()->count());
        $this->assertSame(100000, (int) $user->fresh()->wallet);
        $this->assertSame(0, $this->frozenEntrance());
        $this->assertSame(PaymentStatuses::REFUNDED->value, (int) Order::where('user_id', $user->id)->sole()->status);
    }

    public function test_a_combined_payment_sends_only_what_the_wallets_do_not_cover_to_the_gateway()
    {
        $this->competition->forceFill(['entry_price' => 1000000])->saveQuietly();
        $user = $this->makeUser(['wallet' => 490000]);
        $user->updateGiftWallet(300000);
        Payment::shouldReceive('via->callbackUrl->purchase->pay')->andReturn(['action' => 'bank', 'inputs' => []]);

        $this->pay($user, ['wallet' => 1])->assertJson(['ok' => true]);

        $order = Order::where('user_id', $user->id)->sole();
        $this->assertSame(200000, (int) $order->gift_withdraw); // weekly gift cap
        $this->assertSame(490000, (int) $order->wallet_used);
        $this->assertSame(310000, $this->withoutFee((int) $order->payed));
        $this->assertSame(100000, (int) $user->fresh()->getGiftWallet());
    }

    public function test_gift_money_over_the_weekly_cap_does_not_count_as_wallet_balance()
    {
        $this->competition->forceFill(['entry_price' => 700000])->saveQuietly();
        $user = $this->makeUser(['wallet' => 490000]);
        $user->updateGiftWallet(300000);
        Payment::shouldReceive('via->callbackUrl->purchase->pay')->andReturn(['action' => 'bank', 'inputs' => []]);

        $this->pay($user, ['wallet' => 1])->assertJson(['ok' => true]);

        $this->assertSame(10000, $this->withoutFee((int) Order::where('user_id', $user->id)->sole()->payed));
    }

    public function test_a_gift_balance_below_the_weekly_cap_is_spent_too()
    {
        $user = $this->makeUser(['wallet' => 70000]);
        $user->updateGiftWallet(30000);

        $this->pay($user, ['wallet' => 1])->assertJson(['ok' => true]);

        $this->assertSame(0, (int) $user->fresh()->wallet);
        $this->assertSame(0, (int) $user->fresh()->getGiftWallet());
    }

    public function test_a_free_ticket_can_be_taken_again_after_withdrawing()
    {
        $this->competition->forceFill(['entry_price' => 0, 'start_at' => now()->addDays(30)])->saveQuietly();
        $user = $this->makeUser(['wallet' => 0]);

        $this->pay($user, ['wallet' => 1])->assertJson(['ok' => true]);
        $this->actingAs($user)->get(route('dashboard.competitions.cansel', ['id' => $this->competition->id]));
        $this->assertSame(0, $this->competition->participants()->count());

        $this->pay($user, ['wallet' => 1])->assertJson(['ok' => true]);
        $this->assertSame(1, $this->competition->participants()->count());
    }

    public function test_a_ticket_can_be_bought_again_after_withdrawing_without_a_refund()
    {
        // inside the no-refund window, nothing drawn yet
        $this->competition->forceFill(['start_at' => now()->addHours(10)])->saveQuietly();
        $user = $this->makeUser(['wallet' => 200000]);

        $this->pay($user, ['wallet' => 1])->assertJson(['ok' => true]);
        $this->actingAs($user)->get(route('dashboard.competitions.cansel', ['id' => $this->competition->id]));
        $this->assertSame(0, $this->competition->participants()->count());

        $this->pay($user, ['wallet' => 1])->assertJson(['ok' => true]);
        $this->assertSame(1, $this->competition->participants()->count());
        $this->assertSame(0, (int) $user->fresh()->wallet);
    }

    public function test_a_registered_user_cannot_buy_a_second_ticket()
    {
        $user = $this->makeUser(['wallet' => 200000]);

        $this->pay($user, ['wallet' => 1])->assertJson(['ok' => true]);
        $this->pay($user, ['wallet' => 1])->assertJson(['ok' => false]);

        $this->assertSame(1, $this->competition->participants()->count());
        $this->assertSame(100000, (int) $user->fresh()->wallet);
    }

    public function test_payment_and_tournament_actions_reject_missing_csrf_token(): void
    {
        $this->enableCsrfChecks();
        $user = $this->makeUser(['wallet' => 150000]);
        $this->actingAs($user)->withHeader('Sec-Fetch-Site', 'cross-site');

        $this->pay($user, ['wallet' => 1])->assertStatus(419);
        $this->postJson(route('competitions.single.action', $this->competition->id), [
            'action' => 'ticket', 'wallet' => 1,
        ])->assertStatus(419);
        $this->postJson(route('api.pay.orders', ['order_id' => 999999]))->assertStatus(419);

        $this->assertSame(150000, (int) $user->fresh()->wallet);
        $this->assertSame(0, $this->competition->participants()->count());
        $this->assertFalse(Order::where('user_id', $user->id)->exists());

        foreach (['api.pay', 'api.pay.orders'] as $name) {
            $this->assertSame(['POST'], Route::getRoutes()->getByName($name)->methods());
        }
    }

    public function test_payment_and_tournament_actions_accept_valid_csrf_token(): void
    {
        $this->enableCsrfChecks();
        $token = Str::random(40);
        $user = $this->makeUser(['wallet' => 150000]);
        $this->withSession(['_token' => $token])->withHeader('X-CSRF-TOKEN', $token);
        $this->pay($user, ['wallet' => 1])->assertJson(['ok' => true]);
        $this->assertSame(50000, (int) $user->fresh()->wallet);

        $secondUser = $this->makeUser(['wallet' => 150000]);
        $this->actingAs($secondUser)->withSession(['_token' => $token])
            ->postJson(route('competitions.single.action', $this->competition->id), [
                'action' => 'ticket', 'wallet' => 1,
            ])->assertJson(['ok' => true]);

        $this->assertSame(50000, (int) $secondUser->fresh()->wallet);
        $this->assertSame(2, $this->competition->participants()->count());
    }

    private function enableCsrfChecks(): void
    {
        $this->app->bind(VerifyCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends VerifyCsrfToken {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    private function withoutFee(int $paid): int
    {
        return (int) round($paid - app(\App\Services\Order\OrderService::class)->get_site_earn_from_transaction($paid));
    }

    private function fakeBankConfirmation(): void
    {
        // a real receipt: the order serializes it
        $receipt = new \Shetabit\Multipay\Receipt('zarinpal', 'ref');
        Payment::shouldReceive('via->amount->transactionId->verify')->andReturn($receipt);
    }

    private function frozenEntrance(): int
    {
        return (int) $this->owner->frozenAssets()
            ->where('competition_id', $this->competition->id)
            ->where('type', FrozenAssetTypes::AS_ENTER)
            ->sum('amount');
    }

    private function pay(User $user, array $data)
    {
        return $this->actingAs($user)->postJson(route('api.pay'), $data + [
            'orderable_type' => 'Competitions',
            'orderable_id'   => $this->competition->id,
        ]);
    }

    private function makeOrder(User $user, array $attributes): Order
    {
        $this->actingAs($user); // OrderObserver links the order to the signed-in user

        return Order::create($attributes + [
            'user_id'       => $user->id,
            'payment_id'    => Str::random(32),
            'payed_for'     => 'Competitions',
            'payed_for_id'  => $this->competition->id,
            'real_amount'   => 100000,
            'driver'        => 'wallet',
            'transaction_id' => Str::random(12),
        ]);
    }

    private function makeUser(array $attributes = []): User
    {
        return User::forceCreate($attributes + [
            'username'    => 'pay' . Str::lower(Str::random(10)),
            'displayName' => 'کاربر تست',
            'email'       => Str::random(12) . '@example.test',
            'password'    => bcrypt(Str::random(16)),
            'socials'     => '[]',
            'code_melli'  => '',
            'cart_number' => '',
            'inactive'    => 0,
            'is_VIP'      => 0,
            'type'        => 2,
        ])->fresh();
    }

    private function makeCompetition(User $owner): Competition
    {
        return Competition::forceCreate([
            'user_id'         => $owner->id,
            'game_id'         => Game::query()->value('id'),
            'title'           => 'مسابقه تست پرداخت',
            'slug'            => 'pay-test-' . Str::lower(Str::random(8)),
            'type'            => 1,
            'publish'         => 1,
            'is_online'       => 0,
            'is_public'       => 1,
            'is_team'         => 0,
            'want_send_sms'   => 0,
            'status'          => CompetitionStatus::SIGNING_UP,
            'capacity'        => 8,
            'entry_price'     => 100000,
            'approval_status' => CompetitionApprovalStatus::APPROVED,
            'start_at'        => now()->addDays(3),
        ]);
    }
}
