@props(['account'])
<section class="ui-public-account-summary" aria-label="خلاصه حساب کاربری">
    <a class="ui-sidebar-identity" href="{{ route('dashboard.user.profile', $account['username']) }}">
        <img src="{{ $account['avatar'] }}" alt="" width="44" height="44">
        <span><strong><bdi>{{ $account['name'] }}</bdi></strong><small><bdi dir="ltr">{{ '@'.$account['username'] }}</bdi></small></span>
        @if($account['pro'])<x-modern.ui.icon name="crown" label="آتوریت پرو" />@endif
    </a>
    <dl class="ui-sidebar-metrics">
        <div><dt><x-modern.ui.icon name="trophy" /> رتبه جهانی</dt><dd>{{ number_format($account['rank']) }}</dd></div>
        <div class="ui-sidebar-metric-link"><dt><a href="{{ route('dashboard.wallet') }}" data-public-native data-wallet-link="cash" aria-label="کیف پول، {{ number_format($account['wallet']) }} تومان"><x-modern.ui.icon name="wallet" /> کیف پول</a></dt><dd>{{ number_format($account['wallet']) }} <small>تومان</small></dd></div>
        <div class="ui-sidebar-metric-link"><dt><a href="{{ route('dashboard.WalletTransactions', ['gift' => 1]) }}" data-public-native data-wallet-link="gift" aria-label="کیف پول هدیه، {{ number_format($account['gift']) }} تومان"><x-modern.ui.icon name="credit-card" /> کیف پول هدیه</a></dt><dd>{{ number_format($account['gift']) }} <small>تومان</small></dd></div>
    </dl>
    <a class="ui-sidebar-wallet-link" href="{{ route('dashboard.wallet') }}">مشاهده کیف پول و تراکنش‌ها <x-modern.ui.icon name="chevron-left" /></a>
</section>
