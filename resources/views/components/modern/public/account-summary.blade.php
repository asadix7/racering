@props(['account'])
<section class="ui-public-account-summary" aria-label="خلاصه حساب کاربری">
    <a class="ui-sidebar-identity" href="{{ route('dashboard.user.profile', $account['username']) }}">
        <img src="{{ $account['avatar'] }}" alt="" width="44" height="44">
        <span><strong><bdi>{{ $account['name'] }}</bdi></strong><small><bdi dir="ltr">{{ '@'.$account['username'] }}</bdi></small></span>
        @if($account['pro'])<x-modern.ui.icon name="crown" label="آتوریت پرو" />@endif
    </a>
    <dl class="ui-sidebar-metrics">
        <div><dt><x-modern.ui.icon name="trophy" /> رتبه جهانی</dt><dd>{{ number_format($account['rank']) }}</dd></div>
        <div><dt><x-modern.ui.icon name="wallet" /> کیف پول</dt><dd>{{ number_format($account['wallet']) }} <small>تومان</small></dd></div>
        <div><dt><x-modern.ui.icon name="credit-card" /> کیف پول هدیه</dt><dd>{{ number_format($account['gift']) }} <small>تومان</small></dd></div>
    </dl>
    <a class="ui-sidebar-wallet-link" href="{{ route('dashboard.wallet') }}">مشاهده کیف پول و تراکنش‌ها <x-modern.ui.icon name="chevron-left" /></a>
</section>
