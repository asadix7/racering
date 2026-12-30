<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\Seeded;
use Tests\TestCase;

class PersonalWalletNavigationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_personal_wallet_destinations_require_authentication(): void
    {
        foreach ([route('dashboard.wallet'), route('dashboard.WalletTransactions', ['gift' => 1])] as $url) {
            $this->get($url)->assertRedirect(route('login', ['redirect' => $url]));
        }
    }

    public function test_personal_wallet_and_gift_history_have_distinct_destinations(): void
    {
        $user = User::findOrFail(Seeded::MEMBER_ID);
        $this->actingAs($user)->get(route('dashboard.wallet'))->assertOk()
            ->assertSee('href="'.route('dashboard.wallet').'" class="stat-row stat-row--link" data-wallet-link="cash"', false)
            ->assertSee('href="'.route('dashboard.WalletTransactions', ['gift' => 1]).'" class="stat-row stat-row--link" data-wallet-link="gift"', false);

        $this->get(route('dashboard.WalletTransactions', ['gift' => 1]))->assertOk()
            ->assertSee('ListType: 3', false)
            ->assertSee('class="ntf-switch__item is-active" data-gift="1"', false);
        $this->get(route('dashboard.WalletTransactions'))->assertOk()
            ->assertSee('ListType: 1', false)
            ->assertSee('class="ntf-switch__item is-active" data-status="0"', false);
    }
}
