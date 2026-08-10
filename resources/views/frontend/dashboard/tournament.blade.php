@extends('frontend.dashboard.layouts.master')
{{--<head>--}}
{{--    <meta charset="UTF-8">--}}
{{--    <meta name="viewport" content="width=device-width, initial-scale=1.0">--}}
{{--    <title>پنل مدیریت و نتایج تورنومنت</title>--}}
{{--    <!-- Bootstrap 5 CSS (RTL) -->--}}
{{--    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">--}}
{{--    <!-- FontAwesome 6 for Icons -->--}}
{{--    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">--}}
{{--    <!-- GLightbox CSS for beautiful popup galleries -->--}}
{{--    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css">--}}
{{--    <!-- Vazirmatn Persian Font -->--}}
{{--    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">--}}

    <style>
        :root {
            font-family: 'Vazirmatn', sans-serif;
            font-size: 14px;

            /* Custom Palette Variables - Light Mode Default */
            --at-bg-main: #F8FAFC;
            --at-bg-panel: #FFFFFF;
            --at-text-main: #0F172A;
            --at-text-muted: #64748B;
            --at-border: #E2E8F0;
            --at-primary: #FF003F;
            --at-accent: #E11D48;
            --at-success: #10B981;
            --at-warning: #F59E0B;
            --at-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);

            --hero-bg: linear-gradient(180deg, rgba(248, 250, 252, 0.95) 0%, rgba(248, 250, 252, 0.70) 100%), url('ee.jpg');
        }

        /* Dark Mode variables */
        [data-bs-theme="dark"] {
            --at-bg-main: #0B0C16;
            --at-bg-panel: #141625;
            --at-text-main: #F1F5F9;
            --at-text-muted: #94A3B8;
            --at-border: #2D3748;
            --at-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3), 0 4px 6px -2px rgba(0, 0, 0, 0.05);

            --hero-bg: linear-gradient(180deg, rgba(16, 17, 26, 0.95) 0%, rgba(16, 17, 26, 0.70) 100%), url('ee.jpg');
        }

        body {
            background-color: var(--at-bg-main);
            color: var(--at-text-main);
            transition: background-color 0.3s ease, color 0.3s ease;
            font-weight: 400;
            padding-bottom: 60px;
        }

        .main-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        /* Floating Mode Button */
        #theme-toggle {
            position: fixed;
            bottom: 24px;
            left: 24px;
            z-index: 1050;
            background-color: var(--at-bg-panel);
            color: var(--at-text-main);
            border: 1px solid var(--at-border);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--at-shadow);
            cursor: pointer;
            transition: transform 0.2s;
        }
        #theme-toggle:hover {
            transform: scale(1.08);
        }

        /* Hero Banner Custom Styles */
        .hero-banner {
            border-radius: 16px;
            background-size: cover;
            background-position: center top;
            padding: 3.5rem 2.5rem;
            position: relative;
            background-image: var(--hero-bg);
            border: 1px solid var(--at-border);
            margin-bottom: 2.5rem;
            box-shadow: var(--at-shadow);
        }

        .hero-banner .tournament-tag {
            color: var(--at-accent);
            font-weight: bold;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .hero-banner h1 {
            font-weight: 900;
            font-size: 2.8rem;
            margin-bottom: 1rem;
        }

        .hero-banner .date-tag {
            color: var(--at-text-muted);
            font-size: 1rem;
            margin-bottom: 1.5rem;
            display: inline-block;
        }

        .hero-banner .btn-register-trigger {
            background-color: var(--at-accent);
            color: white !important;
            font-weight: 700;
            padding: 12px 28px;
            border-radius: 8px;
            border: none;
            transition: opacity 0.2s;
        }

        .hero-banner .btn-register-trigger:hover {
            opacity: 0.9;
        }

        /* Custom Stat Grid (bottom of Hero banner) */
        .info-grid {
            background-color: var(--at-bg-panel);
            border: 1px solid var(--at-border);
            border-radius: 10px;
            margin-top: 2rem;
            padding: 1.25rem;
            box-shadow: var(--at-shadow);
        }

        .info-item {
            text-align: center;
            border-left: 1px solid var(--at-border);
        }

        .info-item:first-child {
            border-left: none;
        }

        .info-label {
            color: var(--at-text-muted);
            font-size: 0.85rem;
            margin-bottom: 0.25rem;
            display: block;
        }

        .info-value {
            font-weight: 800;
            font-size: 1.1rem;
        }

        /* --- Custom style from user snippet --- */
        .select2-container .select2-selection--single .select2-selection__rendered {
            color: black;
        }

        #tabs {
            scrollbar-width: thin;
            scrollbar-color: var(--at-text-muted) var(--at-border);
            display: flex;
            gap: 0.5rem;
            overflow-x: auto;
            white-space: nowrap;
            padding-bottom: 8px;
        }

        #tabs::-webkit-scrollbar {
            height: 6px;
        }

        #tabs::-webkit-scrollbar-track {
            background: var(--at-border);
            border-radius: 999px;
        }

        #tabs::-webkit-scrollbar-thumb {
            background: var(--at-text-muted);
            border-radius: 999px;
        }

        #tabs::-webkit-scrollbar-thumb:hover {
            background: var(--at-accent);
        }

        /* Unified Navigation Tabs Wrapper */
        .tournament__tab-slide {
            background-color: var(--at-bg-panel);
            border: 1px solid var(--at-border);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--at-shadow);
            margin-bottom: 2rem;
        }

        .tab-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--at-border);
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .tab-title-right {
            flex-grow: 1;
        }

        .tab-title-berakrt {
            background-color: var(--at-bg-main);
            color: var(--at-text-muted);
            border: 1px solid var(--at-border);
            padding: 8px 18px;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 500;
            display: inline-block;
            transition: all 0.2s ease;
            user-select: none;
            font-size: 0.95rem;
        }

        .tab-title-berakrt:hover, .tab-title-berakrt.active {
            background-color: var(--at-accent);
            color: white !important;
            border-color: var(--at-accent);
            box-shadow: 0 4px 10px rgba(225, 29, 72, 0.25);
        }

        .tab-title-left {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }

        .tab-title-left a {
            color: var(--at-accent);
            text-decoration: none;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
        }

        .tab-title-left i {
            background-color: var(--at-bg-main);
            border: 1px solid var(--at-border);
            color: var(--at-text-main);
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .tab-title-left i:hover {
            background-color: var(--at-accent);
            color: white;
            border-color: var(--at-accent);
        }

        .tab-title-live-report {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background-color: rgba(239, 68, 68, 0.1);
            color: #EF4444;
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: bold;
        }

        .tab-title-live-report em {
            width: 8px;
            height: 8px;
            background-color: #EF4444;
            border-radius: 50%;
            display: inline-block;
            animation: pulse-live 1.5s infinite;
        }

        @keyframes pulse-live {
            0% { transform: scale(0.9); opacity: 1; }
            50% { transform: scale(1.3); opacity: 0.4; }
            100% { transform: scale(0.9); opacity: 1; }
        }

        /* --- Tab contents custom inner components --- */
        .tab-content > div {
            display: none;
        }

        .tab-content > div.active {
            display: block;
        }

        /* Awards Tab Styling */
        .award-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .award-card {
            background-color: var(--at-bg-main);
            border: 1px solid var(--at-border);
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
        }

        .award-card.first {
            border-color: var(--at-warning);
        }

        .award-card i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        /* Brackets Tree Layout */
        .bracket-tree {
            display: flex;
            gap: 2.5rem;
            justify-content: space-between;
            align-items: center;
            overflow-x: auto;
            padding: 1.5rem 0;
        }

        .bracket-column {
            display: flex;
            flex-direction: column;
            gap: 2rem;
            flex: 1;
            min-width: 250px;
        }

        .bracket-column-header {
            text-align: center;
            font-weight: 800;
            color: var(--at-text-muted);
            margin-bottom: 0.5rem;
        }

        .bracket-match-node {
            background-color: var(--at-bg-main);
            border: 1px solid var(--at-border);
            border-radius: 10px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: var(--at-shadow);
        }

        .bracket-team-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 1.25rem;
            border-bottom: 1px solid var(--at-border);
        }

        .bracket-team-line:last-child {
            border-bottom: none;
        }

        .bracket-team-line img {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            border: 1px solid var(--at-border);
            margin-left: 0.5rem;
        }

        .bracket-score-badge {
            font-weight: 800;
            color: var(--at-accent);
        }

        /* News & Announcements Tab */
        .news-tournoment__items {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .news-tournoment__items li {
            background-color: var(--at-bg-main);
            border: 1px solid var(--at-border);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            position: relative;
        }

        .news-tournoment__item-title {
            color: var(--at-text-main);
            font-weight: bold;
            font-size: 1.25rem;
            margin-bottom: 0.75rem;
        }

        .news-tournoment__item-date {
            font-size: 0.85rem;
            color: var(--at-text-muted);
            display: block;
            margin-top: 1rem;
        }

        /* Logs & reports Tab */
        .reports-tournoment__player-report {
            display: flex;
            align-items: center;
            gap: 1rem;
            background-color: var(--at-bg-main);
            border: 1px solid var(--at-border);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .reports-tournoment__player-report-pic img {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            object-fit: cover;
        }

        .reports-tournoment__content-section {
            display: flex;
            justify-content: space-between;
            width: 100%;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .reports-tournoment__content-section-right em {
            font-style: normal;
            font-weight: bold;
            display: block;
            margin-bottom: 0.25rem;
        }

        .reports-tournoment__content-section-left {
            color: var(--at-text-muted);
            font-size: 0.85rem;
        }

        /* Rules Tab */
        .tournoment-rules-game {
            background-color: var(--at-bg-main);
            border: 1px solid var(--at-border);
            border-radius: 12px;
            padding: 2rem;
        }

        .tournoment-rules-game__header {
            border-bottom: 1px solid var(--at-border);
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }

        .tournoment-rules-game__header span {
            color: var(--at-accent);
            font-weight: bold;
            display: block;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .tournoment-rules-game__header em {
            font-style: normal;
            font-weight: 800;
            font-size: 1.4rem;
        }

        .tournoment-rules-game__text {
            color: var(--at-text-muted);
            line-height: 1.8;
            font-size: 1.05rem;
        }

        /* Gallery Tab Styles */
        .tournoment-image-and-video__inner-gallery {
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--at-border);
            margin-bottom: 1.5rem;
            position: relative;
        }

        .tournoment-image-and-video__inner-gallery img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .tournoment-image-and-video__inner-gallery:hover img {
            transform: scale(1.05);
        }

        .tournoment-image-and-video__gallery-zoom {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(0, 0, 0, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            opacity: 0;
            transition: opacity 0.3s ease;
            color: white;
        }

        .tournoment-image-and-video__inner-gallery:hover .tournoment-image-and-video__gallery-zoom {
            opacity: 1;
        }

        /* Table Leaderboard & Users Ranking list */
        .ranking-table-wrapper {
            background-color: var(--at-bg-main);
            border: 1px solid var(--at-border);
            border-radius: 12px;
            overflow: hidden;
        }

        .ranking-table-wrapper table {
            margin: 0;
            width: 100%;
            color: var(--at-text-main);
        }

        .ranking-table-wrapper th, .ranking-table-wrapper td {
            padding: 1.25rem;
            vertical-align: middle;
            border-bottom: 1px solid var(--at-border);
        }

        /* Comments Components */
        .user-comments-tournoment__header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--at-border);
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .user-comments-tournoment__header-right span {
            color: var(--at-accent);
            font-weight: bold;
            display: block;
        }

        .user-comments-tournoment__header-right em {
            font-style: normal;
            font-weight: 800;
            font-size: 1.3rem;
        }

        .comments__select select {
            background-color: var(--at-bg-main);
            color: var(--at-text-main);
            border: 1px solid var(--at-border);
            padding: 6px 12px;
            border-radius: 8px;
        }

        /* Standardized list and card overlays */
        .overlay {
            position: fixed;
            top: 0; right: 0; bottom: 0; left: 0;
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1100;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .overlay.active {
            display: flex;
        }

        .popup {
            background-color: var(--at-bg-panel);
            border: 1px solid var(--at-border);
            border-radius: 16px;
            width: 100%;
            max-width: 650px;
            box-shadow: var(--at-shadow);
            overflow: hidden;
            animation: popIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes popIn {
            from { transform: scale(0.95); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .box-div__header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--at-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .box-div__header h2 {
            font-size: 1.25rem;
            font-weight: 800;
            margin: 0;
        }

        .box-div__header i {
            cursor: pointer;
            font-size: 1.2rem;
            color: var(--at-text-muted);
        }

        .box-div__form {
            padding: 1.5rem;
        }

        .box-div__form label {
            width: 100%;
            font-weight: bold;
            color: var(--at-text-muted);
        }

        .embed-code {
            width: 100%;
            height: 100px;
            background-color: var(--at-bg-main);
            border: 1px solid var(--at-border);
            border-radius: 8px;
            padding: 10px;
            color: var(--at-text-main);
            font-family: monospace;
            resize: none;
            margin-top: 0.5rem;
        }

        /* Ticket Box styles inside modal */
        .box-div__alert-text {
            background-color: rgba(245, 158, 11, 0.1);
            color: var(--at-warning);
            padding: 1rem;
            margin: 1.5rem;
            border-radius: 8px;
            font-size: 0.95rem;
        }

        .box-div__number {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .btn-input, .btn-input-non {
            background-color: var(--at-bg-main);
            border: 1px solid var(--at-border);
            color: var(--at-text-main);
            width: 44px;
            height: 44px;
            border-radius: 50%;
            font-size: 1.1rem;
        }

        .box-div__number span input {
            width: 60px;
            border: none;
            background: transparent;
            text-align: center;
            font-weight: 800;
            font-size: 1.25rem;
            color: var(--at-text-main);
        }

        .box-div__footer {
            padding: 1.5rem;
            border-top: 1px solid var(--at-border);
            background-color: var(--at-bg-main);
        }

        .box-div__final-amount {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .final-amountnumber {
            font-size: 1.1rem;
            font-weight: bold;
        }

        .final-amountnumber ins {
            font-size: 1.8rem;
            color: var(--at-accent);
            text-decoration: none;
            font-weight: 900;
            margin: 0 0.5rem;
        }

        .off-coupon {
            width: 100%;
            background-color: var(--at-bg-panel);
            border: 1px solid var(--at-border) !important;
            border-radius: 8px;
            padding: 12px;
            color: var(--at-text-main);
        }

        .box-div__final-amount button[type="submit"] {
            background-color: var(--at-accent);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 8px;
            font-weight: bold;
            font-size: 1.1rem;
        }

        /* Alert template block */
        .alert-top-beraket {
            background-color: var(--at-bg-main);
            border: 1px solid var(--at-border);
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            color: var(--at-text-muted);
        }

        .alert-top-beraket i {
            margin-left: 0.5rem;
            font-size: 1.2rem;
            color: var(--at-warning);
        }

        /* Single match details overlay */
        .match-row-item {
            border-bottom: 1px solid var(--at-border);
            padding-bottom: 1rem;
            margin-bottom: 1rem;
        }

        .match-row-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
            margin-bottom: 0;
        }

        /* Standard Comments Loop view inside tabs */
        .user-comments-tournoment__submit-top {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .user-comments-tournoment__submit-top img {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 1px solid var(--at-border);
        }

        .user-comments-tournoment__submit-top em {
            font-style: normal;
            font-weight: bold;
        }

        .user-comments-tournoment__submit-content-left input,
        .user-comments-tournoment__submit-content-left textarea {
            width: 100%;
            background-color: var(--at-bg-main);
            border: 1px solid var(--at-border);
            border-radius: 8px;
            padding: 12px;
            color: var(--at-text-main);
            margin-bottom: 1rem;
        }

        .user-comments-tournoment__submit-content-right button {
            background-color: var(--at-accent);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: bold;
        }

        /* Recommended match cards list footer section */
        .recommended-section {
            margin-top: 3.5rem;
        }

        .recommended-section-title {
            font-weight: 800;
            font-size: 1.4rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .recommended-card {
            background-color: var(--at-bg-panel);
            border: 1px solid var(--at-border);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--at-shadow);
            transition: transform 0.2s;
        }

        .recommended-card:hover {
            transform: translateY(-4px);
        }

        .recommended-card img {
            width: 100%;
            height: 160px;
            object-fit: cover;
        }

        .recommended-body {
            padding: 1.25rem;
        }

        .recommended-name {
            font-weight: bold;
            font-size: 1.1rem;
            margin-bottom: 0.75rem;
        }

        .recommended-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: var(--at-text-muted);
            font-size: 0.9rem;
        }

        .recommended-footer-btn {
            background-color: var(--at-accent);
            color: white;
            width: 100%;
            border: none;
            padding: 10px;
            font-weight: bold;
        }
    </style>
{{--</head>--}}
@section('content')


<main class="main-container">

    <!-- ================= HERO BANNER START ================= -->
    <div class="hero-banner">
        <span class="tournament-tag">مسابقات سراسری کشور</span>
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <h1>قهرمانی مسابقات جهانی FC26</h1>
                <span class="date-tag"><i class="fa-solid fa-calendar-days me-1"></i> تاریخ برگزاری: ۰۵ بهمن الی ۳۰ بهمن ۱۴۰۵</span>
                <div>
                    <button class="btn-register-trigger popup-button" data-show="#register">
                        <i class="fa-solid fa-flag-checkered me-1"></i> خرید بلیط و ثبت‌نام سریع
                    </button>
                </div>
            </div>
            <div class="col-lg-4 d-flex justify-content-lg-end justify-content-center">
                <div class="prize-badge text-center">
                    <i class="fa-solid fa-trophy fs-1 text-warning mb-2"></i>
                    <div class="small opacity-75">جایزه صندوق مسابقه</div>
                    <div class="fs-2 fw-black text-warning">۲,۰۰۰,۰۰۰</div>
                    <div class="small opacity-50">تومان</div>
                </div>
            </div>
        </div>

        <!-- Header Info grid -->
        <div class="info-grid">
            <div class="row g-0">
                <div class="col-4 col-md-2 info-item">
                    <span class="info-label">شرکت کنندگان</span>
                    <span class="info-value">۱۲ از ۶۰</span>
                </div>
                <div class="col-4 col-md-2 info-item">
                    <span class="info-label">پلتفرم</span>
                    <span class="info-value">PS5 / PC</span>
                </div>
                <div class="col-4 col-md-2 info-item">
                    <span class="info-label">دسته بندی</span>
                    <span class="info-value">رقابتی</span>
                </div>
                <div class="col-4 col-md-2 info-item">
                    <span class="info-label">زمان شروع</span>
                    <span class="info-value text-danger">۲ روز دیگر</span>
                </div>
                <div class="col-4 col-md-2 info-item">
                    <span class="info-label">ورودی بازی</span>
                    <span class="info-value text-success">۵۰,۰۰۰ تومان</span>
                </div>
                <div class="col-4 col-md-2 info-item">
                    <span class="info-label">میزبان</span>
                    <span class="info-value">آتوریتی گیمز</span>
                </div>
            </div>
        </div>
    </div>
    <!-- ================= HERO BANNER END ================= -->


    <!-- ================= TOURNAMENT WRAPPER START ================= -->
    <div class="tournament__tab-slide">
        <div data-tabindex="popular">

            <!-- Header tabs navigation wrapper -->
            <div class="tab-title">
                <div id="tabs" class="tab-title-right">
                    <!-- Simulated Laravel Blade Logic Structure integrated fully as dynamic clickable tags -->
                    <div data-tab="apps-b" data-parent="popular" class="tab-title-berakrt active">براکت ها</div>
                    <div data-tab="apps-b1" data-parent="popular" class="tab-title-berakrt">جوایز</div>
                    <div data-tab="apps-b2" data-parent="popular" class="tab-title-berakrt">نتایج</div>
                    <div data-tab="rankingTab" data-parent="popular" class="tab-title-berakrt">جدول رده بندی</div>
                    <div data-tab="apps-b3" data-parent="popular" class="tab-title-berakrt">اطلاعیه ها</div>
                    <div data-tab="apps-b4" data-parent="popular" class="tab-title-berakrt">گزارشات</div>
                    <div data-tab="apps-b5" data-parent="popular" class="tab-title-berakrt">قوانین</div>
                    <div data-tab="apps-b8" data-parent="popular" class="tab-title-berakrt">توضیحات</div>
                    <div data-tab="apps-b7" data-parent="popular" class="tab-title-berakrt">نظرات</div>
                    <div data-tab="apps-b6" data-parent="popular" class="tab-title-berakrt">گالری تصاویر</div>
                </div>

                <!-- Right Utility Header Actions -->
                <div class="tab-title-left mt-4" style="justify-content: start;">
                    <a href="#" target="_blank">
                        <strong>ویرایش و مدیریت</strong>
                        <i class="icon-pen fa-solid fa-pen-to-square"></i>
                    </a>
                    <i class="icon-camera fa-solid fa-camera" onclick="takeScreenshot()" title="تهیه اسکرین‌شات"></i>
                    <i class="icon-andis popup-button fa-solid fa-share-nodes" data-show="#embed" title="کد ای‌فریم"></i>
                    <i class="icon-chap fa-solid fa-print" onclick="printBracket()" title="چاپ نمودار"></i>
                    <i class="icon-screen-shot fa-solid fa-expand" onclick="openFullscreen()" title="نمایش تمام‌صفحه"></i>

                    <div class="tab-title-live-report">
                        <span>گزارش زنده</span>
                        <em></em>
                    </div>
                </div>
            </div>

            <!-- Tab Contents Container -->
            <div class="tab-content">

                <!-- Content 1: Apps Bracket (apps-b) -->
                <div data-tabc="apps-b" data-parent="popular" class="active">
                    <div class="bracket-tree">
                        <!-- Round 1 -->
                        <div class="bracket-column">
                            <div class="bracket-column-header">یک چهارم نهایی</div>
                            <div class="bracket-match-node">
                                <div class="bracket-team-line">
                                    <div class="d-flex align-items-center">
                                        <img src="1.jpg" alt="Avatar Team">
                                        <span>علیرضا احمدی</span>
                                    </div>
                                    <span class="bracket-score-badge">۳</span>
                                </div>
                                <div class="bracket-team-line text-muted">
                                    <div class="d-flex align-items-center">
                                        <img src="1w1.jpg" alt="Avatar Team">
                                        <span>سهراب قاسمی</span>
                                    </div>
                                    <span class="bracket-score-badge">۱</span>
                                </div>
                            </div>
                            <div class="bracket-match-node">
                                <div class="bracket-team-line text-muted">
                                    <div class="d-flex align-items-center">
                                        <img src="ee.jpg" alt="Avatar Team">
                                        <span>امیرحسین رضایی</span>
                                    </div>
                                    <span class="bracket-score-badge">۰</span>
                                </div>
                                <div class="bracket-team-line">
                                    <div class="d-flex align-items-center">
                                        <img src="qdq.jpg" alt="Avatar Team">
                                        <span>پژمان منتظری</span>
                                    </div>
                                    <span class="bracket-score-badge">۲</span>
                                </div>
                            </div>
                        </div>

                        <!-- Round 2 -->
                        <div class="bracket-column">
                            <div class="bracket-column-header">نیمه نهایی</div>
                            <div class="bracket-match-node">
                                <div class="bracket-team-line">
                                    <div class="d-flex align-items-center">
                                        <img src="1.jpg" alt="Avatar Team">
                                        <span>علیرضا احمدی</span>
                                    </div>
                                    <span class="bracket-score-badge">۲</span>
                                </div>
                                <div class="bracket-team-line text-muted">
                                    <div class="d-flex align-items-center">
                                        <img src="qdq.jpg" alt="Avatar Team">
                                        <span>پژمان منتظری</span>
                                    </div>
                                    <span class="bracket-score-badge">۱</span>
                                </div>
                            </div>
                        </div>

                        <!-- Round 3 -->
                        <div class="bracket-column">
                            <div class="bracket-column-header">فینال نهایی</div>
                            <div class="bracket-match-node border border-warning">
                                <div class="bracket-team-line">
                                    <div class="d-flex align-items-center">
                                        <img src="1.jpg" alt="Avatar Team">
                                        <span class="text-warning fw-bold">علیرضا احمدی</span>
                                    </div>
                                    <span class="bracket-score-badge text-warning">-</span>
                                </div>
                                <div class="bracket-team-line text-muted">
                                    <div class="d-flex align-items-center">
                                        <img src="31.jpg" alt="Avatar Team">
                                        <span>مجموع برندگان گروه دوم</span>
                                    </div>
                                    <span class="bracket-score-badge">-</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Content 2: Apps Awards (apps-b1) -->
                <div data-tabc="apps-b1" data-parent="popular">
                    <div class="award-grid">
                        <div class="award-card first">
                            <i class="fa-solid fa-trophy text-warning"></i>
                            <h3 class="fw-bold fs-5">مقام اول مسابقات</h3>
                            <div class="fs-4 fw-black text-warning my-2">۱,۲۰۰,۰۰۰ تومان</div>
                            <span class="text-muted small">مدال طلای قهرمانی + گواهی رسمی</span>
                        </div>
                        <div class="award-card">
                            <i class="fa-solid fa-medal text-secondary"></i>
                            <h3 class="fw-bold fs-5">مقام دوم مسابقات</h3>
                            <div class="fs-4 fw-black text-main my-2">۶۰۰,۰۰۰ تومان</div>
                            <span class="text-muted small">مدال نقره مسابقات + لوح تقدیر</span>
                        </div>
                        <div class="award-card">
                            <i class="fa-solid fa-medal text-danger"></i>
                            <h3 class="fw-bold fs-5">مقام سوم مشترک</h3>
                            <div class="fs-4 fw-black text-main my-2">۲۰۰,۰۰۰ تومان</div>
                            <span class="text-muted small">مدال برنز یادبود تورنومنت</span>
                        </div>
                    </div>
                </div>

                <!-- Content 3: Result View (apps-b2) -->
                <div data-tabc="apps-b2" data-parent="popular">
                    <div class="alert-top-beraket">
                        <span><i class="icon-alert-tiangle fa-solid fa-triangle-exclamation"></i>مسابقات در حال انجام است و جدول بلافاصله آپدیت می‌شود.</span>
                    </div>
                    <div class="mt-4">
                        <div class="match-row-item d-flex justify-content-between align-items-center p-3 bg-main rounded mb-3">
                            <div>
                                <strong class="text-success"><i class="fa-solid fa-circle-check me-1"></i> مسابقه به پایان رسید</strong>
                                <span class="d-block text-muted small mt-1">علیرضا احمدی ۳ - ۱ سهراب قاسمی</span>
                            </div>
                            <span class="badge bg-secondary p-2">مرحله حذفی</span>
                        </div>
                    </div>
                </div>

                <!-- Content 4: Ranking table views (rankingTab) -->
                <div data-tabc="rankingTab" data-parent="popular">
                    <div class="ranking-table-wrapper table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                            <tr class="text-center">
                                <th>رتبه</th>
                                <th class="text-start">نام کاربری شرکت‌کننده</th>
                                <th>تعداد برد</th>
                                <th>تعداد باخت</th>
                                <th>امتیاز کل</th>
                                <th>وضعیت بازیکن</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr class="text-center">
                                <td>۱</td>
                                <td class="text-start d-flex align-items-center gap-3">
                                    <img src="1.jpg" alt="Player user avatar" class="rounded-circle border" style="width: 38px; height: 38px;">
                                    <div>
                                        <strong>علیرضا احمدی</strong>
                                        <span class="d-block text-muted small">@alireza.ahmadi</span>
                                    </div>
                                </td>
                                <td>۴</td>
                                <td>۰</td>
                                <td><span class="badge bg-warning text-dark px-2">۲,۲۰۰</span></td>
                                <td><span class="badge bg-success-subtle text-success">فعال در بازی</span></td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Content 5: Announcements (apps-b3) -->
                <div data-tabc="apps-b3" data-parent="popular">
                    <div class="news-tournoment">
                        <ul class="news-tournoment__items">
                            <li>
                                <h2 class="news-tournoment__item-title">اطلاعیه زمان‌بندی دقیق مسابقات مرحله نهایی</h2>
                                <p style="font-size: 13px; line-height: 31px; color: #6a7279;">تمامی بازیکنانی که به مرحله نهایی راه یافته‌اند موظفند روز جمعه راس ساعت ۱۸:۰۰ در دیسکورد حاضر باشند. عدم حضور به منزله باخت فنی تلقی خواهد شد.</p>
                                <span class="news-tournoment__item-date">ارسال شده در: ۲۶ خرداد ۱۴۰۲ - ۱۹:۴۵</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Content 6: Logs / Reports (apps-b4) -->
                <div data-tabc="apps-b4" data-parent="popular">
                    <div class="reports-tournoment">
                        <div class="logs-container">
                            <div class="reports-tournoment__player-report">
                                <figure class="reports-tournoment__player-report-pic">
                                    <img src="12.jpg" alt="Report icon info">
                                </figure>
                                <div class="reports-tournoment__content-section">
                                    <div class="reports-tournoment__content-section-right">
                                        <em>گزارش ورود بازیکن</em>
                                        <div class="reports-tournoment__content-section-right-bottom">
                                            <span>کاربر علیرضا احمدی با موفقیت وارد براکت مسابقه شد.</span>
                                        </div>
                                    </div>
                                    <div class="reports-tournoment__content-section-left">
                                        <span>۱۰ دقیقه پیش</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Content 7: Rules of matches (apps-b5) -->
                <div data-tabc="apps-b5" data-parent="popular">
                    <div class="tournoment-rules-game">
                        <div class="tournoment-rules-game__header">
                            <span>قوانین بازی</span>
                            <em>مسابقات جهانی FC26</em>
                        </div>
                        <div class="tournoment-rules-game__text col-24">
                            <p>۱. بازی ها به صورت رفت و برگشت برگزار می شوند.</p>
                            <p>۲. تاخیر بیش از ۱۵ دقیقه منجر به ثبت نتیجه ۳-۰ به سود حریف خواهد شد.</p>
                            <p>۳. استفاده از هرگونه گلیچ یا باگ ممنوع است و باعث دیسکالیفه شدن خواهد شد.</p>
                        </div>
                    </div>
                </div>

                <!-- Content 8: Descriptions layout tab (apps-b8) -->
                <div data-tabc="apps-b8" data-parent="popular">
                    <div class="tournoment-rules-game">
                        <div class="tournoment-rules-game__header">
                            <span>توضیحات بازی</span>
                        </div>
                        <div class="tournoment-rules-game__text">مسابقات فصلی FC26 یکی از مهیج‌ترین رویدادهای سالانه گیمری در ایران است. شما می‌توانید جوایز ارزنده برنده شوید و رتبه خود را در کشور ارتقا دهید.</div>
                    </div>
                </div>

                <!-- Content 9: Comments and dynamic inputs (apps-b7) -->
                <div data-tabc="apps-b7" data-parent="popular" id="captureArea">
                    <div class="user-comments-tournoment">
                        <div class="user-comments-tournoment__header">
                            <div class="user-comments-tournoment__header-right">
                                <span>دیدگاه کاربران</span>
                                <em>مسابقه بزرگ آتوریتی</em>
                            </div>
                            <div class="user-comments-tournoment__header-left">
                                <span>فیلتر </span>
                                <div class="comments__select">
                                    <select>
                                        <option value="latest">جدید</option>
                                        <option value="popular" selected>محبوب</option>
                                        <option value="oldest">قدیمی</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Comment Inputs fields template -->
                        <div id="comment-form-container" class="user-comments-tournoment__submit">
                            <div class="user-comments-tournoment__submit-top">
                                <figure>
                                    <img src="1.jpg" alt="User log in avatar">
                                </figure>
                                <em>علیرضا احمدی بنویس
                                    <span>بر روی مسابقه بزرگ آتوریتی <span></span></span>
                                </em>
                            </div>
                            <form id="comment_form" class="user-comments-tournoment__submit-content" onsubmit="return false;">
                                <div class="user-comments-tournoment__submit-content-left">
                                    <input name="title" type="text" placeholder="عنوان خود را اینجا وارد نمایید  ...">
                                    <textarea name="content" placeholder="متن دیدگاه خود را اینجا وارد نمایید ...." class="form-control" rows="3"></textarea>
                                </div>
                                <div class="user-comments-tournoment__submit-content-right mt-2 text-start">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-arrow-up-long"></i> ارسال دیدگاه
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Content 10: Gallery grid wrapper images (apps-b6) -->
                <div data-tabc="apps-b6" data-parent="popular">
                    <div class="tournoment-image-and-video">
                        <div class="tournoment-image-and-video__headr mb-3">
                            <strong>چند رسانه‌ای تورنومنت</strong>
                        </div>
                        <div class="row g-3">
                            <div class="col-6 col-md-4">
                                <div class="tournoment-image-and-video__inner-gallery">
                                    <a href="1w1.jpg" class="glightbox">
                                        <img src="1w1.jpg" alt="Media item">
                                        <div class="tournoment-image-and-video__gallery-zoom">
                                            <i class="fa-solid fa-magnifying-glass-plus"></i>
                                            <em>تمام صفحه</em>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="tournoment-image-and-video__inner-gallery">
                                    <a href="12.jpg" class="glightbox">
                                        <img src="12.jpg" alt="Media item">
                                        <div class="tournoment-image-and-video__gallery-zoom">
                                            <i class="fa-solid fa-magnifying-glass-plus"></i>
                                            <em>تمام صفحه</em>
                                        </div>
                                    </a>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="tournoment-image-and-video__inner-gallery">
                                    <a href="ee.jpg" class="glightbox">
                                        <img src="ee.jpg" alt="Media item">
                                        <div class="tournoment-image-and-video__gallery-zoom">
                                            <i class="fa-solid fa-magnifying-glass-plus"></i>
                                            <em>تمام صفحه</em>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <!-- ================= TOURNAMENT WRAPPER END ================= -->


    <!-- ================= RECOMMENDED TOURNAMENTS SECTION ================= -->
    <section class="recommended-section">
        <h2 class="recommended-section-title">
            <span class="badge bg-danger rounded-circle p-1 d-inline-flex"><i class="fa-solid fa-gamepad" style="font-size: 13px;"></i></span>
            مسابقات پیشنهادی دیگر
        </h2>
        <div class="row g-3">
            <!-- Recommended 1 -->
            <div class="col-sm-6 col-md-3">
                <div class="recommended-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <img src="Frame 2147235677.jpg" alt="Recommended Thumbnail">
                        <div class="recommended-body">
                            <h3 class="recommended-name">مسابقه دوستانه PUBG</h3>
                            <div class="recommended-meta">
                                <span><i class="fa-solid fa-heart text-danger me-1"></i> ۱۲</span>
                                <span class="badge bg-secondary">اردبیل</span>
                            </div>
                        </div>
                    </div>
                    <button class="recommended-footer-btn">ثبت نام</button>
                </div>
            </div>
            <!-- Recommended 2 -->
            <div class="col-sm-6 col-md-3">
                <div class="recommended-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <img src="12.jpg" alt="Recommended Thumbnail">
                        <div class="recommended-body">
                            <h3 class="recommended-name">مسابقه آنلاین کانتر</h3>
                            <div class="recommended-meta">
                                <span><i class="fa-solid fa-heart text-danger me-1"></i> ۴۲</span>
                                <span class="badge bg-success">آنلاین</span>
                            </div>
                        </div>
                    </div>
                    <button class="recommended-footer-btn">ثبت نام</button>
                </div>
            </div>
            <!-- Recommended 3 -->
            <div class="col-sm-6 col-md-3">
                <div class="recommended-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <img src="ee.jpg" alt="Recommended Thumbnail">
                        <div class="recommended-body">
                            <h3 class="recommended-name">تورنومنت فصلی LoL</h3>
                            <div class="recommended-meta">
                                <span><i class="fa-solid fa-heart text-danger me-1"></i> ۱۵</span>
                                <span class="badge bg-secondary">تهران</span>
                            </div>
                        </div>
                    </div>
                    <button class="recommended-footer-btn">ثبت نام</button>
                </div>
            </div>
            <!-- Recommended 4 -->
            <div class="col-sm-6 col-md-3">
                <div class="recommended-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <img src="qdq.jpg" alt="Recommended Thumbnail">
                        <div class="recommended-body">
                            <h3 class="recommended-name">لیگ حرفه ای Fortnite</h3>
                            <div class="recommended-meta">
                                <span><i class="fa-solid fa-heart text-danger me-1"></i> ۳۱</span>
                                <span class="badge bg-success">آنلاین</span>
                            </div>
                        </div>
                    </div>
                    <button class="recommended-footer-btn">ثبت نام</button>
                </div>
            </div>
        </div>
    </section>

</main>


<!-- ================= EMBED SHARE POPUP ================= -->
<div id="embed" class="overlay">
    <div class="popup">
        <div class="box-div__header">
            <h2>کد اشتراک گذاری براکت مسابقه</h2>
            <i class="icon-close fa-solid fa-xmark"></i>
        </div>
        <div class="box-div__form">
            <label>
                کد iframe جهت قرار دادن در وبسایت شما
                <textarea class="embed-code" onclick="this.focus();this.select()" readonly><iframe width="998" height="720" title="مسابقات جهانی FC26" src="https://tournaments.example.com/iframe/fc26"></iframe></textarea>
            </label>
        </div>
    </div>
</div>


<!-- ================= REGISTRATION TICKETS POPUP ================= -->
<div id="register" class="overlay">
    <div class="popup">
        <form onsubmit="return false;">
            <div class="box-div__header">
                <h2>خرید بلیط و شرکت در مسابقه</h2>
                <i class="icon-close fa-solid fa-xmark"></i>
            </div>
            <div class="box-div__alert-text">
                <em>
                    <i class="icon-alert fa-solid fa-triangle-exclamation"></i>
                    بعد از تکمیل خرید بلافاصله به شرکت کنندگان اضافه خواهید شد
                </em>
            </div>

            <div class="box-div__number select-chance">
                <button class="btn-input" type="button"><i class="fa-solid fa-plus"></i></button>
                <span>
                        <input id="ticket-count" type="text" name="retries" value="1" readonly>
                        سهم
                    </span>
                <button class="btn-input-non" type="button"><i class="fa-solid fa-minus"></i></button>
            </div>

            <div class="box-div__footer single-condition">
                <div class="box-div__final-amount">
                        <span class="final-amountnumber">
                            مبلغ نهایی
                            <ins id="final-price">۵۰,۰۰۰</ins>
                            <em>تومان</em>
                        </span>

                    <input class="off-coupon mb-2" name="displayName" placeholder="نام نمایشی شما در بازی" required>
                    <input class="off-coupon mb-2" name="coupon" placeholder="کد تخفیف دارید؟ وارد کنید">

                    <button type="submit" id="submit-ticket-btn">شرکت در مسابقه و پرداخت</button>
                </div>
            </div>
        </form>
    </div>
</div>


<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<!-- GLightbox JS -->
<script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
<!-- html2canvas for Screenshot implementation -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script>
    $(document).ready(function () {

        // Tab Switching Logic exactly mirroring data-tab -> data-tabc triggers
        $('.tab-title-berakrt').on('click', function () {
            var targetTab = $(this).attr('data-tab');

            // Toggle active menu indicators
            $('.tab-title-berakrt').removeClass('active');
            $(this).addClass('active');

            // Toggle visibility matching container data-tabc
            $('.tab-content > div').removeClass('active');
            $('.tab-content > div[data-tabc="' + targetTab + '"]').addClass('active');
        });

        // Dialog overlay handling (Share Modal & Register Modal)
        $('.popup-button, [data-show]').on('click', function (e) {
            e.preventDefault();
            var targetModalId = $(this).attr('data-show') || $(this).attr('data-bs-target') || '#register';
            $(targetModalId).addClass('active');
        });

        $('.icon-close, .overlay').on('click', function (e) {
            if (e.target === this || $(e.target).hasClass('icon-close')) {
                $('.overlay').removeClass('active');
            }
        });

        // Prevent closing when clicking inside the popup body
        $('.popup').on('click', function (e) {
            e.stopPropagation();
        });

        // Dark and Light Mode Handler
        const themeToggleBtn = document.getElementById('theme-toggle');
        const lightIcon = document.getElementById('light-icon');
        const darkIcon = document.getElementById('dark-icon');
        const body = document.body;

        function applyTheme(theme) {
            body.setAttribute('data-bs-theme', theme);
            localStorage.setItem('competition_theme', theme);

            if (theme === 'dark') {
                darkIcon.classList.add('d-none');
                lightIcon.classList.remove('d-none');
            } else {
                lightIcon.classList.add('d-none');
                darkIcon.classList.remove('d-none');
            }
        }

        const currentSavedTheme = localStorage.getItem('competition_theme') || 'dark';
        applyTheme(currentSavedTheme);

        themeToggleBtn.addEventListener('click', () => {
            const activeTheme = body.getAttribute('data-bs-theme');
            applyTheme(activeTheme === 'dark' ? 'light' : 'dark');
        });

        // Quick Counter ticket price logic
        const ticketPricePerUnit = 50000;
        $('.btn-input').on('click', function() {
            let countVal = parseInt($('#ticket-count').val());
            countVal++;
            $('#ticket-count').val(countVal);
            updateTotalPrice(countVal);
        });

        $('.btn-input-non').on('click', function() {
            let countVal = parseInt($('#ticket-count').val());
            if (countVal > 1) {
                countVal--;
                $('#ticket-count').val(countVal);
                updateTotalPrice(countVal);
            }
        });

        function updateTotalPrice(count) {
            let formattedPrice = (count * ticketPricePerUnit).toLocaleString('fa-IR');
            $('#final-price').text(formattedPrice);
        }

        // GLightbox Instance
        const lightbox = GLightbox({
            selector: '.glightbox'
        });

        // Left Utility functions implementation mockups
        window.takeScreenshot = function() {
            html2canvas(document.body).then(canvas => {
                const link = document.createElement('a');
                link.download = 'screenshot_bracket.png';
                link.href = canvas.toDataURL();
                link.click();
            });
        };

        window.printBracket = function() {
            window.print();
        };

        window.openFullscreen = function() {
            let elem = document.documentElement;
            if (!document.fullscreenElement) {
                elem.requestFullscreen().catch(err => {
                    alert(`Error attempting to enable fullscreen: ${err.message}`);
                });
            } else {
                document.exitFullscreen();
            }
        };
    });
</script>
@endsection