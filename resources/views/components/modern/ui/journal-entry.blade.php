@props(['date'=>null,'body'=>null,'author'=>null,'title'=>null])
<article {{ $attributes->class('ui-journal-entry') }}>
    @if ($author || $date)<header class="ui-journal-meta">
        @if ($author)<strong><bdi>{{ $author }}</bdi></strong>@endif
        @if ($date)<x-modern.ui.date-time :value="$date" />@endif
    </header>@endif
    @if ($title)<h3>{{ $title }}</h3>@endif
    @if ($body !== null)<p class="ui-journal-body" dir="auto">{{ $body }}</p>@endif
    {{ $slot }}
</article>
