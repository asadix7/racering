@php $user = Auth::user(); @endphp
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
    <div class="header-panel__menu-login-panel">
        <div class="header-panel__menu-login-panel-header">
            <span><span>{{ explode(' ', $user->displayName(true))[0] }}</span>

</span>
            <a href="{{route('dashboard.logout')}}"><i class="icon-logout"></i></a>
        </div>
        <ul class="header-panel__menu-login-panel-infor">
            <li>
                <a href="{{route('rankings')}}" >
                    <span class="header-panel__info-rate-title">رتبه من </span>
                </a>
                <span class="header-panel__info-rate-number"><i class="icon-chart"></i>{{$user->placement()}}</span>
            </li>
            <li>
                <span class="header-panel__info-id-title">آی دی من</span>
                <a href="{{$user->url()}}">{{$user->username}} @</a>
            </li>
        </ul>
        <a href="{{route('dashboard.wallet')}}" class="right-sidebar__wallet">
            <div class="header-panel__wallet">
            <span>کیف پول</span>
            <ins>
                {{number_format($user->wallet)}}
                <em>تومان</em>
            </ins>
            </div>
        </a>
        <ul class="header-panel__menu-login">
            <li><a href="{{route('dashboard')}}"><i class="icon-windows"></i> پیشخوان</a></li>
            <li><a href="{{route('users.profile',auth()->user()->username)}}"><i class="icon-user1"></i> پروفایل من</a></li>

            <li><a href="{{route('dashboard.competitions.plays')}}"><i class="icon-chart"></i>لیست تورنومنت ها</a></li>
            <li><a href="{{route('dashboard.competitions')}}"><i class="icon-back-to-prev-head"></i> مسابقات ایجاد شده توسط من </a></li>
            <li><a href="{{route('dashboard.settings')}}"><i class="icon-setting"></i>تنظیمات حساب کاربری</a></li>

            <li>
                <a href="{{route('dashboard.logout')}}" class="right-sidebar__nav-list-item-link">
                    <span class="right-sidebar__nav-list-item-link-icon icon-logout"></span>
                    <span class="right-sidebar__nav-list-item-link-text">خروج از حساب کاربری</span>
                </a>
            </li>
        </ul>
    </div>

