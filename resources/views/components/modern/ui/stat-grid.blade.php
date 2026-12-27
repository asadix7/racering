@props(['items'=>[],'label'=>'آمار'])
<div role="group" aria-label="{{ $label }}" {{ $attributes->class('ui-stat-grid') }}>
    @foreach ($items as $item)
        <x-modern.ui.stat-card :label="$item['label']" :value="$item['value'] ?? null" :icon="$item['icon'] ?? null" :hint="$item['hint'] ?? null" />
    @endforeach
    {{ $slot }}
</div>
