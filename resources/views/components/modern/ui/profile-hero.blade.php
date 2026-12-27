@props(['title','subtitle' => null,'image' => null,'avatar' => null,'variant' => 'cover','coverRatio' => 'wide','headingLevel' => 2])
@php($compact = $variant === 'compact')
@php($heading = in_array($headingLevel, [1,2,3], true) ? 'h'.$headingLevel : 'h2')
<section data-hero-variant="{{ $compact ? 'compact' : 'cover' }}" {{ $attributes->class('ui-card ui-kit-hero') }}>
    @unless ($compact)
        <div class="ui-kit-hero-cover" data-cover-ratio="{{ $coverRatio === 'profile' ? 'profile' : 'wide' }}">@if ($image)<img src="{{ $image }}" alt="">@endif</div>
    @endunless
    <div class="ui-kit-hero-body">
        <div class="ui-kit-hero-avatar">@if ($avatar)<img src="{{ $avatar }}" alt="">@else<x-modern.ui.avatar :name="$title" size="lg" />@endif</div>
        <div class="ui-kit-hero-identity">
            <{{ $heading }} class="ui-profile-title"><bdi>{{ $title }}</bdi></{{ $heading }}>
            @if ($subtitle)<p class="ui-muted"><bdi>{{ $subtitle }}</bdi></p>@endif
            {{ $slot }}
        </div>
        @isset($actions)<div class="ui-kit-actions">{{ $actions }}</div>@endisset
    </div>
    @isset($summary)<div class="ui-profile-summary">{{ $summary }}</div>@endisset
</section>
