<?php

namespace Tests\KnownBugs;

use App\Enums\FrozenAssetTypes;
use App\Enums\PaymentStatuses;
use App\Models\Competition\Competition;
use App\Models\CompetitionDiscountCode;
use App\Models\FrozenAssets;
use App\Models\Order;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\competition\RegisteredCompetitionNotification;
use App\Services\OTPService;
use App\Services\Vip\DiscountCodeVIPService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Characterization\Concerns\MoneyFixtures;
use Tests\TestCase;

/**
 * Money defects. Every test asserts the CORRECT behavior, so it fails until the bug is fixed.
 * Register: tests/known-bugs.php.
 */
#[Group('known-bug')]
class MoneyKnownBugsTest extends TestCase
{
    use DatabaseTransactions;
    use MoneyFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMoney();
    }

    #[Group('KB-02')]
    #[Group('TRN-05')]
    public function test_kb02_withdrawing_after_the_start_gives_no_refund()
    {
        $competition = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer', 100000);
        $this->buyTicket($buyer, $competition)->assertJson(['ok' => true]);
        $competition->matches()->create([
            'host_id' => $competition->participants()->value('id'), 'step' => 1,
        ]);
        $competition->forceFill(['start_at' => now()->subDays(3)])->saveQuietly();

        $this->actingAs($buyer->fresh())->get(route('dashboard.competitions.cansel', ['id' => $competition->id]))->assertRedirect();

        $this->assertSame(0, (int) $buyer->fresh()->wallet, 'KB-02: the ticket was refunded 3 days after the tournament started');
    }

    #[Group('KB-04')]
    #[Group('PAY-04')]
    #[Group('PAY-05')]
    public function test_kb04_an_abandoned_combined_payment_returns_the_wallet_part()
    {
        $competition = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer', 40000);
        $this->gatewayAcceptsPurchase();
        $this->buyTicket($buyer, $competition)->assertJson(['ok' => true]);
        $this->assertSame(0, (int) $buyer->fresh()->wallet);

        // the user never comes back from the bank; the order expires when it is next read
        $this->travel(3)->hours();
        $this->actingAs($buyer->fresh())->getJson(route('dashboard.payments.ajax'));
        $this->assertSame(PaymentStatuses::FAILED->value, (int) $this->lastOrder($buyer)->status);

        $this->assertSame(40000, (int) $buyer->fresh()->wallet, 'KB-04: the order failed but the wallet money was not returned');
    }

    #[Group('KB-05')]
    #[Group('PAY-03')]
    public function test_kb05_the_held_entrance_money_is_recorded_for_the_organizer()
    {
        $organizer = $this->user('organizer');
        $competition = $this->competition('cup', $organizer);
        $buyer = $this->user('buyer', 100000);

        $this->buyTicket($buyer, $competition)->assertJson(['ok' => true]);

        $asset = FrozenAssets::where('competition_id', $competition->id)->sole();
        $owner = DB::table('financials')->where('financialable_type', morphName($asset))->where('financialable_id', $asset->id)->value('user_id');
        $this->assertSame($organizer->id, (int) $owner, 'KB-05: the organizer\'s frozen asset is listed in the buyer\'s financial history');
    }

    #[Group('KB-05')]
    #[Group('TRN-04')]
    public function test_kb05_a_bank_callback_without_a_session_still_registers_the_buyer()
    {
        $competition = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer');
        $this->gatewayAcceptsPurchase();
        $this->buyTicket($buyer, $competition, [])->assertOk();
        $order = $this->lastOrder($buyer);
        $this->bankConfirms();
        $this->app['auth']->forgetGuards();

        $response = $this->get(route('gateway.callback', ['payment_id' => $order->payment_id]));

        $this->assertSame(200, $response->status(), 'KB-05: callback without a session crashed: ' . $response->exception?->getMessage());
        $this->assertSame(1, $competition->participants()->count());
    }

    #[Group('KB-07')]
    #[Group('PAY-11')]
    public function test_kb07_two_simultaneous_coupon_requests_cannot_spend_the_same_balance()
    {
        $organizer = $this->user('organizer', 50000, ['is_VIP' => 1]);
        $organizer->meta()->create(['key' => 'isPro', 'value' => json_encode(['isPro' => true, 'expired_at' => '2035-01-01 12:00:00'])]);
        $competition = $this->competition('cup', $organizer);
        $this->actingAs($organizer->fresh());
        // both requests loaded the user before either of them wrote
        [$first, $second] = [User::find($organizer->id), User::find($organizer->id)];

        app(DiscountCodeVIPService::class)->createDiscountCode($first, $competition->id, 50000);
        try {
            app(DiscountCodeVIPService::class)->createDiscountCode($second, $competition->id, 50000);
        } catch (\Exception $e) {
            // refusing the second request is the correct outcome
        }

        $this->assertSame(
            50000,
            (int) FrozenAssets::where('user_id', $organizer->id)->sum('amount'),
            'KB-07: more money was frozen for coupons than the wallet ever held'
        );
    }

    #[Group('KB-07')]
    #[Group('PAY-08')]
    public function test_kb07_two_simultaneous_payout_confirmations_cannot_spend_the_same_balance()
    {
        $user = $this->verify($this->user('member', 200000));
        $stale = User::find($user->id); // the second request loaded the user before the first one wrote

        $this->actingAs($user)->post(route('dashboard.payments.check'), ['requestAmount' => 200000])->assertSessionHasNoErrors();
        $otp = session(OTPService::OTP_TOKEN_SESSION_NAME); // both requests read the session before either cleared it

        $this->confirmOtp($user)->assertSessionHasNoErrors();
        $this->assertSame(0, (int) $user->fresh()->wallet);
        $this->withSession([OTPService::OTP_TOKEN_SESSION_NAME => $otp])
            ->actingAs($stale)->post(route('dashboard.payments.check.otp'), ['otp' => $otp['token']]);

        $this->assertSame(
            1,
            FrozenAssets::where('user_id', $user->id)->where('type', FrozenAssetTypes::WITHDRAW_REQUEST)->count(),
            'KB-07: a second payout was created from a balance that was already spent'
        );
    }

    #[Group('KB-08')]
    #[Group('PAY-08')]
    public function test_kb08_the_payout_code_stops_working_after_repeated_wrong_guesses()
    {
        $user = $this->verify($this->user('member', 500000));
        $this->actingAs($user)->post(route('dashboard.payments.check'), ['requestAmount' => 200000])->assertSessionHasNoErrors();
        $code = (int) session(OTPService::OTP_TOKEN_SESSION_NAME)['token'];

        for ($i = 1; $i <= 30; $i++) {
            $guess = $code + $i > 9999 ? $code - $i : $code + $i;
            $this->actingAs($user->fresh())->post(route('dashboard.payments.check.otp'), ['otp' => $guess]);
        }
        $this->actingAs($user->fresh())->post(route('dashboard.payments.check.otp'), ['otp' => $code]);

        $this->assertSame(500000, (int) $user->fresh()->wallet, 'KB-08: the code was still accepted after 30 wrong guesses');
    }

    #[Group('KB-09')]
    #[Group('PAY-11')]
    #[Group('PAY-12')]
    public function test_kb09_a_coupon_held_by_a_pending_order_cannot_be_used_again()
    {
        $organizer = $this->user('organizer', 100000, ['is_VIP' => 1]);
        $organizer->meta()->create(['key' => 'isPro', 'value' => json_encode(['isPro' => true, 'expired_at' => '2035-01-01 12:00:00'])]);
        $competition = $this->competition('cup', $organizer);
        $this->actingAs($organizer->fresh());
        $coupon = app(DiscountCodeVIPService::class)->createDiscountCode($organizer->fresh(), $competition->id, 30000);
        $this->gatewayAcceptsPurchase();

        foreach (['first', 'second'] as $label) {
            $this->buyTicket($this->user($label), $competition, ['amount' => 100000, 'coupon' => $coupon->code]);
        }

        $this->assertSame(
            1,
            Order::where('discount', $coupon->id)->where('discount_type', (new CompetitionDiscountCode())->getMorphClass())->count(),
            'KB-09: one single-use coupon is discounting two orders'
        );
    }

    #[Group('KB-17')]
    #[Group('NOT-02')]
    public function test_kb17_no_sms_is_sent_when_the_wallet_does_not_cover_it()
    {
        $organizer = $this->user('organizer', 50); // an SMS costs 100
        $competition = $this->competition('cup', $organizer, ['want_send_sms' => 1]);
        $player = $this->user('player');
        $player->meta()->create(['key' => 'receive_sms', 'value' => '1']);

        app(SmsChannel::class)->send($player->fresh(), new RegisteredCompetitionNotification($competition));

        $this->assertCount(0, $this->sms->sent, 'KB-17: an SMS costing 100 was sent from a wallet holding 50');
    }
}
