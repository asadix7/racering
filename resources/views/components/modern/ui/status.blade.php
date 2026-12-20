@props(['value', 'labels' => [], 'tones' => []])
<x-modern.ui.badge :tone="$tones[$value] ?? 'neutral'" {{ $attributes }}>{{ $labels[$value] ?? $value }}</x-modern.ui.badge>
