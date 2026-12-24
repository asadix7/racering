<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Navigation\AdminNavigation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\Support\Seeded;
use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_super_admin_receives_all_legacy_groups_in_order_with_valid_destinations(): void
    {
        $user = User::findOrFail(Seeded::GOD_ID);
        $items = app(AdminNavigation::class)->items($user);

        $this->assertSame([
            'dashboard', 'users', 'groups', 'tickets', 'blog', 'pages', 'games',
            'teams', 'competitions', 'menus', 'discounts', 'plans', 'faq',
            'notifications', 'complaints', 'comment-reports', 'comments', 'reports',
            'visits', 'finance', 'withdrawals', 'identity', 'rules', 'locations', 'settings',
        ], array_column($items, 'id'));
        $this->assertCount(33, array_merge(...array_column($items, 'children')));

        foreach ($items as $item) {
            $this->assertSame(route($item['route'], $item['parameters']), $item['url']);
            $this->assertContains('GET', Route::getRoutes()->getByName($item['route'])->methods());
            $this->assertGreaterThanOrEqual(0, $item['count']);
            foreach ($item['children'] as $child) {
                if ($child['action'] !== null) {
                    $this->assertSame('create-user', $child['action']);
                    $this->assertSame('admin.users.create', $child['route']);
                    $this->assertNull($child['url']);
                    continue;
                }

                $this->assertSame(route($child['route'], $child['parameters']), $child['url']);
                $this->assertContains('GET', Route::getRoutes()->getByName($child['route'])->methods());
            }
        }

        $byId = array_column($items, null, 'id');
        $this->assertSame(route('admin.financial.all'), $byId['finance']['url']);
        $this->assertSame($user->accessibleTickets()->where('status', '1')->count(), $byId['tickets']['count']);
    }

    public function test_navigation_is_filtered_for_each_actor_without_cross_user_state(): void
    {
        $navigation = app(AdminNavigation::class);
        $staff = User::findOrFail(Seeded::STAFF_ID);
        $items = $navigation->items($staff);

        $this->assertSame(['dashboard', 'users', 'tickets'], array_column($items, 'id'));
        $this->assertSame(['dashboard'], array_column(
            $navigation->items(User::findOrFail(Seeded::STAFF_NONE_ID)), 'id'
        ));
        $this->assertSame([], $navigation->items(User::findOrFail(Seeded::MEMBER_ID)));
        $this->assertSame([], $navigation->items(null));
        $this->assertSame(['dashboard', 'users', 'tickets'], array_column($navigation->items($staff), 'id'));
    }

    public function test_child_only_permission_does_not_expose_parent_or_other_children(): void
    {
        $staff = User::findOrFail(Seeded::STAFF_NONE_ID);
        $staff->givePermissionTo('admin.tickets.categories');
        $items = array_column(app(AdminNavigation::class)->items($staff), null, 'id');

        $this->assertSame(['dashboard', 'tickets'], array_keys($items));
        $this->assertSame('admin.tickets.categories', $items['tickets']['route']);
        $this->assertSame(route('admin.tickets.categories'), $items['tickets']['url']);
        $this->assertSame(0, $items['tickets']['count']);
        $this->assertSame(['admin.tickets.categories'], array_column($items['tickets']['children'], 'route'));

        $staff->givePermissionTo('admin.users.create');
        $items = array_column(app(AdminNavigation::class)->items($staff), null, 'id');
        $this->assertNull($items['users']['url']);
        $this->assertNull($items['users']['route']);
        $this->assertSame(['create-user'], array_column($items['users']['children'], 'action'));
    }

    public function test_legacy_sidebar_uses_shared_navigation_and_preserves_create_user_modal(): void
    {
        $this->actingAs(User::findOrFail(Seeded::STAFF_ID));
        $html = view('admin.layouts.sidemenu')->render();

        $this->assertStringContainsString(route('admin.users.all'), $html);
        $this->assertStringContainsString(route('admin.tickets'), $html);
        $this->assertStringContainsString('data-target="#new-user" data-toggle="modal"', $html);
        $this->assertStringNotContainsString(route('admin.teams.index'), $html);
        $this->assertStringNotContainsString(route('admin.financial.all'), $html);

        $this->actingAs(User::findOrFail(Seeded::STAFF_NONE_ID));
        $html = view('admin.layouts.sidemenu')->render();
        $this->assertStringContainsString(route('admin.home'), $html);
        $this->assertStringNotContainsString('data-target="#new-user"', $html);
        $this->assertStringNotContainsString(route('admin.users.all'), $html);
    }
}
