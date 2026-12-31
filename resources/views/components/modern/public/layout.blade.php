@props(['title' => 'آتوریت', 'canonical' => null, 'realtime' => false, 'glass' => false, 'backdrop' => null, 'width' => 'contained'])
@php($publicWidth = in_array($width, ['contained', 'full-width', 'hybrid'], true) ? $width : 'contained')
@if (request()->header('X-Public-Page') === '1' && $glass)
    <div data-public-page @if($publicWidth !== 'contained') data-public-width="{{ $publicWidth }}" @endif data-title="{{ ($title === 'آتوریت' || str_starts_with($title, 'آتوریت - ')) ? $title : 'آتوریت - '.$title }}" data-backdrop="{{ $backdrop === 'arena' ? 'arena' : '' }}" data-canonical="{{ $canonical ?? '' }}">{{ $slot }}</div>
@else
<x-modern.layout :title="$title" :canonical="$canonical" :realtime="$realtime || $glass" theme="dark" :appearance="$glass ? 'public-glass' : 'public'">
    <div class="ui-public-shell" x-data="publicShell" @if($glass) data-public-navigation @endif @if($backdrop === 'arena') data-public-backdrop="arena" @endif>
        @if($glass)<x-modern.public.backdrop />@endif
        <a class="ui-public-skip" href="#public-content">رفتن به محتوای اصلی</a>
        <x-modern.public.header :compact="$glass" />
        @if($glass && auth()->check())
            <div class="ui-public-account-layout">
                <x-modern.public.account-sidebar />
        @endif
        <main class="ui-public-main ui-public-container" id="public-content" tabindex="-1">
            @if($glass)<x-modern.ui.loading-indicator mode="global" x-show="navigationLoading" x-cloak /><div x-show="navigationError" x-cloak role="alert" class="ui-alert" data-tone="error"><span x-text="navigationError"></span> <button type="button" class="ui-button" x-on:click="retryNavigation()">تلاش دوباره</button> <a :href="failedUrl" data-public-native>باز کردن صفحه</a></div>@endif
            <div data-public-content>
                @if ($publicWidth === 'contained')
                    {{ $slot }}
                @else
                    <div data-public-width="{{ $publicWidth }}">{{ $slot }}</div>
                @endif
            </div>
        </main>
        @if($glass && auth()->check())
            </div>
        @endif
        <x-modern.public.footer />
    </div>
</x-modern.layout>
@endif
