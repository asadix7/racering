@extends('frontend.layouts.master')
@php
    /** @var \App\Models\Competition\Competition  $competition */
@endphp
@section('title',$competition->title)
@section('head')
    <link rel="stylesheet" href="{{ asset('assets/css/leaflet.css') }}" />
    <style>
        @media (max-width: 768px) {
            .tournament__sponser-content ul li {
                flex: 0 50%;

            }

            /*.tournament__top-header-left ul li {*/
            /*flex: 0.5 10%;*/
            /*}*/
        }
        .hero-tournament-section {
            position: relative;
            min-height: 585px;
            margin-top: 0;
            background-position: center center;
            background-size: cover;
            background-repeat: no-repeat;
            display: flex;
            align-items: center;
            direction: rtl;
            font-family: "Yekan Bakh FaNum VF", YekanBakh, Tahoma, sans-serif;
        }

        /* Guests have no sidebar or panel-body: keep the hero below the fixed
           header and give them the same full width with a 40px gutter. */
        @media (min-width: 769px) {
            .hero-tournament-section.guest-hero {
                margin-top: 100px;
            }

            .hero-tournament-section.guest-hero .hero-content-wrapper,
            .hero-tournament-section.guest-hero ~ .tournament-content-wrapper {
                width: 100%;
                max-width: 100%;
                padding-left: 40px;
                padding-right: 40px;
            }
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            background:
                linear-gradient(270deg, rgba(10, 11, 13, 0) 66.346%, #0a0b0d 100%),
                linear-gradient(180deg, rgba(10, 11, 13, 0) 56.89%, #0a0b0d 100%),
                linear-gradient(245.639deg, #0a0b0d 15.927%, rgba(10, 11, 13, 0.8) 32.389%, rgba(10, 11, 13, 0.5) 43.743%, rgba(10, 11, 13, 0) 55.285%);
            z-index: 1;
        }

        .hero-content-wrapper {
            z-index: 2;
        }

        /* Inside .panel-body these must track its width instead of Bootstrap's
           own container breakpoints, so the side margin stays the same 40px
           gutter used by the rest of the page at every viewport width. */
        .tournament-dashboard-layout .panel-body > .hero-tournament-section .hero-content-wrapper,
        .tournament-dashboard-layout .panel-body > .tournament-content-wrapper {
            width: 100%;
            max-width: 100%;
            padding-left: 40px;
            padding-right: 40px;
        }

        /* The tournament layout is full-bleed beside the dashboard sidebar. */
        .tournament-dashboard-layout.container {
            width: 100%;
            max-width: none;
            padding-right: 0;
            padding-left: 0;
        }

        /* .panel-main's own side padding (panel.scss) would double up with the
           40px/16px gutter this page already applies internally above, leaving
           a stray margin around the hero image instead of a flush edge. */
        .tournament-dashboard-layout .panel-main {
            padding-left: 0;
            padding-right: 0;
        }

        @media (min-width: 992px) {
            .tournament-dashboard-layout.container {
                padding-right: 40px;
            }
        }

        .tournament-dashboard-layout .panel-body {
            min-width: 0;
            margin-right: 0;
            margin-left: 0;
            padding-top: 5rem;

        }

        /* Status badge + online/location tag column (was an inline style) */
        .hero-status-row {
            flex-direction: column;
            align-items: flex-start;
            gap: 2rem;
        }

        /* Mobile-only breadcrumb bar above the hero image */
        .mobile-hero-topbar {
            padding: 73px 16px 0;
            direction: rtl;
        }
        .mobile-hero-topbar .back-tournament-link {
            gap: 12px;
            height: 32px;
            width: 100%;
            justify-content: flex-start;
        }
        .mobile-hero-topbar .back-tournament-link span {
            font-size: 14px;
            line-height: 20px;
        }
        .mobile-hero-topbar .back-tournament-link i {
            font-size: 16px;
            width: 24px;
            text-align: center;
            flex-shrink: 0;
        }

        .back-tournament-link {
            font-size: 14px;
            font-weight: 325;
            color: #f7f7f7;
            transition: color 0.15s ease;
        }
        .back-tournament-link:hover {
            color: #fff;
        }
        .back-tournament-link i {
            font-size: 13px;
        }

        .hero-tournament-title {
            font-family: YekanBakh, "Yekan Bakh FaNum VF", Tahoma, sans-serif;
            font-size: 52px;
            line-height: 64px;
            font-weight: 725;
            letter-spacing: -0.96px;
            background: linear-gradient(180deg, #ffffff 0%, #858585 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0;
        }

        .tournament-follow-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 32px;
            padding: 0 12px 0 8px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            background: rgba(255, 255, 255, 0.05);
            color: #f7f7f7;
            font-size: 12px;
            font-weight: 450;
            line-height: 18px;
            cursor: pointer;
            transition: all 0.2s ease;
            -webkit-text-fill-color: initial;
            white-space: nowrap;
        }
        .tournament-follow-btn:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
        }
        .tournament-follow-btn.active {
            border-color: rgba(241, 0, 57, 0.5);
            background: rgba(241, 0, 57, 0.15);
            color: #f10039;
        }

        .tournament-followers-count {
            color: #aaa;
            font-size: 12px;
            white-space: nowrap;
        }
        body.light-mode .tournament-followers-count {
            color: #666;
        }

        .hero-content-grid {
            display: grid;
            grid-template-columns: 1fr auto auto;
            grid-template-areas:
                "header prize actionbar"
                "footer prize actionbar";
            align-items: center;
            column-gap: 24px;
            row-gap: 20px;
            margin: 28px 0 36px 0;
        }

        .hero-info-header {
            grid-area: header;
        }

        .hero-info-footer {
            grid-area: footer;
        }

        .prize-card-glass {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.1);
            grid-area: prize;
            width: 298px;
            height: 240px;
            background: rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            border-radius: 37px;
            border: none;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.2);
            padding: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            position: relative;
        }

        .prize-label-title {
            font-size: 36px;
            font-weight: 600;
            line-height: 44px;
            letter-spacing: -0.72px;
            background: linear-gradient(180deg, #ffffff 0%, #858585 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 2px;
        }

        .prize-amount-wrapper {
            display: flex;
            align-items: baseline;
            justify-content: center;
            gap: 8px;
            direction: rtl;
        }

        .prize-number {
            font-size: 48px;
            line-height: 60px;
            font-weight: 600;
            letter-spacing: -0.96px;
            background: linear-gradient(180deg, #e2ef70 0%, #b9cd07 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-family: var(--font-family-yekan, "Yekan Bakh FaNum VF", Tahoma, sans-serif);
        }

        .prize-currency {
            font-size: 16px;
            font-weight: 325;
            line-height: 24px;
            color: #858585;
            font-family: var(--font-family-yekan, "Yekan Bakh FaNum VF", Tahoma, sans-serif);
        }

        .avatar-stack {
            direction: ltr;
            min-width: 81px;
            height: 23px;
            padding-left: 3px;
        }

        .avatar-item {
            width: 21.06px;
            height: 21.06px;
            flex: 0 0 21.06px;
            border-radius: 50%;
            border: 1.4px solid #181d27;
            object-fit: cover;
            box-sizing: border-box;
        }

        .avatar-item + .avatar-item {
            margin-left: -10.06px;
        }

        .floating-action-bar {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.1);
            grid-area: actionbar;
            width: 73px;
            min-height: 240px;
            padding: 14px 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
            background: rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            border: none;
            border-radius: 100px;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.2);
        }

        .social-link-btn {
            width: 28px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(241, 0, 57, 0.15);
            color: #fc819e;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .social-link-btn:hover {
            background: rgba(241, 0, 57, 0.28);
            color: #ff99b4;
        }

        .social-links {
            direction: ltr;
        }

        .hero-participants {
            direction: ltr;
            gap: 4px !important;
            width: fit-content;
            color: inherit;
            text-decoration: none;
            cursor: pointer;
        }

        .hero-participants:hover,
        .hero-participants:focus {
            color: inherit;
            text-decoration: none;
        }

        .hero-participants .fs-7 {
            margin: 0 !important;
            font-size: 11px;
            line-height: 14px;
        }

        .action-btn {
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            border-radius: 50%;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .action-btn:hover {
            opacity: 0.75;
            color: #cef535;
        }

        .action-btn img {
            display: block;
            flex: 0 0 auto;
        }

        .action-icon--light {
            display: none !important;
        }

        .action-btn--danger {
            color: rgba(255, 100, 100, 0.85);
        }

        .action-btn--danger:hover {
            background: rgba(241, 0, 57, 0.15);
            color: #f10039;
        }

        .date-badge-box {
            display: inline-flex;
            align-items: center;
            gap: 6.794px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.12), 0 4px 16px rgba(0, 0, 0, 0.08);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            border-radius: 100px;
            padding: 4px 9.058px;
            color: #ffffff;
            font-size: 14px;
            font-weight: 325;
            line-height: 20px;
        }
        .date-badge-icon {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }

        .creator-avatar a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #fff;
            text-decoration: none;
            font-size: 12px;
            font-weight: 450;
            line-height: 19px;
        }

        .creator-avatar img {
            width: 28px;
            height: 28px;
            border: 0 !important;
            object-fit: cover;
        }

        .btn-rules-tag {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 32px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: transparent;
            color: #f7f7f7;
            font-size: 12px;
            font-weight: 450;
            text-decoration: none;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .btn-rules-tag:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            text-decoration: none;
        }

        .online-tag {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 4px;
            padding: 0 8px;
            height: 32px;
            border-radius: 8px;
            background: rgba(148, 151, 156, 0.1);
            backdrop-filter: blur(4px);
        }
        .online-tag-text {
            font-size: 10px;
            font-weight: 800;
            line-height: 18px;
            color: #00b442;
            white-space: nowrap;
        }
        .online-tag-icon {
            flex-shrink: 0;
            width: 12px;
            height: 12px;
        }

        .grid-stats-bar {
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            border-radius: 20px;
            padding: 0;
            background: transparent;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
            direction: rtl;
        }
        .trn-stat-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            text-align: center;
            padding: 8.75px 0;
            border-radius: 13.125px;
            flex: 1 1 0;
            min-width: 0;
        }
        .trn-stat-item--pad {
            padding: 8.75px 0;
        }
        .trn-stat-val {
            font-size: 14px;
            font-weight: 700;
            line-height: 20px;
            color: #f7f7f7;
            display: block;
            max-width: 100%;
            white-space: normal;
            overflow-wrap: anywhere;
        }
        .trn-stat-lbl {
            font-size: 11px;
            font-weight: 450;
            line-height: 14px;
            color: #94969c;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
        }

        .fs-7 {
            font-size: 0.825rem;
        }

        .competition-status-badge {
            display: inline-flex;
            align-items: center;
            /* left padding = text side, right padding = space for icon */
            padding: 8px 54px 8px 20px;
            border-radius: 200px;
            position: relative;
            font-size: 16px;
            font-weight: 700;
            line-height: 24px;
            color: #fff;
            white-space: nowrap;
        }

        /* Icon sits on the RIGHT, slightly overflowing top & bottom */
        .competition-status-badge .status-icon {
            position: absolute;
            right: -30px;
            top: 50%;
            transform: translateY(-50%);
            width: 74px;
            height: 67px;
            pointer-events: none;
            flex-shrink: 0;
        }

        .competition-status-badge .status-icon img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        /* Gradients go left→right (transparent → color, toward the icon) */
        .status-badge--signing-up {
            background: linear-gradient(to right, rgba(0,0,0,0), rgba(75,108,210,0.55));
            /*border: 1px solid rgba(75,108,210,0.4);*/
            width: 300px;
        }

        .status-badge--full {
            background: linear-gradient(to right, rgba(0,0,0,0), rgba(71,185,61,0.45));
            /*border: 1px solid rgba(71,185,61,0.4);*/
            width: 300px;
        }

        .status-badge--deadline-passed {
            background: linear-gradient(to right, rgba(0,0,0,0), rgba(65,32,248,0.45));
            /*border: 1px solid rgba(65,32,248,0.4);*/
            width: 300px;
        }

        .status-badge--break {
            background: linear-gradient(to right, rgba(0,0,0,0), rgba(234,249,67,0.55));
            /*border: 1px solid rgba(234,249,67,0.4);*/
            width: 300px;
        }

        .status-badge--in-progress {
            background: linear-gradient(to right, rgba(0,0,0,0), rgba(38,53,76,0.85));
            /*border: 1px solid rgba(100,140,200,0.3);*/
            width: 300px;
        }

        .status-badge--finished {
            background: linear-gradient(to right, rgba(0,0,0,0), rgba(200,160,40,0.5));
            /*border: 1px solid rgba(200,160,40,0.4);*/
            width: 300px;
        }

        .status-badge--cancelled {
            background: linear-gradient(to right, rgba(0,0,0,0), rgba(241,0,57,0.45));
            /*border: 1px solid rgba(241,0,57,0.4);*/
            width: 300px;
        }

        body.light-mode .competition-status-badge {
            color: #181d27;
        }

        .similar-competitions-tournoment {
            margin-top: 32px;
        }

        .similar-competitions-tournoment__header {
            align-items: center;
            color: #fff;
            display: flex;
            margin-bottom: 16px;
        }

        .similar-competitions-tournoment__header span {
            color: #fff;
            font-size: 16px;
            font-weight: 450;
            line-height: 24px;
        }

        body.light-mode .similar-competitions-tournoment__header span {
            color: #181d27;
        }

        body.light-mode .hero-tournament-section {
            color: #181d27;
        }

        body.light-mode .hero-overlay {
            background:
                linear-gradient(270deg, rgba(255, 255, 255, 0) 66.346%, #ffffff 100%),
                linear-gradient(180deg, rgba(255, 255, 255, 0) 56.89%, #ffffff 100%),
                linear-gradient(245.639deg, #ffffff 15.927%, rgba(255, 255, 255, 0.8) 32.389%, rgba(255, 255, 255, 0.5) 43.743%, rgba(255, 255, 255, 0) 55.285%);
        }

        body.light-mode .hero-content-wrapper {
            color: #181d27;
        }

        body.light-mode .back-tournament-link {
            color: #181d27 !important;
        }
        body.light-mode .back-tournament-link:hover {
            color: #000000 !important;
        }

        body.light-mode .social-link-btn {
            background: #e9e9eb;
            color: #535861;
        }

        body.light-mode .social-link-btn:hover {
            background: #dcdde0;
            color: #181d27;
        }

        body.light-mode .hero-tournament-title {
            background: linear-gradient(180deg, rgba(95, 95, 95, 0.9) 0%, #323232 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        body.light-mode .tournament-follow-btn {
            border-color: rgba(0, 0, 0, 0.12);
            background: rgba(0, 0, 0, 0.04);
            color: #181d27;
        }

        body.light-mode .tournament-follow-btn:hover {
            background: rgba(0, 0, 0, 0.08);
        }

        body.light-mode .tournament-follow-btn.active {
            border-color: rgba(241, 0, 57, 0.4);
            background: rgba(241, 0, 57, 0.08);
            color: #f10039;
        }

        body.light-mode .creator-avatar a,
        body.light-mode .creator-avatar {
            color: #181d27 !important;
        }

        body.light-mode .creator-avatar img {
            border-color: rgba(168, 85, 247, 0.25) !important;
            box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.08);
        }

        body.light-mode .date-badge-box {
            background: rgba(255, 255, 255, 0.48) !important;
            border-color: rgba(255, 255, 255, 0.78) !important;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9), 0 4px 16px rgba(16, 24, 40, 0.08);
            color: #414651 !important;
        }

        body.light-mode .btn-rules-tag {
            border-color: rgba(0, 0, 0, 0.15);
            color: #181d27;
        }
        body.light-mode .btn-rules-tag:hover {
            background: rgba(0, 0, 0, 0.05);
            color: #000;
        }

        body.light-mode .hero-content-wrapper .avatar-item {
            border-color: #ffffff;
            box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.04);
        }

        body.light-mode .prize-card-glass {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            border-radius: 37px;
            border: none;
            box-shadow: 0 12px 28px rgba(16, 24, 40, 0.08);
        }

        body.light-mode .prize-label-title {
            background: linear-gradient(180deg, #414651 0%, #181d27 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        body.light-mode .prize-number {
            background: linear-gradient(180deg, #000000 0%, #e5990b 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        body.light-mode .prize-currency {
            color: #414651;
        }

        body.light-mode .floating-action-bar {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            border: none;
            box-shadow: 0 12px 28px rgba(16, 24, 40, 0.08);
        }

        body.light-mode .action-btn {
            color: #000000;
        }

        body.light-mode .action-icon--dark {
            display: none !important;
        }

        body.light-mode .action-icon--light {
            display: block !important;
        }

        body.light-mode .action-btn:hover {
            background: rgba(0, 0, 0, 0.06);
            color: #f10039;
        }

        body.light-mode .action-btn--danger {
            color: #b42318;
        }

        body.light-mode .action-btn--danger:hover {
            background: rgba(241, 0, 57, 0.1);
            color: #f10039;
        }

        body.light-mode .grid-stats-bar {
            background: rgba(245, 245, 245, 0.2);
        }

        body.light-mode .trn-stat-val {
            color: #181d27 !important;
        }

        body.light-mode .trn-stat-lbl {
            color: #535862 !important;
        }

        /* ===== Responsive Breakpoints (Desktop vs Mobile Node 396:60732) ===== */
        @media (max-width: 991px) {
            .hero-tournament-section {
                min-height: auto;
                padding: 36px 0;
            }

            .hero-tournament-title {
                font-size: 36px;
                line-height: 46px;
                font-weight: 725;
            }

            .grid-stats-bar {
                width: 100% !important;
            }

            .competition-card__title {
                font-size: 15px;
            }
        }

        /* =====================================================================
           MOBILE HERO — Figma Mobile/Home/login › hero
           dark: node 390:50964 · light: node 391:13804 · frame 390 x 531
           ===================================================================== */
        @media (max-width: 768px) {
            /* Logged-in layout: .panel-body's desktop 5rem top padding stacked on top of
               .mobile-hero-topbar's own offset, leaving empty space above the breadcrumb. */
            .tournament-dashboard-layout .panel-body {
                padding-top: 0;
            }

            /* --- Section shell: 531px tall, 16px padding all round --- */
            .hero-tournament-section {
                margin-top: 0;
                padding: 16px 0;
                min-height: 531px;
                height: auto;
                align-items: stretch;
                overflow: visible;
            }

            .hero-tournament-section.guest-hero {
                margin-top: 0;
            }

            .hero-content-wrapper {
                padding-top: 0 !important;
                padding-bottom: 0 !important;
                padding-left: 16px;
                padding-right: 16px;
                display: flex;
                flex-direction: column;
            }

            /* The stats bar sits below the hero image in Figma; since it lives
               inside the section here, the fade is anchored to the bottom so the
               last 151px (stats bar + its gap) are solid page colour.
               Figma stops: transparent -> solid over the last 43.11% of 531px. */
            .hero-overlay {
                background:
                    linear-gradient(to top, #0a0b0d 151px, rgba(10, 11, 13, 0) 380px),
                    linear-gradient(226.12deg, rgba(10, 11, 13, 0.8) 21.652%, rgba(10, 11, 13, 0.64) 34.916%, rgba(10, 11, 13, 0.4) 44.063%, rgba(10, 11, 13, 0) 53.363%);
            }

            body.light-mode .hero-overlay {
                background:
                    linear-gradient(to top, #ffffff 151px, rgba(255, 255, 255, 0) 323px),
                    linear-gradient(200.21deg, #ffffff 22.099%, rgba(255, 255, 255, 0.75) 28.291%, rgba(255, 255, 255, 0) 33.399%);
            }

            /* Breadcrumb + social row live outside the hero image on mobile */
            .hero-top-row {
                display: none !important;
            }

            /* --- Grid: [rail | info] · slack · [prize] · [CTAs] ---
               RTL: the first column is the rightmost one. Unlike desktop, the
               mobile design puts the action rail on the RIGHT (Figma 390:50965). */
            .hero-content-grid {
                grid-template-columns: 34px 1fr;
                grid-template-areas:
                    "actionbar header"
                    "prize     prize"
                    "footer    footer";
                grid-template-rows: auto 1fr auto;
                column-gap: 8px;
                row-gap: 16px;
                margin: 0;
                min-height: 499px;
                height: auto;
                align-items: start;
                justify-items: center;
            }

            /* --- Info column (Figma 390:50966): col, gap 8, right aligned --- */
            /* Figma "items-end" on an LTR frame == the right edge, which is
               flex-START in this RTL context. */
            .hero-info-header {
                justify-self: stretch;
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                gap: 14px;
                min-width: 0;
            }

            .hero-info-header > * {
                margin-bottom: 0 !important;
            }

            /* Status badge and creator row are not part of the mobile design */
            .competition-status-badge,
            .creator-avatar {
                display: none !important;
            }

            .hero-status-row {
                flex-direction: row;
                justify-content: flex-start;
                align-items: center;
                gap: 0;
                width: 100%;
                min-width: 0;
            }

            /* Figma 390:50967 puts the wifi glyph after the label, not before */
            .online-tag {
                height: auto;
                padding: 0 8px;
                gap: 4px;
                border-radius: 8px;
                flex-direction: row-reverse;
            }

            .inperson-location-tag {
                padding: 2px 8px;
                gap: 4px;
                border-radius: 8px;
                min-width: 0;
                max-width: 100%;
            }
            .inperson-location-text {
                max-width: 190px;
                min-width: 0;
            }

            /* Title row (Figma 390:50972): title flex-1 right, follow button left */
            .hero-title-row {
                width: 100%;
                gap: 0 !important;
                align-items: flex-start !important;
                flex-wrap: nowrap !important;
            }

            .hero-tournament-title {
                flex: 1 1 0;
                min-width: 0;
                max-width: 100%;
                text-align: right;
                font-size: 24px;
                line-height: 34px;
                font-weight: 725;
                white-space: normal;
                overflow-wrap: anywhere;
                word-break: normal;
                background: linear-gradient(to right, #ffffff 0%, #868686 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
            }

            body.light-mode .hero-tournament-title {
                background: linear-gradient(to right, rgba(98, 98, 98, 0.75) 0%, #2b2b2b 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
            }

            .tournament-follow-btn {
                gap: 4px;
                background: transparent;
                border: none;
                flex-shrink: 0;
            }
            .tournament-follow-btn:hover {
                background: transparent;
            }
            .tournament-follow-btn i {
                font-size: 16px;
            }
            body.light-mode .tournament-follow-btn {
                background: transparent;
                border: none;
            }

            /* Date badge: glass chip in both themes. */
            .date-badge-box {
                background: rgba(255, 255, 255, 0.06) !important;
                border: 1px solid rgba(255, 255, 255, 0.2) !important;
                backdrop-filter: blur(4px) !important;
                -webkit-backdrop-filter: blur(4px) !important;
                border-radius: 100px;
                min-height: 38px;
                padding: 7px 13px;
                gap: 8px;
                font-size: 14px;
                line-height: 22px;
            }

            .date-badge-icon {
                width: 19px;
                height: 19px;
            }

            body.light-mode .date-badge-box {
                background: rgba(255, 255, 255, 0.48) !important;
                border-color: rgba(255, 255, 255, 0.78) !important;
            }

            .hero-participants.d-md-none {
                margin-top: 0 !important;
                gap: 7px !important;
            }

            .hero-participants.d-md-none .fs-7 {
                font-size: 14px;
                line-height: 20px;
            }

            /* Keep the participant stack clearly visible on the photo. */
            .hero-participants.d-md-none .avatar-stack {
                height: 36px;
                min-width: 124px;
            }

            .hero-participants.d-md-none .avatar-item {
                width: 34px;
                height: 34px;
                flex: 0 0 34px;
                border-width: 2px;
            }

            .hero-participants.d-md-none .avatar-item + .avatar-item {
                margin-left: -16px;
            }

            /* --- Action rail (Figma 390:50989): 34px pill, stretches to column --- */
            .floating-action-bar {
                grid-area: actionbar;
                align-self: stretch;
                width: 34px;
                height: auto;
                padding: 12px 8px;
                gap: 0;
                flex-direction: column;
                align-items: center;
                justify-content: space-between;
                border-radius: 100px;
                flex-shrink: 0;
                display: flex;
            }

            .action-btn {
                width: 17.895px;
                height: 17.895px;
            }
            .action-btn img {
                width: 100%;
                height: 100%;
                object-fit: contain;
            }

            /* Larger prize pill: readable at real mobile scale. */
            .prize-card-glass {
                align-self: end;
                margin-bottom: 12px;
                width: 240px;
                height: 64px;
                min-height: 64px;
                padding: 0 26px;
                border-radius: 37px;
                flex-direction: row;
                align-items: center;
                justify-content: center;
                gap: 10px;
                position: relative;
                overflow: visible;
            }

            .prize-badge-icon {
                position: absolute;
                left: 202px;
                top: 50%;
                transform: translateY(-50%);
                width: 62px;
                height: 72px;
                margin: 0 !important;
                filter: drop-shadow(0 5.767px 6.689px rgba(0, 0, 0, 0.25));
            }

            .prize-badge-icon img {
                width: 62px !important;
                height: 72px !important;
                object-fit: contain;
            }

            .prize-label-title {
                display: none !important;
            }

            /* The wrapper is rtl, so flex-end keeps the amount away from the trophy. */
            .prize-amount-wrapper {
                width: 170px;
                flex-direction: row;
                align-items: center;
                justify-content: flex-end;
                gap: 8px;
            }

            .prize-number {
                font-size: 27px;
                line-height: 38px;
                font-weight: 700;
                letter-spacing: 0;
                background: linear-gradient(to right, #e3f071 0%, #b9cd07 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
            }

            body.light-mode .prize-number {
                font-size: 27px;
                line-height: 38px;
                background: none;
                -webkit-text-fill-color: #e3f071;
                color: #e3f071;
            }

            .prize-currency,
            body.light-mode .prize-currency {
                flex: 0 0 18px;
                width: 18px;
                height: 34px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 13px;
                line-height: 17px;
                color: #ffffff;
            }

            .prize-currency > span {
                display: inline-block;
                transform: rotate(-90deg);
                white-space: nowrap;
            }

            /* --- CTA row: centred with enough separation for touch targets --- */
            .hero-info-footer {
                justify-self: center;
                max-width: 100%;
            }

            .hero-cta-row {
                justify-content: center !important;
                gap: 16px !important;
                margin-bottom: 0 !important;
            }

            /* Larger mobile touch target and label. */
            .btn-join-competition {
                min-width: 142px;
                height: 54px;
                padding: 12px 24px 12px 28px;
                font-size: 17px;
            }

            .btn-join-competition img {
                width: 22px;
                height: 22px;
            }

            .btn-rules-tag {
                border: none;
                height: 44px;
                padding: 0 16px;
                font-size: 15px;
            }

            /* --- Stats bar (Figma 390:51003): 3 x 2, gap 16, no chrome --- */
            .grid-stats-bar {
                width: 100% !important;
                display: grid !important;
                grid-template-columns: repeat(3, 1fr);
                gap: 16px;
                padding: 0;
                border-radius: 0;
                background: transparent !important;
                margin-top: 16px;
            }

            .grid-stats-bar .trn-stat-item {
                text-align: center;
                padding: 8.75px 0 !important;
                border: none !important;
                gap: 8px;
            }

            /* Figma puts زمان شروع / ورودی / سطح تورنومنت on the first row */
            .grid-stats-bar .trn-stat-item:nth-child(1) { order: 4; }
            .grid-stats-bar .trn-stat-item:nth-child(2) { order: 5; }
            .grid-stats-bar .trn-stat-item:nth-child(3) { order: 6; }
            .grid-stats-bar .trn-stat-item:nth-child(4) { order: 7; }
            .grid-stats-bar .trn-stat-item:nth-child(5) { order: 1; }
            .grid-stats-bar .trn-stat-item:nth-child(6) { order: 2; }
            .grid-stats-bar .trn-stat-item:nth-child(7) { order: 3; }
        }

        /* ===== In-person location tag ===== */
        .inperson-location-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(148, 151, 156, 0.1);
            border-radius: 8px;
            padding: 6px 12px;
            direction: rtl;
        }

        .inperson-location-icon {
            color: #00b442;
            font-size: 13px;
            flex-shrink: 0;
        }

        .inperson-location-text {
            color: #00b442;
            font-size: 12px;
            font-weight: 800;
            line-height: 18px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 260px;
        }

        .inperson-map-btn {
            background: transparent;
            border: none;
            color: #181d27;
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            padding: 0 8px;
            cursor: pointer;
            white-space: nowrap;
            color: var(--text-primary, #fff);
        }

        body.light-mode .inperson-map-btn {
            color: #181d27;
        }

        /* ===== Map Modal ===== */
        .map-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 9100;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(10, 11, 13, 0.7);
            backdrop-filter: blur(8px);
            animation: joinOverlayIn 0.2s ease;
        }

        .map-modal-card {
            background: #13161c;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            width: 100%;
            max-width: 720px;
            overflow: hidden;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.5);
            animation: joinCardIn 0.25s ease;
            direction: rtl;
        }

        body.light-mode .map-modal-card {
            background: #fff;
            border-color: rgba(0, 0, 0, 0.08);
        }

        .map-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.07);
        }

        body.light-mode .map-modal-header {
            border-bottom-color: #e9eaeb;
        }

        .map-modal-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-color-primary);
        }

        .map-modal-close {
            width: 36px;
            height: 36px;
            border: none;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            color: var(--text-color-primary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        body.light-mode .map-modal-close {
            background: rgba(0, 0, 0, 0.06);
        }

        #mapContainer {
            width: 100%;
            height: 400px;
        }

        .tournament-dashboard-layout .profile-compact-card {
            margin-top: 5rem;
        }

        @media (max-width: 576px) {
            #mapContainer { height: 320px; }
        }
    </style>

@endsection
@section('content')
    @auth
        <div class="container container--1500 tournament-dashboard-layout">
            <div class="panel-main">
                @include('frontend.dashboard.layouts.sidebar')
                <div class="panel-body">
    @endauth

    {{-- Mobile-only breadcrumb bar: sits ABOVE the hero image (Figma Mobile Frame 391:13798) --}}
    <div class="mobile-hero-topbar d-md-none">
        <a href="{{ route('competitions') }}" class="back-tournament-link text-decoration-none d-inline-flex align-items-center">
            <i class="fas fa-arrow-right"></i>
            <span>{{ $competition->title }}</span>
        </a>
    </div>

    <div class="hero-tournament-section @guest guest-hero @endguest" style="background-image: url('{{ $competition->thumbnail('original') ?? '/assets/img/default-hero.jpg' }}');">
        <div class="hero-overlay"></div>
        <div class="container hero-content-wrapper position-relative text-white py-4">
            <div class="hero-top-row d-flex justify-content-between align-items-center mb-4">
                <a href="{{ route('competitions') }}" class="back-tournament-link text-decoration-none d-flex align-items-center gap-2 font-weight-bold">
                    <i class="fas fa-arrow-right"></i>
                    <span>{{ $competition->title }}</span>
                </a>

                <div class="d-flex gap-3 social-links">
                    <a href="https://twitter.com/intent/tweet?url={{ $competition->url() }}" class="social-link-btn" title="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link-btn" title="Discord"><i class="fab fa-discord"></i></a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ $competition->url() }}" class="social-link-btn" title="Facebook"><i class="fab fa-facebook"></i></a>
                    <a href="https://www.linkedin.com/shareArticle?mini=true&url={{ $competition->url() }}" class="social-link-btn" title="LinkedIn"><i class="fab fa-linkedin"></i></a>
                </div>
            </div>

            <div class="hero-content-grid">
                <!-- Header part: Status, Location, Title, Follow, Creator, Date -->
                <div class="hero-info-header">
                    <div class="hero-status-row d-flex flex-wrap mb-3">
                        @php
                            use App\Enums\CompetitionStatus;
                            $statusNum = $competition->status;
                        @endphp

                        @if($statusNum == CompetitionStatus::CANCELED)
                            <span class="competition-status-badge status-badge--cancelled">
                                لغو شده
                                <span class="status-icon"><img src="{{ asset('assets/img/competition-status/cancelled.svg') }}" alt=""></span>
                            </span>
                        @elseif($statusNum == CompetitionStatus::FINISHED)
                            <span class="competition-status-badge status-badge--finished">
                                پایان یافته
                                <span class="status-icon"><img src="{{ asset('assets/img/competition-status/finished.svg') }}" alt=""></span>
                            </span>
                        @elseif($competition->is_fake)
                            <span class="competition-status-badge status-badge--break">
                                غیررسمی
                            </span>
                        @elseif($statusNum == CompetitionStatus::IN_PROGRESS)
                            <span class="competition-status-badge status-badge--in-progress">
                                در حال برگزاری
                                <span class="status-icon"><img src="{{ asset('assets/img/competition-status/in-progress.svg') }}" alt=""></span>
                            </span>
                        @elseif($statusNum == CompetitionStatus::BREAK_TIME)
                            <span class="competition-status-badge status-badge--break">
                                زنگ تفریح
                                <span class="status-icon"><img src="{{ asset('assets/img/competition-status/break.svg') }}" alt=""></span>
                            </span>
                        @elseif($statusNum == CompetitionStatus::SIGNING_UP && $competition->registrationDeadlinePassed())
                            <span class="competition-status-badge status-badge--deadline-passed">
                                پایان مهلت ثبت‌نام
                                <span class="status-icon"><img src="{{ asset('assets/img/competition-status/deadline-passed.svg') }}" alt=""></span>
                            </span>
                        @elseif($statusNum == CompetitionStatus::SIGNING_UP && $competition->remainingCapacity() <= 0)
                            <span class="competition-status-badge status-badge--full">
                                ثبت‌نام تکمیل شده
                                <span class="status-icon"><img src="{{ asset('assets/img/competition-status/full.svg') }}" alt=""></span>
                            </span>
                        @elseif($statusNum == CompetitionStatus::SIGNING_UP)
                            <span class="competition-status-badge status-badge--signing-up">
                                در حال عضوگیری
                                <span class="status-icon"><img src="{{ asset('assets/img/competition-status/signing-up.svg') }}" alt=""></span>
                            </span>
                        @endif

                        @if($competition->is_online)
                            <span class="online-tag">
                                <span class="online-tag-text">آنلاین</span>
                                <img src="{{ asset('assets/img/icons/wifi.svg') }}" width="12" height="12" alt="" class="online-tag-icon">
                            </span>
                        @else
                            <div class="inperson-location-tag">
                                <i class="icon-map-mark inperson-location-icon"></i>
                                <span class="inperson-location-text">
                                    @php
                                        $locationParts = array_filter([
                                            $competition->province()?->name,
                                            $competition->city()?->name,
                                            $competition->address,
                                        ]);
                                    @endphp
                                    {{ implode(' ، ', $locationParts) ?: 'حضوری' }}
                                </span>
                                <button type="button" class="inperson-map-btn" onclick="openMapModal({{ $mapLat }}, {{ $mapLng }})">
                                    نمایش روی نقشه
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="hero-title-row d-flex align-items-center gap-3 mb-3 flex-wrap">
                        <h1 class="hero-tournament-title">{{ $competition->title }}</h1>
                        <div class="d-flex flex-column align-items-center">
                        <button class="tournament-follow-btn toggleFollowEvent {{ has_like($competition, 'active') ? 'active' : '' }}"
                                data-type="{{ $competition->getMorphClass() }}"
                                data-id="{{ $competition->id }}">
                            <i class="{{ has_like($competition, 'active') ? 'fas fa-heart text-danger' : 'far fa-heart' }}"></i>
                            <span>{{ has_like($competition, 'active') ? 'دنبال شده' : 'دنبال کردن' }}</span>
                        </button>
                        <span class="tournament-followers-count" aria-live="polite"
                              data-competition-followers-count="{{ $competition->likes->where('action', 'follow')->count() }}"
                              data-type="{{ $competition->getMorphClass() }}" data-id="{{ $competition->id }}">
                            {{ number_format($competition->likes->where('action', 'follow')->count()) }} دنبال‌کننده
                        </span>
                        </div>
                    </div>

                    <div class="creator-avatar mb-3">
                        <a href="{{ $creator->url() }}">
                            <img src="{{ $creator->avatar() }}" alt="{{ $creator->displayName() }}" class="rounded-circle" width="28" height="28" onerror="this.src='/assets/img/default.jpg'">
                            <span>{{ $creator->displayName() }}</span>
                        </a>
                    </div>

                    <div class="date-badge-box">
                        <svg class="date-badge-icon" viewBox="0 0 12 13.3333" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M0.666668 4.66667H11.3333M0.666668 4.66667V10.5335C0.666668 11.2802 0.666668 11.6534 0.811992 11.9386C0.939824 12.1895 1.14365 12.3937 1.39453 12.5215C1.67947 12.6667 2.05266 12.6667 2.79794 12.6667H9.20206C9.94734 12.6667 10.32 12.6667 10.6049 12.5215C10.8558 12.3937 11.0603 12.1895 11.1882 11.9386C11.3333 11.6537 11.3333 11.281 11.3333 10.5357V4.66667M0.666668 4.66667V4.13346C0.666668 3.38673 0.666668 3.01308 0.811992 2.72786C0.939824 2.47698 1.14365 2.27316 1.39453 2.14532C1.67975 2 2.05339 2 2.80013 2H3.33333M11.3333 4.66667V4.13127C11.3333 3.386 11.3333 3.0128 11.1882 2.72786C11.0603 2.47698 10.8558 2.27316 10.6049 2.14532C10.3197 2 9.94687 2 9.20013 2H8.66667M8.66667 0.666667V2M8.66667 2H3.33333M3.33333 0.666667V2" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>
                            @if($competition->is_fake || empty($competition->registration_deadline))
                                {{ verta($competition->start_at)->format('d F') }}
                            @else
                                {{ verta($competition->start_at)->format('d F') }} - {{ verta($competition->registration_deadline)->format('d F') }}
                            @endif
                        </span>
                    </div>

                    <!-- On mobile, participants stack sits under the date badge (Figma Mobile Frame 2147235778) -->
                    <a href="#participants" data-tabindex-current="popular" data-tab-current="rankingTab"
                       class="hero-participants d-flex d-md-none align-items-center justify-content-start mt-3"
                       aria-label="مشاهده شرکت‌کننده‌ها">
                        <span style="color:var(--mini-match-text)" class="fs-7 me-1">+{{ $competition->participants->count() }}</span>
                        <div class="avatar-stack d-flex align-items-center">
                            @forelse($competition->participants->take(6) as $participant)
                                @php
                                    $participantProfile = $participant->participant ?? $participant->user;
                                @endphp
                                <img class="avatar-item" src="{{ $participantProfile && method_exists($participantProfile, 'avatar') ? $participantProfile->avatar() : asset('assets/img/default.jpg') }}" alt="{{ $participant->displayName() }}" onerror="this.src='/assets/img/default.jpg'">
                            @empty
                                <img class="avatar-item" src="/assets/img/default.jpg" alt="User">
                            @endforelse
                        </div>
                    </a>
                </div>

                <!-- Footer part: CTA, Rules, Participants (desktop) -->
                <div class="hero-info-footer">
                    <div class="hero-cta-row d-flex align-items-center justify-content-start gap-3 mb-3 flex-wrap">
                        @if($competition->is_fake)
                            <button class="btn btn-secondary btn-lg rounded-pill px-4" disabled>مسابقه غیررسمی</button>
                        @elseif($competition->is_team)
                            @if(config('teams.dashboard_enabled') && $competition->isVisible())
                                @php
                                    $teamEnrollment = app(\App\Services\Competition\TeamEnrollmentView::class);
                                    $teamGuide = auth()->check() && !$teamEnrollment->closedReason($competition)
                                        && !auth()->user()->hasActiveRestriction(\App\Enums\UserRestrictionType::COMPETITION_BLOCK)
                                        && $teamEnrollment->teams(auth()->user(), $competition)->isEmpty()
                                        ? $teamEnrollment->availability(auth()->user(), $competition) : null;
                                @endphp
                                <a href="{{ route('dashboard.teams.competitions.registration', $competition->id) }}" class="btn-join-competition" data-team-registration @if($teamGuide) data-team-guide-trigger aria-haspopup="dialog" aria-controls="teamEnrollmentGuide" @endif>
                                    <img src="{{ asset('assets/img/icons/chequered-flag.png') }}" alt=""> {{ $competition->status == 1 && !$competition->registrationDeadlinePassed() && $competition->remainingCapacity() > 0 ? 'ثبت‌نام تیمی' : 'وضعیت ثبت‌نام تیمی' }}
                                </a>
                            @else
                                <button class="btn btn-secondary btn-lg rounded-pill px-4" disabled>ثبت‌نام تیمی در دسترس نیست</button>
                            @endif
                        @elseif(!$competition->registrationDeadlinePassed() && $competition->status == 1 && $competition->remainingCapacity() > 0)
                            @auth
                                <button type="button" onclick="openJoinModal()" class="btn-join-competition">
                                    <img src="{{ asset('assets/img/icons/chequered-flag.png') }}" alt=""> ثبت نام
                                </button>
                            @else
                                <a href="{{ route('login', ['redirect' => url()->current()]) }}" class="btn-join-competition">
                                    <img src="{{ asset('assets/img/icons/chequered-flag.png') }}" alt=""> ثبت نام
                                </a>
                            @endauth
                        @else
                            <button class="btn btn-secondary btn-lg rounded-pill px-4" disabled>پایان ثبت‌نام</button>
                        @endif
                        <a href="#rules" data-tabindex-current="popular" data-tab-current="apps-b5" class="btn-rules-tag">قوانین؟</a>
                    </div>

                    <a href="#participants" data-tabindex-current="popular" data-tab-current="rankingTab"
                       class="hero-participants d-none d-md-flex align-items-center justify-content-end"
                       aria-label="مشاهده شرکت‌کننده‌ها">
                        <span style="color:var(--mini-match-text)" class="fs-7 me-2">+{{ $competition->participants->count() }}</span>
                        <div class="avatar-stack d-flex align-items-center">
                            @forelse($competition->participants->take(6) as $participant)
                                @php
                                    $participantProfile = $participant->participant ?? $participant->user;
                                @endphp
                                <img class="avatar-item" src="{{ $participantProfile && method_exists($participantProfile, 'avatar') ? $participantProfile->avatar() : asset('assets/img/default.jpg') }}" alt="{{ $participant->displayName() }}" onerror="this.src='/assets/img/default.jpg'">
                            @empty
                                <img class="avatar-item" src="/assets/img/default.jpg" alt="User">
                            @endforelse
                        </div>
                    </a>
                </div>

                <!-- Prize Card -->
                <div class="prize-card-glass">
                    <div class="prize-badge-icon mb-2">
                        <img src="{{ asset('assets/img/t-cup.svg') }}" alt="Prize Badge" width="116" height="135" style="object-fit: contain;" onerror="this.src='/assets/img/icons/trophy.png'">
                    </div>
                    <div class="prize-label-title">جایزه:</div>
                    @if(($prize = $competition->allPrizes()) > 0)
                        <div class="prize-amount-wrapper">
                            <span class="prize-number font-weight-bold">{{ $prize }}</span>
                            <span class="prize-currency"><span>تومان</span></span>
                        </div>
                    @else
                        <div class="prize-amount-wrapper">
                            <span class="prize-number font-weight-bold">0</span>
                            <span class="prize-currency"><span>تومان</span></span>
                        </div>
                    @endif
                </div>

                <!-- Floating Action Bar -->
                <div class="floating-action-bar">
                    <a href="javascript:void(0)" title="ارسال به کاربران سایت" class="action-btn send-to-users-button" data-url="{{ $competition->url() }}">
                        <img class="action-icon--dark" src="{{ asset('assets/img/share-icons/paper-plane-dark.svg') }}" alt="" aria-hidden="true">
                        <img class="action-icon--light" src="{{ asset('assets/img/share-icons/paper-plane-light.svg') }}" alt="" aria-hidden="true">
                    </a>
                    <a href="javascript:void(0)" class="action-btn share-button" data-url="{{ $competition->url() }}" title="اشتراک‌گذاری">
                        <img class="action-icon--dark" src="{{ asset('assets/img/share-icons/share-dark.svg') }}" alt="" aria-hidden="true">
                        <img class="action-icon--light" src="{{ asset('assets/img/share-icons/share-light.svg') }}" alt="" aria-hidden="true">
                    </a>
                    <a href="javascript:void(0)" class="action-btn popup-button" data-show="#embed" title="کد امبد">
                        <img class="action-icon--dark" src="{{ asset('assets/img/share-icons/code-dark.svg') }}" alt="" aria-hidden="true">
                        <img class="action-icon--light" src="{{ asset('assets/img/share-icons/code-light.svg') }}" alt="" aria-hidden="true">
                    </a>
                    <a href="javascript:void(0)" class="action-btn" onclick="takeScreenshot()" title="اسکرین‌شات">
                        <img class="action-icon--dark" src="{{ asset('assets/img/share-icons/camera-dark.svg') }}" alt="" aria-hidden="true">
                        <img class="action-icon--light" src="{{ asset('assets/img/share-icons/camera-light.svg') }}" alt="" aria-hidden="true">
                    </a>
                    @if(!empty($bracketTabView))
                        <a href="javascript:void(0)" class="action-btn" onclick="printBracket()" title="چاپ براکت">
                            <img class="action-icon--dark" src="{{ asset('assets/img/share-icons/printer-dark.svg') }}" alt="" aria-hidden="true">
                            <img class="action-icon--light" src="{{ asset('assets/img/share-icons/printer-light.svg') }}" alt="" aria-hidden="true">
                        </a>
                    @endif
                    <a href="{{ route('dashboard.tickets.create', ['type' => 'report', 'competition_id' => "AT{$competition->id}"]) }}" title="گزارش" class="action-btn action-btn--danger">
                        <img class="action-icon--dark" src="{{ asset('assets/img/share-icons/warning-dark.svg') }}" alt="" aria-hidden="true">
                        <img class="action-icon--light" src="{{ asset('assets/img/share-icons/warning-light.svg') }}" alt="" aria-hidden="true">
                    </a>
                </div>
            </div>

            <!-- Stats Bar -->
            <div class="grid-stats-bar">
                <div class="trn-stat-item">
                    <span class="trn-stat-val">{{ $competition->filledCapacity() }} از {{ $competition->capacity }}</span>
                    <span class="trn-stat-lbl">
                        <img src="{{ asset('assets/img/icons/stat-people.svg') }}" width="12" height="12" alt="">
                        {{ $competition->is_team ? 'تیم شرکت‌کننده' : 'شرکت کننده' }}
                    </span>
                </div>
                <div class="trn-stat-item">
                    <span class="trn-stat-val">{{ $game->name('fa') ?? 'FC 26' }}</span>
                    <span class="trn-stat-lbl">
                        <img src="{{ asset('assets/img/icons/stat-game.svg') }}" width="12" height="12" alt="">
                        بازی
                    </span>
                </div>
                <div class="trn-stat-item">
                    <span class="trn-stat-val">{{ count($consoles) > 0 ? $consoles->map(fn ($console) => $console->name('fa'))->implode('، ') : 'نامشخص' }}</span>
                    <span class="trn-stat-lbl">
                        <img src="{{ asset('assets/img/icons/stat-game.svg') }}" width="12" height="12" alt="">
                        پلتفرم
                    </span>
                </div>
                <div class="trn-stat-item trn-stat-item--pad">
                    <span class="trn-stat-val">{{ $competition->type()->get('name') }}</span>
                    <span class="trn-stat-lbl">
                        <img src="{{ asset('assets/img/icons/stat-puzzle.svg') }}" width="12" height="12" alt="">
                        دسته‌بندی
                    </span>
                </div>
                <div class="trn-stat-item trn-stat-item--pad">
                    <span class="trn-stat-val">{{ \Carbon\Carbon::parse($competition->start_at)->diffForHumans() }}</span>
                    <span class="trn-stat-lbl">
                        <img src="{{ asset('assets/img/icons/stat-chequered-flag.png') }}" width="12" height="12" alt="">
                        زمان شروع
                    </span>
                </div>
                <div class="trn-stat-item trn-stat-item--pad">
                    <span class="trn-stat-val">{{ $competition->is_fake ? 'غیررسمی' : ($competition->entry_price > 0 ? number_format($competition->entry_price) : 'رایگان') }}</span>
                    <span class="trn-stat-lbl">
                        <img src="{{ asset('assets/img/icons/stat-tag.svg') }}" width="12" height="12" alt="">
                        ورودی
                    </span>
                </div>
                <div class="trn-stat-item trn-stat-item--pad">
                    <span class="trn-stat-val">{{ $competition->level() }}</span>
                    <span class="trn-stat-lbl">
                        <img src="{{ asset('assets/img/icons/stat-category.svg') }}" width="12" height="12" alt="">
                        سطح تورنومنت
                    </span>
                </div>
            </div>
        </div>
    </div>
    @if(auth()->check() && $competition->caneEdit() && $competition->publish)
        @php $manageUrl = route('dashboard.competitions.edit', $competition->id); @endphp
        <div class="container">
            <div class="trn-owner-bar" role="toolbar" aria-label="ابزار برگزارکننده">
                <span class="trn-owner-bar__title">مدیریت مسابقه</span>
                <a class="trn-owner-bar__btn" href="{{ $manageUrl }}#manage">مدیریت</a>
                <a class="trn-owner-bar__btn" href="{{ $manageUrl }}#matches">ثبت نتیجه و زمان‌بندی</a>
                <a class="trn-owner-bar__btn" href="{{ $manageUrl }}#settings">ویرایش مسابقه</a>
                <a class="trn-owner-bar__btn" href="{{ $manageUrl }}#announcements">اطلاعیه‌ها</a>
            </div>
        </div>
        <style>
            .trn-owner-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 16px 0; padding: 12px 16px; border-radius: 16px; background: rgba(65, 70, 81, 0.1); direction: rtl; }
            .trn-owner-bar__title { margin-inline-end: 8px; font-size: 14px; font-weight: 600; }
            .trn-owner-bar__btn { padding: 8px 14px; border-radius: 10px; background: rgba(65, 70, 81, 0.2); color: inherit; font-size: 13px; text-decoration: none; transition: background-color .2s ease; }
            .trn-owner-bar__btn:hover { background: #00B442; color: #fff; }
        </style>
    @endif
    <div class="container tournament-content-wrapper">
        @if($competition->is_fake)
            <div class="alert alert-info d-flex align-items-center gap-2 mb-3" style="background: rgba(59, 130, 246, 0.1); border: 1px solid rgba(59, 130, 246, 0.25); color: #93c5fd; border-radius: 12px; padding: 12px 16px;">
                <i class="fas fa-info-circle fs-5"></i>
                <span>این مسابقه به صورت <strong>غیررسمی</strong> برگزار می‌شود و امکان ثبت‌نام ندارد. شرکت‌کنندگان فقط توسط برگزارکننده تعیین می‌شوند.</span>
            </div>
        @endif
        @include('frontend.layouts.tournament')
        <div class="similar-competitions-tournoment">
            <div class="similar-competitions-tournoment__header">
        <span>
{{--            <i class="icon-reload"></i>--}}
            مسابقات پیشنهادی
        </span>
{{--                <a href="{{route('competitions')}}">--}}
{{--                    مشاهده بیشتر--}}
{{--                    <i class="icon-arr-left-bold"></i>--}}
{{--                </a>--}}
            </div>

            <div class="row p28">
                @foreach($suggestions as $suggested)
                    <div class="col-xl-3 col-lg-4 col-md-6 col-12 mb-4">
                        <x-competition-card :competition="$suggested" />
                    </div>
                @endforeach
            </div>
        </div>    </div>

    @auth
                </div>
            </div>
        </div>
    @endauth


{{-- =================== COMPETITION JOIN MODAL =================== --}}
@php
    // The authenticated-page script below is rendered for every logged-in user,
    // including unofficial competitions where the join modal is omitted.
    $quotaMeta   = !$competition->is_fake ? $competition->retryChances() : null;
    $quotaPrices = $quotaMeta ? array_values(array_map('intval', (array) json_decode($quotaMeta->value, true))) : [];
@endphp
@if(auth()->check() && !$competition->is_fake && !$competition->is_team)
@php($hasQuota = !empty($quotaPrices))
<div id="joinCompetitionModal" class="join-modal-overlay" style="display:none;" onclick="handleOverlayClick(event)">
    <div class="join-modal-card {{ $hasQuota ? 'join-modal-card--quota' : '' }}" dir="rtl">
        {{-- Header --}}
        <div class="join-modal-header">
            <span class="join-modal-title">شرکت در مسابقه</span>
            <button type="button" class="join-modal-close" onclick="closeJoinModal()" aria-label="بستن">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M15 5L5 15M5 5L15 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </button>
        </div>

        <div class="join-modal-main">
        {{-- Body --}}
        <div class="join-modal-body">
            <p class="join-modal-desc">برای شرکت در مسابقه باید بلیط تهیه کنید.</p>

            @unless($hasQuota)
            {{-- Price Box --}}
            <div class="join-price-box">
                <span class="join-price-label">مبلغ نهایی</span>
                <div class="join-price-amount">
                    <span id="joinOriginalPrice" class="join-price-number strikethrough" style="display:none;"></span>
                    <span id="joinFinalPrice" class="join-price-number">{{ number_format($competition->price()) }}</span>
                    <span class="join-price-currency">تومان</span>
                </div>
            </div>
            @endunless

            {{-- Wallet Payment --}}
            <div class="join-wallet-section">
                <div class="join-wallet-row">
                    <div class="join-wallet-check-group">
                        <div class="join-checkbox-wrapper">
                            <input type="checkbox" id="walletPayCheck" class="join-checkbox"
                                {{ $canPayedWithWallet ? '' : 'disabled' }}
                                {{ $canPayedWithWallet ? 'checked' : '' }}>
                            <span class="join-checkbox-box"></span>
                        </div>
                        <label class="join-wallet-label" for="walletPayCheck">پرداخت از کیف پول</label>
                    </div>
                    <div id="joinWalletBalance" class="join-wallet-balance {{ ($walletBalance >= $competition->price()) ? 'join-wallet-balance--ok' : 'join-wallet-balance--low' }}">
                        <span class="join-wallet-balance-label">موجودی کل:</span>
                        <span class="join-wallet-balance-amount">{{ number_format($walletBalance) }}</span>
                        <span class="join-wallet-balance-currency">تومان</span>
                    </div>
                </div>
                <div id="joinWalletSplit" class="join-wallet-split" style="display:none;"></div>
                @if($giftRestriction)
                    <div id="joinGiftRestriction" class="join-wallet-split" hidden>
                        @if($giftRestriction === 'capacity')
                            به‌دلیل سقف ۳۰٪ ظرفیت مسابقه، برای این بلیت نمی‌توانید از کیف پول هدیه استفاده کنید.
                        @elseif($usableGift > 0)
                            از سهمیه هفت‌روزه کیف پول هدیه شما فقط {{ number_format($usableGift) }} تومان باقی مانده است.
                        @else
                            سهمیه هفت‌روزه کیف پول هدیه شما تمام شده است.
                        @endif
                    </div>
                @endif

                {{-- Discount Code --}}
                <div class="join-discount-area">
                    <div id="joinDiscountToggle" class="join-discount-input-row" style="display:none;">
                        <input type="text" id="joinDiscountInput" class="join-discount-input" placeholder="کد تخفیف را وارد کنید" dir="ltr">
                        <button type="button" class="join-discount-confirm" onclick="applyDiscount()">
                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M2 7L5.5 10.5L12 3.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            تایید
                        </button>
                        <button type="button" class="join-discount-cancel" onclick="cancelDiscount()">
                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M3 3L11 11M11 3L3 11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                            لغو
                        </button>
                    </div>
                    <div id="joinDiscountApplied" class="join-discount-applied" style="display:none;">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M3 8L6.5 11.5L13 4.5" stroke="#00b442" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span id="joinDiscountMsg"></span>
                    </div>
                    <button type="button" id="joinDiscountBtn" class="join-discount-trigger" onclick="showDiscountInput()">
                        کد تخفیف دارم
                    </button>
                </div>
            </div>

            @if($hasQuota)
            <hr class="join-quota-divider">

            {{-- Quota (جایگاه) stepper --}}
            <div class="join-quota">
                <div class="join-quota-title">
                    <span>تعداد جایگاه‌ها</span>
                    <button type="button" class="join-quota-help" onclick="toggleQuotaHelp(true)" aria-label="جایگاه چیست؟">
                        <img src="{{ asset('assets/img/icons/info-square-blue.svg') }}" width="19.5" height="19.5" alt="">
                    </button>
                </div>
                <div class="join-quota-stepper">
                    <button type="button" id="joinQuotaInc" class="join-quota-btn" onclick="changeQuota(1)" aria-label="افزایش">
                        <img class="icon-dark" src="{{ asset('assets/img/icons/plus.svg') }}" width="20" height="20" alt="">
                        <img class="icon-light" src="{{ asset('assets/img/icons/plus-light.svg') }}" width="20" height="20" alt="">
                    </button>
                    <div class="join-quota-value"><span id="joinQuotaCount">1</span></div>
                    <button type="button" id="joinQuotaDec" class="join-quota-btn" onclick="changeQuota(-1)" aria-label="کاهش">
                        <img class="icon-dark" src="{{ asset('assets/img/icons/minus.svg') }}" width="20" height="20" alt="">
                        <img class="icon-light" src="{{ asset('assets/img/icons/minus-light.svg') }}" width="20" height="20" alt="">
                    </button>
                </div>
            </div>

            <div class="join-quota-summary">
                <div class="join-quota-summary-row">
                    <span class="join-quota-summary-label">تعداد</span>
                    <span id="joinSummaryCount" class="join-quota-summary-value">1</span>
                </div>
                <div class="join-quota-summary-row">
                    <span id="joinSummaryUnitLabel" class="join-quota-summary-label">هزینه هر جایگاه</span>
                    <span class="join-quota-summary-value"><span id="joinSummaryUnit"></span> تومان</span>
                </div>
                <div id="joinDiscountRow" class="join-quota-summary-row" style="display:none;">
                    <span class="join-quota-summary-label">تخفیف</span>
                    <span class="join-quota-summary-value">- <span id="joinDiscountAmount"></span> تومان</span>
                </div>
                <div class="join-quota-summary-row">
                    <span class="join-quota-summary-label">هزینه نهایی</span>
                    <span class="join-quota-summary-value"><span id="joinFinalPrice"></span> تومان</span>
                </div>
            </div>
            @endif

            {{-- Submit --}}
            <button type="button" id="joinSubmitBtn" class="join-submit-btn" onclick="submitJoinCompetition()">
                پرداخت و ثبت نام
            </button>

            {{-- Info --}}
            <div class="join-modal-info">
                @if($hasQuota)
                    <img src="{{ asset('assets/img/icons/info-square-green.svg') }}" width="19.5" height="19.5" alt="">
                @else
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 10.833V10M10 7.5H10.008M17.5 10C17.5 14.142 14.142 17.5 10 17.5C5.858 17.5 2.5 14.142 2.5 10C2.5 5.858 5.858 2.5 10 2.5C14.142 2.5 17.5 5.858 17.5 10Z" stroke="#00b442" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                @endif
                <span>بعد از خرید، بلافاصله به لیست شرکت کنندگان اضافه خواهید شد</span>
            </div>
        </div>

        @if($hasQuota)
        {{-- جایگاه چیست؟ — side card on desktop, popup (via info icon) on mobile --}}
        <div id="joinQuotaHelp" class="join-quota-help-card" onclick="if (event.target === this) toggleQuotaHelp(false)">
            <div class="join-quota-help-inner">
                <div class="join-quota-help-header">
                    <span class="join-quota-help-title">جایگاه چیست؟</span>
                    <button type="button" class="join-modal-close join-quota-help-close" onclick="toggleQuotaHelp(false)" aria-label="بستن">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M15 5L5 15M5 5L15 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                    </button>
                </div>
                <p class="join-quota-help-text">هر سهم یک ثبت‌نام مستقل در مسابقه است. با خرید ۲ سهم، نام شما دو بار در براکت مسابقه قرار می‌گیرد و هر کدام به‌صورت جداگانه رقابت می‌کنند.</p>
                <div class="join-quota-help-img">
                    <img src="{{ asset('assets/img/quota-bracket.png') }}" alt="نمونه براکت با دو جایگاه">
                </div>
            </div>
        </div>
        @endif
        </div>
    </div>
</div>
@endauth

@if(!empty($teamGuide))
<dialog id="teamEnrollmentGuide" class="join-modal-card team-enrollment-guide" aria-labelledby="teamEnrollmentGuideTitle" dir="rtl">
    <div class="join-modal-header">
        <h2 class="join-modal-title" id="teamEnrollmentGuideTitle">{{ $teamGuide['hasTeam'] ? 'مجوز ثبت‌نام تیمی' : 'ابتدا تیم خود را انتخاب کنید' }}</h2>
        <form method="dialog"><button class="join-modal-close" aria-label="بستن" autofocus>×</button></form>
    </div>
    <div class="join-modal-body">
        <p class="join-modal-desc">{{ $teamGuide['reason'] }}</p>
        @if($teamGuide['canCreate'])
            <a class="btn-join-competition" href="{{ route('dashboard.teams.create') }}">ایجاد تیم</a>
        @elseif($teamGuide['hasTeam'])
            <a class="btn-join-competition" href="{{ route('dashboard.teams.index') }}">تیم‌های من</a>
        @else
            <p>ایجاد تیم به دسترسی لازم نیاز دارد؛ می‌توانید تیم‌های موجود را بررسی کنید.</p>
        @endif
        @if(config('teams.public_enabled'))
            <a class="btn btn-outline-secondary rounded-pill" href="{{ route('teams.public.index', ['game'=>$competition->game_id]) }}">مشاهده تیم‌ها</a>
        @endif
        <a href="{{ route('dashboard.teams.competitions.registration', $competition->id) }}">بررسی وضعیت ثبت‌نام</a>
    </div>
</dialog>
<style>
    .team-enrollment-guide { margin: auto; padding: 0; color: var(--text-color-primary); max-height: calc(100dvh - 32px); overflow-y: auto; }
    .team-enrollment-guide::backdrop { background: rgba(10,11,13,.65); backdrop-filter: blur(8px); }
</style>
<script>
    (() => {
        const dialog = document.getElementById('teamEnrollmentGuide');
        if (!dialog || typeof dialog.showModal !== 'function') return;
        document.querySelectorAll('[data-team-guide-trigger]').forEach(trigger => {
            trigger.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
                event.preventDefault();
                if (!dialog.open) dialog.showModal();
            });
        });
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const rect = dialog.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
        });
    })();
</script>
@endif

{{-- =================== GAME PLATFORM ID POPUP =================== --}}
@auth
@if(!$competition->is_team && ($needsGameIdView || $needsNameView))
<div id="gameIdModal" class="join-modal-overlay" style="display:none;" onclick="if(event.target===this)closeGameIdModal()">
    <div class="join-modal-card" dir="rtl">
        <div class="join-modal-header">
            <span class="join-modal-title">{{ $needsNameView && $needsGameIdView ? 'تکمیل اطلاعات ثبت‌نام' : ($needsNameView ? 'نام نمایشی شما' : 'آی‌دی شما در بازی') }}</span>
            <button type="button" class="join-modal-close" onclick="closeGameIdModal()" aria-label="بستن">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="M15 5L5 15M5 5L15 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            </button>
        </div>
        <div class="join-modal-body">
            <div id="gameIdStepInput">
                @if($needsNameView)
                <p class="join-modal-desc">نام نمایشی شما در براکت، نتایج و لیست شرکت‌کنندگان به دیگران نشان داده می‌شود.</p>
                <input type="text" id="displayNameInput" class="join-discount-input" style="width:100%;margin:12px 0;" maxlength="40" autocomplete="off" placeholder="نام نمایشی خود را وارد کنید">
                @endif
                @if($needsGameIdView)
                <div id="gameIdFields">
                <p class="join-modal-desc">
                    برای شرکت در این مسابقه آنلاین به آی‌دی خود در
                    <b>{{ $competition->consoles->pluck('name')->filter()->implode('، ') ?: 'پلتفرم بازی' }}</b>
                    نیاز داریم. آی‌دی شما در پروفایل ذخیره می‌شود.
                </p>
                <input type="text" id="gameIdInput" class="join-discount-input" style="width:100%;margin:12px 0;" maxlength="64" autocomplete="off" placeholder="آی‌دی خود را وارد کنید" dir="ltr">
                <div class="join-modal-info" style="margin-bottom:12px;">
                    <span>توجه: آی‌دی باید دقیقاً همان آی‌دی واقعی حساب شما در بازی باشد. آی‌دی غیرواقعی یا اشتباه باعث حذف از مسابقه و از دست رفتن هزینه ورودی می‌شود. هر آی‌دی فقط برای یک کاربر قابل ثبت است.</span>
                </div>
                </div>
                @endif
                <div id="gameIdError" style="display:none;color:#ff4d4f;font-size:13px;margin-bottom:12px;"></div>
                <button type="button" id="gameIdNextBtn" class="join-submit-btn" onclick="submitGameIdStep()">ادامه</button>
            </div>
            <div id="gameIdStepConfirm" style="display:none;">
                <p class="join-modal-desc">اطلاعات زیر در پروفایل شما ذخیره می‌شود و پس از ثبت‌نام قابل تغییر نیست. آیا از صحت آن مطمئن هستید؟</p>
                <div class="join-price-box" style="margin:12px 0;flex-direction:column;align-items:flex-start;gap:6px;">
                    <span id="nameConfirmRow" style="display:none;">نام نمایشی: <b id="nameConfirmValue"></b></span>
                    <span id="gameIdConfirmRow" style="display:none;">آی‌دی بازی: <b id="gameIdConfirmValue" dir="ltr"></b></span>
                </div>
                <button type="button" class="join-submit-btn" onclick="confirmGameId()">تایید و ادامه ثبت‌نام</button>
                <button type="button" class="join-discount-cancel" style="width:100%;margin-top:8px;justify-content:center;" onclick="editGameId()">ویرایش اطلاعات</button>
            </div>
        </div>
    </div>
</div>
@endif
@endauth

<style>
/* ===== Join Competition Button ===== */
.btn-join-competition {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px 10px 24px;
    border-radius: 12px;
    background: #f4f4f4;
    border: none;
    color: #12151b;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    transition: all 0.2s ease;
}
.btn-join-competition:hover {
    background: #ffffff;
    color: #12151b;
    text-decoration: none;
    transform: translateY(-1px);
}
.btn-join-competition img {
    width: 20px;
    height: 20px;
}

body.light-mode .btn-join-competition {
    background: linear-gradient(180deg, #f10039 0%, #8b0021 100%);
    border: 2px solid #b86e9f;
    color: #fff;
    padding: 10px 16px 10px 20px;
    box-shadow: 0 1px 1px rgba(0, 0, 0, 0.16), 0 0 1px #b7b7b7, 0 4px 12px rgba(116, 116, 116, 0.24);
}
body.light-mode .btn-join-competition:hover {
    color: #fff;
}

.join-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 9000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    overflow-y: auto; /* tall modal (quota variant) on short viewports */
    background: rgba(10, 11, 13, 0.65);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    animation: joinOverlayIn 0.2s ease;
}
@keyframes joinOverlayIn { from { opacity: 0; } to { opacity: 1; } }

.join-modal-card {
    background: var(--join-modal-bg, rgba(22, 25, 34, 0.92));
    border: 1px solid var(--join-modal-border, rgba(255,255,255,0.1));
    border-radius: 24px;
    width: 100%;
    max-width: min(714px, calc(100vw - 32px));
    overflow: hidden;
    box-shadow: 0 24px 64px rgba(0,0,0,0.5);
    animation: joinCardIn 0.25s ease;
    direction: rtl;
}
@keyframes joinCardIn { from { opacity: 0; transform: translateY(16px) scale(0.97); } to { opacity: 1; transform: none; } }

body.light-mode .join-modal-card {
    --join-modal-bg: rgba(255, 255, 255, 0.92);
    --join-modal-border: rgba(0,0,0,0.1);
}

.join-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px 16px 12px;
    border-bottom: 1px solid rgba(255,255,255,0.07);
}
body.light-mode .join-modal-header { border-bottom-color: rgba(0,0,0,0.07); }

.join-modal-title {
    font-size: 16px;
    font-weight: 600;
    color: var(--text-color-primary);
}

.join-modal-close {
    width: 36px;
    height: 36px;
    border: none;
    background: rgba(255,255,255,0.08);
    border-radius: 8px;
    color: var(--text-color-primary);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s;
}
.join-modal-close:hover { background: rgba(255,255,255,0.15); }
body.light-mode .join-modal-close { background: rgba(0,0,0,0.06); }
body.light-mode .join-modal-close:hover { background: rgba(0,0,0,0.12); }

.join-modal-body {
    padding: 24px 20px;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.join-modal-desc {
    font-size: 15px;
    font-weight: 600;
    color: var(--text-color-primary);
    margin: 0;
    text-align: right;
}

/* Price box */
.join-price-box {
    background: rgba(65,70,81,0.15);
    border-radius: 12px;
    padding: 20px 24px 16px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    text-align: center;
}
body.light-mode .join-price-box { background: rgba(65,70,81,0.08); }

.join-price-label {
    font-size: 14px;
    color: var(--text-color-muted);
}

.join-price-amount {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
}

.join-price-number {
    font-size: 26px;
    font-weight: 700;
    color: var(--text-color-primary);
    letter-spacing: -0.5px;
}
.join-price-number.strikethrough {
    text-decoration: line-through;
    font-size: 18px;
    color: var(--text-color-muted);
}

.join-price-currency {
    font-size: 11px;
    color: var(--text-color-muted);
}

.join-price-discounted {
    display: none;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    margin-top: 4px;
}
.join-price-discounted.show { display: flex; }
.join-price-discounted .join-price-number { color: #00b442; font-size: 24px; }
.join-price-discounted .join-price-currency { color: #00b442; }

/* Wallet section */
.join-wallet-section {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.join-wallet-row {
    display: flex;
    flex-direction: column;
    align-items: flex-start; /* RTL: flex-start = physical RIGHT */
    gap: 4px;
}

.join-wallet-check-group {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}

.join-wallet-label {
    font-size: 14px;
    font-weight: 600;
    color: var(--text-color-primary);
    cursor: pointer;
    margin: 0;
}

.join-checkbox-wrapper {
    position: relative;
    flex-shrink: 0;
    width: 16px;
    height: 16px;
}
/* Qualified selector: the global `input[type=checkbox]` theme rule (style.css) would otherwise
   make the input position:relative + 21px wide and push the visual box onto the next line. */
.join-checkbox-wrapper input.join-checkbox {
    position: absolute;
    inset: 0;
    z-index: 1;
    opacity: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
    margin: 0;
    border: 0;
    background: none;
}
.join-checkbox-wrapper input.join-checkbox::after { display: none; }
.join-checkbox-box {
    display: block;
    width: 16px;
    height: 16px;
    border: 1px solid #a4a7ae;
    border-radius: 2px;
    background: transparent;
    transition: background 0.15s, border-color 0.15s;
}
body.light-mode .join-checkbox-box { border-color: rgba(0,0,0,0.3); }
.join-checkbox:checked + .join-checkbox-box {
    background: #f10039;
    border-color: #f10039;
    background-image: url("data:image/svg+xml,%3Csvg width='12' height='12' viewBox='0 0 12 12' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M2 6L4.5 8.5L10 3' stroke='white' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: center;
}
.join-checkbox:disabled + .join-checkbox-box { opacity: 0.4; cursor: not-allowed; }

.join-wallet-balance {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 12px;
    line-height: 19px;
    padding-right: 25px; /* RTL: indent past the checkbox so the balance lines up under the label */
}
.join-wallet-balance--ok .join-wallet-balance-amount,
.join-wallet-balance--ok .join-wallet-balance-currency { color: #00b442; font-weight: 700; }
.join-wallet-balance--low .join-wallet-balance-amount,
.join-wallet-balance--low .join-wallet-balance-currency { color: #ef4444; font-weight: 700; }
.join-wallet-balance-label { color: var(--text-color-primary); }
.join-wallet-split {
    font-size: 12px;
    line-height: 19px;
    color: var(--text-color-primary);
    padding-right: 25px; /* RTL: aligned with the wallet balance */
}

/* Discount area */
.join-discount-area {
    display: flex;
    align-items: center;
    justify-content: flex-start; /* RTL: flex-start = physical RIGHT */
    gap: 8px;
    flex-wrap: wrap;
}

.join-discount-trigger {
    background: rgba(65,70,81,0.15);
    border: none;
    border-radius: 8px;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 600;
    color: var(--text-color-primary);
    cursor: pointer;
    transition: background 0.15s;
    white-space: nowrap;
}
.join-discount-trigger:hover { background: rgba(65,70,81,0.25); }
body.light-mode .join-discount-trigger { background: rgba(65,70,81,0.1); }

.join-discount-input-row {
    display: flex;
    align-items: center;
    gap: 6px;
    width: 100%;
    justify-content: flex-start; /* RTL: flex-start = physical RIGHT */
}

.join-discount-input {
    flex: 1;
    max-width: 220px;
    background: rgba(250,250,250,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 10px;
    padding: 8px 14px;
    font-size: 13px;
    color: var(--text-color-primary);
    text-align: left;
    direction: ltr;
    outline: none;
    transition: border-color 0.15s;
}
.join-discount-input:focus { border-color: #f10039; }
body.light-mode .join-discount-input { background: rgba(250,250,250,0.8); border-color: rgba(0,0,0,0.15); }

.join-discount-confirm,
.join-discount-cancel {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    white-space: nowrap;
    transition: opacity 0.15s;
}
.join-discount-confirm { background: rgba(0,180,66,0.15); color: #00b442; }
.join-discount-confirm:hover { background: rgba(0,180,66,0.25); }
.join-discount-cancel { background: rgba(255,255,255,0.07); color: var(--text-color-primary); }
.join-discount-cancel:hover { background: rgba(255,255,255,0.12); }
body.light-mode .join-discount-cancel { background: rgba(0,0,0,0.07); }

.join-discount-applied {
    display: none;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    color: #00b442;
    font-weight: 600;
}
.join-discount-applied.show { display: flex; }

/* Submit button */
.join-submit-btn {
    width: 100%;
    padding: 14px 24px;
    background: linear-gradient(180deg, #f10039 0%, #8b0021 100%);
    border: 2px solid #b86e9f;
    border-radius: 12px;
    color: #fff;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 1px 1px rgba(0,0,0,0.16), 0 0 1px #b7b7b7, 0 4px 12px rgba(116,116,116,0.24);
    transition: opacity 0.2s, box-shadow 0.2s;
    letter-spacing: 0.3px;
}
.join-submit-btn:hover { opacity: 0.92; }
.join-submit-btn:disabled { opacity: 0.6; cursor: not-allowed; }

/* Info */
.join-modal-info {
    display: flex;
    align-items: center;
    justify-content: flex-start; /* RTL: flex-start = physical RIGHT */
    gap: 8px;
    font-size: 13px;
    color: var(--text-color-muted);
    text-align: right;
}

/* ===== Quota (جایگاه) variant — Figma 4361:203980 (desktop) / 4361:204529 (mobile) ===== */
.join-modal-card--quota { max-width: min(1061.5px, calc(100vw - 32px)); margin: auto 0; }
/* flex-start + margin:auto centres the card when it fits and keeps its top reachable when it doesn't */
.join-modal-overlay:has(.join-modal-card--quota) { align-items: flex-start; }
.join-modal-card--quota .join-modal-header { padding: 8px; border-bottom: 0; }
.join-modal-card--quota .join-modal-title { padding-right: 8px; font-size: 16px; line-height: 24px; }
.join-modal-card--quota .join-modal-close,
body.light-mode .join-modal-card--quota .join-modal-close { width: 44px; height: 44px; background: transparent; }
.join-modal-card--quota .join-modal-close:hover { background: rgba(255,255,255,0.08); }
body.light-mode .join-modal-card--quota .join-modal-close:hover { background: rgba(0,0,0,0.06); }

.join-modal-main { display: flex; }
.join-modal-main > .join-modal-body { flex: 1 1 auto; min-width: 0; } /* single-ticket modal: full width */
.join-modal-card--quota .join-modal-main { align-items: flex-start; padding: 0 0 24px 24px; }
.join-modal-card--quota .join-modal-body {
    flex: 0 0 455px;
    padding: 24px 24px 0;
    gap: 24px;
}
.join-modal-card--quota .join-modal-desc { font-size: 16px; line-height: 24px; }
.join-modal-card--quota .join-wallet-section { gap: 8px; }
.join-modal-card--quota .join-wallet-row { gap: 2px; }
.join-modal-card--quota .join-wallet-label { font-size: 14px; line-height: 20px; }
.join-modal-card--quota .join-discount-trigger {
    align-items: center;
    height: 32px;
    padding: 0 12px;
    font-size: 12px;
    line-height: 18px;
}
.join-modal-card--quota .join-wallet-balance-amount { font-weight: 700; line-height: 18px; }
.join-modal-card--quota .join-wallet-balance-currency { font-weight: 400; }
.join-modal-card--quota .join-modal-info { font-size: 14px; line-height: 20px; color: var(--text-color-primary); }
.join-modal-card--quota .join-modal-info img { flex-shrink: 0; margin: 2.25px; }

.join-quota-divider {
    width: 100%;
    margin: 0;
    border: 0;
    border-top: 1px solid rgba(255,255,255,0.07);
    opacity: 1;
}
body.light-mode .join-quota-divider { border-top-color: rgba(0,0,0,0.07); }

.join-quota { display: flex; flex-direction: column; gap: 8px; }
.join-quota-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 16px;
    font-weight: 600;
    line-height: 24px;
    color: var(--text-color-muted);
}
.join-quota-help {
    display: none; /* mobile only — desktop shows the explanation card beside the form */
    width: 24px;
    height: 24px;
    padding: 0;
    border: 0;
    background: none;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.join-quota-stepper {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.join-quota-btn {
    width: 44px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 12px;
    background: rgba(65,70,81,0.15);
    cursor: pointer;
    transition: background 0.15s, opacity 0.15s;
}
.join-quota-btn:hover:not(:disabled) { background: rgba(65,70,81,0.3); }
.join-quota-btn:disabled { opacity: 0.4; cursor: not-allowed; }
body.light-mode .join-quota-btn { border-color: transparent; background: rgba(65,70,81,0.1); }
body.light-mode .join-quota-btn:hover:not(:disabled) { background: rgba(65,70,81,0.18); }
.join-quota-btn .icon-light,
body.light-mode .join-quota-btn .icon-dark { display: none; }
body.light-mode .join-quota-btn .icon-light { display: block; }

.join-quota-value {
    width: 166px;
    padding: 8px 20px 0;
    display: flex;
    justify-content: center;
    font-size: 30px;
    font-weight: 700;
    line-height: 38px;
    color: var(--text-color-primary);
    text-shadow: 0 0 16px #fff;
}

.join-quota-summary {
    display: flex;
    flex-direction: column;
    gap: 24px;
    padding: 24px 24px 20px;
    border-radius: 12px;
    background: rgba(65,70,81,0.15);
    font-size: 14px;
    line-height: 20px;
    white-space: nowrap;
}
body.light-mode .join-quota-summary { background: rgba(65,70,81,0.1); }
.join-quota-summary-row { display: flex; align-items: center; justify-content: space-between; }
.join-quota-summary-label { color: var(--text-color-muted); }
.join-quota-summary-value { font-weight: 600; color: var(--text-color-primary); }

.join-quota-help-card {
    order: 1; /* RTL row: after the form = physical left */
    flex: 0 0 582.5px;
    min-width: 0;
}
.join-quota-help-inner {
    display: flex;
    flex-direction: column;
    gap: 24px;
    padding: 24px;
    border: 1px solid var(--join-modal-border, rgba(255,255,255,0.1));
    border-radius: 18px;
}
body.light-mode .join-quota-help-inner { border-color: #e9eaeb; }
.join-quota-help-header { display: flex; align-items: center; justify-content: space-between; }
.join-quota-help-title {
    font-size: 16px;
    font-weight: 600;
    line-height: 24px;
    color: var(--text-color-primary);
}
.join-quota-help-close { display: none; }
.join-quota-help-text {
    margin: 0;
    font-size: 14px;
    line-height: 20px;
    color: var(--text-color-primary);
    text-align: right;
}
/* Figma crops the source image: 104.54% × 112.71%, offset -2.3% / -5.34% */
.join-quota-help-img {
    position: relative;
    width: 100%;
    aspect-ratio: 534.5 / 247.88;
    overflow: hidden;
}
.join-quota-help-img img {
    position: absolute;
    left: -2.3%;
    top: -5.34%;
    width: 104.54%;
    height: 112.71%;
    max-width: none;
}

@media (max-width: 1100px) {
    .join-modal-card--quota { max-width: min(455px, calc(100vw - 32px)); }
    .join-modal-card--quota .join-modal-main { padding: 0; }
    .join-modal-card--quota .join-modal-body { flex: 1 1 auto; min-width: 0; padding: 8px 24px 24px; gap: 16px; }
    .join-quota-help { display: inline-flex; }
    .join-quota-help-card {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 9001;
        align-items: center;
        justify-content: center;
        padding: 16px 28px;
        background: rgba(10, 11, 13, 0.65);
    }
    .join-quota-help-card.show { display: flex; }
    .join-quota-help-inner {
        width: 100%;
        max-width: 334px;
        gap: 16px;
        padding: 0 0 24px;
        border: 0;
        border-radius: 20px;
        background: var(--join-modal-bg, rgba(22, 25, 34, 0.92));
        overflow: hidden;
    }
    body.light-mode .join-quota-help-inner { background: var(--join-modal-bg); }
    .join-quota-help-header { padding: 4px 16px 4px 4px; }
    .join-quota-help-title { font-size: 14px; line-height: 20px; }
    .join-quota-help-close { display: flex; width: 44px; height: 44px; background: transparent; }
    /* mobile order: image, then text */
    .join-quota-help-img { order: 1; width: 320px; max-width: calc(100% - 14px); margin: 0 auto; border-radius: 8px; }
    .join-quota-help-text { order: 2; padding: 0 16px; font-size: 12px; line-height: 19px; }
}

@media (max-width: 576px) {
    .join-modal-card--quota { max-width: 334px; border-radius: 20px; }
    .join-modal-card--quota .join-modal-header { padding: 4px; }
    .join-modal-card--quota .join-modal-title { font-size: 14px; line-height: 20px; }
    .join-modal-card--quota .join-modal-desc { font-size: 14px; line-height: 20px; }
    .join-modal-card--quota .join-quota-summary { gap: 16px; }
    .join-modal-card--quota .join-modal-info { font-size: 11px; line-height: 14px; }
}

@media (max-width: 576px) {
    .join-modal-card:not(.join-modal-card--quota) { border-radius: 20px; }
    .join-price-number { font-size: 22px; }
}
</style>

@if(auth()->check() && !$competition->is_team)
<script>
(function () {
    const basePrice     = {{ (int) $competition->price() }};
    const quotaPrices   = @json($quotaPrices);     // price of each extra جایگاه, in order
    const ownedTickets  = {{ (int) $competition->checkRetries() }};
    const userWallet    = {{ (int) $userWallet }};      // main wallet only
    const usableGift    = {{ (int) ($usableGift ?? 0) }};      // gift money allowed on this competition
    const hasQuota      = quotaPrices.length > 0;
    const exhaustedMsg  = 'سهمیه شما برای این مسابقه به پایان رسیده است';

    // Price of each purchasable جایگاه. A first-time buyer pays the entry price for the first one
    // and quotaPrices[i] for each extra; someone already registered can buy their next ones (any number, together).
    const unitPrices = ownedTickets === 0
        ? [basePrice].concat(quotaPrices)
        : quotaPrices.slice(ownedTickets - 1);
    let quotaCount = 1;

    const fmt = n => Number(n).toLocaleString('en-US');

    let discountValue = 0;

    function currentTotal() {
        return unitPrices.slice(0, quotaCount).reduce((a, b) => a + b, 0);
    }

    // What the user actually pays once an applied organizer code is taken off
    function payableTotal() {
        return Math.max(currentTotal() - discountValue, 0);
    }

    function renderPrice() {
        const total = payableTotal();
        document.getElementById('joinFinalPrice').textContent = fmt(total);

        const original = document.getElementById('joinOriginalPrice');
        if (original) {
            original.style.display = discountValue > 0 ? '' : 'none';
            original.textContent = fmt(currentTotal());
        }
        const discountRow = document.getElementById('joinDiscountRow');
        if (discountRow) {
            discountRow.style.display = discountValue > 0 ? '' : 'none';
            document.getElementById('joinDiscountAmount').textContent = fmt(Math.min(discountValue, currentTotal()));
        }

        if (hasQuota) {
            const shownCount = unitPrices.length ? quotaCount : 0;
            document.getElementById('joinQuotaCount').textContent = shownCount.toLocaleString('fa-IR');
            document.getElementById('joinSummaryCount').textContent = shownCount.toLocaleString('fa-IR');
            document.getElementById('joinQuotaDec').disabled = quotaCount <= 1;
            document.getElementById('joinQuotaInc').disabled = quotaCount >= unitPrices.length;

            const shown = unitPrices.slice(0, quotaCount);
            const uniform = shown.every(p => p === shown[0]);
            document.getElementById('joinSummaryUnitLabel').textContent =
                uniform ? 'هزینه هر جایگاه' : 'هزینه جایگاه ' + quotaCount.toLocaleString('fa-IR');
            document.getElementById('joinSummaryUnit').textContent = fmt(shown[shown.length - 1] || 0);
        }

        // Wallets that cover the total pay it all; otherwise they pay what they can
        // and the rest goes through the gateway (combined payment)
        const spendable = userWallet + Math.min(usableGift, total);
        const coversTotal = spendable >= total;
        const canUseWallet = coversTotal || spendable > 0;
        const check = document.getElementById('walletPayCheck');
        if (canUseWallet && check.disabled) check.checked = true;
        if (!canUseWallet) check.checked = false;
        check.disabled = !canUseWallet;
        const balance = document.getElementById('joinWalletBalance');
        balance.classList.toggle('join-wallet-balance--ok', coversTotal);
        balance.classList.toggle('join-wallet-balance--low', !coversTotal);
        renderWalletSplit();
    }

    function renderWalletSplit() {
        const total = payableTotal();
        const split = document.getElementById('joinWalletSplit');
        // same order as the server: gift wallet first, then the main wallet, then the gateway
        const fromGift = Math.min(usableGift, total);
        const fromWallet = Math.min(userWallet, total - fromGift);
        const online = total - fromGift - fromWallet;
        const check = document.getElementById('walletPayCheck');
        const restriction = document.getElementById('joinGiftRestriction');
        if (restriction) {
            restriction.hidden = total <= usableGift || (!check.checked && !check.disabled);
        }
        const combined = check.checked && online > 0 && fromGift + fromWallet > 0;
        split.style.display = combined ? '' : 'none';
        if (combined) {
            const parts = [];
            if (fromWallet > 0) parts.push(fmt(fromWallet) + ' تومان از کیف پول');
            if (fromGift > 0) parts.push(fmt(fromGift) + ' تومان از کیف پول هدیه');
            split.textContent = parts.join(' و ') + ' کسر و ' + fmt(online) + ' تومان (به‌علاوه کارمزد درگاه) آنلاین پرداخت می‌شود.';
        }
    }

    document.getElementById('walletPayCheck').addEventListener('change', renderWalletSplit);

    window.changeQuota = function (delta) {
        quotaCount = Math.min(Math.max(quotaCount + delta, 1), Math.max(unitPrices.length, 1));
        renderPrice();
    };

    window.toggleQuotaHelp = function (show) {
        const help = document.getElementById('joinQuotaHelp');
        if (help) help.classList.toggle('show', show);
    };

    // Online competition + no saved platform ID: ask for it (and confirm it) before the payment modal
    const needsGameId = {{ $needsGameIdView ? 'true' : 'false' }};
    const needsDisplayName = {{ $needsNameView ? 'true' : 'false' }};
    let platformId = '';
    let displayName = '';
    let infoConfirmed = false;

    window.closeGameIdModal = function () {
        const m = document.getElementById('gameIdModal');
        if (m) m.style.display = 'none';
        document.body.style.overflow = '';
    };

    function showGameIdError(msg) {
        const e = document.getElementById('gameIdError');
        e.textContent = msg || '';
        e.style.display = msg ? '' : 'none';
    }

    function openGameIdModal(errorMsg) {
        document.getElementById('gameIdStepInput').style.display = '';
        document.getElementById('gameIdStepConfirm').style.display = 'none';
        const gi = document.getElementById('gameIdInput'); if (gi) gi.value = platformId;
        const ni = document.getElementById('displayNameInput'); if (ni) ni.value = displayName;
        showGameIdError(errorMsg);
        document.getElementById('gameIdModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
        (document.getElementById('displayNameInput') || document.getElementById('gameIdInput')).focus();
    }

    window.submitGameIdStep = function () {
        const nameEl = document.getElementById('displayNameInput');
        const idEl = document.getElementById('gameIdInput');
        const name = nameEl ? nameEl.value.trim() : '';
        const value = needsGameId && idEl ? idEl.value.trim() : '';
        if (needsDisplayName && (name.length < 2 || name === 'کاربرمهمان')) { showGameIdError('لطفاً یک نام نمایشی معتبر وارد کنید'); return; }
        if (needsGameId && value.length < 3) { showGameIdError('لطفاً آی‌دی معتبر خود را وارد کنید'); return; }

        const goConfirm = () => {
            showGameIdError('');
            document.getElementById('nameConfirmRow').style.display = needsDisplayName ? '' : 'none';
            document.getElementById('nameConfirmValue').textContent = name;
            document.getElementById('gameIdConfirmRow').style.display = needsGameId ? '' : 'none';
            document.getElementById('gameIdConfirmValue').textContent = value;
            document.getElementById('gameIdStepInput').style.display = 'none';
            document.getElementById('gameIdStepConfirm').style.display = '';
        };
        if (!needsGameId) { goConfirm(); return; }

        const btn = document.getElementById('gameIdNextBtn');
        btn.disabled = true;
        fetch('{{ route('competitions.single.platform-id-check', $competition->id) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ platformId: value }),
        })
        .then(r => r.json())
        .then(data => {
            if (!data.ok) { showGameIdError(data.msg || 'آی‌دی معتبر نیست'); return; }
            goConfirm();
        })
        .catch(() => showGameIdError('خطا در اتصال به سرور'))
        .finally(() => { btn.disabled = false; });
    };

    window.editGameId = function () {
        document.getElementById('gameIdStepConfirm').style.display = 'none';
        document.getElementById('gameIdStepInput').style.display = '';
        document.getElementById('gameIdInput').focus();
    };

    window.confirmGameId = function () {
        platformId = needsGameId ? document.getElementById('gameIdConfirmValue').textContent.trim() : '';
        displayName = needsDisplayName ? document.getElementById('nameConfirmValue').textContent.trim() : '';
        infoConfirmed = true;
        closeGameIdModal();
        window.openJoinModal();
    };

    window.openJoinModal = function () {
        if ((needsGameId || needsDisplayName) && !infoConfirmed) { openGameIdModal(); return; }
        document.getElementById('joinCompetitionModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
        resetModal();
    };

    window.closeJoinModal = function () {
        document.getElementById('joinCompetitionModal').style.display = 'none';
        document.body.style.overflow = '';
    };

    window.handleOverlayClick = function (e) {
        if (e.target === document.getElementById('joinCompetitionModal')) closeJoinModal();
    };

    window.showDiscountInput = function () {
        document.getElementById('joinDiscountBtn').style.display = 'none';
        document.getElementById('joinDiscountToggle').style.display = 'flex';
        document.getElementById('joinDiscountInput').focus();
    };

    window.cancelDiscount = function () {
        document.getElementById('joinDiscountToggle').style.display = 'none';
        document.getElementById('joinDiscountBtn').style.display = 'inline-flex';
        document.getElementById('joinDiscountInput').value = '';
        discountValue = 0;
        renderPrice();
    };

    window.applyDiscount = function () {
        const code = document.getElementById('joinDiscountInput').value.trim();
        if (!code) return;

        const params = new URLSearchParams({ name: code, amount: currentTotal(), competition_id: {{ $competition->id }} });
        fetch('{{ route('dashboard.checkoff') }}?' + params.toString(), {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                discountValue = Number(data.value) || 0;
                showAppliedDiscount(code);
                renderPrice();
            } else {
                showDashToast('error', data.msg || 'کد تخفیف نامعتبر است');
            }
        })
        .catch(() => showDashToast('error', 'خطا در بررسی کد تخفیف'));
    };

    function showAppliedDiscount(code) {
        document.getElementById('joinDiscountToggle').style.display = 'none';
        document.getElementById('joinDiscountBtn').style.display = 'none';
        const applied = document.getElementById('joinDiscountApplied');
        applied.style.display = 'flex';
        document.getElementById('joinDiscountMsg').textContent = 'کد تخفیف ' + code + ' اعمال شد.';
    }

    window.submitJoinCompetition = function () {
        const btn = document.getElementById('joinSubmitBtn');
        btn.disabled = true;
        btn.textContent = 'در حال پردازش...';

        const useWallet = document.getElementById('walletPayCheck').checked;
        const discountInput = document.getElementById('joinDiscountInput');
        const couponCode = discountInput.value.trim();

        // Goes through the competition "ticket" action (BuyTicketCommand), which validates the
        // quota and computes the amount server-side. retries = extra جایگاه on top of the first.
        const payload = {
            action: 'ticket',
            wallet: useWallet ? 1 : 0,
            retries: Math.max(quotaCount - 1, 0),
        };
        if (couponCode) payload.coupon = couponCode;
        if (needsGameId && platformId) payload.platformId = platformId;
        if (needsDisplayName && displayName) payload.displayName = displayName;

        fetch('{{ route('competitions.single.action', $competition->id) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        })
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                // Only a gateway RedirectionForm carries method/inputs; wallet and free orders
                // also return an `action` (a GET page), which must not be POSTed to.
                if (data.result && data.result.action && data.result.inputs) {
                    // redirect to payment gateway
                    const form = data.result;
                    const f = document.createElement('form');
                    f.method = form.method || 'POST';
                    f.action = form.action || '';
                    Object.entries(form.inputs || {}).forEach(([k, v]) => {
                        const i = document.createElement('input');
                        i.type = 'hidden'; i.name = k; i.value = v;
                        f.appendChild(i);
                    });
                    document.body.appendChild(f);
                    f.submit();
                } else {
                    closeJoinModal();
                    showDashToast('success', data.msg || 'با موفقیت ثبت نام شدید!');
                    setTimeout(() => location.reload(), 1500);
                }
            } else {
                showDashToast('error', data.msg || 'خطا در پرداخت');
                if (needsGameId && /آی‌دی/.test(data.msg || '')) {
                    infoConfirmed = false;
                    closeJoinModal();
                    openGameIdModal(data.msg);
                }
                btn.disabled = false;
                btn.textContent = 'پرداخت و ثبت نام';
            }
        })
        .catch(() => {
            showDashToast('error', 'خطا در اتصال به سرور');
            btn.disabled = false;
            btn.textContent = 'پرداخت و ثبت نام';
        });
    };

    function resetModal() {
        quotaCount = 1;
        discountValue = 0;
        toggleQuotaHelp(false);
        renderPrice();
        document.getElementById('joinDiscountInput').value = '';
        document.getElementById('joinDiscountToggle').style.display = 'none';
        document.getElementById('joinDiscountBtn').style.display = 'inline-flex';
        document.getElementById('joinDiscountApplied').style.display = 'none';
        const btn = document.getElementById('joinSubmitBtn');
        btn.disabled = unitPrices.length === 0;
        btn.textContent = unitPrices.length === 0 ? exhaustedMsg : 'پرداخت و ثبت نام';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeJoinModal();
    });
})();
</script>
@endif

@if(!$competition->is_online)
<div id="mapModal" class="map-modal-overlay" style="display:none;" onclick="if(event.target===this)closeMapModal()">
    <div class="map-modal-card">
        <div class="map-modal-header">
            <span class="map-modal-title">موقعیت مسابقه روی نقشه</span>
            <button type="button" class="map-modal-close" onclick="closeMapModal()">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="M15 5L5 15M5 5L15 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            </button>
        </div>
        <div id="mapContainer" style="width:100%;height:380px;z-index:1;"></div>
        <div class="map-modal-footer" style="padding:12px 20px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;border-top:1px solid rgba(255,255,255,0.08);">
            <span style="font-size:13px;color:var(--text-color-muted, #9ca3af);">مسیریابی با:</span>
            <div style="display:flex;gap:8px;">
                <a id="navGoogle" href="https://www.google.com/maps?q={{ $mapLat }},{{ $mapLng }}" target="_blank" rel="noopener noreferrer" style="background:rgba(255,255,255,0.08);color:#fff;font-size:12px;border-radius:8px;padding:6px 14px;text-decoration:none;">گوگل مپ</a>
                <a id="navNeshan" href="https://nshn.ir/?lat={{ $mapLat }}&lng={{ $mapLng }}" target="_blank" rel="noopener noreferrer" style="background:rgba(255,255,255,0.08);color:#fff;font-size:12px;border-radius:8px;padding:6px 14px;text-decoration:none;">نشان</a>
                <a id="navBalad" href="https://balad.ir/location?latitude={{ $mapLat }}&longitude={{ $mapLng }}" target="_blank" rel="noopener noreferrer" style="background:rgba(255,255,255,0.08);color:#fff;font-size:12px;border-radius:8px;padding:6px 14px;text-decoration:none;">بلد</a>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('assets/js/leaflet.min.js') }}"></script>
<script>
(function () {
    var mapInstance = null;
    var markerInstance = null;

    window.openMapModal = function (lat, lng) {
        lat = parseFloat(lat) || 35.6892;
        lng = parseFloat(lng) || 51.3890;

        var modal = document.getElementById('mapModal');
        if (!modal) return;
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';

        var navGoogle = document.getElementById('navGoogle');
        if (navGoogle) navGoogle.href = 'https://www.google.com/maps?q=' + lat + ',' + lng;
        var navNeshan = document.getElementById('navNeshan');
        if (navNeshan) navNeshan.href = 'https://nshn.ir/?lat=' + lat + '&lng=' + lng;
        var navBalad = document.getElementById('navBalad');
        if (navBalad) navBalad.href = 'https://balad.ir/location?latitude=' + lat + '&longitude=' + lng;

        if (typeof L === 'undefined') {
            setTimeout(function () { window.openMapModal(lat, lng); }, 200);
            return;
        }

        if (!mapInstance) {
            mapInstance = L.map('mapContainer', {
                center: [lat, lng],
                zoom: 15,
                zoomControl: true
            });

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(mapInstance);

            var pinHtml = '<div style="background:#f10039;width:32px;height:32px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);display:flex;align-items:center;justify-content:center;box-shadow:0 4px 12px rgba(241,0,57,0.5);border:2px solid #fff;"><div style="width:10px;height:10px;background:#fff;border-radius:50%;transform:rotate(45deg);"></div></div>';
            var customIcon = L.divIcon({
                className: 'custom-map-pin',
                html: pinHtml,
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            });

            markerInstance = L.marker([lat, lng], { icon: customIcon }).addTo(mapInstance);
        } else {
            mapInstance.setView([lat, lng], 15);
            if (markerInstance) {
                markerInstance.setLatLng([lat, lng]);
            }
        }

        setTimeout(function () {
            if (mapInstance) mapInstance.invalidateSize();
        }, 100);
        setTimeout(function () {
            if (mapInstance) {
                mapInstance.invalidateSize();
                mapInstance.setView([lat, lng], 15);
            }
        }, 300);
    };

    window.closeMapModal = function () {
        var modal = document.getElementById('mapModal');
        if (modal) modal.style.display = 'none';
        document.body.style.overflow = '';
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeMapModal();
    });
})();
</script>
@endif

@endsection
