@props(['title' => 'پنل تیم‌ها', 'realtime' => false, 'theme' => null])
@php
    $theme = ($theme ?? request()->query('theme')) === 'dark' ? 'dark' : 'light';
    $items = collect([
        ['route'=>'dashboard.teams.index','label'=>'تیم‌های من','icon'=>'users','active'=>['dashboard.teams.index','dashboard.teams.create','dashboard.teams.edit','dashboard.teams.captains.index','dashboard.teams.content.index','dashboard.teams.finance.wallet.*','dashboard.teams.match-operations.show','dashboard.teams.competitions.registration']],
        ['route'=>'dashboard.teams.competitions.index','label'=>'مسابقات تیمی','icon'=>'trophy','active'=>['dashboard.teams.competitions.index','dashboard.teams.competitions.operations']],
        ['route'=>'dashboard.teams.membership.index','label'=>'عضویت و دعوت‌ها','icon'=>'check','active'=>['dashboard.teams.membership.index']],
        ['route'=>'dashboard.teams.ownership.index','label'=>'انتقال مالکیت','icon'=>'crown','active'=>['dashboard.teams.ownership.index']],
        ['route'=>'dashboard.teams.transfer.index','label'=>'انتقال عضویت','icon'=>'arrow-left','active'=>['dashboard.teams.transfer.index']],
        ['route'=>'dashboard.teams.followed','label'=>'دنبال‌شده‌ها','icon'=>'users','active'=>['dashboard.teams.followed']],
    ])->filter(fn ($item) => $item['route'] !== 'dashboard.teams.followed' || config('teams.public_enabled'))->map(fn ($item) => [
        'label'=>$item['label'],'icon'=>$item['icon'],'href'=>route($item['route'], ['theme'=>$theme]),
        'active'=>request()->routeIs(...$item['active']),
    ])->all();
    $activePath = collect($items)->firstWhere('active', true)['href'] ?? '';
    $paths = array_merge(array_column($items, 'href'), [
        route('dashboard.teams.create'),
        route('dashboard.teams.competitions.operations',['competitionId'=>'__segment__']),
        route('dashboard.teams.competitions.registration',['competitionId'=>'__segment__']),
        route('dashboard.teams.edit', ['publicId'=>'__segment__']),
        route('dashboard.teams.captains.index'),
        route('dashboard.teams.content.index'),
        route('dashboard.teams.match-operations.show', ['kind'=>'__segment__','id'=>'__segment__']),
        route('dashboard.teams.finance.wallet.dashboard', ['publicId'=>'__segment__']),
        route('dashboard.teams.finance.wallet.transactions', ['publicId'=>'__segment__']),
        route('dashboard.teams.finance.wallet.withdrawals', ['publicId'=>'__segment__']),
    ]);
@endphp
@if (request()->header('X-Async-Fragment') === '1')
    <x-modern.layouts.async-fragment :title="$title" :theme="$theme" :active-path="$activePath"><div id="team-panel-content" tabindex="-1">{{ $slot }}</div></x-modern.layouts.async-fragment>
@else
<x-modern.layout :title="$title" :realtime="true" :theme="$theme" appearance="glass">
    @php
        $viewer = auth()->user();
        $navigation = app(\App\Services\Navigation\DashboardNavigation::class);
        $dashboardGroups = $viewer instanceof \App\Models\User ? $navigation->groups($viewer, $navigation->counts($viewer)) : [];
    @endphp
    <x-modern.layouts.async-region :title="$title" :theme="$theme" :paths="$paths" :active-path="$activePath" persist-theme :compact-loading="true" :data-async-live-user="auth()->id()" class="ui-team-panel">
        <x-slot:header>
        <a class="ui-team-panel-skip" href="#team-panel-content">رفتن به محتوای پنل</a>
        <header class="ui-team-panel-header">
            <div class="ui-team-panel-brand">
                <span class="ui-team-panel-mark"><x-modern.ui.icon name="users" /></span>
                <div><strong>پنل تیم‌ها</strong><span class="ui-muted">آتوریت</span></div>
            </div>
            <x-modern.navigation.tabs :items="$items" :async="true" data-async-primary-nav variant="segmented" label="ناوبری پنل تیم‌ها" class="ui-team-panel-tabs" />
            <x-modern.ui.button variant="secondary" data-async-native data-async-theme-toggle :href="request()->fullUrlWithQuery(['theme'=>$theme === 'dark' ? 'light' : 'dark'])">{{ $theme === 'dark' ? 'حالت روشن' : 'حالت تاریک' }}</x-modern.ui.button>
        </header>
        <aside class="ui-team-global-sidebar">
            <details class="ui-team-global-menu" open>
                <summary>منوی پیشخوان</summary>
                <x-modern.navigation.grouped-sidebar :groups="$dashboardGroups" data-async-dashboard-nav />
            </details>
        </aside>
        </x-slot:header>
        <div id="team-panel-content" tabindex="-1">{{ $slot }}</div>
    </x-modern.layouts.async-region>
</x-modern.layout>
@endif
