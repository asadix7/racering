@props(['variant' => 'primary', 'href' => null, 'type' => 'button'])
@php($variant = in_array($variant, ['primary', 'secondary', 'danger', 'ghost'], true) ? $variant : 'primary')
@if ($href !== null)
    <a href="{{ $href }}" data-variant="{{ $variant }}" {{ $attributes->class('ui-button') }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" data-variant="{{ $variant }}" {{ $attributes->class('ui-button') }}>{{ $slot }}</button>
@endif
