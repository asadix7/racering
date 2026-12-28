@props(['mode'=>'local','label'=>'در حال بارگذاری…'])
<span {{ $attributes->class('ui-loading-indicator') }} data-loading-mode="{{ in_array($mode,['global','local','inline'],true) ? $mode : 'local' }}" role="status" aria-live="polite">
    <span class="ui-loading-ring" aria-hidden="true"></span><span class="ui-sr-only">{{ $label }}</span>
</span>
