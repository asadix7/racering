{{-- Shared finance toolbar (records, settlements, wallet transactions, wallet).
     $current: 'records' | 'checkouts' | 'wallet-tx' | 'wallet' (its own link is left out)
     $search: render the expanding search field   $gift: wallet only, the gift-charge button
     Desktop shows every button; on mobile only the filled ones stay and the rest move into the three-dot menu. --}}
@php
    $current = $current ?? '';
    $links = [
        'checkouts' => ['href' => route('dashboard.checkouts'), 'label' => 'لیست تسویه ها', 'class' => ''],
        'wallet-tx' => ['href' => route('dashboard.WalletTransactions'), 'label' => 'تراکنش‌های کیف پول', 'class' => 'fin-btn--wallet'],
    ];
    unset($links[$current]);
@endphp
<div class="fin-card__tools">
    @foreach($links as $link)
        <a class="fin-btn {{ $link['class'] }}" href="{{ $link['href'] }}"><span>{{ $link['label'] }}</span></a>
    @endforeach
    <button type="button" class="fin-btn fin-btn--filled fin-btn--settle fin-btn--mobile" data-fin-modal="#wlt-withdraw-modal"><span>درخواست تسویه جدید</span></button>
    @if($current !== 'wallet')
        <a class="fin-btn fin-btn--filled fin-btn--add" href="{{ route('dashboard.wallet') }}"><span>افزایش کیف پول</span></a>
    @else
        <a class="fin-btn fin-btn--filled fin-btn--add" href="{{ route('dashboard.wallet', ['tab' => 'charge']) }}"><span>افزایش کیف پول</span></a>
    @endif
    @if(!empty($gift))
        <button type="button" class="fin-btn fin-btn--filled fin-btn--gift fin-btn--mobile" data-fin-modal="#wlt-gift-modal"><span>شارژ هدیه</span></button>
    @endif
    @if(!empty($search))
        <form class="fin-search" role="search">
            <button type="button" class="fin-icon-btn" aria-label="جستجو"></button>
            <input type="search" class="fin-search__input" placeholder="جستجو" aria-label="جستجو">
        </form>
    @endif
    <div class="fin-more">
        <button type="button" class="fin-icon-btn fin-icon-btn--more" aria-label="بیشتر"></button>
        <div class="fin-more__menu">
            @foreach($links as $link)
                <a class="fin-btn {{ $link['class'] }}" href="{{ $link['href'] }}"><span>{{ $link['label'] }}</span></a>
            @endforeach
            <a class="fin-btn fin-btn--add" href="{{ route('dashboard.wallet') }}"><span>افزایش کیف پول</span></a>
        </div>
    </div>
</div>
