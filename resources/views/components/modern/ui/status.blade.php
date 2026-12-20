@props(['value', 'labels' => [], 'tones' => []])
<x-modern.ui.badge :tone="$tones[$value] ?? 'neutral'">{{ $labels[$value] ?? $value }}</x-modern.ui.badge>
