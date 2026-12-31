<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\PaymentOrigin;
use App\Services\Team\Finance\TeamWalletLedger;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TeamWalletTransactionsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_filters_and_details_are_scoped_to_the_authorized_team(): void
    {
        // Expected 4xx responses need the ordinary error page, not Ignition's debug renderer.
        config(['teams.dashboard_enabled' => true, 'app.debug' => false]);
        $this->withoutVite();
        $team = Team::factory()->create();
        $owner = $team->owner;
        $other = Team::factory()->create();
        $ledger = app(TeamWalletLedger::class);
        $credit = $ledger->credit($team, $owner, 550000, PaymentOrigin::personal((int) $owner->id), 'private-credit', 'private-credit');
        $reserve = $ledger->reserve($team, $owner, 123456, 'private-reserve', 'private-reserve');
        $foreign = $ledger->credit($other, $other->owner, 987654, PaymentOrigin::personal((int) $other->owner_id), 'private-other', 'private-other');
        $url = route('dashboard.teams.finance.wallet.transactions', $team->public_id);

        $this->actingAs($owner)->get($url.'?kind=reserve&theme=dark')->assertOk()
            ->assertSee('123,456')->assertSee('wallet-entry-'.$reserve->id)
            ->assertSee('ui-team-wallet-filter-tabs', false)->assertSee('برداشت و تسویه')
            ->assertDontSee('wallet-entry-'.$credit->id)->assertDontSee('987,654')
            ->assertDontSee('private-reserve')->assertSee('data-theme="dark"', false);
        $this->get($url.'?q='.$credit->id)->assertOk()->assertSee('wallet-entry-'.$credit->id)->assertDontSee('wallet-entry-'.$reserve->id);
        $this->get($url.'?q='.$foreign->id)->assertOk()->assertSee('تراکنشی برای نمایش وجود ندارد.')->assertDontSee('987,654');
        $this->get($url.'?kind=unknown')->assertStatus(422);
        $this->get($url.'?q[]=1')->assertStatus(422);
        $this->get($url.'?page=0')->assertStatus(422);
        $this->actingAs($other->owner)->get($url)->assertForbidden();
    }

    public function test_pagination_preserves_filters_and_theme(): void
    {
        config(['teams.dashboard_enabled' => true]);
        $this->withoutVite();
        $team = Team::factory()->create();
        $owner = $team->owner;
        $ledger = app(TeamWalletLedger::class);
        for ($i = 1; $i <= 26; $i++) {
            $ledger->credit($team, $owner, 1000, PaymentOrigin::personal((int) $owner->id), 'page-'.$i, 'page-'.$i);
        }
        $url = route('dashboard.teams.finance.wallet.transactions', $team->public_id);
        $first = $this->actingAs($owner)->get($url.'?kind=credit&theme=dark')->assertOk();
        $this->assertSame(25, $first->viewData('entries')->count());
        $this->assertSame(26, $first->viewData('entries')->total());
        $this->assertStringContainsString('kind=credit', $first->viewData('entries')->nextPageUrl());
        $this->assertStringContainsString('theme=dark', $first->viewData('entries')->nextPageUrl());
        $second = $this->get($first->viewData('entries')->nextPageUrl())->assertOk();
        $this->assertSame(1, $second->viewData('entries')->count());
    }
}
