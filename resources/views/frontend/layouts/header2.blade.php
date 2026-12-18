<header class="navbar">
<div class="navbar-inner container container--1500" style="flex-wrap: nowrap">
    <div class="mobile-header-bar d-xl-none" aria-label="Mobile header">
        @auth
        @php
            $unreadNotificationCount = auth()->user()->unreadNotifications()->whereIn('type', config('app.dashboard.notificationTypes', []))->count();
        @endphp
        {{-- Auth RTL: first child = right side visually --}}
        {{-- RIGHT: brand (logo rightmost, hamburger left of logo) --}}
        <div class="mhb-brand-group">
            <button class="mhb-hamburger" id="openMenuBtn" type="button" aria-label="باز کردن منو">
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
                <img src="{{ asset('assets/img/icons/message-edit.svg') }}" width="16" height="16" alt="" aria-hidden="true">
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
            <button class="mhb-hamburger" id="openMenuBtn" type="button" aria-label="باز کردن منو">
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

<div class="mobile-sidebar d-none" id="mobileSidebar" style="visibility: hidden;">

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

            <nav class="sidebar-nav">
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
        <span class="gcta-label">پیام ها</span>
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

<style>
    /* =============================================
       DESKTOP NAVBAR — Figma-precise overrides
       ============================================= */

    /* Container: py-20px px-100px as in Figma */
    @media (min-width: 1201px) {
        .navbar-inner {
            padding: 20px 100px !important;
        }
        /* Dashboard pages: header has no left/right padding */
        body.dashboard-page .navbar-inner {
            padding-right: 0 !important;
            padding-left: 0 !important;
        }
        .nav-right,
        .nav-left {
            gap: 12px !important;
            margin: 0 !important;
        }
        /* Nav link: 14px Regular 325, lh 20px */
        .nav-link {
            font-size: 14px !important;
            font-weight: 325 !important;
            line-height: 20px !important;
            color: var(--text-primary);
            white-space: nowrap;
        }
        /* Search box: h-44px, glass — matched to design token */
        .search-box {
            height: 44px !important;
            border-radius: 8px !important;
            background: var(--glass-bg) !important;
            backdrop-filter: blur(4px) !important;
            -webkit-backdrop-filter: blur(4px) !important;
            border: 1px solid var(--glass-border) !important;
            padding: 0 !important;
            display: flex !important;
            align-items: center !important;
            position: relative !important;
        }
        .search-box input {
            background: transparent !important;
            border: none !important;
            color: var(--text-primary);
            padding: 8px 44px 8px 8px !important;
            border-radius: 8px !important;
            width: 340px !important;
            outline: none;
            font-size: 16px !important;
            font-weight: 325 !important;
            line-height: 24px !important;
            font-family: 'Yekan Bakh FaNum VF', sans-serif;
            height: 100%;
            box-sizing: border-box;
        }
        .search-box input::placeholder {
            color: #717680 !important;
            font-size: 16px;
            font-weight: 325;
            line-height: 24px;
        }
        .search-icon-btn {
            position: absolute !important;
            right: 0 !important;
            top: 0 !important;
            height: 100% !important;
            width: 44px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            background: transparent !important;
            border: none !important;
            cursor: pointer !important;
            padding: 0 !important;
        }
        .search-icon {
            width: 20px !important;
            height: 20px !important;
            flex-shrink: 0;
            color: #717680;
            pointer-events: none;
        }

        /* btn-primary (Create tournament): h-32px, 12px SemiBold 450, gap-4px */
        .btn-primary {
            height: 32px !important;
            padding: 0 8px 0 12px !important;
            border-radius: 8px !important;
            background: linear-gradient(180deg, #F10039 0%, #8B0021 100%) !important;
            box-shadow: 0px 1px 1px 0px rgba(0,0,0,0.16),
                        0px 0px 1px 0px #b7b7b7,
                        0px 4px 12px 0px rgba(116,116,116,0.24) !important;
            color: #fff !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            line-height: 18px !important;
            white-space: nowrap;
            text-decoration: none;
            font-family: 'Yekan Bakh FaNum VF', sans-serif;
        }
        .btn-primary svg {
            flex-shrink: 0;
            width: 16px;
            height: 16px;
        }

        /* btn-glass (Login/register): glass from design tokens */
        .btn-glass {
            height: 32px !important;
            padding: 0 8px 0 12px !important;
            border-radius: 8px !important;
            background: var(--glass-bg) !important;
            backdrop-filter: blur(4px) !important;
            -webkit-backdrop-filter: blur(4px) !important;
            border: 1px solid var(--glass-border) !important;
            color: var(--text-primary) !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 4px !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            line-height: 18px !important;
            white-space: nowrap;
            text-decoration: none;
            font-family: 'Yekan Bakh FaNum VF', sans-serif;
        }
        .btn-glass svg {
            flex-shrink: 0;
            width: 16px;
            height: 16px;
        }

        /* Notification bell / theme-toggle: glass bg from design tokens */
        .btn-notif, #desktopThemeToggle {
            height: 32px !important;
            border-radius: 8px !important;
            background: var(--glass-bg) !important;
            backdrop-filter: blur(4px) !important;
            -webkit-backdrop-filter: blur(4px) !important;
            border: 1px solid var(--glass-border) !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            color: var(--text-primary);
            text-decoration: none;
            flex-shrink: 0;
            position: relative !important;
        }
        .btn-notif {
            width: 32px !important;
        }
        .btn-notif svg {
            width: 20px;
            height: 20px;
        }
        .btn-notif-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            min-width: 16px;
            height: 16px;
            padding: 0 4px;
            border-radius: 8px;
            background: #F10039;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            line-height: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 5px rgba(241, 0, 57, 0.4);
            pointer-events: none;
            font-family: 'Yekan Bakh FaNum VF', sans-serif;
            z-index: 2;
        }

        /* User profile dropdown trigger: match glass button shape */
        .user-profile-dropdown {
            height: 32px !important;
            padding: 0 10px !important;
            border-radius: 8px !important;
            background: var(--glass-bg) !important;
            border: none !important;
            gap: 6px !important;
        }
        .user-avatar {
            width: 22px !important;
            height: 22px !important;
        }
        .user-name {
            font-size: 12px !important;
            font-weight: 500 !important;
            line-height: 18px !important;
            color: var(--text-primary) !important;
        }
        .chevron-icon {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
        }

        /* Theme toggle wrapper width */
        .theme-toggle-wrapper {
            width: 80px !important;
        }
        .theme-btn svg {
            width: 17px !important;
            height: 17px !important;
        }

        .mobile-header-bar {
            display: none !important;
        }

        /* Light mode: frosted glass with visible border */
        body.light-mode .search-box,
        body.light-mode .btn-glass,
        body.light-mode .btn-notif,
        body.light-mode #desktopThemeToggle {
            backdrop-filter: blur(20px) saturate(200%) !important;
            -webkit-backdrop-filter: blur(20px) saturate(200%) !important;
            border: 1px solid var(--glass-border) !important;
        }
        body.light-mode .btn-primary,
        body.light-mode .btn-glass,
        body.light-mode .btn-notif,
        body.light-mode #desktopThemeToggle,
        body.light-mode .user-profile-dropdown,
        body.light-mode .search-box {
            box-shadow: none !important;
        }

    }

    /* =============================================
       MOBILE STYLES
       ============================================= */
    @media (max-width: 1200px) {
        .navbar {
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
        }
        body.light-mode .navbar {
            /*border-bottom-color: #f0f0f0;*/
        }
        .navbar-inner {
            padding: 0;
            justify-content: center;
        }
        .nav-right,
        .nav-left {
            display: none !important;
        }

        /* Mobile header bar — Figma pixel-perfect */
        .mobile-header-bar {
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            padding: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            direction: rtl;
            /*background: rgba(10, 11, 13, 0.1);*/
            /*backdrop-filter: blur(6px);*/
            /*-webkit-backdrop-filter: blur(6px);*/
        }
        body.light-mode .mobile-header-bar {
            background: rgba(245, 245, 245, 0.03);
        }

        /* Right group (RTL start): Logo + Hamburger */
        .mhb-brand-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .mhb-logo-link {
            display: inline-flex;
            align-items: center;
        }
        .mhb-logo {
            height: 26px;
            width: auto;
            display: block;
        }
        .mhb-hamburger {
            background: transparent;
            border: none;
            padding: 0;
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }
        .mhb-hamburger img {
            width: 24px;
            height: 24px;
            display: block;
        }

        /* Left group (RTL end): User circle button */
        .mhb-user-group {
            display: flex;
            align-items: center;
            flex-shrink: 0;
        }
        .mhb-user-btn {
            background: rgba(244, 244, 244, 0.1);
            border-radius: 8px;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            flex-shrink: 0;
        }
        body.light-mode .mhb-user-btn {
            background: rgba(65, 70, 81, 0.1);
        }
        .mhb-user-btn img {
            width: 16px;
            height: 16px;
            display: block;
        }
        .mhb-search-icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            text-decoration: none;
            flex-shrink: 0;
            color: rgba(255,255,255,0.7);
        }
        body.light-mode .mhb-search-icon-btn {
            color: rgba(65,70,81,0.8);
        }
        .mhb-notif-btn {
            position: relative;
            background: rgba(244, 244, 244, 0.1);
            border: none;
            border-radius: 8px;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: rgba(255, 255, 255, 0.85);
            cursor: pointer;
            flex-shrink: 0;
            padding: 0;
        }
        body.light-mode .mhb-notif-btn {
            background: rgba(65, 70, 81, 0.1);
            color: rgba(65, 70, 81, 0.9);
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const openMenuBtn = document.getElementById('openMenuBtn');
        const closeMenuBtn = document.getElementById('closeMenuBtn');
        const mobileSidebar = document.getElementById('mobileSidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const body = document.body;

        // --- Mobile Menu Toggle ---
        function toggleMenu(show) {
            if (show) {
                if (mobileSidebar) mobileSidebar.style.visibility = 'visible';
                mobileSidebar?.classList.remove('d-none');
                setTimeout(() => {
                    mobileSidebar?.classList.add('open');
                    sidebarOverlay?.classList.add('open');
                }, 10);
                document.body.style.overflow = 'hidden';
            } else {
                mobileSidebar?.classList.remove('open');
                sidebarOverlay?.classList.remove('open');
                setTimeout(() => {
                    mobileSidebar?.classList.add('d-none');
                    if (mobileSidebar) mobileSidebar.style.visibility = 'hidden';
                }, 300);
                document.body.style.overflow = '';
            }
        }

        if (openMenuBtn) openMenuBtn.addEventListener('click', () => toggleMenu(true));
        if (closeMenuBtn) closeMenuBtn.addEventListener('click', () => toggleMenu(false));
        if (sidebarOverlay) sidebarOverlay.addEventListener('click', () => toggleMenu(false));

        // --- Pillar Render Engine Logic ---
        const pillarsContainer = document.getElementById('pillars-container');
        const pillarCount = 18;

        function updatePillars(isDarkMode) {
            if (!pillarsContainer) return;

            pillarsContainer.innerHTML = '';
            for (let i = 0; i < pillarCount; i++) {
                const pillar = document.createElement('div');
                pillar.className = 'pillar';

                if (isDarkMode) {
                    pillar.style.background = 'linear-gradient(268.66deg, rgba(22, 22, 24, 0.4) 1.07%, rgba(0, 0, 0, 0.4) 17.36%, rgba(26, 26, 29, 0.004) 98.79%)';
                } else {
                    pillar.style.background = 'linear-gradient(268.66deg, rgba(234, 234, 237, 0.2) 1.07%, rgba(255, 255, 255, 0.2) 17.36%, rgba(253, 253, 253, 0.002) 98.79%)';
                }
                pillarsContainer.appendChild(pillar);
            }
        }

        // --- Theme Control ---
        const desktopThemeBtns = document.querySelectorAll('#desktopThemeToggle .theme-btn');
        const mobileThemeBtns = document.querySelectorAll('#mobileThemeToggle button');

        function setTheme(theme) {
            const isDarkMode = theme !== 'light';

            if (isDarkMode) {
                body.classList.remove('light-mode');
            } else {
                body.classList.add('light-mode');
            }

            localStorage.setItem('site_theme', isDarkMode ? 'dark' : 'light');
            document.dispatchEvent(new CustomEvent('themeChanged', { detail: isDarkMode ? 'dark' : 'light' }));

            desktopThemeBtns.forEach(btn => {
                btn.classList.remove('active');
                if (btn.classList.contains(theme)) btn.classList.add('active');
            });

            mobileThemeBtns.forEach(btn => {
                btn.classList.remove('active');
                if (btn.dataset.themeVal === theme || (theme === 'dark' && btn.dataset.themeVal === 'auto')) {
                    btn.classList.add('active');
                }
            });

            document.querySelectorAll('.mobile-theme-asset').forEach(img => {
                const src = isDarkMode ? img.dataset.srcDark : img.dataset.srcLight;
                if (src) img.src = src;
            });

            updatePillars(isDarkMode);
        }

        desktopThemeBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                const theme = e.currentTarget.classList.contains('light') ? 'light' : 'dark';
                setTheme(theme);
            });
        });

        mobileThemeBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                const themeVal = e.currentTarget.dataset.themeVal;
                const targetTheme = themeVal === 'light' ? 'light' : 'dark';
                setTheme(targetTheme);
            });
        });

        // --- Guest / Authenticated State ---
        function setAuthState(isAuthenticated) {
            body.classList.toggle('authenticated-mode', isAuthenticated);
            body.classList.toggle('guest-mode', !isAuthenticated);
        }

        const loginTriggers = [
            document.getElementById('desktopLoginBtn'),
            document.getElementById('joinTournamentBtn'),
            document.getElementById('createTournamentBtn')
        ];

        loginTriggers.forEach(el => {
            if (!el) return;
            el.addEventListener('click', (e) => {
                e.preventDefault();
                setAuthState(true);
                toggleMenu(false);
            });
        });

        const logoutLink = document.getElementById('sidebarLogoutLink');
        if (logoutLink) {
            logoutLink.addEventListener('click', (e) => {
                e.preventDefault();
                setAuthState(false);
                toggleMenu(false);
            });
        }

        // --- Dropdowns & Submenus ---
        const desktopUserDropdown = document.getElementById('desktopUserDropdown');
        if (desktopUserDropdown) {
            desktopUserDropdown.addEventListener('click', (e) => {
                e.stopPropagation();
                if (typeof closeDesktopNotif === 'function') closeDesktopNotif();
                desktopUserDropdown.classList.toggle('open');
            });
            document.addEventListener('click', (e) => {
                if (desktopUserDropdown.classList.contains('open') &&
                    !desktopUserDropdown.contains(e.target)) {
                    desktopUserDropdown.classList.remove('open');
                }
            });
        }

        // --- Mobile avatar dropdown ---
        const mobileAvatarBtn = document.getElementById('mobileAvatarBtn');
        const mobileUserDropdown = document.getElementById('mobileUserDropdown');
        const usernameToggle = document.getElementById('sidebarUsernameToggle');

        const mobileDropdownTriggers = [mobileAvatarBtn, usernameToggle].filter(Boolean);

        function openMobileDropdown() {
            if (!mobileUserDropdown) return;
            mobileUserDropdown.classList.add('open');
            mobileUserDropdown.setAttribute('aria-hidden', 'false');
            mobileDropdownTriggers.forEach(el => el.setAttribute('aria-expanded', 'true'));
        }

        function closeMobileDropdown() {
            if (!mobileUserDropdown) return;
            mobileUserDropdown.classList.remove('open');
            mobileUserDropdown.setAttribute('aria-hidden', 'true');
            mobileDropdownTriggers.forEach(el => el.setAttribute('aria-expanded', 'false'));
        }

        mobileDropdownTriggers.forEach(trigger => {
            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                mobileUserDropdown.classList.contains('open') ? closeMobileDropdown() : openMobileDropdown();
            });
        });

        if (mobileUserDropdown) {
            // Close when clicking outside
            document.addEventListener('click', (e) => {
                if (!mobileUserDropdown.contains(e.target) && !mobileDropdownTriggers.includes(e.target)) {
                    closeMobileDropdown();
                }
            });

            // Close when sidebar opens
            if (openMenuBtn) openMenuBtn.addEventListener('click', closeMobileDropdown);
        }

        // Profile accordion in auth sidebar
        const profileToggle = document.getElementById('sidebarProfileToggle');
        const profileItem = document.getElementById('sidebarProfileItem');
        const profileSubmenu = document.getElementById('sidebarProfileSubmenu');

        if (profileToggle) {
            profileToggle.addEventListener('click', () => {
                if (!profileItem) return;
                const isOpen = profileItem.classList.toggle('open');
                if (profileSubmenu) profileSubmenu.setAttribute('aria-hidden', String(!isOpen));
            });
        }

        // --- Notification Popover & Drawer ---
        @auth
        const csrfToken = '{{ csrf_token() }}';
        const desktopNotifDropdown = document.getElementById('desktopNotifDropdown');
        const desktopNotifBtn = document.getElementById('desktopNotifBtn');
        const desktopNotifPanel = document.getElementById('desktopNotifPanel');
        const desktopNotifList = document.getElementById('desktopNotifList');
        const desktopReadAllBtn = document.getElementById('desktopReadAllBtn');

        const mobileNotifDrawer = document.getElementById('mobileNotifDrawer');
        const mobileNotifBtn = document.getElementById('mobileNotifBtn');
        const mudNotifBtn = document.getElementById('mudNotifBtn');
        const sidebarNotifBtn = document.getElementById('sidebarNotifBtn');
        const mndCloseBtn = document.getElementById('mndCloseBtn');
        const mndBackdrop = document.getElementById('mndBackdrop');
        const mobileNotifList = document.getElementById('mobileNotifList');
        const mobileReadAllBtn = document.getElementById('mobileReadAllBtn');

        let notificationsData = { personal: [], announcements: [] };
        let notifActiveTab = 'personal';
        let notifIsFetching = false;
        let notifHasFetched = false;
        let notifRefreshPending = false;
        let notifRefreshTimer = null;
        let notifInboxSubscribed = false;
        let notifInitialInviteCheck = true;

        function escapeNotifHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatNotifRichText(str) {
            if (!str) return '';

            const template = document.createElement('template');
            template.innerHTML = String(str);

            function serializeNode(node) {
                if (node.nodeType === Node.TEXT_NODE) {
                    return escapeNotifHtml(node.textContent);
                }

                if (node.nodeType !== Node.ELEMENT_NODE) return '';

                const content = Array.from(node.childNodes).map(serializeNode).join('');
                if (node.tagName !== 'A') return content;

                const rawHref = node.getAttribute('href') || '';
                let safeHref = '';
                try {
                    const parsedHref = new URL(rawHref, window.location.origin);
                    if (['http:', 'https:'].includes(parsedHref.protocol)) {
                        safeHref = parsedHref.href;
                    }
                } catch (e) {
                    safeHref = '';
                }

                if (!safeHref) return `<span class="notif-item-link">${content}</span>`;
                return `<a class="notif-item-link" href="${escapeNotifHtml(safeHref)}">${content}</a>`;
            }

            return Array.from(template.content.childNodes).map(serializeNode).join('');
        }

        function openDesktopNotif() {
            if (!desktopNotifDropdown) return;
            if (desktopUserDropdown) desktopUserDropdown.classList.remove('open');
            desktopNotifDropdown.classList.add('open');
            if (desktopNotifBtn) desktopNotifBtn.setAttribute('aria-expanded', 'true');
            if (desktopNotifPanel) desktopNotifPanel.setAttribute('aria-hidden', 'false');
            fetchNotifications();
        }

        function closeDesktopNotif() {
            if (!desktopNotifDropdown) return;
            desktopNotifDropdown.classList.remove('open');
            if (desktopNotifBtn) desktopNotifBtn.setAttribute('aria-expanded', 'false');
            if (desktopNotifPanel) desktopNotifPanel.setAttribute('aria-hidden', 'true');
        }

        function toggleDesktopNotif() {
            if (!desktopNotifDropdown) return;
            desktopNotifDropdown.classList.contains('open') ? closeDesktopNotif() : openDesktopNotif();
        }

        function openMobileNotifDrawer() {
            if (!mobileNotifDrawer) return;
            closeMobileDropdown();
            toggleMenu(false);
            mobileNotifDrawer.classList.add('open');
            mobileNotifDrawer.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            fetchNotifications();
        }

        function closeMobileNotifDrawer() {
            if (!mobileNotifDrawer) return;
            mobileNotifDrawer.classList.remove('open');
            mobileNotifDrawer.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        if (desktopNotifBtn) {
            desktopNotifBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                toggleDesktopNotif();
            });
        }

        if (desktopNotifPanel) {
            desktopNotifPanel.addEventListener('click', (e) => {
                e.stopPropagation();
            });
        }

        document.addEventListener('click', (e) => {
            if (desktopNotifDropdown && desktopNotifDropdown.classList.contains('open') && !desktopNotifDropdown.contains(e.target)) {
                closeDesktopNotif();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeDesktopNotif();
                closeMobileNotifDrawer();
            }
        });

        [mobileNotifBtn, mudNotifBtn, sidebarNotifBtn].forEach(btn => {
            if (btn) {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    openMobileNotifDrawer();
                });
            }
        });

        if (mndCloseBtn) mndCloseBtn.addEventListener('click', closeMobileNotifDrawer);
        if (mndBackdrop) mndBackdrop.addEventListener('click', closeMobileNotifDrawer);
        if (openMenuBtn) openMenuBtn.addEventListener('click', closeMobileNotifDrawer);

        // Switch tab controls
        document.querySelectorAll('[data-notif-tab]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const targetTab = btn.getAttribute('data-notif-tab');
                if (targetTab === notifActiveTab) return;
                notifActiveTab = targetTab;
                document.querySelectorAll('[data-notif-tab]').forEach(b => {
                    const isSelected = b.getAttribute('data-notif-tab') === notifActiveTab;
                    b.classList.toggle('active', isSelected);
                    b.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                });
                renderActiveNotifTab();
            });
        });

        function updateNotifBadges(totalUnread, unreadPersonal) {
            const total = typeof totalUnread === 'number' ? totalUnread : 0;
            const personal = typeof unreadPersonal === 'number' ? unreadPersonal : 0;

            const totalText = total > 99 ? '+99' : String(total);
            document.querySelectorAll('.btn-notif-badge.notif-badge-val, #mudNotifBtn .notif-tab-badge, #sidebarNotifBtn .notif-tab-badge').forEach(badge => {
                badge.textContent = totalText;
                badge.classList.toggle('d-none', total <= 0);
            });

            const personalText = personal > 99 ? '+99' : String(personal);
            document.querySelectorAll('.notif-switch-btn[data-notif-tab="personal"] .notif-tab-badge').forEach(badge => {
                badge.textContent = personalText;
                badge.classList.toggle('d-none', personal <= 0);
            });
        }

        function scheduleNotifRefresh() {
            // Coalesce bursts without postponing refresh indefinitely.
            if (notifRefreshTimer !== null) return;
            notifRefreshTimer = setTimeout(() => {
                notifRefreshTimer = null;
                fetchNotifications();
            }, 350);
        }

        function fetchNotifications() {
            if (notifIsFetching) {
                notifRefreshPending = true;
                return;
            }
            notifIsFetching = true;
            notifRefreshPending = false;

            if (!notifHasFetched) {
                const loadingHtml = '<li class="notif-menu-loading">در حال بارگذاری...</li>';
                if (desktopNotifList) desktopNotifList.innerHTML = loadingHtml;
                if (mobileNotifList) mobileNotifList.innerHTML = loadingHtml;
            }

            fetch('{{ route('dashboard.notifications.menu') }}', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => {
                if (!res.ok) throw new Error('Notification refresh failed');
                return res.json();
            })
            .then(data => {
                if (data && data.ok) {
                    notificationsData.personal = data.personal || [];
                    notificationsData.announcements = data.announcements || [];
                    notifHasFetched = true;
                    updateNotifBadges(data.unreadCount, data.unreadPersonalCount);
                    renderActiveNotifTab();
                    if (notifInitialInviteCheck) {
                        notifInitialInviteCheck = false;
                        showInitialPendingInvite(data);
                    }
                } else if (!notifHasFetched) {
                    showNotifError();
                }
            })
            .catch(() => {
                if (!notifHasFetched) showNotifError();
            })
            .finally(() => {
                notifIsFetching = false;
                if (notifRefreshPending) scheduleNotifRefresh();
            });
        }

        function showNotifError() {
            const errHtml = '<li class="notif-menu-empty"><span class="notif-empty-text">خطا در بارگذاری اعلان‌ها</span></li>';
            if (desktopNotifList) desktopNotifList.innerHTML = errHtml;
            if (mobileNotifList) mobileNotifList.innerHTML = errHtml;
        }

        function renderActiveNotifTab() {
            const items = notificationsData[notifActiveTab] || [];
            const isAnnouncementTab = notifActiveTab === 'announcements';
            let html = '';

            if (items.length === 0) {
                const isLight = document.body.classList.contains('light-mode');
                const emptyImg = isLight ? '{{ asset('assets/img/empty-state-light.svg') }}' : '{{ asset('assets/img/empty-state-dark.svg') }}';
                html = `
                    <li class="notif-menu-empty">
                        <img
                            class="notif-empty-icon mobile-theme-asset"
                            src="${emptyImg}"
                            data-src-dark="{{ asset('assets/img/empty-state-dark.svg') }}"
                            data-src-light="{{ asset('assets/img/empty-state-light.svg') }}"
                            alt=""
                        >
                        <span class="notif-empty-text">اعلانی یافت نشد</span>
                    </li>
                `;
            } else {
                html = items.map((item, index) => {
                    const isUnread = !item.markedAsRead;
                    const dateStr = item.createdAt ? (item.createdAt.friendly || item.createdAt.date) : '';
                    const mainText = isAnnouncementTab ? item.title : (item.text || item.title);
                    const description = isAnnouncementTab ? item.text : '';
                    let actionHtml = '';

                    if (item.invite) {
                        if (item.invite.isPending) {
                            actionHtml = `
                                <div class="notif-item-action">
                                    <button type="button" class="notif-action-btn notif-invite-btn" data-invite-id="${item.invite.id}" data-confirm="1">تایید</button>
                                    <button type="button" class="notif-action-btn notif-invite-btn" data-invite-id="${item.invite.id}" data-confirm="0">رد</button>
                                </div>
                            `;
                        } else {
                            actionHtml = `
                                <div class="notif-item-action">
                                    <span class="notif-action-status">${escapeNotifHtml(item.invite.statusText || '')}</span>
                                </div>
                            `;
                        }
                    }

                    if (item.matchAction) {
                        const ma = item.matchAction;
                        const attrs = `data-kind="${ma.kind}" data-match-id="${escapeNotifHtml(ma.matchId)}" data-type="${ma.type}"`;
                        actionHtml = ma.pending ? `
                            <div class="notif-item-action">
                                <button type="button" class="notif-action-btn notif-match-respond-btn" ${attrs} data-decision="accept">تایید</button>
                                <button type="button" class="notif-action-btn notif-match-respond-btn" ${attrs} data-decision="reject">رد</button>
                            </div>
                        ` : `
                            <div class="notif-item-action">
                                <span class="notif-action-status">بررسی شده</span>
                            </div>
                        `;
                    }

                    if (item.followRequest) {
                        actionHtml = item.followRequest.isPending ? `
                            <div class="notif-item-action">
                                <button type="button" class="notif-action-btn notif-follow-request-btn" data-requester-id="${item.followRequest.requesterId}" data-confirm="1">تایید</button>
                                <button type="button" class="notif-action-btn notif-follow-request-btn" data-requester-id="${item.followRequest.requesterId}" data-confirm="0">رد</button>
                            </div>
                        ` : `
                            <div class="notif-item-action">
                                <span class="notif-action-status">بررسی شده</span>
                            </div>
                        `;
                    }

                    const itemHtml = `
                        <li class="notif-menu-item ${isUnread ? 'unread' : ''}" data-notif-id="${item.id}" ${item.invite && item.invite.isPending ? `data-invite-popup="${item.invite.id}"` : ''} ${item.url ? `data-url="${escapeNotifHtml(item.url)}"` : ''} style="${item.url ? 'cursor: pointer;' : ''}">
                            <div class="notif-item-body">
                                <div class="notif-item-header">
                                    ${isUnread ? '<span class="notif-unread-dot"></span>' : ''}
                                    <p class="notif-item-title">${formatNotifRichText(mainText)}</p>
                                </div>
                                ${description ? `<p class="notif-item-desc">${formatNotifRichText(description)}</p>` : ''}
                                <span class="notif-item-time">${escapeNotifHtml(dateStr)}</span>
                            </div>
                            ${actionHtml}
                        </li>
                    `;

                    const nextItem = items[index + 1];
                    const needsDivider = isUnread && nextItem && nextItem.markedAsRead;
                    return itemHtml + (needsDivider ? '<li class="notif-menu-divider" aria-hidden="true"></li>' : '');
                }).join('');
            }

            if (desktopNotifList) desktopNotifList.innerHTML = html;
            if (mobileNotifList) mobileNotifList.innerHTML = html;
        }

        // ── Invite popup ─────────────────────────────────────────────
        function findInvite(inviteId) {
            let found = null;
            ['personal', 'announcements'].forEach(tab => {
                (notificationsData[tab] || []).forEach(notif => {
                    if (notif.invite && String(notif.invite.id) === String(inviteId)) {
                        found = Object.assign({ notifId: notif.id }, notif.invite);
                    }
                });
            });
            return found;
        }

        function openInvitePopup(invite) {
            const popup = document.getElementById('invitePopup');
            if (!popup || !invite) return;
            popup.dataset.inviteId = invite.id;
            popup.dataset.notifId = invite.notifId || '';
            document.getElementById('invitePopupAvatar').src = invite.inviterAvatar || '{{ asset('assets/img/default.jpg') }}';
            const nameEl = document.getElementById('invitePopupName');
            nameEl.textContent = invite.inviterName || '';
            if (invite.inviterUrl) nameEl.setAttribute('href', invite.inviterUrl); else nameEl.removeAttribute('href');
            const thumb = document.getElementById('invitePopupThumb');
            thumb.src = invite.thumbnail || '';
            thumb.classList.toggle('d-none', !invite.thumbnail);
            document.getElementById('invitePopupGame').textContent = invite.gameName || '';
            document.getElementById('invitePopupTitle').textContent = invite.competitionTitle || '';
            const isAdminInvite = invite.kind === 'admin';
            document.getElementById('invitePopupHeading').textContent = isAdminInvite ? 'دعوت به عنوان ادمین مسابقه' : 'دعوت به مسابقه';
            document.getElementById('invitePopupText').textContent = isAdminInvite ? 'شما را به عنوان ادمین مسابقه زیر دعوت کرده است' : 'شما را به مسابقه زیر دعوت کرده است';
            const permsBox = document.getElementById('invitePopupPermissions');
            permsBox.classList.toggle('d-none', !isAdminInvite);
            permsBox.querySelector('ul').innerHTML = isAdminInvite
                ? (invite.permissions || []).map(p => `<li>${escapeNotifHtml(p)}</li>`).join('')
                : '';
            const link = document.getElementById('invitePopupLink');
            if (invite.competitionUrl) link.setAttribute('href', invite.competitionUrl); else link.removeAttribute('href');
            popup.querySelectorAll('.invite-popup__btn').forEach(b => b.disabled = false);
            popup.classList.add('open');
            popup.setAttribute('aria-hidden', 'false');
        }

        function closeInvitePopup() {
            const popup = document.getElementById('invitePopup');
            if (!popup) return;
            popup.classList.remove('open');
            popup.setAttribute('aria-hidden', 'true');
        }

        function respondToInvite(inviteId, confirmValue, notifItem) {
            const popup = document.getElementById('invitePopup');
            const buttons = [];
            if (notifItem) notifItem.querySelectorAll('.notif-invite-btn').forEach(b => buttons.push(b));
            if (popup) popup.querySelectorAll('.invite-popup__btn').forEach(b => buttons.push(b));
            buttons.forEach(b => b.disabled = true);

            const isAdminInvite = String(inviteId).indexOf('admin-') === 0;
            const responseUrl = isAdminInvite
                ? '{{ route('dashboard.notifications.adminInviteResponse') }}'
                : '{{ route('dashboard.notifications.inviteResponse') }}';
            fetch(responseUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ id: isAdminInvite ? String(inviteId).slice(6) : inviteId, confirm: confirmValue, _token: csrfToken })
            })
            .then(r => r.json())
            .then(res => {
                if (res && res.ok) {
                    const statusHtml = `<span class="notif-action-status">${escapeNotifHtml(res.status || '')}</span>`;
                    document.querySelectorAll(`[data-invite-popup="${inviteId}"]`).forEach(li => {
                        const container = li.querySelector('.notif-item-action');
                        if (container) container.innerHTML = statusHtml;
                        li.removeAttribute('data-invite-popup');
                        if (li.classList.contains('unread')) markSingleNotifAsRead(li.getAttribute('data-notif-id'), li);
                    });
                    ['personal', 'announcements'].forEach(tab => {
                        (notificationsData[tab] || []).forEach(notif => {
                            if (notif.invite && String(notif.invite.id) === String(inviteId)) {
                                notif.invite.isPending = false;
                                notif.invite.statusText = res.status || '';
                            }
                        });
                    });
                    closeInvitePopup();
                    if (typeof showDashToast === 'function') showDashToast('success', res.msg);
                } else {
                    if (typeof showDashToast === 'function') showDashToast('error', (res && res.msg) || 'خطایی رخ داده است');
                    buttons.forEach(b => b.disabled = false);
                }
            })
            .catch(() => {
                buttons.forEach(b => b.disabled = false);
            });
        }

        (function initInvitePopup() {
            const popup = document.getElementById('invitePopup');
            if (!popup) return;
            popup.addEventListener('click', (e) => {
                if (e.target.closest('[data-invite-popup-close]')) { closeInvitePopup(); return; }
                const btn = e.target.closest('.invite-popup__btn');
                if (btn) respondToInvite(popup.dataset.inviteId, btn.getAttribute('data-confirm'), null);
            });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeInvitePopup(); });

            // The same HTTP request serves the initial invitation and the notification menu.
            fetchNotifications();
        })();

        function showInitialPendingInvite(data) {
            if (!document.getElementById('invitePopup')) return;
            let seen = [];
            try { seen = JSON.parse(localStorage.getItem('seenInvitePopups') || '[]'); } catch (e) {}
            if (!Array.isArray(seen)) seen = [];
            const pending = (data.personal || []).find(n => n.invite && n.invite.isPending && !n.markedAsRead && seen.indexOf(n.invite.id) === -1);
            if (!pending) return;
            seen.push(pending.invite.id);
            try { localStorage.setItem('seenInvitePopups', JSON.stringify(seen.slice(-50))); } catch (e) {}
            openInvitePopup(Object.assign({ notifId: pending.id }, pending.invite));
        }

        // The database remains authoritative; subscribe again after reconnect to recover missed alerts.
        try {
            const realtime = window.atoritRealtime && window.atoritRealtime.get();
            if (realtime) {
                const inbox = realtime.subscribe('private-App.Models.User.' + @json((string) auth()->id()));
                inbox.bind('notifications.changed', scheduleNotifRefresh);
                inbox.bind('pusher:subscription_succeeded', () => {
                    notifInboxSubscribed = true;
                    scheduleNotifRefresh();
                });
                inbox.bind('pusher:subscription_error', () => {
                    notifInboxSubscribed = false;
                    scheduleNotifRefresh();
                });
                realtime.connection.bind('state_change', ({ current }) => {
                    if (current !== 'connected') notifInboxSubscribed = false;
                });
            }
        } catch (error) { /* HTTP menu remains usable */ }
        // No polling when the private subscription works or realtime is disabled.
        // During an outage, refresh at most once per minute in visible tabs only.
        if (window.atoritRealtime) {
            setInterval(() => {
                if (!notifInboxSubscribed && !document.hidden && navigator.onLine) {
                    scheduleNotifRefresh();
                }
            }, 60000);
        }
        window.addEventListener('focus', scheduleNotifRefresh);
        window.addEventListener('online', scheduleNotifRefresh);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) scheduleNotifRefresh();
        });

        function handleNotifListClick(e) {
            const matchBtn = e.target.closest('.notif-match-respond-btn');
            if (matchBtn) {
                e.preventDefault();
                e.stopPropagation();
                const notifItem = matchBtn.closest('.notif-menu-item');
                const notifId = notifItem ? notifItem.getAttribute('data-notif-id') : null;
                const actionContainer = matchBtn.closest('.notif-item-action');
                actionContainer.querySelectorAll('button').forEach(b => b.disabled = true);

                fetch('{{ route('dashboard.matches.respond') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        kind: matchBtn.dataset.kind,
                        decision: matchBtn.dataset.decision,
                        match_id: matchBtn.dataset.matchId,
                        type: matchBtn.dataset.type,
                        _token: csrfToken
                    })
                })
                .then(r => r.json())
                .then(res => {
                    if (res && res.ok) {
                        if (notifId) markSingleNotifAsRead(notifId, notifItem);
                        if (res.redirect) {
                            window.location.href = res.redirect;
                            return;
                        }
                        actionContainer.innerHTML = `<span class="notif-action-status">تایید شد</span>`;
                        ['personal', 'announcements'].forEach(tab => {
                            (notificationsData[tab] || []).forEach(notif => {
                                if (notif.matchAction && notif.matchAction.matchId === matchBtn.dataset.matchId && notif.matchAction.kind === matchBtn.dataset.kind) {
                                    notif.matchAction.pending = false;
                                }
                            });
                        });
                        if (typeof showDashToast === 'function') showDashToast('success', res.msg);
                    } else {
                        if (typeof showDashToast === 'function') showDashToast('error', (res && res.msg) || 'خطایی رخ داده است');
                        actionContainer.querySelectorAll('button').forEach(b => b.disabled = false);
                    }
                })
                .catch(() => {
                    actionContainer.querySelectorAll('button').forEach(b => b.disabled = false);
                });
                return;
            }

            const followBtn = e.target.closest('.notif-follow-request-btn');
            if (followBtn) {
                e.preventDefault();
                e.stopPropagation();
                const requesterId = followBtn.getAttribute('data-requester-id');
                const confirmValue = followBtn.getAttribute('data-confirm');
                const notifItem = followBtn.closest('.notif-menu-item');
                const notifId = notifItem ? notifItem.getAttribute('data-notif-id') : null;
                const actionContainer = followBtn.closest('.notif-item-action');
                actionContainer.querySelectorAll('button').forEach(b => b.disabled = true);

                fetch('{{ route('dashboard.notifications.followRequestResponse') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ id: requesterId, confirm: confirmValue, _token: csrfToken })
                })
                .then(r => r.json())
                .then(res => {
                    if (res && res.ok) {
                        actionContainer.innerHTML = `<span class="notif-action-status">${escapeNotifHtml(res.status || '')}</span>`;
                        ['personal', 'announcements'].forEach(tab => {
                            (notificationsData[tab] || []).forEach(notif => {
                                if (notif.followRequest && String(notif.followRequest.requesterId) === String(requesterId)) {
                                    notif.followRequest.isPending = false;
                                }
                            });
                        });
                        if (notifId) markSingleNotifAsRead(notifId, notifItem);
                    } else {
                        alert(res.msg || 'خطایی رخ داده است');
                        actionContainer.querySelectorAll('button').forEach(b => b.disabled = false);
                    }
                })
                .catch(() => {
                    actionContainer.querySelectorAll('button').forEach(b => b.disabled = false);
                });
                return;
            }

            const inviteBtn = e.target.closest('.notif-invite-btn');
            if (inviteBtn) {
                e.preventDefault();
                e.stopPropagation();
                respondToInvite(inviteBtn.getAttribute('data-invite-id'), inviteBtn.getAttribute('data-confirm'), inviteBtn.closest('.notif-menu-item'));
                return;
            }

            const item = e.target.closest('.notif-menu-item');
            if (!item) return;

            const notifId = item.getAttribute('data-notif-id');
            const url = item.getAttribute('data-url');
            const isUnread = item.classList.contains('unread');

            if (item.getAttribute('data-invite-popup') && !e.target.closest('a')) {
                const pendingInvite = findInvite(item.getAttribute('data-invite-popup'));
                if (pendingInvite) {
                    if (isUnread && notifId) markSingleNotifAsRead(notifId, item);
                    openInvitePopup(pendingInvite);
                    return;
                }
            }

            if (isUnread && notifId) {
                markSingleNotifAsRead(notifId, item);
            }

            if (url && url !== '#' && url !== 'javascript:;') {
                window.location.href = url;
            }
        }

        function markSingleNotifAsRead(notifId, itemElement) {
            fetch('{{ route('dashboard.notifications.mark') }}', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ id: notifId, _token: csrfToken })
            }).catch(() => {});

            if (itemElement) {
                itemElement.classList.remove('unread');
                const dot = itemElement.querySelector('.notif-unread-dot');
                if (dot) dot.remove();
            }

            let found = false;
            let wasPersonal = false;
            ['personal', 'announcements'].forEach(tab => {
                (notificationsData[tab] || []).forEach(notif => {
                    if (String(notif.id) === String(notifId) && !notif.markedAsRead) {
                        notif.markedAsRead = true;
                        found = true;
                        if (tab === 'personal') wasPersonal = true;
                    }
                });
            });

            if (found) {
                const totalBadge = document.querySelector('.btn-notif-badge.notif-badge-val');
                let currentTotal = totalBadge ? parseInt(totalBadge.textContent, 10) : 0;
                if (isNaN(currentTotal)) currentTotal = 1;
                const newTotal = Math.max(0, currentTotal - 1);

                const personalBadge = document.querySelector('.notif-switch-btn[data-notif-tab="personal"] .notif-tab-badge');
                let currentPersonal = personalBadge ? parseInt(personalBadge.textContent, 10) : 0;
                if (isNaN(currentPersonal)) currentPersonal = wasPersonal ? 1 : 0;
                const newPersonal = wasPersonal ? Math.max(0, currentPersonal - 1) : currentPersonal;

                updateNotifBadges(newTotal, newPersonal);
            }
        }

        if (desktopNotifList) desktopNotifList.addEventListener('click', handleNotifListClick);
        if (mobileNotifList) mobileNotifList.addEventListener('click', handleNotifListClick);

        function handleReadAllNotifications() {
            const readAllBtns = [desktopReadAllBtn, mobileReadAllBtn].filter(Boolean);
            readAllBtns.forEach(btn => {
                btn.disabled = true;
                btn.dataset.originalText = btn.textContent;
                btn.textContent = 'در حال ثبت...';
            });

            fetch('{{ route('dashboard.notifications.readAll') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ _token: csrfToken })
            })
            .then(r => r.json())
            .then(res => {
                if (res && res.ok) {
                    ['personal', 'announcements'].forEach(tab => {
                        (notificationsData[tab] || []).forEach(notif => {
                            notif.markedAsRead = true;
                        });
                    });
                    updateNotifBadges(0, 0);
                    renderActiveNotifTab();
                }
            })
            .catch(err => console.error(err))
            .finally(() => {
                readAllBtns.forEach(btn => {
                    btn.disabled = false;
                    if (btn.dataset.originalText) btn.textContent = btn.dataset.originalText;
                });
            });
        }

        if (desktopReadAllBtn) desktopReadAllBtn.addEventListener('click', handleReadAllNotifications);
        if (mobileReadAllBtn) mobileReadAllBtn.addEventListener('click', handleReadAllNotifications);
        @endauth

        // --- Initializations on page load ---
        const initialTheme = body.classList.contains('light-mode') ? 'light' : 'dark';
        setTheme(initialTheme);

        // --- Header Search ---
        document.querySelectorAll('.header-search-form').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var q = (form.querySelector('[name="s"]').value || '').trim();
                if (q) window.location.href = '/search/' + encodeURIComponent(q);
                else form.querySelector('[name="s"]').focus();
            });
        });
    });
</script>
