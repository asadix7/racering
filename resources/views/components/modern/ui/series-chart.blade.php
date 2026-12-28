@props(['title','points','type'=>'line','unit'=>null,'tableOpen'=>true])
@php
    $type = in_array($type,['line','bar'],true) ? $type : 'line';
    $points = array_values($points);
    if (count($points)>120) throw new InvalidArgumentException('Chart series must be bounded to 120 points.');
    foreach ($points as $point) {
        if (!is_string($point['label'] ?? null) || !is_numeric($point['value'] ?? null) || !is_finite((float)$point['value'])) {
            throw new InvalidArgumentException('Invalid chart point.');
        }
    }
@endphp
<x-modern.ui.card {{ $attributes->class('ui-kit-chart') }}>
    <x-modern.ui.section-heading :title="$title" />
    @if (count($points))
        <div x-data="atoritSeriesChart" data-series="{{ json_encode($points, JSON_THROW_ON_ERROR) }}" data-chart-type="{{ $type }}">
            <div class="ui-kit-chart-canvas" x-show="ready" x-cloak><canvas x-ref="canvas" aria-hidden="true"></canvas></div>
            <x-modern.feedback.disclosure title="داده‌های نمودار" :open="$tableOpen">
                <x-modern.ui.table :label="$title">
                    <x-slot:head><tr><th scope="col">بازه</th><th scope="col">{{ $unit ?? 'مقدار' }}</th></tr></x-slot:head>
                    @foreach ($points as $point)<tr><th scope="row">{{ $point['label'] }}</th><td><bdi>{{ $point['value'] }}</bdi></td></tr>@endforeach
                </x-modern.ui.table>
            </x-modern.feedback.disclosure>
        </div>
    @else
        <x-modern.feedback.empty-state title="داده‌ای برای نمودار وجود ندارد." />
    @endif
</x-modern.ui.card>
