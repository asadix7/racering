<?php

namespace Tests\Feature;

use App\Enums\FrozenAssetTypes;
use App\Enums\PaymentStatuses;
use App\Models\Financial;
use App\Models\FrozenAssets;
use App\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\Characterization\Concerns\MoneyFixtures;
use Tests\TestCase;

class FinancialOwnershipTest extends TestCase
{
    use DatabaseTransactions;
    use MoneyFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMoney();
    }

    private function assertFinancialOwner(Model $record, int $ownerId): void
    {
        $rows = Financial::query()
            ->where('financialable_type', morphName($record))
            ->where('financialable_id', $record->id)
            ->get();

        $this->assertCount(1, $rows);
        $this->assertSame($ownerId, (int) $rows->sole()->user_id);
    }

    public function test_orders_and_frozen_assets_use_record_owner_not_current_actor(): void
    {
        $owner = $this->user('owner');
        $actor = $this->user('actor');
        $this->actingAs($actor);

        foreach ([true, false] as $hasSession) {
            if (!$hasSession) {
                Auth::logout();
                $this->app['auth']->forgetGuards();
                $this->assertGuest();
            }

            $order = Order::create([
                'user_id' => $owner->id,
                'payment_id' => Str::random(32),
                'real_amount' => 100000,
                'payed' => 100000,
                'status' => PaymentStatuses::PENDING->value,
                'driver' => 'wallet',
            ]);
            $this->assertFinancialOwner($order, (int) $owner->id);

            foreach ([1, 4] as $status) {
                $asset = FrozenAssets::create([
                    'user_id' => $owner->id,
                    'amount' => 100000,
                    'type' => FrozenAssetTypes::AS_ENTER,
                    'status' => $status,
                ]);
                $this->assertFinancialOwner($asset, (int) $owner->id);
            }
        }
    }

    public function test_wallet_ticket_records_entrance_money_for_organizer(): void
    {
        $organizer = $this->user('organizer');
        $competition = $this->competition('cup', $organizer);
        $buyer = $this->user('buyer', 150000);

        $this->buyTicket($buyer, $competition)->assertJson(['ok' => true]);

        $asset = FrozenAssets::where('competition_id', $competition->id)->sole();
        $this->assertSame((int) $organizer->id, (int) $asset->user_id);
        $this->assertFinancialOwner($asset, (int) $organizer->id);
        $this->assertFinancialOwner($this->lastOrder($buyer), (int) $buyer->id);
        $this->assertSame(50000, (int) $buyer->fresh()->wallet);
        $this->assertSame(1, $competition->participants()->count());
    }

    public function test_bank_callback_without_session_records_correct_owners_once(): void
    {
        $organizer = $this->user('organizer');
        $competition = $this->competition('cup', $organizer);
        $buyer = $this->user('buyer');
        $this->gatewayAcceptsPurchase();
        $this->buyTicket($buyer, $competition, [])->assertJson(['ok' => true]);
        $order = $this->lastOrder($buyer);
        $this->bankConfirms();
        Auth::logout();
        $this->app['auth']->forgetGuards();
        $this->assertGuest();

        $this->get(route('gateway.callback', ['payment_id' => $order->payment_id]))
            ->assertOk()->assertSee('پرداخت با موفقیت انجام شد.');
        $this->assertGuest();
        $this->assertSame(PaymentStatuses::CONFIRMED->value, (int) $order->fresh()->status);
        $this->assertSame(1, $competition->participants()->count());
        $asset = FrozenAssets::where('competition_id', $competition->id)->sole();
        $this->assertFinancialOwner($order, (int) $buyer->id);
        $this->assertFinancialOwner($asset, (int) $organizer->id);

        $this->get(route('gateway.callback', ['payment_id' => $order->payment_id]))
            ->assertOk()->assertSee('پرداخت ناموفق بود.');
        $this->assertGuest();
        $this->assertSame(1, $competition->participants()->count());
        $this->assertSame(1, FrozenAssets::where('competition_id', $competition->id)->count());
        $this->assertFinancialOwner($asset, (int) $organizer->id);
    }

    public function test_unknown_payment_callback_is_safe_for_guests(): void
    {
        $this->assertGuest();
        $this->get(route('gateway.callback', ['payment_id' => 'unknown-payment']))
            ->assertOk()->assertSee('پرداخت ناموفق بود.');
        $this->assertGuest();
    }

}
