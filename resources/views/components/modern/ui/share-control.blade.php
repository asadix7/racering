@props(['id','url','shareTitle'=>'آتوریت','label'=>'اشتراک‌گذاری','preview'=>false,'size'=>null])
@php
    // Public, absolute HTTP(S) URL supplied by the consumer, not location.href.
    $parts = parse_url($url);
    $valid = is_array($parts) && in_array(strtolower($parts['scheme'] ?? ''), ['http','https'], true)
        && filled($parts['host'] ?? null) && !isset($parts['user'], $parts['pass'])
        && !isset($parts['user']) && !isset($parts['pass']);
@endphp
@if ($valid)
<div {{ $attributes->class('ui-share-control') }} data-share-control data-share-url="{{ $url }}"
    data-share-title="{{ $shareTitle }}" data-share-preview="{{ $preview ? '1' : '0' }}"
    x-data="atoritShare">
    <x-modern.ui.button variant="secondary" :size="$size" data-ui-kit-open="{{ $id }}" aria-controls="{{ $id }}" aria-haspopup="dialog">
        {{ $label }}
    </x-modern.ui.button>
    <x-modern.feedback.dialog :id="$id" title="اشتراک‌گذاری" description="لینک عمومی را کپی کنید یا با برنامه‌های دستگاه خود به اشتراک بگذارید." size="sm">
        <label for="{{ $id }}-url" class="ui-field-label">لینک عمومی</label>
        <input id="{{ $id }}-url" class="ui-control ui-share-url" type="url" readonly dir="ltr" x-ref="url" value="{{ $url }}" aria-label="لینک عمومی">
        <div class="ui-share-actions">
            <x-modern.ui.button disabled x-bind:disabled="!ready || busy" x-on:click="copyLink()">کپی لینک</x-modern.ui.button>
            <x-modern.ui.button variant="secondary" x-cloak x-show="canShare" x-bind:disabled="busy" x-on:click="shareNative()">اشتراک‌گذاری با دستگاه</x-modern.ui.button>
        </div>
        <p role="status" aria-live="polite" class="ui-muted ui-share-message" x-text="notice" x-show="notice" x-cloak></p>
        <p role="alert" class="ui-error ui-share-message" x-text="error" x-show="error" x-cloak></p>
    </x-modern.feedback.dialog>
    <noscript><label for="{{ $id }}-fallback">لینک عمومی</label><input id="{{ $id }}-fallback" class="ui-control ui-share-url" type="url" readonly dir="ltr" value="{{ $url }}"></noscript>
</div>
@endif
