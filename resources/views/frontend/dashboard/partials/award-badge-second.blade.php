<span class="dl-champion__badge dl-awards__rankbadge" aria-hidden="true">
    <img class="l-bg th-d" src="{{ asset('assets/img/icons/dl-rank-badge-bg.svg') }}" alt="">
    <img class="l-bg th-l" src="{{ asset('assets/img/icons/dl-rank-badge-bg-light.svg') }}" alt="">
    @foreach(['ribbon' => 'l-ribbon', 'shade' => 'l-shade', 'star' => 'l-star', 'mask' => 'l-mask', 'dot' => 'l-dot', 'line' => 'l-line'] as $file => $cls)
        <span class="l {{ $cls }}"><img src="{{ asset('assets/img/icons/dl-rank-badge-' . $file . '.svg') }}" alt=""></span>
    @endforeach
</span>
