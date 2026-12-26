@props(['title', 'subtitle' => null, 'image' => null, 'imageAlt' => '', 'href' => null])
<article {{ $attributes->class('ui-card ui-kit-entity') }}>
    <div class="ui-kit-cover">
        @if ($image)<img src="{{ $image }}" alt="{{ $imageAlt }}" loading="lazy">@else<x-modern.ui.icon name="shield" />@endif
        @isset($overlay)<div class="ui-kit-overlay">{{ $overlay }}</div>@endisset
    </div>
    <div class="ui-kit-entity-body">
        <h3 dir="auto">@if ($href)<a href="{{ $href }}">{{ $title }}</a>@else{{ $title }}@endif</h3>
        @if ($subtitle)<p class="ui-muted" dir="auto">{{ $subtitle }}</p>@endif
        {{ $slot }}
        @isset($actions)<div class="ui-kit-actions">{{ $actions }}</div>@endisset
    </div>
</article>
