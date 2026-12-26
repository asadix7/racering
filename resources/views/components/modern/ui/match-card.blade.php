@props(['host','guest','hostScore'=>null,'guestScore'=>null,'label'=>null,'href'=>null])
<article {{ $attributes->class('ui-card ui-kit-match') }}>
    @if ($label)<span class="ui-muted">{{ $label }}</span>@endif
    <div class="ui-kit-score">
        <div><x-modern.ui.avatar :name="$host" /><strong dir="auto">{{ $host }}</strong></div>
        <bdi class="ui-kit-value">{{ $hostScore ?? '—' }} : {{ $guestScore ?? '—' }}</bdi>
        <div><x-modern.ui.avatar :name="$guest" /><strong dir="auto">{{ $guest }}</strong></div>
    </div>
    @if ($href)<x-modern.ui.button variant="secondary" :href="$href">جزئیات</x-modern.ui.button>@endif
    {{ $slot }}
</article>
