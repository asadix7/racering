@props(['user'])
<x-modern.ui.header-popover name="account" label="حساب کاربری" panel-class="ui-account-menu">
    <x-slot:trigger><img src="{{ $user->avatar() }}" alt="" width="24" height="24"><span class="ui-topbar-account-name">{{ $user->displayName() }}</span><x-modern.ui.icon name="chevron-down" /></x-slot:trigger>
    <div class="ui-account-identity"><img src="{{ $user->avatar() }}" alt="" width="44" height="44"><div><strong><bdi>{{ $user->displayName() }}</bdi></strong><small><bdi>{{ '@'.$user->username }}</bdi></small></div></div>
    <nav aria-label="حساب کاربری">
        @foreach ([['dashboard','پیشخوان','layout-dashboard'],['dashboard.user.profile','پروفایل من','users'],['dashboard.wallet','کیف پول','wallet'],['dashboard.competitions.plays','برنامه مسابقات من','gamepad-2'],['dashboard.tickets','پشتیبانی','life-buoy'],['dashboard.settings','تنظیمات حساب کاربری','settings']] as [$route,$label,$icon])
            <a href="{{ $route === 'dashboard.user.profile' ? route($route,$user->username) : route($route) }}"><x-modern.ui.icon :name="$icon" />{{ $label }}</a>
        @endforeach
        @if (config('teams.dashboard_enabled'))
            @can('accessDashboard', \App\Models\Team::class)
                <a href="{{ route('dashboard.teams.index') }}"><x-modern.ui.icon name="users" />تیم‌های من</a>
            @endcan
        @endif
    </nav>
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="ui-account-logout"><x-modern.ui.icon name="log-out" /> خروج از حساب</button></form>
</x-modern.ui.header-popover>
