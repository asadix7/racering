@props(['title','theme'=>'light','paths','activePath'=>'','persistTheme'=>false,'preserveHostTheme'=>false])
<div x-data="atoritAsyncNavigation" data-async-paths="{{ json_encode($paths, JSON_THROW_ON_ERROR) }}" @if ($persistTheme) data-async-persist-theme @endif @if ($preserveHostTheme) data-async-preserve-host-theme @endif {{ $attributes }}>
    {{ $header ?? '' }}
    <div data-async-loading hidden role="status" aria-live="polite"><x-modern.feedback.skeleton :rows="2" label="در حال بارگذاری صفحه" /></div>
    <div data-async-error hidden role="alert" class="ui-alert" data-tone="error">
        <span data-async-message></span>
        <x-modern.ui.button variant="secondary" data-async-retry>تلاش مجدد</x-modern.ui.button>
        <x-modern.ui.button variant="ghost" data-async-native :href="request()->fullUrl()">باز کردن صفحه</x-modern.ui.button>
    </div>
    <div data-async-content>
        <x-modern.layouts.async-fragment :title="$title" :theme="$theme" :active-path="$activePath">{{ $slot }}</x-modern.layouts.async-fragment>
    </div>
</div>
