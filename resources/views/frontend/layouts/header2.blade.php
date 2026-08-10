<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>آتوریت - مسابقات بازی</title>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="guest-mode">

<header class="navbar container container--1500">
    <button class="mobile-menu-btn d-xl-none" id="openMenuBtn">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 12h18M3 6h18M3 18h18"/>
        </svg>
    </button>

    <div class="nav-right">
        <div class="logo">
            <a href="{{route('home')}}">
            <img src="{{asset('assets/img/logo.svg')}}" alt="">
            </a>
        </div>
        <a href="#" class="nav-link hide-mobile">راهنمای مسابقات</a>
        <div class="search-box hide-mobile">
            <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2">
                <circle cx="11" cy="11" r="8"/>
                <path d="m21 21-4.3-4.3"/>
            </svg>
            <input type="text" placeholder="جستجوی تورنمنت، بازی یا بازیکن...">
        </div>
    </div>

    <div class="nav-left">
        @auth
            <!-- Desktop: authenticated actions -->
            <button class="btn-create-post hide-mobile auth-only">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 20h9"/>
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                </svg>
                پست جدید
            </button>
            <div class="user-profile-dropdown hide-mobile auth-only" id="desktopUserDropdown">
                <img class="user-avatar" src="{{auth()->user()->avatar()}}" onerror="this.src='/assets/img/default.jpg'">
                <span class="user-name">{{auth()->user()->displayName()}}</span>
                <svg class="chevron-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2">
                    <path d="m6 9 6 6 6-6"/>
                </svg>
            </div>
        @else
            <!-- Desktop: guest actions -->
            <a href="{{route('login',route('dashboard.competitions.create'))}}"
               class="btn-primary hide-mobile guest-only">
                <img width="16px" src="assets/img/layout/plus.svg" alt="">
                ایجاد تورنمنت
            </a>
            <a href="{{route('login')}}" class="btn-outline hide-mobile guest-only">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                ثبت نام / ورود
            </a>
        @endauth
        <div class="theme-toggle-wrapper hide-mobile" id="desktopThemeToggle">
            <button class="theme-btn light">
                <svg width="18" height="18" viewBox="0 0 18 18" fill="#414651" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M8.55556 12.8333C10.9181 12.8333 12.8333 10.9181 12.8333 8.55555C12.8333 6.193 10.9181 4.27777 8.55556 4.27777C6.19301 4.27777 4.27779 6.193 4.27779 8.55555C4.27779 10.9181 6.19301 12.8333 8.55556 12.8333Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M8.55209 1.06946C8.94584 1.06946 9.26505 1.38866 9.26505 1.78242V2.49538C9.26505 2.88914 8.94584 3.20835 8.55209 3.20835C8.15833 3.20835 7.83912 2.88914 7.83912 2.49538V1.78242C7.83912 1.38866 8.15833 1.06946 8.55209 1.06946Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M8.55209 13.9028C8.94584 13.9028 9.26505 14.222 9.26505 14.6158V15.3264C9.26505 15.7202 8.94584 16.0394 8.55209 16.0394C8.15833 16.0394 7.83912 15.7202 7.83912 15.3264V14.6158C7.83912 14.222 8.15833 13.9028 8.55209 13.9028Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M1.06712 8.55442C1.06712 8.16066 1.38633 7.84146 1.78009 7.84146H2.49305C2.88681 7.84146 3.20601 8.16066 3.20601 8.55442C3.20601 8.94818 2.88681 9.26738 2.49305 9.26738H1.78009C1.38633 9.26738 1.06712 8.94818 1.06712 8.55442Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M13.9005 8.55442C13.9005 8.16066 14.2197 7.84146 14.6134 7.84146H15.3241C15.7178 7.84146 16.037 8.16066 16.037 8.55442C16.037 8.94818 15.7178 9.26738 15.3241 9.26738H14.6134C14.2197 9.26738 13.9005 8.94818 13.9005 8.55442Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M3.25949 13.8471C2.98106 13.5687 2.98106 13.1172 3.25949 12.8388L3.76363 12.3347C4.04206 12.0562 4.49348 12.0562 4.77191 12.3347C5.05034 12.6131 5.05034 13.0645 4.77191 13.3429L4.26777 13.8471C3.98934 14.1255 3.53792 14.1255 3.25949 13.8471Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M12.334 4.77255C12.0556 4.49412 12.0556 4.04269 12.334 3.76427L12.8365 3.26175C13.115 2.98332 13.5664 2.98332 13.8448 3.26175C14.1233 3.54018 14.1233 3.9916 13.8448 4.27003L13.3423 4.77255C13.0639 5.05098 12.6125 5.05098 12.334 4.77255Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M3.25949 3.26175C3.53792 2.98332 3.98934 2.98332 4.26777 3.26175L4.77191 3.76589C5.05034 4.04432 5.05034 4.49574 4.77191 4.77417C4.49348 5.0526 4.04206 5.0526 3.76363 4.77417L3.25949 4.27003C2.98106 3.9916 2.98106 3.54018 3.25949 3.26175Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M12.334 12.3363C12.6125 12.0579 13.0639 12.0579 13.3423 12.3363L13.8448 12.8388C14.1233 13.1172 14.1233 13.5687 13.8448 13.8471C13.5664 14.1255 13.115 14.1255 12.8365 13.8471L12.334 13.3446C12.0556 13.0661 12.0556 12.6147 12.334 12.3363Z"/>
                </svg>
            </button>
            <button class="theme-btn dark active">
                <svg width="18" height="18" viewBox="0 0 18 18" fill="#414651" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" clip-rule="evenodd"
                          d="M5.75031 4.29597C4.42955 5.1951 3.5646 6.71006 3.5646 8.42478C3.5646 11.1811 5.79903 13.4155 8.55534 13.4155C10.2701 13.4155 11.785 12.5506 12.6841 11.2298C9.04139 10.8316 6.14852 7.93873 5.75031 4.29597ZM13.5461 9.85072C14.1635 9.85072 14.6952 10.3949 14.4509 10.9619C13.4675 13.2439 11.198 14.8415 8.55534 14.8415C5.01151 14.8415 2.13867 11.9686 2.13867 8.42478C2.13867 5.78213 3.73619 3.5126 6.01819 2.52923C6.58524 2.28488 7.12941 2.81659 7.12941 3.43405C7.12941 6.97788 10.0023 9.85072 13.5461 9.85072Z"/>
                </svg>
            </button>
        </div>

        <!-- Mobile top bar: guest icon button -->
        <button class="mobile-user-btn hide-desktop guest-only" id="mobileGuestBtn">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
        </button>

@auth

        <!-- Mobile top bar: authenticated avatar + new post -->
            <div class="mobile-topbar-auth hide-desktop auth-only">
                <img class="user-avatar" src="{{auth()->user()->avatar()}}" onerror="this.src='/assets/img/default.jpg'">
                <button class="btn-create-post">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                    </svg>
                    پست جدید
                </button>
            </div>
            @endauth
    </div>
</header>

<div class="mobile-sidebar d-none" id="mobileSidebar">
    <div class="sidebar-header">
        <!-- Guest header trigger -->
        <button class="mobile-user-btn guest-only">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
            </svg>
        </button>

        <!-- Authenticated header: name + dropdown chevron -->
        <button class="sidebar-user-dropdown auth-only" id="sidebarUserDropdown">
            <svg class="chevron-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2">
                <path d="m6 9 6 6 6-6"/>
            </svg>
            <span>علیرضا احمدی</span>
        </button>

        <div class="logo">آتوریت</div>
        <button class="close-menu-btn" id="closeMenuBtn">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 6 6 18M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <div class="sidebar-search">
        <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="2">
            <circle cx="11" cy="11" r="8"/>
            <path d="m21 21-4.3-4.3"/>
        </svg>
        <input type="text" placeholder="جستجوی تورنمنت، بازی یا بازیکن...">
    </div>

    <!-- Guest sidebar links -->
    <ul class="sidebar-links guest-only">
        <li><a href="#" id="sidebarLoginLink">ورود / عضویت</a></li>
        <li><a href="#">مسابقات</a></li>
        <li><a href="#">راهنمای مسابقات</a></li>
        <li><a href="#">مجریان مسابقات</a></li>
        <li><a href="#">بلاگ</a></li>
        <hr class="sidebar-divider">
        <li><a href="#">پشتیبانی و مشاوره</a></li>
        <li><a href="#">حریم خصوصی</a></li>
        <li><a href="#">تعرفه ها</a></li>
        <li><a href="#">درباره ما</a></li>
        <li><a href="#">تماس با ما</a></li>
    </ul>

    <!-- Authenticated sidebar links -->
    <ul class="sidebar-links user-menu auth-only">
        <li class="has-submenu" id="profileSubmenuToggle">
            <a href="#">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                پروفایل من
                <svg class="submenu-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                    <path d="m6 9 6 6 6-6"/>
                </svg>
            </a>
            <ul class="submenu">
                <li><a href="#">جوایز من</a></li>
                <li><a href="#">برنامه بازی های من</a></li>
                <li><a href="#">پست های ذخیره شده</a></li>
                <li><a href="#">دوستان من</a></li>
                <li><a href="#">بلاک لیست</a></li>
            </ul>
        </li>
        <li>
            <a href="#">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <path d="M14 2v6h6"/>
                    <path d="M16 13H8"/>
                    <path d="M16 17H8"/>
                </svg>
                سوابق مالی
            </a>
        </li>
        <li>
            <a href="#">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="19" y1="5" x2="5" y2="19"/>
                    <circle cx="6.5" cy="6.5" r="2.5"/>
                    <circle cx="17.5" cy="17.5" r="2.5"/>
                </svg>
                کد تخفیف برای شرکت کنندگان
            </a>
        </li>
        <li>
            <a href="#">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                    <circle cx="8.5" cy="7" r="4"/>
                    <line x1="18" y1="8" x2="23" y2="13"/>
                    <line x1="23" y1="8" x2="18" y2="13"/>
                </svg>
                لیست محروم ها
            </a>
        </li>
        <li>
            <a href="#">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                    <line x1="12" y1="9" x2="12" y2="13"/>
                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
                اعتراضات
            </a>
        </li>
        <li>
            <a href="#">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="3"/>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                </svg>
                تنظیمات حساب کاربری
            </a>
        </li>
        <hr class="sidebar-divider">
        <li><a href="#">راهنمای مسابقات</a></li>
        <li><a href="#">مجریان مسابقات</a></li>
        <li><a href="#">بلاگ</a></li>
        <hr class="sidebar-divider">
        <li><a href="#" id="sidebarLogoutLink">خروج از حساب</a></li>
    </ul>

    <div class="sidebar-footer">
        <div class="theme-segmented-control" id="mobileThemeToggle">
            <button data-theme-val="light">☀️ روز</button>
            <button data-theme-val="auto">🍃 خودکار</button>
            <button data-theme-val="dark" class="active">🌙 شب</button>
        </div>
        <div class="contact-number">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
            </svg>
            ۰۲۱ ۶۷۶۱۸۰۰۰
        </div>
    </div>
</div>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Mobile floating bottom bar: guest -->
<nav class="glass-cta-bottom guest guest-only">
    <a href="#" class="glass-cta-action" id="createTournamentBtn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4Z"/>
            <path d="M17 5h3a2 2 0 0 1-2 4M7 5H4a2 2 0 0 0 2 4"/>
        </svg>
        ایجاد تورنمنت
    </a>
    <a href="#" class="glass-cta-action" id="joinTournamentBtn">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M4 22V4a1 1 0 0 1 1-1h11l-1 4 1 4H6"/>
        </svg>
        پیوستن به تورنمنت
    </a>
</nav>

<!-- Mobile floating bottom bar: authenticated -->
<nav class="glass-cta-bottom authenticated auth-only">
    <a href="#" class="glass-cta-item">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
            <circle cx="12" cy="7" r="4"/>
        </svg>
        پروفایل من
    </a>
    <a href="#" class="glass-cta-item">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
        </svg>
        پیام ها
    </a>
    <a href="#" class="glass-cta-item">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4Z"/>
            <path d="M17 5h3a2 2 0 0 1-2 4M7 5H4a2 2 0 0 0 2 4"/>
        </svg>
        مسابقات
    </a>
    <a href="#" class="glass-cta-item active">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="3" width="7" height="7"/>
            <rect x="14" y="3" width="7" height="7"/>
            <rect x="14" y="14" width="7" height="7"/>
            <rect x="3" y="14" width="7" height="7"/>
        </svg>
        پیشخوان
    </a>
</nav>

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

            // Active state toggles for UI buttons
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

            // Trigger pillar update with correct state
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
            document.getElementById('mobileGuestBtn'),
            document.getElementById('sidebarLoginLink'),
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
        const sidebarUserDropdown = document.getElementById('sidebarUserDropdown');
        if (sidebarUserDropdown) {
            sidebarUserDropdown.addEventListener('click', () => {
                sidebarUserDropdown.classList.toggle('open');
            });
        }

        const desktopUserDropdown = document.getElementById('desktopUserDropdown');
        if (desktopUserDropdown) {
            desktopUserDropdown.addEventListener('click', () => {
                desktopUserDropdown.classList.toggle('open');
            });
        }

        const profileSubmenuToggle = document.getElementById('profileSubmenuToggle');
        if (profileSubmenuToggle) {
            const trigger = profileSubmenuToggle.querySelector('a');
            if (trigger) {
                trigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    profileSubmenuToggle.classList.toggle('open');
                });
            }
        }

        // --- Initializations on page load ---
        const initialTheme = body.classList.contains('light-mode') ? 'light' : 'dark';
        setTheme(initialTheme);
    });
</script>
</body>
</html>