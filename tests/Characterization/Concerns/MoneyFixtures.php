<?php

namespace Tests\Characterization\Concerns;

use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\User;
use App\Services\SMSService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Receipt;
use Shetabit\Payment\Facade\Payment;
use Tests\Support\Seeded;

/**
 * Labelled users and competitions at a fixed clock, with the gateway and SMS provider faked.
 * Use together with DatabaseTransactions; call setUpMoney() from setUp().
 */
trait MoneyFixtures
{
    protected const CLOCK = '2030-06-01 12:00:00';

    /** @var array<string,User> */
    protected array $users = [];
    /** @var array<string,Competition> */
    protected array $competitions = [];
    protected FakeSms $sms;

    protected function setUpMoney(bool $fakeNotifications = true): void
    {
        Carbon::setTestNow(Carbon::parse(self::CLOCK));
        $this->sms = new FakeSms();
        $this->app->instance(SMSService::class, $this->sms);
        if ($fakeNotifications) {
            Notification::fake();
        }
        Event::fake([\App\Events\Competition\RegisterCompetition::class]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function user(string $label, int $wallet = 0, array $attributes = []): User
    {
        $n = count($this->users) + 1;
        $user = User::forceCreate($attributes + [
            'username'          => "char_{$label}",
            'displayName'       => "کاربر {$label}",
            'email'             => "char_{$label}@example.test",
            'phone'             => sprintf('0900001%04d', $n),
            'phone_verified_at' => now()->subMonth(),
            'password'          => 'unused',
            'socials'           => '[]',
            'code_melli'        => '',
            'cart_number'       => '',
            'inactive'          => 0,
            'is_VIP'            => 0,
            'type'              => 2,
            'wallet'            => $wallet,
            'birthday'          => '1995-03-21',
            'created_at'        => now()->subMonth(),
        ])->fresh();

        return $this->users[$label] = $user;
    }

    /** Approved identity and bank card: needed for payouts and gifts. */
    protected function verify(User $user): User
    {
        $user->meta()->create(['key' => 'identified', 'value' => '1']);
        DB::table('cards')->insert([
            'id'             => (string) Str::uuid(),
            'user_id'        => $user->id,
            'name'           => 'کاربر آزمایشی',
            'iban'           => 'IR000000000000000000000000',
            'account_number' => '0000000000000000',
            'status'         => 1,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return $user;
    }

    protected function competition(string $label, User $owner, array $attributes = []): Competition
    {
        return $this->competitions[$label] = Competition::forceCreate($attributes + [
            'user_id'         => $owner->id,
            'game_id'         => Seeded::GAME_ID,
            'title'           => "مسابقه {$label}",
            'slug'            => "char-{$label}",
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
            'start_at'        => now()->addDays(30),
        ]);
    }

    /** POST /api/pay for a ticket, as the buyer. */
    protected function buyTicket(User $user, Competition $competition, array $data = ['wallet' => 1])
    {
        return $this->actingAs($user->fresh())->postJson(route('api.pay'), $data + [
            'orderable_type' => 'Competitions',
            'orderable_id'   => $competition->id,
        ]);
    }

    protected function gatewayAcceptsPurchase(): void
    {
        Payment::shouldReceive('via->callbackUrl->purchase->pay')->andReturn(['action' => 'bank', 'inputs' => []]);
    }

    /** The next callbacks are verified as paid. Replaces any earlier gateway fake. */
    protected function bankConfirms(): void
    {
        Payment::shouldReceive('via->amount->transactionId->verify')->andReturn(new Receipt('idpay', 'test-ref'));
    }

    protected function bankDeclines(): void
    {
        Payment::shouldReceive('via->amount->transactionId->verify')->andThrow(new InvalidPaymentException('declined', 0));
    }

    protected function lastOrder(User $user): \App\Models\Order
    {
        return \App\Models\Order::query()->where('user_id', $user->id)->orderByDesc('id')->firstOrFail();
    }

    protected function bankReturns(\App\Models\Order $order, ?User $asUser = null)
    {
        return $this->actingAs($asUser ?? $order->user())->get(route('gateway.callback', ['payment_id' => $order->payment_id]));
    }

    /** Confirms the OTP that the previous request put in the session. */
    protected function confirmOtp(User $user)
    {
        return $this->actingAs($user->fresh())->post(route('dashboard.payments.check.otp'), [
            'otp' => session(\App\Services\OTPService::OTP_TOKEN_SESSION_NAME)['token'] ?? 0,
        ]);
    }
}
