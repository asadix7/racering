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

    /* Fixed Background Wrapper to handle layered masking smoothly */
    .best-players .container--1500::before {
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

    .best-players .container--1500::after {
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
        margin-top: 25px;
        text-shadow: 0 2px 12px rgba(0, 0, 0, 0.15);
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
    .rank-2-glow {
        border-radius: 200px;
        border: 6px solid rgba(255, 215, 0, 0.50);
        box-shadow: 0 4px 55px 10px rgba(227, 240, 113, 0.30);
    }
    .rank-3-glow {
        border-radius: 200px;
        border: 6px solid rgba(255, 215, 0, 0.50);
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
        font-family: YekanBakh, "Yekan Bakh FaNum VF", "Vazirmatn", sans-serif;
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

    /* ==========================================================================
           GAMER COMMUNITY HERO (scoped so it doesn't clash with page-level styles)
           ========================================================================== */
    .gamer-community-hero {
        direction: rtl;
        border-radius: 32px;
        background-color: #111115;
        background-image:
                linear-gradient(180deg, rgba(241,0,57,0.07) 0%, rgba(139,0,33,0.07) 100%),
                repeating-linear-gradient(0deg, transparent, transparent 59px, rgba(255,255,255,0.055) 59px, rgba(255,255,255,0.055) 60px),
                repeating-linear-gradient(90deg, transparent, transparent 59px, rgba(255,255,255,0.055) 59px, rgba(255,255,255,0.055) 60px);
        padding: 52px 48px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        align-items: center;
        max-width: 1500px;
        margin: 0 auto;
        width: 100%;
        position: relative;
        overflow: hidden;
    }

    .gamer-community-hero::before {
        content: '';
        position: absolute;
        top: -100px;
        right: -100px;
        width: 420px;
        height: 420px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(220,0,55,0.22) 0%, transparent 68%);
        pointer-events: none;
    }

    .gamer-community-hero::after {
        content: '';
        position: absolute;
        bottom: -60px;
        left: -60px;
        width: 260px;
        height: 260px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(139,0,33,0.12) 0%, transparent 70%);
        pointer-events: none;
    }

    .gamer-community-hero .gch-right-col,
    .gamer-community-hero .gch-left-col { position: relative; z-index: 1; }

    .gamer-community-hero .gch-title {
        font-family: YekanBakh, sans-serif;
        font-size: 34px;
        font-weight: 900;
        color: #ffffff;
        line-height: 1.35;
        text-align: right;
        margin-bottom: 18px;
    }

    .gamer-community-hero .gch-sub {
        font-family: YekanBakh, sans-serif;
        font-size: 15px;
        font-weight: 700;
        color: #ffffff;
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
        gap: 10px;
        background: #ffffff;
        color: #111111;
        border: none;
        border-radius: 50px;
        padding: 14px 24px;
        font-family: YekanBakh, sans-serif;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        margin-top: 20px;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .gamer-community-hero .gch-cta-btn:hover {
        transform: scale(1.03);
        box-shadow: 0 6px 24px rgba(0,0,0,0.3);
    }

    .gamer-community-hero .gch-stack {
        position: relative;
        height: 300px;
    }

    .gamer-community-hero .gch-scard {
        position: absolute;
        left: 0;
        right: 0;
        padding: 18px;
        border: 0.5px solid rgba(255,255,255,0.1);
        transition: transform 0.5s cubic-bezier(.4,0,.2,1), opacity 0.5s ease;
        border-radius: 28px;background: linear-gradient(93deg, rgba(255, 255, 255, 0.08) 6.01%, rgba(255, 255, 255, 0.17) 90.83%) !important;backdrop-filter: blur(80px);
    }

    .gamer-community-hero .gch-scard.gch-voice {
        top: 0;
        background: rgba(28,18,22,0.92);
    }

    .gamer-community-hero .gch-scard.gch-news {
        top: 158px;
        background: rgba(18,18,26,0.92);
    }

    .gamer-community-hero .gch-scard.gch-entering {
        animation: gchCardIn 0.4s cubic-bezier(.4,0,.2,1) forwards;
    }

    @keyframes gchCardIn {
        from { opacity: 0; transform: translateY(-22px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    .gamer-community-hero .gch-voice-header {
        display: flex;
        align-items: center;
        gap: 10px;
        justify-content: flex-start;
        margin-bottom: 14px;
    }

    .gamer-community-hero .gch-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: linear-gradient(135deg, #e8a87c, #c45e3a);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        color: #fff;
        font-weight: 700;
        flex-shrink: 0;
    }

    .gamer-community-hero .gch-voice-name {
        font-size: 14px;
        color: rgba(255,255,255,0.9);
        font-weight: 600;
        text-align: right;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        line-height: 20px;
    }
    .gamer-community-hero .gch-voice-label {
        font-size: 13px;
        color: rgba(255,255,255,0.4);
        margin-top: 2px;
        text-align: right;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-weight: 450;
        line-height: 20px;
    }

    .gamer-community-hero .gch-player-row {
        display: flex;
        justify-content: center;
        align-items: center;
        flex: 1 0 0;
        gap: 10px;
        align-self: stretch;
        border-radius: 100px;
        background: var(--glass-bg, rgba(148, 151, 156, 0.10));
        backdrop-filter: blur(2.5px);
        padding: 4px 10px;
    }

    .gamer-community-hero .gch-play-btn {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #e8003a;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        cursor: pointer;
        transition: transform 0.12s ease;
    }

    .gamer-community-hero .gch-play-btn:hover { transform: scale(1.1); }

    .gamer-community-hero .gch-play-icon {
        width: 0;
        height: 0;
        border-style: solid;
        border-width: 5px 0 5px 10px;
        border-color: transparent transparent transparent #fff;
        margin-left: 2px;
    }

    .gamer-community-hero .gch-waveform {
        display: flex;
        align-items: center;
        gap: 3px;
        height: 34px;
        flex: 1;
    }

    .gamer-community-hero .gch-bar {
        width: 3px;
        border-radius: 2px;
        background: #e8003a;
        animation: gchWave 1.2s ease-in-out infinite;
    }

    @keyframes gchWave {
        0%, 100% { height: 5px; }
        50%       { height: var(--h); }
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

    @media (max-width: 640px) {
        .gamer-community-hero {
            grid-template-columns: 1fr;
            padding: 32px 24px;
        }
        .gamer-community-hero .gch-left-col { order: -1; }
        .gamer-community-hero .gch-title { font-size: 26px; }
    }

    /* ==========================================================================
           BLOG POSTS SECTION (scoped, own variable namespace to avoid clashes)
           ========================================================================== */
    .blog-posts-section {
        --bp-bg-color: transparent;
        --bp-card-bg: #12141C;
        --bp-card-border: transparent;
        --bp-text-primary: #FFFFFF;
        --bp-text-secondary: #A0A5B5;
        --bp-text-muted: #8E92A2;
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
        --bp-card-border: #EAECEF;
        --bp-text-primary: #111217;
        --bp-text-secondary: #5F6473;
        --bp-text-muted: #7E8494;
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
        background: linear-gradient(90deg, #1a1a2e 0%, #6b7280 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .bp-header p {
        color: var(--bp-text-secondary);
        font-size: 0.95rem;
        font-weight: 400;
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
        border-radius: 20px;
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

    .bp-card-tag {
        font-size: 12px;
        font-weight: 450;
        color: var(--text-text-tertiary-600, #94979C);
        margin-bottom: 12px;
        text-align: right;
        border-radius: 4px;
        background: rgba(255, 255, 255, 0.07);
        display: flex;
        padding: 0 6px;
        justify-content: center;
        align-items: center;
        gap: 10px;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
        font-style: normal;
        line-height: 18px;
        width: 100px;
    }

    .bp-card-title {
        font-size: 16px;
        font-weight: 700;
        line-height: 1.5;
        margin-bottom: 12px;
        color: var(--bp-text-primary);
    }

    .bp-card-desc {
        font-size: 0.85rem;
        color: var(--bp-text-secondary);
        line-height: 1.6;
        margin-bottom: 0;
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
        overflow: hidden;
        position: relative;
    }

    .th-green-blur-bg-wrapper {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 100%;
        max-width: 1150px;
        z-index: 1;
        pointer-events: none;
        opacity: 0.75;
    }
    body.light-mode .th-green-blur-bg-wrapper {
        opacity: 0.32;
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
        background: linear-gradient(90deg, #1a1a2e 0%, #6b7280 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .th-btn-view-all {
        border: 1px solid rgba(255, 255, 255, 0.15) !important;
        font-size: 14px;
        font-weight: 700;
        padding: 8px 20px;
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
        padding: 65px 20px 30px 20px;
        margin-top: 50px;
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), border-color 0.3s ease, box-shadow 0.3s ease;
        border-radius: 18px;
        border: 1px solid var(--border-card-border, rgba(255, 255, 255, 0.08));
        background: rgba(255, 255, 255, 0.05);
    }

    .th-host-card-box:hover {
        transform: translateY(-5px);
        border-color: rgba(0, 180, 66, 0.4);
        box-shadow: 0 12px 30px rgba(0, 180, 66, 0.12);
    }

    body.light-mode .th-host-card-box {
        border-radius: 18px;
        border: 1px solid var(--border-card-border, rgba(0, 0, 0, 0.08));
        background: rgba(255, 255, 255, 0.05);
    }

    .th-host-avatar-wrapper {
        position: absolute;
        top: 0;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 100px;
        height: 100px;
        z-index: 3;
    }

    .th-host-avatar-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
        transition: border-color 0.5s ease;
    }
    body.light-mode .th-host-avatar-img {
        border-color: #FFFFFF;
    }

    .th-host-name {
        font-family: var(--Font-family-font-family-display, "Yekan Bakh FaNum VF");
        font-size: 24px;
        font-style: normal;
        font-weight: 450;
        line-height: 32px;
        color: #FFFFFF;
        transition: color 0.3s ease;
    }
    body.light-mode .th-host-name {
        color: #1A1A1E;
    }

    .th-host-subtitle {
        font-size: 13px;
        color: rgba(255, 255, 255, 0.5);
        transition: color 0.3s ease;
    }
    body.light-mode .th-host-subtitle {
        color: rgba(0, 0, 0, 0.5);
    }

    .th-btn-view-profile {
        font-size: 14px;
        font-weight: 700;
        color: rgba(255, 255, 255, 0.8);
        text-decoration: none;
        transition: color 0.2s ease;
    }
    .th-btn-view-profile:hover {
        color: #00B442;
    }
    body.light-mode .th-btn-view-profile {
        color: rgba(0, 0, 0, 0.7);
    }
    body.light-mode .th-btn-view-profile:hover {
        color: #00B442;
    }

    @media (max-width: 767.98px) {
        .th-hosts-section-title {
            font-size: 1.45rem;
        }
        .th-host-card-box {
            padding: 50px 12px 20px 12px;
            border-radius: 16px;
            margin-top: 40px;
        }
        .th-host-avatar-wrapper {
            width: 80px;
            height: 80px;
        }
        .th-host-name {
            font-size: 0.95rem;
        }
        .th-host-subtitle {
            font-size: 11px;
            margin-bottom: 1.25rem !important;
        }
        .th-btn-view-profile {
            font-size: 12px;
        }
    }
    :root {
        --primary-neon: #ccff00;
        --text-muted: #a0a0a8;
    }

    /* Base Hero Setup */
    .hero-section {
        min-height: 100vh;
        background: center / cover;
        position: relative;
        display: flex;
        align-items: center;
        transition: background-image 0.5s ease;
    }

    /* Gradient Overlay */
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

    /* Right Side */
    #tournament-title {
        font-size: 2.8rem;
        letter-spacing: -1px;
    }

    .small-desc {
        max-width: 550px;
        color: var(--text-muted);
        font-size: 0.9rem;
        font-weight: 300;
        line-height: 1.8;
    }

    .cta-group {
        max-width: 550px;
    }

    .date-badge {
        background: rgba(255, 255, 255, 0.07);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 50px;
        font-size: 0.8rem;
        color: rgba(255, 255, 255, 0.85);
    }

    .rules-link {
        color: #fff;
        font-size: 0.9rem;
        font-weight: 300;
    }

    .enter-btn {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 24px;
        background: rgba(255, 255, 255, 0.9);
        color: #000;
        border: none;
        border-radius: 50px;
        font-size: 0.9rem;
        transition: all 0.2s;
    }

    .enter-btn:hover {
        background: #fff;
        transform: translateY(-2px);
    }

    .user-count {
        color: var(--text-muted);
        font-size: 0.8rem;
        font-weight: 300;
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
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.1);
    }

    .prize-label {
        font-size: 1.5rem;
        font-weight: 700;
        background: var(--title-dark, linear-gradient(90deg, #FFF 0%, #868686 100%));
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-family: "Yekan Bakh FaNum VF";
        font-size: 64px;
        font-style: normal;
        font-weight: 725;
        line-height: normal;
    }

    .prize-value {
        font-size: 3rem;
        line-height: 1;
        text-align: right;
        font-family: "Yekan Bakh FaNum VF";
        font-size: 64px;
        font-style: normal;
        font-weight: 725;
        line-height: normal;
        background: linear-gradient(90deg, #E3F071 0%, #B9CD07 100%);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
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

    /* Trophy */
    .trophy-container {

        position: absolute;
        top:0;
        top: -36px;
        right: -50px;
    }
.prize-text-wrapper{
    width: 100%;
    text-align: center;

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
        padding-bottom: 20px;
    }

    .gameSwiper .swiper-slide {
        width: 200px;
        height: 130px;
        position: relative;
        overflow: hidden;
        cursor: pointer;
        box-sizing: border-box;
        border: 2px solid rgba(255, 255, 255, 0.12);
        border-radius: 16px;
        transition: all 0.3s ease;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }

    .gameSwiper .swiper-slide img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .gameSwiper .swiper-slide-active {
        border: 2px solid var(--primary-neon);
        box-shadow: 0 0 0 1px var(--primary-neon), 0 0 20px rgba(204, 255, 0, 0.4), inset 0 0 12px rgba(204, 255, 0, 0.08);
        transform: scale(1.04);
    }

    .gameSwiper .swiper-slide:not(.swiper-slide-active):hover {
        border-color: rgba(255, 255, 255, 0.3);
        transform: scale(1.02);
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
        direction: ltr; /* برای اورلپ صحیح از چپ به راست */
    }

    .avatar-item {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        border: 2px solid rgba(255, 255, 255, 0.8);
        object-fit: cover;
        margin-left: -14px; /* ایجاد هم‌پوشانی (Overlapping) */
        position: relative;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.4);
        transition: transform 0.2s ease, z-index 0.2s ease;
    }

    /* افکت هوور کوچک برای جذابیت بیشتر */
    .avatar-item:hover {
        transform: translateY(-3px) scale(1.1);
        z-index: 10 !important;
    }

    /* کاهش شفافیت آواتارهای عقب‌تر مطابق تصویر */
    .avatar-stack .avatar-item:nth-child(1) { z-index: 6; opacity: 1.0; }
    .avatar-stack .avatar-item:nth-child(2) { z-index: 5; opacity: 0.85; }
    .avatar-stack .avatar-item:nth-child(3) { z-index: 4; opacity: 0.70; }
    .avatar-stack .avatar-item:nth-child(4) { z-index: 3; opacity: 0.55; }
    .avatar-stack .avatar-item:nth-child(5) { z-index: 2; opacity: 0.40; }
    .avatar-stack .avatar-item:nth-child(6) { z-index: 1; opacity: 0.25; }

    .participant-text {
        color: #ffffff;
        font-size: 0.95rem;
        font-weight: 400;
    }
    /* Custom Navigation & Pagination Wrapper */
    .custom-nav-wrapper {
        display: flex;
        align-items: center;
        justify-content: end;
        gap: 12px;
        direction: ltr; /* برای حفظ جهت فلش‌ها از چپ به راست */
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

    /* Swiper Line Indicators (Pagination) */
    .custom-pagination {
        display: flex;
        align-items: center;
        gap: 6px;
        width: auto !important;
        position: static !important;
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

    /* Active Line (قرمز یا نئونی طبق تصویر) */
    .custom-pagination .swiper-pagination-bullet-active {
        background: #ff0055; /* در صورت تمایل می‌توانید به #ccff00 تغییر دهید */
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

    .features-section {
        width: 100%;
        padding: 60px 0 80px;
        position: relative;
        z-index: 2;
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
        background: linear-gradient(-30deg, rgba(163, 107, 33, 0.12) 0%, rgba(10, 11, 13, 0) 60%);        }
    body.light-mode .feat-2 {
        background: linear-gradient(-30deg, #5859C899 0%, rgba(10, 11, 13, 0) 50%);        }

    body.light-mode .feat-3 {
        background: linear-gradient(-30deg, #00BF6D99 0%, rgba(10, 11, 13, 0) 50%);        }

    body.light-mode .feat-4 {
        background: linear-gradient(-30deg, #CD525299 0%, rgba(10, 11, 13, 0) 50%);        }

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

    /* ریسپانسیو اختصاصی موبایل */
    @media (max-width: 767.98px) {
        .section-header-title { font-size: 34px; margin-bottom: 40px; }
        .feature-card { height: 241px; padding: 28px 20px; }
        .feature-title { font-size: 24px; line-height: 32px; }
        .feature-bg-text { font-size: 65px; bottom: 0; right: 10px; line-height: 60px; }
        .feature-illustration { height: 100px; bottom: 12px; }
    }

    /* =========================================================
       AVATAR WRAPPER BOX – podium profile rings
       ========================================================= */
    .avatar-wrapper-box {
        position: relative;
        display: inline-flex;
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
    }

    .best-players::before {
        content: '';
        position: absolute;
        bottom: -10%;
        left: 50%;
        transform: translateX(-50%);
        width: 900px;
        height: 700px;
        border-radius: 50%;
        background: radial-gradient(ellipse at center, rgba(0, 180, 66, 0.18) 0%, transparent 65%);
        pointer-events: none;
        z-index: 0;
    }

    .best-players > * {
        position: relative;
        z-index: 1;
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

    /* Tab container: glass pill with no individual borders */
    .best-players .tip__tab-title-main--best-players {
        background: var(--glass-bg, rgba(65, 70, 81, 0.10));
        border-radius: 12px;
        padding: 4px;
        gap: 0;
        display: inline-flex;
        margin: 0 auto 60px;
    }

    .best-players .tip__tab-title {
        background-color: transparent !important;
        border: none !important;
        border-radius: 8px !important;
        padding: 8px 24px !important;
        color: var(--text-text-tertiary-600, #94979C);
        font-size: 20px;
        font-weight: 325;
        line-height: 30px;
        transition: background-color 0.2s ease, color 0.2s ease;
        margin-left: 0 !important;
    }

    .best-players .tip__tab-title.active {
        background: var(--primary\/primary, #F10039) !important;
        color: #ffffff;
    }

    /* Leaderboard rows: very subtle red tint per Figma */
    .best-players .lb-row {
        background-color: rgba(241, 0, 57, 0.05) !important;
        border-color: rgba(241, 0, 57, 0.08) !important;
    }
    .best-players .lb-row:hover {
        background-color: rgba(241, 0, 57, 0.08) !important;
        border-color: rgba(241, 0, 57, 0.18) !important;
    }

    /* Responsive: best-players section */
    @media (max-width: 767.98px) {
        .best-players .tip__tab-title-main--best-players {
            overflow-x: auto;
            white-space: nowrap;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 30px;
        }
        .best-players .tip__tab-title {
            font-size: 14px !important;
            padding: 6px 14px !important;
        }
        .best-players-cta {
            padding: 0 16px;
            display: flex;
            justify-content: center;
        }
        .btn-best-players-cta {
            width: 180px;
            justify-content: center;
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
        .coin-value { font-size: 13px !important; }

        /* ── Top Hosts cards: avatar overflow already works,
           just reduce card padding and title font ── */
        .th-hosts-section-title {
            font-size: 28px !important;
            line-height: 36px !important;
        }
        .th-host-card-box {
            padding: 60px 16px 24px !important;
        }
        .th-host-avatar-wrapper {
            width: 90px !important;
            height: 90px !important;
        }
        .th-host-name { font-size: 18px !important; }
        .th-host-subtitle { font-size: 12px !important; }

        /* ── Best players: reduce section padding ── */
        .best-players {
            padding-top: 40px !important;
            padding-bottom: 40px !important;
        }

        /* ── Features section padding ── */
        .features-section {
            padding: 30px 0 40px !important;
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
        }
    }

</style>