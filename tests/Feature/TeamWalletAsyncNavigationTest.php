<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TeamWalletAsyncNavigationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_team_panel_navigation_contract_covers_read_pages(): void
    {
        config(['teams.dashboard_enabled'=>true]);
        $this->withoutVite();
        $team = Team::factory()->create();
        $this->actingAs($team->owner);
        foreach ([
            route('dashboard.teams.index'),
            route('dashboard.teams.membership.index'),
            route('dashboard.teams.ownership.index'),
            route('dashboard.teams.transfer.index'),
        ] as $url) {
            $this->get($url)->assertOk()->assertHeader('X-Async-Fragment','0')
                ->assertSee('data-async-persist-theme',false)->assertSee('data-async-primary-nav',false);
            $this->get($url,['X-Async-Fragment'=>'1'])->assertOk()
                ->assertHeader('X-Async-Fragment','1')->assertSee('data-async-fragment',false)
                ->assertDontSee('<!doctype html>',false)->assertDontSee('data-async-primary-nav',false);
        }
        $this->get(route('dashboard.teams.index'),['X-Team-Fragment'=>'1'])->assertOk()
            ->assertHeader('X-Team-Fragment','1')->assertHeader('X-Async-Fragment','0')
            ->assertDontSee('data-async-fragment',false);
    }

    public function test_finance_pages_return_fragments_only_to_authorized_requests(): void
    {
        config(['teams.dashboard_enabled'=>true]);
        $this->withoutVite();
        $team = Team::factory()->create();
        foreach (['dashboard','transactions','withdrawals'] as $name) {
            $url = route('dashboard.teams.finance.wallet.'.$name, ['publicId'=>$team->public_id,'theme'=>'dark']);
            $this->actingAs($team->owner)->get($url)->assertOk()
                ->assertHeader('X-Async-Fragment','0')->assertSee('data-async-content',false)->assertSee('<!doctype html>',false)->assertSee('ui-team-panel-header',false);
            $this->get($url,['X-Async-Fragment'=>'1'])->assertOk()
                ->assertHeader('X-Async-Fragment','1')->assertHeader('Vary','X-Async-Fragment')
                ->assertSee('data-async-fragment',false)->assertSee('data-theme="dark"',false)
                ->assertDontSee('<!doctype html>',false)->assertDontSee('data-async-content',false)->assertDontSee('ui-team-panel-header',false);
            $outsider = User::factory()->state(['code_melli'=>'','cart_number'=>'','type'=>2])->create();
            $this->actingAs($outsider)->get($url,['X-Async-Fragment'=>'1'])->assertForbidden();
        }
    }
}
