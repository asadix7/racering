@props(['title', 'theme'=>'light', 'paths', 'teamPanel'=>false])
@php($fragment = request()->header('X-Async-Fragment') === '1')
@if ($fragment)
    <section data-async-fragment data-title="{{ $title }}" data-theme="{{ $theme }}" tabindex="-1">
        {{ $slot }}
    </section>
@else
    @php($layout = $teamPanel ? 'modern.team-panel.layout' : 'modern.layout')
    <x-dynamic-component :component="$layout" :title="$title" :theme="$theme" appearance="glass">
        <x-modern.layouts.page size="wide" x-data="atoritAsyncNavigation" :data-async-paths="json_encode($paths, JSON_THROW_ON_ERROR)">
            <div data-async-loading hidden><x-modern.feedback.skeleton :rows="2" label="در حال بارگذاری صفحه" /></div>
            <div data-async-error hidden role="alert" class="ui-alert" data-tone="error">
                <span data-async-message></span>
                <x-modern.ui.button variant="secondary" data-async-retry>تلاش مجدد</x-modern.ui.button>
                <x-modern.ui.button variant="ghost" data-async-native :href="request()->fullUrl()">باز کردن صفحه</x-modern.ui.button>
            </div>
            <div data-async-content>
                <section data-async-fragment data-title="{{ $title }}" data-theme="{{ $theme }}" tabindex="-1">
                    {{ $slot }}
                </section>
            </div>
        </x-modern.layouts.page>
    </x-dynamic-component>
@endif
