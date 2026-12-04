<div class="hamburger-menu dashboard-sidebar-wrapper">
    <button class="dashboard-sidebar-toggle hamburger-toggle" id="dashboardSidebarToggle" aria-label="منوی پیشخوان" type="button">
        <span class="dst-icon-wrap">
            <svg class="dst-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="4" y1="7" x2="20" y2="7" />
                <line x1="4" y1="12" x2="16" y2="12" stroke="#F10039" />
                <line x1="4" y1="17" x2="20" y2="17" />
            </svg>
        </span>
        <span class="dst-label">منوی پیشخوان</span>
        @php
            $unreadNotifications = $user->unreadNotifications()->whereIn('type', config('app.dashboard.notificationTypes', []))->count();
            $totalUnread = ($unreadComplaintCount ?? 0) + ($unreadMessageCount ?? 0) + $unreadNotifications;
        @endphp
        @if($totalUnread > 0)
            <span class="dst-badge">{{ $totalUnread }}</span>
        @endif
    </button>

    <aside class="dashboard-sidebar-right right-sidebar tab-title">
        <div class="sidebar-mobile-header d-lg-none">
            <div class="smh-brand">
                <span class="smh-dot"></span>
                <span class="smh-title">منوی پیشخوان</span>
            </div>
            <button class="sidebar-mobile-close" id="dashboardSidebarClose" aria-label="بستن منو" type="button">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <div class="profile-compact-card">
            <div class="profile-meta-top">
                <div class="user-meta-wrapper">
                    <div class="profile-avatar-wrapper">
                        <img src="{{ $user->avatar('xs') }}" onerror="this.src='/assets/img/default.jpg'" alt="{{ $user->displayName(false) }}" class="user-avatar">
                    </div>
                    <div class="user-names">
                        <div class="user-id-badge">

                            {{ $user->displayName(true) }}
                        </div>
                        <a href="{{ $user->url() }}">{{"@" . $user->username}}</a>
                        {{--                        <h4>--}}
{{--                            <i class="icon-pro" title="VIP"></i>--}}
{{--                        </h4>--}}
                    </div>


                </div>
                <button class="profile-stats-toggle" id="profileStatsToggle" aria-label="Toggle Stats">
                    <svg class="pst-caret" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M16 10L12 14L8 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>

            <hr class="divider">

            <div class="profile-stats-container">
                <div class="stat-row">
                    <div class="stat-label-group">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5.78004 9.3335H2.66671C1.93337 9.3335 1.33337 9.9335 1.33337 10.6668V14.6668H5.78004V9.3335Z" stroke="#F10039" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M8.88665 6.6665H7.10665C6.37332 6.6665 5.77332 7.2665 5.77332 7.99984V14.6665H10.22V7.99984C10.22 7.2665 9.62665 6.6665 8.88665 6.6665Z" stroke="#F10039" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M13.3333 11.3335H10.22V14.6668H14.6666V12.6668C14.6666 11.9335 14.0666 11.3335 13.3333 11.3335Z" stroke="#F10039" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M8.3467 1.37988L8.70003 2.08655C8.7467 2.18655 8.87337 2.27988 8.98003 2.29321L9.62003 2.39988C10.0267 2.46655 10.1267 2.76653 9.83336 3.0532L9.33336 3.5532C9.2467 3.63987 9.20003 3.79987 9.2267 3.91321L9.3667 4.52655C9.48003 5.01322 9.22003 5.19989 8.79336 4.94655L8.19337 4.59322C8.0867 4.52655 7.9067 4.52655 7.80003 4.59322L7.20003 4.94655C6.77336 5.19989 6.51336 5.01322 6.6267 4.52655L6.7667 3.91321C6.79337 3.79987 6.7467 3.6332 6.66003 3.5532L6.1667 3.05987C5.87336 2.76654 5.9667 2.4732 6.38003 2.40653L7.02003 2.29989C7.1267 2.27989 7.25336 2.18655 7.30003 2.09322L7.65336 1.38653C7.8467 0.999868 8.15336 0.999882 8.3467 1.37988Z" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span class="stat-text">رتبه جهانی من</span>
                    </div>
                    <span class="stat-value font-gold">{{ $user->placement() }}</span>
                </div>

                <a href="{{ route('dashboard.wallet') }}" class="stat-row stat-row--link">
                    <div class="stat-label-group">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12.0266 9.03316C11.7466 9.3065 11.5866 9.69983 11.6266 10.1198C11.6866 10.8398 12.3466 11.3665 13.0666 11.3665H14.3333V12.1598C14.3333 13.5398 13.2066 14.6665 11.8266 14.6665H4.17329C2.79329 14.6665 1.66663 13.5398 1.66663 12.1598V7.67318C1.66663 6.29318 2.79329 5.1665 4.17329 5.1665H11.8266C13.2066 5.1665 14.3333 6.29318 14.3333 7.67318V8.63318H12.9866C12.6133 8.63318 12.2733 8.77983 12.0266 9.03316Z" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M1.66663 8.27337V5.22674C1.66663 4.4334 2.15329 3.72671 2.89329 3.44671L8.18663 1.44671C9.01329 1.13337 9.89996 1.74673 9.89996 2.63339V5.16672" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M15.0392 9.31327V10.6866C15.0392 11.0533 14.7458 11.3533 14.3725 11.3666H13.0658C12.3458 11.3666 11.6858 10.84 11.6258 10.12C11.5858 9.69995 11.7458 9.30662 12.0258 9.03328C12.2725 8.77995 12.6125 8.6333 12.9858 8.6333H14.3725C14.7458 8.64663 15.0392 8.94661 15.0392 9.31327Z" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M4.66663 8H9.33329" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span class="stat-text">کیف پول</span>
                    </div>
                    <div class="price-wrapper">
                        <span class="stat-value">{{ number_format($user->wallet) }}</span>
                        <span class="currency-unit">تومان</span>
                    </div>
                </a>

                <a href="{{ route('dashboard.wallet') }}" class="stat-row stat-row--link">
                    <div class="stat-label-group">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12.0266 9.03316C11.7466 9.3065 11.5866 9.69983 11.6266 10.1198C11.6866 10.8398 12.3466 11.3665 13.0666 11.3665H14.3333V12.1598C14.3333 13.5398 13.2066 14.6665 11.8266 14.6665H4.17329C2.79329 14.6665 1.66663 13.5398 1.66663 12.1598V7.67318C1.66663 6.29318 2.79329 5.1665 4.17329 5.1665H11.8266C13.2066 5.1665 14.3333 6.29318 14.3333 7.67318V8.63318H12.9866C12.6133 8.63318 12.2733 8.77983 12.0266 9.03316Z" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M1.66663 8.27337V5.22674C1.66663 4.4334 2.15329 3.72671 2.89329 3.44671L8.18663 1.44671C9.01329 1.13337 9.89996 1.74673 9.89996 2.63339V5.16672" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M15.0392 9.31327V10.6866C15.0392 11.0533 14.7458 11.3533 14.3725 11.3666H13.0658C12.3458 11.3666 11.6858 10.84 11.6258 10.12C11.5858 9.69995 11.7458 9.30662 12.0258 9.03328C12.2725 8.77995 12.6125 8.6333 12.9858 8.6333H14.3725C14.7458 8.64663 15.0392 8.94661 15.0392 9.31327Z" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M4.66663 8H9.33329" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span class="stat-text">کیف پول هدیه</span>
                    </div>
                    <div class="price-wrapper">
                        <span class="stat-value">{{ number_format($user->getGiftWallet()) }}</span>
                        <span class="currency-unit">تومان</span>
                    </div>
                </a>
            </div>
        </div>
{{--        <div class="right-sidebar__create-match mt-3">--}}
{{--            <a href="{{route('dashboard.competitions.create')}}" class="right-sidebar__create-match-link">--}}
{{--                <span class="right-sidebar__create-match-icon icon-cup"></span>--}}
{{--                <span class="right-sidebar__create-match-text">ایجاد مسابقه جدید</span>--}}
{{--                <span class="right-sidebar__create-match-arrow icon-arr-l-no-l"></span>--}}
{{--            </a>--}}
{{--        </div>--}}

        <nav class="sidebar-nav-menu mt-3">
            <ul class="right-sidebar__nav-list">
                <li class="nav-item {{request()->routeIs('dashboard.user.profile') ? 'active' : ''}}">
                    <a href="{{ $user->url() }}">
                        <span class="icon icon-user1"></span>
                        <span class="text">پروفایل من</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard') ? 'active' : ''}}">
                    <a href="{{route('dashboard')}}">
                        <span class="icon icon-windows"></span>
                        <span class="text">پیشخوان</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.competitions.plays*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.competitions.plays')}}">
                        <span class="icon icon-chart"></span>
                        <span class="text">لیست تورنومنت ها</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.competitions', 'dashboard.competitions.create', 'dashboard.competitions.edit', 'dashboard.competitions.show') ? 'active' : ''}}">
                    <a href="{{route('dashboard.competitions')}}">
                        <span class="icon icon-back-to-prev-head"></span>
                        <span class="text">مسابقات ایجاد شده توسط من</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.competitionCoupon.*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.competitionCoupon.list')}}">
                        <span class="icon icon-paper"></span>
                        <span class="text">کد تخفیف شرکت‌کنندگان</span>
                        @unless(auth()?->user()?->isVIP())
                            <img src="{{ asset('assets/img/icons/support-lock.svg') }}" alt="ویژه کاربران پرو" title="ویژه کاربران پرو" width="14" height="14" style="margin-inline-start:6px;vertical-align:middle">
                        @endunless
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.banUsers*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.banUsers')}}">
                        <span class="icon icon-heart1"></span>
                        <span class="text">لیست محروم ها</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.matches*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.matches')}}">
                        <span class="icon icon-back-to-prev-head"></span>
                        <span class="text">برنامه بازی های من</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.complaints*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.complaints')}}">
                        <span class="icon icon-alert-tiangle"></span>
                        <span class="text">اعتراضات</span>
                        @if(($unreadComplaintCount ?? 0) > 0)
                            <span class="badge-unread">{{$unreadComplaintCount}}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.awards*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.awards')}}">
                        <span class="icon icon-cup"></span>
                        <span class="text">جوایز من</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.competitions.followings*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.competitions.followings')}}">
                        <span class="icon icon-chart"></span>
                        <span class="text">مسابقات دنبال شده</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.blogs.followings*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.blogs.followings')}}">
                        <span class="icon icon-paper"></span>
                        <span class="text">پست های ذخیره شده</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.followings*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.followings')}}">
                        <span class="icon icon-user1"></span>
                        <span class="text">دوستان من</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.wallet*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.wallet')}}">
                        <span class="icon icon-paper"></span>
                        <span class="text">کیف پول</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.payments*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.payments')}}">
                        <span class="icon icon-paper"></span>
                        <span class="text">سوابق مالی من</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.notifications*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.notifications')}}">
                        <span class="icon icon-notification"></span>
                        <span class="text">اعلانات</span>
                        @if(($count = $user->unreadNotifications()->whereIn('type', config('app.dashboard.notificationTypes'))->count()) > 0)
                            <span class="badge-unread">{{$count}}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('chats*') ? 'active' : ''}}">
                    <a href="{{route('chats')}}">
                        <span class="icon icon-message2"></span>
                        <span class="text">چت</span>
                        @if(($unreadMessageCount ?? 0) > 0)
                            <span class="badge-unread">{{$unreadMessageCount}}</span>
                        @endif
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.tickets*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.tickets')}}">
                        <span class="icon icon-message2"></span>
                        <span class="text">پشتیبانی</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.settings*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.settings')}}">
                        <span class="icon icon-windows"></span>
                        <span class="text">تنظیمات حساب کاربری</span>
                    </a>
                </li>

                <li class="nav-item {{request()->routeIs('dashboard.block.list*') ? 'active' : ''}}">
                    <a href="{{route('dashboard.block.list')}}">
                        <span class="icon icon-heart1"></span>
                        <span class="text">بلاک لیست</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{route('dashboard.logout')}}">
                        <span class="icon icon-logout"></span>
                        <span class="text text-danger">خروج از حساب</span>
                    </a>
                </li>
            </ul>
            <div class="upgrade-pro-banner mt-4">
                <div class="pro-logo-container">
                    <span class="pro-logo-text"><img src="{{asset('assets/img/dashboard/pro.svg')}}" alt=""></span>
                </div>

                <h3>ارتقا حساب کاربری به اتوریت پرو</h3>
                <p>دسترسی کامل به امکانات ویژه و رقابت در سطح بالاتر.</p>

                <a href="{{route('dashboard.pro')}}" class="btn-upgrade">
                    🚀 ارتقا
                </a>
            </div>

        </nav>


    </aside>
</div>

<script>
    $(document).ready(function() {
        var $toggleButton = $('#dashboardSidebarToggle, .hamburger-toggle');
        var $closeButton = $('#dashboardSidebarClose');
        var $sidebar = $('.right-sidebar');
        var $menuWrapper = $('.hamburger-menu');

        function openSidebar() {
            $sidebar.addClass('is-open');
            $toggleButton.addClass('is-active');
            $menuWrapper.addClass('is-open');
            $('body').css('overflow', 'hidden');
        }

        function closeSidebar() {
            $sidebar.removeClass('is-open');
            $toggleButton.removeClass('is-active');
            $menuWrapper.removeClass('is-open');
            $('body').css('overflow', '');
        }

        $toggleButton.on('click', function(e) {
            e.stopPropagation();
            if ($sidebar.hasClass('is-open')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });

        $closeButton.on('click', function(e) {
            e.stopPropagation();
            closeSidebar();
        });

        $menuWrapper.on('click', function(event) {
            if ($(event.target).is($menuWrapper)) {
                closeSidebar();
            }
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && $sidebar.hasClass('is-open')) {
                closeSidebar();
            }
        });

        $('#profileStatsToggle').on('click', function() {
            var isOpen = $(this).hasClass('is-open');
            $(this).toggleClass('is-open');
            $('.profile-stats-container').slideToggle(200);
        });
    });
</script>
