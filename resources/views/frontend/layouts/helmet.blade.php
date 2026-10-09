    <head>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <style>
            :root {
                --bg-color: #0c0c0e;
                --text-color-primary: #ffffff;
                --text-color-muted: #a1a1aa;
                --accent-color: #F10039;
                --banner-bg: linear-gradient(135deg, #161920 0%, #0b0c10 100%);
                --shape-pink-opacity: 0.05;
                --shape-green-opacity: 0.03;
                --font-family: 'Vazirmatn', sans-serif;
                --font-family-yekan: "Yekan Bakh FaNum VF", YekanBakh, Tahoma, sans-serif;
                --fw-light: 325;
                --fw-regular: 450;
                --fw-semibold: 600;
                --fw-bold: 725;
                --card-bg-gradient: linear-gradient(180deg, rgba(241, 0, 57, 0.12) 1%, rgba(0, 0, 0, 0.20) 100%);
                --card-solid-fallback: #131316;
                --card-border: rgba(255, 255, 255, 0.04);
                --title-dark: linear-gradient(90deg, #FFF 0%, #868686 100%);
                --footer-bg: linear-gradient(to bottom right, rgba(117, 98, 156, 0.08) 0%, var(--background, rgba(10, 11, 13, 0.08)) 50%) bottom right / 50% 50% no-repeat, linear-gradient(to bottom left, rgba(117, 98, 156, 0.08) 0%, var(--background, rgba(10, 11, 13, 0.08)) 50%) bottom left / 50% 50% no-repeat, linear-gradient(to top left, rgba(117, 98, 156, 0.08) 0%, var(--background, rgba(10, 11, 13, 0.08)) 50%) top left / 50% 50% no-repeat, linear-gradient(to top right, rgba(117, 98, 156, 0.08) 0%, var(--background, rgba(10, 11, 13, 0.08)) 50%) top right / 50% 50% no-repeat, var(--background, #0A0B0D);
                --footer-header: #F7F7F7;
                --footer-border-color: #373A41;
            }

            body.light-mode {
                --bg-color: #ffffff;
                --text-color-primary: #1f2937;
                --text-color-muted: #4b5563;
                --accent-color: #be123c;
                --banner-bg: linear-gradient(135deg, #e2e8f0 0%, #f1f5f9 100%);
                --shape-pink-opacity: 0.6;
                --shape-green-opacity: 0.4;
                --card-bg-gradient: linear-gradient(180deg, rgba(241, 0, 57, 0.06) 1%, rgba(0, 0, 0, 0.03) 100%);
                --card-solid-fallback: #f9fafb;
                --card-border: rgba(0, 0, 0, 0.05);
                --title-dark: linear-gradient(90deg, #1f2937 0%, #6b7280 100%);
                --footer-bg: linear-gradient(to bottom right, rgba(117, 98, 156, 0.08) 0%, var(--background, rgba(255, 255, 255, 0.08)) 50%) bottom right / 50% 50% no-repeat, linear-gradient(to bottom left, rgba(117, 98, 156, 0.08) 0%, var(--background, rgba(255, 255, 255, 0.08)) 50%) bottom left / 50% 50% no-repeat, linear-gradient(to top left, rgba(117, 98, 156, 0.08) 0%, var(--background, rgba(255, 255, 255, 0.08)) 50%) top left / 50% 50% no-repeat, linear-gradient(to top right, rgba(117, 98, 156, 0.08) 0%, var(--background, rgba(255, 255, 255, 0.08)) 50%) top right / 50% 50% no-repeat, var(--background, #FFF);

                --footer-header: #181D27;
                --footer-border-color: #D5D7DA;



            }

            html {
                overflow-x: hidden !important;
                overflow-x: clip !important;
                max-width: 100vw !important;
                width: 100% !important;
                -webkit-text-size-adjust: 100% !important;
                text-size-adjust: 100% !important;
                overscroll-behavior-x: none;
            }

            body {
                background-color: var(--bg-color);
                color: var(--text-color-primary);
                font-family: var(--font-family);
                transition: background-color 0.3s ease, color 0.3s ease;
                overflow-x: hidden !important;
                overflow-x: clip !important;
                max-width: 100vw !important;
                width: 100% !important;
                -webkit-text-size-adjust: 100% !important;
                text-size-adjust: 100% !important;
                overscroll-behavior-x: none;
            }

            /* Prevent Android Chrome Font Boosting from auto-enlarging fonts and blowing out layout */
            html * {
                max-height: 1000000em;
            }

            /* Ensure closed mobile sidebar never leaks into mobile layout viewport */
            .mobile-sidebar:not(.open) {
                display: none !important;
                visibility: hidden !important;
                pointer-events: none !important;
            }

            .theme-switcher {
                position: fixed;
                top: 20px;
                left: 20px;
                z-index: 1000;
            }

            .top-nav-path {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                gap: 8px;
                font-size: 14px;
                color: var(--text-color-muted);
                margin-bottom: 20px;
            }

            .shape-wrapper-pink {
                position: absolute;
                right: -120px;
                top: 320px;
                z-index: -1;
                pointer-events: none;
                opacity: var(--svg-pink-opacity);
                transition: opacity 0.3s ease;
            }

            .shape-wrapper-green {
                position: absolute;
                left: -200px;
                bottom: -150px;
                z-index: -1;
                pointer-events: none;
                opacity: var(--svg-green-opacity);
                transition: opacity 0.3s ease;
            }

            .top-nav-path a {
                color: var(--text-color-muted);
                text-decoration: none;
                transition: color 0.2s;
            }

            .top-nav-path a:hover {
                color: var(--accent-color);
            }

            .hero-banner-container {
                position: relative;
                width: 100%;
                margin-bottom: 60px;
                /*border-radius: 50px;*/
                overflow: hidden;
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            }

            .hero-banner-img {
                width: 100%;
                height: auto;
                display: block;
                object-fit: cover;
                transition: opacity 0.3s ease;
            }

            .section-title {
                font-family: var(--Font-family-font-family-display, var(--font-family-display), var(--font-family));
                font-size: 36px;
                font-style: normal;
                font-weight: 600;
                line-height: 44px;
                letter-spacing: -0.72px;
                margin-bottom: 24px;
                color: var(--text-color-primary);
                text-align: right;
                background: var(--title-dark);
                -webkit-background-clip: text;
                background-clip: text;
                -webkit-text-fill-color: transparent;
            }

            .section-desc {
                font-family: var(--Font-family-font-family-body, var(--font-family-body), var(--font-family));
                font-size: 16px;
                font-style: normal;
                font-weight: 325;
                line-height: 24px;
                color: var(--text-color-muted);
                text-align: justify;
                text-align: right;
            }

            .shape-pink {
                position: absolute;
                width: 600px;
                height: 600px;
                background: radial-gradient(circle, rgba(252, 231, 243, 1) 0%, rgba(252, 231, 243, 0) 70%);
                right: -100px;
                top: 400px;
                z-index: -1;
                opacity: var(--shape-pink-opacity);
                pointer-events: none;
                transition: opacity 0.3s;
            }

            .shape-green {
                position: absolute;
                width: 400px;
                height: 400px;
                background: radial-gradient(circle, rgba(240, 253, 244, 1) 0%, rgba(240, 253, 244, 0) 70%);
                left: -100px;
                bottom: -50px;
                z-index: -1;
                opacity: var(--shape-green-opacity);
                pointer-events: none;
                transition: opacity 0.3s;
            }

            .asymmetric-section {
                position: relative;
                margin-bottom: 50px;
                padding: 10px 0;
            }

            .asymmetric-section .section-title {
                background: var(--title-dark);
                -webkit-background-clip: text;
                background-clip: text;
                -webkit-text-fill-color: transparent;
                text-align: center;
                width: 50%;
            }

            .border-accent-right {
                border-right: 3px solid var(--accent-color);
                height: 144px;
                padding-right: 20px;
            }
            .border-accent-right .section-desc{
                padding-right: 1rem;
            }
            .grid-section-title {
                text-align: center;
                font-size: 36px;
                font-weight: 700;
                margin-top: 80px;
                margin-bottom: 40px;
                background: var(--title-dark, linear-gradient(90deg, #FFF 0%, #868686 100%));
                -webkit-background-clip: text;
                background-clip: text;
                -webkit-text-fill-color: transparent;
            }

            .feature-card {
                border: 1px solid var(--card-border);
                border-radius: 24px;
                height: 100%;
                display: flex;
                flex-direction: column;
                align-items: center;
                transition: transform 0.3s ease, box-shadow 0.3s ease;
            }

            .feature-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 15px 30px rgba(241, 0, 57, 0.08);
            }

            .feature-img-wrapper {
                width: 100%;
                border-radius: 16px;
                overflow: hidden;
                margin-bottom: 20px;
                aspect-ratio: 1.15 / 1;
            }

            .feature-img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .feature-card .card-desc {
                font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF", var(--font-family));
                font-size: 16px;
                font-style: normal;
                font-weight: 325;
                line-height: 24px;
                color: var(--text-color-primary);
                text-align: center;
                margin: 0;
                padding: 0 8px 10px;
                opacity: 0.9;
            }
        </style>

        <meta charset="utf-8">
        <meta name="author" content="atorit">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
        <title>{{config('app.name')}} - @yield('title',config('app.excerpt'))</title>
        <meta name="description" content="{{config('app.description')}}" />
        <meta name="csrf-token" content="{{csrf_token()}}" />
        <link rel="manifest" href="./manifest.json" />
        <link rel="shortcut icon" href="{{config('app.favicon')}}" type="image/x-icon" />
        <link rel="apple-touch-icon" sizes="512x512" href="{{asset('assets/img/icon-512.png')}}" />
        <link rel="apple-touch-icon" sizes="192x192" href="{{asset('assets/img/icon-192.png')}}" />
        <link rel="apple-touch-icon-precomposed" href="{{asset('assets/img/icon-192.png')}}" />
        <link rel="icon" sizes="192x192" href="{{asset('assets/img/icon-192.png')}}" />
        <meta property="og:site_name" content="{{config('app.name')}}" />
        <link href="{{asset('assets/admin/plugins/web-fonts/icons.css')}}" rel="stylesheet"/>

        <meta property="og:title" content="{{config('app.name')}}" />
        <meta property="og:image" content="{{config('app.logo')}}" />
        <meta property="og:url" content="{{config('app.url')}}" />
        <meta property="article:author" content="https://atorit.com" />
        <!-- Main Style -->
        {{-- Header Scripts --}}
        <script src="{{asset('assets/js/header.js')}}"></script>
    {{--    <script src="{{asset('assets/admin/plugins/bootstrap/js/bootstrap.min.js')}}"></script>--}}
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

        <link href="{{ asset('assets/css/dropzone.css') }}" rel="stylesheet" type="text/css">
        <script src="{{ asset('assets/js/dropzone.js') }}" type="text/javascript"></script>

        <link rel="stylesheet" type="text/css"
        href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

        <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/js/toastr.min.js"></script>
        <!-- Global site tag (gtag.js) - Google Analytics -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=UA-229607839-1"></script>

        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;700;900&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link href="{{mix('assets/css/style.css')}}" rel="stylesheet">
        <!--  Google Search console -->
            {!! get_search_console_meta() !!}

        <!--  Google Analytics -->
        <script>
            {{ get_analytics_meta() }}
        </script>

        <style>
            /* ==========================================
                       3. Floating Chat Container (Screenshot Exact Style)
                       ========================================== */
            .floating-chat-container {
                position: fixed;
                bottom: 0;
                right: 20px;
                width: 330px;
                background-color: var(--bg-card);
                border: 1px solid var(--border-color);
                border-bottom: none;
                border-top-left-radius: 20px;
                border-top-right-radius: 20px;
                box-shadow: var(--box-shadow);
                z-index: 9998;
                overflow: hidden;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }

            /* Collapsed State */
            .floating-chat-container.collapsed .chat-body {
                display: none;
            }

            /* Drawer Header */
            .chat-header {
                background-color: var(--bg-card);
                padding: 14px 18px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                cursor: pointer;
                user-select: none;
                border-bottom: 1px solid var(--border-color);
            }

            .chat-header-title {
                font-weight: 700;
                font-size: 16px;
                display: flex;
                align-items: center;
                gap: 10px;
                color: var(--text-primary);
            }

            .chat-header-title i {
                font-size: 13px;
                color: var(--text-muted);
                transition: transform 0.3s ease;
            }

            .floating-chat-container.collapsed .chat-header-title i {
                transform: rotate(180deg);
            }

            /* Body & Layout */
            .chat-body {
                height: 420px;
                display: flex;
                flex-direction: column;
                background-color: var(--bg-card);
            }

            .chat-view {
                display: flex;
                flex-direction: column;
                height: 100%;
            }

            .chat-view.hidden {
                display: none;
            }

            /* Chat Item List (Matches image_4cefdf.png) */
            .chat-list {
                overflow-y: auto;
                flex-grow: 1;
                padding: 10px;
            }

            /* Custom Scrollbar */
            .chat-list::-webkit-scrollbar, .messages-list::-webkit-scrollbar {
                width: 5px;
            }
            .chat-list::-webkit-scrollbar-thumb, .messages-list::-webkit-scrollbar-thumb {
                background: var(--border-color);
                border-radius: 10px;
            }

            .chat-item {
                display: flex;
                align-items: center;
                padding: 10px 12px;
                border-radius: 14px;
                margin-bottom: 6px;
                cursor: pointer;
                transition: background-color 0.2s ease, transform 0.1s ease;
                position: relative;
            }

            .chat-item:hover {
                background-color: var(--bg-chat-active);
            }

            .chat-item.active {
                background-color: var(--bg-chat-active);
            }

            .chat-item-avatar {
                width: 44px;
                height: 44px;
                border-radius: 50%;
                object-fit: cover;
                margin-left: 12px;
                flex-shrink: 0;
            }

            .chat-item-info {
                flex-grow: 1;
                overflow: hidden;
            }

            .chat-item-name {
                font-size: 13px;
                font-weight: 700;
                color: var(--text-primary);
                margin-bottom: 3px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .chat-item-lastmsg {
                font-size: 11px;
                color: var(--text-muted);
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .chat-item-time {
                font-size: 10px;
                color: var(--text-muted);
                white-space: nowrap;
                margin-right: 8px;
                align-self: flex-start;
                margin-top: 2px;
            }

            /* Conversation Thread View (Matches image_4cf096.png) */
            .messages-header {
                padding: 10px 14px;
                display: flex;
                align-items: center;
                gap: 10px;
                border-bottom: 1px solid var(--border-color);
                background-color: var(--bg-chat-header);
            }

            .btn-back-chats {
                background: none;
                border: none;
                color: var(--text-primary);
                cursor: pointer;
                font-size: 14px;
                padding: 4px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .btn-back-chats:hover {
                color: var(--accent-pink);
            }

            .messages-list {
                flex-grow: 1;
                overflow-y: auto;
                padding: 12px;
                display: flex;
                flex-direction: column;
                gap: 10px;
                background-color: var(--bg-card);
            }

            .msg-bubble {
                max-width: 82%;
                padding: 10px 14px;
                border-radius: 14px;
                font-size: 12px;
                line-height: 1.6;
                position: relative;
                word-wrap: break-word;
            }

            .msg-sent {
                align-self: flex-end;
                background-color: var(--bg-chat-sent);
                color: var(--chat-sent-text);
                border-bottom-left-radius: 3px;
                font-weight: 500;
            }

            .msg-received {
                align-self: flex-start;
                background-color: var(--bg-chat-received);
                color: var(--chat-recv-text);
                border-bottom-right-radius: 3px;
            }

            .msg-time {
                font-size: 9px;
                opacity: 0.8;
                margin-top: 4px;
                text-align: left;
                direction: ltr;
            }

            /* Send Message Input Bar */
            .chat-input-area {
                padding: 10px;
                border-top: 1px solid var(--border-color);
                display: flex;
                align-items: center;
                gap: 8px;
                background-color: var(--bg-chat-header);
            }

            .chat-input-area input {
                flex-grow: 1;
                border-radius: 25px;
                border: 1px solid var(--border-color);
                padding: 8px 16px;
                font-size: 12px;
                background-color: var(--bg-card);
                color: var(--text-primary);
                outline: none;
                transition: border-color 0.2s ease;
            }

            .chat-input-area input:focus {
                border-color: var(--accent-pink);
            }

            .chat-input-area button {
                border: none;
                background: transparent;
                color: var(--accent-pink);
                font-size: 15px;
                cursor: pointer;
                padding: 6px 10px;
                transition: transform 0.2s ease;
            }

            .chat-input-area button:hover {
                transform: scale(1.1);
            }

            /* ==========================================
               4. Responsive Adjustments
               ========================================== */
            @media (max-width: 768px) {
                .floating-chat-container {
                    right: 12px;
                    left: 12px;
                    width: auto;
                    border-radius: 16px 16px 0 0;
                }

                .theme-toggle-wrapper {
                    right: 16px;
                    bottom: 60px;
                }

                .dashboard-main-container {
                    flex-direction: column;
                    margin-top: 4rem !important;
                    padding: 0 10px;
                }
            }
            /* ==========================================================================
       THEME VARIABLES (Light and Dark Mode Setup)
       ========================================================================== */
            :root {
                --chat-bg: #13151b;
                --chat-card-bg: #1a1d26;
                --chat-border: #23273a;
                --chat-text: #ffffff;
                --chat-text-muted: #8b92a5;
                --chat-hover: #1e2230;

                --chat-primary: #10b981;
                --chat-accent: #f10039;

                --msg-sent-bg: #00c853;
                --msg-sent-text: #ffffff;
                --msg-received-bg: #1e222d;
                --msg-received-text: #f3f4f6;

                --glass-bg: rgba(22, 25, 34, 0.75);
                --glass-border: rgba(255, 255, 255, 0.08);
                --glass-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
            }

            /* Light Theme Overrides */
            body.light-theme, [data-theme="light"] {
                --chat-bg: #ffffff;
                --chat-card-bg: #f8f9fa;
                --chat-border: #e5e7eb;
                --chat-text: #111827;
                --chat-text-muted: #6b7280;
                --chat-hover: #f3f4f6;

                --msg-sent-bg: #10b981;
                --msg-sent-text: #ffffff;
                --msg-received-bg: #e5e7eb;
                --msg-received-text: #1f2937;

                --glass-bg: rgba(255, 255, 255, 0.8);
                --glass-border: rgba(0, 0, 0, 0.1);
                --glass-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            }

            /* ==========================================================================
               1. DESKTOP TRIGGER BUTTON (Bottom-Right Floating Pill)
               ========================================================================== */
            .desktop-chat-trigger {
                width: 260px;
                justify-content: space-between;
                position: fixed;
                bottom: 0;
                z-index: 9990;
                background: var(--chat-bg);
                border: 1px solid var(--chat-border);
                border-bottom: none;
                border-radius: 16px 16px 0 0;
                padding: 10px 16px;
                display: flex;
                align-items: center;
                gap: 12px;
                cursor: pointer;
                box-shadow: var(--glass-shadow);
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                direction: rtl;
                border-radius: 28px 28px 0 0;
                border: 0.5px solid var(--footer-border-color);
                background: var(--coins-bg);
            }


            .desktop-chat-trigger .trigger-title {
                font-size: 15px;
                font-weight: 700;
                color: var(--chat-text);
            }

            .desktop-chat-trigger .unread-dot-badge {
                color: #F10039;
                font-size: 11px;
                font-weight: 600;
                padding: 2px 8px;
                border-radius: 12px;
            }

            /* ==========================================================================
               2. MOBILE GLASS BUTTON BAR
               ========================================================================== */
            .mobile-glass-bar {
                position: fixed;
                bottom: 15px;
                left: 50%;
                transform: translateX(-50%);
                z-index: 9990;
                direction: rtl;
            }

            .glass-tab-btn {
                background: var(--glass-bg);
                backdrop-filter: blur(16px);
                -webkit-backdrop-filter: blur(16px);
                border: 1px solid var(--glass-border);
                box-shadow: var(--glass-shadow);
                color: var(--chat-text);
                padding: 8px 20px;
                border-radius: 30px;
                display: flex;
                align-items: center;
                gap: 8px;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
            }

            .glass-tab-btn .badge-count {
                background: var(--chat-accent);
                color: #fff;
                border-radius: 50%;
                width: 18px;
                height: 18px;
                font-size: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            /* ==========================================================================
               3. FLOATING CHAT DRAWER CONTAINER
               ========================================================================== */
            /*.chat-main.floating-drawer {*/
            /*    position: fixed;*/
            /*    bottom: 0;*/
            /*    width: 380px;*/
            /*    height: 560px;*/
            /*    background: var(--chat-bg);*/
            /*    border: 1px solid var(--chat-border);*/
            /*    border-radius: 16px 16px 0 0;*/
            /*    box-shadow: var(--glass-shadow);*/
            /*    z-index: 9995;*/
            /*    direction: rtl;*/
            /*    display: flex;*/
            /*    flex-direction: column;*/
            /*    overflow: hidden;*/

            /*    !* Animation state *!*/
            /*    transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.25s ease;*/
            /*    transform: translateY(105%);*/
            /*    opacity: 0;*/
            /*    pointer-events: none;*/
            /*}*/

            /*.chat-main.floating-drawer.is-open {*/
            /*    transform: translateY(0);*/
            /*    opacity: 1;*/
            /*    pointer-events: auto;*/
            /*}*/

            /*!* Layout setup *!*/
            /*.chat-main__body {*/
            /*    display: flex;*/
            /*    width: 100%;*/
            /*    height: 100%;*/
            /*    position: relative;*/
            /*    overflow: hidden;*/
            /*}*/

            /*!* Sidebar & Conversations View *!*/
            /*.sidebar {*/
            /*    width: 100%;*/
            /*    height: 100%;*/
            /*    display: flex;*/
            /*    flex-direction: column;*/
            /*    background: var(--chat-bg);*/
            /*    transition: transform 0.3s ease;*/
            /*    position: absolute;*/
            /*    inset: 0;*/
            /*    z-index: 2;*/
            /*}*/

            /*.drawer-header-bar {*/
            /*    display: flex;*/
            /*    align-items: center;*/
            /*    justify-content: space-between;*/
            /*    padding: 12px 16px;*/
            /*    border-bottom: 1px solid var(--chat-border);*/
            /*    background: var(--chat-card-bg);*/
            /*}*/

            /*.drawer-header-bar .description {*/
            /*    display: flex;*/
            /*    align-items: center;*/
            /*    gap: 8px;*/
            /*    font-weight: 700;*/
            /*    font-size: 14px;*/
            /*    color: var(--chat-text);*/
            /*}*/

            /*.btn-close-drawer {*/
            /*    background: none;*/
            /*    border: none;*/
            /*    color: var(--chat-text-muted);*/
            /*    cursor: pointer;*/
            /*    font-size: 14px;*/
            /*}*/

            /*!* Sidebar Top & Search *!*/
            /*.sidebar__top {*/
            /*    padding: 10px 16px;*/
            /*}*/

            .sidebar__top input {
                width: 100%;
                background: var(--chat-card-bg);
                border: 1px solid var(--chat-border);
                border-radius: 20px;
                padding: 8px 14px;
                color: var(--chat-text);
                font-size: 12px;
                outline: none;
            }

            #chat-search-box {
                position: absolute;
                top: 100%;
                right: 16px;
                left: 16px;
                background: var(--chat-card-bg);
                border: 1px solid var(--chat-border);
                border-radius: 8px;
                z-index: 10;
                display: none;
                max-height: 200px;
                overflow-y: auto;
            }

            /* User Card Items */
            .user-list {
                flex: 1;
                overflow-y: auto;
            }

            .user-card {
                display: flex;
                align-items: center;
                padding: 12px 16px;
                gap: 12px;
                cursor: pointer;
                transition: background 0.2s ease;
                /*border-bottom: 1px solid var(--chat-border);*/
            }

            .user-card:hover, .user-card.active {
                /*background: var(--chat-hover);*/
            }

            .user-card__img img {
                width: 42px;
                height: 42px;
                border-radius: 50%;
                object-fit: cover;
            }

            .user-card__info {
                flex: 1;
                overflow: hidden;
            }

            .user-card__info .username {
                font-size: 13px;
                font-weight: 600;
                color: var(--chat-text);
                margin: 0;
            }

            .user-card__info .last-message {
                font-size: 11px;
                color: var(--chat-text-muted);
                display: block;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                margin-top: 2px;
            }

            .user-card__count .unread {
                background: var(--chat-accent);
                color: #fff;
                font-size: 10px;
                border-radius: 50%;
                padding: 2px 6px;
            }

            /*!* ==========================================================================*/
            /*   4. CHAT HISTORY THREAD VIEW*/
            /*   ========================================================================== *!*/
            /*.chat-history {*/
            /*    position: absolute;*/
            /*    inset: 0;*/
            /*    width: 100%;*/
            /*    height: 100%;*/
            /*    background: var(--chat-bg);*/
            /*    display: flex;*/
            /*    flex-direction: column;*/
            /*    z-index: 1;*/
            /*    transition: transform 0.3s ease;*/
            /*    transform: translateX(-100%);*/
            /*}*/

            /*.chat-main.view-thread .sidebar {*/
            /*    transform: translateX(100%);*/
            /*}*/

            /*.chat-main.view-thread .chat-history {*/
            /*    transform: translateX(0);*/
            /*    z-index: 3;*/
            /*}*/

            /*!* Thread Header *!*/
            /*.chat-history__header {*/
            /*    display: flex;*/
            /*    align-items: center;*/
            /*    justify-content: space-between;*/
            /*    padding: 10px 14px;*/
            /*    background: var(--chat-card-bg);*/
            /*    border-bottom: 1px solid var(--chat-border);*/
            /*}*/

            /*.chat-history__header .user-info {*/
            /*    display: flex;*/
            /*    align-items: center;*/
            /*    gap: 10px;*/
            /*}*/

            /*.btn-back-to-list {*/
            /*    background: none;*/
            /*    border: none;*/
            /*    color: var(--chat-text);*/
            /*    font-size: 16px;*/
            /*    cursor: pointer;*/
            /*}*/

            /*.chat-history__header img {*/
            /*    width: 36px;*/
            /*    height: 36px;*/
            /*    border-radius: 50%;*/
            /*}*/

            /*.chat-history__header h2 {*/
            /*    font-size: 13px;*/
            /*    font-weight: 700;*/
            /*    color: var(--chat-text);*/
            /*    margin: 0;*/
            /*}*/

            /*!* Messages Body *!*/
            /*.chat-history__body {*/
            /*    flex: 1;*/
            /*    padding: 14px;*/
            /*    overflow-y: auto;*/
            /*    display: flex;*/
            /*    flex-direction: column;*/
            /*    gap: 10px;*/
            /*}*/

            /*.chat-card {*/
            /*    max-width: 80%;*/
            /*    padding: 8px 12px;*/
            /*    border-radius: 12px;*/
            /*    font-size: 12px;*/
            /*    line-height: 1.5;*/
            /*    word-break: break-word;*/
            /*}*/

            /*.chat-card.me {*/
            /*    align-self: flex-start;*/
            /*    background: var(--msg-sent-bg);*/
            /*    color: var(--msg-sent-text);*/
            /*    border-bottom-right-radius: 2px;*/
            /*}*/

            /*.chat-card.user {*/
            /*    align-self: flex-end;*/
            /*    background: var(--msg-received-bg);*/
            /*    color: var(--msg-received-text);*/
            /*    border-bottom-left-radius: 2px;*/
            /*}*/

            /*.chat-card .date {*/
            /*    font-size: 9px;*/
            /*    opacity: 0.7;*/
            /*    display: block;*/
            /*    text-align: left;*/
            /*    margin-top: 3px;*/
            /*}*/

            /*!* Form Area *!*/
            /*.chat-history__form {*/
            /*    padding: 10px;*/
            /*    background: var(--chat-card-bg);*/
            /*    border-top: 1px solid var(--chat-border);*/
            /*}*/

            /*.chat-history__form form {*/
            /*    display: flex;*/
            /*    align-items: center;*/
            /*    gap: 8px;*/
            /*}*/

            /*.input-wrapper {*/
            /*    flex: 1;*/
            /*}*/

            /*.input-message {*/
            /*    width: 100%;*/
            /*    background: var(--chat-bg);*/
            /*    border: 1px solid var(--chat-border);*/
            /*    color: var(--chat-text);*/
            /*    border-radius: 20px;*/
            /*    padding: 8px 12px;*/
            /*    font-size: 12px;*/
            /*    resize: none;*/
            /*    outline: none;*/
            /*}*/

            /*.btn-attach, .btn-submit-send {*/
            /*    background: none;*/
            /*    border: none;*/
            /*    color: var(--chat-text-muted);*/
            /*    cursor: pointer;*/
            /*    display: flex;*/
            /*    align-items: center;*/
            /*}*/

            /*.btn-submit-send {*/
            /*    color: var(--chat-primary);*/
            /*}*/

            /* ==========================================================================
               5. MOBILE RESPONSIVE OVERRIDES
               ========================================================================== */
            @media (max-width: 767px) {
                .chat-main.floating-drawer {
                    right: 0;
                    left: 0;
                    bottom: 0;
                    width: 100%;
                    height: 100%;
                    border-radius: 0;
                    border: none;
                }
            }
            </style>
    {{--           .leaderboard-header {--}}
    {{--               text-align: center;--}}
    {{--               margin-top: 60px;--}}
    {{--               margin-bottom: 30px;--}}
    {{--           }--}}

    {{--        .leaderboard-title {--}}
    {{--            font-size: 64px;--}}
    {{--            background: linear-gradient(90deg, #FFFFFF 0%, #868686 100%);--}}
    {{--            -webkit-background-clip: text;--}}
    {{--            background-clip: text;--}}
    {{--            -webkit-text-fill-color: transparent;--}}
    {{--            display: inline-block;--}}
    {{--            font-weight: 900;--}}
    {{--            margin-bottom: 25px;--}}
    {{--            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.15);--}}

    {{--            @media (max-width: 1024px) {--}}
    {{--                font-size: 42px;--}}
    {{--            }--}}

    {{--            @media (max-width: 768px) {--}}
    {{--                font-size: 32px;--}}
    {{--            }--}}
    {{--        }--}}

    {{--        // ---- Filter Controls ------}}
    {{--           .filters-row {--}}
    {{--               display: flex;--}}
    {{--               justify-content: center;--}}
    {{--               align-items: center;--}}
    {{--               gap: 12px;--}}
    {{--               max-width: 1100px;--}}
    {{--               margin: 0 auto 20px auto;--}}
    {{--               flex-wrap: wrap;--}}
    {{--               padding: 0 20px;--}}

    {{--               @media (max-width: 768px) {--}}
    {{--                   flex-direction: column;--}}
    {{--               }--}}
    {{--           }--}}

    {{--        .search-container {--}}
    {{--            position: relative;--}}
    {{--            flex: 1;--}}
    {{--            min-width: 280px;--}}
    {{--            max-width: 800px;--}}
    {{--        }--}}

    {{--        .search-input {--}}
    {{--            width: 100%;--}}
    {{--            height: 44px;--}}
    {{--            padding: 8px 50px 8px 16px;--}}
    {{--            border-radius: 8px;--}}
    {{--            background: var(--glass-bg);--}}
    {{--            border: 1px solid var(--border-color);--}}
    {{--            color: var(--text-main);--}}
    {{--            backdrop-filter: blur(8px);--}}
    {{--            transition: all 0.3s ease;--}}
    {{--            outline: none;--}}
    {{--            font-family: inherit;--}}
    {{--            font-size: 0.95rem;--}}

    {{--            &::placeholder {--}}
    {{--                color: var(--text-muted);--}}
    {{--            }--}}

    {{--            &:focus {--}}
    {{--                background-color: var(--bg-card-front);--}}
    {{--                border-color: var(--accent-pink);--}}
    {{--                box-shadow: 0 0 15px rgba(214, 28, 78, 0.2);--}}
    {{--            }--}}
    {{--        }--}}

    {{--        .search-input-icon {--}}
    {{--            position: absolute;--}}
    {{--            right: 16px;--}}
    {{--            top: 50%;--}}
    {{--            transform: translateY(-50%);--}}
    {{--            color: var(--text-muted);--}}
    {{--            font-size: 1.1rem;--}}
    {{--            pointer-events: none;--}}
    {{--        }--}}

    {{--        // ---- Filter Select ------}}
    {{--           .filter-select {--}}
    {{--               display: flex;--}}
    {{--               width: 186px;--}}
    {{--               height: 44px;--}}
    {{--               padding: 8px 40px 8px 16px;--}}
    {{--               justify-content: flex-end;--}}
    {{--               align-items: center;--}}
    {{--               gap: 8px;--}}
    {{--               border-radius: 12px;--}}
    {{--               background: var(--glass-bg);--}}
    {{--               border: 1px solid var(--border-color);--}}
    {{--               color: var(--text-main);--}}
    {{--               font-family: var(--font-family-body, "Vazirmatn");--}}
    {{--               font-size: 16px;--}}
    {{--               font-weight: 325;--}}
    {{--               line-height: 24px;--}}
    {{--               cursor: pointer;--}}
    {{--               appearance: none;--}}
    {{--               -webkit-appearance: none;--}}
    {{--               -moz-appearance: none;--}}
    {{--               backdrop-filter: blur(8px);--}}
    {{--               transition: all 0.2s ease-in-out;--}}

    {{--           // Custom chevron icon--}}
    {{--           background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%239CA3AF' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19.5 8.25l-7.5 7.5-7.5-7.5'/%3E%3C/svg%3E");--}}
    {{--               background-repeat: no-repeat;--}}
    {{--               background-position: left 14px center;--}}
    {{--               background-size: 16px;--}}

    {{--               @media (max-width: 768px) {--}}
    {{--                   width: 100%;--}}
    {{--               }--}}

    {{--               &:focus {--}}
    {{--                   border-color: rgba(255, 255, 255, 0.2);--}}
    {{--                   box-shadow: none;--}}
    {{--                   outline: none;--}}
    {{--               }--}}

    {{--               &:hover {--}}
    {{--                   background-color: rgba(27, 27, 34, 0.6);--}}
    {{--                   border-color: rgba(255, 255, 255, 0.15);--}}
    {{--               }--}}

    {{--               option {--}}
    {{--                   background-color: #16161A;--}}
    {{--                   color: #D1D5DB;--}}
    {{--               }--}}
    {{--           }--}}

    {{--        // ---- Podium (Top 3) ------}}
    {{--                               .podium-container {--}}
    {{--                                   margin-top: 90px;--}}
    {{--                                   margin-bottom: 50px;--}}

    {{--                                   @media (max-width: 768px) {--}}
    {{--                                       display: flex;--}}
    {{--                                       flex-direction: column;--}}
    {{--                                       gap: 50px;--}}
    {{--                                   }--}}
    {{--                               }--}}

    {{--        .platform-box {--}}
    {{--            position: relative;--}}
    {{--            width: 100%;--}}
    {{--            display: flex;--}}
    {{--            flex-direction: column;--}}
    {{--            align-items: center;--}}
    {{--        }--}}

    {{--        .avatar-wrapper {--}}
    {{--            position: relative;--}}
    {{--            margin-bottom: 25px;--}}
    {{--            z-index: 3;--}}
    {{--        }--}}

    {{--        .avatar-circle {--}}
    {{--            width: 115px;--}}
    {{--            height: 115px;--}}
    {{--            border-radius: 50%;--}}
    {{--            object-fit: cover;--}}
    {{--            padding: 4px;--}}
    {{--            background: var(--bg-card-front);--}}
    {{--            transition: transform 0.3s ease, box-shadow 0.3s;--}}
    {{--        }--}}

    {{--        // Rank Glow Rings--}}
    {{--           .rank-1-glow {--}}
    {{--               border-radius: 200px;--}}
    {{--               border: 6px solid rgba(255, 215, 0, 0.50);--}}
    {{--               box-shadow: 0 4px 55px 10px rgba(227, 240, 113, 0.30);--}}
    {{--           }--}}

    {{--        .rank-2-glow {--}}
    {{--            border-radius: 200px;--}}
    {{--            border: 6px solid #C0C0C0;--}}
    {{--            box-shadow: 0 4px 55px 10px rgba(192, 192, 192, 0.20);--}}
    {{--        }--}}

    {{--        .rank-3-glow {--}}
    {{--            border-radius: 200px;--}}
    {{--            border: 6px solid #CD7F32;--}}
    {{--            box-shadow: 0 4px 55px 10px rgba(205, 127, 50, 0.20);--}}
    {{--        }--}}

    {{--        .player-name {--}}
    {{--            font-size: 1.3rem;--}}
    {{--            font-weight: 700;--}}
    {{--            margin-bottom: 15px;--}}
    {{--            color: var(--text-main);--}}
    {{--            z-index: 3;--}}
    {{--        }--}}

    {{--        // ---- Podium 3D Block ------}}
    {{--                        .podium-block {--}}
    {{--                            position: relative;--}}
    {{--                            width: 100%;--}}
    {{--                            z-index: 1;--}}
    {{--                        }--}}

    {{--        .podium-block-front {--}}
    {{--            background: linear-gradient(180deg, #392025 0%, #23181A 37.37%, #0A0B0D 82.23%);--}}
    {{--            height: 240px;--}}
    {{--            width: 100%;--}}
    {{--            text-align: center;--}}
    {{--            border-radius: 0 0 8px 8px;--}}
    {{--            border-top: 1px solid var(--border-color);--}}
    {{--            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);--}}
    {{--            display: flex;--}}
    {{--            flex-direction: column;--}}
    {{--            align-items: center;--}}
    {{--            justify-content: center;--}}
    {{--            gap: 12px;--}}

    {{--            img {--}}
    {{--                width: 24px;--}}
    {{--            }--}}

    {{--            .score {--}}
    {{--                background: linear-gradient(90deg, #E3F071 0%, #B9CD07 100%);--}}
    {{--                background-clip: text;--}}
    {{--                -webkit-background-clip: text;--}}
    {{--                -webkit-text-fill-color: transparent;--}}
    {{--                font-size: 24px !important;--}}
    {{--            }--}}
    {{--        }--}}

    {{--        .medal-badge {--}}
    {{--            width: 32px;--}}
    {{--            height: 32px;--}}
    {{--            border-radius: 50%;--}}
    {{--            display: inline-flex;--}}
    {{--            align-items: center;--}}
    {{--            justify-content: center;--}}
    {{--            font-weight: 900;--}}
    {{--            margin-bottom: 12px;--}}
    {{--            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);--}}

    {{--            img {--}}
    {{--                width: 47px;--}}
    {{--            }--}}
    {{--        }--}}

    {{--        // Mobile: reorder so 1st place shows first--}}
    {{--        @media (max-width: 768px) {--}}
    {{--            .platform-rank-1 {--}}
    {{--                order: -1;--}}
    {{--            }--}}
    {{--        }--}}

    {{--        // ---- Leaderboard Table List ------}}
    {{--           .list-outer-wrapper {--}}
    {{--               position: relative;--}}
    {{--               max-width: 1100px;--}}
    {{--               margin: 60px auto 0 auto;--}}
    {{--               border-radius: 16px;--}}
    {{--               padding: 5px;--}}

    {{--           // Ambient green glow layer--}}
    {{--           &::before {--}}
    {{--               content: '';--}}
    {{--               position: absolute;--}}
    {{--               bottom: -5%;--}}
    {{--               left: 10%;--}}
    {{--               right: 10%;--}}
    {{--               height: 380px;--}}
    {{--               background: var(--list-green-glow);--}}
    {{--               filter: blur(140px);--}}
    {{--               z-index: 0;--}}
    {{--               pointer-events: none;--}}
    {{--               transition: background 0.4s ease;--}}
    {{--           }--}}
    {{--           }--}}

    {{--        .list-container {--}}
    {{--            position: relative;--}}
    {{--            z-index: 1;--}}
    {{--        }--}}

    {{--        .leaderboard-wrapper {--}}
    {{--            max-width: 1000px;--}}
    {{--            margin: 0 auto;--}}
    {{--        }--}}

    {{--        // ---- Column Width Constraints ------}}
    {{--           .lb-col-rank {--}}
    {{--               width: 8%;--}}
    {{--               flex-shrink: 0;--}}
    {{--               text-align: center;--}}
    {{--           }--}}

    {{--        .lb-col-user {--}}
    {{--            width: 32%;--}}
    {{--            flex-shrink: 0;--}}
    {{--        }--}}

    {{--        .lb-col-followers {--}}
    {{--            width: 20%;--}}
    {{--            flex-shrink: 0;--}}
    {{--        }--}}

    {{--        .lb-col-wins {--}}
    {{--            width: 20%;--}}
    {{--            flex-shrink: 0;--}}
    {{--        }--}}

    {{--        .lb-col-points {--}}
    {{--            width: 20%;--}}
    {{--            flex-shrink: 0;--}}
    {{--            display: flex;--}}
    {{--            justify-content: flex-end;--}}
    {{--        }--}}

    {{--        // ---- Table Header ------}}
    {{--           .lb-header {--}}
    {{--               color: var(--lb-text-muted);--}}
    {{--               font-size: 0.8rem;--}}
    {{--               font-weight: 500;--}}
    {{--               padding: 0 24px 12px 24px;--}}
    {{--               border-bottom: 1px solid rgba(255, 255, 255, 0.03);--}}
    {{--           }--}}

    {{--        // ---- Table Row ------}}
    {{--           .lb-row {--}}
    {{--               display: flex;--}}
    {{--               background-color: var(--lb-bg-row);--}}
    {{--               border: 1px solid var(--lb-border-row);--}}
    {{--               border-radius: 10px;--}}
    {{--               padding: 10px 24px;--}}
    {{--               margin-bottom: 8px;--}}
    {{--               transition: background-color 0.15s ease-in-out, transform 0.15s ease-in-out;--}}
    {{--               cursor: pointer;--}}

    {{--               &:hover {--}}
    {{--                   background-color: rgba(38, 22, 29, 0.85);--}}
    {{--                   transform: scale(1.002);--}}
    {{--               }--}}

    {{--               @media (max-width: 768px) {--}}
    {{--                   font-size: 0.85rem;--}}
    {{--                   padding: 12px 10px;--}}
    {{--               }--}}
    {{--           }--}}

    {{--        // ---- User Avatar & Info ------}}
    {{--           .avatar-img {--}}
    {{--               width: 100%;--}}
    {{--               height: 100%;--}}
    {{--               border-radius: 50%;--}}
    {{--               object-fit: cover;--}}
    {{--           }--}}

    {{--        .user-info {--}}
    {{--            line-height: 1.3;--}}
    {{--        }--}}

    {{--        .user-name {--}}
    {{--            font-size: 0.875rem;--}}
    {{--            font-weight: 600;--}}
    {{--            color: var(--lb-text-primary);--}}
    {{--        }--}}

    {{--        .user-tag {--}}
    {{--            font-size: 0.725rem;--}}
    {{--            color: var(--lb-text-muted);--}}
    {{--        }--}}

    {{--        // ---- Metrics ------}}
    {{--           .metric-value {--}}
    {{--               font-size: 0.9rem;--}}
    {{--               font-weight: 500;--}}
    {{--           }--}}

    {{--        // ---- Trend Indicators ------}}
    {{--           .trend-indicator {--}}
    {{--               font-size: 0.75rem;--}}
    {{--               margin-right: 6px;--}}
    {{--           }--}}

    {{--        .trend-up {--}}
    {{--            color: var(--lb-trend-up);--}}
    {{--        }--}}

    {{--        .trend-down {--}}
    {{--            color: var(--lb-trend-down);--}}
    {{--        }--}}

    {{--        // ---- Points Badge (Coin Capsule) ------}}
    {{--                                            .points-badge {--}}
    {{--                                                display: flex;--}}
    {{--                                                padding: 6px 8px;--}}
    {{--                                                align-items: center;--}}
    {{--                                                gap: 4px;--}}
    {{--                                                border-radius: 6px;--}}
    {{--                                                background: var(--glass-bg);--}}
    {{--                                                border: 1px solid rgba(255, 255, 255, 0.05);--}}
    {{--                                            }--}}

    {{--        .coin-icon {--}}
    {{--            color: var(--lb-text-coin);--}}
    {{--            font-size: 0.85rem;--}}
    {{--            filter: drop-shadow(0 0 2px rgba(251, 191, 36, 0.3));--}}
    {{--        }--}}

    {{--        .coin-value {--}}
    {{--            font-size: 14px;--}}
    {{--            font-weight: 450;--}}
    {{--            line-height: 20px;--}}
    {{--            color: white;--}}
    {{--        }--}}

    {{--        // ---- Figma Ambient Green Blur Overlay ------}}
    {{--           .figma-ambient-overlay {--}}
    {{--               position: absolute;--}}
    {{--               top: 0;--}}
    {{--               left: 50%;--}}
    {{--               transform: translateX(-50%);--}}
    {{--               width: 100%;--}}
    {{--               max-width: 1399px;--}}
    {{--               height: 100%;--}}
    {{--               max-height: 1800px;--}}
    {{--               pointer-events: none;--}}
    {{--               z-index: 0;--}}
    {{--               opacity: 0.6;--}}
    {{--               will-change: filter;--}}
    {{--               transform-style: preserve-3d;--}}
    {{--               backface-visibility: hidden;--}}

    {{--               svg {--}}
    {{--                   width: 100%;--}}
    {{--                   height: 100%;--}}
    {{--               }--}}

    {{--               path {--}}
    {{--                   filter: blur(187.95px);--}}
    {{--                   -webkit-filter: blur(187.95px);--}}
    {{--               }--}}
    {{--           }--}}

    {{--        // ---- Floating Theme Toggle (Page-Level) ------}}
    {{--                                                   .theme-switcher-wrapper {--}}
    {{--                                                       position: absolute;--}}
    {{--                                                       top: 25px;--}}
    {{--                                                       left: 25px;--}}
    {{--                                                       z-index: 10;--}}

    {{--                                                       @media (max-width: 768px) {--}}
    {{--                                                           position: static;--}}
    {{--                                                           text-align: center;--}}
    {{--                                                           margin-bottom: 20px;--}}
    {{--                                                       }--}}
    {{--                                                   }--}}

    {{--        .btn-theme-toggle {--}}
    {{--            background-color: var(--input-bg);--}}
    {{--            border: 1px solid var(--border-color);--}}
    {{--            color: var(--text-main);--}}
    {{--            padding: 10px 16px;--}}
    {{--            border-radius: 30px;--}}
    {{--            font-weight: 700;--}}
    {{--            font-size: 0.9rem;--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 8px;--}}
    {{--            backdrop-filter: blur(10px);--}}
    {{--            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);--}}
    {{--            transition: all 0.3s;--}}

    {{--            @media (max-width: 768px) {--}}
    {{--                margin: 0 auto;--}}
    {{--            }--}}

    {{--            &:hover {--}}
    {{--                transform: translateY(-2px);--}}
    {{--                border-color: var(--accent-pink);--}}
    {{--            }--}}
    {{--        }--}}

    {{--        // ================================================================--}}
    {{--        // CTA SECTION — 4-Corner Dots Grid--}}
    {{--        // ================================================================--}}
    {{--        .cta-section-wrapper {--}}
    {{--            position: relative;--}}
    {{--            overflow: hidden;--}}
    {{--            background-color: #0E1311;--}}
    {{--            height: 500px;--}}
    {{--            background-image: url("../img/leaderboard_cta.png");--}}
    {{--            background-size: cover;--}}
    {{--            background-position: left center;--}}
    {{--            background-repeat: no-repeat;--}}
    {{--            border: 1px solid rgba(255, 255, 255, 0.04);--}}
    {{--            padding: 60px 40px;--}}
    {{--            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.6);--}}
    {{--            transition: background-color 0.3s;--}}

    {{--            @media (max-width: 768px) {--}}
    {{--                height: auto;--}}
    {{--                padding: 40px 20px;--}}
    {{--            }--}}

    {{--        // Top-right & Top-left dot grids--}}
    {{--        &::before,--}}
    {{--        &::after {--}}
    {{--            content: "";--}}
    {{--            position: absolute;--}}
    {{--            width: 300px;--}}
    {{--            height: 200px;--}}
    {{--            z-index: 2;--}}
    {{--            pointer-events: none;--}}
    {{--            background-image: radial-gradient(var(--cta-dots-color) 1.2px, transparent 1.2px);--}}
    {{--            background-size: 14px 14px;--}}
    {{--        }--}}

    {{--            &::before {--}}
    {{--                top: 20px;--}}
    {{--                right: 20px;--}}
    {{--            }--}}

    {{--            &::after {--}}
    {{--                top: 20px;--}}
    {{--                left: 20px;--}}
    {{--            }--}}
    {{--        }--}}

    {{--        // Bottom-right & Bottom-left dot grids--}}
    {{--           .cta-corner-dots-bottom {--}}
    {{--               position: absolute;--}}
    {{--               inset: 0;--}}
    {{--               z-index: 2;--}}
    {{--               pointer-events: none;--}}

    {{--               &::before,--}}
    {{--               &::after {--}}
    {{--                   content: "";--}}
    {{--                   position: absolute;--}}
    {{--                   width: 300px;--}}
    {{--                   height: 200px;--}}
    {{--                   background-image: radial-gradient(var(--cta-dots-color) 1.2px, transparent 1.2px);--}}
    {{--                   background-size: 14px 14px;--}}
    {{--               }--}}

    {{--               &::before {--}}
    {{--                   bottom: 20px;--}}
    {{--                   right: 20px;--}}
    {{--               }--}}

    {{--               &::after {--}}
    {{--                   bottom: 20px;--}}
    {{--                   left: 20px;--}}
    {{--               }--}}
    {{--           }--}}

    {{--        // Dark gradient overlay for text readability--}}
    {{--           .cta-cover-overlay {--}}
    {{--               position: absolute;--}}
    {{--               inset: 0;--}}
    {{--               background: linear-gradient(135deg, rgba(11, 14, 13, 0.1) 0%, rgba(11, 10, 14, 0.85) 65%);--}}
    {{--               z-index: 1;--}}
    {{--               pointer-events: none;--}}
    {{--           }--}}

    {{--        // Light-mode CTA overrides--}}
    {{--           body.light-mode {--}}
    {{--               .cta-section-wrapper {--}}
    {{--                   background-color: #F3F7F5;--}}
    {{--                   border-color: rgba(0, 0, 0, 0.05);--}}
    {{--                   box-shadow: 0 15px 30px -10px rgba(0, 0, 0, 0.05);--}}
    {{--               }--}}

    {{--               .cta-cover-overlay {--}}
    {{--                   background: linear-gradient(135deg, rgba(243, 247, 245, 0.1) 0%, rgba(255, 255, 255, 0.85) 65%);--}}
    {{--               }--}}
    {{--           }--}}

    {{--        .cta-content-box {--}}
    {{--            position: relative;--}}
    {{--            text-align: center;--}}
    {{--            margin: auto;--}}
    {{--            z-index: 5;--}}

    {{--            h2 {--}}
    {{--                font-size: 72px !important;--}}

    {{--                @media (max-width: 768px) {--}}
    {{--                    font-size: 36px !important;--}}
    {{--                }--}}
    {{--            }--}}
    {{--        }--}}

    {{--        // ---- CTA Buttons ------}}
    {{--           .btn-cta-create {--}}
    {{--               background: linear-gradient(to left, #E91E63, #C2185B);--}}
    {{--               color: #FFFFFF !important;--}}
    {{--               font-weight: 800;--}}
    {{--               border-radius: 14px;--}}
    {{--               padding: 14px 32px;--}}
    {{--               border: none;--}}
    {{--               display: inline-flex;--}}
    {{--               align-items: center;--}}
    {{--               gap: 10px;--}}
    {{--               transition: transform 0.2s, box-shadow 0.2s;--}}

    {{--               &:hover {--}}
    {{--                   transform: translateY(-2px);--}}
    {{--                   box-shadow: 0 6px 20px rgba(233, 30, 99, 0.35);--}}
    {{--               }--}}
    {{--           }--}}

    {{--        .btn-cta-pink {--}}
    {{--            background: linear-gradient(90deg, #d61c4e 0%, #b0103a 100%);--}}
    {{--            color: #fff;--}}
    {{--            border: none;--}}
    {{--            padding: 12px 35px;--}}
    {{--            border-radius: 30px;--}}
    {{--            font-weight: 700;--}}
    {{--            box-shadow: 0 4px 15px rgba(214, 28, 78, 0.25);--}}
    {{--            transition: all 0.3s;--}}

    {{--            &:hover {--}}
    {{--                color: #fff;--}}
    {{--                opacity: 0.9;--}}
    {{--                transform: translateY(-2px);--}}
    {{--            }--}}
    {{--        }--}}

    {{--        .btn-cta-white {--}}
    {{--            background-color: var(--bg-card-front);--}}
    {{--            color: var(--text-main);--}}
    {{--            border: 1px solid var(--border-color);--}}
    {{--            padding: 12px 35px;--}}
    {{--            border-radius: 30px;--}}
    {{--            font-weight: 700;--}}
    {{--            transition: all 0.3s;--}}

    {{--            &:hover {--}}
    {{--                transform: translateY(-2px);--}}
    {{--            }--}}
    {{--        }--}}
    {{--    </style>--}}
    {{--    <style>--}}

    {{--        /* --- تنظیمات تم و متغیرهای پایه سیستم شما --- */--}}
    {{--        :root {--}}
    {{--            /* --- Dark Mode Theme (Default) --- */--}}
    {{--            --bg-base: #080506;--}}
    {{--            --bg-overlay-gradient: radial-gradient(circle at top, rgba(54, 20, 27, 0.82) 0%, #080506 75%);--}}
    {{--            --bg-banner-opacity: 0.6;--}}
    {{--            --bg-card-top: #3a1d24;--}}
    {{--            --bg-card-front: transparent;--}}
    {{--            --bg-row: rgba(22, 13, 15, 0.85);--}}
    {{--            --bg-row-hover: rgba(45, 25, 30, 0.7);--}}
    {{--            --text-main: #ffffff;--}}
    {{--            --text-muted: #a39799;--}}
    {{--            --list-green-glow: rgba(0, 180, 66, 0.8);--}}
    {{--            --input-bg: rgba(255, 255, 255, 0.06);--}}
    {{--            --border-color: rgba(255, 255, 255, 0.05);--}}

    {{--            --primary-gold: #ffd700;--}}
    {{--            --secondary-silver: #c0c0c0;--}}
    {{--            --tertiary-bronze: #cd7f32;--}}
    {{--            --accent-pink: #d61c4e;--}}
    {{--            --more-color: #94979C;--}}
    {{--            --bg-main: #111111;--}}
    {{--            --nav-bg: #0A0B0D1A;--}}
    {{--            --text-primary: #F7F7F7;--}}
    {{--            --text-secondary: #aaaaaa;--}}
    {{--            --border-color-hard: #22262F;--}}
    {{--            --dots-opacity: 0.6;--}}

    {{--            --primary-color: #e53935;--}}
    {{--            --gold-color: #d4e029;--}}

    {{--            --glass-bg: rgba(148, 151, 156, 0.10);--}}
    {{--            --glass-border: rgba(255, 255, 255, 0.1);--}}

    {{--            --sidebar-bg: #0a0a0a;--}}
    {{--            --game-banner-url: url('/assets/img/leaderboard.jpg');--}}
    {{--            --platform-top-stop1: #231115;--}}
    {{--            --platform-top-stop2: #381F25;--}}

    {{--            --cta-dots-color: rgba(255, 255, 255, 0.15);--}}
    {{--            --cta-text-sub: #9CA3AF;--}}

    {{--           --menu-item-bg:rgba(255, 255, 255, 0.03);--}}
    {{--            --mini-match-text: #94979C;--}}


    {{--        }--}}

    {{--        body.light-mode {--}}
    {{--            /* --- Light Mode Theme --- */--}}
    {{--            --bg-base: #fcf8f9;--}}
    {{--            --bg-overlay-gradient: #0A0B0D;--}}
    {{--            --bg-banner-opacity: 0.28;--}}
    {{--            --bg-card-top: #eae2e4;--}}
    {{--            --bg-card-front: #ffffff;--}}
    {{--            --bg-row: rgba(255, 255, 255, 0.95);--}}
    {{--            --bg-row-hover: #ffffff;--}}
    {{--            --text-main: #2b161a;--}}
    {{--            --text-muted: #7c686c;--}}
    {{--            --list-green-glow: rgba(0, 180, 66, 0.45);--}}
    {{--            --input-bg: rgba(0, 0, 0, 0.04);--}}
    {{--            --border-color: rgba(0, 0, 0, 0.06);--}}
    {{--            --border-color-hard: #E9EAEB;--}}
    {{--            --more-color:#535862;--}}
    {{--            --platform-top-stop1: #eae2e4;--}}
    {{--            --platform-top-stop2: #f5eff0;--}}
    {{--            --bg-main: #f5f5f5;--}}
    {{--            --nav-bg: #F5F5F508;--}}
    {{--            --text-primary: #181D27;--}}
    {{--            --text-secondary: #555555;--}}

    {{--            --glass-bg: rgba(255, 255, 255, 0.7);--}}
    {{--            --glass-border: rgba(0, 0, 0, 0.1);--}}
    {{--            --dots-opacity: 0.06;--}}

    {{--            --sidebar-bg: #ffffff;--}}
    {{--            --menu-item-bg: #FAFAFA;--}}
    {{--            --mini-match-text: #535862;--}}

    {{--        }--}}

    {{--        body {--}}
    {{--            background: var(--bg-base);--}}
    {{--            color: var(--text-main);--}}
    {{--            font-family: 'Vazirmatn', sans-serif;--}}
    {{--            position: relative;--}}
    {{--            min-height: 100vh;--}}
    {{--            transition: background-color 0.4s ease, color 0.4s ease;--}}
    {{--            overflow-x: hidden;--}}
    {{--        }--}}

    {{--        a { text-decoration: none; color: inherit; }--}}
    {{--        button { cursor: pointer; border: none; background: none; font-family: inherit; }--}}

    {{--        /* --- ساختار کلی چیدمان سه‌ستونه داشبورد جدید مچ شده با متغیرها --- */--}}
    {{--        .dashboard-main-container {--}}
    {{--            display: grid;--}}
    {{--            grid-template-columns: 280px 1fr 300px;--}}
    {{--            gap: 24px;--}}
    {{--            max-width: 1400px;--}}
    {{--            margin: 0 auto;--}}
    {{--            padding: 20px;--}}
    {{--            direction: rtl;--}}
    {{--            background-color: transparent;--}}
    {{--            color: var(--text-main);--}}
    {{--            transition: all 0.3s ease;--}}
    {{--        }--}}

    {{--        /* --- ستون وسط: فید پست‌ها --- */--}}
    {{--        .dashboard-feed-content {--}}
    {{--            display: flex;--}}
    {{--            flex-direction: column;--}}
    {{--            gap: 20px;--}}
    {{--        }--}}

    {{--        /* باکس ایجاد پست جدید */--}}
    {{--        .create-post-card {--}}
    {{--            background: var(--bg-card-front);--}}
    {{--            border: 1px solid var(--border-color-hard);--}}
    {{--            border-radius: 16px;--}}
    {{--            padding: 20px;--}}
    {{--            transition: background 0.3s, border-color 0.3s;--}}
    {{--        }--}}
    {{--        .create-post-card .card-title {--}}
    {{--            font-size: 16px;--}}
    {{--            font-weight: bold;--}}
    {{--            margin-bottom: 12px;--}}
    {{--            color: var(--text-primary);--}}
    {{--        }--}}
    {{--        .post-title-input {--}}
    {{--            width: 100%;--}}
    {{--            background: var(--input-bg);--}}
    {{--            border: 1px solid var(--border-color);--}}
    {{--            border-radius: 8px;--}}
    {{--            padding: 10px 14px;--}}
    {{--            color: var(--text-primary);--}}
    {{--            margin-bottom: 10px;--}}
    {{--        }--}}
    {{--        .post-textarea {--}}
    {{--            width: 100%;--}}
    {{--            min-height: 100px;--}}
    {{--            background: var(--input-bg);--}}
    {{--            border: 1px solid var(--border-color);--}}
    {{--            border-radius: 8px;--}}
    {{--            padding: 12px;--}}
    {{--            color: var(--text-primary);--}}
    {{--            resize: none;--}}
    {{--        }--}}
    {{--        .post-actions-footer {--}}
    {{--            display: flex;--}}
    {{--            justify-content: end;--}}
    {{--            align-items: center;--}}
    {{--            margin-top: 16px;--}}
    {{--            padding-top: 12px;--}}
    {{--            direction: rtl; /* حفظ چینش راست به چپ صفحه */--}}
    {{--        }--}}
    {{--        .mini-match-text{--}}

    {{--            color: var(--mini-match-text);--}}
    {{--            text-align: right;--}}

    {{--            /* Text xxs/Regular */--}}
    {{--            font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");--}}
    {{--            font-size: 11px;--}}
    {{--            font-style: normal;--}}
    {{--            font-weight: 325;--}}
    {{--            line-height: 14px; /* 127.273% */--}}
    {{--        }--}}
    {{--        /* دکمه کپسولی انتشار پست */--}}
    {{--        .btn-submit-post {--}}
    {{--            font-family: 'Vazirmatn', sans-serif;--}}
    {{--            font-size: 16px;--}}
    {{--            font-weight: 700;--}}
    {{--            padding: 10px 32px;--}}
    {{--            border-radius: 14px; /* لبه‌های نرم کپسولی مطابق تصویر */--}}
    {{--            border: none;--}}
    {{--            transition: all 0.3s ease;--}}
    {{--        }--}}

    {{--        /* وضعیت غیرفعال دکمه در حالت روشن و تاریک */--}}
    {{--        .btn-submit-post:disabled {--}}
    {{--            background: #62666c; /* رنگ خاکستری تیره دکمه غیرفعال مطابق تصویر زوم شده */--}}
    {{--            color: #a3a7ac;      /* رنگ متن دکمه غیرفعال */--}}
    {{--            cursor: not-allowed;--}}
    {{--        }--}}

    {{--        body.light-mode .btn-submit-post:disabled {--}}
    {{--            background: #b0b5bc; /* رنگ دکمه غیرفعال در حالت لایت */--}}
    {{--            color: #ffffff;--}}
    {{--        }--}}

    {{--        /* وضعیت فعال دکمه برای ارسال پست */--}}
    {{--        .btn-submit-post:not(:disabled) {--}}
    {{--            background: var(--accent-pink);--}}
    {{--            color: #ffffff;--}}
    {{--            cursor: pointer;--}}
    {{--        }--}}

    {{--        /* بخش آیکون‌های رسانه‌ای سمت راست */--}}
    {{--        .media-attachments {--}}
    {{--            display: flex;--}}
    {{--            flex-direction: row-reverse; /* معکوس کردن چیدمان آیکون‌ها بر اساس تصویر */--}}
    {{--            gap: 20px; /* ایجاد فاصله افقی متناسب بین آیکون‌ها */--}}
    {{--            align-items: center;--}}
    {{--        }--}}

    {{--        /* دکمه‌های آیکون ظریف و بدون بوردر */--}}
    {{--        .attach-icon-btn {--}}
    {{--            background: transparent;--}}
    {{--            border: none;--}}
    {{--            padding: 4px;--}}
    {{--            color: var(--text-muted); /* رنگ پیش‌فرض آیکون‌ها */--}}
    {{--            font-size: 22px; /* سایز متناسب آیکون‌ها خطی */--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            justify-content: center;--}}
    {{--            transition: color 0.2s ease, transform 0.2s ease;--}}
    {{--        }--}}

    {{--        /* هاور و فیدبک لمس آیکون‌ها */--}}
    {{--        .attach-icon-btn:hover {--}}
    {{--            color: var(--text-primary);--}}
    {{--            transform: scale(1.05);--}}
    {{--        }--}}
    {{--        /* کارت پست‌های فید */--}}
    {{--        .feed-post-card {--}}
    {{--            background: var(--bg-card-front);--}}
    {{--            border: 1px solid var(--border-color-hard);--}}
    {{--            border-radius: 16px;--}}
    {{--            padding: 20px;--}}
    {{--            transition: background 0.3s, border-color 0.3s;--}}
    {{--            margin: 20px auto;--}}
    {{--        }--}}
    {{--        .post-header {--}}
    {{--            display: flex;--}}
    {{--            justify-content: space-between;--}}
    {{--            align-items: center;--}}
    {{--            margin-bottom: 16px;--}}
    {{--        }--}}
    {{--        .post-author-info {--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 12px;--}}
    {{--        }--}}
    {{--        .author-avatar {--}}
    {{--            width: 48px;--}}
    {{--            height: 48px;--}}
    {{--            border-radius: 50%;--}}
    {{--            object-fit: cover;--}}
    {{--            border: 2px solid var(--accent-pink);--}}
    {{--        }--}}
    {{--        .author-name {--}}
    {{--            font-size: 15px;--}}
    {{--            font-weight: bold;--}}
    {{--            color: var(--text-primary);--}}
    {{--            margin: 0 0 4px 0;--}}
    {{--        }--}}
    {{--        .post-date {--}}
    {{--            font-size: 12px;--}}
    {{--            color: var(--text-muted);--}}
    {{--        }--}}
    {{--        .feed-post-title {--}}
    {{--            font-size: 17px;--}}
    {{--            font-weight: bold;--}}
    {{--            color: var(--text-primary);--}}
    {{--            margin-bottom: 10px;--}}
    {{--        }--}}
    {{--        .feed-post-text {--}}
    {{--            font-size: 14px;--}}
    {{--            line-height: 1.6;--}}
    {{--            color: var(--text-main);--}}
    {{--            margin-bottom: 14px;--}}
    {{--        }--}}
    {{--        .post-media-container .post-main-img {--}}
    {{--            width: 100%;--}}
    {{--            border-radius: 12px;--}}
    {{--            max-height: 400px;--}}
    {{--            object-fit: cover;--}}
    {{--        }--}}

    {{--        /* فوتر پست (لایک و دیس‌لایک) */--}}
    {{--        .post-interaction-footer {--}}
    {{--            display: flex;--}}
    {{--            justify-content: space-between;--}}
    {{--            align-items: center;--}}
    {{--            margin-top: 16px;--}}
    {{--            padding-top: 14px;--}}
    {{--            border-top: 1px solid var(--border-color);--}}
    {{--        }--}}
    {{--        .left-actions {--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 16px;--}}
    {{--        }--}}
    {{--        .stat-item {--}}
    {{--            font-size: 13px;--}}
    {{--            color: var(--text-muted);--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 6px;--}}
    {{--            cursor: pointer;--}}
    {{--        }--}}
    {{--        .stat-item.active {--}}
    {{--            color: var(--accent-pink);--}}
    {{--        }--}}
    {{--        .action-btn {--}}
    {{--            background: transparent;--}}
    {{--            border: none;--}}
    {{--            color: var(--text-muted);--}}
    {{--            cursor: pointer;--}}
    {{--            font-size: 16px;--}}
    {{--        }--}}

    {{--        /* --- سایدبار سمت راست (پروفایل و ناوبری) --- */--}}
    {{--        .dashboard-sidebar-right {--}}
    {{--            display: flex;--}}
    {{--            flex-direction: column;--}}
    {{--            gap: 20px;--}}
    {{--        }--}}
    {{--        .profile-compact-card {--}}
    {{--            background: var(--bg-card-front);--}}
    {{--            border: 1px solid var(--border-color-hard);--}}
    {{--            border-radius: 20px;--}}
    {{--            padding: 20px;--}}
    {{--            direction: rtl;--}}
    {{--            box-sizing: border-box;--}}
    {{--        }--}}

    {{--        /* هدر کارت */--}}
    {{--        .profile-meta-top {--}}
    {{--            display: flex;--}}
    {{--            justify-content: space-between;--}}
    {{--            align-items: center;--}}
    {{--            width: 100%;--}}
    {{--        }--}}

    {{--        .user-meta-wrapper {--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 14px;--}}
    {{--        }--}}

    {{--        .profile-avatar-wrapper .user-avatar {--}}
    {{--            width: 64px;--}}
    {{--            height: 64px;--}}
    {{--            border-radius: 16px;--}}
    {{--            object-fit: cover;--}}
    {{--            background-color: var(--input-bg);--}}
    {{--        }--}}

    {{--        .user-names {--}}
    {{--            display: flex;--}}
    {{--            flex-direction: column;--}}
    {{--            align-items: flex-start;--}}
    {{--            text-align: right;--}}
    {{--        }--}}

    {{--        .user-names h4 {--}}
    {{--            font-size: 18px;--}}
    {{--            font-weight: 700;--}}
    {{--            color: var(--text-primary);--}}
    {{--            margin: 0 0 4px 0;--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 6px;--}}
    {{--        }--}}

    {{--        .user-id-badge a {--}}
    {{--            font-size: 14px;--}}
    {{--            color: var(--text-secondary);--}}
    {{--            direction: ltr;--}}
    {{--            display: inline-block;--}}
    {{--        }--}}

    {{--        /* دکمه فلش سمت چپ */--}}
    {{--        .profile-dropdown-toggle {--}}
    {{--            color: var(--text-secondary);--}}
    {{--            font-size: 16px;--}}
    {{--            padding: 8px;--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            justify-content: center;--}}
    {{--            transition: transform 0.2s;--}}
    {{--        }--}}
    {{--        .profile-dropdown-toggle:hover {--}}
    {{--            color: var(--text-primary);--}}
    {{--        }--}}

    {{--        /* خط جداکننده */--}}
    {{--        .divider {--}}
    {{--            border: 0;--}}
    {{--            border-top: 1px solid var(--border-color);--}}
    {{--            margin: 18px 0;--}}
    {{--            opacity: 0.5;--}}
    {{--        }--}}

    {{--        /* بخش آمار و ارقام بصورت ردیفی */--}}
    {{--        .profile-stats-container {--}}
    {{--            display: flex;--}}
    {{--            flex-direction: column;--}}
    {{--            gap: 16px;--}}
    {{--        }--}}

    {{--        .stat-row {--}}
    {{--            display: flex;--}}
    {{--            justify-content: space-between;--}}
    {{--            align-items: center;--}}
    {{--            width: 100%;--}}
    {{--        }--}}

    {{--        .stat-label-group {--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 10px;--}}
    {{--        }--}}

    {{--        .stat-text {--}}
    {{--            font-size: 15px;--}}
    {{--            color: var(--text-primary);--}}
    {{--            font-weight: 500;--}}
    {{--        }--}}

    {{--        .stat-icon {--}}
    {{--            color: var(--accent-pink); /* رنگ قرمز/صورتی آیکون‌ها مطابق تصویر */--}}
    {{--            font-size: 18px;--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--        }--}}

    {{--        /* مقادیر عددی */--}}
    {{--        .stat-value {--}}
    {{--            font-size: 20px;--}}
    {{--            font-weight: 700;--}}
    {{--            color: var(--text-primary);--}}
    {{--        }--}}

    {{--        /* کلاس استایل رنگ طلایی اعداد در صورت نیاز به هماهنگی با متغیر رنگی پروژه شما */--}}
    {{--        .font-gold {--}}
    {{--            color: var(--text-primary);--}}
    {{--        }--}}

    {{--        /* بخش پولی کیف پول */--}}
    {{--        .price-wrapper {--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 6px;--}}
    {{--        }--}}

    {{--        .currency-unit {--}}
    {{--            font-size: 11px;--}}
    {{--            color: var(--text-secondary);--}}
    {{--            writing-mode: vertical-rl;--}}
    {{--            text-orientation: mixed;--}}
    {{--            transform: rotate(180deg);--}}
    {{--            margin-top: 2px;--}}
    {{--        }--}}
    {{--        /* منوی ناوبری فلت */--}}
    {{--        .sidebar-nav-menu {--}}
    {{--            background: var(--bg-card-front);--}}
    {{--            border: 1px solid var(--border-color-hard);--}}
    {{--            border-radius: 16px;--}}
    {{--            padding: 10px;--}}
    {{--        }--}}
    {{--        .sidebar-nav-menu ul {--}}
    {{--            list-style: none;--}}
    {{--            padding: 0;--}}
    {{--            margin: 0;--}}
    {{--        }--}}
    {{--        .nav-item a {--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 12px;--}}
    {{--            padding: 12px;--}}
    {{--            color: var(--text-muted);--}}
    {{--            text-decoration: none;--}}
    {{--            border-radius: 10px;--}}
    {{--            transition: all 0.2s;--}}
    {{--        }--}}
    {{--        .nav-item:hover a, .nav-item.active a {--}}
    {{--            background: var(--bg-card-top);--}}
    {{--            color: var(--text-primary);--}}
    {{--            border-radius: 12px;--}}
    {{--            background: var(--menu-item-bg, rgba(255, 255, 255, 0.03));--}}
    {{--        }--}}
    {{--        .nav-item.active a {--}}
    {{--            border-right: 3px solid var(--accent-pink);--}}

    {{--        }--}}

    {{--        /* بنر ارتقا به حساب پرو */--}}
    {{--        /* --- استایل بنر ارتقاء به پرو --- */--}}
    {{--        .upgrade-pro-banner {--}}
    {{--            background: var(--bg-card-front); /* هماهنگ با پس‌زمینه کارت‌های فعال در هر دو تم */--}}
    {{--            border: 1px solid var(--border-color-hard);--}}
    {{--            border-radius: 28px; /* لبه‌های کاملاً نرم مطابق تصاویر */--}}
    {{--            padding: 24px;--}}
    {{--            text-align: center;--}}
    {{--            display: flex;--}}
    {{--            flex-direction: column;--}}
    {{--            align-items: center;--}}
    {{--            box-sizing: border-box;--}}
    {{--            transition: background 0.3s ease, border-color 0.3s ease;--}}
    {{--        }--}}

    {{--        /* کادر بیضی شکل لوگوی پرو */--}}
    {{--        .pro-logo-container {--}}
    {{--            background: #111111; /* پس‌زمینه پیش‌فرض حالت تاریک */--}}
    {{--            border: 1px solid rgba(255, 255, 255, 0.08);--}}
    {{--            border-radius: 50px;--}}
    {{--            padding: 10px 28px;--}}
    {{--            display: inline-flex;--}}
    {{--            align-items: center;--}}
    {{--            justify-content: center;--}}
    {{--            margin-bottom: 18px;--}}
    {{--        }--}}

    {{--        /* تغییر ظاهر کادر لوگو در حالت روشن (Light Mode) */--}}
    {{--        body.light-mode .pro-logo-container {--}}
    {{--            background: #ffffff;--}}
    {{--            border: 1px solid rgba(0, 0, 0, 0.06);--}}
    {{--            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);--}}
    {{--        }--}}

    {{--        /* متن قرمز داخل لوگو */--}}
    {{--        .pro-logo-text {--}}
    {{--            color: var(--accent-pink);--}}
    {{--            font-size: 26px;--}}
    {{--            font-weight: 900;--}}
    {{--            letter-spacing: -1px;--}}
    {{--        }--}}

    {{--        /* عناوین و متون بنر */--}}
    {{--        .upgrade-pro-banner h3 {--}}
    {{--            font-size: 19px;--}}
    {{--            font-weight: 700;--}}
    {{--            color: var(--text-primary);--}}
    {{--            margin: 0 0 10px 0;--}}
    {{--        }--}}

    {{--        .upgrade-pro-banner p {--}}
    {{--            font-size: 14px;--}}
    {{--            color: var(--text-muted);--}}
    {{--            line-height: 1.6;--}}
    {{--            margin: 0 0 24px 0;--}}
    {{--            max-width: 90%;--}}
    {{--        }--}}

    {{--        /* دکمه قرمز رنگ و جذاب ارتقا (مشترک در هر دو حالت طبق تصاویر) */--}}
    {{--        .btn-upgrade {--}}
    {{--            width: 100%;--}}
    {{--            background: linear-gradient(180deg, #e50938 0%, #b30225 100%); /* گرادینت قرمز تصاویر */--}}
    {{--            color: #ffffff;--}}
    {{--            font-size: 16px;--}}
    {{--            font-weight: 700;--}}
    {{--            padding: 12px;--}}
    {{--            border-radius: 14px;--}}
    {{--            text-decoration: none;--}}
    {{--            display: inline-flex;--}}
    {{--            align-items: center;--}}
    {{--            justify-content: center;--}}
    {{--            gap: 8px;--}}
    {{--            box-shadow: 0 4px 15px rgba(229, 9, 56, 0.3);--}}
    {{--            box-sizing: border-box;--}}
    {{--            transition: transform 0.2s ease, opacity 0.2s ease;--}}
    {{--        }--}}

    {{--        .btn-upgrade:hover {--}}
    {{--            opacity: 0.95;--}}
    {{--            transform: translateY(-1px);--}}
    {{--        }--}}

    {{--        /* --- ستون سمت چپ (مسابقات و لیدربورد) --- */--}}
    {{--        .dashboard-sidebar-left {--}}
    {{--            display: flex;--}}
    {{--            flex-direction: column;--}}
    {{--            gap: 20px;--}}
    {{--        }--}}
    {{--        .sidebar-block {--}}
    {{--            background: var(--bg-card-front);--}}
    {{--            border: 0.5px solid var(--border-color-hard);--}}
    {{--            padding: 16px;--}}
    {{--            border-radius: 28px;--}}
    {{--        }--}}
    {{--        .sidebar-block-head {--}}
    {{--            display: flex;--}}
    {{--            justify-content: space-between;--}}
    {{--            align-items: center;--}}
    {{--            margin-bottom: 14px;--}}
    {{--        }--}}
    {{--        .sidebar-block-head .title {--}}
    {{--            font-size: 14px;--}}
    {{--            font-weight: bold;--}}
    {{--            color: var(--text-primary);--}}
    {{--        }--}}
    {{--        .sidebar-block-head .more-link {--}}
    {{--            font-size: 12px;--}}
    {{--            color: var(--more-color);--}}
    {{--            text-decoration: none;--}}
    {{--        }--}}
    {{--        .sidebar-block-body{--}}
    {{--            display: flex;--}}
    {{--            flex-direction: column;--}}
    {{--            gap: 8.75px;--}}
    {{--        }--}}
    {{--            /* کارت کوچک مسابقه */--}}
    {{--        .mini-match-card {--}}
    {{--            display: flex;--}}
    {{--            justify-content: space-between;--}}
    {{--            align-items: center;--}}
    {{--            padding: 8.75px;--}}
    {{--            /*border-bottom: 1px solid var(--border-color);*/--}}
    {{--            background: var(--menu-item-bg);--}}
    {{--            border-radius: 13.125px;--}}


    {{--        }--}}
    {{--        .mini-match-card:last-child {--}}
    {{--            border-bottom: none;--}}
    {{--        }--}}
    {{--        .mini-match-title {--}}
    {{--            font-size: 13px;--}}
    {{--            color: var(--text-primary);--}}
    {{--            text-decoration: none;--}}
    {{--            display: block;--}}
    {{--        }--}}
    {{--        .mini-match-game {--}}
    {{--            font-size: 11px;--}}
    {{--            color: var(--text-muted);--}}
    {{--        }--}}

    {{--        /* کارت کاربر پیشنهادی برای فالو */--}}
    {{--        .suggested-user-card {--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 10px;--}}
    {{--            margin-bottom: 12px;--}}
    {{--        }--}}
    {{--        .suggested-user-card .avatar {--}}
    {{--            width: 36px;--}}
    {{--            height: 36px;--}}
    {{--            border-radius: 50%;--}}
    {{--        }--}}
    {{--        .suggested-user-card .username {--}}
    {{--            font-size: 12px;--}}
    {{--            color: var(--text-primary);--}}
    {{--            flex-grow: 1;--}}
    {{--            white-space: nowrap;--}}
    {{--            overflow: hidden;--}}
    {{--            text-overflow: ellipsis;--}}
    {{--        }--}}
    {{--        .follow-btn {--}}
    {{--            /*background: var(--bg-card-top);*/--}}
    {{--            border: none;--}}
    {{--            color: var(--text-primary);--}}
    {{--            width: 28px;--}}
    {{--            height: 28px;--}}
    {{--            border-radius: 6px;--}}
    {{--            cursor: pointer;--}}
    {{--        }--}}

    {{--        /* آیتم‌های رتبه‌بندی لیدربورد سکه */--}}
    {{--        .leaderboard-item {--}}
    {{--            display: flex;--}}
    {{--            justify-content: space-between;--}}
    {{--            align-items: center;--}}
    {{--            padding: 8px 0;--}}
    {{--        }--}}
    {{--        .leaderboard-item .user-info {--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 8px;--}}
    {{--        }--}}
    {{--        .leaderboard-item .rank {--}}
    {{--            font-size: 11px;--}}
    {{--            font-weight: bold;--}}
    {{--        }--}}
    {{--        .leaderboard-item .rank.item-down { color: var(--accent-pink); }--}}
    {{--        .leaderboard-item .avatar {--}}
    {{--            width: 28px;--}}
    {{--            height: 28px;--}}
    {{--            border-radius: 50%;--}}
    {{--        }--}}
    {{--        .leaderboard-item .name {--}}
    {{--            font-size: 12px;--}}
    {{--            color: var(--text-main);--}}
    {{--        }--}}
    {{--        .leaderboard-item .coins {--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            gap: 4px;--}}
    {{--            font-size: 12px;--}}
    {{--            /*color: var(--primary-gold);*/--}}

    {{--            border-radius: 6px;--}}
    {{--            background: var(--gray-utility-gray-50, #13161B);--}}
    {{--            display: flex;--}}
    {{--            padding: 6px 8px;--}}
    {{--            align-items: center;--}}
    {{--            gap: 4px;--}}
    {{--        }--}}

    {{--        /* ریسپانسیو برای تبلت و موبایل */--}}
    {{--        @media (max-width: 1200px) {--}}
    {{--            .dashboard-main-container {--}}
    {{--                grid-template-columns: 1fr 300px;--}}
    {{--            }--}}
    {{--            .dashboard-sidebar-left {--}}
    {{--                display: none;--}}
    {{--            }--}}
    {{--        }--}}

    {{--        @media (max-width: 768px) {--}}
    {{--            .dashboard-main-container {--}}
    {{--                grid-template-columns: 1fr;--}}
    {{--            }--}}
    {{--            .dashboard-sidebar-right {--}}
    {{--                display: none;--}}
    {{--            }--}}
    {{--        }--}}
    {{--    </style>--}}
    {{--    <style>--}}
    {{--        :root {--}}
    {{--            --bg-color: #0c0c0e;--}}
    {{--            --text-color-primary: #ffffff;--}}
    {{--            --text-color-muted: #a1a1aa;--}}
    {{--            --accent-color:  #F10039;--}}
    {{--            --banner-bg: linear-gradient(135deg, #161920 0%, #0b0c10 100%);--}}
    {{--            --shape-pink-opacity: 0.05;--}}
    {{--            --shape-green-opacity: 0.03;--}}
    {{--            --font-family: 'Vazirmatn', sans-serif;--}}

    {{--            /* استایل کارت‌های بخش جدید - حالت تاریک */--}}
    {{--            --card-bg-gradient: linear-gradient(180deg, rgba(241, 0, 57, 0.12) 1%, rgba(0, 0, 0, 0.20) 100%);--}}
    {{--            --card-solid-fallback: #131316;--}}
    {{--            --card-border: rgba(255, 255, 255, 0.04);--}}
    {{--            --title-dark: linear-gradient(90deg, #FFF 0%, #868686 100%);--}}
    {{--        }--}}

    {{--        [data-theme="light"] {--}}
    {{--            --bg-color: #ffffff;--}}
    {{--            --text-color-primary: #1f2937;--}}
    {{--            --text-color-muted: #4b5563;--}}
    {{--            --accent-color: #be123c;--}}
    {{--            --banner-bg: linear-gradient(135deg, #e2e8f0 0%, #f1f5f9 100%);--}}
    {{--            --shape-pink-opacity: 0.6;--}}
    {{--            --shape-green-opacity: 0.4;--}}

    {{--            /* استایل کارت‌های بخش جدید - حالت روشن */--}}
    {{--            --card-bg-gradient: linear-gradient(180deg, rgba(241, 0, 57, 0.06) 1%, rgba(0, 0, 0, 0.03) 100%);--}}
    {{--            --card-solid-fallback: #f9fafb;--}}
    {{--            --card-border: rgba(0, 0, 0, 0.05);--}}
    {{--            --title-dark: linear-gradient(90deg, #1f2937 0%, #6b7280 100%);--}}
    {{--        }--}}

    {{--        body {--}}
    {{--            background-color: var(--bg-color);--}}
    {{--            color: var(--text-color-primary);--}}
    {{--            font-family: var(--font-family);--}}
    {{--            transition: background-color 0.3s ease, color 0.3s ease;--}}
    {{--            overflow-x: hidden;--}}
    {{--            position: relative;--}}
    {{--        }--}}

    {{--        /* Utility Toggle Styling */--}}
    {{--        .theme-switcher {--}}
    {{--            position: fixed;--}}
    {{--            top: 20px;--}}
    {{--            left: 20px;--}}
    {{--            z-index: 1000;--}}
    {{--        }--}}

    {{--        /* Top Breadcrumb Nav */--}}
    {{--        .top-nav-path {--}}
    {{--            display: flex;--}}
    {{--            align-items: center;--}}
    {{--            justify-content: flex-start;--}}
    {{--            gap: 8px;--}}
    {{--            font-size: 14px;--}}
    {{--            color: var(--text-color-muted);--}}
    {{--            margin-bottom: 20px;--}}
    {{--        }--}}
    {{--        /* Dynamic SVG Decorative Positions */--}}
    {{--        .shape-wrapper-pink {--}}
    {{--            position: absolute;--}}
    {{--            right: -120px;--}}
    {{--            top: 320px;--}}
    {{--            z-index: -1;--}}
    {{--            pointer-events: none;--}}
    {{--            opacity: var(--svg-pink-opacity);--}}
    {{--            transition: opacity 0.3s ease;--}}
    {{--        }--}}

    {{--        .shape-wrapper-green {--}}
    {{--            position: absolute;--}}
    {{--            left: -200px;--}}
    {{--            bottom: -150px;--}}
    {{--            z-index: -1;--}}
    {{--            pointer-events: none;--}}
    {{--            opacity: var(--svg-green-opacity);--}}
    {{--            transition: opacity 0.3s ease;--}}
    {{--        }--}}
    {{--        .top-nav-path a {--}}
    {{--            color: var(--text-color-muted);--}}
    {{--            text-decoration: none;--}}
    {{--            transition: color 0.2s;--}}
    {{--        }--}}
    {{--        .top-nav-path a:hover {--}}
    {{--            color: var(--accent-color);--}}
    {{--        }--}}

    {{--        /* Hero Banner Component */--}}
    {{--        .hero-banner-container {--}}
    {{--            position: relative;--}}
    {{--            width: 100%;--}}
    {{--            margin-bottom: 60px;--}}
    {{--            border-radius: 50px;--}}
    {{--            overflow: hidden;--}}
    {{--            box-shadow: 0 20px 40px rgba(0,0,0,0.15);--}}
    {{--        }--}}

    {{--        .hero-banner-img {--}}
    {{--            width: 100%;--}}
    {{--            height: auto;--}}
    {{--            display: block;--}}
    {{--            object-fit: cover;--}}
    {{--            transition: opacity 0.3s ease;--}}
    {{--        }--}}

    {{--        /* Typography & Layout Spacing */--}}
    {{--        .section-title {--}}
    {{--            font-size: 32px;--}}
    {{--            font-weight: 800;--}}
    {{--            margin-bottom: 24px;--}}
    {{--            color: var(--text-color-primary);--}}
    {{--            text-align: right;--}}

    {{--            /* Display md/Bold */--}}
    {{--            font-family: var(--Font-family-font-family-display, "Yekan Bakh FaNum VF", var(--font-family));--}}
    {{--            font-size: 36px;--}}
    {{--            font-style: normal;--}}
    {{--            font-weight: 600;--}}
    {{--            line-height: 44px; /* 122.222% */--}}
    {{--            letter-spacing: -0.72px;--}}

    {{--            background: var(--title-dark);--}}
    {{--            -webkit-background-clip: text;--}}
    {{--            background-clip: text;--}}
    {{--            -webkit-text-fill-color: transparent;--}}
    {{--        }--}}

    {{--        .section-desc {--}}
    {{--            font-size: 15px;--}}
    {{--            line-height: 1.85;--}}
    {{--            color: var(--text-color-muted);--}}
    {{--            text-align: justify;--}}
    {{--            text-align: right;--}}

    {{--            /* Text md/Regular */--}}
    {{--            font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF", var(--font-family));--}}
    {{--            font-size: 16px;--}}
    {{--            font-style: normal;--}}
    {{--            font-weight: 325;--}}
    {{--            line-height: 24px; /* 150% */--}}
    {{--        }--}}

    {{--        /* Abstract Shape Background Layering */--}}
    {{--        .shape-pink {--}}
    {{--            position: absolute;--}}
    {{--            width: 600px;--}}
    {{--            height: 600px;--}}
    {{--            background: radial-gradient(circle, rgba(252,231,243,1) 0%, rgba(252,231,243,0) 70%);--}}
    {{--            right: -100px;--}}
    {{--            top: 400px;--}}
    {{--            z-index: -1;--}}
    {{--            opacity: var(--shape-pink-opacity);--}}
    {{--            pointer-events: none;--}}
    {{--            transition: opacity 0.3s;--}}
    {{--        }--}}

    {{--        .shape-green {--}}
    {{--            position: absolute;--}}
    {{--            width: 400px;--}}
    {{--            height: 400px;--}}
    {{--            background: radial-gradient(circle, rgba(240,253,244,1) 0%, rgba(240,253,244,0) 70%);--}}
    {{--            left: -100px;--}}
    {{--            bottom: -50px;--}}
    {{--            z-index: -1;--}}
    {{--            opacity: var(--shape-green-opacity);--}}
    {{--            pointer-events: none;--}}
    {{--            transition: opacity 0.3s;--}}
    {{--        }--}}

    {{--        /* Asymmetric Container & Borders */--}}
    {{--        .asymmetric-section {--}}
    {{--            position: relative;--}}
    {{--            margin-bottom: 50px;--}}
    {{--            padding: 10px 0;--}}
    {{--        }--}}
    {{--        .asymmetric-section .section-title{--}}
    {{--            background: var(--title-dark);--}}
    {{--            -webkit-background-clip: text;--}}
    {{--            background-clip: text;--}}
    {{--            -webkit-text-fill-color: transparent;--}}
    {{--            text-align: center;--}}
    {{--        }--}}

    {{--        .border-accent-right {--}}
    {{--            border-right: 3px solid var(--accent-color);--}}
    {{--            height: 144px;--}}
    {{--            padding-right: 20px;--}}
    {{--        }--}}

    {{--        /* ==========================================================================--}}
    {{--           استایل‌های بخش جدید: خدمات اصلی آتوریت--}}
    {{--           ========================================================================== */--}}
    {{--        .grid-section-title {--}}
    {{--            text-align: center;--}}
    {{--            font-size: 36px;--}}
    {{--            font-weight: 700;--}}
    {{--            margin-top: 80px;--}}
    {{--            margin-bottom: 40px;--}}
    {{--            background: var(--title-dark);--}}
    {{--            -webkit-background-clip: text;--}}
    {{--            background-clip: text;--}}
    {{--            -webkit-text-fill-color: transparent;--}}
    {{--            background: var(--title-dark, linear-gradient(90deg, #FFF 0%, #868686 100%));--}}
    {{--            background-clip: text;--}}
    {{--            -webkit-background-clip: text;--}}
    {{--            -webkit-text-fill-color: transparent;--}}
    {{--        }--}}

    {{--        .feature-card {--}}
    {{--            /*background: var(--card-bg-gradient), var(--card-solid-fallback);*/--}}
    {{--            border: 1px solid var(--card-border);--}}
    {{--            border-radius: 24px;--}}
    {{--            /*padding: 24px;*/--}}
    {{--            height: 100%;--}}
    {{--            display: flex;--}}
    {{--            flex-direction: column;--}}
    {{--            align-items: center;--}}
    {{--            transition: transform 0.3s ease, box-shadow 0.3s ease;--}}
    {{--        }--}}

    {{--        .feature-card:hover {--}}
    {{--            transform: translateY(-5px);--}}
    {{--            box-shadow: 0 15px 30px rgba(241, 0, 57, 0.08);--}}
    {{--        }--}}

    {{--        .feature-img-wrapper {--}}
    {{--            width: 100%;--}}
    {{--            border-radius: 16px;--}}
    {{--            overflow: hidden;--}}
    {{--            margin-bottom: 20px;--}}
    {{--            aspect-ratio: 1.15 / 1;--}}
    {{--        }--}}

    {{--        .feature-img {--}}
    {{--            width: 100%;--}}
    {{--            height: 100%;--}}
    {{--            object-fit: cover;--}}
    {{--        }--}}

    {{--        .feature-card .card-desc {--}}
    {{--            font-size: 14px;--}}
    {{--            font-weight: 400;--}}
    {{--            line-height: 24px;--}}
    {{--            color: var(--text-color-primary);--}}
    {{--            text-align: center;--}}
    {{--            margin: 0;--}}
    {{--            padding: 0 8px;--}}
    {{--            opacity: 0.9;--}}
    {{--            font-size: 14px;--}}
    {{--            font-weight: 400;--}}
    {{--            line-height: 24px;--}}
    {{--            color: var(--text-color-primary);--}}
    {{--            text-align: center;--}}
    {{--            margin: 0;--}}
    {{--            padding: 0px 8px;--}}
    {{--            padding-bottom: 0px;--}}
    {{--            opacity: 0.9;--}}
    {{--            color: token('color.text');--}}
    {{--            text-align: center;--}}
    {{--            font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");--}}
    {{--            font-size: 16px;--}}
    {{--            font-style: normal;--}}
    {{--            font-weight: 325;--}}
    {{--            line-height: 24px;--}}
    {{--            padding-bottom: 10px;--}}
    {{--        }--}}
    {{--    </style>--}}
        <style>
            @font-face {
                font-family: "IRANYekan";
                src: url("../fonts/iranyekan-regular.woff2") format("woff2");
                font-weight: 400;
                font-display: swap;
            }

            @font-face {
                font-family: "IRANYekan";
                src: url("../fonts/iranyekan-bold.woff2") format("woff2");
                font-weight: 600 800;
                font-display: swap;
            }

            :root {
                --page-bg: #010306;
                --text: #f5f5f5;
                --muted: #a4a7ae;
                --field-bg: rgba(255, 255, 255, 0.06);
                --field-text: #f5f5f5;
                --field-border: rgba(255, 255, 255, 0.12);
                --field-placeholder: #717680;
                --tab-bg: rgba(255, 255, 255, 0.04);
                --tab-text: #f5f5f5;
                --primary: #f10039;
            }

            .login-page {
                min-height: 812px;
                background: var(--page-bg);
                color: var(--text);
                transition: background-color .25s ease, color .25s ease;
            }

            /* Red radial glow — dark mode only, bottom-right corner */
            /* Figma node 2392:99174: 709px container, inset -49.64% → 1413px visual */
            /* Center: left=calc(100%+53.5px), top=calc(50%+545.5px) with translate(-50%,-50%) */
            .auth-bg-glow {
                background: radial-gradient(
                    circle,
                    rgba(241, 0, 57, 0.60) 0%,
                    rgba(241, 0, 57, 0.30) 28%,
                    rgba(241, 0, 57, 0.10) 55%,
                    rgba(241, 0, 57, 0) 70%
                );
                border-radius: 50%;
                filter: blur(30px);
                height: 1413px;
                left: calc(100% + 53.5px);
                opacity: 0.55;
                pointer-events: none;
                position: absolute;
                top: calc(50% + 545.5px);
                transform: translate(-50%, -50%);
                width: 1413px;
                z-index: 0;
            }

            body.light-mode .auth-bg-glow { display: none !important; }

            .light-asset { display: none !important; }

            .artwork {
                transform-origin: top left;
            }

            .artwork-background {
                position: absolute;
                top: 103px;
                left: -223px;
                width: 1088px;
                height: 737px;
                object-fit: cover;
            }

            .artwork-banner {
                position: absolute;
                top: 734px;
                left: 105px;
                width: 487px;
                height: 219px;
                object-fit: cover;
                /*box-shadow: -4px 23px 25px rgba(0,0,0,.1);*/
            }

            .auth-panel {
                position: absolute;
                z-index: 2;
                top: 50%;
                left: calc(50% + 70px);
                width: 595px;
                min-height: 585px;
                padding: 32px 86px 32px;
                transform: translateY(-50%);
                border-radius: 32px;
                /*background: rgba(18, 20, 28, 0.78);*/
                /*border: 1px solid rgba(255, 255, 255, 0.08);*/
                backdrop-filter: blur(14px);
                -webkit-backdrop-filter: blur(14px);
            }

            body.light-mode .auth-panel {
                background: transparent;
                border: none;
                backdrop-filter: none;
                -webkit-backdrop-filter: none;
            }

            .auth-tabs {
                width: 352px;
                height: 42px;
                margin: 0 auto 24px;
                padding: 4px;
                gap: 4px;
                border-radius: 12px;
                background: var(--tab-bg);
            }

            .auth-tab {
                display: grid;
                place-items: center;
                border: 0;
                border-radius: 8px;
                background: transparent;
                color: var(--tab-text);
                text-decoration: none;
                font: 600 14px/20px "IRANYekan", sans-serif;
            }

            .auth-tab.active { background: var(--primary); color: #fff; }

            .login__content-right-header { color: var(--muted); font-size: 13px; }
            .login__content-right-header a { color: var(--muted); text-decoration: none; }
            .login__content-right-header a:hover { color: var(--primary); }

            .auth-title {
                margin: 0 0 24px;
                text-align: center;
                font-size: 30px;
                font-weight: 600;
                line-height: 46px;
            }

            .auth-description {
                margin: 0 0 24px;
                color: var(--muted);
                text-align: center;
                font-size: 14px;
                line-height: 20px;
            }

            .auth-input {
                height: 44px;
                padding: 12px 20px;
                border: .5px solid var(--field-border, #d5d7da);
                border-radius: 12px;
                background: var(--field-bg);
                color: var(--field-text);
                font-size: 14px;
                line-height: 20px;
                text-align: right;
                /*text-shadow: 0 0 16px #fff;*/
            }

            .auth-input::placeholder { color: var(--field-placeholder); opacity: 1; }
            .auth-input:focus { border-color: #f10039; box-shadow: 0 0 0 .2rem rgba(241,0,57,.14); }

            .auth-input.is-invalid {
                background-image: none;
                border-color: var(--field-border) !important;
                box-shadow: none !important;
            }
            body.light-mode .auth-input.is-invalid { background: #e9eaeb; border-color: #d5d7da !important; }

            .form-check { min-height: 20px; padding: 0; }
            .form-check-input { float: none; width: 16px; height: 16px; border-color: #a4a7ae; border-radius: 2px !important; }
            .form-check-input:checked { border-color: var(--primary); background-color: var(--primary); }
            .form-check-label { font-size: 14px; font-weight: 600; line-height: 20px; color: var(--text); }

            .forgot-link { color: var(--muted); font-size: 13px; text-decoration: none; }
            .forgot-link:hover { color: var(--primary); }

            .continue-btn {
                height: 44px;
                border: 2px solid #b86e9f;
                border-radius: 12px;
                background: linear-gradient(180deg, #f10039, #8b0021);
                box-shadow: 0 1px 1px rgba(0,0,0,.16), 0 0 1px #b7b7b7, 0 4px 12px rgba(116,116,116,.24);
                color: #fff;
                font-size: 16px;
                font-weight: 600;
            }

            .continue-btn:hover,
            .continue-btn:focus { border-color: #d68bbb; background: linear-gradient(180deg, #ff164b, #a00026); color: #fff; }
            .continue-btn img { width: 20px; height: 20px; }

            .soft-divider {
                height: 1px;
                margin: 24px 0;
                opacity: .32;
                background: radial-gradient(circle, #cc8b8b 0, rgba(184,99,99,.5) 50%, transparent 100%);
            }

            .other-login-label { color: #fff; font-size: 12px; font-weight: 600; line-height: 18px; }
            .other-login-label:hover { color: #fff; }
            .other-login-label img { width: 16px; height: 16px; transition: transform .2s ease; }
            .other-login-label.collapsed img { transform: rotate(180deg); }

            .social-login-list { margin-top: 8px; }

            .social-login-btn {
                height: 44px;
                min-width: 131px;
                padding: 0 16px;
                gap: 8px;
                border-radius: 10px;
                color: #fff;
                text-decoration: none;
                font-size: 13px;
                font-weight: 600;
            }

            /*.social-login-btn img { width: 18px; height: 18px; }*/

            .discord-login { background: linear-gradient(#5865f2, #333a8c); }
            .facebook-login { background: linear-gradient(#1877f2, #0e4da3); }
            .google-login { background: var(--field-bg); color: var(--field-text); }

            body.light-mode {
                --page-bg: #fff;
                --text: #181d27;
                --muted: #535862;
                --tab-bg: #f5f5f5;
                --tab-text: #181d27;
                --field-bg: #f5f5f5;
                --field-text: #181d27;
                --field-border: #d5d7da;
            }

            body.light-mode .other-login-label { color: #181d27; }
            body.light-mode .light-asset { display: block !important; }
            body.light-mode .dark-asset { display: none !important; }
            body.light-mode .auth-tab.active { color: #fff; }
            body.light-mode .artwork-background {
                top: 160px;
                left: -203px;
                width: 1040px;
                height: 703px;
            }
            body.light-mode .artwork-banner { top: 737px; }
            body.light-mode .auth-panel {
                min-height: 0;
                padding-top: 24px;
            }

            @media (max-width: 1199.98px) {
                .auth-panel { left: 50%; transform: translate(-50%, -50%); }
            }

            @media (max-width: 575.98px) {
                .login-page { min-height: 812px; }

                .auth-panel {
                    top: 0;
                    left: 0;
                    width: 100%;
                    min-height: 585px;
                    padding: 24px 24px 32px;
                    transform: none;
                    border-radius: 32px;
                }

                .login-page--confirm .auth-panel {
                    top: 50%;
                    left: 0;
                    right: 0;
                    width: 100%;
                    min-height: auto;
                    padding: 32px 24px;
                    transform: translateY(-50%);
                    backdrop-filter: blur(6px);
                    -webkit-backdrop-filter: blur(6px);
                    box-shadow: 0 6px 6.55px rgba(0,0,0,.25);
                }

                .login-page--confirm .auth-pane { padding-top: 0 !important; }

                .auth-mobile-header-back {
                    position: absolute;
                    top: 56px;
                    right: 16px;
                    width: auto;
                    z-index: 3;
                    margin-bottom: 0;
                }

                .auth-mobile-header-title {
                    position: absolute;
                    top: 142px;
                    left: 0;
                    right: 0;
                    font-size: 24px;
                    line-height: 32px;
                    margin-bottom: 0;
                    text-align: center;
                    z-index: 3;
                }

                .auth-tabs { width: 100%; max-width: 352px; }
                .auth-title { margin-bottom: 24px; }

                body.light-mode .auth-panel {
                    min-height: 585px;
                    padding-top: 24px;
                    box-shadow: 0 6px 6.55px rgba(0,0,0,.25);
                }

                body.light-mode .login-page--confirm .auth-panel {
                    min-height: auto;
                    padding: 32px 24px;
                }
            }
        </style>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());

            gtag('config', 'UA-229607839-1');
        </script>
        <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

        <style>

        </style>
        @yield('head','')
    </head>
