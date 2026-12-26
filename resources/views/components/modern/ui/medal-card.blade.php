@props(['medal','value','label'])
@php($tone = in_array($medal, ['gold','silver','bronze'], true) ? $medal : 'neutral')
<div data-medal="{{ $tone }}" {{ $attributes->class('ui-card ui-kit-medal') }}>
    <x-modern.ui.icon name="medal" />
    <strong class="ui-kit-value"><bdi>{{ $value }}</bdi></strong>
    <span>{{ $label }}</span>
    {{ $slot }}
</div>
