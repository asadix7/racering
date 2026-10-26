<div class="header-panel">
    <header class="site-header">
        <div class="container container--1500">
            <div class="header-bottom">
                <div class="header-bottom__right">
                    <h1 class="header-bottom__site-title">
                        <a href="{{route('home')}}">
                            <figure class="header-bottom__site-logo">
                                <img src="{{config('app.logo')}}" alt="site logo">
                            </figure>
                        </a>
                    </h1>
                    <div class="header-bottom__slider-feature">
                        <span class="header-bottom__slider-feature-text">در {{config('app.name')}} می توانیم :</span>
                        <div class="swiper header-bottom__slider-feature-main">
                            <div class="swiper-wrapper">
                                @foreach((array)config('app.theme.weCan') as $text)
                                    <div class="swiper-slide">{{$text}}</div>
                                @endforeach
                            </div>
                            <div class="swiper-pagination"></div>
                        </div>
                    </div>
                    <div class="d-none d-lg-block">


                        <form action="/search/" onsubmit="event.preventDefault(); window.location.href = '/search/' + this.querySelector('input[name=search]').value;">

                            <div class="cat-tournament__header-bottom-search header-search">

                                <input id="search1" name="search" type="text" placeholder="جستجو" style="right: 80px;">
                                <button type="button"><i class="icon-search"></i></button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="header-bottom__left">
                    <nav class="header-bottom__left-menu">
                        <ul>
                            <li><a href="{{ route('moderators') }}" class="popup-button">
                                    <i class="icon-Building"></i>
                                    مجریان مسابقات
                                </a></li>
                            @if(config('events_enabled'))
                            <li>
                                <a href="#">
                                    <i class="icon-map-mark"></i>
                                    ایونت ها
                                </a>
                            </li>
                            @endif
                            <li><a href="{{route('competitions')}}">
                                    <i class="icon-cup"></i>
                                    مسابقات
                                </a></li>
                        </ul>
                    </nav>
                    <span class="header-panel__name-login-panel">
                           {{$user->displayName(true)}}
                           <i class="icon-arr-l-no-d1"></i>
                    </span>
                    <a href="{{$user->url()}}" class="header-panel__pic-login-panel" >
                        <img src="{{$user->avatar()}}" onerror="this.src='/assets/img/default.jpg'">

                    @if(($count = $user->unreadNotifications()->whereIn('type',config('app.dashboard.notificationTypes'))->count()) > 0)
                            <a href="{{route('dashboard.notifications')}}" class="header-panel__number-pic-login">{{$count}}</a>
                        @endif
                    </a>
                    <div class="header-panel__menu-login-panel">
                        <div class="header-panel__menu-login-panel-header">
                            <span>{{$user->displayName(true)}}</span>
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
                        <div class="header-panel__wallet">
                            <a href="{{route('dashboard.wallet')}}" class="right-sidebar__wallet">
                                <span>کیف پول</span>
                                <ins>
                                    {{number_format($user->wallet)}}
                                    <em>تومان</em>
                                </ins>
                            </a>

                        </div>
                        <ul class="header-panel__menu-login">
                            <li><a href="{{route('dashboard')}}"><i class="icon-windows"></i> پیشخوان</a></li>
                            <li><a href="{{route('users.profile', auth()->user()->username ?? "")}}"><i class="icon-user1"></i> پروفایل من</a></li>

                            <li><a href="{{route('dashboard.wallet')}}"><i class="icon-paper"></i>کیف پول</a></li>
                            <li><a href="{{route('dashboard.competitions.plays')}}"><i class="icon-chart"></i>لیست تورنومنت ها</a></li>
                            <li><a href="{{route('dashboard.competitions')}}"><i class="icon-back-to-prev-head"></i>  مسابقات ایجاد شده توسط من</a></li>
                            <li><a href="{{route('dashboard.settings')}}"><i class="icon-setting"></i>تنظیمات حساب کاربری</a></li>
                            <li> <a href="{{route('dashboard.logout')}}" class="right-sidebar__nav-list-item-link">
                                    <span class="right-sidebar__nav-list-item-link-icon icon-logout"></span>
                                    <span class="right-sidebar__nav-list-item-link-text">خروج از حساب کاربری</span>
                                </a>
                            </li>

                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </header>
</div>








