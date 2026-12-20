@props(['actor', 'date', 'title' => null])
<article {{ $attributes->class('ui-audit-entry') }}>
    <header>
        <div>
            @if ($title)<strong>{{ $title }}</strong>@endif
            <span class="ui-muted">ثبت‌کننده: <bdi>{{ $actor }}</bdi></span>
        </div>
        @if ($date)<x-modern.ui.date-time :value="$date" />@endif
    </header>
    {{ $slot }}
</article>
