<?php

namespace App\Support;

use App\Models\Team;
use Illuminate\Support\Facades\Gate;

/** Presentation only. Existing routes, policies and controllers remain authoritative. */
final class TeamNavigation
{
    public static function primary(string $theme): array
    {
        $theme = $theme === 'dark' ? 'dark' : 'light';
        $items = [];
        $dashboard = auth()->check() && config('teams.dashboard_enabled') && Gate::allows('accessDashboard', Team::class);
        $public = config('teams.public_enabled');
        $link = static fn (string $name) => route($name, ['theme'=>$theme]);
        if ($dashboard) {
            $items[] = [
                'label'=>'تیم‌های من', 'icon'=>'layout-dashboard', 'href'=>$link('dashboard.teams.index'),
                'active'=>request()->routeIs('dashboard.teams.index','dashboard.teams.create','dashboard.teams.edit','dashboard.teams.captains.*','dashboard.teams.content.*','dashboard.teams.finance.wallet.*','dashboard.teams.match-operations.*','dashboard.teams.competitions.*'),
                'activePaths'=>[$link('dashboard.teams.competitions.index')],
            ];
        }
        if ($public) {
            $items[] = [
                'label'=>'کشف تیم‌ها', 'icon'=>'search', 'href'=>$link('teams.public.index'),
                'active'=>request()->routeIs('teams.public.*','dashboard.teams.followed'),
                'activePaths'=>$dashboard ? [$link('dashboard.teams.followed')] : [],
                'crossShell'=>true,
            ];
        }
        if ($dashboard) {
            $items[] = [
                'label'=>'دعوت‌ها و درخواست‌ها', 'icon'=>'mail', 'href'=>$link('dashboard.teams.membership.index'),
                'active'=>request()->routeIs('dashboard.teams.membership.*','dashboard.teams.transfer.*','dashboard.teams.ownership.*'),
                'activePaths'=>[$link('dashboard.teams.transfer.index'),$link('dashboard.teams.ownership.index')],
            ];
        }
        return $items;
    }
}
