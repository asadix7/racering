@props(['account'])
<nav class="ui-sidebar-nav" aria-label="ناوبری حساب کاربری">
    @php
        $groups = [
            'پیشخوان' => [['dashboard','پیشخوان','layout-dashboard'],['dashboard.user.profile','پروفایل من','users']],
            'مسابقات' => [['competitions','لیست تورنمنت‌ها','trophy'],['dashboard.competitions','مسابقات ایجادشده من','trophy'],['dashboard.competitions.plays','مسابقات من','gamepad-2'],['dashboard.competitions.followings','مسابقات دنبال‌شده','heart'],['dashboard.matches','برنامه بازی‌ها','clock']],
            'ارتباطات' => [['dashboard.followings','دنبال‌شده‌ها','users'],['dashboard.notifications','اعلان‌ها','bell'],['chats','چت','users'],['dashboard.tickets','پشتیبانی','life-buoy']],
            'حساب کاربری' => [['dashboard.wallet','کیف پول','wallet'],['dashboard.settings','تنظیمات حساب کاربری','settings'],['dashboard.block.list','بلاک لیست','shield']],
        ];
        if (config('teams.dashboard_enabled') && $account['teamAccess']) {
            $groups = array_slice($groups, 0, 2, true) + ['تیم‌ها' => [['teams.public.index','فهرست تیم‌ها','users'],['dashboard.teams.index','تیم‌های من','users'],['dashboard.teams.followed','تیم‌های دنبال‌شده','heart'],['dashboard.teams.membership.index','دعوت‌ها و عضویت','users']]] + array_slice($groups, 2, null, true);
        }
    @endphp
    @foreach($groups as $title=>$links)
        <details open class="ui-sidebar-group">
            <summary>{{ $title }} <x-modern.ui.icon name="chevron-down" /></summary>
            @foreach($links as [$name,$label,$icon])
                <a href="{{ $name === 'dashboard.user.profile' ? route($name,$account['username']) : route($name) }}"><x-modern.ui.icon :name="$icon" /><span>{{ $label }}</span>@if($name === 'dashboard.notifications' && $account['unread'] > 0)<span class="ui-sidebar-count">{{ min(99,$account['unread']) }}{{ $account['unread'] > 99 ? '+' : '' }}</span>@endif</a>
            @endforeach
        </details>
    @endforeach
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="ui-sidebar-logout"><x-modern.ui.icon name="log-out" /> خروج از حساب</button></form>
</nav>
