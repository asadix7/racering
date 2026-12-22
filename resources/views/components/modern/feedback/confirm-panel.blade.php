@props(['title', 'description' => null])
<div {{ $attributes->class('ui-confirm-panel') }}>
    <p class="tw:font-semibold tw:m-0">{{ $title }}</p>
    @if ($description)<p class="ui-muted">{{ $description }}</p>@endif
    {{ $slot }}
</div>
