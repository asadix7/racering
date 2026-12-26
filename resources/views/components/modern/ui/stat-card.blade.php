@props(['label', 'value' => null, 'icon' => null, 'hint' => null])
<div {{ $attributes->class('ui-card ui-kit-stat') }}>
    <div class="ui-kit-stat-head"><span class="ui-muted">{{ $label }}</span>@if ($icon)<x-modern.ui.icon :name="$icon" />@endif</div>
    <strong class="ui-kit-value"><bdi>{{ $value ?? '—' }}</bdi></strong>
    @if ($hint)<span class="ui-muted">{{ $hint }}</span>@endif
    {{ $slot }}
</div>
