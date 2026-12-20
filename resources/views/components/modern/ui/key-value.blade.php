@props(['label'])
<div {{ $attributes->class('ui-key-value') }}>
    <dt class="ui-muted">{{ $label }}</dt>
    <dd>{{ $slot }}</dd>
</div>
