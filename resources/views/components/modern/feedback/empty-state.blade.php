@props(['title', 'description' => null])
<div {{ $attributes->class('ui-empty') }}>
    <p class="tw:font-semibold">{{ $title }}</p>
    @if ($description)<p class="ui-muted">{{ $description }}</p>@endif
    {{ $slot }}
</div>
