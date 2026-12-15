<?php

namespace Tests\Characterization;

use App\Competition\Commands\CancelCompetitionCommand;
use App\Enums\FrozenAssetTypes;
use App\Enums\PaymentStatuses;
use App\Models\Competition\Competition;
use App\Models\CompetitionDiscountCode;
use App\Models\Discount;
use App\Models\Enums\CompetitionApprovalStatus;
use App\Models\FrozenAssets;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\competition\RegisteredCompetitionNotification;
use App\Services\Competition\CompetitionApprovalService;
use App\Services\Vip\DiscountCodeVIPService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\Characterization\Concerns\MoneyFixtures;
use Tests\Characterization\Concerns\RecordsLedger;
use Tests\Support\Seeded;
use Tests\TestCase;

/**
 * What every money path writes today. A snapshot difference means money moves differently than before.
 * Baselines: tests/__snapshots__/ledger/.
 */
#[Group('characterization')]
#[Group('P0')]
class LedgerScenarioTest extends TestCase
{
    use DatabaseTransactions;
    use MoneyFixtures;
    use RecordsLedger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMoney();
    }

    // ── creating a tournament ───────────────────────────────────

    #[Group('TRN-02')]
    public function test_organizer_publishes_a_paid_tournament_from_the_wallet()
    {
        $organizer = $this->user('organizer', 2000000);

        $this->actingAs($organizer)
            ->post(route('dashboard.competitions.store'), $this->tournamentForm())
            ->assertSessionHasNoErrors();

        $this->labelCreatedTournament($organizer);
        $this->assertLedger('create-tournament-wallet', ['TRN-02']);
    }

    #[Group('TRN-02')]
    #[Group('PAY-03')]
    public function test_organizer_without_money_prepays_a_tournament_through_the_gateway()
    {
        $organizer = $this->user('organizer', 0);
        // sent form-encoded, as the wizard does ($.ajax)
        $prepay = $this->actingAs($organizer)
            ->post(route('dashboard.competitions.prepay'), $this->tournamentForm(), ['Accept' => 'application/json'])
            ->assertJson(['ok' => true, 'need_payment' => true]);

        $this->gatewayAcceptsPurchase();
        $this->actingAs($organizer)->postJson(route('api.pay'), [
            'amount' => $prepay->json('shortfall'), 'data' => $prepay->json('token'),
        ])->assertOk();
        $this->bankConfirms();
        $this->bankReturns($this->lastOrder($organizer))->assertOk();

        $this->labelCreatedTournament($organizer);
        $this->assertLedger('create-tournament-prepay', ['TRN-02', 'PAY-03', 'PAY-06']);
    }

    // ── buying a ticket ─────────────────────────────────────────

    #[Group('TRN-04')]
    #[Group('PAY-02')]
    public function test_ticket_paid_from_the_wallet()
    {
        $competition = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer', 150000);

        $this->buyTicket($buyer, $competition)->assertJson(['ok' => true]);

        // KB-05: current behavior is wrong: the organizer's frozen-asset row appears in the buyer's financials
        $this->assertLedger('ticket-wallet', ['PAY-01', 'PAY-02', 'TRN-04']);
    }

    #[Group('PAY-03')]
    public function test_ticket_paid_through_the_gateway_and_the_callback_replayed()
    {
        $competition = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer');
        $this->gatewayAcceptsPurchase();
        $this->buyTicket($buyer, $competition, [])->assertOk();
        $order = $this->lastOrder($buyer);
        $this->bankConfirms();

        $this->bankReturns($order)->assertOk();
        $this->bankReturns($order)->assertOk();

        $this->assertSame(1, $competition->participants()->count());
        $this->assertLedger('ticket-gateway-success-replay', ['PAY-01', 'PAY-03', 'TRN-04']);
    }

    #[Group('PAY-03')]
    public function test_ticket_declined_by_the_bank()
    {
        $competition = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer');
        $this->gatewayAcceptsPurchase();
        $this->buyTicket($buyer, $competition, [])->assertOk();
        $this->bankDeclines();

        $this->bankReturns($this->lastOrder($buyer))->assertOk();

        $this->assertSame(0, $competition->participants()->count());
        $this->assertLedger('ticket-gateway-declined', ['PAY-03']);
    }

    #[Group('PAY-04')]
    public function test_combined_payment_confirmed()
    {
        $competition = $this->competition('cup', $this->user('organizer'), ['entry_price' => 100000]);
        $buyer = $this->user('buyer', 40000);
        $this->gatewayAcceptsPurchase();
        $this->buyTicket($buyer, $competition)->assertJson(['ok' => true]);
        $this->bankConfirms();

        $this->bankReturns($this->lastOrder($buyer))->assertOk();

        $this->assertSame(1, $competition->participants()->count());
        $this->assertLedger('ticket-combined-success', ['PAY-04', 'TRN-04']);
    }

    #[Group('PAY-04')]
    public function test_combined_payment_declined_returns_the_wallet_part_once()
    {
        $competition = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer', 40000);
        $this->gatewayAcceptsPurchase();
        $this->buyTicket($buyer, $competition)->assertJson(['ok' => true]);
        $order = $this->lastOrder($buyer);
        $this->bankDeclines();

        $this->bankReturns($order)->assertOk();
        $this->bankReturns($order)->assertOk();

        $this->assertSame(40000, (int) $buyer->fresh()->wallet);
        $this->assertLedger('ticket-combined-declined', ['PAY-04']);
    }

    #[Group('PAY-02')]
    public function test_gift_wallet_is_spent_up_to_the_weekly_cap()
    {
        $organizer = $this->user('organizer');
        $first  = $this->competition('first', $organizer, ['entry_price' => 150000, 'capacity' => 16]);
        $second = $this->competition('second', $organizer, ['entry_price' => 150000, 'capacity' => 16]);
        $buyer = $this->user('buyer', 400000);
        $buyer->updateGiftWallet(300000);

        $this->buyTicket($buyer, $first)->assertJson(['ok' => true]);
        $this->buyTicket($buyer, $second)->assertJson(['ok' => true]);

        $this->assertLedger('ticket-gift-weekly-cap', ['PAY-02', 'TRN-04']);
    }

    #[Group('PAY-05')]
    public function test_abandoned_combined_payment_goes_stale()
    {
        $competition = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer', 40000);
        $this->gatewayAcceptsPurchase();
        $this->buyTicket($buyer, $competition)->assertJson(['ok' => true]);

        $this->travel(3)->hours();
        $this->assertSame(PaymentStatuses::FAILED->value, (int) $this->lastOrder($buyer)->status);

        // Expired combined orders now return the wallet deduction (upstream fix for KB-04).
        $this->assertSame(40000, (int) $buyer->fresh()->wallet);
        $this->assertLedger('ticket-combined-abandoned', ['PAY-04', 'PAY-05']);
    }

    // ── leaving, cancelling, finishing ──────────────────────────

    #[Group('TRN-05')]
    public function test_withdrawal_long_before_the_start_is_refunded()
    {
        [$competition, $buyer] = $this->registeredPlayer(now()->addDays(30));

        $this->withdraw($buyer, $competition);

        $this->assertLedger('withdraw-before-window', ['TRN-05']);
    }

    #[Group('TRN-05')]
    public function test_withdrawal_inside_the_no_refund_window()
    {
        [$competition, $buyer] = $this->registeredPlayer(now()->addHours(10));

        $this->withdraw($buyer, $competition);

        $this->assertLedger('withdraw-inside-window', ['TRN-05']);
    }

    #[Group('TRN-05')]
    public function test_withdrawal_more_than_48_hours_after_the_start()
    {
        [$competition, $buyer] = $this->registeredPlayer(now()->addDays(30));
        $competition->forceFill(['start_at' => now()->subDays(3)])->saveQuietly();

        $this->withdraw($buyer, $competition);

        // KB-02: current behavior is wrong: the ticket is refunded although the tournament started 3 days ago
        $this->assertLedger('withdraw-after-start', ['TRN-05']);
    }

    #[Group('TRN-06')]
    public function test_organizer_cancels_an_offline_tournament_with_three_paid_entrants()
    {
        $organizer = $this->user('organizer', 1000000);
        $competition = $this->competition('cup', $organizer);
        $this->actingAs($organizer);
        app(CancelCompetitionCommand::class)->decreaseAndFreezePriceForCancellation($competition, $organizer, 5);
        $this->holdPrizes($organizer, $competition, [300000]);
        foreach (['first', 'second', 'third'] as $label) {
            $this->buyTicket($this->user($label, 100000), $competition)->assertJson(['ok' => true]);
        }

        $this->actingAs($organizer->fresh());
        app(CancelCompetitionCommand::class)->execute($competition->fresh());

        $this->assertLedger('cancel-tournament', ['TRN-06']);
    }

    #[Group('TRN-03')]
    public function test_admin_rejects_a_pending_tournament_and_everything_returns_to_the_organizer()
    {
        $organizer = $this->user('organizer', 2000000);
        $this->actingAs($organizer)->post(route('dashboard.competitions.store'), $this->tournamentForm())->assertSessionHasNoErrors();
        $competition = $this->labelCreatedTournament($organizer);

        $admin = User::findOrFail(Seeded::GOD_ID);
        $this->actingAs($admin);
        app(CompetitionApprovalService::class)->reject($competition, $admin, 'دلیل آزمایشی');

        $this->assertSame(2000000, (int) $organizer->fresh()->wallet);
        $this->assertLedger('reject-tournament', ['TRN-03', 'TRN-02']);
    }

    #[Group('TRN-12')]
    public function test_finishing_with_vacant_prizes_then_running_the_return_command_twice()
    {
        $organizer = $this->user('organizer', 1000000);
        $competition = $this->competition('cup', $organizer, ['entry_price' => 100000, 'start_at' => now()->addDays(3)]);
        $this->actingAs($organizer);
        $this->holdPrizes($organizer, $competition, [300000, 200000, 100000]);
        foreach (['first', 'second'] as $label) {
            $this->buyTicket($this->user($label, 100000), $competition)->assertJson(['ok' => true]);
        }
        [$host, $guest] = $competition->participants()->orderBy('participant_id')->get()->all();
        $competition->forceFill(['start_at' => now()->subDay()])->saveQuietly();
        $competition->matches()->create([
            'host_id' => $host->id, 'guest_id' => $guest->id, 'winner' => $host->id,
            'step' => 1, 'is_final' => 1, 'start_at' => now()->subHour(), 'end_at' => now(),
        ]);

        $this->actingAs($organizer->fresh());
        $this->assertTrue($competition->fresh()->endAction());
        $this->artisan('competitions:return-unawarded-prizes', ['competition' => $competition->id, '--apply' => true])->assertExitCode(0);
        $this->artisan('competitions:return-unawarded-prizes', ['competition' => $competition->id, '--apply' => true])->assertExitCode(0);

        $this->assertLedger('finish-vacant-prizes', ['TRN-11', 'TRN-12']);
    }

    // ── wallet top-up and Pro ───────────────────────────────────

    #[Group('PAY-06')]
    public function test_wallet_top_up_with_cashback()
    {
        $user = $this->user('buyer');

        $this->payThroughGateway($user, ['amount' => 200000]);

        $this->assertLedger('topup-cashback', ['PAY-06']);
    }

    #[Group('PAY-06')]
    #[Group('PAY-12')]
    public function test_wallet_top_up_with_a_site_discount_code()
    {
        $user = $this->user('buyer');
        Discount::forceCreate(['name' => 'CHAR50', 'value' => 50000, 'quantity' => 3, 'start_at' => '2026-01-01', 'end_at' => '2035-01-01']);

        $this->payThroughGateway($user, ['amount' => 200000, 'coupon' => 'CHAR50']);

        // Unverified intent (plan 13.2): the wallet is credited with the pre-discount amount
        $this->assertSame(2, (int) Discount::where('name', 'CHAR50')->value('quantity'));
        $this->assertLedger('topup-discount', ['PAY-06', 'PAY-12']);
    }

    #[Group('PAY-07')]
    public function test_pro_subscription_bought_through_the_gateway()
    {
        $user = $this->user('buyer');

        $this->payThroughGateway($user, ['orderable_type' => 'User', 'orderable_id' => $user->id, 'tariffId' => Seeded::PLAN_ID, 'amount' => 1]);

        $this->assertLedger('pro-purchase', ['PAY-07']);
    }

    // ── payouts and gifts ───────────────────────────────────────

    #[Group('PAY-08')]
    #[Group('ADM-04')]
    public function test_payout_requested_and_approved()
    {
        $user = $this->requestPayout();

        $this->decidePayout($user, 2);

        $this->assertLedger('payout-approved', ['PAY-08', 'ADM-04']);
    }

    #[Group('PAY-08')]
    #[Group('ADM-04')]
    public function test_payout_requested_and_rejected()
    {
        $user = $this->requestPayout();

        $this->decidePayout($user, 0);

        $this->assertSame(500000, (int) $user->fresh()->wallet);
        $this->assertLedger('payout-rejected', ['PAY-08', 'ADM-04']);
    }

    #[Group('PAY-09')]
    public function test_gift_money_transfer()
    {
        $sender = $this->verify($this->user('sender', 500000));
        $receiver = $this->verify($this->user('receiver'));

        $this->actingAs($sender)->post(route('dashboard.payments.checkAddGift'), [
            'requestAmount' => 120000, 'userInfo' => $receiver->username,
        ])->assertSessionHasNoErrors();
        $this->confirmOtp($sender)->assertSessionHasNoErrors();

        $this->assertSame(380000, (int) $sender->fresh()->wallet);
        $this->assertLedger('gift-transfer', ['PAY-09']);
    }

    // ── organizer coupons ───────────────────────────────────────

    #[Group('PAY-11')]
    public function test_coupons_created_one_used_one_deleted()
    {
        $organizer = $this->user('organizer', 500000, ['is_VIP' => 1]);
        $organizer->meta()->create(['key' => 'isPro', 'value' => json_encode(['isPro' => true, 'expired_at' => '2035-01-01 12:00:00'])]);
        $competition = $this->competition('cup', $organizer);
        $buyer = $this->user('buyer', 100000);

        $this->actingAs($organizer->fresh());
        $coupons = app(DiscountCodeVIPService::class);
        $used    = $coupons->createDiscountCode($organizer->fresh(), $competition->id, 30000);
        $deleted = $coupons->createDiscountCode($organizer->fresh(), $competition->id, 20000);

        $this->buyTicket($buyer, $competition, ['wallet' => 1, 'amount' => 100000, 'coupon' => $used->code])->assertJson(['ok' => true]);
        $this->actingAs($organizer->fresh());
        $coupons->deleteDiscountCode($organizer->fresh(), $deleted->id);

        // the used coupon's 30,000 stays frozen on the organizer
        $this->assertLedger('coupon-create-use-delete', ['PAY-11', 'PAY-12']);
    }

    // ── SMS ─────────────────────────────────────────────────────

    #[Group('NOT-02')]
    public function test_sms_notification_is_charged_to_the_organizer()
    {
        $organizer = $this->user('organizer', 1000);
        $competition = $this->competition('cup', $organizer, ['want_send_sms' => 1]);
        $player = $this->user('player');
        $player->meta()->create(['key' => 'receive_sms', 'value' => '1']);

        app(SmsChannel::class)->send($player->fresh(), new RegisteredCompetitionNotification($competition));

        $this->assertCount(1, $this->sms->sent);
        $this->assertLedger('sms-debit', ['NOT-02']);
    }

    // ── helpers ─────────────────────────────────────────────────

    private function tournamentForm(): array
    {
        return [
            'title'       => 'مسابقه ساخته شده',
            'description' => '<p>توضیح مسابقه</p>',
            'game_type'   => 1,
            'game_id'     => Seeded::GAME_ID,
            'capacity'    => 8,
            'entry_price' => 100000,
            'awards'      => [300000, 200000],
            'start_at'    => now()->addMonth()->timestamp,
            'publish'     => 1,
            'Acceptrules' => '1',
            'slug'        => 'char-created',
        ];
    }

    private function labelCreatedTournament(User $organizer): Competition
    {
        return $this->competitions['created'] = Competition::query()->where('user_id', $organizer->id)->sole();
    }

    /** @return array{Competition,User} a competition with one player who paid 100,000 from the wallet, already drawn */
    private function registeredPlayer(\Carbon\Carbon|\Illuminate\Support\Carbon $startAt): array
    {
        $competition = $this->competition('cup', $this->user('organizer'));
        $buyer = $this->user('buyer', 100000);
        $this->buyTicket($buyer, $competition)->assertJson(['ok' => true]);
        $other = $competition->participants()->create(['participant_type' => 'User', 'participant_id' => $this->user('other')->id]);
        $competition->matches()->create([
            'host_id' => $competition->participants()->where('participant_id', $buyer->id)->value('id'),
            'guest_id' => $other->id, 'step' => 1, 'is_final' => 1,
        ]);
        $competition->forceFill(['start_at' => $startAt])->saveQuietly();

        return [$competition, $buyer];
    }

    private function withdraw(User $user, Competition $competition): void
    {
        $this->actingAs($user->fresh())->get(route('dashboard.competitions.cansel', ['id' => $competition->id]))->assertRedirect();
    }

    private function holdPrizes(User $organizer, Competition $competition, array $prizes): void
    {
        $competition->meta()->create(['key' => 'Prizes', 'value' => json_encode(array_map(
            fn ($amount) => ['name' => 'جایزه', 'amount' => $amount], $prizes
        ))]);
        app(\App\Services\AwardsManager::class)->decreaseAndFreezePrize($competition, array_sum($prizes), $organizer);
    }

    private function payThroughGateway(User $user, array $data): void
    {
        $this->gatewayAcceptsPurchase();
        $this->actingAs($user)->postJson(route('api.pay'), $data)->assertOk();
        $this->bankConfirms();
        $this->bankReturns($this->lastOrder($user))->assertOk();
        $this->assertSame(PaymentStatuses::CONFIRMED->value, (int) $this->lastOrder($user)->status);
    }

    private function requestPayout(): User
    {
        $user = $this->verify($this->user('member', 500000));

        $this->actingAs($user)->post(route('dashboard.payments.check'), ['requestAmount' => 200000])->assertSessionHasNoErrors();
        $this->confirmOtp($user)->assertSessionHasNoErrors();
        $this->assertSame(300000, (int) $user->fresh()->wallet);

        return $user;
    }

    private function decidePayout(User $user, int $status): void
    {
        $request = FrozenAssets::where('user_id', $user->id)->where('type', FrozenAssetTypes::WITHDRAW_REQUEST)->sole();

        $this->actingAs(User::findOrFail(Seeded::GOD_ID))
            ->post(route('admin.withdraw.action'), ['id' => $request->id, 'status' => $status])
            ->assertSessionHasNoErrors()->assertRedirect();
    }
}
