<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Navigation\AdminNavigation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Seeded;
use Tests\TestCase;

class ModernAdminLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_layout_renders_shared_navigation_and_isolated_assets(): void
    {
        $this->actingAs(User::findOrFail(Seeded::GOD_ID));
        $html = $this->renderLayout();

        $this->assertStringContainsString('lang="fa" dir="rtl"', $html);
        $this->assertStringContainsString('data-theme="dark"', $html);
        $this->assertStringContainsString('x-data="adminShell"', $html);
        $this->assertStringContainsString('src="'.config('app.logo').'"', $html);
        $this->assertStringContainsString('class="ui-admin-avatar"', $html);
        $this->assertStringContainsString('aria-label="تغییر حالت روشن و تاریک"', $html);
        $this->assertStringNotContainsString('x-text="theme', $html);
        $this->assertStringContainsString('aria-controls="admin-navigation"', $html);
        $this->assertStringContainsString('data-menu-open="true"', $html);
        $this->assertStringContainsString(':data-menu-open="menuOpen ? \'true\' : \'false\'"', $html);
        $this->assertStringContainsString('<aside class="ui-admin-sidebar" id="admin-navigation"', $html);
        $this->assertStringNotContainsString('syncMenu($event)', $html);
        $this->assertStringContainsString('class="ui-admin-icon-button ui-admin-shortcut"', $html);

        $this->assertStringContainsString('/build-modern/assets/admin-test.js', $html);
        $this->assertStringContainsString('/build-modern/assets/admin-test.css', $html);
        $this->assertStringNotContainsString('/assets/admin/plugins/', $html);
        $this->assertStringNotContainsString('/assets/admin/js/', $html);
        $this->assertStringContainsString('id="admin-content"', $html);
        $this->assertStringContainsString('aria-label="مسیر راهنما"', $html);
        $this->assertMatchesRegularExpression('/<li\s+data-nav-id="teams"\s+data-active="true"\s*>/', $html);
        $this->assertStringContainsString('aria-current="location"', $html);
        $this->assertStringContainsString('open=create-user#new-user', $html);
        $this->assertStringContainsString('action="'.route('logout').'" method="POST"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('آزمایش محتوای پنل', $html);

        $items = app(AdminNavigation::class)->items(User::findOrFail(Seeded::GOD_ID));
        foreach ($items as $item) {
            $this->assertStringContainsString('data-nav-id="'.$item['id'].'"', $html);
            $this->assertStringContainsString(e($item['url']), $html);
        }
    }

    public function test_layout_filters_staff_menu(): void
    {
        $this->actingAs(User::findOrFail(Seeded::STAFF_ID));
        $html = $this->renderLayout();
        $this->assertStringContainsString('data-nav-id="users"', $html);
        $this->assertStringContainsString('data-nav-id="tickets"', $html);
        $this->assertStringNotContainsString('data-nav-id="teams"', $html);
        $this->assertStringNotContainsString('data-nav-id="finance"', $html);

        $this->actingAs(User::findOrFail(Seeded::STAFF_NONE_ID));
        $html = $this->renderLayout();
        $this->assertStringContainsString('data-nav-id="dashboard"', $html);
        $this->assertStringNotContainsString('data-nav-id="users"', $html);
        $this->assertStringNotContainsString('open=create-user', $html);
        $this->assertStringNotContainsString('ui-admin-icon-button ui-admin-shortcut', $html);
    }

    public function test_active_section_uses_visible_route_families_and_exact_matches(): void
    {
        $navigation = app(AdminNavigation::class);
        $items = $navigation->items(User::findOrFail(Seeded::GOD_ID));

        $this->assertSame('teams', $navigation->activeGroup($items, 'admin.teams.show'));
        $this->assertSame('teams', $navigation->activeGroup($items, 'admin.teams.settings'));
        $this->assertSame('comment-reports', $navigation->activeGroup($items, 'admin.comments.reports'));
        $this->assertSame('comments', $navigation->activeGroup($items, 'admin.comments'));
        $this->assertSame('complaints', $navigation->activeGroup($items, 'dashboard.complaints.show'));
        $this->assertNull($navigation->activeGroup($items, 'home'));
        $staffItems = $navigation->items(User::findOrFail(Seeded::STAFF_NONE_ID));
        $this->assertNull($navigation->activeGroup($staffItems, 'admin.teams.show'));
    }

    private function renderLayout(): string
    {
        $original = public_path();
        $temporary = sys_get_temp_dir().'/atorit-modern-admin-'.Str::uuid();
        $request = request();
        $originalResolver = $request->getRouteResolver();
        $route = new Route(['GET'], 'admin/teams/{team}', fn () => null);
        $route->name('admin.teams.show');
        File::ensureDirectoryExists($temporary.'/build-modern');

        try {
            app()->usePublicPath($temporary);
            File::put($temporary.'/build-modern/manifest.json', json_encode([
                'src/app.js' => [
                    'file' => 'assets/admin-test.js',
                    'src' => 'src/app.js',
                    'isEntry' => true,
                    'css' => ['assets/admin-test.css'],
                ],
            ], JSON_THROW_ON_ERROR));
            $request->setRouteResolver(fn () => $route);

            return Blade::render('<x-modern.admin.layout title="بررسی تیم" theme="dark"><x-modern.layouts.page>آزمایش محتوای پنل</x-modern.layouts.page></x-modern.admin.layout>');
        } finally {
            $request->setRouteResolver($originalResolver);
            app()->usePublicPath($original);
            File::deleteDirectory($temporary);
        }
    }
}
