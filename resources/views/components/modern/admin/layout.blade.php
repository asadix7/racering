@props(['title' => 'مدیریت آتوریت', 'theme' => 'light', 'breadcrumbs' => [], 'appearance'=>'default', 'showBreadcrumbs'=>true])
@php
    $actor = auth()->user();
    $navigation = app(\App\Services\Navigation\AdminNavigation::class);
    $items = $navigation->items($actor instanceof \App\Models\User ? $actor : null);
    abort_unless($items !== [], 403);
    $activeGroup = $navigation->activeGroup($items, request()->route()?->getName());
    $activeItem = collect($items)->firstWhere('id', $activeGroup);
    if ($breadcrumbs === [] && $activeItem && $activeItem['id'] !== 'dashboard' && $activeItem['label'] !== $title) {
        $breadcrumbs = [['label' => $activeItem['label'], 'url' => $activeItem['url']]];
    }
@endphp
<x-modern.layout :title="$title" :theme="$theme" :appearance="$appearance">
    <div class="ui-admin-shell" x-data="adminShell" data-menu-open="true" :data-menu-open="menuOpen ? 'true' : 'false'">
        <a class="ui-admin-skip" href="#admin-content">رفتن به محتوای اصلی</a>
        <x-modern.admin.header :actor="$actor" :items="$items" />
        <div class="ui-admin-grid">
            <x-modern.admin.sidebar :items="$items" :active-group="$activeGroup" />
            <div class="ui-admin-content" id="admin-content" tabindex="-1">
                @if($showBreadcrumbs)<x-modern.admin.breadcrumbs :title="$title" :items="$breadcrumbs" />@endif
                {{ $slot }}
            </div>
        </div>
    </div>
</x-modern.layout>
