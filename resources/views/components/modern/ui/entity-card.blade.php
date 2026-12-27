@props(['title', 'subtitle' => null, 'image' => null, 'imageAlt' => '', 'href' => null,'coverRatio' => 'wide'])
<article {{ $attributes->class('ui-card ui-kit-entity') }}>
    <div class="ui-kit-cover" data-cover-ratio="{{ $coverRatio === 'profile' ? 'profile' : 'wide' }}">
        @if ($image)<img src="{{ $image }}" alt="{{ $imageAlt }}" loading="lazy" decoding="async">@else<x-modern.ui.icon name="shield" />@endif
        @isset($overlay)<div class="ui-kit-overlay">{{ $overlay }}</div>@endisset
    </div>
    <div class="ui-kit-entity-body">
        @isset($identity)
            {{ $identity }}
        @else
            <h3 dir="auto">@if ($href)<a href="{{ $href }}">{{ $title }}</a>@else{{ $title }}@endif</h3>
            @if ($subtitle)<p class="ui-muted" dir="auto">{{ $subtitle }}</p>@endif
        @endisset
        {{ $slot }}
        @isset($actions)<div class="ui-kit-actions">{{ $actions }}</div>@endisset
    </div>
</article>
