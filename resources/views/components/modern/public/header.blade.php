@props(['compact'=>false, 'theme'=>null])
@if ($compact)
<header class="ui-public-header ui-public-topbar">
    <div class="ui-public-container ui-public-header-inner">
        <a class="ui-public-brand" href="{{ route('home') }}" aria-label="آتوریت">
            <img class="ui-public-logo-dark" src="{{ asset('assets/img/logo-dark.svg') }}" alt="آتوریت" width="116" height="42">
            <img class="ui-public-logo-light" src="{{ asset('assets/img/logo-light.svg') }}" alt="آتوریت" width="116" height="42">
        </a>
        <a class="ui-topbar-guide" href="{{ route('faq') }}">راهنمای مسابقات</a>
        <x-modern.public.search class="ui-topbar-search" :action="route('search.index')" name="s" label="جستجوی سایت" placeholder="جستجوی مسابقه، بازیکن و …" />
        <div class="ui-topbar-spacer"></div>
        <div class="ui-public-header-actions">
            @auth
                @if (config('teams.dashboard_enabled'))
                    @can('create', \App\Models\Team::class)
                        <x-modern.ui.button class="ui-topbar-cta" size="sm" :href="route('dashboard.teams.create')"><x-modern.ui.icon name="plus" /> ایجاد تیم</x-modern.ui.button>
                    @endcan
                @endif
                <x-modern.public.account-menu :user="auth()->user()" />
            @else
                <x-modern.ui.button class="ui-topbar-cta" size="sm" :href="route('login')">ورود / ثبت‌نام</x-modern.ui.button>
            @endauth
            <x-modern.ui.theme-switch :theme="$theme" />
            @auth
                <x-modern.public.notification-menu :unread="auth()->user()->unreadNotifications()->whereIn('type',config('app.dashboard.notificationTypes',[]))->count()" />
                <noscript><a href="{{ route('dashboard.notifications') }}">اعلان‌ها</a> · <a href="{{ route('dashboard') }}">پیشخوان</a></noscript>
            @endauth
            <x-modern.ui.header-popover name="navigation" label="منوی سایت">
                <x-slot:trigger><x-modern.ui.icon name="menu" /></x-slot:trigger>
                <nav aria-label="ناوبری عمومی" class="ui-topbar-nav">
                    <a href="{{ route('home') }}">صفحه اصلی</a>
                    <a href="{{ route('competitions') }}">مسابقات</a>
                    @if (config('teams.public_enabled'))<a href="{{ route('teams.public.index') }}" @if(request()->routeIs('teams.public.*')) aria-current="page" @endif>تیم‌ها</a>@endif
                    <a href="{{ route('faq') }}">راهنمای مسابقات</a>
                </nav>
            </x-modern.ui.header-popover>
            <noscript><a href="{{ route('competitions') }}">مسابقات</a></noscript>
        </div>
    </div>
</header>
@else
<header class="ui-public-header">
    <div class="ui-public-container ui-public-header-inner">
        <a class="ui-public-brand" href="{{ route('home') }}" aria-label="آتوریت">
            <img class="ui-public-logo-dark" src="{{ asset('assets/img/logo-dark.svg') }}" alt="آتوریت" width="100" height="36">
            <img class="ui-public-logo-light" src="{{ asset('assets/img/logo-light.svg') }}" alt="آتوریت" width="100" height="36">
        </a>
        <details class="ui-public-navigation">
            <summary>منو</summary>
            <nav aria-label="ناوبری عمومی">
                <a href="{{ route('home') }}">صفحه اصلی</a>
                <a href="{{ route('competitions') }}">مسابقات</a>
                @if (config('teams.public_enabled'))
                    <a href="{{ route('teams.public.index') }}" @if(request()->routeIs('teams.public.*')) aria-current="page" @endif>تیم‌ها</a>
                @endif
                <a href="{{ route('faq') }}">راهنمای مسابقات</a>
            </nav>
        </details>
        <x-modern.public.search :action="route('search.index')" name="s" label="جستجوی سایت" placeholder="جستجوی مسابقه، بازیکن و ..." />
        <div class="ui-public-header-actions">
            <button type="button" class="ui-public-theme" x-cloak @click="toggleTheme()" :aria-pressed="theme === 'dark'" aria-label="تغییر حالت روشن و تاریک" :title="theme === 'dark' ? 'حالت روشن' : 'حالت تاریک'">
                <span x-show="theme === 'light'"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M20 15a9 9 0 0 1-11-11 9 9 0 1 0 11 11Z"/></svg></span>
                <span x-show="theme === 'dark'" x-cloak><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v3 M12 19v3 M2 12h3 M19 12h3 M5 5l2 2 M17 17l2 2 M19 5l-2 2 M7 17l-2 2"/></svg></span>
            </button>
            @auth
                <a class="ui-button" data-variant="ghost" href="{{ route('dashboard.notifications') }}">اعلان‌ها</a>
                <details class="ui-public-account">
                    <summary aria-label="حساب کاربری"><img src="{{ auth()->user()->avatar() }}" alt="" width="32" height="32"><span>{{ auth()->user()->displayName() }}</span></summary>
                    <div class="ui-public-account-panel">
                        <a href="{{ route('dashboard') }}">پیشخوان</a>
                        <a href="{{ route('dashboard.teams.index') }}">تیم‌های من</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf <x-modern.ui.button type="submit" variant="secondary">خروج</x-modern.ui.button></form>
                    </div>
                </details>
            @else
                <x-modern.ui.button :href="route('login')">ورود / ثبت‌نام</x-modern.ui.button>
            @endauth
        </div>
    </div>
</header>

@endif
