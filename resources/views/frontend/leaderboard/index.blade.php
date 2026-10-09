@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.layouts.master')
@section('title', "برترین بازیکنان")

@section('content')

    <style>
        :root {
            --lb-font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF"), YekanBakh, "Vazirmatn", sans-serif;
            --lb-bg-canvas: #0a0b0d;
            --lb-bg-row: rgba(241, 0, 57, 0.05);
            --lb-border-row: var(--chat-border, rgba(255, 255, 255, 0.08));
            --lb-text-primary: #FFFFFF;
            --lb-text-muted: #94979C;
            --lb-text-coin: #FBBF24;
            --platform-top-stop1: #231115;
            --platform-top-stop2: #381F25;
            --ring-outer-glow: rgba(227, 240, 113, 0.3);
            --ring-gold-outer: rgba(255, 215, 0, 0.5);
            --ring-gold-inner: #FFD700;
            --ring-gold-glow: rgba(227, 240, 113, 0.3);
            --ring-silver-outer: #C0C0C0;
            --ring-silver-inner: #C0C0C0;
            --ring-silver-glow: rgba(192, 192, 192, 0.3);
            --ring-bronze-outer: #CD7F32;
            --ring-bronze-inner: #CD7F32;
            --ring-bronze-glow: rgba(205, 127, 50, 0.3);
            --cta-dots-color: rgba(255, 255, 255, 0.22);
        }

        body {
            background-color: var(--lb-bg-canvas);
            color: var(--lb-text-primary);
            font-family: var(--lb-font-family) !important;
            overflow-x: hidden;
            overflow-x: clip;
            max-width: 100vw;
            width: 100%;
        }

        /* ---- Best Players Section: Background & Glow Architecture ---- */
        section.best-players {
            position: relative;
            overflow: hidden;
            background-color: #0a0b0d;
            padding-bottom: 60px;
        }

        .best-players-green-glow {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 599px;
            pointer-events: none;
            z-index: 0;
        }
        .best-players-green-glow::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: var(--game-banner-url, url('/assets/img/leaderboard.jpg'));
            background-size: cover;
            background-position: top center;
            background-repeat: no-repeat;
            opacity: 0.1;
        }
        .best-players-green-glow::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(10, 11, 13, 0) 0%, #0a0b0d 100%);
        }

        /* Figma node 1:1460 — red radial glow behind title */
        .bp-title-glow-wrap {
            position: absolute;
            top: 80px;
            left: 50%;
            transform: translateX(-50%);
            width: 988px;
            height: 109px;
            pointer-events: none;
            z-index: 0;
            overflow: visible;
        }
        @media (max-width: 1024px) {
            .bp-title-glow-wrap {
                width: 90vw;
            }
        }
        .bp-title-glow-img {
            position: absolute;
            top: -150.46%;
            left: -16.6%;
            width: 133.2%;
            height: 400.92%;
            display: block;
            max-width: none;
            pointer-events: none;
        }

        /* Figma Green Ambient Glow — Desktop node 438-79991 (Dark) / 438-85090 (Light) */
        .lb-ambient-green-glow {
            position: absolute;
            top: -60px;
            left: 50%;
            transform: translateX(-50%);
            width: 1512px;
            height: 1800px;
            background-image: url('/assets/img/leaderboard-green-glow.svg');
            background-repeat: no-repeat;
            background-position: center top;
            background-size: 1512px 1800px;
            pointer-events: none;
            z-index: 0;
            opacity: 0.85;
            filter: blur(50px);
            -webkit-filter: blur(50px);
            transform-style: preserve-3d;
            backface-visibility: hidden;
            will-change: transform, opacity;
        }
        @media (max-width: 768px) {
            .lb-ambient-green-glow {
                top: -30px;
                width: 750px;
                height: 900px;
                background-size: 750px 900px;
                opacity: 0.75;
                filter: blur(35px);
                -webkit-filter: blur(35px);
            }
        }

        section.best-players > .container {
            position: relative;
            z-index: 1;
        }

        /* Header UI Elements */
        .leaderboard-header {
            text-align: center;
            margin-top: 40px;
            margin-bottom: 30px;
            position: relative;
            z-index: 100;
        }
        .leaderboard-title {
            font-size: 64px;
            background: linear-gradient(90deg, #FFFFFF 0%, #868686 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
            font-weight: 900;
            font-family: var(--lb-font-family);
            margin-bottom: 25px;
            text-shadow: 0 2px 12px rgba(0, 0, 0, 0.15);
        }
        @media (max-width: 1024px) {
            .leaderboard-title { font-size: 42px; }
        }
        @media (max-width: 768px) {
            .leaderboard-title { font-size: 32px; }
        }

        /* Filter Controls & Glassmorphic Search */
        .search-container {
            max-width: 800px;
            margin: 0 auto 20px auto;
            position: relative;
        }
        .search-input {
            width: 100%;
            height: 44px;
            background: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            border-radius: 12px !important;
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.22), 0 4px 16px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(12px) saturate(180%);
            -webkit-backdrop-filter: blur(12px) saturate(180%);
            color: #FFFFFF !important;
            padding: 8px 48px 8px 16px;
            font-size: 15px;
            font-family: var(--lb-font-family);
            font-weight: 400;
            line-height: 24px;
            transition: all 0.2s ease;
            outline: none;
        }
        .search-input::placeholder {
            color: rgba(255, 255, 255, 0.60);
            font-family: var(--lb-font-family);
        }
        .search-input:hover {
            background: rgba(255, 255, 255, 0.12) !important;
            border-color: rgba(255, 255, 255, 0.28) !important;
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.3), 0 6px 20px rgba(0, 0, 0, 0.25);
        }
        .search-input:focus {
            background: rgba(255, 255, 255, 0.14) !important;
            border-color: rgba(255, 255, 255, 0.38) !important;
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.35), 0 0 0 3px rgba(255, 255, 255, 0.1), 0 8px 24px rgba(0, 0, 0, 0.3) !important;
            outline: none;
            color: #FFFFFF !important;
        }
        .search-icon {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.65);
            font-size: 1.1rem;
            cursor: pointer;
            transition: color 0.2s ease;
        }
        .search-container:hover .search-icon {
            color: #FFFFFF;
        }

        /* ---- Custom Glassmorphic Select Component ---- */
        .lb-select-wrapper {
            position: relative;
            width: 100%;
        }
        .lb-select-trigger {
            width: 100%;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 16px;
            gap: 8px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 12px;
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.22), 0 4px 16px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(12px) saturate(180%);
            -webkit-backdrop-filter: blur(12px) saturate(180%);
            color: rgba(255, 255, 255, 0.85);
            font-family: var(--lb-font-family);
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-align: right;
            transition: all 0.2s ease;
            outline: none;
        }
        .lb-select-trigger:hover,
        .lb-select-wrapper.is-open .lb-select-trigger {
            background: rgba(255, 255, 255, 0.14);
            border-color: rgba(255, 255, 255, 0.32);
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.3), 0 6px 20px rgba(0, 0, 0, 0.3);
            color: #FFFFFF;
        }
        .lb-select-label {
            flex: 1;
            text-align: right;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .lb-select-chevron {
            flex-shrink: 0;
            width: 16px;
            height: 16px;
            transition: transform 0.25s ease;
            color: rgba(255, 255, 255, 0.65);
        }
        .lb-select-wrapper.is-open .lb-select-chevron {
            transform: rotate(180deg);
            color: #FFFFFF;
        }
        .lb-select-menu {
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            left: 0;
            background: rgba(18, 20, 26, 0.98);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 14px;
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.8), inset 0 1px 1px 0 rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            z-index: 9999;
            max-height: 250px;
            overflow-y: auto;
            padding: 6px;
            display: none;
            animation: lbSelectFadeIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .lb-select-wrapper.is-open .lb-select-menu {
            display: block;
        }
        .lb-select-wrapper.is-open .lb-select-menu {
            display: block;
        }
        @keyframes lbSelectFadeIn {
            from {
                opacity: 0;
                transform: translateY(-6px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .lb-select-option {
            padding: 10px 14px;
            font-size: 14px;
            font-weight: 400;
            color: rgba(255, 255, 255, 0.8);
            border-radius: 8px;
            cursor: pointer;
            text-align: right;
            transition: background 0.15s ease, color 0.15s ease;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .lb-select-option:hover {
            background: rgba(255, 255, 255, 0.10);
            color: #FFFFFF;
        }
        .lb-select-option.is-active {
            background: rgba(241, 0, 57, 0.15);
            color: #F10039;
            font-weight: 700;
        }
        .lb-select-menu::-webkit-scrollbar {
            width: 5px;
        }
        .lb-select-menu::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
        }
        .lb-select-menu::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.35);
        }

        /* ---- Podium (Top 3) Architecture ---- */
        .podium-container {
            margin-top: 70px;
            margin-bottom: 50px;
            position: relative;
            z-index: 2;
        }
        .podium-green-glow {
            position: absolute;
            top: 40%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 900px;
            height: 480px;
            border-radius: 50%;
            background: radial-gradient(ellipse at center, rgba(0, 180, 66, 0.32) 0%, rgba(0, 180, 66, 0.12) 45%, transparent 70%);
            filter: blur(50px);
            pointer-events: none;
            z-index: 0;
        }
        .platform-box {
            position: relative;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            z-index: 1;
        }
        .avatar-wrapper-box {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 25px;
            z-index: 3;
        }

        /* Avatar Card & Ring System (exact match with _best_players reference) */
        .avatar-card {
            position: relative;
            display: block;
            width: 130px;
            height: 130px;
            border-radius: 50%;
            text-decoration: none;
            flex-shrink: 0;
            transition: transform 0.3s ease;
        }

        .avatar-aura {
            position: absolute;
            inset: 0;
            border-radius: 50%;
            pointer-events: none;
            z-index: 2;
        }
        .avatar-aura::before,
        .avatar-aura::after {
            content: "";
            position: absolute;
            border-radius: 50%;
        }

        /* Rank Color Variables */
        .rank-gold   { --ring-outer: var(--ring-gold-outer);   --ring-inner: var(--ring-gold-inner);   --ring-glow: var(--ring-gold-glow); }
        .rank-silver { --ring-outer: var(--ring-silver-outer); --ring-inner: var(--ring-silver-inner); --ring-glow: var(--ring-silver-glow); }
        .rank-bronze { --ring-outer: var(--ring-bronze-outer); --ring-inner: var(--ring-bronze-inner); --ring-glow: var(--ring-bronze-glow); }

        /* Outer ring — solid metallic band + shared warm ambient bloom (Figma 438:80159/80142/80122) */
        .avatar-aura::before {
            inset: 0;
            border: 6px solid var(--ring-outer);
            box-shadow: 0 4px 55px 10px var(--ring-outer-glow);
        }

        /* Inner ring — solid metallic band + rank-tinted glow (Figma 438:80160/80140/80121) */
        .avatar-aura::after {
            inset: 8px;
            border: 6px solid var(--ring-inner);
            box-shadow: 0 4px 55px 10px var(--ring-glow);
        }

        .avatar-image {
            position: absolute;
            inset: 14px;
            border-radius: 50%;
            overflow: hidden;
            display: block;
            z-index: 1;
        }
        .avatar-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .player-name {
            font-size: 1.25rem;
            font-weight: 700;
            font-family: var(--lb-font-family);
            margin-bottom: 15px;
            color: var(--lb-text-primary);
            z-index: 3;
            text-align: center;
        }
        .player-name a {
            color: var(--lb-text-primary) !important;
        }

        /* 3D Isometric Platform Block Structures */
        .podium-block {
            position: relative;
            width: 100%;
            z-index: 1;
        }
        .podium-svg-top {
            width: 100%;
            height: 33px;
            display: block;
            margin-bottom: -1px;
        }
        .podium-block-front {
            background: linear-gradient(180deg, #392025 0%, #23181A 37.37%, #0A0B0D 82.23%);
            height: 240px;
            width: 100%;
            text-align: center;
            border-radius: 0 0 8px 8px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.10);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px 10px;
        }
        .platform-rank-2 .podium-block-front,
        .platform-rank-3 .podium-block-front {
            height: 200px;
        }
        .podium-block-front hr {
            margin-top: 0;
            margin-bottom: 0;
            border-color: rgba(255, 255, 255, 0.1);
        }

        .medal-badge {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .medal-badge img {
            width: 47px;
            height: auto;
        }

        .podium-wins-text {
            font-size: 15px;
            font-weight: 700;
            font-family: var(--lb-font-family);
            color: #FFFFFF;
        }

        /* Score Component (Podium) */
        .podium-block-front .score {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 24px !important;
            line-height: 32px;
            direction: ltr;
            margin: 0;
        }
        .podium-block-front .score .score-number {
            background: linear-gradient(90deg, #E3F071 0%, #B9CD07 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            font-family: var(--lb-font-family);
            font-weight: 800;
            font-size: 24px;
        }
        .podium-block-front .score .score-coin {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
            display: inline-block;
            vertical-align: middle;
            -webkit-text-fill-color: initial;
        }
        .podium-points-label {
            font-size: 14px;
            color: #FFFFFF;
            font-family: var(--lb-font-family);
        }

        /* ---- Leaderboard Table List ---- */
        .best-players-list-glow {
            position: relative;
            z-index: 1;
        }
        .best-players-list-glow::before {
            content: none;
        }

        .leaderboard-wrapper {
            max-width: 1000px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        /* Column Width Constraints — Strict Alignment (8% | 32% | 20% | 20% | 20%) */
        .lb-col-rank {
            width: 45px;
            flex: 0 0 45px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .lb-col-user {
            flex: 1 1 auto;
            min-width: 0;
            text-align: right;
        }
        .lb-col-followers {
            width: 120px;
            flex: 0 0 120px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .lb-col-wins {
            width: 90px;
            flex: 0 0 90px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .lb-col-points {
            width: 110px;
            flex: 0 0 110px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Table Header */
        .lb-header {
            color: var(--lb-text-muted);
            font-size: 14px;
            font-weight: 500;
            font-family: var(--lb-font-family);
            padding: 0 24px 12px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
        }
        .lb-heading {
            font-family: var(--lb-font-family);
            font-size: 14px;
            font-weight: 450;
            line-height: 20px;
            color: var(--lb-text-muted);
        }
        .lb-heading.lb-col-rank {
            text-align: center;
            justify-content: center;
        }
        .lb-heading.lb-col-user {
            text-align: right;
            padding-right: 4px;
        }
        .lb-heading.lb-col-followers {
            text-align: center;
            justify-content: center;
        }
        .lb-heading.lb-col-wins {
            text-align: center;
            justify-content: center;
        }
        .lb-heading.lb-col-points {
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        /* Table Row */
        .lb-row {
            display: flex;
            align-items: center;
            background-color: var(--lb-bg-row) !important;
            border: 1px solid var(--lb-border-row) !important;
            border-radius: 10px !important;
            padding: 10px 24px !important;
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            box-shadow: var(--chat-3d-shadow);
            margin-bottom: 8px;
            transition: background-color 0.15s ease-in-out, transform 0.15s ease-in-out;
            cursor: pointer;
            text-decoration: none;
        }
        .lb-row:hover {
            background-color: rgba(241, 0, 57, 0.09) !important;
            transform: translateY(-1px);
        }

        /* Rank Column */
        .rank-num {
            font-family: var(--lb-font-family);
            font-weight: 700;
            font-size: 15px;
            color: #FFFFFF;
        }
        .rank-arrow {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }

        /* User Profile & Name */
        .avatar-img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }
        .user-info {
            line-height: 1.35;
        }
        .user-name {
            font-size: 0.9rem;
            font-weight: 600;
            font-family: var(--lb-font-family);
        }
        .user-name-link {
            display: inline-flex;
            flex-direction: row;
            align-items: center;
            gap: 5px;
            color: #FFFFFF !important;
            direction: rtl;
        }
        .player-display-name {
            display: inline-block;
            font-family: var(--lb-font-family);
            font-weight: 600;
            max-width: 220px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .user-name-link .icon-blue-tick {
            color: #1570ef;
            font-size: 14px;
            flex-shrink: 0;
            display: inline-block;
            vertical-align: middle;
        }
        .user-tag {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.60);
            font-family: var(--lb-font-family);
            direction: ltr;
            text-align: right;
        }

        /* Metrics Styling */
        .metric-value {
            font-size: 0.9rem;
            font-weight: 500;
            font-family: var(--lb-font-family);
            color: #FFFFFF;
        }

        /* Points Capsule Badge */
        .points-badge {
            background: #161213;
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 8px;
            padding: 6px 10px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            direction: ltr;
            transition: all 0.2s ease;
        }
        .coin-value {
            font-size: 14px;
            font-weight: 600;
            color: #FFFFFF;
            font-family: var(--lb-font-family);
            line-height: 20px;
        }
        .badge-coin {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
            display: inline-block;
        }

        /* ---- Glassmorphism Pagination (Figma 438-79995) ---- */
        .pagination-wrapper {
            position: relative;
            z-index: 2;
        }
        .lb-pagination {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 24px 0 0 0;
            list-style: none;
            margin: 0 auto;
            background: transparent;
            border: none;
            box-shadow: none;
            direction: rtl;
        }
        .lb-page-item {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .lb-page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            min-width: 40px;
            padding: 0;
            border-radius: 12px;
            background: transparent;
            border: 1px solid transparent;
            color: rgba(255, 255, 255, 0.75);
            font-family: var(--lb-font-family);
            font-size: 16px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            cursor: pointer;
        }
        .lb-page-link:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.16);
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.2), 0 4px 12px rgba(0, 0, 0, 0.15);
            color: #FFFFFF;
            transform: translateY(-1px);
        }
        .lb-page-item.active .lb-page-link {
            background: rgba(255, 255, 255, 0.10);
            border: 1px solid rgba(255, 255, 255, 0.22);
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.3), 0 4px 14px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            color: #FFFFFF;
            font-weight: 700;
        }
        .lb-page-nav .lb-page-link {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.22), 0 4px 12px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            color: rgba(255, 255, 255, 0.85);
        }
        .lb-page-nav .lb-page-link:hover {
            background: rgba(255, 255, 255, 0.14);
            border-color: rgba(255, 255, 255, 0.28);
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.32), 0 6px 16px rgba(0, 0, 0, 0.25);
            color: #FFFFFF;
        }
        .lb-page-item.disabled .lb-page-link {
            opacity: 0.35;
            cursor: not-allowed;
            pointer-events: none;
            box-shadow: none;
        }
        .lb-page-dots .lb-page-link {
            background: transparent;
            border-color: transparent;
            box-shadow: none;
            cursor: default;
            min-width: 24px;
            color: rgba(255, 255, 255, 0.5);
        }

        /* ---- CTA Section (Active Homepage CTA Styles) ---- */
        .cta-section-wrapper {
            position: relative;
            overflow: hidden;
            background-color: #0E1311;
            height: 500px;
            background-image: url("{{ asset('assets/img/leaderboard_cta.png') }}");
            background-size: cover;
            background-position: left center;
            background-repeat: no-repeat;
            border: 1px solid rgba(255, 255, 255, 0.04);
            padding: 60px 40px;
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.3s;
        }
        .cta-section-wrapper::before,
        .cta-section-wrapper::after {
            content: "";
            position: absolute;
            width: 300px;
            height: 200px;
            z-index: 2;
            pointer-events: none;
            background-image: radial-gradient(var(--cta-dots-color, rgba(255, 255, 255, 0.15)) 1.2px, transparent 1.2px);
            background-size: 14px 14px;
        }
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
            background-image: radial-gradient(var(--cta-dots-color, rgba(255, 255, 255, 0.15)) 1.2px, transparent 1.2px);
            background-size: 14px 14px;
        }
        .cta-section-wrapper::before { top: 20px; right: 20px; }
        .cta-section-wrapper::after { top: 20px; left: 20px; }
        .cta-corner-dots-bottom::before { bottom: 20px; right: 20px; }
        .cta-corner-dots-bottom::after { bottom: 20px; left: 20px; }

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
            font-family: var(--lb-font-family);
        }
        .cta-content-box h2 {
            font-size: 48px;
        }
        @media (min-width: 992px) {
            .cta-content-box h2 {
                font-size: 64px;
            }
        }
        .btn-cta-create {
            border-radius: 12px;
            border: 2px solid rgba(255, 255, 255, 0.40);
            background: linear-gradient(180deg, #F10039 0%, #8B0021 100%);
            box-shadow: 0 1px 1px 0 rgba(0, 0, 0, 0.16), 0 0 1px 0 #B7B7B7, 0 4px 12px 0 rgba(116, 116, 116, 0.24);
            color: #FFFFFF !important;
            font-weight: 700;
            padding: 14px 32px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-family: var(--lb-font-family);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-cta-create:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(233, 30, 99, 0.35);
        }
        .btn-cta-white {
            background-color: #f4f4f4;
            color: #000000 !important;
            border: none;
            padding: 14px 24px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: var(--lb-font-family);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-cta-white:hover {
            background-color: #FFFFFF;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
        }

        /* ---- Responsive Design ---- */
        @media (max-width: 767.98px) {
            .flex-nowrap-mobile {
                display: flex !important;
                flex-direction: row !important;
                flex-wrap: nowrap !important;
                justify-content: center !important;
                align-items: flex-end !important;
            }
            .flex-nowrap-mobile {
                gap: 6px !important;
            }
            .flex-nowrap-mobile .col-12 {
                flex: 0 0 106px !important;
                width: 106px !important;
                max-width: 106px !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
                box-sizing: border-box !important;
            }
            .order-mobile-1 { order: 1 !important; }
            .order-mobile-2 { order: 2 !important; }
            .order-mobile-3 { order: 3 !important; }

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
                font-size: 11px !important;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                margin-bottom: 4px !important;
            }

            .podium-block-front {
                padding: 10px 4px !important;
                height: 170px !important;
                overflow: hidden;
            }
            .platform-rank-2 .podium-block-front,
            .platform-rank-3 .podium-block-front {
                height: 150px !important;
            }
            .podium-svg-top {
                height: 23px;
            }

            .podium-wins-text {
                font-size: 10px !important;
            }
            .podium-block-front .score {
                font-size: 11px !important;
                gap: 3px;
            }
            .podium-block-front .score .score-number {
                font-size: 12px !important;
            }
            .podium-block-front .score .score-coin {
                width: 12px !important;
                height: 12px !important;
            }

            .medal-badge {
                width: 24px;
                height: 24px;
            }
            .medal-badge img {
                width: 24px !important;
            }

            .platform-rank-1 .podium-block-front img[src*="leaderboard_top_rank"] {
                width: 80px !important;
                transform: none !important;
            }

            /* Mobile Table Column Adjustments */
            .lb-col-rank {
                width: 40px;
                flex: 0 0 40px;
            }
            .lb-col-user {
                flex: 1 1 auto;
                min-width: 0;
            }
            .lb-col-points {
                width: 95px;
                flex: 0 0 95px;
            }
            .player-display-name {
                max-width: 130px;
            }
            .cta-section-wrapper {
                height: auto;
                padding: 40px 20px;
            }
            .cta-content-box h2 {
                font-size: 32px !important;
            }
        }

        /* ---- Light Mode Support ---- */
        body.light-mode {
            --lb-bg-canvas: #ffffff;
            --lb-bg-row: rgba(0, 0, 0, 0.03);
            --lb-border-row: rgba(0, 0, 0, 0.08);
            --lb-text-primary: #1a1a2e;
            --lb-text-muted: #6b7280;
            --platform-top-stop1: #eae2e4;
            --platform-top-stop2: #f5eff0;
            --cta-dots-color: rgba(0, 0, 0, 0.08);
        }
        body.light-mode section.best-players {
            background-color: #ffffff;
        }
        body.light-mode .best-players-green-glow::before {
            opacity: 0.12;
        }
        body.light-mode .best-players-green-glow::after {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.5) 0%, rgba(248, 123, 152, 0.3) 49.625%, #ffffff 100%);
        }
        body.light-mode .lb-ambient-green-glow {
            background-image: url('/assets/img/leaderboard-green-glow-light.svg');
            width: 1335px;
            height: 1456px;
            background-size: 1335px 1456px;
            opacity: 0.85;
        }
        @media (max-width: 768px) {
            body.light-mode .lb-ambient-green-glow {
                width: 680px;
                height: 740px;
                background-size: 680px 740px;
                opacity: 0.75;
            }
        }
        body.light-mode .podium-green-glow {
            background: radial-gradient(ellipse at center, rgba(0, 180, 66, 0.18) 0%, rgba(0, 180, 66, 0.06) 45%, transparent 70%);
        }
        body.light-mode .leaderboard-title {
            background: linear-gradient(270deg, #1a1a2e 0%, #6b7280 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: none;
        }
        body.light-mode .search-input {
            background: rgba(255, 255, 255, 0.70) !important;
            border: 1px solid rgba(0, 0, 0, 0.12) !important;
            color: #1a1a2e !important;
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.95), 0 4px 16px rgba(0, 0, 0, 0.05) !important;
            backdrop-filter: blur(14px) saturate(180%);
            -webkit-backdrop-filter: blur(14px) saturate(180%);
        }
        body.light-mode .search-input:hover,
        body.light-mode .search-input:focus {
            background: rgba(255, 255, 255, 0.90) !important;
            border-color: rgba(0, 0, 0, 0.25) !important;
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 1), 0 6px 20px rgba(0, 0, 0, 0.08) !important;
        }
        body.light-mode .search-input::placeholder {
            color: rgba(0, 0, 0, 0.45);
        }
        body.light-mode .search-icon {
            color: rgba(0, 0, 0, 0.45);
        }

        body.light-mode .lb-select-trigger {
            background: rgba(255, 255, 255, 0.70);
            border: 1px solid rgba(0, 0, 0, 0.12);
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.95), 0 4px 16px rgba(0, 0, 0, 0.05);
            backdrop-filter: blur(14px) saturate(180%);
            -webkit-backdrop-filter: blur(14px) saturate(180%);
            color: #1a1a2e;
        }
        body.light-mode .lb-select-trigger:hover,
        body.light-mode .lb-select-wrapper.is-open .lb-select-trigger {
            background: rgba(255, 255, 255, 0.90);
            border-color: rgba(0, 0, 0, 0.25);
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 1), 0 6px 20px rgba(0, 0, 0, 0.08);
            color: #1a1a2e;
        }
        body.light-mode .lb-select-chevron {
            color: rgba(0, 0, 0, 0.50);
        }
        body.light-mode .lb-select-wrapper.is-open .lb-select-chevron {
            color: #1a1a2e;
        }
        body.light-mode .lb-select-menu {
            background: rgba(255, 255, 255, 0.99);
            border: 1px solid rgba(0, 0, 0, 0.12);
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.12), inset 0 1px 1px 0 rgba(255, 255, 255, 0.90);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
        }
        body.light-mode .lb-select-option {
            color: #2d3748;
        }
        body.light-mode .lb-select-option:hover {
            background: rgba(0, 0, 0, 0.06);
            color: #000000;
        }
        body.light-mode .lb-select-option.is-active {
            background: rgba(241, 0, 57, 0.12);
            color: #F10039;
        }
        body.light-mode .lb-select-menu::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.15);
        }
        body.light-mode .lb-select-menu::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.25);
        }

        body.light-mode .podium-block-front {
            background: linear-gradient(180deg, #ffffff 0%, #f8f0f2 50%, #f0e0e4 100%);
            border-top: 1px solid rgba(0, 0, 0, 0.05);
            box-shadow: 0 6px 20px rgba(229, 57, 53, 0.04);
        }
        body.light-mode .podium-wins-text,
        body.light-mode .podium-points-label,
        body.light-mode .player-name,
        body.light-mode .player-name a {
            color: #1a1a2e !important;
        }
        body.light-mode .podium-block-front .score .score-number {
            background: linear-gradient(90deg, #f59e0b 0%, #d97706 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        body.light-mode .lb-row {
            background-color: rgba(0, 0, 0, 0.02) !important;
            border: 1px solid rgba(0, 0, 0, 0.06) !important;
        }
        body.light-mode .lb-row:hover {
            background-color: rgba(0, 0, 0, 0.05) !important;
        }
        body.light-mode .rank-num,
        body.light-mode .metric-value,
        body.light-mode .user-name-link {
            color: #1a1a2e !important;
        }
        body.light-mode .user-tag {
            color: rgba(0, 0, 0, 0.50);
        }
        body.light-mode .points-badge {
            background: rgba(245, 158, 11, 0.12);
            border: 1px solid rgba(245, 158, 11, 0.25);
        }
        body.light-mode .coin-value {
            color: #1a1a2e;
        }
        body.light-mode .lb-pagination {
            background: transparent;
            border: none;
            box-shadow: none;
        }
        body.light-mode .lb-page-link {
            background: transparent;
            border: 1px solid transparent;
            color: #4b5563;
        }
        body.light-mode .lb-page-link:hover {
            background: rgba(0, 0, 0, 0.06);
            border-color: rgba(0, 0, 0, 0.12);
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.90), 0 2px 6px rgba(0, 0, 0, 0.04);
            color: #111827;
        }
        body.light-mode .lb-page-item.active .lb-page-link {
            background: rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(0, 0, 0, 0.18);
            color: #111827;
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.90), 0 4px 12px rgba(0, 0, 0, 0.06);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
        body.light-mode .lb-page-item.disabled .lb-page-link {
            background: transparent;
            border-color: transparent;
            color: rgba(0, 0, 0, 0.25);
            opacity: 0.4;
        }
        body.light-mode .lb-page-dots .lb-page-link {
            background: transparent;
            border-color: transparent;
            cursor: default;
        }
        body.light-mode .lb-page-nav .lb-page-link {
            background: rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.10);
            box-shadow: inset 0 1px 1px 0 rgba(255, 255, 255, 0.90), 0 2px 6px rgba(0, 0, 0, 0.04);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            color: #4b5563;
        }
        body.light-mode .lb-page-nav .lb-page-link:hover {
            background: rgba(0, 0, 0, 0.08);
            border-color: rgba(0, 0, 0, 0.18);
            color: #111827;
        }
    </style>

    <section class="best-players"  style="padding-top: 5rem;">
        {{-- Ambient Top Glows matching reference --}}
        <div class="best-players-green-glow" aria-hidden="true"></div>
        {{-- Figma node 1:1460 — red radial glow behind title --}}
        <div class="bp-title-glow-wrap" aria-hidden="true">
            <img src="{{ asset('assets/img/bp-title-glow.svg') }}" alt="" class="bp-title-glow-img">
        </div>

        <div class="container container--1500 text-center mt-4">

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
                            @php
                                $selectedGameId = (int) $requestData->get('game_id', 0);
                                $selectedGameObj = $selectedGameId > 0 ? $games->firstWhere('id', $selectedGameId) : null;
                                $selectedGameName = $selectedGameObj ? $selectedGameObj->name() : 'همه بازی ها';
                            @endphp
                            <div class="lb-select-wrapper" id="gameSelectWrapper">
                                <input type="hidden" name="game_id" id="game_id_input" value="{{ $selectedGameId }}">
                                <button type="button" class="lb-select-trigger" aria-haspopup="listbox" aria-expanded="false">
                                    <span class="lb-select-label">{{ $selectedGameName }}</span>
                                    <svg class="lb-select-chevron" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                                <div class="lb-select-menu" role="listbox">
                                    <div class="lb-select-option {{ $selectedGameId == 0 ? 'is-active' : '' }}" data-value="0">
                                        <span>همه بازی ها</span>
                                    </div>
                                    @foreach($games as $game)
                                        <div class="lb-select-option {{ $selectedGameId == $game->id ? 'is-active' : '' }}" data-value="{{ $game->id }}">
                                            <span>{{ $game->name() }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Provinces -->
                        <div class="col-6 col-md-3">
                            @php
                                $selectedProvinceId = (int) $requestData->get('province_id', 0);
                                $selectedProvinceObj = $selectedProvinceId > 0 ? $provinces->firstWhere('id', $selectedProvinceId) : null;
                                $selectedProvinceName = $selectedProvinceObj ? $selectedProvinceObj->name : 'همه استان ها';
                            @endphp
                            <div class="lb-select-wrapper" id="provinceSelectWrapper">
                                <input type="hidden" name="province_id" id="province_id_input" value="{{ $selectedProvinceId }}">
                                <button type="button" class="lb-select-trigger" aria-haspopup="listbox" aria-expanded="false">
                                    <span class="lb-select-label">{{ $selectedProvinceName }}</span>
                                    <svg class="lb-select-chevron" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                                <div class="lb-select-menu" role="listbox">
                                    <div class="lb-select-option {{ $selectedProvinceId == 0 ? 'is-active' : '' }}" data-value="0">
                                        <span>همه استان ها</span>
                                    </div>
                                    @foreach($provinces as $province)
                                        <div class="lb-select-option {{ $selectedProvinceId == $province->id ? 'is-active' : '' }}" data-value="{{ $province->id }}">
                                            <span>{{ $province->name }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Cities -->
                        <div class="col-6 col-md-3">
                            @php
                                $selectedCityId = (int) old('city_id', $requestData->get('city_id', 0));
                                $selectedCityObj = $selectedCityId > 0 ? collect($cities)->firstWhere('id', $selectedCityId) : null;
                                $selectedCityName = $selectedCityObj ? $selectedCityObj->name : 'همه شهرها';
                            @endphp
                            <div class="lb-select-wrapper" id="citySelectWrapper">
                                <input type="hidden" name="city_id" id="city_id_input" value="{{ $selectedCityId }}">
                                <button type="button" class="lb-select-trigger" aria-haspopup="listbox" aria-expanded="false">
                                    <span class="lb-select-label">{{ $selectedCityName }}</span>
                                    <svg class="lb-select-chevron" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                                <div class="lb-select-menu" role="listbox">
                                    <div class="lb-select-option {{ $selectedCityId == 0 ? 'is-active' : '' }}" data-value="0">
                                        <span>همه شهرها</span>
                                    </div>
                                    @foreach($cities as $city)
                                        <div class="lb-select-option {{ $selectedCityId == $city->id ? 'is-active' : '' }}" data-value="{{ $city->id }}">
                                            <span>{{ $city->name }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Gender -->
                        <div class="col-6 col-md-3">
                            @php
                                $selectedGender = (int) $requestData->get('gender', 0);
                                $genderNames = [
                                    0 => 'جنسیت (همه)',
                                    1 => 'آقا',
                                    2 => 'خانم'
                                ];
                                $selectedGenderName = $genderNames[$selectedGender] ?? 'جنسیت (همه)';
                            @endphp
                            <div class="lb-select-wrapper" id="genderSelectWrapper">
                                <input type="hidden" name="gender" id="gender_input" value="{{ $selectedGender }}">
                                <button type="button" class="lb-select-trigger" aria-haspopup="listbox" aria-expanded="false">
                                    <span class="lb-select-label">{{ $selectedGenderName }}</span>
                                    <svg class="lb-select-chevron" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                                <div class="lb-select-menu" role="listbox">
                                    <div class="lb-select-option {{ $selectedGender == 0 ? 'is-active' : '' }}" data-value="0">
                                        <span>جنسیت (همه)</span>
                                    </div>
                                    <div class="lb-select-option {{ $selectedGender == 1 ? 'is-active' : '' }}" data-value="1">
                                        <span>آقا</span>
                                    </div>
                                    <div class="lb-select-option {{ $selectedGender == 2 ? 'is-active' : '' }}" data-value="2">
                                        <span>خانم</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </header>

            @php
                // بررسی نمایش سکو (تنها در صفحه اول و در صورت نبود جستجو)
                $hasPodium = ($page == 1 && !$requestData->filled('s') && $players->count() > 0);
                $topThree = $hasPodium ? (isset($podium) && $podium->count() > 0 ? $podium : $players->take(3)) : collect();
                $rank2 = $topThree->get(1); // نفر دوم
                $rank1 = $topThree->get(0); // نفر اول
                $rank3 = $topThree->get(2); // نفر سوم
                $isGameFiltered = $requestData->get('game_id') > 0;
                $scoreOf = fn($p) => $isGameFiltered ? ($p->game_rank ?? 0) : $p->rank;
                $listPlayers = $hasPodium ? (isset($leaderboard) ? $leaderboard : $players->slice(3)) : $players;
            @endphp

            @if($hasPodium && $topThree->count() > 0)
                <!-- Podium Section (Top 3) -->
                <section class="row podium-container align-items-end justify-content-center g-2 mx-auto flex-nowrap-mobile" style="max-width: 1000px;">
                    <div class="podium-green-glow" aria-hidden="true"></div>

                    <!-- رتبه ۳: سمت راست -->
                    <div class="col-12 col-md-4 order-mobile-1">
                        @if($rank3)
                            @php $rank3Stats = $isGameFiltered ? $rank3->getMatchStatsByGame((int) $requestData->get('game_id')) : $rank3->getMatchStats(); @endphp
                            <div class="platform-box platform-rank-3">
                                <div class="avatar-wrapper-box">
                                    <a class="avatar-card rank-bronze" href="{{ $rank3->url() }}">
                                        <span class="avatar-aura"></span>
                                        <span class="avatar-image">
                                            <img src="{{ $rank3->avatar() }}" alt="{{ $rank3->displayName() }}" onerror="this.src='/assets/img/default.jpg'">
                                        </span>
                                    </a>
                                </div>
                                <div class="player-name"><a href="{{ $rank3->url() }}" class="text-white text-decoration-none">{{ $rank3->displayName() }}</a></div>

                                <div class="podium-block">
                                    <svg class="podium-svg-top" viewBox="0 0 353 33" fill="none" preserveAspectRatio="none">
                                        <defs>
                                            <linearGradient id="plt_lb_r3" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                                <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                                <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                            </linearGradient>
                                        </defs>
                                        <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#plt_lb_r3)"/>
                                    </svg>
                                    <div class="podium-block-front" style="height: 200px">
                                        <div class="medal-badge medal-3"><img src="{{ asset('assets/img/bronze.svg') }}" alt="Bronze"></div>
                                        <div class="podium-wins-text">{{ $rank3Stats['wins'] ?? 0 }} برد</div>
                                        <hr class="d-none d-xl-block" style="width: 90%;margin-left: auto;margin-right: auto;">
                                        <div class="fw-bold fs-5 score">
                                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin" class="score-coin">
                                            <span class="score-number">{{ number_format($scoreOf($rank3)) }}</span>
                                        </div>
                                        <div class="podium-points-label d-none d-md-block">امتیاز</div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- رتبه ۱: وسط -->
                    <div class="col-12 col-md-4 order-mobile-2">
                        @if($rank1)
                            @php $rank1Stats = $isGameFiltered ? $rank1->getMatchStatsByGame((int) $requestData->get('game_id')) : $rank1->getMatchStats(); @endphp
                            <div class="platform-box platform-rank-1">
                                <div class="avatar-wrapper-box">
                                    <a class="avatar-card rank-gold" href="{{ $rank1->url() }}">
                                        <span class="avatar-aura"></span>
                                        <span class="avatar-image">
                                            <img src="{{ $rank1->avatar() }}" alt="{{ $rank1->displayName() }}" onerror="this.src='/assets/img/default.jpg'">
                                        </span>
                                    </a>
                                </div>
                                <div class="player-name"><a href="{{ $rank1->url() }}" class="text-white text-decoration-none">{{ $rank1->displayName() }}</a></div>

                                <div class="podium-block">
                                    <svg class="podium-svg-top" viewBox="0 0 353 33" fill="none" preserveAspectRatio="none">
                                        <defs>
                                            <linearGradient id="plt_lb_r1" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                                <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                                <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                            </linearGradient>
                                        </defs>
                                        <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#plt_lb_r1)"/>
                                    </svg>
                                    <div class="podium-block-front">
                                        <img style="width: 178px"
                                             class="theme-dependent-img"
                                             src="{{ asset('assets/img/leaderboard_top_rank.svg') }}"
                                             data-src-dark="{{ asset('assets/img/leaderboard_top_rank.svg') }}"
                                             data-src-light="{{ asset('assets/img/leaderboard_top_rank_light.svg') }}"
                                             alt="">
                                        <div class="podium-wins-text">{{ $rank1Stats['wins'] ?? 0 }} برد</div>
                                        <hr class="d-none d-xl-block" style="width: 90%;margin-left: auto;margin-right: auto;">
                                        <div class="fw-bold fs-4 score">
                                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin" class="score-coin">
                                            <span class="score-number">{{ number_format($scoreOf($rank1)) }}</span>
                                        </div>
                                        <div class="podium-points-label d-none d-md-block">امتیاز</div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- رتبه ۲: سمت چپ -->
                    <div class="col-12 col-md-4 order-mobile-3">
                        @if($rank2)
                            @php $rank2Stats = $isGameFiltered ? $rank2->getMatchStatsByGame((int) $requestData->get('game_id')) : $rank2->getMatchStats(); @endphp
                            <div class="platform-box platform-rank-2">
                                <div class="avatar-wrapper-box">
                                    <a class="avatar-card rank-silver" href="{{ $rank2->url() }}">
                                        <span class="avatar-aura"></span>
                                        <span class="avatar-image">
                                            <img src="{{ $rank2->avatar() }}" alt="{{ $rank2->displayName() }}" onerror="this.src='/assets/img/default.jpg'">
                                        </span>
                                    </a>
                                </div>
                                <div class="player-name"><a href="{{ $rank2->url() }}" class="text-white text-decoration-none">{{ $rank2->displayName() }}</a></div>

                                <div class="podium-block">
                                    <svg class="podium-svg-top" viewBox="0 0 353 33" fill="none" preserveAspectRatio="none">
                                        <defs>
                                            <linearGradient id="plt_lb_r2" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                                <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                                <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                            </linearGradient>
                                        </defs>
                                        <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#plt_lb_r2)"/>
                                    </svg>
                                    <div class="podium-block-front" style="height: 200px;">
                                        <div class="medal-badge medal-2"><img src="{{ asset('assets/img/silver.svg') }}" alt="Silver"></div>
                                        <div class="podium-wins-text">{{ $rank2Stats['wins'] ?? 0 }} برد</div>
                                        <hr class="d-none d-xl-block" style="width: 90%;margin-left: auto;margin-right: auto;">
                                        <div class="fw-bold fs-5 score">
                                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin" class="score-coin">
                                            <span class="score-number">{{ number_format($scoreOf($rank2)) }}</span>
                                        </div>
                                        <div class="podium-points-label d-none d-md-block">امتیاز</div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                </section>
            @endif

            <!-- Leaderboard List -->
            <div class="container mt-4">
                <div class="best-players-list-glow">
                    {{-- Figma node 438-79991 (Dark) / 438-85090 (Light) — exact ambient green glow --}}
                    <div class="lb-ambient-green-glow" aria-hidden="true"></div>
                    <div class="leaderboard-wrapper">
                        <div class="lb-header d-flex align-items-center mb-2 d-none d-md-flex">
                            <div class="lb-heading lb-col-rank">رنک</div>
                            <div class="lb-heading lb-col-user">نام کاربر</div>
                            <div class="lb-heading lb-col-followers">دنبال کنندگان</div>
                            <div class="lb-heading lb-col-wins">برد</div>
                            <div class="lb-heading lb-col-points">امتیاز</div>
                        </div>

                        <div class="lb-body">
                            @forelse($listPlayers as $player)
                                @php
                                    /** @var \App\Models\User $player */
                                    $rowCounter = $hasPodium ? ($loop->iteration + 3) : ($pageCounter + $loop->iteration);
                                    $matchesStatus = $isGameFiltered ? $player->getMatchStatsByGame((int) $requestData->get('game_id')) : $player->getMatchStats();
                                    $countOfWins = $matchesStatus['wins'] ?? 0;
                                    $followersCount = $player->countFollowers();
                                @endphp

                                <div class="lb-row d-flex align-items-center">
                                    <div class="lb-col-rank d-flex align-items-center justify-content-center gap-1">
                                        <span class="rank-num">{{ $rowCounter }}</span>
                                        <img src="{{ asset('assets/img/arrow-rank-up.svg') }}" alt="" class="rank-arrow">
                                    </div>
                                    <div class="lb-col-user d-flex align-items-center gap-2">
                                        <div class="avatar-wrapper mb-0" style="width: 36px; height: 36px; flex-shrink: 0;">
                                            <a href="{{ $player->url() }}">
                                                <img
                                                        src="{{ $player->avatar() }}"
                                                        alt="{{ $player->displayName() }}"
                                                        class="avatar-img {{ $player->is_online() ? 'best-players__online' : '' }}"
                                                        onerror="this.src='/assets/img/default.jpg'"
                                                />
                                            </a>
                                        </div>
                                        <div class="user-info">
                                            <div class="user-name">
                                                <a href="{{ $player->url() }}" class="user-name-link text-decoration-none">
                                                    {!! $player->blueTick() ? '<i class="icon-blue-tick"></i>' : '' !!}<bdi class="player-display-name">{{ $player->displayName(false) }}</bdi>
                                                </a>
                                            </div>
                                            <div class="user-tag">{{ $player->username }}@</div>
                                        </div>
                                    </div>
                                    <div class="lb-col-followers metric-value d-none d-md-flex">
                                        {{ number_format($followersCount) }}
                                    </div>
                                    <div class="lb-col-wins metric-value d-none d-md-flex">
                                        {{ number_format($countOfWins) }}
                                    </div>
                                    <div class="lb-col-points d-flex align-items-center justify-content-center">
                                        <a href="{{ $player->url() }}" class="points-badge text-decoration-none">
                                            <span class="coin-value">{{ number_format($scoreOf($player)) }}</span>
                                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold" class="badge-coin">
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-4" style="color: var(--lb-text-muted); font-family: var(--lb-font-family);">
                                    بازیکنی با این مشخصات یافت نشد.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>{{-- /best-players-list-glow --}}

                <!-- Glassmorphic Pagination -->
                <div class="pagination-wrapper mt-4">
                    {{ $players->appends(request()->query())->links('frontend.leaderboard.partials.pagination') }}
                </div>
            </div>

        </div>{{-- /container --}}
    </section>

    @include('frontend.home.partials._cta')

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
                    $('input[name="page"]').val(1);
                    $('#rankingFilter').submit();
                }, doneTypingInterval);
            }).on('keydown', function() {
                clearTimeout(typingTimer);
            });

            // Toggle custom select dropdown open/close
            $(document).on('click', '.lb-select-trigger', function(e) {
                e.stopPropagation();
                var wrapper = $(this).closest('.lb-select-wrapper');
                var isOpen = wrapper.hasClass('is-open');
                $('.lb-select-wrapper').not(wrapper).removeClass('is-open').find('.lb-select-trigger').attr('aria-expanded', 'false');
                if (isOpen) {
                    wrapper.removeClass('is-open');
                    $(this).attr('aria-expanded', 'false');
                } else {
                    wrapper.addClass('is-open');
                    $(this).attr('aria-expanded', 'true');
                }
            });

            // Prevent page scroll when scrolling inside the dropdown menu
            $(document).on('wheel', '.lb-select-menu', function(e) {
                var el = this;
                var atTop    = el.scrollTop === 0;
                var atBottom = el.scrollTop + el.clientHeight >= el.scrollHeight;
                if ((e.originalEvent.deltaY < 0 && atTop) || (e.originalEvent.deltaY > 0 && atBottom)) {
                    e.preventDefault();
                }
                e.stopPropagation();
            });

            // Close dropdowns on outside click
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.lb-select-wrapper').length) {
                    $('.lb-select-wrapper').removeClass('is-open').find('.lb-select-trigger').attr('aria-expanded', 'false');
                }
            });

            // Handle option selection
            $(document).on('click', '.lb-select-option', function(e) {
                e.stopPropagation();
                var option = $(this);
                var wrapper = option.closest('.lb-select-wrapper');
                var val = option.data('value');
                var label = option.find('span').text().trim();
                var input = wrapper.find('input[type="hidden"]');
                var trigger = wrapper.find('.lb-select-trigger');

                input.val(val);
                trigger.find('.lb-select-label').text(label);
                wrapper.find('.lb-select-option').removeClass('is-active');
                option.addClass('is-active');
                wrapper.removeClass('is-open');
                trigger.attr('aria-expanded', 'false');

                if (input.attr('name') === 'province_id') {
                    $('#city_id_input').val(0);
                }

                $('input[name="page"]').val(1);
                $('#rankingFilter').submit();
            });
        });

        function applyLeaderboardTheme(theme) {
            document.querySelectorAll('.theme-dependent-img').forEach(img => {
                const src = img.dataset[`src${theme.charAt(0).toUpperCase() + theme.slice(1)}`];
                if (src) img.src = src;
            });
        }

        // Apply theme images on initial load
        const initTheme = localStorage.getItem('site_theme') || (document.body.classList.contains('light-mode') ? 'light' : 'dark');
        applyLeaderboardTheme(initTheme);

        // Listen for global theme changes from header
        document.addEventListener('themeChanged', function(e) {
            applyLeaderboardTheme(e.detail);
        });
    </script>
@endsection