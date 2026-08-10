@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.layouts.master')
@section('title', "برترین بازیکنان")

@section('content')

    <style>
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 20px;
            list-style: none;
            padding: 0;
        }

        .pagination .page-item {
            margin: 0 5px;
        }

        .pagination .page-link {
            display: block;
            padding: 8px 12px;
            color: #fff;
            border-width: 0;
            background: none;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .pagination .page-item.active{
            border-width: 1px;
            border-radius: 12px;
            background: rgba(244, 244, 244, 0.10);
        }
        .page-item:last-child .page-link {
            border-top-left-radius: 12px;
            border-bottom-left-radius: 12px;
        }
        .page-item:first-child .page-link {
            border-top-right-radius: 12px;
            border-bottom-right-radius: 12px;
        }

        .pagination .page-link:hover {
            /*background-color: #d71541;*/
            color: #fff;
        }

        /*.pagination .page-item.active .page-link {*/
        /*    background-color: #ff2424;*/
        /*    color: #fff;*/
        /*    border: none;*/
        /*}*/

        .pagination .page-item.disabled .page-link {
            /*background-color: #d6d6d6;*/
            color: #aaa;
            pointer-events: none;
            cursor: not-allowed;
        }
        .participants {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: var(--text-secondary);
        }
        .avatars { display: flex; }
        .avatars img {
            width: 30px; height: 30px;
            border-radius: 50%;
            border: 2px solid var(--bg-main);
            margin-left: -10px;
        }

        /* Prize Box */
        .prize-card {
            background: var(--glass-bg);
            backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 30px 40px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }

        .prize-content { text-align: left; /* Keep left aligned for RTL layout visual balance */ }
        .prize-label { font-size: 24px; font-weight: bold; margin-bottom: 5px; text-align: right;}
        .prize-amount {
            font-size: 48px;
            font-weight: 900;
            color: var(--gold-color);
            display: flex;
            align-items: center;
            gap: 10px;
            direction: ltr; /* keep numbers readable */
        }
        .prize-amount .currency { font-size: 16px; color: var(--text-secondary); font-weight: normal; writing-mode: vertical-rl; transform: rotate(180deg);}
        .trophy-img { font-size: 60px; }

        /* Game Slider */
        .game-slider-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 60px;
        }

        .slider-controls {
            display: flex;
            align-items: center;
            gap: 15px;
            background: var(--glass-bg);
            backdrop-filter: blur(5px);
            padding: 10px 20px;
            border-radius: 30px;
            border: 1px solid var(--glass-border);
        }
        .slider-dots { display: flex; gap: 5px; }
        .dot { width: 15px; height: 3px; background: var(--text-secondary); border-radius: 2px; }
        .dot.active { background: var(--primary-color); }
        .nav-arrow { color: var(--text-primary); }

        .game-thumbnails {
            display: flex;
            gap: 15px;
            align-items: flex-end;
        }

        .game-thumb {
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid transparent;
            transition: 0.3s;
            opacity: 0.7;
        }
        .game-thumb img { display: block; width: 120px; height: 150px; object-fit: cover; }
        .game-thumb.active {
            border-color: var(--text-primary);
            opacity: 1;
            transform: translateY(-10px);
        }
        .game-thumb.active img { width: 150px; height: 180px; }



        /* ---- Responsive Design ---- */
        @media (max-width: 1024px) {
            .hero-content { flex-direction: column; text-align: center; gap: 40px; }
            .hero-text-side h1 { font-size: 40px; }
            .tournament-actions { justify-content: center; }
            .prize-card { margin: 0 auto; }
        }

        @media (max-width: 768px) {
            .hide-mobile { display: none !important; }
            .hide-desktop { display: block !important; }
            .hide-desktop-flex { display: flex !important; }

            .hero-gradient-overlay {
                background: linear-gradient(to bottom, rgba(17,17,17,0.5) 0%, rgba(17,17,17,1) 100%);
            }
            body.light-mode .hero-gradient-overlay {
                background: linear-gradient(to bottom, rgba(245,245,245,0.5) 0%, rgba(245,245,245,1) 100%);
            }

            .hero-container { padding: 20px; align-items: center; }

            /* Center align items for mobile */
            .hero-content { display: flex; flex-direction: column-reverse; gap: 20px;}

            .date-badge { margin: 0 auto 15px; width: fit-content; }
            .hero-text-side h1 { font-size: 32px; text-align: center; }
            .subtitle { text-align: center; font-size: 14px; margin-bottom: 20px; }

            /* Redesign Prize Box for Mobile */
            .prize-card {
                flex-direction: column-reverse;
                padding: 20px;
                border-radius: 50%; /* Make it rounded like the mobile screenshot */
                width: 250px; height: 250px;
                justify-content: center;
                text-align: center;
                margin-bottom: 20px;
            }
            .prize-content { text-align: center; }
            .prize-label { text-align: center; font-size: 16px;}
            .prize-amount { font-size: 32px; justify-content: center; }
            .trophy-img { font-size: 50px; margin-bottom: -10px; }

            .tournament-actions-mobile {
                display: flex; flex-direction: column; gap: 20px; width: 100%; align-items: center;
            }
            .action-buttons-mobile { display: flex; align-items: center; gap: 20px; width: 100%; justify-content: space-between;}
            .action-buttons-mobile .btn-enter-tournament { flex-grow: 1; }

            /* Hide slider controls on very small screens, scroll thumbnails */
            .game-slider-section { flex-direction: column; align-items: center; gap: 20px; width: 100%;}
            .game-thumbnails { overflow-x: auto; padding-bottom: 10px; width: 100%; justify-content: flex-start;}
            .game-thumb img { width: 80px; height: 100px; }
            .game-thumb.active img { width: 100px; height: 120px; }
        }

        /* Fixed Background Wrapper to handle layered masking smoothly */
        body::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1000px;
            background-image: var(--game-banner-url);
            background-size: cover;
            background-position: center top;
            background-repeat: no-repeat;
            opacity: var(--bg-banner-opacity);
            z-index: -2;
            transition: opacity 0.4s ease;
        }

        body::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1000px;
            background: var(--bg-overlay-gradient);
            z-index: -1;
            transition: background 0.4s ease;
        }
    .podium-block-front hr{
        margin-bottom: 0;
        margin-top: 0;
    }
        /* Header UI Elements */
        .leaderboard-header {
            text-align: center;
            margin-top: 60px;
            margin-bottom: 30px;
        }
        .leaderboard-title {
            font-size: 64px;
            background: linear-gradient(90deg, #FFFFFF 0%, #868686 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent; /* این خط رنگ اصلی متن را شفاف می‌کند تا گرادینت دیده شود */
            display: inline-block; /* برای رندر صحیح گرادینت در مرورگرها */
            font-weight: 900;
            margin-bottom: 25px;
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.15);
        }

        /* Filter Controls */
        .search-container {
            max-width: 800px;
            margin: 0 auto 20px auto;
            position: relative;
        }
        .search-input {
            background-color: var(--input-bg);
            border: 1px solid var(--border-color);
            border-radius: 30px;
            color: var(--text-main);
            padding: 12px 25px;
            padding-left: 50px;
            width: 100%;
            backdrop-filter: blur(8px);
            transition: all 0.3s ease;
            display: flex;
            height: 44px;
            justify-content: center;
            align-items: center;
            align-self: stretch;
            display: flex;
            width: 800px;
            height: 44px;
            padding: 8px 16px 8px 8px;
            justify-content: flex-end;
            align-items: center;
            gap: 8px;
            padding-right: 50px;
            border-radius: 8px;
            background: var(--glass-bg, rgba(148, 151, 156, 0.10));

        }
        .search-input:focus {
            background-color: var(--bg-card-front);
            border-color: var(--accent-pink);
            box-shadow: 0 0 15px rgba(214, 28, 78, 0.2);
            outline: none;
        }
        .search-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 1.2rem;
        }
        .filter-select {

        }
        /* استایل اختصاصی برای بازتولید دقیق سلکت‌باکس‌های فایگما */
        .filter-select {
            background-color: rgba(27, 27, 34, 0.4) !important; /* پس‌زمینه نیمه شفاف تیره */
            border: 1px solid rgba(255, 255, 255, 0.08) !important; /* بوردر بسیار ظریف */
            border-radius: 12px !important;
            /*color: #9CA3AF !important; !* رنگ متون کم‌رنگ مطابق طرح *!*/
            font-size: 16px !important;
            font-weight: 500;
            padding: 10px 16px 10px 40px !important; /* پدینگ بیشتر از چپ برای جا باز کردن آیکون */
            cursor: pointer;

            /* حذف آیکون پیش‌فرض مرورگر و بوت‌استرپ */
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;

            /* تزریق آیکون چورون خطی و دقیق فایگما به سمت چپ (در حالت RTL) */
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%239CA3AF' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19.5 8.25l-7.5 7.5-7.5-7.5'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: left 16px center !important; /* تنظیم فاصله آیکون دقیقاً ۱۶ پیکسل از لبه چپ */
            background-size: 16px !important;

            transition: all 0.2s ease-in-out;
            background-color: var(--input-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-main);
            padding: 10px 15px;
            font-size: 0.9rem;
            background-position: left 0.75rem center;
            backdrop-filter: blur(8px);

            display: flex;
            width: 186px;
            height: 44px;
            padding: 8px 16px 8px 8px;
            justify-content: flex-end;
            align-items: center;
            gap: 8px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.10);
            color: rgba(255, 255, 255, 0.65);
            text-align: right;

            /* Text md/Regular */
            font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
            font-size: 16px;
            font-style: normal;
            font-weight: 325;
            line-height: 24px; /* 150% */
        }

        /* استایل زمان فوکوس و هاور */
        .filter-select:focus {
            border-color: rgba(255, 255, 255, 0.2) !important;
            box-shadow: none !important;
            color: #FFFFFF !important;
        }

        .filter-select:hover {
            background-color: rgba(27, 27, 34, 0.6) !important;
            border-color: rgba(255, 255, 255, 0.15) !important;
        }

        /* تیره کردن پس‌زمینه آپشن‌ها در حالت دارک مود برای هماهنگی منو */
        .filter-select option {
            background-color: #16161A;
            color: #D1D5DB;
        }
        /* Podium Display Architecture */
        .podium-container {
            margin-top: 90px;
            margin-bottom: 50px;
        }
        .platform-box {
            position: relative;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .avatar-wrapper {
            position: relative;
            margin-bottom: 25px;
            z-index: 3;
        }
        .podium-svg-top { width: 100%; height: 33px; display: block; margin-bottom: -1px; }
        .avatar-circle {
            width: 115px;
            height: 115px;
            border-radius: 50%;
            object-fit: cover;
            padding: 4px;
            background: var(--bg-card-front);
            transition: transform 0.3s ease, box-shadow 0.3s;
        }
        .rank-1-glow {
            border-radius: 200px;
            border: 6px solid rgba(255, 215, 0, 0.50);
            box-shadow: 0 4px 55px 10px rgba(227, 240, 113, 0.30);
        }
        .rank-2-glow {border-radius: 200px;
            border: 6px solid #C0C0C0;
            box-shadow: 0 4px 55px 10px rgba(227, 240, 113, 0.30); }
        .rank-3-glow {
            border-radius: 200px;
            border: 6px solid #CD7F32;
            box-shadow: 0 4px 55px 10px rgba(227, 240, 113, 0.30);

        }

        .player-name {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--text-main);
            z-index: 3;
        }
        .player-name a{
            color: var(--text-primary) !important;
        }
        /* 3D Isometric Platform Block Structures */
        .podium-block { position: relative; width: 100%; z-index: 1; }

        .podium-block-front {
            background: linear-gradient(180deg, #392025 0%, #23181A 37.37%, #0A0B0D 82.23%);
            height: 240px;
            width: 100%;

            /*padding: 25px 20px; */

            text-align: center; border-radius: 0 0 8px 8px;
            border-top: 1px solid var(--border-color); box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        .podium-block-front img{
            width: 24px;
        }
        .medal-badge img{
            width: 47px;
        }
        /*.platform-rank-1 .podium-block-front { padding-top: 45px; padding-bottom: 45px; }*/
        /*.platform-rank-2 .podium-block-front { padding-top: 35px; padding-bottom: 35px; }*/
        /*.platform-rank-3 .podium-block-front { padding-top: 30px; padding-bottom: 30px; }*/
        .podium-block-front .score{
            background: linear-gradient(90deg, #E3F071 0%, #B9CD07 100%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 24px !important;
            margin-right: unset;
        }
        .medal-badge {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        /* Leaderboard Table List Context incorporating required green backglow layer */
        .list-outer-wrapper {
            position: relative;
            max-width: 1100px;
            margin: 60px auto 0 auto;
            border-radius: 16px;
            padding: 5px;
        }

        /* Ambient base green glow: rgba(0, 180, 66, 0.8) */
        .list-outer-wrapper::before {
            content: '';
            position: absolute;
            bottom: -5%;
            left: 10%;
            right: 10%;
            height: 380px;
            background: var(--list-green-glow);
            filter: blur(140px);
            z-index: 0;
            pointer-events: none;
            transition: background 0.4s ease;
        }

        .list-container {
            position: relative;
            z-index: 1;
        }
        .table-header-row {
            padding: 15px 25px;
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: bold;
        }
        .custom-table-row {
            background-color: var(--bg-row);
            border-radius: 12px;
            padding: 14px 25px;
            margin-bottom: 8px;
            align-items: center;
            border: 1px solid var(--border-color);
            backdrop-filter: blur(12px);
            transition: all 0.2s ease;
        }
        .custom-table-row:hover {
            background-color: var(--bg-row-hover);
            border-color: rgba(214, 28, 78, 0.25);
            transform: translateX(-4px);
        }
        .row-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
            margin-left: 12px;
            border: 1px solid var(--border-color);
        }

        .rank-up { color: #2ecc71; }
        .rank-down { color: #e74c3c; }
        .coin-icon { color: #ffbc00; margin-left: 5px; }

        /* CTA Footer Panel */
        .cta-banner {
            background: linear-gradient(135deg, rgba(0, 180, 66, 0.08) 0%, rgba(0,0,0,0.03) 100%);
            border: 1px solid rgba(0, 180, 66, 0.15);
            border-radius: 16px;
            padding: 50px 30px;
            text-align: center;
            margin-top: 80px;
            margin-bottom: 40px;
            backdrop-filter: blur(10px);
        }
        .btn-cta-pink {
            background: linear-gradient(90deg, #d61c4e 0%, #b0103a 100%);
            color: #fff;
            border: none;
            padding: 12px 35px;
            border-radius: 30px;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(214, 28, 78, 0.25);
            transition: all 0.3s;
        }
        .btn-cta-pink:hover { color: #fff; opacity: 0.9; transform: translateY(-2px); }

        .btn-cta-white {
            background-color: var(--bg-card-front);
            color: var(--text-main);
            border: 1px solid var(--border-color);
            padding: 12px 35px;
            border-radius: 30px;
            font-weight: 700;
            transition: all 0.3s;
        }
        .btn-cta-white:hover { transform: translateY(-2px); }

        @media (max-width: 768px) {
            .podium-container {
                display: flex;
                flex-direction: column;
                gap: 50px;
            }
            .platform-rank-1 { order: -1; }
            .custom-table-row { font-size: 0.85rem; padding: 12px 10px; }
            .theme-switcher-wrapper { position: static; text-align: center; margin-bottom: 20px; }
            .btn-theme-toggle { margin: 0 auto; }
        }    :root {
                 --lb-bg-canvas: #0B0B0C;
                 --lb-bg-row: rgba(26, 15, 20, 0.65);
                 --lb-border-row: rgba(50, 30, 38, 0.8);
                 --lb-text-primary: #FFFFFF;
                 --lb-text-muted: #71717A;
                 --lb-text-coin: #FBBF24;
                 --lb-bg-coin: rgba(39, 39, 42, 0.6);

                 --lb-trend-up: #10B981;
                 --lb-trend-down: #EF4444;
             }

        body {
            background-color: var(--lb-bg-canvas);
            /* Ambient glow background replication */
            background-image: radial-gradient(circle at 45% 80%, rgba(16, 185, 129, 0.12) 0%, transparent 50%);
            background-attachment: fixed;
            color: var(--lb-text-primary);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }
        body.light-mode::after{
            background: unset;
        }
        .leaderboard-wrapper {
            max-width: 1000px;
            margin: 0 auto;
            padding-top: 2rem;
        }

        /* Strict Alignment Columns Layout Definition */
        .lb-col-rank { width: 8%; flex-shrink: 0; text-align: center; }
        .lb-col-user { width: 32%; flex-shrink: 0; }
        .lb-col-followers { width: 20%; flex-shrink: 0 }
        .lb-col-wins { width: 20%; flex-shrink: 0; }
        .lb-col-points { width: 20%; flex-shrink: 0; display: flex; justify-content: flex-end; }

        /* Header Styling */
        .lb-header {
            color: var(--lb-text-muted);
            font-size: 0.8rem;
            font-weight: 500;
            padding: 0 24px 12px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.03);
        }

        /* List Row Component Customizations */
        .lb-row {
            background-color: var(--lb-bg-row);
            border: 1px solid var(--lb-border-row);
            border-radius: 10px;
            padding: 10px 24px;
            margin-bottom: 8px;
            transition: background-color 0.15s ease-in-out, transform 0.15s ease-in-out;
            cursor: pointer;
        }

        .lb-row:hover {
            background-color: rgba(38, 22, 29, 0.85);
            transform: scale(1.002);
        }

        /*!* User Profile Structural Sub-components *!*/
        /*.avatar-wrapper {*/
        /*    position: relative;*/
        /*    width: 38px;*/
        /*    height: 38px;*/
        /*    border-radius: 50%;*/
        /*    background: linear-gradient(135deg, #3A3F47, #18191B);*/
        /*    padding: 2px;*/
        /*}*/

        .avatar-img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-info {
            line-height: 1.3;
        }

        .user-name {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--lb-text-primary);
        }
        .user-name a{
            color: var(--text-primary) !important;
        }
        .user-tag {
            font-size: 0.725rem;
            color: var(--lb-text-muted);
        }

        /* Metrics Styling */
        .metric-value {
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* Trend Indicators */
        .trend-indicator {
            font-size: 0.75rem;
            margin-right: 6px;
        }
        .trend-up { color: var(--lb-trend-up); }
        .trend-down { color: var(--lb-trend-down); }

        /* Points Capsule Badge */
        .points-badge {
            background-color: var(--lb-bg-coin);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            padding: 4px 12px;
            /*min-width: 90px;*/
            display: inline-flex;
            align-items: center;
            justify-content: flex-start;
            gap: 8px;
            display: flex;
            padding: 6px 8px;
            align-items: center;
            gap: 4px;
            border-radius: 6px;
            background: var(--glass-bg, rgba(148, 151, 156, 0.10));
        }

        .coin-icon {
            color: var(--lb-text-coin);
            font-size: 0.85rem;
            filter: drop-shadow(0 0 2px rgba(251, 191, 36, 0.3));
        }

        .coin-value {
            font-size: 0.85rem;
            font-weight: 700;
            color: white;
            /* Text sm/Semibold */
            font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
            font-size: 14px;
            font-style: normal;
            font-weight: 450;
            line-height: 20px; /* 142.857% */
        }
        /* --- THE FIGMA GREEN BLUR OVERLAY CONTAINER --- */
        .figma-ambient-overlay {
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
            max-width: 1399px;
            height: 100%;
            max-height: 1800px;
            pointer-events: none;
            z-index: 0;
            opacity: 0.6; /* Controls blending intensity with the dark theme */

            /* Hardware acceleration layer configuration to prevent browser stuttering */
            will-change: filter;
            transform-style: preserve-3d;
            backface-visibility: hidden;
        }

        .figma-ambient-overlay svg {
            width: 100%;
            height: 100%;
        }

        /* Applying your exact figma blur value dynamically to the shape path */
        .figma-ambient-overlay path {
            filter: blur(187.95px);
            -webkit-filter: blur(187.95px); /* Safari support */
        }
        /* ==========================================================================
               4. CTA SECTION WITH 4-CORNER DOTS GRID (تراز دقیق فایگما)
               ========================================================================== */
        .cta-section-wrapper {
            position: relative;
            /*border-radius: 24px;*/
            overflow: hidden;
            background-color: #0E1311;
            height: 500px;
            /* تصویر پایه سه بعدی استوانه ای */
            background-image: url({{asset('assets/img/leaderboard_cta.png')}});
            background-size: cover;
            background-position: left center;
            background-repeat: no-repeat;

            border: 1px solid rgba(255, 255, 255, 0.04);
            padding: 60px 40px;
            box-shadow: 0 20px 40px -15px rgba(0,0,0,0.6);
            transition: background-color 0.3s;
        }

        /* تولید گرید نقطه‌ای دقیقاً در ۴ گوشه با استفاده از شبه‌المان‌ها */
        .cta-section-wrapper::before,
        .cta-section-wrapper::after {
            content: "";
            position: absolute;
            width: 300px;
            height: 200px;
            z-index: 2;
            pointer-events: none;
            background-image: radial-gradient(var(--cta-dots-color) 1.2px, transparent 1.2px);
            background-size: 14px 14px;
        }

        /* گرید گوشه بالا راست و پایین راست */
        .cta-section-wrapper::before {
            top: 20px;
            right: 20px;
            /* با استفاده از دو پترن یا به صورت خطی پایین را هم پوشش میدهیم */
            box-shadow: 0 calc(100% - 130px) 0 0 transparent; /* رزرو هندلینگ پویا */
        }

        /* تکثیر لایه‌ها برای ایجاد ۴ گوشه مجزا بدون تداخل با تصویر وسط */
        .cta-corner-dots-bottom {
            position: absolute;
            inset: 0;
            z-index: 2;
            pointer-events: none;
        }
        .cta-corner-dots-bottom::before,
        .cta-corner-dots-bottom::after {
            content: "";
            position: absolute;
            width: 300px;
            height: 200px;
            background-image: radial-gradient(var(--cta-dots-color) 1.2px, transparent 1.2px);
            background-size: 14px 14px;
        }

        /* مکان‌یابی دقیق چهار بلوک گوشه‌ای */
        .cta-section-wrapper::before { top: 20px; right: 20px; } /* بالا راست */
        .cta-section-wrapper::after { top: 20px; left: 20px; } /* بالا چپ */
        .cta-corner-dots-bottom::before { bottom: 20px; right: 20px; } /* پایین راست */
        .cta-corner-dots-bottom::after { bottom: 20px; left: 20px; } /* پایین چپ */


        /* لایه مالتی‌پلای گرادینت تیره سمت چپ برای وضوح متن منوها */
        .cta-cover-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(11, 14, 13, 0.1) 0%, rgba(11, 10, 14, 0.85) 65%);
            z-index: 1;
            pointer-events: none;
        }


        .cta-content-box {
            position: relative;
            text-align: center;
            margin: auto;
            z-index: 5;
        }
        .cta-content-box h2{
            font-size:72px !important;
        }


        .btn-cta-join {
            background-color: rgba(255, 255, 255, 0.9);
            color: #111827 !important;
            font-weight: 800;
            border-radius: 14px;
            padding: 14px 32px;
            border: 1px solid transparent;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.2s;
        }
        .btn-cta-join:hover {
            background-color: #FFFFFF;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 255, 255, 0.15);
        }

        [data-theme="light"] .btn-cta-join {
            background-color: #1F2937;
            color: #FFFFFF !important;
        }

        .lb-heading{
            color: var(--text-text-tertiary-600, #94979C);
            text-align: right;

            /* Text sm/Regular */
            font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
            font-size: 14px;
            font-style: normal;
            font-weight: 325;
            line-height: 20px; /* 142.857% */
        }
        .lb-col{
            color: token('color.text');
            text-align: right;

            /* Text sm/Semibold */
            font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
            font-size: 14px;
            font-style: normal;
            font-weight: 450;
            line-height: 20px; /* 142.857% */
        }
        @media (max-width: 767.98px) {
            /* حفظ خط افقی و چینش در مرکز صفحه */
            .flex-nowrap-mobile {
                display: flex !important;
                flex-direction: row !important;
                flex-wrap: nowrap !important;
                justify-content: center !important;
                align-items: flex-end !important;
            }

            /* اعمال دقیق عرض 106px بر روی بلاک سکوها */
            .flex-nowrap-mobile .col-12 {
                flex: 0 0 106px !important;
                width: 106px !important;
                max-width: 106px !important;
                padding-left: 2px !important;
                padding-right: 2px !important;
                box-sizing: border-box !important;
            }

            /* قفل کردن ترتیب بصری موبایل بر اساس فایگما (راست به چپ: ۳، ۱، ۲) */
            .order-mobile-1 { order: 1 !important; } /* رتبه ۲ در چپ */
            .order-mobile-2 { order: 2 !important; } /* رتبه ۱ در وسط */
            .order-mobile-3 { order: 3 !important; } /* رتبه ۳ در راست */

            /* مینی‌مال سازی اندازه آواتارها برای عرض ۱۰۶ پیکسل */
            .avatar-circle {
                width: 58px !important;
                height: 58px !important;
            }
            .platform-rank-1 .avatar-circle {
                width: 70px !important;
                height: 70px !important;
            }

            .player-name {
                font-size: 11px !important;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                margin-bottom: 4px !important;
            }

            .podium-block-front {
                padding: 10px 4px !important;
                height: 142px;
            }

            .podium-svg-top{
                height: 23px;
            }
            .platform-rank-2 .podium-block-front,
            .platform-rank-3 .podium-block-front {
                height: 125px !important; /* تناسب بهینه با عرض ۱۰۶ پیکسل */
            }

            .podium-block-front .text-white {
                font-size: 10px !important;
            }

            .podium-block-front .score {
                font-size: 11px !important;
            }

            .podium-block-front img {
                transform: scale(0.7);
            }

            /* کوچک‌سازی لوگوی نفر اول تاج آتوریت برای جلوگیری از بیرون‌زدگی */
            .platform-rank-1 .podium-block-front img[src*="leaderboard_leader"] {
                width: 80px !important;
                transform: none !important;
            }
        }
        /* ---- Replace the existing body.light-mode block with this ---- */
        body.light-mode {
            /* --- Light Mode Theme (matching the reference image) --- */
            --bg-base: #fdf2f4;
            --bg-overlay-gradient: linear-gradient(to bottom, rgba(253, 242, 244, 0.85) 0%, rgba(253, 242, 244, 1) 100%);
            --bg-banner-opacity: 0.15;
            --bg-card-top: #f0e0e4;
            --bg-card-front: #ffffff;
            --bg-row: rgba(255, 255, 255, 0.95);
            --bg-row-hover: #ffffff;
            --text-main: #1a1a2e;
            --text-muted: #6b7280;
            --list-green-glow: rgba(255, 100, 150, 0.25);
            --input-bg: rgba(255, 255, 255, 0.9);
            --border-color: rgba(0, 0, 0, 0.08);

            --primary-color: #e53935;
            --gold-color: #f59e0b;

            --glass-bg: rgba(255, 255, 255, 0.8);
            --glass-border: rgba(0, 0, 0, 0.08);

            --bg-main: #fdf2f4;
            --text-primary: #1a1a2e;
            --text-secondary: #6b7280;

            --sidebar-bg: #ffffff;

            --platform-top-stop1: #f0e0e4;
            --platform-top-stop2: #ffffff;

            --cta-dots-color: rgba(0, 0, 0, 0.08);
            --cta-text-sub: #6b7280;

            /* Leaderboard table vars */
            --lb-bg-canvas: #fdf2f4;
            --lb-bg-row: rgba(255, 255, 255, 0.95);
            --lb-border-row: rgba(0, 0, 0, 0.06);
            --lb-text-primary: #1a1a2e;
            --lb-text-muted: #9ca3af;
            --lb-text-coin: #f59e0b;
            --lb-bg-coin: rgba(245, 158, 11, 0.1);
            --lb-trend-up: #10b981;
            --lb-trend-down: #ef4444;
        }

        /* ---- Light Mode Specific Overrides ---- */

        /* Body background with soft pink ambient glow */
        body.light-mode {
            background-color: #fdf2f4;
            background-image: radial-gradient(circle at 45% 80%, rgba(255, 100, 150, 0.12) 0%, transparent 50%);
        }

        /* Leaderboard title gradient for light mode */
        body.light-mode .leaderboard-title {
            background: linear-gradient(90deg, #1a1a2e 0%, #6b7280 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
        }

        /* Search input */
        body.light-mode .search-input {
            background-color: rgba(255, 255, 255, 0.1);
            border-color: rgba(0, 0, 0, 0.08);
            color: #1a1a2e;
        }
        body.light-mode .search-input::placeholder {
            color: #9ca3af;
        }
        body.light-mode .search-input:focus {
            background-color: #ffffff;
            border-color: #e53935;
            box-shadow: 0 0 15px rgba(229, 57, 53, 0.15);
        }

        /* Filter selects */
        body.light-mode .filter-select {
            background-color: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            color: #1a1a2e !important;
        }
        body.light-mode .filter-select option {
            background-color: #ffffff;
            color: #1a1a2e;
        }
        body.light-mode .filter-select:focus {
            border-color: rgba(229, 57, 53, 0.3) !important;
        }
        body.light-mode .filter-select:hover {
            background-color: rgba(255, 255, 255, 1) !important;
            border-color: rgba(0, 0, 0, 0.12) !important;
        }

        /* Podium blocks - override hardcoded dark gradient */
        body.light-mode .podium-block-front {
            background: linear-gradient(180deg, #ffffff 0%, #f8f0f2 50%, #f0e0e4 100%);
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            box-shadow: 0 10px 30px rgba(229, 57, 53, 0.08);
        }

        /* Podium text that uses .text-white hardcoded */
        body.light-mode .podium-block-front .text-white {
            color: #1a1a2e !important;
        }

        /* Score gradient text in podium */
        body.light-mode .podium-block-front .score {
            background: linear-gradient(90deg, #f59e0b 0%, #d97706 100%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Player name */
        body.light-mode .player-name {
            color: #1a1a2e;
        }

        /* Avatar circle background */
        body.light-mode .avatar-circle {
            background: #ffffff;
            border-color: rgba(0, 0, 0, 0.05);
        }

        /* Leaderboard list rows */
        body.light-mode .lb-row {
            background-color: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        }
        body.light-mode .lb-row:hover {
            background-color: #ffffff;
            border-color: rgba(229, 57, 53, 0.2);
            box-shadow: 0 4px 15px rgba(229, 57, 53, 0.08);
        }

        body.light-mode .lb-header {
            color: #9ca3af;
            border-bottom-color: rgba(0, 0, 0, 0.05);
        }

        body.light-mode .user-name {
            color: #1a1a2e;
        }
        body.light-mode .user-tag {
            color: #9ca3af;
        }

        body.light-mode .metric-value {
            color: #1a1a2e;
        }

        body.light-mode .points-badge {
            background-color: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.15);
        }
        body.light-mode .coin-value {
            color: #1a1a2e;
        }

        /* Green ambient overlay - softer in light mode */
        body.light-mode .figma-ambient-overlay {
            opacity: 0.3;
        }
        body.light-mode .figma-ambient-overlay path {
            fill: #ff6b9d;
        }

        /* List outer wrapper green glow becomes pink */
        body.light-mode .list-outer-wrapper::before {
            background: rgba(255, 100, 150, 0.2);
        }


        /* Buttons */
        body.light-mode .btn-outline {
            border-color: rgba(0, 0, 0, 0.12);
            color: #1a1a2e;
        }

        /* Medal badges border glow stays but softer */
        body.light-mode .rank-1-glow {
            border: 6px solid rgba(255, 215, 0, 0.6);
            box-shadow: 0 4px 40px 8px rgba(255, 215, 0, 0.25);
        }
        body.light-mode .rank-2-glow {
            border: 6px solid rgba(192, 192, 192, 0.7);
            box-shadow: 0 4px 40px 8px rgba(192, 192, 192, 0.2);
        }
        body.light-mode .rank-3-glow {
            border: 6px solid rgba(205, 127, 50, 0.7);
            box-shadow: 0 4px 40px 8px rgba(205, 127, 50, 0.2);
        }

        /* body::before banner opacity already handled by variable */
        /* body::after overlay already handled by variable */
    </style>

    <div class="container my-5 py-5">

        <!-- Header & Filters -->
        <header class="leaderboard-header">
            <h1 class="leaderboard-title">برترین های آتوریت</h1>

            <form id="rankingFilter" action="" method="GET">
                <input type="hidden" value="{{ $page ?? 1 }}" name="page">

                <!-- Search Bar -->
                <div class="search-container mb-4">
                    <input type="text" id="playerSearch" name="s" class="search-input w-100" placeholder="جستجوی بازیکن..." value="{{ $requestData->get('s', '') }}">
                    <i class="bi bi-search search-icon" onclick="document.getElementById('rankingFilter').submit();" style="cursor: pointer;"></i>
                </div>

                <!-- Filters Dropdowns -->
                <div class="row g-2 justify-content-center mx-auto" style="max-width: 800px;">
                    <!-- Games -->
                    <div class="col-6 col-md-3">
                        <select class="form-select filter-select" name="game_id" onchange="document.getElementById('rankingFilter').submit();">
                            <option value="0" {{ $requestData->get('game_id') == 0 ? 'selected' : '' }}>همه بازی ها</option>
                            @foreach($games as $game)
                                <option value="{{ $game->id }}" {{ $requestData->get('game_id') == $game->id ? 'selected' : '' }}>
                                    {{ $game->name() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Provinces -->
                    <div class="col-6 col-md-3">
                        <select class="form-select filter-select" name="province_id" id="province_select">
                            <option value="0" {{ $requestData->get('province_id') == 0 ? 'selected' : '' }}>همه استان ها</option>
                            @foreach($provinces as $province)
                                <option value="{{ $province->id }}" {{ $requestData->get('province_id') == $province->id ? 'selected' : '' }}>
                                    {{ $province->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Cities -->
                    <div class="col-6 col-md-3">
                        <select class="form-select filter-select" name="city_id" id="city_select" onchange="document.getElementById('rankingFilter').submit();">
                            <option value="0" {{ $requestData->get('city_id') == 0 ? 'selected' : '' }}>همه شهرها</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" {{ old('city_id', $requestData->get('city_id')) == $city->id ? 'selected' : '' }}>
                                    {{ $city->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Gender -->
                    <div class="col-6 col-md-3">
                        <select class="form-select filter-select" name="gender" onchange="document.getElementById('rankingFilter').submit();">
                            <option value="0" {{ $requestData->get('gender') == 0 ? 'selected' : '' }}>جنسیت (همه)</option>
                            <option value="1" {{ $requestData->get('gender') == 1 ? 'selected' : '' }}>آقا</option>
                            <option value="2" {{ $requestData->get('gender') == 2 ? 'selected' : '' }}>خانم</option>
                        </select>
                    </div>
                </div>
            </form>
        </header>

        @php
            // جداسازی سه نفر اول برای سکو (در صورتی که صفحه اول باشد)
            $topThree = $page == 1 ? $players->take(3) : collect();
            $rank2 = $topThree->get(1); // نفر دوم
            $rank1 = $topThree->get(0); // نفر اول
            $rank3 = $topThree->get(2); // نفر سوم
        @endphp

        @if($page == 1 && $topThree->count() > 0)
            <!-- Podium Section (Top 3) -->
            <section class="row podium-container align-items-end justify-content-center g-2 mx-auto flex-nowrap-mobile" style="max-width: 1000px;">

                <!-- رتبه ۳: سمت راست -->
                <div class="col-12 col-md-4 order-mobile-1">
                    @if($rank3)
                        @php $rank3Stats = $rank3->getMatchStats(); @endphp
                        <div class="platform-box platform-rank-3">
                            <div class="avatar-wrapper-box">
                                <a href="{{ $rank3->url() }}">
                                    <img src="{{ $rank3->avatar() }}" alt="{{ $rank3->displayName() }}" class="avatar-circle rank-3-glow" onerror="this.src='/assets/img/default.jpg'">
                                </a>
                            </div>
                            <div class="player-name"><a href="{{ $rank3->url() }}" class="text-white text-decoration-none">{{ $rank3->displayName() }}</a></div>

                            <div class="podium-block">
                                <svg class="podium-svg-top" viewBox="0 0 353 33" fill="none" preserveAspectRatio="none">
                                    <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#paint_linear_p3)"/>
                                    <defs>
                                        <linearGradient id="paint_linear_p3" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                            <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                            <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                        </linearGradient>
                                    </defs>
                                </svg>
                                <div class="podium-block-front" style="height: 200px">
                                    <div class="medal-badge medal-3"><img src="{{ asset('assets/img/bronze.svg') }}" alt="Bronze"></div>
                                    <div class="text-white" style="font-weight: bold">{{ $rank3Stats['wins'] ?? 0 }} برد</div>
                                    <hr style="width: 90%;margin-left: auto;margin-right: auto;">
                                    <div class="fw-bold fs-5 score">{{ number_format($rank3->rank) }} <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin"></div>
                                    <div class="text-white d-none d-md-block" style="font-size: 14px">امتیاز</div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- رتبه ۱: وسط -->
                <div class="col-12 col-md-4 order-mobile-2">
                    @if($rank1)
                        @php $rank1Stats = $rank1->getMatchStats(); @endphp
                        <div class="platform-box platform-rank-1">
                            <div class="avatar-wrapper-box">
                                <a href="{{ $rank1->url() }}">
                                    <img src="{{ $rank1->avatar() }}" alt="{{ $rank1->displayName() }}" class="avatar-circle rank-1-glow" onerror="this.src='/assets/img/default.jpg'">
                                </a>
                            </div>
                            <div class="player-name"><a href="{{ $rank1->url() }}" class="text-white text-decoration-none">{{ $rank1->displayName() }}</a></div>

                            <div class="podium-block">
                                <svg class="podium-svg-top" viewBox="0 0 353 33" fill="none" preserveAspectRatio="none">
                                    <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#paint_linear_p3)"/>
                                    <defs>
                                        <linearGradient id="paint_linear_p3" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                            <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                            <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                        </linearGradient>
                                    </defs>
                                </svg>
                                <div class="podium-block-front">
                                    <img style="width: 178px"
                                         class="theme-dependent-img"
                                         src="{{ asset('assets/img/leaderboard_leader.svg') }}"
                                         data-src-dark="{{ asset('assets/img/leaderboard_leader.svg') }}"
                                         data-src-light="{{ asset('assets/img/leaderboard_leader_light.svg') }}"
                                         alt="">
                                    <div class="text-white" style="font-weight: bold">{{ $rank1Stats['wins'] ?? 0 }} برد</div>
                                    <hr style="width: 90%;margin-left: auto;margin-right: auto;">
                                    <div class="fw-bold fs-4 score">{{ number_format($rank1->rank) }} <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin"></div>
                                    <div class="text-white d-none d-md-block" style="font-size: 14px">امتیاز</div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
                <!-- رتبه ۲: سمت چپ -->
                <div class="col-12 col-md-4 order-mobile-3">
                    @if($rank2)
                        @php $rank2Stats = $rank2->getMatchStats(); @endphp
                        <div class="platform-box platform-rank-2">
                            <div class="avatar-wrapper-box">
                                <a href="{{ $rank2->url() }}">
                                    <img src="{{ $rank2->avatar() }}" alt="{{ $rank2->displayName() }}" class="avatar-circle rank-2-glow" onerror="this.src='/assets/img/default.jpg'">
                                </a>
                            </div>
                            <div class="player-name"><a href="{{ $rank2->url() }}" class="text-white text-decoration-none">{{ $rank2->displayName() }}</a></div>

                            <div class="podium-block">
                                <svg class="podium-svg-top" viewBox="0 0 353 33" fill="none" preserveAspectRatio="none">
                                    <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#paint_linear_p3)"/>
                                    <defs>
                                        <linearGradient id="paint_linear_p3" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                            <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                            <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                        </linearGradient>
                                    </defs>
                                </svg>
                                <div class="podium-block-front" style="height: 200px;">
                                    <div class="medal-badge medal-2"><img src="{{ asset('assets/img/silver.svg') }}" alt="Silver"></div>
                                    <div class="text-white" style="font-weight: bold">{{ $rank2Stats['wins'] ?? 0 }} برد</div>
                                    <hr style="width: 90%;margin-left: auto;margin-right: auto;">
                                    <div class="fw-bold fs-5 score">{{ number_format($rank2->rank) }} <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin"></div>
                                    <div class="text-white d-none d-md-block" style="font-size: 14px">امتیاز</div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>


            </section>
        @endif

        <!-- Leaderboard List -->
        <div class="container mt-4">
            <div class="leaderboard-wrapper">
                <div class="lb-header d-flex align-items-center mb-2 d-none d-md-flex">
                    <div class="lb-heading lb-col-rank">رنک</div>
                    <div class="lb-heading lb-col-user">نام کاربر</div>
                    <div class="lb-heading lb-col-followers">دنبال کنندگان</div>
                    <div class="lb-heading lb-col-wins">برد</div>
                    <div class="lb-heading lb-col-points text-start px-2">امتیاز</div>
                </div>

                <div class="lb-body">
                    @forelse($players as $player)
                        @php
                            /** @var \App\Models\User $player */
                            $rowCounter = $pageCounter + $loop->iteration;
                            $matchesStatus = $player->getMatchStats();
                            $countOfWins = $matchesStatus['wins'] ?? 0;
                            $followersCount = method_exists($player, 'followersCount') ? $player->followersCount() : ($player->followers_count ?? 0);
                        @endphp

                        <div class="lb-row d-flex align-items-center">
                            <div class="lb-col-start lb-col-rank d-flex align-items-center">
                                <span class="fw-bold me-1">{{ $rowCounter }}</span>
                                {{-- روند تغییر رتبه اختیاری --}}
{{--                                @if(isset($player->trend) && $player->trend == 'down')--}}
{{--                                    <span class="trend-indicator trend-down"><i class="fa-solid fa-arrow-down"></i></span>--}}
{{--                                @else--}}
{{--                                    <span class="trend-indicator trend-up"><i class="fa-solid fa-arrow-up"></i></span>--}}
{{--                                @endif--}}
                            </div>
                            <div class="lb-col lb-col-user d-flex align-items-center gap-2">
                                <div class="avatar-wrapper mb-0"  style="width: 32px;height:32px;">
                                    <a href="{{ $player->url() }}">
                                        <img src="{{ $player->avatar() }}" alt="{{ $player->displayName() }}" class="avatar-img" onerror="this.src='/assets/img/default.jpg'" />
                                    </a>
                                </div>
                                <div class="user-info">
                                    <div class="user-name">
                                        <a href="{{ $player->url() }}" class="text-white text-decoration-none">
                                            {{ $player->displayName() }}
                                        </a>
                                        @if($player->blueTick())
                                            <i class="icon-blue-tick ms-1" style="color: #1da1f2;"></i>
                                        @endif
                                    </div>
                                    <div class="user-tag">{{ $player->username() }}</div>
                                </div>
                            </div>
                            <div class="lb-col lb-col-followers metric-value d-none d-md-flex">{{ number_format($followersCount) }}</div>
                            <div class="lb-col lb-col-wins metric-value d-none d-md-flex">{{ number_format($countOfWins) }}</div>
                            <div class="lb-col lb-col-points">
                                <div class="points-badge">
                                    <span class="coin-value">{{ number_format($player->rank) }}</span>
                                    <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold">
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-white py-4">
                            بازیکنی با این مشخصات یافت نشد.
                        </div>
                    @endforelse
                </div>

            </div>

            <!-- Pagination -->
            <div class="pagination-wrapper mt-4">
                {{ $players->appends(request()->query())->links() }}
            </div>
        </div>

    </div>
    <div class="max-w-4xl mx-auto mt-5 pt-4">
        <div class="cta-section-wrapper">
            <div class="cta-cover-overlay"></div>

            <div class="cta-corner-dots-bottom"></div>

            <div class="cta-content-box text-right col-12 col-md-8 col-lg-7 pr-md-4">
                <h2 class="fw-black mb-3" style="color:#CECFD2;font-size: 2.3rem; tracking-wide: -1px;">آماده رقابت هستی؟</h2>
                <p class="mb-5 lh-lg" style="color:#CECFD2;; font-size: 18px; font-weight: 500;">
                    تورنومنت بساز، رقابت کن و بخشی از کامیونیتی حرفه‌ای گیمرها باش.
                </p>

                <div class="d-flex flex-wrap gap-3 justify-content-center">
                    <a href="{{route('dashboard.competitions.create')}}" class="btn btn-cta-create shadow-sm">
                        <img src="{{asset('assets/img/home/trophy.svg')}}" alt="">
                        <span>ایجاد تورنومنت</span>
                    </a>
                    <a href="{{route('competitions')}}" class="btn btn-cta-join shadow-sm">
                        <img src="{{asset('assets/img/home/flag.svg')}}" alt="">
                        <span>پیوستن به مسابقات</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('script')
    <script>
        $(document.body).ready(function() {
            // Debounce Search Typing
            let typingTimer;
            let doneTypingInterval = 600;
            $('#playerSearch').on('keyup', function() {
                clearTimeout(typingTimer);
                typingTimer = setTimeout(function() {
                    $('#rankingFilter').submit();
                }, doneTypingInterval);
            }).on('keydown', function() {
                clearTimeout(typingTimer);
            });

            // Dynamic Cities Fetching on Province Change
            $('#province_select').on('change', function() {
                let provinceId = $(this).val();
                let citySelect = $('#city_select');

                $.ajax({
                    url: `{{ route('api.cities') }}`,
                    type: "GET",
                    data: { 'province_id': provinceId },
                    success: function(response) {
                        citySelect.empty();
                        citySelect.append('<option value="0">همه شهرها</option>');

                        if (response.ok && response.cities) {
                            response.cities.forEach(function(city) {
                                citySelect.append(`<option value="${city.id}">${city.name}</option>`);
                            });
                        }
                        $('#rankingFilter').submit();
                    },
                    error: function(xhr) {
                        console.error("خطا در دریافت لیست شهرها");
                        $('#rankingFilter').submit();
                    }
                });
            });
        });
        let currentTheme = 'dark';

        const desktopThemeBtns = document.querySelectorAll('#desktopThemeToggle .theme-btn');
        const mobileThemeBtns = document.querySelectorAll('#mobileThemeToggle button');

        function setTheme(theme) {
            currentTheme = theme;

            document.body.classList.toggle('light-mode', theme === 'light');
            document.documentElement.setAttribute('data-theme', theme);

            // Update desktop buttons
            desktopThemeBtns.forEach(btn => {
                btn.classList.toggle(
                    'active',
                    btn.classList.contains(theme)
                );
            });

            // Update mobile buttons
            mobileThemeBtns.forEach(btn => {
                btn.classList.toggle(
                    'active',
                    btn.dataset.themeVal === theme ||
                    (theme === 'dark' && btn.dataset.themeVal === 'auto')
                );
            });

            // Update images
            document.querySelectorAll('.theme-dependent-img').forEach(img => {
                const src = img.dataset[`src${theme.charAt(0).toUpperCase() + theme.slice(1)}`];
                // equivalent to:
                // theme === 'dark' ? img.dataset.srcDark : img.dataset.srcLight
                if (src) img.src = src;
            });

            renderPillars(theme === 'dark');
        }

        // Desktop buttons
        desktopThemeBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                setTheme(btn.classList.contains('light') ? 'light' : 'dark');
            });
        });

        // Mobile buttons
        mobileThemeBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                // Treat "auto" as dark, or implement system preference if desired
                const theme = btn.dataset.themeVal === 'light' ? 'light' : 'dark';
                setTheme(theme);
            });
        });

        // Initial theme
        setTheme(currentTheme);

    </script>
@endsection