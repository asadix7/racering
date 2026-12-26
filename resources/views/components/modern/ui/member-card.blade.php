@props(['name','subtitle'=>null,'avatar'=>null,'href'=>null])
<article {{ $attributes->class('ui-card ui-kit-member') }}>
    @if ($avatar)<img class="ui-kit-member-avatar" src="{{ $avatar }}" alt="" loading="lazy">@else<x-modern.ui.avatar :name="$name" />@endif
    <div class="ui-kit-member-body"><strong dir="auto">@if ($href)<a href="{{ $href }}">{{ $name }}</a>@else{{ $name }}@endif</strong>@if ($subtitle)<p class="ui-muted" dir="auto">{{ $subtitle }}</p>@endif</div>
    {{ $slot }}
</article>
