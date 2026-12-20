@props(['title', 'description' => null])
<header {{ $attributes->class('ui-page-header') }}>
    <div class="tw:min-w-0">
        <h1>{{ $title }}</h1>
        @if ($description)<p class="ui-muted">{{ $description }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())<div class="tw:flex tw:flex-wrap tw:gap-2">{{ $slot }}</div>@endif
</header>
