@props(['title','subtitle' => null,'image' => null,'avatar' => null,'variant' => 'cover'])
@php($compact = $variant === 'compact')
<section data-hero-variant="{{ $compact ? 'compact' : 'cover' }}" {{ $attributes->class('ui-card ui-kit-hero') }}>
    @unless ($compact)
        <div class="ui-kit-hero-cover">@if ($image)<img src="{{ $image }}" alt="">@endif</div>
    @endunless
    <div class="ui-kit-hero-body">
        <div class="ui-kit-hero-avatar">@if ($avatar)<img src="{{ $avatar }}" alt="">@else<x-modern.ui.avatar :name="$title" size="lg" />@endif</div>
        <div class="ui-kit-hero-identity">
            <h2><bdi>{{ $title }}</bdi></h2>
            @if ($subtitle)<p class="ui-muted"><bdi>{{ $subtitle }}</bdi></p>@endif
            {{ $slot }}
        </div>
        @isset($actions)<div class="ui-kit-actions">{{ $actions }}</div>@endisset
    </div>
</section>
