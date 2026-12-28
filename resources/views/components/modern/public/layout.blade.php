@props(['title' => 'آتوریت', 'canonical' => null, 'realtime' => false, 'glass' => false, 'backdrop' => null])
@if (request()->header('X-Public-Page') === '1' && $glass)
    <div data-public-page data-title="{{ $title }}" data-backdrop="{{ $backdrop === 'arena' ? 'arena' : '' }}" data-canonical="{{ $canonical ?? '' }}">{{ $slot }}</div>
@else
<x-modern.layout :title="$title" :canonical="$canonical" :realtime="$realtime || $glass" theme="dark" :appearance="$glass ? 'public-glass' : 'public'">
    <div class="ui-public-shell" x-data="publicShell" @if($glass) data-public-navigation @endif @if($backdrop === 'arena') data-public-backdrop="arena" @endif>
        @if($glass)<x-modern.public.backdrop x-show="arena" @if($backdrop !== 'arena') x-cloak @endif />@endif
        <a class="ui-public-skip" href="#public-content">رفتن به محتوای اصلی</a>
        <x-modern.public.header :compact="$glass" />
        <main class="ui-public-main ui-public-container" id="public-content" tabindex="-1">
            @if($glass)<x-modern.ui.loading-indicator mode="global" x-show="navigationLoading" x-cloak /><div x-show="navigationError" x-cloak role="alert" class="ui-alert" data-tone="error"><span x-text="navigationError"></span> <button type="button" class="ui-button" x-on:click="retryNavigation()">تلاش دوباره</button> <a :href="failedUrl" data-public-native>باز کردن صفحه</a></div>@endif
            <div data-public-content>{{ $slot }}</div>
        </main>
        <x-modern.public.footer />
    </div>
</x-modern.layout>
@endif
