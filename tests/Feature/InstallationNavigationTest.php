<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InstallationNavigationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_missing_menus_use_defaults_without_creating_users_or_rows(): void
    {
        DB::table('lists')->delete();
        $userCount = DB::table('users')->count();

        config(['app.cached' => false]);
        $this->app->getProvider(AppServiceProvider::class)->boot($this->app['url']);

        foreach (['main-menu', 'quick-access', 'user-access'] as $menu) {
            $this->assertNotEmpty(config('app.nav-menu.' . $menu));
        }
        $this->assertStringContainsString('/tournaments', view('frontend.layouts.footer')->render());
        $this->assertSame(0, DB::table('lists')->count());
        $this->assertSame($userCount, DB::table('users')->count());
    }

    public function test_database_menus_override_defaults_even_when_empty(): void
    {
        $menu = DB::table('lists')->where('menu_id', 'quick-access')->first();
        $this->assertNotNull($menu);
        DB::table('lists')->where('parent_id', $menu->id)->delete();
        config(['app.cached' => false]);
        $this->app->getProvider(AppServiceProvider::class)->boot($this->app['url']);

        $this->assertSame([], config('app.nav-menu.quick-access'));

        DB::table('lists')->insert([
            'name' => 'Custom link',
            'parent_id' => $menu->id,
            'url' => '/faq',
            'user_id' => $menu->user_id,
        ]);
        config(['app.cached' => false]);
        $this->app->getProvider(AppServiceProvider::class)->boot($this->app['url']);

        $this->assertSame([['title' => 'Custom link', 'url' => '/faq']], config('app.nav-menu.quick-access'));
    }
}
