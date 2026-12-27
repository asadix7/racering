@props(['endpoint'=>null,'following'=>false,'count'=>0,'loginHref'=>null,'disabled'=>false,'preview'=>false,'subject'=>'تیم'])
@php
    $initial = max(0, (int) $count);
    $active = (bool) $following;
    $interactive = !$disabled && ($preview || filled($endpoint));
@endphp
<div {{ $attributes->class('ui-follow-control') }} data-follow-control
    data-follow-endpoint="{{ $interactive && !$preview ? $endpoint : '' }}" data-follow-preview="{{ $interactive && $preview ? '1' : '0' }}"
    data-follow-initial="{{ $active ? '1' : '0' }}" data-follow-count="{{ $initial }}"
    x-data="atoritFollow" :data-follow-pending="pending ? 'true' : 'false'" :aria-busy="pending ? 'true' : 'false'">
    <div class="ui-follow-actions">
        @if ($interactive)
            <x-modern.ui.button :variant="$active ? 'secondary' : 'primary'" disabled
                x-bind:disabled="!ready || pending || unavailable"
                x-bind:data-variant="following ? 'secondary' : 'primary'"
                aria-pressed="{{ $active ? 'true' : 'false' }}" x-bind:aria-pressed="following ? 'true' : 'false'"
                aria-label="دنبال کردن {{ $subject }}" x-on:click="change()">
                <span x-show="!following" @if ($active) x-cloak @endif><x-modern.ui.icon name="users" /></span>
                <span x-show="following" @if (!$active) x-cloak @endif><x-modern.ui.icon name="check" /></span>
                <span x-text="pending ? 'در حال ثبت…' : (following ? 'دنبال می‌کنید' : 'دنبال کردن')">{{ $active ? 'دنبال می‌کنید' : 'دنبال کردن' }}</span>
            </x-modern.ui.button>
        @elseif (!$disabled && filled($loginHref))
            <x-modern.ui.button :href="$loginHref" variant="secondary">ورود برای دنبال کردن</x-modern.ui.button>
        @else
            <x-modern.ui.button variant="secondary" disabled>دنبال کردن</x-modern.ui.button>
        @endif
        <span class="ui-follow-count"><bdi data-follow-count-text x-text="formattedCount">{{ number_format($initial) }}</bdi> دنبال‌کننده</span>
    </div>
    @if ($interactive)
        <p class="ui-muted ui-follow-feedback" role="status" x-show="notice" x-text="notice" x-cloak></p>
        <p class="ui-error ui-follow-feedback" role="alert" x-show="error" x-text="error" x-cloak></p>
        @unless ($preview)
            <noscript><p class="ui-muted">برای دنبال کردن، جاوااسکریپت مرورگر را فعال کنید.</p></noscript>
        @endunless
    @endif
</div>
