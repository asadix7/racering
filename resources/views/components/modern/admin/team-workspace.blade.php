@props(['title','breadcrumbs'=>[]])
@php
    $theme = request()->query('theme') === 'dark' ? 'dark' : 'light';
    $items = collect([
        ['route'=>'admin.teams.index','label'=>'تیم‌ها','active'=>['admin.teams.index','admin.teams.show']],
        ['route'=>'admin.teams.settings','label'=>'تنظیمات','active'=>['admin.teams.settings']],
        ['route'=>'admin.teams.finance','label'=>'کیف پول و برداشت','active'=>['admin.teams.finance']],
        ['route'=>'admin.teams.competitions','label'=>'مسابقات و تسویه','active'=>['admin.teams.competitions','admin.teams.competitions.show']],
    ])->map(fn ($item)=>['href'=>route($item['route']),'label'=>$item['label'],'active'=>request()->routeIs(...$item['active'])])->all();
    $paths = [route('admin.teams.index'),route('admin.teams.settings'),route('admin.teams.finance'),route('admin.teams.competitions'),route('admin.teams.competitions.show',['competitionId'=>'__segment__']),route('admin.teams.show',['publicId'=>'__segment__'])];
@endphp
@if(request()->header('X-Async-Fragment') === '1')
    <x-modern.layouts.async-fragment :title="$title" :theme="$theme">
        <x-modern.admin.breadcrumbs :title="$title" :items="$breadcrumbs" />
        <x-modern.navigation.tabs :items="$items" variant="segmented" :async="true" label="مدیریت تیم‌ها" class="ui-admin-team-tabs" />
        {{ $slot }}
    </x-modern.layouts.async-fragment>
@else
    <x-modern.admin.layout :title="$title" :theme="$theme" :breadcrumbs="$breadcrumbs" appearance="glass" :show-breadcrumbs="false">
        <x-modern.layouts.async-region :title="$title" :theme="$theme" :paths="$paths" preserve-host-theme class="ui-admin-team-workspace">
            <x-modern.admin.breadcrumbs :title="$title" :items="$breadcrumbs" />
            <x-modern.navigation.tabs :items="$items" variant="segmented" :async="true" label="مدیریت تیم‌ها" class="ui-admin-team-tabs" />
            {{ $slot }}
        </x-modern.layouts.async-region>
    </x-modern.admin.layout>
@endif
