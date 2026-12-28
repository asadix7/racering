@props(['endpoint'=>null,'following'=>false,'count'=>0,'loginHref'=>null,'disabled'=>false,'preview'=>false,'subject'=>'تیم','size'=>null,'idleVariant'=>'primary','presentation'=>'default'])
@php
    $initial = max(0, (int) $count);
    $active = (bool) $following;
    $idleVariant = in_array($idleVariant,['primary','secondary','quiet','ghost'],true) ? $idleVariant : 'primary';
    $interactive = !$disabled && ($preview || filled($endpoint));
@endphp
<div {{ $attributes->class('ui-follow-control') }} data-follow-control data-follow-presentation="{{ $presentation === 'heart' ? 'heart' : 'default' }}"
    data-follow-endpoint="{{ $interactive && !$preview ? $endpoint : '' }}" data-follow-preview="{{ $interactive && $preview ? '1' : '0' }}"
    data-follow-idle-variant="{{ $idleVariant }}" data-follow-initial="{{ $active ? '1' : '0' }}" data-follow-count="{{ $initial }}"
    x-data="atoritFollow" :data-follow-pending="pending ? 'true' : 'false'" :aria-busy="pending ? 'true' : 'false'">
    <div class="ui-follow-actions">
        @if ($interactive)
            <x-modern.ui.button :variant="$active ? 'secondary' : $idleVariant" :size="$size" disabled
                x-bind:disabled="!ready || pending || unavailable"
                x-bind:data-variant="following ? 'secondary' : $root.dataset.followIdleVariant"
                aria-pressed="{{ $active ? 'true' : 'false' }}" x-bind:aria-pressed="following ? 'true' : 'false'"
                aria-label="دنبال کردن {{ $subject }}" x-on:click="change()">
                @if ($presentation === 'heart')
                    <span x-show="!pending"><x-modern.ui.icon name="heart" /></span><x-modern.ui.loading-indicator mode="inline" x-show="pending" x-cloak />
                    <span class="ui-sr-only" x-text="pending ? 'در حال ثبت…' : (following ? 'لغو دنبال کردن' : 'دنبال کردن')"></span>
                @else
                <span x-show="!following" @if ($active) x-cloak @endif><x-modern.ui.icon name="users" /></span>
                <span x-show="following" @if (!$active) x-cloak @endif><x-modern.ui.icon name="check" /></span>
                <span x-text="pending ? 'در حال ثبت…' : (following ? 'دنبال می‌کنید' : 'دنبال کردن')">{{ $active ? 'دنبال می‌کنید' : 'دنبال کردن' }}</span>
                @endif
            </x-modern.ui.button>
        @elseif (!$disabled && filled($loginHref))
            <x-modern.ui.button :href="$loginHref" variant="secondary" :size="$size" :aria-label="'ورود برای دنبال کردن '.$subject">@if ($presentation === 'heart')<x-modern.ui.icon name="heart" />@else ورود برای دنبال کردن @endif</x-modern.ui.button>
        @else
            <x-modern.ui.button variant="secondary" :size="$size" disabled :aria-label="'دنبال کردن '.$subject">@if ($presentation === 'heart')<x-modern.ui.icon name="heart" />@else دنبال کردن @endif</x-modern.ui.button>
        @endif
        <span class="ui-follow-count"><bdi data-follow-count-text x-text="formattedCount">{{ number_format($initial) }}</bdi> <span @if($presentation === 'heart') class="ui-sr-only" @endif>دنبال‌کننده</span></span>
    </div>
    @if ($interactive)
        <p class="ui-muted ui-follow-feedback" role="status" x-show="notice" x-text="notice" x-cloak></p>
        <p class="ui-error ui-follow-feedback" role="alert" x-show="error" x-text="error" x-cloak></p>
        @unless ($preview)
            <noscript><p class="ui-muted">برای دنبال کردن، جاوااسکریپت مرورگر را فعال کنید.</p></noscript>
        @endunless
    @endif
</div>
