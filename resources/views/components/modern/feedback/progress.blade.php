@props(['label','value'=>null,'max'=>100])
@php
    $max = max(1,(float)$max);
    $value = $value === null ? null : max(0,min($max,(float)$value));
@endphp
<div {{ $attributes->class('ui-kit-progress') }}>
    <div><span>{{ $label }}</span>@if ($value !== null)<bdi>{{ round(100*$value/$max) }}%</bdi>@endif</div>
    <progress aria-label="{{ $label }}" max="{{ $max }}" @if ($value !== null) value="{{ $value }}" @endif></progress>
</div>
