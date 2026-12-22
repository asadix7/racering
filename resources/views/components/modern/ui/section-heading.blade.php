@props(['title', 'description' => null])
<div class="ui-section-heading">
    <div class="tw:min-w-0">
        <h2>{{ $title }}</h2>
        @if ($description)<p class="ui-muted">{{ $description }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())<div class="tw:flex tw:flex-wrap tw:gap-2">{{ $slot }}</div>@endif
</div>
