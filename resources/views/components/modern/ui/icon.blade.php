@props(['name', 'label' => null])
@php($allowed = ['arrow-left','arrow-right','check','chevron-down','chevron-left','chevron-right','circle-alert','clock','credit-card','crown','gamepad-2','medal','search','shield','trophy','users','wallet','x','sun','moon','bell','menu','plus','layout-dashboard','life-buoy','settings','log-out','heart','map-pin','phone','mail','image-plus','rocket','cloud','cloud-off','refresh-cw'])
@if (in_array($name, $allowed, true))
    <span data-atorit-icon="{{ $name }}" @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif {{ $attributes->class('ui-kit-icon') }}></span>
@endif
