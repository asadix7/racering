{{-- Pro-only lock. Links to the Pro subscription page (dashboard.pro).
     Params: $text (string, optional) — badge label; $note (string, optional) — extra explanation shown under the badge.
     Usage: @include('frontend.dashboard.partials.pro-lock', ['text' => 'ویژه کاربران پرو', 'note' => '...']) --}}
<span class="pro-lock">
    <a class="pro-lock__badge" href="{{ route('dashboard.pro') }}" title="فعال‌سازی با حساب پرو">
        <img src="{{ asset('assets/img/icons/mgt-crown.svg') }}" alt="" width="16" height="16">
        <span>{{ $text ?? 'ویژه کاربران پرو' }}</span>
        <img class="pro-lock__lock" src="{{ asset('assets/img/icons/support-lock.svg') }}" alt="" width="14" height="14">
    </a>
    @if(!empty($note))
        <span class="pro-lock__note">{{ $note }} <a href="{{ route('dashboard.pro') }}">مشاهده پلن‌های پرو</a></span>
    @endif
</span>
