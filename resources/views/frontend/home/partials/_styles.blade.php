<style>
    .share-row {
        display: flex;
        align-items: center;
        gap: 6px;
        justify-content: center;
        margin-top: 10px;
    }

    .share-label {

        font-size: 11px; color: rgba(255,255,255,0.3);
    }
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

    /* Full-width background on the section itself so it always covers all content */
    .best-players::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 700px;
        background-image: var(--game-banner-url);
        background-size: cover;
        background-position: center top;
        background-repeat: no-repeat;
        opacity: var(--bg-banner-opacity);
        z-index: 0;
        transition: opacity 0.4s ease;
        pointer-events: none;
    }

    .best-players::after {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1500px;
        background: var(--bg-overlay-gradient);
        z-index: 0;
        transition: background 0.4s ease;
        pointer-events: none;
    }

    /* Removed: .best-players .container--1500::before/after — now on the section */
    .best-players .container--1500::before,
    .best-players .container--1500::after {
        content: none;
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
        -webkit-text-fill-color: transparent;
        display: inline-block;
        font-weight: 900;
        margin-bottom: 25px;
        margin-top: 25px;
        text-shadow: 0 2px 12px rgba(0, 0, 0, 0.15);
    }
    body.light-mode .leaderboard-title {
        background: linear-gradient(270deg, rgba(98, 98, 98, 0.75) 0%, #2b2b2b 100%);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
        text-shadow: none;
    }

    /* Filter Controls */
    .search-container {
        max-width: 800px;
        margin: 0 auto 20px auto;
        position: relative;
    }
    .search-input {
        background: var(--glass-bg, rgba(148, 151, 156, 0.10));
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 8px;
        color: var(--text-main);
        width: 100%;
        max-width: 800px;
        height: 44px;
        padding: 8px 50px 8px 8px;
        display: flex;
        align-items: center;
        transition: all 0.3s ease;
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.06);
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
        width: 110px;
        height: 110px;
        border-radius: 50%;
        object-fit: cover;
        display: block;
        transition: transform 0.3s ease, box-shadow 0.3s;
    }
    /*
     * Rank rings via stacked box-shadow — no border/padding needed.
     * Layer 1: 0 0 0 3px dark gap (inner spacing between image and ring)
     * Layer 2: 0 0 0 8px ring color (the colored ring itself, 5px wide beyond gap)
     * Layer 3: spread glow
     */
    /*.rank-1-glow {*/
    /*    box-shadow:*/
    /*        0 0 0 3px var(--bg-main, #0a0b0d),*/
    /*        0 0 0 8px #FBBF00,*/
    /*        0 0 32px 10px rgba(251, 191, 0, 0.55);*/
    /*}*/
    /* Outer glow ring span */
    .avatar-outer-ring {
        position: absolute;
        inset: -14px;
        border-radius: 50%;
        pointer-events: none;
    }
    .rank-1-outer-ring,
    .rank-2-outer-ring,
    .rank-3-outer-ring {
        border: none;
        box-shadow: none;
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
    .platform-rank-1 .podium-block-front {
        /*border-top: 1px solid rgba(241, 0, 57, 0.45);*/
        background: linear-gradient(180deg, #392025 0%, #23181A 37.37%, rgba(10, 11, 13, 0.00) 82.23%);
        box-shadow: 0 15px 35px rgba(0,0,0,0.15), 0 0 40px 4px rgba(241, 0, 57, 0.10);
    }
    .platform-rank-2 .podium-block-front {
        /*border-top: 1px solid rgba(192, 192, 192, 0.40);*/
        background: linear-gradient(180deg, #392025 0%, #23181A 37.37%, rgba(10, 11, 13, 0.00) 82.23%);
        box-shadow: 0 15px 35px rgba(0,0,0,0.15), 0 0 40px 4px rgba(192, 192, 192, 0.08);
    }
    .platform-rank-3 .podium-block-front {
        /*border-top: 1px solid rgba(205, 127, 50, 0.40);*/
        background: linear-gradient(180deg, #392025 0%, #23181A 37.37%, rgba(10, 11, 13, 0.00) 82.23%);
        box-shadow: 0 15px 35px rgba(0,0,0,0.15), 0 0 40px 4px rgba(205, 127, 50, 0.08);
    }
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
        font-size: 14px;
        font-weight: 400;
        line-height: 20px;
    }
    body.light-mode .table-header-row {
        color: #535862;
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
        border-radius: 12px;
        background: #F4F4F4;
    }
    .btn-cta-white:hover { transform: translateY(-2px); }

    @media (max-width: 768px) {
        .podium-container {
            display: flex;
            flex-direction: column;
            gap: 10px;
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
        /*background-image: radial-gradient(circle at 45% 80%, rgba(16, 185, 129, 0.12) 0%, transparent 50%);*/
        background-attachment: fixed;
        color: var(--lb-text-primary);
        font-family: YekanBakh, "Yekan Bakh FaNum VF", "Vazirmatn", sans-serif;
        overflow-x: hidden;
        overflow-x: clip;
        max-width: 100vw;
        width: 100%;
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
        border: none;
        border-radius: 12px;
        padding: 6px 16px;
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
        /* Dark mode: rgba(255,255,255,0.6) per Figma node 1:1470 */
        color: rgba(255, 255, 255, 0.60);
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
        display: flex;
        padding: 6px 8px;
        align-items: center;
        gap: 4px;
        border-radius: 6px;
        /* Dark mode: near-black per Figma node 1:1470 */
        background: #161213;
        border: none;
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

    body.light-mode .btn-cta-join {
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
        .avatar-card {
            width: 72px !important;
            height: 72px !important;
        }
        .avatar-card .avatar-aura::before { border-width: 3px !important; }
        .avatar-card .avatar-aura::after  { inset: 4px !important; border-width: 3px !important; }
        .avatar-card .avatar-image        { inset: 7px !important; }

        .platform-rank-1 .avatar-card {
            width: 86px !important;
            height: 86px !important;
        }
        .platform-rank-1 .avatar-card .avatar-aura::before { border-width: 4px !important; }
        .platform-rank-1 .avatar-card .avatar-aura::after  { inset: 5px !important; border-width: 4px !important; }
        .platform-rank-1 .avatar-card .avatar-image        { inset: 9px !important; }

        .player-name {
            font-size: 12px !important;
            line-height: 18px !important;
            font-weight: 450 !important;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 4px !important;
            max-width: 100%;
        }

        .podium-block {
            overflow: visible;
        }

        .podium-block-front {
            position: relative;
            padding: 10px 4px !important;
            height: 142px;
            overflow: visible;
        }

        .podium-svg-top {
            position: relative;
            z-index: 2;
            height: 23px;
            margin-bottom: -7px;
        }

        .platform-rank-2 .podium-block-front,
        .platform-rank-3 .podium-block-front {
            height: 125px !important; /* تناسب بهینه با عرض ۱۰۶ پیکسل */
        }

        .podium-block-front .text-white {
            font-size: 12px !important;
            line-height: 18px !important;
            font-weight: 450 !important;
        }

        .podium-block-front .score {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            font-size: 11px !important;
            line-height: 1.1 !important;
            font-weight: 325 !important;
            margin-top: 2px;
        }

        .platform-rank-1 .podium-block-front .score {
            font-size: 12px !important;
            line-height: 19px !important;
        }

        .medal-badge {
            position: relative;
            top: -13px;
            width: 23px;
            height: 23px;
            margin: 0 auto -2px;
            box-shadow: none;
            z-index: 3;
        }

        .medal-badge img {
            width: 23px !important;
            height: 23px !important;
            transform: none !important;
            display: block;
        }

        .podium-block-front .score img {
            width: 12px !important;
            height: 12px !important;
            transform: none !important;
            flex-shrink: 0;
        }

        .platform-rank-1 .podium-block-front .text-white {
            font-size: 12px !important;
            line-height: 18px !important;
        }

        .platform-rank-2 .podium-block-front .text-white,
        .platform-rank-3 .podium-block-front .text-white {
            font-size: 12px !important;
            line-height: 18px !important;
        }

        /* کوچک‌سازی لوگوی نفر اول تاج آتوریت برای جلوگیری از بیرون‌زدگی */
        .platform-rank-1 .podium-block-front img[src*="leaderboard_leader"] {
            width: 80px !important;
            transform: none !important;
            top: -10px;
            position: absolute;
            z-index: 10;
        }
    }
    /* ---- Replace the existing body.light-mode block with this ---- */
    body.light-mode {
        /* --- Light Mode Theme (matching the reference image) --- */
        --bg-base: #fdf2f4;
        --bg-overlay-gradient: linear-gradient(to bottom, rgba(253, 242, 244, 0.75) 0%, rgba(253, 242, 244, 1) 100%);
        --bg-banner-opacity: 0.6;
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
        background-color: #fff;
        /*background-image: radial-gradient(circle at 45% 80%, rgba(255, 100, 150, 0.12) 0%, transparent 50%);*/
    }

    /* Leaderboard title gradient for light mode */
    body.light-mode .leaderboard-title {
        background: linear-gradient(270deg, #1a1a2e 0%, #6b7280 100%);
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
        /* Figma node 12:13022: same rgba(241,0,57,0.05) bg on light background */
        background-color: rgba(241, 0, 57, 0.05);
        border: none;
        box-shadow: none;
    }
    body.light-mode .lb-row:hover {
        background-color: rgba(241, 0, 57, 0.09);
        border: none;
        box-shadow: none;
    }

    body.light-mode .lb-header {
        color: #9ca3af;
        border-bottom-color: rgba(0, 0, 0, 0.05);
    }

    body.light-mode .user-name {
        color: #1a1a2e;
    }
    body.light-mode .user-tag {
        /* Figma node 12:13022: color.text.tertiary-600 = #535862 */
        color: #535862;
    }

    body.light-mode .metric-value {
        color: #1a1a2e;
    }

    body.light-mode .points-badge {
        /* Figma node 12:13022: var(--glass-bg, rgba(65,70,81,0.1)) */
        background: rgba(65, 70, 81, 0.10) !important;
        border: none;
    }
    body.light-mode .coin-value {
        color: #181d27;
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


    /* body::before banner opacity already handled by variable */
    /* body::after overlay already handled by variable */

    /* ==========================================================================
           GAMER COMMUNITY HERO (scoped so it doesn't clash with page-level styles)
           ========================================================================== */
    .gamer-community-hero {
        /* Exact Figma spec */
        display: flex;
        height: 558px;
        max-width: 74%;
        padding: 60px;
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
        align-self: stretch;
        /* Layout / decoration */
        direction: rtl;
        border-radius: 32px;
        background-color: #111115;
        background-image: linear-gradient(180deg, rgba(241,0,57,0.05) 0%, rgba(139,0,33,0.05) 100%);
        margin: 0 auto;
        width: 100%;
        position: relative;
        overflow: hidden;
    }

    .gamer-community-hero::before,
    .gamer-community-hero::after { content: none; }

    /* Inner row: two columns side by side (cards left, text right in RTL) */
    .gamer-community-hero .gch-heading {
        display: flex;
        flex-wrap: wrap;
        gap: 40px;
        align-items: flex-start;
        width: 100%;
        flex: 1 1 0;       /* grow to fill remaining section height */
        min-height: 0;     /* allow flex child to shrink below content size */
        position: relative;
        z-index: 1;
    }

    /* Text column (flex-1, visually on right in RTL) */
    .gamer-community-hero .gch-right-col {
        flex: 1 0 0;
        min-width: 320px;
        display: flex;
        flex-direction: column;
        gap: 40px;
        /*align-items: flex-end;*/
    }

    /* Cards column (fixed 381 px, visually on left in RTL) */
    .gamer-community-hero .gch-left-col {
        flex: 0 0 381px;
        width: 381px;
        min-width: 320px;
        align-self: stretch;
        display: flex;
        flex-direction: column;
    }

    /* Figma background layer 1 – radial orange glow
       Center sits 93 px above the section top → position at 50% -17%
       Radii derived from Figma SVG: 601 px wide (≈50%) × 510 px tall (≈91%) */
    .gamer-community-hero .gch-bg-gradient {
        position: absolute;
        inset: 0;
        pointer-events: none;
        z-index: 0;
        opacity: 0.4;
        background: radial-gradient(
            ellipse 50% 91% at 50% -17%,
            rgba(255,255,255,1)       7.35%,
            rgba(255,212,199,0.95)   11.57%,
            rgba(255,170,143,0.9)    15.79%,
            rgba(255,127,87,0.85)    20.01%,
            rgba(255,105,59,0.825)   22.12%,
            rgba(255,84,31,0.8)      24.23%,
            rgba(253,107,61,0.85)    27.17%,
            rgba(251,130,92,0.9)     30.11%,
            rgba(249,152,122,0.95)   33.06%,
            rgba(247,175,153,1)      36%,
            rgba(249,152,122,1)      39.5%,
            rgba(251,130,92,1)       43%,
            rgba(253,107,61,1)       46.49%,
            rgba(255,84,31,1)        49.99%,
            rgba(191,63,23,0.75)     62.49%,
            rgba(128,42,16,0.5)      74.99%,
            rgba(64,21,8,0.25)       87.5%,
            rgba(0,0,0,0)            100%
        );
    }

    /* Figma background layer 2 – dot-grid texture */
    .gamer-community-hero .gch-bg-pattern {
        position: absolute;
        inset: 0;
        pointer-events: none;
        z-index: 0;
        background-image: url('/assets/img/community-hero/bg-grid.png');
        background-size: 39.5px 39.5px;
        background-position: top left;
        opacity: 0.23;
        -webkit-mask-image: url('/assets/img/community-hero/bg-grid-mask.svg');
                mask-image: url('/assets/img/community-hero/bg-grid-mask.svg');
        -webkit-mask-size: cover;
                mask-size: cover;
        -webkit-mask-repeat: no-repeat;
                mask-repeat: no-repeat;
    }

    /* Figma background layer 3 – color-burn tint */
    .gamer-community-hero .gch-bg-overlay {
        position: absolute;
        inset: 0;
        pointer-events: none;
        z-index: 0;
        background: rgba(56,127,245,0.1);
        mix-blend-mode: color-burn;
    }

    .gamer-community-hero .gch-right-col,
    .gamer-community-hero .gch-left-col { position: relative; }

    .gamer-community-hero .gch-title {
        font-family: YekanBakh, sans-serif;
        font-size: 48px;
        font-weight: 450;
        color: #ffffff;
        line-height: 60px;
        letter-spacing: -0.96px;
        text-align: right;
        margin-bottom: 18px;
    }

    .gamer-community-hero .gch-sub {
        font-family: YekanBakh, sans-serif;
        font-size: 20px;
        font-weight: 325;
        color: #ffffff;
        line-height: 30px;
        text-align: right;
        margin-bottom: 10px;
    }

    .gamer-community-hero .gch-body {
        color: rgba(255,255,255,0.55);
        text-align: right;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-size: 16px;
        font-style: normal;
        font-weight: 325;
        line-height: 24px;
    }

    .gamer-community-hero .gch-cta-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: fit-content;
        background: #fafafa;
        color: #1a1a1a;
        border: none;
        border-radius: 12px;
        padding: 12px 20px 12px 24px;
        font-family: YekanBakh, sans-serif;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        margin-top: 20px;
        overflow: hidden;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        text-decoration: none;
        white-space: nowrap;
    }

    .gamer-community-hero .gch-cta-btn img {
        width: 24px;
        height: 24px;
        flex-shrink: 0;
    }

    .gamer-community-hero .gch-cta-btn:hover {
        transform: scale(1.03);
        box-shadow: 0 6px 24px rgba(0,0,0,0.3);
        color: #1a1a1a;
        text-decoration: none;
    }

    /* stack: clips the scrolling track */
    .gamer-community-hero .gch-stack {
        overflow: hidden;
        position: relative;
        flex: 1 1;
        min-height: 0;
    }

    /* top fade — cards dissolve as they scroll out at the top */
    .gamer-community-hero .gch-stack::before {
        /*content: '';*/
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 60px;
        background: linear-gradient(to top, transparent, #111115);
        pointer-events: none;
        z-index: 3;
    }

    /* bottom fade — cards dissolve as they enter from the bottom */
    .gamer-community-hero .gch-stack::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 80px;
        background: linear-gradient(to bottom, transparent, #111115);
        pointer-events: none;
        z-index: 3;
    }

    /* the scrolling track — all cards in normal flow */
    .gamer-community-hero .gch-track {
        display: flex;
        flex-direction: column;
        gap: 10px;
        will-change: transform;
    }

    .gamer-community-hero .gch-scard {
        flex-shrink: 0;
        padding: 16px 20px;
        border: 0.5px solid rgba(255,255,255,0.1);
        border-radius: 28px;
        background: linear-gradient(98.32deg, rgba(255,255,255,0.075) 6.01%, rgba(255,255,255,0.175) 90.83%);
        backdrop-filter: blur(80px);
    }

    .gamer-community-hero .gch-voice-header {
        display: flex;
        align-items: center;
        gap: 16px;
        justify-content: space-between;
        margin-bottom: 8px;
    }

    /* voice meta: name + label stacked on the left (RTL: text side) */
    .gamer-community-hero .gch-voice-meta {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        flex: 1;
    }

    /* avatar image replacing the letter circle */
    .gamer-community-hero .gch-avatar-wrap {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        overflow: hidden;
        flex-shrink: 0;
    }

    .gamer-community-hero .gch-avatar-photo {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .gamer-community-hero .gch-voice-name {
        font-size: 14px;
        color: rgba(255,255,255,0.9);
        font-weight: 325;
        text-align: right;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        line-height: 20px;
    }
    .gamer-community-hero .gch-voice-label {
        font-size: 16px;
        color: rgba(255,255,255,0.9);
        margin-top: 2px;
        text-align: right;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-weight: 450;
        line-height: 24px;
    }

    .gamer-community-hero .gch-player-row {
        display: flex;
        justify-content: center;
        align-items: center;
        height: 76px;
        gap: 8px;
        align-self: stretch;
        border-radius: 100px;
        background: var(--glass-bg, rgba(65, 70, 81, 0.10));
        backdrop-filter: blur(2.5px);
        padding: 4px 12px;
    }

    .gamer-community-hero .gch-play-btn {
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        cursor: pointer;
        transition: transform 0.12s ease;
        background: none;
        border: none;
        padding: 0;
    }

    .gamer-community-hero .gch-play-btn img {
        width: 24px;
        height: 24px;
        display: block;
    }

    .gamer-community-hero .gch-play-btn:hover { transform: scale(1.1); }

    .gamer-community-hero .gch-waveform {
        display: flex;
        align-items: center;
        gap: 2.5px;
        height: 40px;
        flex: 1;
        overflow: hidden;
    }

    .gamer-community-hero .gch-bar {
        flex-shrink: 0;
        width: 3px;
        border-radius: 3px;
        animation: gchWave var(--dur, 1.1s) ease-in-out infinite;
        animation-delay: var(--delay, 0s);
    }

    /* played portion: red-orange */
    .gamer-community-hero .gch-bar.gch-bar--played {
        background: linear-gradient(to top, #e8003a, #ff6b35);
    }

    /* unplayed portion: muted grey */
    .gamer-community-hero .gch-bar.gch-bar--unplayed {
        background: rgba(255, 255, 255, 0.22);
    }

    @keyframes gchWave {
        0%, 100% { height: 3px; }
        50%       { height: var(--h, 20px); }
    }

    .gamer-community-hero .gch-news-row {
        display: flex;
        gap: 14px;
        align-items: center;
    }

    .gamer-community-hero .gch-news-text {
        font-size: 14px;
        color: #F7F7F7;
        line-height: 20px;
        text-align: right;
        font-weight: 450;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
    }

    /* news card: confetti + trophy replacing the old share-row */
    .gamer-community-hero .gch-news-visual {
        position: relative;
        display: flex;
        justify-content: center;
        align-items: flex-end;
        height: 120px;
        margin-top: 8px;
    }

    .gamer-community-hero .gch-news-confetti {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: contain;
        pointer-events: none;
    }

    .gamer-community-hero .gch-news-trophy {
        position: relative;
        z-index: 1;
        width: 90px;
        height: 105px;
        object-fit: cover;
    }

    /* re-post card (third card) */
    .gamer-community-hero .gch-repost {
        top: 0;
    }

    .gamer-community-hero .gch-repost-header {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 40px;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-size: 12px;
        font-weight: 325;
        color: rgba(255,255,255,0.85);
    }

    .gamer-community-hero .gch-repost-caption {
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-size: 14px;
        font-weight: 325;
        line-height: 20px;
        color: #f7f7f7;
        text-align: right;
        margin: 0 0 8px;
    }

    .gamer-community-hero .gch-repost-inner {
        background: rgba(148,151,156,0.1);
        border-radius: 16px;
        padding: 12px 14px;
        margin-bottom: 8px;
    }

    .gamer-community-hero .gch-repost-inner-text {
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-size: 14px;
        font-weight: 325;
        line-height: 20px;
        color: #f7f7f7;
        text-align: right;
        margin: 0 0 8px;
    }

    .gamer-community-hero .gch-repost-photo-wrap {
        border-radius: 10px;
        overflow: hidden;
        height: 120px;
    }

    .gamer-community-hero .gch-repost-photo-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .gamer-community-hero .gch-repost-divider {
        height: 1px;
        background: radial-gradient(ellipse 50% 50% at 50% 50%, rgba(204,139,139,0.8) 0%, rgba(163,59,59,0) 100%);
        margin-bottom: 8px;
    }

    .gamer-community-hero .gch-repost-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 14px;
        direction: ltr;
    }

    .gamer-community-hero .gch-action-item {
        display: flex;
        align-items: center;
        gap: 4px;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-size: 12px;
        color: rgba(255,255,255,0.55);
    }

    body.light-mode .gamer-community-hero {
        background-color: #F8F4F5;
        background-image: linear-gradient(180deg, rgba(241,0,57,0.05) 0%, rgba(139,0,33,0.03) 100%);
    }
    body.light-mode .gamer-community-hero .gch-title,
    body.light-mode .gamer-community-hero .gch-sub,
    body.light-mode .gamer-community-hero .gch-news-text,
    body.light-mode .gamer-community-hero .gch-repost-caption,
    body.light-mode .gamer-community-hero .gch-repost-inner-text {
        color: #181D27;
    }
    body.light-mode .gamer-community-hero .gch-body,
    body.light-mode .gamer-community-hero .gch-voice-label,
    body.light-mode .gamer-community-hero .gch-action-item,
    body.light-mode .gamer-community-hero .gch-repost-header {
        color: rgba(24,29,39,0.6);
    }
    body.light-mode .gamer-community-hero .gch-voice-name {
        color: rgba(24,29,39,0.9);
    }
    body.light-mode .gamer-community-hero .gch-scard {
        border-color: rgba(24,29,39,0.08);
        background: linear-gradient(93deg, rgba(255, 255, 255, 0.82) 6.01%, rgba(255, 255, 255, 0.94) 90.83%);
    }
    body.light-mode .gamer-community-hero .gch-player-row,
    body.light-mode .gamer-community-hero .gch-repost-inner {
        background: rgba(65, 70, 81, 0.06);
    }
    body.light-mode .gamer-community-hero .gch-bar.gch-bar--unplayed {
        background: rgba(24, 29, 39, 0.18);
    }
    body.light-mode .gamer-community-hero .gch-stack::before {
        background: linear-gradient(to top, transparent, #F8F4F5);
    }
    body.light-mode .gamer-community-hero .gch-stack::after {
        background: linear-gradient(to bottom, transparent, #F8F4F5);
    }

    @media (max-width: 768px) {
        .gamer-community-hero {
            height: auto;
            padding: 32px 24px;
            border-radius: 24px;
        }
        .gamer-community-hero .gch-heading { flex-direction: column; }
        .gamer-community-hero .gch-left-col { order: -1; flex: 1 1 auto; width: 100%; }
        .gamer-community-hero .gch-right-col { flex: 1 1 auto; min-width: 0; width: 100%; }
        .gamer-community-hero .gch-title { font-size: 28px; line-height: 38px; letter-spacing: -0.56px; }
    }

    /* ==========================================================================
           BLOG POSTS SECTION (scoped, own variable namespace to avoid clashes)
           ========================================================================== */
    .blog-posts-section {
        --bp-bg-color: transparent;
        --bp-card-bg: rgba(255,255,255,0.02);
        --bp-card-border: rgba(0,0,0,0.08);
        --bp-text-primary: #FFFFFF;
        --bp-text-secondary: rgba(206, 207, 210, 1);
        --bp-text-muted: #535862;
        --bp-shadow: none;

        font-family: YekanBakh, Tahoma, sans-serif;
        background-color: var(--bp-bg-color);
        color: var(--bp-text-primary);
        padding-top: 20px;
        padding-bottom: 20px;
        direction: rtl;
    }

    body.light-mode .blog-posts-section {
        --bp-card-bg: #FFFFFF;
        --bp-card-border: rgba(0,0,0,0.08);
        --bp-text-primary: #181d27;
        --bp-text-secondary: rgba(65, 70, 81, 1);
        --bp-text-muted: #535862;
        --bp-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
    }

    .bp-header {
        text-align: center;
        margin-bottom: 50px;
    }

    .bp-header h2 {
        background: linear-gradient(90deg, #FFFFFF 0%, #868686 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-size: 56px;
        font-weight: 800;
        margin-bottom: 15px;
        letter-spacing: -0.5px;
    }

    body.light-mode .bp-header h2 {
        background: linear-gradient(90deg, rgba(98, 98, 98, 0.75) 0%, #2b2b2b 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .bp-header p {
        color: var(--bp-text-secondary);
        font-size: 14px;
        font-weight: 450;
        line-height: 20px;
    }
    body.light-mode .bp-header p {
        color: #535862;
    }

    /* Custom Asymmetric Grid for Top Row */
    .bp-top-grid-container {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
        margin-bottom: 24px;
    }

    @media (max-width: 992px) {
        .bp-top-grid-container {
            grid-template-columns: 1fr;
        }
    }

    .bp-left-stacked-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
    }

    @media (max-width: 576px) {
        .bp-left-stacked-col {
            grid-template-columns: 1fr;
        }
    }

    /* Card Custom Styles */
    .bp-custom-card {
        background-color: var(--bp-card-bg);
        border: 1px solid var(--bp-card-border);
        border-radius: 18px;
        overflow: hidden;
        box-shadow: var(--bp-shadow);
        display: flex;
        flex-direction: column;
        height: 100%;
        transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.3s ease, border-color 0.3s ease;
        cursor: pointer;
        text-decoration: none;
    }

    .bp-custom-card:hover {
        transform: translateY(-4px);
    }

    .bp-card-img-wrapper {
        position: relative;
        width: 100%;
        overflow: hidden;
        height: 195px;
    }

    .bp-left-stacked-col .bp-card-img-wrapper {
        aspect-ratio: 16 / 10;
    }

    .bp-featured-card .bp-card-img-wrapper {
        height: 100%;
    }

    .bp-bottom-card .bp-card-img-wrapper {
        aspect-ratio: 16 / 10;
    }

    .bp-card-img-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .bp-card-content {
        padding: 24px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }

    .bp-card-label-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
        direction: rtl;
    }
    .bp-card-tag {
        font-size: 12px;
        font-weight: 450;
        color: var(--text-text-tertiary-600, #94979C);
        text-align: right;
        border-radius: 4px;
        background: rgba(255, 255, 255, 0.07);
        display: inline-flex;
        padding: 0 6px;
        justify-content: center;
        align-items: center;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-style: normal;
        line-height: 18px;
        white-space: nowrap;
    }
    body.light-mode .bp-card-tag {
        background: rgba(0, 0, 0, 0.05);
        color: #535862;
    }
    .bp-card-readtime {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 325;
        line-height: 19px;
        color: var(--bp-text-secondary);
        white-space: nowrap;
    }
    .bp-card-readtime img { display: block; flex-shrink: 0; filter: brightness(0) invert(1) opacity(0.45); }
    body.light-mode .bp-card-readtime img { filter: none; }
    body.light-mode .bp-card-readtime {
        color: #414651;
    }
    .bp-featured-card .bp-card-readtime {
        color: rgba(255, 255, 255, 0.7);
    }
    body.light-mode .bp-featured-card .bp-card-readtime {
        color: #414651;
    }

    .bp-card-title {
        font-size: 16px;
        font-weight: 450;
        line-height: 24px;
        margin-bottom: 12px;
        color: var(--bp-text-primary);
    }
    body.light-mode .bp-card-title {
        color: #181d27;
    }

    .bp-card-desc {
        font-size: 12px;
        font-weight: 325;
        color: rgba(148, 151, 156, 1);
        line-height: 19px;
        margin-bottom: 0;
    }
    body.light-mode .bp-card-desc {
        color: rgba(83, 88, 98, 1);
    }

    .bp-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: auto;
        padding-top: 12px;
        width: 100%;
        direction: rtl;
    }
    .bp-card-stats {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .bp-card-stat {
        display: flex;
        /*align-items: center;*/
        gap: 4px;
        font-size: 12px;
        font-weight: 325;
        line-height: 19px;
        color: var(--bp-text-secondary);
    }
    .bp-card-stat img { display: block; flex-shrink: 0; filter: brightness(0) invert(1) opacity(0.45); }
    body.light-mode .bp-card-stat img { filter: none; }
    body.light-mode .bp-card-stat {
        color: #414651;
    }
    .bp-card-time {
        font-size: 12px;
        font-weight: 325;
        line-height: 19px;
        color: var(--bp-text-secondary);
        white-space: nowrap;
    }
    body.light-mode .bp-card-time {
        color: #414651;
    }

    /* Featured card: footer sits on the dark overlay — keep text light */
    .bp-featured-card .bp-card-stat,
    .bp-featured-card .bp-card-time {
        color: rgba(255, 255, 255, 0.7);
    }
    body.light-mode .bp-featured-card .bp-card-stat,
    body.light-mode .bp-featured-card .bp-card-time {
        color: #414651;
    }

    /* Featured Card Specific Overlays */
    .bp-featured-card {
        position: relative;
    }

    .bp-featured-card .bp-card-content {
        position: absolute;
        bottom: 0;
        right: 0;
        left: 0;
        background: linear-gradient(to top, rgba(11, 12, 16, 0.95) 20%, rgba(11, 12, 16, 0.6) 60%, transparent 100%);
        padding: 40px;
        justify-content: flex-end;
    }

    body.light-mode .bp-featured-card .bp-card-content {
        background: linear-gradient(to top, rgba(255, 255, 255, 1) 30%, rgba(255, 255, 255, 0.7) 70%, transparent 100%);
    }

    .bp-featured-card .bp-card-title {
        font-size: 1.75rem;
        margin-bottom: 0;
    }

    .bp-featured-card .bp-card-tag {
        bottom: 40px;
        left: 40px;
        margin-bottom: 0;
    }

    @media (max-width: 768px) {
        .bp-featured-card .bp-card-title {
            font-size: 1.35rem;
        }
        .bp-featured-card .bp-card-content {
            padding: 20px;
        }
        .bp-featured-card .bp-card-tag {
            position: relative;
            bottom: auto;
            left: auto;
            margin-bottom: 10px;
        }
    }

    /* Bottom Row Symmetrical Layout */
    .bp-bottom-grid-container {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 24px;
    }

    @media (max-width: 1200px) {
        .bp-bottom-grid-container {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .bp-bottom-grid-container {
            grid-template-columns: 1fr;
        }
    }

    /* Footer View More Button */
    .bp-view-all-container {
        text-align: center;
        margin-top: 50px;
    }

    .bp-view-all-btn {
        background: transparent;
        border: none;
        color: var(--bp-text-primary);
        font-size: 0.95rem;
        font-weight: 700;
        padding: 8px 24px;
        text-decoration: none;
        transition: opacity 0.2s ease;
    }

    .bp-view-all-btn:hover {
        opacity: 0.8;
        color: var(--bp-text-primary);
    }

    /* ==========================================================================
           TOP HOSTS / ORGANIZERS SECTION (scoped, own class prefix "th-")
           ========================================================================== */
    .th-top-hosts-section {
        position: relative;
        overflow: hidden;
        max-width: 100%;
    }

    .th-green-blur-bg-wrapper {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 100%;
        max-width: min(100%, 1150px);
        z-index: 1;
        pointer-events: none;
        opacity: 0.5;
        overflow: hidden;
    }
    .th-green-blur-bg-wrapper svg {
        max-width: 100%;
        height: auto;
        display: block;
    }
    body.light-mode .th-green-blur-bg-wrapper {
        opacity: 0.2;
    }

    .th-relative-content {
        position: relative;
        z-index: 2;
    }

    .th-hosts-section-title {
        background: linear-gradient(90deg, #FFF 0%, #868686 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        text-align: right;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-size: 64px;
        font-style: normal;
        font-weight: 725;
        line-height: normal;
        transition: color 0.3s ease;
    }
    body.light-mode .th-hosts-section-title {
        background: linear-gradient(90deg, rgba(98, 98, 98, 0.75) 0%, #2b2b2b 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .th-btn-view-all {
        border: 1px solid rgba(255, 255, 255, 0.15) !important;
        font-size: 14px;
        font-weight: 700;
        padding: 12px 20px;
        transition: all 0.2s ease;

        display: flex;
        height: 44px;
        /*padding: 0 24px;*/
        justify-content: center;
        align-items: center;
        gap: 8px;
        border-radius: 12px;
        background: #F4F4F4;

        color: var(--gray-utility-gray-100, #22262F);
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-size: 16px;
        font-weight: 450;
        line-height: 122%;
    }
    @media (max-width: 767.98px) {
        .th-btn-view-all {
            background: transparent;
            border: none;
            color: #fff;
            font-size: 14px;
            font-weight: 500;
            border-radius: 8px;
        //padding: 8px 20px;
        }
    }
    .th-btn-view-all:hover {
        background: rgba(255, 255, 255, 0.15) !important;
    }
    body.light-mode .th-btn-view-all {
        background: rgba(0, 0, 0, 0.05) !important;
        border: 1px solid rgba(0, 0, 0, 0.08) !important;
        color: #1A1A1E !important;
    }
    body.light-mode .th-btn-view-all:hover {
        background: rgba(0, 0, 0, 0.1) !important;
    }

    .th-host-card-box {
        position: relative;
        padding: 80px 28px 16px 30px;
        margin-top: 58px;
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), border-color 0.3s ease, box-shadow 0.3s ease;
        border-radius: 18px;
        border: 1px solid var(--border-card-border, rgba(255, 255, 255, 0.08));
        background: rgba(255, 255, 255, 0.05);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 38px;
    }

    .th-host-card-box:hover {
        transform: translateY(-5px);
        border-color: rgba(0, 180, 66, 0.4);
        box-shadow: 0 12px 30px rgba(0, 180, 66, 0.12);
    }

    body.light-mode .th-host-card-box {
        border-radius: 18px;
        border: 1px solid var(--border-card-border, rgba(0, 0, 0, 0.08));
        background: rgba(255, 255, 255, 0.8);
    }
    body.light-mode .th-host-card-box:hover {
        border-color: rgba(0, 0, 0, 0.15);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
    }

    .th-host-avatar-wrapper {
        position: absolute;
        top: 0;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 115px;
        height: 115px;
        z-index: 3;
        filter: drop-shadow(0px 12px 8.5px rgba(0, 0, 0, 0.06));
    }

    .th-host-avatar-img {
        width: 115px;
        height: 115px;
        object-fit: cover;
        border-radius: 50%;
    }

    .th-host-card-text-block {
        display: flex;
        flex-direction: column;
        gap: 12px;
        width: 100%;
        text-align: center;
    }

    .th-host-name {
        font-family: var(--Font-family-font-family-display, "Yekan Bakh FaNum VF");
        font-size: 24px;
        font-style: normal;
        font-weight: 450;
        line-height: 32px;
        color: #FFFFFF;
        transition: color 0.3s ease;
        margin: 0;
    }
    body.light-mode .th-host-name {
        color: #414651;
    }

    .th-host-subtitle {
        font-size: 12px;
        font-weight: 325;
        line-height: 19px;
        color: #535862;
        transition: color 0.3s ease;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .th-btn-view-profile {
        display: flex;
        height: 44px;
        padding: 0 24px;
        justify-content: center;
        align-items: center;
        border-radius: 12px;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-size: 16px;
        font-weight: 450;
        line-height: 122%;
        color: rgba(255, 255, 255, 0.8);
        text-decoration: none;
        transition: color 0.2s ease, background 0.2s ease;
    }
    .th-btn-view-profile:hover {
        color: #00B442;
    }
    body.light-mode .th-btn-view-profile {
        color: #181D27;
    }
    body.light-mode .th-btn-view-profile:hover {
        color: #00B442;
    }

    @media (max-width: 767.98px) {
        .th-top-hosts-section {
            padding-top: 2rem;
            padding-bottom: 2rem;
        }
        .th-hosts-section-title {
            text-align: center;
        }
        .th-top-hosts-section .row {
            --bs-gutter-y: 71px;
        }
    }
    :root {
        --primary-neon: #ccff00;
        --text-muted: #a0a0a8;
    }

    .hero-section {
        min-height: 100vh;
        background: center / cover;
        position: relative;
        display: flex;
        align-items: center;
        transition: background-image 0.5s ease;
    }

    .hero-section::before {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(
            180deg,
            rgba(0, 0, 0, 0.8) 0%,
            rgba(0, 0, 0, 0.3) 50%,
            rgba(0, 0, 0, 0.9) 100%
        );
        z-index: 1;
    }

    .hero-content-wrapper {
        position: relative;
        z-index: 2;
        width: 100%;
    }

    #tournament-title {
        font-size: 64px;
        font-weight: 725;
        line-height: normal;
        color: #fff;
        /* Keep long competition names visible without letting them overlap the slider. */
        white-space: normal;
        overflow: hidden;
        overflow-wrap: anywhere;
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        min-height: 2.35em;
        max-width: 100%;
    }

    #tournament-title .tournament-title-text,
    #tournament-title > span {
        background: linear-gradient(to right, #fff 0%, #868686 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .small-desc {
        max-width: 550px;
        font-size: 16px;
        line-height: 24px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 48px; /* always reserve both lines */

        color: #DEDEDE;
        font-style: normal;
        font-weight: 450;
        line-height: 24px; /* 150% */
    }

    .cta-group {
        max-width: 550px;
    }

    .date-badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: rgba(0, 0, 0, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 999px;
        padding: 2px 9px;
        font-size: 14px;
        line-height: 20px;
        color: #fff;
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.1);
    }

    .date-badge .date-icon {
        flex-shrink: 0;
        width: 16px;
        height: 24px;
    }

    .rules-link {
        display: inline-flex;
        align-items: center;
        height: 44px;
        color: var(--inverse, #fff);
        font-size: 16px;
        font-weight: 600;
    }

    .enter-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 44px;
        padding: 0 20px 0 24px;
        background: #f4f4f4;
        color: #0a0b0d;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        transition: background 0.2s;
        text-decoration: none;
    }

    .figma-trophy-icon {
        width: 20px;
        height: 20px;
        display: block;
        object-fit: contain;
        flex-shrink: 0;
    }

    .enter-btn:hover {
        background: #e8e8e8;
        color: #0a0b0d;
    }

    .user-count {
        font-size: 14px;
        color: rgba(255, 255, 255, 0.85);
    }

    .participant-text {
        font-size: 14px;
        color: rgba(255, 255, 255, 0.85);
    }

    /* Prize Card */
    .prize-card {
        width: 100%;
        max-width: 400px;
        position: relative;
        padding: 30px 40px;
        background: rgba(255, 255, 255, 0.04);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 90px;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.1);
    }

    .prize-label {
        font-family: "Yekan Bakh FaNum VF";
        font-size: 64px;
        font-weight: 725;
        line-height: normal;
        background: var(--title-dark, linear-gradient(90deg, #FFF 0%, #868686 100%));
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .prize-value {
        font-family: "Yekan Bakh FaNum VF";
        font-size: 64px;
        font-weight: 725;
        line-height: normal;
        background: linear-gradient(90deg, #E3F071 0%, #B9CD07 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        text-align: right;
    }

    .currency {
        position: absolute;
        left: -8px;
        bottom: 7.5rem;
        font-size: 0.9rem;
        color: var(--text-muted);
        transform: rotate(-90deg) translate(-10px, 15px);
        transform-origin: bottom right;
    }

    .prize-text-wrapper {
        width: 100%;
        text-align: center;
    }

    /* Trophy */
    .trophy-container {
        position: absolute;
        top: -36px;
        right: -50px;
    }

    .trophy-img {
        width: 200px;
        height: 200px;
        object-fit: contain;
        filter: drop-shadow(0 0 10px rgba(204, 255, 0, 0.3));
    }

    /* Swiper */
    .swiper-container-row {
        position: relative;
        z-index: 3;
        margin-top: -100px;
    }

    .gameSwiper.swiper {
        width: 100%;
        overflow: visible;
        padding-bottom: 20px;
        padding-top: 24px;
        margin-top: -24px;
    }

    .gameSwiper .swiper-slide {
        width: 203px !important;
        height: 220px;
        position: relative;
        overflow: clip;
        cursor: pointer;
        box-sizing: border-box;
        border: 1.85px solid rgba(255, 255, 255, 0.14);
        border-radius: 20.071px;
        transition: border-color 0.24s ease, background-color 0.24s ease, transform 0.24s ease, box-shadow 0.24s ease;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        background: rgba(255, 255, 255, 0.06);
    }

    .thumb-media-frame {
        position: absolute;
        top: 7.4px;
        left: 50%;
        width: 185.386px;
        height: 201.452px;
        border-radius: 16px;
        overflow: hidden;
        transform: translateX(-50%);
    }

    .thumb-media-frame img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 16px;
        display: block;
    }

    .thumb-media-frame::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(241,0,57,0.18) 1%, rgba(0,0,0,0.3) 100%);
        border-radius: 16px;
        pointer-events: none;
        z-index: 1;
    }

    .gameSwiper .swiper-slide-active {
        background: rgba(255, 255, 255, 0.15);
        border-color: rgba(255, 255, 255, 0.5);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);
        transform: scale(1.02);
        transform-origin: bottom center;
    }

    .gameSwiper .swiper-slide:not(.swiper-slide-active):hover {
        border-color: rgba(255, 255, 255, 0.24);
        background: rgba(255, 255, 255, 0.1);
    }

    .gameSwiper .slide-title {
        display: none;
    }

    /* Controls */
    .controls-wrapper {
        display: flex;
        align-items: center;
        gap: 15px;
        direction: ltr;
    }

    .nav-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        color: var(--text-muted);
        cursor: pointer;
        font-size: 1.2rem;
        transition: all 0.2s;
    }

    .nav-btn:hover {
        color: #fff;
    }

    /* Pagination */
    .swiper-pagination-bullets.swiper-pagination-horizontal {
        width: auto;
        bottom: 0;
    }

    .swiper-pagination-bullet {
        width: 25px;
        height: 4px;
        background: #333;
        border-radius: 2px;
        opacity: 1;
    }

    .swiper-pagination-bullet-active {
        background: var(--primary-neon);
    }

    /* Participant Avatar Stack Styles */
    .participants-wrapper {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .avatar-stack {
        display: flex;
        align-items: center;
        direction: ltr;
        flex-direction: row-reverse;
        min-height: 38px; /* keeps the row height when a tournament has no participants yet */
    }

    .avatar-item-wrap {
        display: inline-flex;
        flex-shrink: 0;
        align-self: center;
        width: 38px;
        height: 38px;
        min-width: 38px;
        min-height: 38px;
        border-radius: 50%;
        overflow: hidden;
        border: 2px solid rgba(255, 255, 255, 0.88);
        background: #0a0b0d;
        box-shadow:
            0 0 0 1px rgba(255, 255, 255, 0.12),
            0 6px 16px rgba(0, 0, 0, 0.28),
            0 2px 6px rgba(0, 0, 0, 0.16);
        margin-left: -14px;
        position: relative;
        transition: transform 0.2s ease;
    }
    .avatar-item-wrap:hover {
        transform: translateY(-3px) scale(1.1);
        z-index: 10 !important;
    }
    .avatar-stack .avatar-item-wrap:nth-child(1) { z-index: 6; opacity: 1.0; }
    .avatar-stack .avatar-item-wrap:nth-child(2) { z-index: 5; opacity: 0.85; }
    .avatar-stack .avatar-item-wrap:nth-child(3) { z-index: 4; opacity: 0.70; }
    .avatar-stack .avatar-item-wrap:nth-child(4) { z-index: 3; opacity: 0.55; }
    .avatar-stack .avatar-item-wrap:nth-child(5) { z-index: 2; opacity: 0.40; }
    .avatar-stack .avatar-item-wrap:nth-child(6) { z-index: 1; opacity: 0.25; }

    .avatar-item {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        border-radius: 0;
    }

    body.light-mode .avatar-item-wrap {
        border-color: rgba(255, 255, 255, 0.96);
        background: #ffffff;
        box-shadow:
            0 0 0 1px rgba(65, 70, 81, 0.12),
            0 8px 18px rgba(24, 29, 39, 0.12),
            0 2px 6px rgba(24, 29, 39, 0.08);
    }

    .participant-text {
        color: #ffffff;
        font-size: 1rem;
        font-weight: 450;
    }

    /* Custom Navigation & Pagination Wrapper */
    .custom-nav-wrapper {
        display: flex;
        align-items: center;
        justify-content: end;
        gap: 12px;
        direction: ltr;
    }

    /* Rounded Square Nav Buttons */
    .nav-btn {
        width: 48px;
        height: 48px;
        background: rgba(20, 20, 25, 0.7);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 14px;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.25s ease;
        user-select: none;
    }

    .nav-btn svg {
        width: 20px;
        height: 20px;
        stroke: #ffffff;
        stroke-width: 2;
        fill: none;
    }

    .nav-btn:hover {
        background: rgba(40, 40, 50, 0.9);
        border-color: rgba(255, 255, 255, 0.2);
        transform: translateY(-1px);
    }

    .nav-btn.swiper-button-disabled {
        opacity: 0.3;
        cursor: not-allowed;
        transform: none;
    }

    /* Swiper Line Indicators (Pagination) — RTL: first dot on the right */
    .custom-pagination {
        display: flex;
        align-items: center;
        gap: 6px;
        width: auto !important;
        position: static !important;
        flex-direction: row-reverse;
    }

    .custom-pagination .swiper-pagination-bullet {
        width: 14px;
        height: 4px;
        background: #3f434d;
        opacity: 1;
        border-radius: 4px;
        margin: 0 !important;
        transition: all 0.3s ease;
    }

    .custom-pagination .swiper-pagination-bullet-active {
        background: #ff0055;
        width: 18px;
    }

    /* استایل پس‌زمینه و توکن‌های متنی بر اساس قوانین فایگما */
    body {
        --inverse: #FFFFFF;
        --token-color-text: #F7F7F7; /* titles dark color */
        --text-desc: rgba(255, 255, 255, 0.45);
    }
    body.light-mode {
        --inverse: #0A0B0D;
        --token-color-text: #181D27; /* titles light color */
        --text-desc: rgba(24, 29, 39, 0.65);
    }

    /* ── Desktop hero: light-mode overrides ── */
    body.light-mode .hero-section::before {
        /*background: linear-gradient(*/
        /*    to left,*/
        /*    rgba(255, 255, 255, 0.5) 0%,*/
        /*    rgba(22, 22, 22, 0.5) 66.827%*/
        /*);*/
    }

    body.light-mode .prize-card {
        background: rgba(0, 0, 0, 0.4);
        border-color: rgba(255, 255, 255, 0.15);
    }

    body.light-mode .nav-btn {
        background: rgba(65, 70, 81, 0.1);
        border-color: rgba(255, 255, 255, 0.18);
    }

    body.light-mode .nav-btn:hover {
        background: rgba(65, 70, 81, 0.25);
    }

    body.light-mode .gameSwiper .swiper-slide {
        background: rgba(255, 255, 255, 0.42);
        border-color: rgba(65, 70, 81, 0.16);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.5);
    }

    body.light-mode .gameSwiper .swiper-slide-active {
        background: rgba(255, 255, 255, 0.72);
        border-color: rgba(65, 70, 81, 0.28);
        box-shadow: 0 10px 26px rgba(24, 29, 39, 0.14);
    }

    body.light-mode .gameSwiper .swiper-slide:not(.swiper-slide-active):hover {
        background: rgba(255, 255, 255, 0.56);
        border-color: rgba(65, 70, 81, 0.22);
    }

    body.light-mode .enter-btn {
        background: #000;
        color: #f5f5f5;
    }

    body.light-mode .enter-btn:hover {
        background: #111;
        color: #f5f5f5;
    }

    body.light-mode .custom-pagination .swiper-pagination-bullet {
        background: #414651;
    }

    body.light-mode .custom-pagination .swiper-pagination-bullet-active {
        background: #f10039;
    }

    .features-section {
        width: 100%;
        max-width: 100%;
        overflow: hidden;
        padding-top: 60px;
        padding-bottom: 80px;
        position: relative;
        z-index: 2;
        box-sizing: border-box;
    }

    /* استایل عنوان اصلی کاملاً مطابق مشخصات داده شده */
    .section-header-title {
        text-align: center;
        font-size: 64px;
        font-weight: 900;
        letter-spacing: -1.5px;
        margin-bottom: 70px;

        /* حالت Dark مود برای عنوان اصلی */
        background: var(--title-dark, linear-gradient(90deg, #FFF 0%, #868686 100%));
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* حالت Light مود برای عنوان اصلی */
    body.light-mode .section-header-title {
        background: var(--title-light, linear-gradient(90deg, rgba(98, 98, 98, 0.75) 0%, #2B2B2B 100%));
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .feature-card {
        position: relative;
        border-radius: 24px;
        padding: 40px 32px;
        height: 480px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        align-items: flex-start;
        border: 1px solid rgba(255, 255, 255, 0.13);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.08), 0 20px 40px rgba(0,0,0,0.3);
        transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .feature-card:hover {
        transform: translateY(-6px);
    }

    /* اعمال گرادینت‌های اختصاصی منطبق بر اسکرین‌شات‌ها */
    body .feat-1 {
        background: linear-gradient(-30deg, rgba(163, 107, 33, 0.12) 0%, rgba(10, 11, 13, 0) 60%);        }
    body .feat-2 {
        background: linear-gradient(-30deg, #5859C899 0%, rgba(10, 11, 13, 0) 50%);        }

    body .feat-3 {
        background: linear-gradient(-30deg, #00BF6D99 0%, rgba(10, 11, 13, 0) 50%);        }

    body .feat-4 {
        background: linear-gradient(-30deg, #FFFFFF99 0%, rgba(10, 11, 13, 0) 50%);        }

    body.light-mode .feat-1 {
        background: linear-gradient(-30deg, rgba(163, 107, 33, 0.18) 0%, rgba(255, 255, 255, 0) 60%);
    }
    body.light-mode .feat-2 {
        background: linear-gradient(-30deg, rgba(88, 89, 200, 0.24) 0%, rgba(255, 255, 255, 0) 50%);
    }

    body.light-mode .feat-3 {
        background: linear-gradient(-30deg, rgba(0, 191, 109, 0.22) 0%, rgba(255, 255, 255, 0) 50%);
    }

    body.light-mode .feat-4 {
        background: linear-gradient(-30deg, rgba(205, 82, 82, 0.22) 0%, rgba(255, 255, 255, 0) 50%);
    }

    /* استایل داده شده برای عناوین روی باکس‌ها (titles) */
    .feature-title {
        color: var(--token-color-text);
        text-align: right;
        font-family: var(--Font-family-font-family-display);
        font-size: 36px;
        font-style: normal;
        font-weight: 450;
        line-height: 44px; /* 122.222% */
        letter-spacing: -0.72px;
        margin-bottom: 16px;
        z-index: 5;
    }

    .feature-desc {
        font-size: 15px;
        line-height: 26px;
        color: var(--text-desc);
        text-align: right;
        max-width: 95%;
        z-index: 5;
        font-size: 16px;
        font-style: normal;
        font-weight: 325;
        line-height: 24px; /* 150% */
    }

    /* اعمال دقیق استایل داده شده برای متن استروک دار پایین و داخل باکس‌ها (titles below and inside each box) */
    .feature-bg-text {
        position: absolute;
        bottom: 30px;
        right: 15px;
        text-align: right;
        -webkit-text-stroke-width: 1px;
        -webkit-text-stroke-color: var(--inverse, #FFF);
        font-family: var(--Font-family-font-family-display);
        font-size: 130px;
        font-style: normal;
        font-weight: 875;
        line-height: 90px; /* 69.231% */
        letter-spacing: -2.6px;
        opacity: 0.1;
        user-select: none;
        pointer-events: none;
        z-index: 1;
        color: transparent;
        text-align: right;
        -webkit-text-stroke-width: 1px;
        -webkit-text-stroke-color: var(--inverse, #FFF);
        font-family: var(--Font-family-font-family-display, "Yekan Bakh FaNum VF");
        font-size: 130px;
        font-style: normal;
        font-weight: 875;
        line-height: 90px; /* 69.231% */
        letter-spacing: -2.6px;
        text-wrap: nowrap;
    }
    body.light-mode .feature-card {
        border-color: rgba(0, 0, 0, 0.10);
    }

    body.light-mode .feature-bg-text {
        opacity: 0.07;
    }

    /* المان‌های تصویر سه بعدی */
    .feature-illustration {
        position: absolute;
        bottom: 35px;
        left: 20px;
        /*height: 175px;*/
        object-fit: contain;
        z-index: 4;
        transition: transform 0.4s ease;
    }
    .feature-card:hover .feature-illustration {
        transform: translateY(-6px) scale(1.02);
    }

    /* Desktop positioning for feat-2 images */
    .feat2-rocket {
        width: 200px;
        right: 0;
        bottom: 75px;
    }
    .feat2-gun {
        width: 200px;
    }
    .feat1-cup {
        width: 260px;
    }

    /* ریسپانسیو اختصاصی موبایل */
    @media (max-width: 767.98px) {
        .section-header-title { font-size: 34px; margin-bottom: 40px; }

        /* Column ordering: Figma mobile order is feat-1, feat-2, feat-3, feat-4 */
        .feat-col-1 { order: 1; }
        .feat-col-2 { order: 2; }
        .feat-col-3 { order: 3; }
        .feat-col-4 { order: 4; }

        .feature-card {
            height: 520px;
            padding: 36px 24px 0;
            align-items: center;
            justify-content: flex-start;
            overflow: hidden;
        }

        .feature-title {
            font-size: 30px;
            line-height: 46px;
            text-align: center;
            width: 100%;
            margin-bottom: 12px;
            letter-spacing: 0;
        }

        .feature-desc {
            font-size: 14px;
            line-height: 20px;
            text-align: center;
            max-width: 90%;
            opacity: 0.8;
        }

        .feature-bg-text {
            font-size: 94px;
            bottom: 10px;
            right: auto;
            left: 50%;
            transform: translateX(-50%);
            line-height: 90px;
            letter-spacing: -1.88px;
            opacity: 0.12;
            white-space: nowrap;
        }

        /* feat-1: cup — lower-left, rotated -12deg (Figma: left:-27px, ~185px wide) */
        .feat1-cup {
            width: auto !important;
            height: 270px !important;
            left: -15px !important;
            bottom: 20px !important;
            transform: rotate(-12deg) !important;
        }

        /* feat-2: rocket launcher — bottom-left (Figma: left:0, near card bottom) */
        .feat2-rocket {
            width: auto !important;
            height: 150px !important;
            left: 0 !important;
            right: 0 !important;
            top: 155px !important;
        }

        /* feat-2: AK gun — upper-right, horizontally mirrored
           (Figma: left:162px, top:230px in 524px card → ~111px from left in 360px card,
           rotate(180deg)+scaleY(-1) = scaleX(-1)) */
        .feat2-gun {
            width: auto !important;
            height: 175px !important;
            left: 0 !important;
            right: auto !important;
            bottom: 24px !important;
        }
        }

        /* feat-3: joystick — left side, lower half (Figma: left:0, top:233px in 672px card) */
        .feat3-joystick {
            width: auto !important;
            height: 240px !important;
            left: 0 !important;
            bottom: 20px !important;
            transform: none !important;
        }

        /* feat-4: leaderboard device — lower-left (Figma: left:7px, top:284px in 672px card) */
        .feat4-lb {
            width: auto !important;
            height: 230px !important;
            left: 5px !important;
            bottom: 20px !important;
            transform: none !important;
        }
    }

    /* =========================================================
       AVATAR WRAPPER BOX – podium profile rings
       ========================================================= */
    .avatar-wrapper-box {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 16px;
        z-index: 3;
    }


    /* =========================================================
       BEST PLAYERS SECTION – green ambient background
       ========================================================= */
    .best-players {
        position: relative;
        overflow: hidden;
        background-color: var(--bg-main);
        /*padding-bottom: 80px;*/
    }

    .best-players > *:not(.best-players-green-glow) {
        /*position: relative;*/
        z-index: 1;
    }

    /* Green ambient glow at bottom of section */
    .best-players-green-glow {
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 900px;
        height: 700px;
        border-radius: 50%;
        background: radial-gradient(ellipse at center, rgba(0, 180, 66, 0.18) 0%, transparent 65%);
        pointer-events: none;
        z-index: 0;
    }

    .best-players .container {
        position: relative;
    }

    /* Green glow below leaderboard list */
    .best-players-list-glow {
        position: relative;
    }

    .best-players-list-glow::before {
        content: '';
        position: absolute;
        bottom: -8%;
        left: 10%;
        right: 10%;
        height: 350px;
        background: radial-gradient(ellipse at center, rgba(0, 180, 66, 0.22) 0%, transparent 70%);
        filter: blur(60px);
        z-index: 0;
        pointer-events: none;
    }

    /* Light mode: override green ambient glows to pink/rose */
    body.light-mode .best-players-green-glow {
        background: radial-gradient(ellipse at center, rgba(255, 100, 150, 0.22) 0%, transparent 65%);
    }
    body.light-mode .best-players-list-glow::before {
        background: radial-gradient(ellipse at center, rgba(255, 100, 150, 0.25) 0%, transparent 70%);
    }

    /* CTA button below leaderboard */
    .best-players-cta {
        position: relative;
        z-index: 2;
        text-align: center;
        margin-top: 50px;
        margin-bottom: 40px;
    }

    .btn-best-players-cta {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 0 24px;
        height: 44px;
        border-radius: 12px;
        background: linear-gradient(180deg, #F10039 0%, #8B0021 100%);
        color: #fff;
        font-weight: 600;
        font-size: 16px;
        text-decoration: none;
        border: 2px solid rgba(255, 255, 255, 0.4);
        box-shadow: 0 0 1px 0 #B7B7B7, 0 4px 12px 0 rgba(116, 116, 116, 0.24);
        transition: all 0.25s ease;
    }

    .btn-best-players-cta:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(241, 0, 57, 0.4);
        color: #fff;
    }

    /* =========================================================
       POPULAR GAMES – responsive footer positioning
       ========================================================= */
    @media (max-width: 991px) {
        .popular-games__footer {
            position: relative !important;
            bottom: auto !important;
            right: auto !important;
            max-width: 100% !important;
            padding: 20px !important;
        }
    }

    /* =========================================================
       FONT – ensure YekanBakh is used everywhere via CSS var
       ========================================================= */
    :root {
        --Font-family-font-family-body: YekanBakh, "Yekan Bakh FaNum VF", sans-serif;
        --Font-family-font-family-display: YekanBakh, "Yekan Bakh FaNum VF", sans-serif;
    }

    /* =========================================================
       BEST PLAYERS – scoped overrides to match Figma exactly
       ========================================================= */

    /* Tab container: glass pill — Figma rgba(42,43,48,0.5) */
    .best-players .tip__tab-title-main--best-players {
        background: rgba(42, 43, 48, 0.5);
        border-radius: 12px;
        padding: 4px;
        gap: 0;
        display: inline-flex;
        align-items: stretch;
        height: 46px;
        margin: 0 auto 60px;
        backdrop-filter: blur(4px);
        border: none;
        box-shadow: none;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        border: 1px solid var(--chat-border);
        border-radius: 8px;
        box-shadow: var(--chat-3d-shadow);
    }

    .best-players .tip__tab-title {
        background-color: transparent !important;
        border: none !important;
        border-radius: 8px !important;
        padding: 8px 24px 0 !important;
        color: var(--text-text-tertiary-600, #94979C);
        font-size: 20px;
        font-weight: 325;
        line-height: 1 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        align-self: stretch !important;
        transition: background-color 0.2s ease, color 0.2s ease;
        margin-left: 0 !important;
    }

    .best-players .tip__tab-title.active {
        background: var(--primary\/primary, #F10039) !important;
        color: #ffffff;
        font-weight: 600;
    }

    /* ── Light mode tab bar ─────────────────────────────────── */
    body.light-mode .best-players .tip__tab-title-main--best-players {
        background: rgba(230, 230, 235, 0.5) !important;
    }
    body.light-mode .best-players .tip__tab-title {
        /* Figma token: color.text.subtle = #414651 */
        color: #414651 !important;
    }
    body.light-mode .best-players .tip__tab-title.active {
        background: #F10039 !important;
        color: #ffffff !important;
        font-weight: 600;
    }

    /* Leaderboard rows — Figma: rgba(241,0,57,0.05) bg, no border, 12px radius */
    .best-players .lb-row {
        border: none !important;
        border-radius: 12px !important;
        padding: 6px 16px !important;
        background-color: rgba(241, 0, 57, 0.05) !important;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        border: 1px solid var(--chat-border);
        border-radius: 8px;
        box-shadow: var(--chat-3d-shadow);
    }
    .best-players .lb-row:hover {
        background-color: rgba(241, 0, 57, 0.09) !important;
    }
    body.light-mode .best-players .lb-row {
        background-color: rgba(241, 0, 57, 0.05) !important;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        border: 1px solid var(--chat-border);
        border-radius: 8px;
        box-shadow: var(--chat-3d-shadow);
    }
    body.light-mode .best-players .lb-row:hover {
        background-color: rgba(241, 0, 57, 0.09) !important;
    }

    /* Points badge in lb rows — Figma: #161213 dark bg */
    .best-players .points-badge {
        background: #161213 !important;
        border: none !important;
    }

    /* Rank number col — flex with arrow icon */
    .lb-col-start {
        gap: 2px;
    }
    .rank-arrow {
        width: 24px;
        height: 24px;
        flex-shrink: 0;
    }

    /* Podium medal badges — match Figma 47px size */
    .best-players .medal-badge {
        width: auto;
        height: auto;
    }
    .best-players .medal-badge img {
        width: 47px !important;
        height: 47px !important;
    }

    /* ── Mobile custom game dropdown ─────────────────────────── */
    .best-players-mobile-select {
        padding: 0 16px;
        margin-bottom: 32px;
    }

    .bp-select {
        position: relative;
        direction: rtl;
        font-family: 'Yekan Bakh FaNum VF', sans-serif;
    }

    /* Trigger button — matches Figma: rgba(255,255,255,0.1) bg, 12px radius, 44px height */
    .bp-select__trigger {
        width: 100%;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 16px 0 12px;
        gap: 8px;
        background: rgba(255, 255, 255, 0.10);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        color: rgba(255, 255, 255, 0.65);
        font-size: 16px;
        font-weight: 325;
        line-height: 24px;
        cursor: pointer;
        text-align: right;
        transition: background 0.2s, border-color 0.2s;
        outline: none;
        -webkit-tap-highlight-color: transparent;
        border: 1px solid var(--chat-border);
        box-shadow: var(--chat-3d-shadow);
        backdrop-filter: blur(4px);
    }
    .bp-select__trigger:hover,
    .bp-select.is-open .bp-select__trigger {
        background: rgba(255, 255, 255, 0.15);
        border-color: rgba(255, 255, 255, 0.15);
    }

    .bp-select__label { flex: 1; text-align: right; }

    .bp-select__chevron {
        flex-shrink: 0;
        width: 20px;
        height: 20px;
        transition: transform 0.22s ease;
        color: rgba(255, 255, 255, 0.65);
    }
    .bp-select.is-open .bp-select__chevron { transform: rotate(180deg); }

    /* Dropdown menu */
    .bp-select__menu {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        background: #1C1C24;
        border: 1px solid rgba(255, 255, 255, 0.10);
        border-radius: 12px;
        overflow: hidden;
        z-index: 200;
        opacity: 0;
        transform: translateY(-6px);
        pointer-events: none;
        transition: opacity 0.2s ease, transform 0.2s ease;
    }
    .bp-select.is-open .bp-select__menu {
        opacity: 1;
        transform: translateY(0);
        pointer-events: auto;
    }

    .bp-select__option {
        padding: 11px 16px;
        font-size: 15px;
        font-weight: 400;
        color: rgba(255, 255, 255, 0.70);
        text-align: right;
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
    }
    .bp-select__option:hover {
        background: rgba(255, 255, 255, 0.06);
        color: #fff;
    }
    .bp-select__option.is-active {
        color: #F10039;
        font-weight: 600;
    }
    .bp-select__option + .bp-select__option {
        border-top: 1px solid rgba(255, 255, 255, 0.05);
    }

    /* ── Light mode overrides ────────────────────────────────── */
    body.light-mode .bp-select__trigger {
        background: rgba(0, 0, 0, 0.05);
        border-color: rgba(0, 0, 0, 0.10);
        color: rgba(0, 0, 0, 0.65);
    }
    body.light-mode .bp-select__trigger:hover,
    body.light-mode .bp-select.is-open .bp-select__trigger {
        background: rgba(0, 0, 0, 0.08);
        border-color: rgba(0, 0, 0, 0.16);
    }
    body.light-mode .bp-select__chevron { color: rgba(0, 0, 0, 0.55); }
    body.light-mode .bp-select__menu {
        background: #ffffff;
        border-color: rgba(0, 0, 0, 0.10);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.10);
    }
    body.light-mode .bp-select__option { color: rgba(0, 0, 0, 0.70); }
    body.light-mode .bp-select__option:hover { background: rgba(0, 0, 0, 0.04); color: #000; }
    body.light-mode .bp-select__option.is-active { color: #F10039; }
    body.light-mode .bp-select__option + .bp-select__option { border-color: rgba(0, 0, 0, 0.06); }

    /* Responsive: best-players section */
    @media (max-width: 767.98px) {
        .best-players-cta {
            padding: 0 16px;
            display: flex;
            justify-content: center;
        }
        .btn-best-players-cta {
            min-width: 180px;
            justify-content: center;
            white-space: nowrap;
        }
    }

    /* =========================================================
       MOBILE RESPONSIVE – Comprehensive layout fixes
       ========================================================= */
    @media (max-width: 767.98px) {

        /* ── Leaderboard section title ── */
        .leaderboard-title {
            font-size: 30px !important;
            line-height: 38px !important;
        }

        /* ── Popular games title ── */
        .popular-games-custom #main-title {
            font-size: 38px !important;
        }

        /* ── Leaderboard column widths on mobile ─────────────────
           On mobile followers/wins are hidden (d-none d-md-flex).
           Remaining cols: rank | user | points                     */
        .lb-col-rank  { width: 40px !important; min-width: 40px !important; }
        .lb-col-user  { flex: 1 !important; width: auto !important; }
        .lb-col-points {
            width: 110px !important;
            min-width: 110px !important;
            justify-content: flex-start !important;
        }

        /* ── Points badge: dark pill on mobile (matches Figma) ── */
        .lb-col-points .points-badge {
            background: #161213 !important;
            border-radius: 6px !important;
            padding: 6px 8px !important;
            gap: 4px !important;
            border: none !important;
        }
        body.light-mode .lb-col-points .points-badge {
            background: rgba(65, 70, 81, 0.10) !important;
        }
        .coin-value { font-size: 13px !important; }

        /* ── Top Hosts cards: avatar overflow already works,
           just reduce card padding and title font ── */
        .th-hosts-section-title {
            font-size: 28px !important;
            line-height: 36px !important;
            margin: auto;
        }
        .th-host-card-box {
            padding: 60px 16px 24px !important;
        }
        .th-host-avatar-wrapper {
            /*width: 90px !important;*/
            /*height: 90px !important;*/
        }
        .th-host-name { font-size: 18px !important; }
        .th-host-subtitle { font-size: 12px !important; }

        /* ── Best players: reduce section padding ── */
        .best-players {
            /*padding-top: 40px !important;*/
            padding-bottom: 40px !important;
        }

        /* ── Features section padding ── */
        .features-section {
            padding-top: 30px !important;
            padding-bottom: 40px !important;
        }
    }

    /* ── Top hosts: single-column on phones ── */
    @media (max-width: 575.98px) {
        .th-top-hosts-section .row-cols-2 {
            --bs-columns: 1 !important;
        }
        .th-top-hosts-section .row > .col {
            flex: 0 0 100% !important;
            max-width: 100% !important;
            margin-top: 0;
        }
    }

    /* =====================================================
       MOBILE HERO SLIDER — matches Figma Mobile/Home design
       ===================================================== */

    /* Section wrapper */
    /* =============================================
       MOBILE HERO SECTION
       ============================================= */
    .mobile-hero-section {
        padding-top: 56px;
        padding-left: 27.5px;
        padding-right: 27.5px;
        background: var(--bg-all);
        overflow-x: hidden;
    }

    /* Bleed to the screen edges so the prev/next cards peek in */
    .mobile-hero-swiper-wrapper {
        overflow: hidden;
        margin-left: -27.5px;
        margin-right: -27.5px;
    }
    .mobileHeroSwiper .mobile-hero-card {
        width: calc(100% - 55px);
        transition: opacity .3s;
    }
    .mobileHeroSwiper .mobile-hero-card:not(.swiper-slide-active) {
        opacity: .6;
    }

    /* Both modes: 335×590 card; overlay gradient + image combined in one background */
    .mobile-hero-card {
        position: relative;
        height: 590px;
        border-radius: 23px;
        overflow: hidden;
        background: linear-gradient(180deg, rgba(10,11,13,0.7) 0%, #0a0b0d 100%), var(--mhc-img) #0a0b0d 50% / cover no-repeat;
    }

    body.light-mode .mobile-hero-card {
        background: linear-gradient(180deg, rgba(0, 0, 0, 0.50) 0%, #FFF 100%), var(--mhc-img) lightgray 50% / cover no-repeat;
    }

    /* Content: top-aligned, three flex groups with 44px gaps */
    .mhc-content {
        position: absolute;
        inset: 0;
        z-index: 2;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 45px 16px 0;
        gap: 44px;
    }

    /* — Top group — */
    .mhc-top-group {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 16px;
        width: 100%;
    }

    /* Date badge: matches desktop .date-badge */
    .mhc-date-badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 2px 9px;
        background: rgba(0,0,0,0.2);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 999px;
        font-size: 14px;
        font-weight: 600;
        line-height: 20px;
        color: #fff;
        white-space: nowrap;
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.1);
    }

    /* Title: 30px bold gradient */
    .mhc-title {
        font-size: 30px;
        font-weight: 600;
        line-height: 38px;
        text-align: center;
        color: #fff;
        margin: 0;
        font-family: "Yekan Bakh FaNum VF", var(--font-family);
        max-width: 100%;
        white-space: normal;
        overflow: hidden;
        overflow-wrap: anywhere;
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        min-height: 76px;
    }

    .mhc-title .mhc-title-text,
    .mhc-title > span {
        background: linear-gradient(90deg, #fff 0%, #868686 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* Description: Figma Text xs/Regular, max 3 lines at card width */
    .mhc-desc {
        margin: 0;
        width: 100%;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        color: #fff;
        text-align: center;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-size: 12px;
        font-style: normal;
        font-weight: 325;
        line-height: 19px;
        word-break: break-word;
        text-wrap: wrap;
    }

    /* — Prize wrapper — */
    .mhc-prize-wrapper {
        position: relative;
        display: flex;
        justify-content: center;
        width: 100%;
    }

    /* Trophy: Figma top-[-50px], rotated -15deg */
    .mhc-trophy-float {
        position: absolute;
        top: -50px;
        left: 50%;
        transform: translateX(-50%) rotate(-15deg);
        width: 103px;
        height: 113px;
        object-fit: contain;
        filter: drop-shadow(0px 6px 15.9px rgba(0,0,0,0.25));
        pointer-events: none;
        z-index: 1;
    }

    /* Prize pill: matches desktop .prize-card glass effect */
    .mhc-prize-pill {
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 200px;
        padding: 56px 50px 16px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.1);
    }

    /* Prize label: 14px bold gradient */
    .mhc-prize-label {
        font-size: 14px;
        font-weight: 600;
        line-height: 20px;
        background: linear-gradient(90deg, #fff 0%, #868686 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        white-space: nowrap;
    }

    body.light-mode .mhc-prize-pill {
        background: rgba(65, 70, 81, 0.10);
    }

    body.light-mode .mhc-prize-label,
    body.light-mode .mhc-toman span {
        filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.6));
    }

    .mhc-prize-amount-row {
        display: flex;
        align-items: center;
        gap: 8px;
        direction: ltr;
    }

    /* "تومان" rotated -90deg in an 18×30 container */
    .mhc-toman {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 30px;
        flex-shrink: 0;
    }
    .mhc-toman span {
        display: block;
        transform: rotate(-90deg);
        font-size: 12px;
        font-weight: 450;
        line-height: 18px;
        white-space: nowrap;
        background: linear-gradient(90deg, #fff 0%, #868686 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* Prize amount: 30px bold yellow-green gradient */
    .mhc-amount {
        font-size: 30px;
        font-weight: 600;
        line-height: 38px;
        background: linear-gradient(90deg, #e3f071 0%, #b9cd07 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-family: "Yekan Bakh FaNum VF", var(--font-family);
        white-space: nowrap;
    }

    /* — Bottom group — */
    .mhc-bottom-group {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 16px;
        width: 100%;
    }

    /* Participants: count on left, avatars stacked right-to-left */
    .mhc-participants {
        display: flex;
        align-items: center;
        gap: 8px;
        justify-content: center;
        width: 100%;
        direction: ltr;
    }

    /* row-reverse so first DOM avatar appears rightmost */
    .mhc-avatars {
        display: flex;
        align-items: center;
        direction: ltr;
        flex-direction: row-reverse;
    }

    .mhc-avatar-wrap {
        display: inline-flex;
        flex-shrink: 0;
        align-self: center;
        width: 20px;
        height: 20px;
        min-width: 20px;
        min-height: 20px;
        border-radius: 50%;
        overflow: hidden;
        border: 1.5px solid rgba(255,255,255,0.88);
        background: #0a0b0d;
        box-shadow:
            0 0 0 1px rgba(255, 255, 255, 0.12),
            0 4px 10px rgba(0, 0, 0, 0.24);
        margin-left: -6.667px;
    }
    .mhc-avatar-wrap:last-child { margin-left: 0; }

    .mhc-avatar {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        border-radius: 0;
    }

    body.light-mode .mhc-avatar-wrap {
        border-color: rgba(255, 255, 255, 0.96);
        background: #ffffff;
        box-shadow:
            0 0 0 1px rgba(65, 70, 81, 0.12),
            0 4px 10px rgba(24, 29, 39, 0.10);
    }

    /* Count badge: matches desktop .participant-text */
    .mhc-count {
        direction: rtl;
        unicode-bidi: isolate;
        display: inline-flex;
        align-items: center;
        height: 24px;
        padding: 0 10px 0 4px;
        font-size: 14px;
        line-height: 14px;
        color: rgba(255, 255, 255, 0.85);
        white-space: nowrap;
        font-weight: 450;
    }
    body.light-mode .mhc-count {
        color: rgba(24, 29, 39, 0.65);
    }

    /* Buttons row */
    .mhc-buttons {
        display: flex;
        align-items: center;
        gap: 16px;
        justify-content: center;
    }

    /* Enter tournament button — matches desktop .enter-btn */
    .mhc-btn-enter {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #f4f4f4;
        color: #0a0b0d;
        font-size: 16px;
        font-weight: 600;
        padding: 0 20px 0 24px;
        height: 44px;
        border-radius: 12px;
        white-space: nowrap;
        text-decoration: none;
        transition: background 0.2s;
    }
    .mhc-btn-enter:hover { background: #e8e8e8; color: #0a0b0d; }

    body.light-mode .mhc-btn-enter { background: #000; color: #f5f5f5; }
    body.light-mode .mhc-btn-enter:hover { background: #111; color: #f5f5f5; }

    /* Rules button — matches desktop .rules-link */
    .mhc-btn-rules {
        display: inline-flex;
        align-items: center;
        height: 44px;
        color: var(--inverse, #fff);
        font-size: 16px;
        font-weight: 600;
        text-decoration: none;
    }
    .mhc-btn-rules:hover { opacity: .8; }

    body.light-mode .mhc-btn-rules { color: #181d27; }

    /* ---- Thumbnail strip ---- */
    .mhc-thumbs-track {
        padding: 12px 48px 0;
        overflow: hidden;
    }
    body.light-mode .mhc-thumbs-track {
        padding-left: 75.5px;
        padding-right: 75.5px;
    }

    .mobileThumbSwiper {
        overflow: visible !important;
    }
    .mobileThumbSwiper .swiper-wrapper {
        align-items: flex-end;
    }

    .mhc-thumb-slide {
        width: 92px !important;
        height: 100px;
        border-radius: 18px;
        overflow: clip;
        border: 1.2px solid rgba(255,255,255,0.12);
        cursor: pointer;
        transition: width .25s, height .25s, border-color .24s ease, background-color .24s ease, transform .24s ease;
        flex-shrink: 0;
        position: relative;
        background: rgba(255, 255, 255, 0.06);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }
    .mhc-thumb-slide.swiper-slide-thumb-active,
    .mhc-thumb-slide.active {
        width: 104px !important;
        height: 113px;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.15);
        border-color: rgba(255,255,255,0.5);
        box-shadow: 0 8px 18px rgba(0, 0, 0, 0.16);
    }

    .mhc-thumb-slide .thumb-media-frame {
        top: 3.8px;
        width: calc(100% - 8px);
        height: calc(100% - 8px);
        border-radius: 14px;
    }

    .mhc-thumb-slide .thumb-media-frame img,
    .mhc-thumb-slide .thumb-media-frame::after {
        border-radius: 14px;
    }

    body.light-mode .mhc-thumb-slide {
        background: rgba(255, 255, 255, 0.46);
        border-color: rgba(65, 70, 81, 0.16);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.5);
    }

    body.light-mode .mhc-thumb-slide.swiper-slide-thumb-active,
    body.light-mode .mhc-thumb-slide.active {
        background: rgba(255, 255, 255, 0.74);
        border-color: rgba(65, 70, 81, 0.28);
        box-shadow: 0 10px 22px rgba(24, 29, 39, 0.12);
    }

    /* ---- Nav bar ---- */
    .mhc-nav-wrapper {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 15px;
        direction: ltr;
    }

    .mhc-nav-btn {
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        background: rgba(26, 26, 26, 0.2);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 0.571px solid #1f1f1f;
        border-radius: 8px;
        color: #ffffff;
        transition: all 0.25s ease;
        user-select: none;
    }
    .mhc-nav-btn:hover {
        background: rgba(26, 26, 26, 0.45);
        transform: translateY(-1px);
    }
    body.light-mode .mhc-nav-btn {
        background: rgba(65, 70, 81, 0.1);
        border: 0.571px solid rgba(65, 70, 81, 0.18);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.45);
    }
    body.light-mode .mhc-nav-btn:hover {
        background: rgba(65, 70, 81, 0.16);
        border-color: rgba(65, 70, 81, 0.24);
    }

    .mhc-nav-btn svg {
        width: 16px;
        height: 16px;
        stroke: #ffffff;
        stroke-width: 2;
        fill: none;
    }
    body.light-mode .mhc-nav-btn svg {
        stroke: #181d27;
    }

    /* RTL: first dot on the right */
    .mhc-pagination {
        display: flex;
        align-items: center;
        gap: 5px;
        flex-direction: row-reverse;
    }

    .mhc-dot {
        display: inline-block;
        width: 10.28px;
        height: 2.52px;
        background: rgba(255,255,255,0.2);
        border-radius: 3px;
        cursor: pointer;
        transition: all .3s;
    }
    body.light-mode .mhc-dot { background: rgba(0,0,0,0.2); }

    .mhc-dot-active {
        background: #ff0055;
        width: 14.48px;
    }
    body.light-mode .mhc-dot-active { background: #ff0055; }

</style>
