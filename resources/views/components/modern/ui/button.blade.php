@props(['variant' => 'primary', 'href' => null, 'type' => 'button', 'size' => null])
@php($variant = in_array($variant, ['primary', 'secondary', 'danger', 'ghost', 'quiet'], true) ? $variant : 'primary')
@if ($href !== null)
    <a href="{{ $href }}" data-variant="{{ $variant }}" @if(in_array($size,['sm','md','lg','icon'],true)) data-button-size="{{ $size }}" @endif {{ $attributes->class('ui-button') }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" data-variant="{{ $variant }}" @if(in_array($size,['sm','md','lg','icon'],true)) data-button-size="{{ $size }}" @endif {{ $attributes->class('ui-button') }}>{{ $slot }}</button>
@endif
