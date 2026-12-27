@props(['title' => 'پنل تیم‌ها', 'realtime' => false, 'theme' => null])
@php
    $theme = ($theme ?? request()->query('theme')) === 'dark' ? 'dark' : 'light';
    $items = collect([
        ['route'=>'dashboard.teams.index','label'=>'تیم‌های من','icon'=>'users','active'=>['dashboard.teams.index','dashboard.teams.create','dashboard.teams.edit','dashboard.teams.captains.index','dashboard.teams.content.index','dashboard.teams.finance.wallet.*','dashboard.teams.match-operations.show']],
        ['route'=>'dashboard.teams.membership.index','label'=>'عضویت و دعوت‌ها','icon'=>'check','active'=>['dashboard.teams.membership.index']],
        ['route'=>'dashboard.teams.ownership.index','label'=>'انتقال مالکیت','icon'=>'crown','active'=>['dashboard.teams.ownership.index']],
        ['route'=>'dashboard.teams.transfer.index','label'=>'انتقال عضویت','icon'=>'arrow-left','active'=>['dashboard.teams.transfer.index']],
    ])->map(fn ($item) => [
        'label'=>$item['label'],'icon'=>$item['icon'],'href'=>route($item['route'], ['theme'=>$theme]),
        'active'=>request()->routeIs(...$item['active']),
    ])->all();
@endphp
<x-modern.layout :title="$title" :realtime="$realtime" :theme="$theme" appearance="glass">
    <div class="ui-team-panel">
        <a class="ui-team-panel-skip" href="#team-panel-content">رفتن به محتوای پنل</a>
        <header class="ui-team-panel-header">
            <div class="ui-team-panel-brand">
                <span class="ui-team-panel-mark"><x-modern.ui.icon name="users" /></span>
                <div><strong>پنل تیم‌ها</strong><span class="ui-muted">آتوریت</span></div>
            </div>
            <x-modern.navigation.tabs :items="$items" variant="segmented" label="ناوبری پنل تیم‌ها" class="ui-team-panel-tabs" />
            <x-modern.ui.button variant="secondary" data-async-native :href="request()->fullUrlWithQuery(['theme'=>$theme === 'dark' ? 'light' : 'dark'])">{{ $theme === 'dark' ? 'حالت روشن' : 'حالت تاریک' }}</x-modern.ui.button>
        </header>
        <div id="team-panel-content" tabindex="-1">
            {{ $slot }}
        </div>
    </div>
</x-modern.layout>
