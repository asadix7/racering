<header class="navbar atorit-legacy-topbar">
<div class="navbar-inner container container--1500" style="flex-wrap: nowrap">
    <div class="mobile-header-bar d-xl-none" aria-label="Mobile header">
        @auth
        @php
            $unreadNotificationCount = auth()->user()->unreadNotifications()->whereIn('type', config('app.dashboard.notificationTypes', []))->count();
        @endphp
        {{-- Auth RTL: first child = right side visually --}}
        {{-- RIGHT: brand (logo rightmost, hamburger left of logo) --}}
        <div class="mhb-brand-group">
            <button class="mhb-hamburger" id="openMenuBtn" type="button" aria-label="باز کردن منو" aria-controls="mobileSidebar" aria-expanded="false">
                <img
                        class="mobile-theme-asset"
                        src="{{ asset('assets/img/icons/hamburger-dark.svg') }}"
                        data-src-dark="{{ asset('assets/img/icons/hamburger-dark.svg') }}"
                        data-src-light="{{ asset('assets/img/icons/hamburger-light.svg') }}"
                        alt="منو"
                        width="24" height="24"
                >
            </button>

            <a href="{{ route('home') }}" class="mhb-logo-link" aria-label="آتوریت">
                <img
                    class="mobile-theme-asset mhb-logo"
                    src="{{ asset('assets/img/logo-dark.svg') }}"
                    data-src-dark="{{ asset('assets/img/logo-dark.svg') }}"
                    data-src-light="{{ asset('assets/img/logo-light.svg') }}"
                    alt="آتوریت"
                    width="73" height="26"
                >
            </a>
        </div>
        {{-- LEFT: new-post (rightmost of left group), divider, avatar (leftmost) --}}
        <div class="mhb-auth-user-group">
            <button class="mhb-notif-btn" id="mobileNotifBtn" type="button" aria-label="اعلان‌ها">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                <span class="btn-notif-badge notif-badge-val {{ ($unreadNotificationCount ?? 0) > 0 ? '' : 'd-none' }}" style="top: -2px; right: -2px;">{{ ($unreadNotificationCount ?? 0) > 99 ? '+99' : ($unreadNotificationCount ?? 0) }}</span>
            </button>
            <a href="{{ route('dashboard') }}" class="mhb-new-post-btn">
                <img src="{{ asset('assets/img/icons/ct-edit.svg') }}" width="16" height="16" alt="" aria-hidden="true">
                پست جدید
            </a>
            <div class="mhb-auth-divider-v" aria-hidden="true"></div>
            <button class="mhb-avatar-btn" id="mobileAvatarBtn" type="button" aria-label="پروفایل" aria-expanded="false" aria-controls="mobileUserDropdown">
                <img
                    class="mhb-auth-avatar"
                    src="{{ auth()->user()->avatar() }}"
                    onerror="this.src='/assets/img/default.jpg'"
                    alt="{{ auth()->user()->displayName() }}"
                    width="24" height="24"
                >
            </button>
        </div>

        @else
        {{-- Guest: Right (RTL start) = hamburger + logo; Left (RTL end) = user-circle --}}
        <div class="mhb-brand-group">
            <button class="mhb-hamburger" id="openMenuBtn" type="button" aria-label="باز کردن منو" aria-controls="mobileSidebar" aria-expanded="false">
                <img
                    class="mobile-theme-asset"
                    src="{{ asset('assets/img/icons/hamburger-dark.svg') }}"
                    data-src-dark="{{ asset('assets/img/icons/hamburger-dark.svg') }}"
                    data-src-light="{{ asset('assets/img/icons/hamburger-light.svg') }}"
                    alt="منو"
                    width="24" height="24"
                >
            </button>
            <a href="{{ route('home') }}" class="mhb-logo-link" aria-label="آتوریت">
                <img
                    class="mobile-theme-asset mhb-logo"
                    src="{{ asset('assets/img/logo-dark.svg') }}"
                    data-src-dark="{{ asset('assets/img/logo-dark.svg') }}"
                    data-src-light="{{ asset('assets/img/logo-light.svg') }}"
                    alt="آتوریت"
                    width="73" height="26"
                >
            </a>
        </div>
        <div class="mhb-user-group">
            <a href="{{ route('search.index') }}" class="mhb-search-icon-btn" aria-label="جستجو">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </a>
            <a href="{{ route('login') }}" class="mhb-user-btn" aria-label="ورود">
                <img
                    class="mobile-theme-asset"
                    src="{{ asset('assets/img/icons/user-circle-dark.svg') }}"
                    data-src-dark="{{ asset('assets/img/icons/user-circle-dark.svg') }}"
                    data-src-light="{{ asset('assets/img/icons/user-circle-light.svg') }}"
                    alt="" width="16" height="16"
                >
            </a>
        </div>
        @endauth
    </div>

    <div class="nav-right">
        <div class="logo">
            <a href="{{route('home')}}">
            <img src="{{asset('assets/img/logo.svg')}}" alt="">
            </a>
        </div>
        <a href="{{route('faq')}}" class="nav-link hide-mobile">راهنمای مسابقات</a>
        <form class="search-box hide-mobile header-search-form" action="/search" method="get">
            <button type="submit" class="search-icon-btn" aria-label="جستجو">
                <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
            </button>
            <input type="text" name="s" placeholder="جستجوی مسابقه، بازیکن و ...">
        </form>
    </div>

    <div class="nav-left mr-0">
        @auth
            {{-- Auth RTL order: rightmost first = create-tournament, user-dropdown, theme-toggle, bell --}}
            <a href="{{route('dashboard.competitions.create')}}"
               class="btn-primary hide-mobile auth-only">
                <svg width="16" height="16" viewBox="0 0 13.6493 13.6493" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="flex-shrink:0">
                    <path opacity="0.4" fill-rule="evenodd" clip-rule="evenodd" d="M6.82467 0C1.78533 0 0 1.78533 0 6.82467C0 11.864 1.78533 13.6493 6.82467 13.6493C11.8633 13.6493 13.6493 11.864 13.6493 6.82467C13.6493 1.78533 11.8633 0 6.82467 0Z" fill="white"/>
                    <path d="M7.32446 7.32472H9.20979C9.48579 7.32472 9.70979 7.10072 9.70979 6.82472C9.70979 6.54872 9.48579 6.32472 9.20979 6.32472H7.32446V4.44206C7.32446 4.16606 7.10046 3.94206 6.82446 3.94206C6.54846 3.94206 6.32446 4.16606 6.32446 4.44206V6.32472H4.43913C4.16313 6.32472 3.93913 6.54872 3.93913 6.82472C3.93913 7.10072 4.16313 7.32472 4.43913 7.32472H6.32446V9.20739C6.32446 9.48339 6.54846 9.70739 6.82446 9.70739C7.10046 9.70739 7.32446 9.48339 7.32446 9.20739V7.32472Z" fill="white"/>
                </svg>
                ایجاد تورنمنت
            </a>
            <div class="user-profile-dropdown hide-mobile auth-only" id="desktopUserDropdown">
                <img class="user-avatar" src="{{auth()->user()->avatar()}}" onerror="this.src='/assets/img/default.jpg'">
                <span class="user-name">{{auth()->user()->displayName()}}</span>
                <svg class="chevron-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m6 9 6 6 6-6"/>
                </svg>
                <div class="user-dropdown-panel" id="userDropdownPanel">
                    <div class="udp-header">
                        <img class="udp-avatar" src="{{auth()->user()->avatar()}}" onerror="this.src='/assets/img/default.jpg'" alt="" width="40" height="40">
                        <div class="udp-info">
                            <span class="udp-name">{{auth()->user()->displayName()}}</span>
                            <span class="udp-username">{{"@".auth()->user()->username}}</span>
                        </div>
                    </div>
                    <div class="udp-list">
                        <a href="{{route('dashboard')}}" class="udp-item">
                            <img src="{{asset('assets/img/icons/menu-board.svg')}}" width="20" height="20" alt="" class="udp-icon">
                            <span class="udp-label">پیشخوان</span>
                        </a>
                        <a href="{{route('dashboard.user.profile', auth()->user()->username)}}" class="udp-item">
                            <img src="{{asset('assets/img/icons/profile-2user.svg')}}" width="20" height="20" alt="" class="udp-icon">
                            <span class="udp-label">پروفایل من</span>
                        </a>
                        <a href="{{route('dashboard.wallet')}}" class="udp-item">
                            <img src="{{asset('assets/img/icons/document-text.svg')}}" width="20" height="20" alt="" class="udp-icon">
                            <span class="udp-label">کیف پول</span>
                        </a>
                        <a href="{{route('dashboard.competitions.plays')}}" class="udp-item">
                            <img src="{{asset('assets/img/icons/ticket-expired.svg')}}" width="20" height="20" alt="" class="udp-icon">
                            <span class="udp-label">برنامه مسابقات من</span>
                        </a>
                        <a href="{{ route('dashboard.tickets') }}" class="udp-item">
                            <img src="{{asset('assets/img/icons/user-voice.svg')}}" width="20" height="20" alt="" class="udp-icon">
                            <span class="udp-label">پشتیبانی</span>
                        </a>
                        <a href="{{route('dashboard.settings')}}" class="udp-item">
                            <img src="{{asset('assets/img/icons/setting-2.svg')}}" width="20" height="20" alt="" class="udp-icon">
                            <span class="udp-label">تنظیمات حساب کاربری</span>
                        </a>
                        <div class="udp-divider"></div>
                        <a href="{{route('dashboard.logout')}}" class="udp-item udp-logout">
                            <svg class="udp-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" y1="12" x2="9" y2="12"/>
                            </svg>
                            <span class="udp-label">خروج از حساب</span>
                        </a>
                    </div>
                </div>
            </div>
        @else
            {{-- Guest RTL order: create-tournament, login --}}
            <a href="{{route('login',route('dashboard.competitions.create'))}}"
               class="btn-primary hide-mobile guest-only">
                <svg width="16" height="16" viewBox="0 0 13.6493 13.6493" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="flex-shrink:0">
                    <path opacity="0.4" fill-rule="evenodd" clip-rule="evenodd" d="M6.82467 0C1.78533 0 0 1.78533 0 6.82467C0 11.864 1.78533 13.6493 6.82467 13.6493C11.8633 13.6493 13.6493 11.864 13.6493 6.82467C13.6493 1.78533 11.8633 0 6.82467 0Z" fill="white"/>
                    <path d="M7.32446 7.32472H9.20979C9.48579 7.32472 9.70979 7.10072 9.70979 6.82472C9.70979 6.54872 9.48579 6.32472 9.20979 6.32472H7.32446V4.44206C7.32446 4.16606 7.10046 3.94206 6.82446 3.94206C6.54846 3.94206 6.32446 4.16606 6.32446 4.44206V6.32472H4.43913C4.16313 6.32472 3.93913 6.54872 3.93913 6.82472C3.93913 7.10072 4.16313 7.32472 4.43913 7.32472H6.32446V9.20739C6.32446 9.48339 6.54846 9.70739 6.82446 9.70739C7.10046 9.70739 7.32446 9.48339 7.32446 9.20739V7.32472Z" fill="white"/>
                </svg>
                ایجاد تورنمنت
            </a>
            <a href="{{route('login')}}" class="btn-glass hide-mobile guest-only">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="flex-shrink:0">
                    <path d="M11.4778 12.8882C10.6233 11.9339 9.38177 11.3333 8 11.3333C6.61823 11.3333 5.37661 11.9339 4.52214 12.8882M8 14C4.68629 14 2 11.3137 2 8C2 4.68629 4.68629 2 8 2C11.3137 2 14 4.68629 14 8C14 11.3137 11.3137 14 8 14ZM8 9.33333C6.89543 9.33333 6 8.4379 6 7.33333C6 6.22876 6.89543 5.33333 8 5.33333C9.10457 5.33333 10 6.22876 10 7.33333C10 8.4379 9.10457 9.33333 8 9.33333Z" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                ثبت نام / ورود
            </a>
        @endauth
        <div class="theme-toggle-wrapper hide-mobile" id="desktopThemeToggle">
            <button class="theme-btn light">
                <svg width="17" height="17" viewBox="0 0 18 18" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M8.55556 12.8333C10.9181 12.8333 12.8333 10.9181 12.8333 8.55555C12.8333 6.193 10.9181 4.27777 8.55556 4.27777C6.19301 4.27777 4.27779 6.193 4.27779 8.55555C4.27779 10.9181 6.19301 12.8333 8.55556 12.8333Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M8.55209 1.06946C8.94584 1.06946 9.26505 1.38866 9.26505 1.78242V2.49538C9.26505 2.88914 8.94584 3.20835 8.55209 3.20835C8.15833 3.20835 7.83912 2.88914 7.83912 2.49538V1.78242C7.83912 1.38866 8.15833 1.06946 8.55209 1.06946Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M8.55209 13.9028C8.94584 13.9028 9.26505 14.222 9.26505 14.6158V15.3264C9.26505 15.7202 8.94584 16.0394 8.55209 16.0394C8.15833 16.0394 7.83912 15.7202 7.83912 15.3264V14.6158C7.83912 14.222 8.15833 13.9028 8.55209 13.9028Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M1.06712 8.55442C1.06712 8.16066 1.38633 7.84146 1.78009 7.84146H2.49305C2.88681 7.84146 3.20601 8.16066 3.20601 8.55442C3.20601 8.94818 2.88681 9.26738 2.49305 9.26738H1.78009C1.38633 9.26738 1.06712 8.94818 1.06712 8.55442Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M13.9005 8.55442C13.9005 8.16066 14.2197 7.84146 14.6134 7.84146H15.3241C15.7178 7.84146 16.037 8.16066 16.037 8.55442C16.037 8.94818 15.7178 9.26738 15.3241 9.26738H14.6134C14.2197 9.26738 13.9005 8.94818 13.9005 8.55442Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M3.25949 13.8471C2.98106 13.5687 2.98106 13.1172 3.25949 12.8388L3.76363 12.3347C4.04206 12.0562 4.49348 12.0562 4.77191 12.3347C5.05034 12.6131 5.05034 13.0645 4.77191 13.3429L4.26777 13.8471C3.98934 14.1255 3.53792 14.1255 3.25949 13.8471Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M12.334 4.77255C12.0556 4.49412 12.0556 4.04269 12.334 3.76427L12.8365 3.26175C13.115 2.98332 13.5664 2.98332 13.8448 3.26175C14.1233 3.54018 14.1233 3.9916 13.8448 4.27003L13.3423 4.77255C13.0639 5.05098 12.6125 5.05098 12.334 4.77255Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M3.25949 3.26175C3.53792 2.98332 3.98934 2.98332 4.26777 3.26175L4.77191 3.76589C5.05034 4.04432 5.05034 4.49574 4.77191 4.77417C4.49348 5.0526 4.04206 5.0526 3.76363 4.77417L3.25949 4.27003C2.98106 3.9916 2.98106 3.54018 3.25949 3.26175Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M12.334 12.3363C12.6125 12.0579 13.0639 12.0579 13.3423 12.3363L13.8448 12.8388C14.1233 13.1172 14.1233 13.5687 13.8448 13.8471C13.5664 14.1255 13.115 14.1255 12.8365 13.8471L12.334 13.3446C12.0556 13.0661 12.0556 12.6147 12.334 12.3363Z"/>
                </svg>
            </button>
            <button class="theme-btn dark active">
                <svg width="17" height="17" viewBox="0 0 18 18" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M5.75031 4.29597C4.42955 5.1951 3.5646 6.71006 3.5646 8.42478C3.5646 11.1811 5.79903 13.4155 8.55534 13.4155C10.2701 13.4155 11.785 12.5506 12.6841 11.2298C9.04139 10.8316 6.14852 7.93873 5.75031 4.29597ZM13.5461 9.85072C14.1635 9.85072 14.6952 10.3949 14.4509 10.9619C13.4675 13.2439 11.198 14.8415 8.55534 14.8415C5.01151 14.8415 2.13867 11.9686 2.13867 8.42478C2.13867 5.78213 3.73619 3.5126 6.01819 2.52923C6.58524 2.28488 7.12941 2.81659 7.12941 3.43405C7.12941 6.97788 10.0023 9.85072 13.5461 9.85072Z"/>
                </svg>
            </button>
        </div>
        @auth
            <div class="notification-dropdown-wrapper hide-mobile auth-only" id="desktopNotifDropdown">
                <button type="button" class="btn-notif" id="desktopNotifBtn" aria-label="اعلان‌ها" aria-expanded="false" aria-controls="desktopNotifPanel">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                    <span class="btn-notif-badge notif-badge-val {{ ($unreadNotificationCount ?? 0) > 0 ? '' : 'd-none' }}">{{ ($unreadNotificationCount ?? 0) > 99 ? '+99' : ($unreadNotificationCount ?? 0) }}</span>
                </button>
                <div class="notification-dropdown-panel" id="desktopNotifPanel" aria-hidden="true">
                    {{-- Switch Tabs --}}
                    <div class="notif-menu-switch" role="tablist">
                        <button type="button" class="notif-switch-btn active" data-notif-tab="personal" role="tab" aria-selected="true">
                            <span>اعلان‌های من</span>
                            <span class="notif-tab-badge {{ ($unreadNotificationCount ?? 0) > 0 ? '' : 'd-none' }}">{{ ($unreadNotificationCount ?? 0) > 99 ? '+99' : ($unreadNotificationCount ?? 0) }}</span>
                        </button>
                        <button type="button" class="notif-switch-btn" data-notif-tab="announcements" role="tab" aria-selected="false">
                            <span>اطلاعیه‌ها</span>
                        </button>
                    </div>

                    {{-- Notification list container --}}
                    <ul class="notif-menu-list" id="desktopNotifList">
                        <li class="notif-menu-loading">در حال بارگذاری...</li>
                    </ul>

                    {{-- Footer --}}
                    <div class="notif-menu-footer">
                        <button type="button" class="notif-footer-btn notif-footer-btn-read" id="desktopReadAllBtn">همه خوانده شود</button>
                        <a href="{{ route('dashboard.notifications') }}" class="notif-footer-btn notif-footer-btn-all">مشاهده همه اعلان‌ها</a>
                    </div>
                </div>
            </div>
        @endauth

        <details class="legacy-nav-popover" id="legacyDesktopNavigation">
            <summary aria-label="منوی سایت" title="منوی سایت">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </summary>
            <nav aria-label="ناوبری عمومی" class="legacy-nav-panel">
                @include('frontend.layouts.public-nav-links')
            </nav>
        </details>
    </div>
</div>
</header>

@auth
<div class="mobile-user-dropdown" id="mobileUserDropdown" aria-hidden="true">
    <div class="mud-header">
        <img
            class="mud-avatar"
            src="{{ auth()->user()->avatar() }}"
            onerror="this.src='/assets/img/default.jpg'"
            alt=""
            width="40" height="40"
        >
        <div class="mud-info">
            <span class="mud-name">{{ auth()->user()->displayName() }}</span>
            <span class="mud-username">{{"@".auth()->user()->username }}</span>
        </div>
    </div>
    <div class="mud-list">
        <a href="{{ route('dashboard') }}" class="mud-item">
            <img src="{{ asset('assets/img/icons/menu-board.svg') }}" width="20" height="20" alt="" class="mud-icon">
            <span class="mud-label">پیشخوان</span>
        </a>
        <a href="{{ route('dashboard.user.profile', auth()->user()->username) }}" class="mud-item">
            <img src="{{ asset('assets/img/icons/profile-2user.svg') }}" width="20" height="20" alt="" class="mud-icon">
            <span class="mud-label">پروفایل من</span>
        </a>
        <a href="{{ route('dashboard.wallet') }}" class="mud-item">
            <img src="{{ asset('assets/img/icons/document-text.svg') }}" width="20" height="20" alt="" class="mud-icon">
            <span class="mud-label">کیف پول</span>
        </a>
        <a href="{{ route('dashboard.competitions.plays') }}" class="mud-item">
            <img src="{{ asset('assets/img/icons/ticket-expired.svg') }}" width="20" height="20" alt="" class="mud-icon">
            <span class="mud-label">برنامه مسابقات من</span>
        </a>
        <a href="{{ route('dashboard.tickets') }}" class="mud-item">
            <img src="{{ asset('assets/img/icons/user-voice.svg') }}" width="20" height="20" alt="" class="mud-icon">
            <span class="mud-label">پشتیبانی</span>
        </a>
        <a href="{{ route('dashboard.settings') }}" class="mud-item">
            <img src="{{ asset('assets/img/icons/setting-2.svg') }}" width="20" height="20" alt="" class="mud-icon">
            <span class="mud-label">تنظیمات حساب کاربری</span>
        </a>
        <button type="button" class="mud-item" id="mudNotifBtn" style="background:none; border:none; width:100%; cursor:pointer;">
            <svg class="mud-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
            <span class="mud-label">اعلان‌ها</span>
            <span class="notif-tab-badge notif-badge-val {{ ($unreadNotificationCount ?? 0) > 0 ? '' : 'd-none' }}">{{ ($unreadNotificationCount ?? 0) > 99 ? '+99' : ($unreadNotificationCount ?? 0) }}</span>
        </button>
        <div class="mud-divider"></div>
        <a href="{{ route('dashboard.logout') }}" class="mud-item mud-logout">
            <svg class="mud-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
            <span class="mud-label">خروج از حساب</span>
        </a>
    </div>
</div>

<div class="invite-popup" id="invitePopup" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="invitePopupHeading">
    <div class="invite-popup__backdrop" data-invite-popup-close></div>
    <div class="invite-popup__panel">
        <button type="button" class="invite-popup__close" data-invite-popup-close aria-label="بستن"></button>
        <h3 class="invite-popup__heading" id="invitePopupHeading">دعوت به مسابقه</h3>
        <div class="invite-popup__inviter">
            <img class="invite-popup__avatar" id="invitePopupAvatar" src="" alt="" onerror="this.onerror=null;this.src='{{ asset('assets/img/default.jpg') }}'">
            <p class="invite-popup__inviter-text"><a class="invite-popup__inviter-name" id="invitePopupName" href="#"></a> <span id="invitePopupText">شما را به مسابقه زیر دعوت کرده است</span></p>
        </div>
        <div class="invite-popup__card">
            <img class="invite-popup__thumb" id="invitePopupThumb" src="" alt="">
            <div class="invite-popup__info">
                <span class="invite-popup__game" id="invitePopupGame"></span>
                <span class="invite-popup__title" id="invitePopupTitle"></span>
            </div>
        </div>
        <div class="invite-popup__permissions d-none" id="invitePopupPermissions">
            <span class="invite-popup__permissions-label">دسترسی‌ها</span>
            <ul class="invite-popup__chips"></ul>
        </div>
        <a class="invite-popup__link" id="invitePopupLink" href="#">مشاهده جزئیات مسابقه</a>
        <div class="invite-popup__actions">
            <button type="button" class="invite-popup__btn" data-confirm="1">تایید</button>
            <button type="button" class="invite-popup__btn" data-confirm="0">رد</button>
        </div>
    </div>
</div>

<div class="mobile-notification-drawer" id="mobileNotifDrawer" aria-hidden="true">
    <div class="mnd-backdrop" id="mndBackdrop"></div>
    <div class="mnd-panel">
        <div class="mnd-header">
            <a href="{{ route('home') }}" class="mnd-logo-link" aria-label="آتوریت">
                <img
                    class="mobile-theme-asset mhb-logo"
                    src="{{ asset('assets/img/logo-dark.svg') }}"
                    data-src-dark="{{ asset('assets/img/logo-dark.svg') }}"
                    data-src-light="{{ asset('assets/img/logo-light.svg') }}"
                    alt="آتوریت"
                    width="73" height="26"
                >
            </a>
            <button class="mnd-close-btn" id="mndCloseBtn" type="button" aria-label="بستن">
                <img src="{{ asset('assets/img/icons/close-lg.svg') }}" width="20" height="20" alt="">
            </button>
        </div>
        <div class="mnd-body">
            <div class="notif-menu-switch" role="tablist">
                <button type="button" class="notif-switch-btn" data-notif-tab="announcements" role="tab" aria-selected="false">
                    <span>اطلاعیه‌ها</span>
                </button>
                <button type="button" class="notif-switch-btn active" data-notif-tab="personal" role="tab" aria-selected="true">
                    <span>اعلان‌های من</span>
                    <span class="notif-tab-badge {{ ($unreadNotificationCount ?? 0) > 0 ? '' : 'd-none' }}">{{ ($unreadNotificationCount ?? 0) > 99 ? '+99' : ($unreadNotificationCount ?? 0) }}</span>
                </button>
            </div>
            <ul class="notif-menu-list" id="mobileNotifList">
                <li class="notif-menu-loading">در حال بارگذاری...</li>
            </ul>
        </div>
        <div class="mnd-footer">
            <a href="{{ route('dashboard.notifications') }}" class="notif-footer-btn notif-footer-btn-all">مشاهده همه اعلان‌ها</a>
            <button type="button" class="notif-footer-btn notif-footer-btn-read" id="mobileReadAllBtn">همه خوانده شود</button>
        </div>
    </div>
</div>
@endauth

<div class="mobile-sidebar d-none" id="mobileSidebar" aria-label="منوی سایت" aria-hidden="true" style="visibility: hidden;">

    <div class="sidebar-header">

        <button class="sidebar-close-btn" id="closeMenuBtn" type="button" aria-label="بستن منو">
            <img src="{{ asset('assets/img/icons/close-lg.svg') }}" width="24" height="24" alt="">
        </button>
        <div class="sidebar-header-logo">
            <a href="{{ route('home') }}">
                <img class="mobile-theme-asset" src="{{ asset('assets/img/logo-dark.svg') }}" data-src-dark="{{ asset('assets/img/logo-dark.svg') }}" data-src-light="{{ asset('assets/img/logo-light.svg') }}" alt="آتوریت" width="83" height="30">
            </a>
        </div>
        @auth
            {{-- Auth: username + caret (RTL right side) --}}
            <button type="button" class="sidebar-header-username-group" id="sidebarUsernameToggle" aria-label="{{ auth()->user()->displayName() }}" aria-expanded="false" aria-controls="sidebarProfileSubmenu">
                <span class="sidebar-username">{{ auth()->user()->displayName() }}</span>
                <img class="sidebar-username-caret" src="{{ asset('assets/img/icons/arrow-caret-down.svg') }}" width="20" height="20" alt="">
            </button>
        @else
            {{-- Guest: user-circle icon (RTL right side) --}}
            <a href="{{ route('login') }}" class="sidebar-header-user mhb-user-btn" aria-label="ورود">
                <img class="mobile-theme-asset" src="{{ asset('assets/img/icons/user-circle-dark.svg') }}" data-src-dark="{{ asset('assets/img/icons/user-circle-dark.svg') }}" data-src-light="{{ asset('assets/img/icons/user-circle-light.svg') }}" alt="" width="16" height="16">
            </a>
        @endauth

    </div>

    <div class="sidebar-body">
        <div class="sidebar-nav-section">
            <form class="sidebar-search header-search-form" action="/search" method="get">
                <input type="text" name="s" placeholder="جستجوی تورنمنت، بازی یا بازیکن...">
                <button type="submit" class="sidebar-search-icon-btn" aria-label="جستجو">
                    <img class="sidebar-search-icon" src="{{ asset('assets/img/icons/search.svg') }}" width="20" height="20" alt="">
                </button>
            </form>

            <div class="sidebar-cta-strip">
                <a href="{{ auth()->check() ? route('dashboard.competitions.create') : route('login', ['redirect' => route('dashboard.competitions.create')]) }}" class="btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" style="flex-shrink:0"><path d="M12 5v14M5 12h14"/></svg>
                    ایجاد تورنمنت
                </a>
            </div>

            <nav class="sidebar-nav" aria-label="ناوبری سایت">
                <div class="legacy-mobile-public-links">@include('frontend.layouts.public-nav-links')</div>
                @auth
                <button type="button" class="sidebar-nav-item sidebar-nav-item--icon" id="sidebarNotifBtn" style="background:none; border:none; width:100%; cursor:pointer; text-align:right;">
                    <span class="sidebar-nav-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                    </span>
                    <span class="sidebar-nav-label">اعلان‌ها</span>
                    <span class="notif-tab-badge notif-badge-val {{ ($unreadNotificationCount ?? 0) > 0 ? '' : 'd-none' }}">{{ ($unreadNotificationCount ?? 0) > 99 ? '+99' : ($unreadNotificationCount ?? 0) }}</span>
                </button>

                {{-- Auth profile accordion --}}
                {{-- RTL: icon first = right, label second = left, caret last = leftmost --}}
                <div class="sidebar-profile-item" id="sidebarProfileItem">
                    <button class="sidebar-nav-item sidebar-profile-toggle" id="sidebarProfileToggle" type="button">
                        <span class="sidebar-nav-icon">
                            <img src="{{ asset('assets/img/icons/user.svg') }}" width="20" height="20" alt="" aria-hidden="true">
                        </span>
                        <span class="sidebar-nav-label">پروفایل من</span>
                        <span class="sidebar-profile-caret">
                            <img src="{{ asset('assets/img/icons/arrow-caret-down.svg') }}" width="20" height="20" alt="" aria-hidden="true">
                        </span>
                    </button>
                    <div class="sidebar-submenu" id="sidebarProfileSubmenu" aria-hidden="true">
                        <div class="sidebar-submenu-inner">
                            <div class="sidebar-submenu-connector" aria-hidden="true">
                                <img src="{{ asset('assets/img/icons/union.svg') }}" alt="">
                            </div>
                            <div class="sidebar-submenu-items">
                                <a href="{{ route('dashboard.awards') }}" class="sidebar-submenu-item">جوایز من</a>
                                <a href="{{ route('dashboard.matches') }}" class="sidebar-submenu-item">برنامه بازی های من</a>
                                <a href="{{ route('dashboard.blogs.followings') }}" class="sidebar-submenu-item">پست های ذخیره شده</a>
                                <a href="{{ route('dashboard.followings') }}" class="sidebar-submenu-item">دوستان من</a>
                                <a href="{{ route('dashboard.block.list') }}" class="sidebar-submenu-item">بلاک لیست</a>
                            </div>
                        </div>
                    </div>
                </div>

                <a href="{{ route('dashboard.WalletTransactions') }}" class="sidebar-nav-item sidebar-nav-item--icon">
                    <span class="sidebar-nav-icon"><img src="{{ asset('assets/img/icons/document-text.svg') }}" width="20" height="20" alt="" aria-hidden="true"></span>
                    <span class="sidebar-nav-label">سوابق مالی</span>
                </a>
                <a href="{{ route('dashboard.competitionCoupon.list') }}" class="sidebar-nav-item sidebar-nav-item--icon">
                    <span class="sidebar-nav-icon"><img src="{{ asset('assets/img/icons/ticket-expired.svg') }}" width="20" height="20" alt="" aria-hidden="true"></span>
                    <span class="sidebar-nav-label">کد تخفیف برای شرکت کنندگان</span>
                </a>
                <a href="{{ route('dashboard.banUsers') }}" class="sidebar-nav-item sidebar-nav-item--icon">
                    <span class="sidebar-nav-icon"><img src="{{ asset('assets/img/icons/heart-remove.svg') }}" width="20" height="20" alt="" aria-hidden="true"></span>
                    <span class="sidebar-nav-label">لیست محروم ها</span>
                </a>
                <a href="{{ route('dashboard.complaints') }}" class="sidebar-nav-item sidebar-nav-item--icon">
                    <span class="sidebar-nav-icon"><img src="{{ asset('assets/img/icons/user-voice.svg') }}" width="20" height="20" alt="" aria-hidden="true"></span>
                    <span class="sidebar-nav-label">اعتراضات</span>
                </a>
                <a href="{{ route('dashboard.settings') }}" class="sidebar-nav-item sidebar-nav-item--icon">
                    <span class="sidebar-nav-icon"><img src="{{ asset('assets/img/icons/setting-2.svg') }}" width="20" height="20" alt="" aria-hidden="true"></span>
                    <span class="sidebar-nav-label">تنظیمات حساب کاربری</span>
                </a>
                <div class="sidebar-nav-divider"></div>
                @endauth

                @guest
                    <a href="{{ route('login') }}" class="sidebar-nav-item" id="sidebarLoginLink">ورود/عضویت</a>
                @endguest

                <a href="{{ route('faq') }}" class="sidebar-nav-item">راهنمای مسابقات</a>
                <a href="{{ route('moderators') }}" class="sidebar-nav-item">مجریان مسابقات</a>
                <a href="{{ route('blog') }}" class="sidebar-nav-item">بلاگ</a>
                <div class="sidebar-nav-divider"></div>
                <a href="{{ route('dashboard.complaints') }}" class="sidebar-nav-item">پشتیبانی و مشاوره</a>
                <a href="{{ route('pages', 'privacy') }}" class="sidebar-nav-item">حریم خصوصی</a>
                <a href="{{ route('tariffs') }}" class="sidebar-nav-item">تعرفه ها</a>
                <a href="{{ route('about') }}" class="sidebar-nav-item">درباره ما</a>
                <a href="{{ route('contact') }}" class="sidebar-nav-item">تماس با ما</a>
                @auth
                    <div class="sidebar-nav-divider"></div>
                    <a href="{{ route('dashboard.logout') }}" class="sidebar-nav-item" id="sidebarLogoutLink">خروج از حساب</a>
                @endauth
            </nav>
        </div>

        <div class="sidebar-footer">
            <div class="theme-segmented-control" id="mobileThemeToggle">
                <button data-theme-val="dark" class="active">
                    شب
                    <img src="{{ asset('assets/img/icons/moon.svg') }}" width="17" height="17" alt="">
                </button>
                <button data-theme-val="auto">
                    خودکار
                    <img src="{{ asset('assets/img/icons/leaf.svg') }}" width="17" height="17" alt="">
                </button>
                <button data-theme-val="light">
                    روز
                    <img src="{{ asset('assets/img/icons/sun.svg') }}" width="17" height="17" alt="">
                </button>
            </div>
            <div class="contact-number">
                <img src="{{ asset('assets/img/icons/call.svg') }}" width="20" height="20" alt="">
                <span class="contact-num-dim">021</span>
                <span>67618000</span>
            </div>
        </div>
    </div>
</div>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Mobile floating bottom bar: guest (server-rendered, only for unauthenticated) -->
@guest
<nav class="glass-cta-bottom guest">
    <!-- In RTL: first child = right side ("پیوستن به مسابقات"), second = left side ("ایجاد تورنمنت") -->

    <a href="{{ route('login', ['redirect' => route('dashboard.competitions.create')]) }}" class="gcb-item">
        <img src="{{ asset('assets/img/icons/trophy.png') }}" width="16" height="16" alt="" aria-hidden="true">
        ایجاد تورنمنت

    </a>
    <div class="gcb-divider" aria-hidden="true"></div>
    <a href="{{ route('competitions') }}" class="gcb-item">
        <img src="{{ asset('assets/img/icons/chequered-flag.png') }}" width="16" height="16" alt="" aria-hidden="true">
        پیوستن به مسابقات

    </a>
</nav>
@endguest

<!-- Mobile floating bottom bar: authenticated (server-rendered, only for authenticated) -->
@auth
<nav class="glass-cta-bottom authenticated">
    {{-- RTL: first child = right side. پیشخوان (home) rightmost. --}}
    <a href="{{ route('dashboard') }}"
       class="glass-cta-item {{ request()->routeIs('dashboard*') ? 'active' : '' }}">
        <span class="gcta-icon-wrap">
            <img src="{{ asset('assets/img/icons/home-2.svg') }}" class="gcta-icon" width="16" height="16" alt="" aria-hidden="true">
        </span>
        <span class="gcta-label">پیشخوان</span>
    </a>
    <a href="{{ route('competitions') }}"
       class="glass-cta-item {{ request()->routeIs('competitions*') ? 'active' : '' }}">
        <span class="gcta-icon-wrap">
            <img src="{{ asset('assets/img/icons/chequered-flag.png') }}" class="gcta-icon" width="16" height="16" alt="" aria-hidden="true">
        </span>
        <span class="gcta-label">مسابقات</span>
    </a>
    <a href="{{ route('dashboard.competitions.create') }}" class="glass-cta-create" aria-label="ایجاد تورنمنت">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
    </a>
    <a href="{{ route('chats') }}"
       class="glass-cta-item {{ request()->routeIs('chats*') ? 'active' : '' }}">
        <span class="gcta-icon-wrap">
            <img src="{{ asset('assets/img/icons/messages.svg') }}" class="gcta-icon" width="16" height="16" alt="" aria-hidden="true">
        </span>
        <span class="gcta-label">پیام ها <span data-chat-unread hidden aria-live="polite"></span></span>
    </a>
    <a href="{{ route('dashboard.user.profile', auth()->user()->username) }}"
       class="glass-cta-item {{ request()->routeIs('dashboard.user.profile') ? 'active' : '' }}">
        <span class="gcta-icon-wrap">
            <img src="{{ asset('assets/img/icons/user-linear.svg') }}" class="gcta-icon" width="16" height="16" alt="" aria-hidden="true">
        </span>
        <span class="gcta-label">پروفایل من</span>
    </a>
</nav>
@endauth

@include('frontend.layouts.stylesheet', ['stylesheet' => 'header-overrides'])

@php
    $headerConfig = ['authenticated' => auth()->check()];
    if ($headerConfig['authenticated']) {
        $headerConfig += [
            'csrf' => csrf_token(),
            'userId' => (string) auth()->id(),
            'webPush' => [
                'key' => config('services.webpush.public_key'),
                'csrf' => csrf_token(),
                'subscribeUrl' => route('dashboard.push.subscribe', [], false),
            ],
            'routes' => [
            'dashboard.notifications.menu' => route('dashboard.notifications.menu'),
            'dashboard.notifications.adminInviteResponse' => route('dashboard.notifications.adminInviteResponse'),
            'dashboard.notifications.inviteResponse' => route('dashboard.notifications.inviteResponse'),
            'dashboard.matches.respond' => route('dashboard.matches.respond'),
            'dashboard.notifications.followRequestResponse' => route('dashboard.notifications.followRequestResponse'),
            'dashboard.notifications.mark' => route('dashboard.notifications.mark'),
            'dashboard.notifications.readAll' => route('dashboard.notifications.readAll'),
        ],
            'assets' => [
            'assets/img/empty-state-light.svg' => asset('assets/img/empty-state-light.svg'),
            'assets/img/empty-state-dark.svg' => asset('assets/img/empty-state-dark.svg'),
            'assets/img/default.jpg' => asset('assets/img/default.jpg'),
        ],
        ];
    }
@endphp
<script type="application/json" id="atorit-header-config">@json($headerConfig)</script>
@include('frontend.layouts.script-asset', ['scriptAsset' => 'header-behavior'])

@auth
<script src="{{ asset('assets/js/web-push.js') }}?v={{ md5_file(public_path('assets/js/web-push.js')) }}" defer></script>
<script src="{{ asset('assets/js/chat-alerts.js') }}?v={{ md5_file(public_path('assets/js/chat-alerts.js')) }}" defer></script>
@endauth
