<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<body>
<script>(function(){var t=localStorage.getItem('site_theme');if(t==='light')document.body.classList.add('light-mode');}());</script>
@include('frontend.layouts.header2')

{{-- Custom mobile-only chat header (replaces standard navbar on mobile) --}}
<header class="chat-mobile-header" id="chatMobileHeader">
    <div class="cmh-inner">

        {{-- RIGHT (RTL start): logo + hamburger --}}
        <div class="cmh-brand-group">

            <button class="cmh-hamburger" id="chatOpenMenuBtn" type="button" aria-label="باز کردن منو">
                <img class="mobile-theme-asset"
                     src="{{ asset('assets/img/icons/hamburger-dark.svg') }}"
                     data-src-dark="{{ asset('assets/img/icons/hamburger-dark.svg') }}"
                     data-src-light="{{ asset('assets/img/icons/hamburger-light.svg') }}"
                     alt="منو" width="24" height="24">
            </button>
            <a href="{{ route('home') }}" class="cmh-logo-link" aria-label="آتوریت">
                <img class="mobile-theme-asset cmh-logo"
                     src="{{ asset('assets/img/logo-dark.svg') }}"
                     data-src-dark="{{ asset('assets/img/logo-dark.svg') }}"
                     data-src-light="{{ asset('assets/img/logo-light.svg') }}"
                     alt="آتوریت" width="73" height="26">
            </a>
        </div>

        {{-- LEFT (RTL end): search glass button --}}
        <div class="cmh-action-group">
            <button class="cmh-glass-btn cmh-search-btn" id="cmhSearchBtn" type="button" aria-label="جستجو">
                <img src="{{ asset('assets/img/icons/search-chat.svg') }}" width="16" height="16" alt="" aria-hidden="true">
            </button>
        </div>
    </div>
</header>

<section class="chat-main" style="padding-top:5rem"
         data-pusher-key="{{ config('broadcasting.connections.pusher.key') }}"
         data-pusher-cluster="{{ config('broadcasting.connections.pusher.options.cluster') }}"
 data-pusher-extra="{{ json_encode(config('broadcasting.connections.pusher.client')) }}">
    <div class="container" style="margin-top: 4rem;">
{{--        <div class="chat-main__header">--}}
{{--            <div class="chat-main__header-right">--}}
{{--                <i class="icon-message2 chat-icon"></i>--}}
{{--                <i class="icon-atorit logo"></i>--}}
{{--                <span class="description">چت و گفتگو کاربران</span>--}}
{{--            </div>--}}
{{--            <div class="chat-main__header-left">--}}
{{--                <a href="{{url("")}}" class="btn-back">بازگشت<i class="icon-arr-l-no-l"></i></a>--}}
{{--            </div>--}}
{{--        </div>--}}
        <div class="chat-main__body">
            <div class="sidebar active">
            <span class="description d-none d-md-block">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M18.47 16.83L18.86 19.99C18.96 20.82 18.07 21.4 17.36 20.97L13.17 18.48C12.71 18.48 12.26 18.45 11.82 18.39C12.56 17.52 13 16.42 13 15.23C13 12.39 10.54 10.09 7.49997 10.09C6.33997 10.09 5.26997 10.42 4.37997 11C4.34997 10.75 4.33997 10.5 4.33997 10.24C4.33997 5.68999 8.28997 2 13.17 2C18.05 2 22 5.68999 22 10.24C22 12.94 20.61 15.33 18.47 16.83Z" stroke="#F10039" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M13 15.2298C13 16.4198 12.56 17.5198 11.82 18.3898C10.83 19.5898 9.26 20.3598 7.5 20.3598L4.89 21.9098C4.45 22.1798 3.89 21.8098 3.95 21.2998L4.2 19.3298C2.86 18.3998 2 16.9098 2 15.2298C2 13.4698 2.94 11.9198 4.38 10.9998C5.27 10.4198 6.34 10.0898 7.5 10.0898C10.54 10.0898 13 12.3898 13 15.2298Z" stroke="#F10039" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
                چت و گفتگو کاربران</span>

                <div class="sidebar__top position-relative d-none d-md-block">
                    <input id="chat-search" type="search" placeholder="جستجوی مخاطب">
                    <div id="chat-search-box"></div>

                </div>
                <div class="user-list" data-tabindex="users">
                    <div class="tab-title ">
                        <div class="tab-title__item active" data-tab="all" data-parent="users">
                            <span><em id="all-user-count">5</em>همه</span>
                            <span>All</span>
                        </div>
{{--                        <div class="tab-title__item btn-show-contacts" data-tab="contacts" data-parent="users" id="tab-contacts" >--}}
{{--                            <span><em id="contacts-count">0</em>مخاطبان</span>--}}
{{--                            <span>Contacts</span>--}}
{{--                        </div>--}}
{{--                        <div class="tab-title__item" data-tab="archive" data-parent="users">--}}
{{--                            <span><em id="archive-user-count">5</em>پیام های آرشیو</span>--}}
{{--                            <span>ArchiveChats</span>--}}
{{--                        </div>--}}
                    </div>
                    <div class="tab-content">
                        <div data-tabc="all" data-parent="users">
                            <ul class="user-all h-100">
                            </ul>
                        </div>
                        <div class="user-archive-container" data-tabc="archive" data-parent="users">
                            <ul class="user-archive">
                            </ul>
                        </div>
                        <div class="user-contacts-list" data-tabc="contacts" data-parent="users">
                            <ul class="user-archive">
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="chat-history" style="position:relative;">
                <div class="chat-drop-overlay" id="chat-drop-overlay">
                    <div class="chat-drop-overlay__icon"><i class="icon-cloud-upload"></i></div>
                    <span class="chat-drop-overlay__text">فایل را اینجا رها کنید</span>
                    <span class="chat-drop-overlay__sub">تصویر، ویدئو، صدا یا سند</span>
                </div>
                <div class="chat-history__header">
                    <div class="user-info">
                        <span class="btn-menu d-lg-none"><i class="icon-list"></i></span>
                        <a href="#" class="user-info-avatar" id="chat-header-avatar-link">
                            <img src="/assets/img/default.jpg" alt="" id="chat-header-avatar" onerror="this.src='/assets/img/default.jpg'">
                        </a>
                        <div class="user-info-text">
                            <a href="#" class="user-info-name-link" id="chat-header-name-link">
                                <h2>لطفا یکی از کاربران را انتخاب کنید</h2>
                            </a>
                            <span class="user-status">
                                <em></em>
                                <em></em>
                            </span>
                        </div>
                    </div>

                    <div class="btn-more" style="padding-right: 0">
                        <i class="icon-points"></i>
                        <div class="popup-items">
                            <div class="item" data-event="addToArchive">آرشیو چت</div>
                        </div>
                    </div>
                </div>
                <div class="chat-history__body">
                </div>
                <div class="chat-history__form">
                    <form autocomplete="off" action="" id="send-message-form" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="chat_id" id="current_chat_id" value="">
                        <span data-tippy-content="ارسال فایل ضمیمه" class="btn-attach" role="button" tabindex="0">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M10.1667 9.83254L8.99162 11.0075C8.34162 11.6575 8.34162 12.7159 8.99162 13.3659C9.64162 14.0159 10.7 14.0159 11.35 13.3659L13.2 11.5159C14.5 10.2159 14.5 8.10755 13.2 6.79922C11.9 5.49922 9.79164 5.49922 8.4833 6.79922L6.46665 8.81587C5.34998 9.93254 5.34998 11.7409 6.46665 12.8575"  stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M9.99996 18.3327C14.6023 18.3327 18.3333 14.6017 18.3333 9.99935C18.3333 5.39698 14.6023 1.66602 9.99996 1.66602C5.39759 1.66602 1.66663 5.39698 1.66663 9.99935C1.66663 14.6017 5.39759 18.3327 9.99996 18.3327Z"  stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
</svg>

                            </span>

                        <div class="composer-panel">
                            <div class="composer-drop-hint">فایل، تصویر یا ویدیو را اینجا رها کنید</div>
                            <textarea autocomplete="off" id="input-message-text" class="input-message"
                                      placeholder="چیزی بنویسید ..." rows="1"></textarea>
                            <div class="attach-container">
                                <label for="file">
                                        <span class="choose-file" data-type="photo"
                                              data-tippy-content="انتخاب تصویر"><i class="icon-camera"></i></span>
                                    <span class="choose-file" data-type="video"
                                          data-tippy-content="انتخاب ویدئو"><i class="icon-video-pl"></i></span>
                                    <span class="choose-file" data-type="audio"
                                          data-tippy-content="انتخاب صوت"><i class="icon-head-phone"></i></span>
                                    <span class="choose-file" data-type="document"
                                          data-tippy-content="انتخاب فایل"><i class="icon-blank-file"></i></span>
                                    <input id="file" class="input-attach input-attach-file" type="file">
                                </label>
                                <span id="file-name-selected">لطفا یک فایل انتخاب کنید...</span>
                            </div>
                        </div>

                        <button class="send-message-button" data-tippy-content="ارسال پیام" type="submit">
{{--                            <i class="icon-help-arr-t-r">--}}
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M12.075 3.52584L4.94166 7.09251C1.74166 8.69251 1.74166 11.3092 4.94166 12.9092L12.075 16.4758C16.875 18.8758 18.8333 16.9092 16.4333 12.1175L15.7083 10.6758C15.525 10.3092 15.525 9.70084 15.7083 9.33418L16.4333 7.88418C18.8333 3.09251 16.8667 1.12584 12.075 3.52584Z" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M15.4667 10H10.9667" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
{{--                            </i>--}}
                        </button>

                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<input type="hidden" name="_me" value="{{ auth()->id() }}">

{{-- Media Lightbox --}}
<div id="chat-lightbox" class="chat-lightbox" style="display:none;">
    <div class="chat-lightbox__backdrop"></div>
    <button class="chat-lightbox__close"><i class="fa fa-times"></i></button>
    <div class="chat-lightbox__content">
        <img id="chat-lightbox-img" src="" alt="" class="chat-lightbox__img" style="display:none;">
        <video id="chat-lightbox-video" class="chat-lightbox__video" controls style="display:none;">
            <source id="chat-lightbox-video-src" src="" type="video/mp4">
        </video>
    </div>
</div>

{{-- Mobile Bottom Navigation --}}
{{--<nav class="chat-bottom-nav">--}}
{{--    <a href="{{ url('/profile') }}" class="chat-bottom-nav__item">--}}
{{--        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">--}}
{{--            <path d="M12 12C14.7614 12 17 9.76142 17 7C17 4.23858 14.7614 2 12 2C9.23858 2 7 4.23858 7 7C7 9.76142 9.23858 12 12 12Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>--}}
{{--            <path d="M20.5899 22C20.5899 18.13 16.7399 15 11.9999 15C7.25991 15 3.40991 18.13 3.40991 22" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>--}}
{{--        </svg>--}}
{{--        <span>پروفایل</span>--}}
{{--    </a>--}}
{{--    <a href="{{ url('/chats') }}" class="chat-bottom-nav__item active">--}}
{{--        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">--}}
{{--            <path d="M8.5 19H8C4 19 2 18 2 13V8C2 4 4 2 8 2H16C20 2 22 4 22 8V13C22 17 20 19 16 19H15.5C15.19 19 14.89 19.15 14.7 19.4L13.2 21.4C12.54 22.28 11.46 22.28 10.8 21.4L9.3 19.4C9.14 19.18 8.77 19 8.5 19Z" stroke="#F10039" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>--}}
{{--        </svg>--}}
{{--        <span>پیام‌ها</span>--}}
{{--    </a>--}}
{{--    <a href="{{ url('/competitions') }}" class="chat-bottom-nav__item">--}}
{{--        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">--}}
{{--            <path d="M13 2L3 14H12L11 22L21 10H12L13 2Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>--}}
{{--        </svg>--}}
{{--        <span>مسابقات</span>--}}
{{--    </a>--}}
{{--    <a href="{{ url('/dashboard') }}" class="chat-bottom-nav__item">--}}
{{--        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">--}}
{{--            <path d="M9 22H15C20 22 22 20 22 15V9C22 4 20 2 15 2H9C4 2 2 4 2 9V15C2 20 4 22 9 22Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>--}}
{{--            <path d="M7.33008 14.49L9.71008 11.4C10.0501 10.96 10.6801 10.88 11.1201 11.22L12.9501 12.66C13.3901 13 14.0201 12.92 14.3601 12.49L16.6701 9.51" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>--}}
{{--        </svg>--}}
{{--        <span>داشبورد</span>--}}
{{--    </a>--}}
{{--</nav>--}}

<style>
    /* ══════════════════════════════════════════════════════
       CHAT PAGE — MOBILE OVERRIDES  (≤768px)
       ══════════════════════════════════════════════════════ */

    /* 1. Hide standard navbar & glass bottom bar on mobile */
    @media (max-width: 768px) {
        .navbar           { display: none !important; }
        .glass-cta-bottom { display: none !important; }
    }

    /* 2. Custom chat mobile header (chat-list view) */
    .chat-mobile-header { display: none; }

    @media (max-width: 768px) {
        .chat-mobile-header {
            display: block;
            position: sticky;
            top: 0;
            z-index: 100;
            width: 100%;
            height: 56px;
            -webkit-backdrop-filter: blur(6px);
            backdrop-filter: blur(6px);
            background: var(--bg-main);
        }
        /* JS handles hide/show — no CSS override needed here */

        .cmh-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px;
            height: 100%;
            box-sizing: border-box;
            direction: rtl;
        }
        .cmh-brand-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .cmh-logo-link { display: inline-flex; align-items: center; text-decoration: none; }
        .cmh-logo { height: 26px; width: auto; display: block; }
        .cmh-hamburger {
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
        .cmh-hamburger img { width: 24px; height: 24px; display: block; }
        .cmh-action-group { display: flex; align-items: center; flex-shrink: 0; }
        .cmh-glass-btn {
            background: rgba(65, 70, 81, 0.1);
            border-radius: 12px;
            height: 32px;
            width: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px;
            box-sizing: border-box;
            -webkit-backdrop-filter: blur(4px);
            backdrop-filter: blur(4px);
            cursor: pointer;
            border: none;
            background: var(--glass-bg, rgba(65, 70, 81, 0.1));
        }
        .cmh-glass-btn img {
            width: 16px;
            height: 16px;
            display: block;
            flex-shrink: 0;
            filter: brightness(0) invert(1);
            opacity: 0.75;
        }
        body.light-mode .cmh-glass-btn img { filter: none; opacity: 0.65; }
    }

    /* 3. Custom pill bottom nav (chat-list view) */
    .chat-bottom-nav-pill { display: none; }

    @media (max-width: 768px) {
        .chat-bottom-nav-pill {
            display: flex;
            position: fixed;
            bottom: 13px;
            left: 16px;
            right: 16px;
            height: 64px;
            border-radius: 200px;
            background: rgba(65, 70, 81, 0.1);
            -webkit-backdrop-filter: blur(4px);
            backdrop-filter: blur(4px);
            padding: 8px;
            box-sizing: border-box;
            align-items: stretch;
            z-index: 200;
            direction: rtl;
            background: var(--chat-input-bg);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            border: 1px solid var(--chat-border);
            box-shadow: var(--chat-3d-shadow);
        
        }
        /* JS handles hide/show — no CSS override needed here */

        .cbn-item {
            display: flex;
            flex: 1;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            padding: 4px 8px;
            border-radius: 100px;
            text-decoration: none;
            box-sizing: border-box;
            overflow: hidden;
            min-width: 0;
            color: var(--text-primary, #181d27);
            transition: background .15s ease;
        }
        body.light-mode .cbn-item { color: #181d27; }
        .cbn-item--active { background: rgba(241, 0, 57, 0.15); }
        .cbn-icon {
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .cbn-icon img { width: 16px; height: 16px; display: block; opacity: 0.55; }
        .cbn-item--active .cbn-icon img {
            opacity: 1;
            filter: brightness(0) saturate(100%) invert(6%) sepia(97%) saturate(7497%) hue-rotate(331deg) brightness(105%);
        }
        .cbn-label {
            font-size: 11px;
            line-height: 14px;
            font-family: 'Yekan Bakh FaNum VF', sans-serif;
            white-space: nowrap;
            text-align: center;
            font-weight: 325;
            width: 100%;
        }
        .cbn-item--active .cbn-label { font-weight: 450; color: #f10039; }

        /* 4. Neutralise any remaining layout overrides from the blade inline block */
        .chat-main { padding-top: 0 !important; padding-bottom: 0 !important; margin-top: 0 !important; }
        .chat-main .container { margin-top: 0 !important; }
    }

    .request-loader { display: none !important; }

    /* Upload progress */
    .upload-progress-bar-wrap {
        width: 100%;
        height: 4px;
        background: rgba(255,255,255,.25);
        border-radius: 4px;
        margin-top: 6px;
        overflow: hidden;
    }
    .upload-progress-bar {
        height: 100%;
        width: 0%;
        background: #f10039;
        border-radius: 4px;
        transition: width .15s ease;
    }
    .upload-pct {
        font-weight: 700;
        color: #f10039;
        font-size: 12px;
        margin-right: 4px;
    }
    .message-footer--overlay .upload-pct { color: #fff; }
    .message-footer--overlay .upload-progress-bar { background: rgba(255,255,255,.9); }
    .message-footer--overlay .upload-progress-bar-wrap { background: rgba(255,255,255,.25); }

    /* Avatar header link */
    .user-info-avatar {
        display: inline-flex;
        flex-shrink: 0;
        border-radius: 50%;
        overflow: hidden;
        width: 40px;
        height: 40px;
        border: 2px solid transparent;
        transition: border-color .2s ease;
    }
    .user-info-avatar:hover { border-color: #f10039; }
    .user-info-avatar img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; }
    .user-info-name-link { text-decoration: none; color: inherit; }
    .user-info-name-link:hover h2 { color: #f10039; }
    .user-info-name-link h2 { transition: color .2s ease; }

    /* Layout fixes */
    .chat-main__body,
    .chat-main__body .chat-history,
    .chat-main__body .chat-history__body { min-height: 0; }
    .chat-main__body .chat-history { height: 100%; }
    .chat-main__body .chat-history__body {
        overflow-y: auto !important;
        overflow-x: hidden;
        position: relative;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior: contain;
        scroll-behavior: smooth;
        padding-bottom: 8px;
    }
    .chat-history__form { padding-bottom: calc(20px + var(--chat-keyboard-offset, 0px)) !important; }
    .chat-history__form form {
        height: auto !important;
        min-height: 56px;
        border-radius: 28px !important;
    }
    .chat-history__form form.is-sending { pointer-events: none; opacity: .8; }
    .chat-history__form form > div { overflow: visible !important; }

    /* Composer */
    .composer-panel {
        position: relative;
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
        flex: 1 1 auto;
        border-radius: 20px;
        transition: background-color .2s ease;
    }
    .composer-drop-hint { display: none; }

    /* Input */
    .chat-history__form .input-message {
        min-height: 32px;
        max-height: 120px;
        overflow-y: auto;
        font-size: 14px !important;
        line-height: 20px !important;
        padding: 6px 0 !important;
    }
    .chat-card .message { white-space: pre-wrap; }

    .send-message-button:disabled { opacity: .4 !important; cursor: not-allowed; }
</style>
<script src="{{ asset('assets/js/pusher.min.js') }}"></script>
<script src="{{ asset('assets/js/persian-date.min.js') }}"></script>
<script src="{{ mix('assets/js/app.js') }}"></script>
<script>
    (function ($) {
        if (!$ || !$(".chat-main").length) {
            return;
        }

        var hotfixFile = null;
        var hotfixFileType = "";

        function chatEls() {
            return {
                form: $("#send-message-form"),
                textarea: $("#input-message-text"),
                fileInput: $("#file"),
                attachButton: $(".btn-attach"),
                attachContainer: $(".attach-container"),
                composerPanel: $(".composer-panel"),
                sendButton: $(".send-message-button"),
                history: $(".chat-history__body")
            };
        }

        function setKeyboardOffset() {
            if (!window.visualViewport) {
                return;
            }
            var offset = Math.max(0, window.innerHeight - window.visualViewport.height - window.visualViewport.offsetTop);
            document.documentElement.style.setProperty("--chat-keyboard-offset", offset + "px");
        }

        function resizeTextarea() {
            var textarea = chatEls().textarea.get(0);
            if (!textarea) {
                return;
            }
            textarea.style.height = "auto";
            textarea.style.height = Math.min(textarea.scrollHeight, 120) + "px";
        }

        function insertTextareaLineBreak(textarea) {
            var start = textarea.selectionStart;
            var end = textarea.selectionEnd;
            textarea.value = textarea.value.substring(0, start) + "\n" + textarea.value.substring(end);
            textarea.selectionStart = textarea.selectionEnd = start + 1;
            $(textarea).trigger("input");
        }


        function closeAttachPanel() {
            var els = chatEls();
            els.attachContainer.stop(true).slideUp(250);
            els.composerPanel.removeClass("is-dragover");
        }

        function resetComposer() {
            var els = chatEls();
            hotfixFile = null;
            hotfixFileType = "";
            els.fileInput.val("");
            els.textarea.val("");
            resizeTextarea();
            closeAttachPanel();
        }

        function newPendingId() {
            return "pending-" + Date.now() + "-" + Math.random().toString(36).slice(2, 7);
        }

        function detectFileType(file) {
            var mime = ((file && file.type) || "").toLowerCase();
            var parts = ((file && file.name) || "").split(".");
            var ext = parts.length ? String(parts.pop()).toLowerCase() : "";

            if (mime.indexOf("image/") === 0 || ["jpg", "jpeg", "png", "gif"].indexOf(ext) !== -1) {
                return "photo";
            }
            if (mime.indexOf("video/") === 0 || ["mp4", "mkv", "avi", "mpg", "mpeg", "mov", "3gp"].indexOf(ext) !== -1) {
                return "video";
            }
            if (mime.indexOf("audio/") === 0 || ["mp3", "wav", "aac", "ogg", "flac", "m4a", "oga"].indexOf(ext) !== -1) {
                return "audio";
            }
            return "document";
        }

        function escapeHtml(value) {
            return $("<div>").text(value || "").html();
        }

        function buildPendingMediaBubble(id, file, type) {
            var localURL = URL.createObjectURL(file);
            var mediaHTML = type === "photo"
                ? '<img src="' + localURL + '" alt="">'
                : '<video src="' + localURL + '" muted playsinline preload="metadata"></video>';
            var iconClass = type === "photo" ? "icon-camera" : "icon-video-pl";
            return '<div id="' + id + '" class="chat-card me w-50 chat-card--media pending-upload">' +
                '<span class="message full-width">' +
                '<div class="pending-media-preview">' +
                mediaHTML +
                '<span class="pending-media-loader"><img class="pending-media-loader__icon" src="/assets/img/upload-cancel-photo.svg" alt=""></span>' +
                '</div>' +
                '</span>' +
                '<div class="message-footer message-footer--overlay"><span class="date upload-progress-label">در حال ارسال... <span class="upload-pct">0%</span></span><div class="upload-progress-bar-wrap"><div class="upload-progress-bar"></div></div><span class="status"></span></div>' +
                '</div>';
        }

        function buildPendingBubble(id, file, type) {
            if (type === "photo" || type === "video") {
                return buildPendingMediaBubble(id, file, type);
            }
            if (type === "audio") {
                var waveformBars = "";
                for (var i = 1; i <= 40; i++) {
                    var styleNum = (i % 4) === 0 ? 4 : (i % 4);
                    waveformBars += '<span class="wave-bar style-' + styleNum + '"></span>';
                }
                return '<div id="' + id + '" class="chat-card me w-50 standard-audio-player pending-upload">' +
                    '<span class="message full-width">' +
                    '<div class="audio-player-wrapper">' +
                    '<button class="btn-audio-toggle" type="button">' +
                    '<img class="audio-toggle-icon" src="/assets/img/upload-cancel.svg" alt="">' +
                    '</button>' +
                    '<div class="audio-waveform">' + waveformBars + '</div>' +
                    '</div>' +
                    '</span>' +
                    '<div class="upload-spinner"><i class="fa fa-spinner fa-spin"></i></div>' +
                    '<div class="message-footer"><span class="date upload-progress-label">در حال ارسال... <span class="upload-pct">0%</span></span><div class="upload-progress-bar-wrap"><div class="upload-progress-bar"></div></div><span class="status"></span></div>' +
                    '</div>';
            }

            return '<div id="' + id + '" class="chat-card me w-50 pending-upload">' +
                '<span class="message full-width"><div class="pending-file-info"><i class="fa fa-file"></i><span>' + escapeHtml(file.name || "") + '</span></div></span>' +
                '<div class="upload-spinner"><i class="fa fa-spinner fa-spin"></i></div>' +
                '<div class="message-footer"><span class="date upload-progress-label">در حال ارسال... <span class="upload-pct">0%</span></span><div class="upload-progress-bar-wrap"><div class="upload-progress-bar"></div></div><span class="status"></span></div>' +
                '</div>';
        }

        function buildPendingTextBubble(id, text) {
            return '<div id="' + id + '" class="chat-card me pending-upload pending-upload--text">' +
                '<span class="message">' + escapeHtml(text) + '</span>' +
                '<div class="upload-spinner"><i class="fa fa-spinner fa-spin"></i></div>' +
                '<div class="message-footer"><span class="date">در حال ارسال...</span><span class="status"></span></div>' +
                '</div>';
        }

        function appendPendingBubble(id, html) {
            var history = chatEls().history;
            history.append(html);
            if (history.length) {
                history.scrollTop(history[0].scrollHeight);
            }
        }

        function sendCurrentFile() {
            if (!window.currentChatId || !hotfixFile || typeof sendMessage !== "function") {
                return;
            }

            var fileToSend = hotfixFile;
            var typeToSend = hotfixFileType || detectFileType(fileToSend);

            if (typeof validateFileBeforeSend === "function") {
                var err = validateFileBeforeSend(fileToSend, typeToSend);
                if (err) {
                    if (typeof showChatError === "function") showChatError(err);
                    resetComposer();
                    return;
                }
            }

            var pendingId = newPendingId();
            appendPendingBubble(pendingId, buildPendingBubble(pendingId, fileToSend, typeToSend));
            resetComposer();

            sendMessage(
                { type: typeToSend, body: fileToSend },
                function (data) {
                    $("#" + pendingId).remove();
                    if (typeof addNewMessageToHistory === "function") {
                        addNewMessageToHistory(data);
                    }
                },
                function () {
                    $("#" + pendingId).remove();
                },
                function (pct) {
                    var $b = $("#" + pendingId);
                    $b.find(".upload-pct").text(pct + "%");
                    $b.find(".upload-progress-bar").css("width", pct + "%");
                }
            );
        }

        function sendCurrentText() {
            var els = chatEls();
            var text = $.trim(els.textarea.val());

            if (!window.currentChatId || !text || typeof sendMessage !== "function") {
                return;
            }

            var pendingId = newPendingId();
            appendPendingBubble(pendingId,
                '<div id="' + pendingId + '" class="chat-card me">' +
                '<span class="message">' + escapeHtml(text) + '</span>' +
                '<div class="message-footer"><span class="date"></span><span class="status"></span></div>' +
                '</div>'
            );

            els.textarea.val("");
            resizeTextarea();
            els.textarea.trigger("focus");

            sendMessage(
                { body: text },
                function (data) {
                    $("#" + pendingId).remove();
                    if (typeof addNewMessageToHistory === "function") {
                        addNewMessageToHistory(data);
                    }
                },
                function () {}
            );
        }

        function bindHotfixEvents() {
            var els = chatEls();

            els.form.off("submit").on("submit", function (e) {
                e.preventDefault();
                if (hotfixFile) {
                    sendCurrentFile();
                    return;
                }
                sendCurrentText();
            });

            els.fileInput.off("change").on("change", function () {
                var file = this.files && this.files[0] ? this.files[0] : null;
                if (!file) {
                    return;
                }
                hotfixFile = file;
                hotfixFileType = $(this).attr("data-type") || detectFileType(file);
                sendCurrentFile();
            });

            $(document).off("click", ".choose-file").on("click", ".choose-file", function (e) {
                e.preventDefault();
                e.stopPropagation();
                var dataType = $(this).data("type");
                var input = chatEls().fileInput;
                var acceptMap = {
                    photo: ".jpg,.jpeg,.png,.gif",
                    video: ".mp4,.mkv,.avi,.mpg,.mpeg,.mov,.3gp",
                    audio: ".mp3,.wav,.aac,.ogg,.flac,.m4a,.oga",
                    document: ".pdf,.doc,.docx,.gz,.zip,.rar,.7z,.ppt,.pptx,.svg,.tar,.txt,.csv"
                };
                hotfixFileType = dataType;
                input.attr("accept", acceptMap[dataType] || "");
                input.attr("data-type", dataType);
                input.trigger("click");
            });

            $(document).off("click.chatAttachHotfix").on("click.chatAttachHotfix", function (e) {
                if ($(e.target).closest(".chat-history__form").length) {
                    return;
                }
                closeAttachPanel();
            });

            els.textarea.off("input beforeinput keydown focus").on("input", resizeTextarea).on("beforeinput", function (e) {
                var originalEvent = e.originalEvent || e;
                if (window.matchMedia("(pointer: coarse)").matches &&
                    ["insertLineBreak", "insertParagraph"].indexOf(originalEvent.inputType) !== -1) {
                    e.preventDefault();
                    insertTextareaLineBreak(this);
                }
            }).on("focus", function () {
                setKeyboardOffset();
                var node = this;
                window.setTimeout(function () {
                    node.scrollIntoView({ block: "nearest", behavior: "smooth" });
                }, 120);
            }).on("keydown", function (e) {
                if (e.key !== "Enter") {
                    return;
                }

                if (window.matchMedia("(pointer: coarse)").matches) {
                    e.preventDefault();
                    var node = this;
                    insertTextareaLineBreak(node);
                    return;
                }

                if (!e.shiftKey) {
                    e.preventDefault();
                    els.form.trigger("submit");
                }
            });

            els.composerPanel.off("dragenter dragover dragleave drop")
                .on("dragenter dragover", function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    $(this).addClass("is-dragover");
                }).on("dragleave", function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    $(this).removeClass("is-dragover");
                }).on("drop", function (e) {
                    e.preventDefault();
                    $(this).removeClass("is-dragover");
                    // do NOT stopPropagation — let it bubble to .chat-history drop handler
                });
        }

        resizeTextarea();
        bindHotfixEvents();
        setKeyboardOffset();
        window.showLoader = function () {};
        window.closeLoader = function () {};
        window.activeUploadXhr = null;

        window.chatDropSend = function (file) {
            if (!file) return;
            hotfixFile = file;
            hotfixFileType = detectFileType(file);
            sendCurrentFile();
        };

        if (window.visualViewport) {
            window.visualViewport.addEventListener("resize", setKeyboardOffset);
            window.visualViewport.addEventListener("scroll", setKeyboardOffset);
        }
    })(window.jQuery);
</script>

{{-- Custom mobile pill bottom navigation for chats page --}}
@auth
<nav class="chat-bottom-nav-pill" aria-label="ناوبری اصلی">
    {{-- RTL: first child = right side --}}
    <a href="{{ route('dashboard') }}" class="cbn-item">
        <span class="cbn-icon">
            <img src="{{ asset('assets/img/icons/home-2.svg') }}" width="16" height="16" alt="" aria-hidden="true">
        </span>
        <span class="cbn-label">پیشخوان</span>
    </a>
    <a href="{{ route('competitions') }}" class="cbn-item">
        <span class="cbn-icon">
            <img src="{{ asset('assets/img/icons/chequered-flag.png') }}" width="16" height="16" alt="" aria-hidden="true">
        </span>
        <span class="cbn-label">مسابقات</span>
    </a>
    <a href="{{ route('chats') }}" class="cbn-item cbn-item--active" aria-current="page">
        <span class="cbn-icon">
            <img src="{{ asset('assets/img/icons/messages.svg') }}" width="16" height="16" alt="" aria-hidden="true">
        </span>
        <span class="cbn-label">پیام ها</span>
    </a>
    <a href="{{ route('dashboard.user.profile', auth()->user()->username) }}"
       class="cbn-item">
        <span class="cbn-icon">
            <img src="{{ asset('assets/img/icons/user-linear.svg') }}" width="16" height="16" alt="" aria-hidden="true">
        </span>
        <span class="cbn-label">پروفایل من</span>
    </a>
</nav>
@endauth

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Delegate custom hamburger → trigger sidebar open (JS lives in header2)
        var chatHamburger = document.getElementById('chatOpenMenuBtn');
        var realHamburger = document.getElementById('openMenuBtn');
        if (chatHamburger && realHamburger) {
            chatHamburger.addEventListener('click', function () {
                realHamburger.click();
            });
        }

        // Search button: toggle sidebar search input
        var cmhSearch = document.getElementById('cmhSearchBtn');
        if (cmhSearch) {
            cmhSearch.addEventListener('click', function () {
                var sidebarTop = document.querySelector('.sidebar__top');
                if (!sidebarTop) return;
                var visible = sidebarTop.style.display === 'block';
                if (visible) {
                    sidebarTop.style.display = 'none';
                } else {
                    sidebarTop.classList.remove('d-none', 'd-md-block');
                    sidebarTop.style.display = 'block';
                    var s = document.getElementById('chat-search');
                    if (s) s.focus();
                }
            });
        }

        // Sync theme assets in custom header on theme change
        var themeObserver = new MutationObserver(function () {
            var isDark = !document.body.classList.contains('light-mode');
            document.querySelectorAll('.chat-mobile-header .mobile-theme-asset').forEach(function (img) {
                var src = isDark ? img.dataset.srcDark : img.dataset.srcLight;
                if (src) img.src = src;
            });
        });
        themeObserver.observe(document.body, { attributes: true, attributeFilter: ['class'] });

        // Watch chat-history class directly — most reliable, no click-event timing issues
        var _mh = document.querySelector('.chat-mobile-header');
        var _bn = document.querySelector('.chat-bottom-nav-pill');
        var _ch = document.querySelector('.chat-history');

        function _chatHide() {
            if (_mh) _mh.style.setProperty('display', 'none', 'important');
            if (_bn) _bn.style.setProperty('display', 'none', 'important');
        }
        function _chatShow() {
            if (_mh) _mh.style.removeProperty('display');
            if (_bn) _bn.style.removeProperty('display');
        }

        // Native capture fires before any stopPropagation in the bubble chain.
        // Also manually sync DOM state because chats.js btn-menu handler is blocked
        // by a stopPropagation somewhere in the bubble chain.
        document.addEventListener('click', function(e) {
            if (e.target.closest('.btn-menu')) {
                _chatShow();
                if (_ch) _ch.classList.remove('chat-history--visible');
                var _sb = document.querySelector('.chat-main__body .sidebar');
                if (_sb) _sb.classList.add('active');
            }
        }, true);

        if (_ch) {
            new MutationObserver(function () {
                if (_ch.classList.contains('chat-history--visible')) {
                    _chatHide();
                } else {
                    _chatShow();
                }
            }).observe(_ch, { attributes: true, attributeFilter: ['class'] });
        }

        // Initial state on page load
        if (_ch && _ch.classList.contains('chat-history--visible')) {
            _chatHide();
        } else if (window.innerWidth <= 768 && new URLSearchParams(window.location.search).get('chat_id')) {
            _chatHide();
        }
    });
</script>
</body>
</html>
