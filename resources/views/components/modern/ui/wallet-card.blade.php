@props(['available', 'reserved' => null, 'currency' => 'تومان', 'title' => 'کیف پول'])
<section {{ $attributes->class('ui-card ui-kit-wallet') }}>
    <div class="ui-kit-stat-head"><h2>{{ $title }}</h2><x-modern.ui.icon name="wallet" /></div>
    <span class="ui-muted">موجودی قابل استفاده</span>
    <strong class="ui-kit-value"><bdi>{{ $available }}</bdi> <small>{{ $currency }}</small></strong>
    @if ($reserved !== null)<div class="ui-kit-wallet-reserved"><span>مبلغ رزروشده</span><span><bdi>{{ $reserved }}</bdi> {{ $currency }}</span></div>@endif
    @isset($actions)<div class="ui-kit-actions">{{ $actions }}</div>@endisset
    {{ $slot }}
</section>
