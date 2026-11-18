@php $user = Auth::user(); @endphp

{{-- Trigger --}}
<span class="header-panel__name-login-panel">
    {{$user->displayName(true)}}
    <i class="icon-arr-l-no-d1"></i>
</span>
<a href="{{$user->url()}}" class="header-panel__pic-login-panel">
    <img src="{{$user->avatar()}}" onerror="this.src='/assets/img/default.jpg'">
    @if(($count = $user->unreadNotifications()->whereIn('type',config('app.dashboard.notificationTypes'))->count()) > 0)
        <a href="{{route('dashboard.notifications')}}" class="header-panel__number-pic-login">{{$count}}</a>
    @endif
</a>

{{-- Dropdown Panel --}}
<div class="header-panel__menu-login-panel">

    {{-- Header: avatar + name + username + logout --}}
    <div class="udp-header">
        <img class="udp-avatar" src="{{$user->avatar()}}" onerror="this.src='/assets/img/default.jpg'" alt="" width="40" height="40">
        <div class="udp-info">
            <span class="udp-name">{{$user->displayName(true)}}</span>
            <span class="udp-username">@{{$user->username}}</span>
        </div>
        <a href="{{route('dashboard.logout')}}" class="udp-logout-btn" title="خروج">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
        </a>
    </div>

    {{-- Info: rank + ID --}}
    <div class="udp-infobar">
        <a href="{{route('rankings')}}" class="udp-infobar__item">
            <span class="udp-infobar__label">رتبه من</span>
            <span class="udp-infobar__value udp-infobar__value--rank">{{$user->placement()}}</span>
        </a>
        <div class="udp-infobar__divider"></div>
        <a href="{{$user->url()}}" class="udp-infobar__item">
            <span class="udp-infobar__label">آی دی من</span>
            <span class="udp-infobar__value">@{{$user->username}}</span>
        </a>
    </div>

    {{-- Wallet --}}
    <a href="{{route('dashboard.wallet')}}" class="udp-wallet">
        <span class="udp-wallet__label">کیف پول</span>
        <span class="udp-wallet__amount">
            {{number_format($user->wallet)}}
            <em>تومان</em>
        </span>
    </a>

    {{-- Menu list --}}
    <div class="udp-list">
        <a href="{{route('dashboard')}}" class="udp-item">
            <img src="/assets/img/icons/menu-board.svg" width="20" height="20" alt="" class="udp-icon">
            <span class="udp-label">پیشخوان</span>
        </a>
        <a href="{{route('dashboard.user.profile', $user->username)}}" class="udp-item">
            <img src="/assets/img/icons/profile-2user.svg" width="20" height="20" alt="" class="udp-icon">
            <span class="udp-label">پروفایل من</span>
        </a>
        <a href="{{route('dashboard.wallet')}}" class="udp-item">
            <img src="/assets/img/icons/document-text.svg" width="20" height="20" alt="" class="udp-icon">
            <span class="udp-label">کیف پول</span>
        </a>
        <a href="{{route('dashboard.competitions.plays')}}" class="udp-item">
            <img src="/assets/img/icons/ticket-expired.svg" width="20" height="20" alt="" class="udp-icon">
            <span class="udp-label">برنامه مسابقات من</span>
        </a>
        <a href="{{route('dashboard.tickets')}}" class="udp-item">
            <img src="/assets/img/icons/user-voice.svg" width="20" height="20" alt="" class="udp-icon">
            <span class="udp-label">پشتیبانی</span>
        </a>
        <a href="{{route('dashboard.settings')}}" class="udp-item">
            <img src="/assets/img/icons/setting-2.svg" width="20" height="20" alt="" class="udp-icon">
            <span class="udp-label">تنظیمات حساب کاربری</span>
        </a>
    </div>

    <div class="udp-divider"></div>

    <a href="{{route('dashboard.logout')}}" class="udp-item udp-logout">
        <svg class="udp-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
            <polyline points="16 17 21 12 16 7"/>
            <line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
        <span class="udp-label">خروج از حساب کاربری</span>
    </a>

</div>
