@extends('frontend.dashboard.layouts.master')
@section('title', $user->displayName(false) . ' – پروفایل')
@section('body-class', 'user-profile-page')

@section('content')
<style>
/* ─── Reset / Base ─── */
*, *::before, *::after { box-sizing: border-box; }
body { --champion-card-border: #373a41; }
body.light-mode { --champion-card-border: #d5d7da; }

/* ─── Three-column grid ─── */
.up-grid {
    display: grid;
    grid-template-columns: 280px 1fr 256px;
    gap: 24px;
    align-items: start;
    width: 100%;
}

/*!* ─── Left sidebar ─── *!*/
/*.up-left {*/
/*    display: flex;*/
/*    flex-direction: column;*/
/*    gap: 16px;*/
/*}*/
/*.up-sidebar-block {*/
/*    background: var(--card-bg, #111827);*/
/*    border: 1px solid var(--card-border, rgba(255,255,255,.08));*/
/*    border-radius: 20px;*/
/*    padding: 16px;*/
/*}*/
/*.up-sidebar-block-head {*/
/*    display: flex;*/
/*    align-items: center;*/
/*    justify-content: space-between;*/
/*    margin-bottom: 12px;*/
/*}*/

/*!* Mini match card *!*/
/*.mini-match-card {*/
/*    display: flex;*/
/*    align-items: center;*/
/*    justify-content: space-between;*/
/*    padding: 8px 0;*/
/*    border-bottom: 1px solid var(--sep, rgba(255,255,255,.06));*/
/*}*/
/*.mini-match-card:last-child { border-bottom: none; }*/
/*.mini-match-info { display: flex; flex-direction: column; gap: 2px; text-align: right; }*/
/*.mini-match-title { font-size: 13px; font-weight: 500; color: var(--txt, #f5f5f5); text-decoration: none; }*/
/*.mini-match-title:hover { color: var(--primary, #f10039); }*/
/*.mini-match-game { font-size: 11px; color: var(--txt-sub, #9aa0ac); }*/
/*.mini-match-meta { display: flex; align-items: center; gap: 4px; font-size: 12px; color: var(--txt-sub, #9aa0ac); }*/
/*.mini-match-meta img { width: 14px; height: 14px; opacity: .6; }*/

/* ─── Center card ─── */
.up-center {
    background: var(--bg-all, #111827);
    border: 1px solid var(--border-color-hard, rgba(255,255,255,.08));
    border-radius: 20px;
    padding: 24px;
}
body.light-mode .up-center {
    background: #ffffff;
}

/* Breadcrumb */
.up-breadcrumb {
    display: flex; align-items: center; justify-content: flex-start;
    gap: 8px; margin-bottom: 20px;
    font-size: 16px; font-weight: 500; color: var(--txt, #f5f5f5);
}
.up-breadcrumb__back { color: var(--txt-sub, #9aa0ac); text-decoration: none; display: flex; align-items: center; opacity: .7; }
.up-breadcrumb__back:hover { opacity: 1; }
.up-breadcrumb__back svg { width: 20px; height: 20px; }
.up-breadcrumb a { color: var(--txt-sub, #9aa0ac); text-decoration: none; }

/* Header */
.up-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 8px;
    position: relative;
}
.up-header-actions { display: flex; flex-direction: column; gap: 10px; }
.up-btn-row { display: flex; gap: 8px; align-items: center; flex-wrap: nowrap; }

/* Buttons */
.up-btn-more {
    width: 32px; height: 32px; border-radius: 8px;
    background: transparent; border: none;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; flex-shrink: 0;
    transition: .2s;
}
.up-btn-more.open, .up-btn-more:hover {
    background: var(--primary-cont, rgba(241,0,57,.15));
}
.up-btn-more img { width: 16px; height: 16px; }

.up-btn-follow {
    height: 32px; padding: 0 12px 0 8px; border-radius: 8px;
    background: linear-gradient(180deg, #f10039 0%, #8b0021 100%);
    color: #fff; border: none; font-family: inherit; font-size: 12px;
    font-weight: 600; cursor: pointer; white-space: nowrap;
    box-shadow: 0 1px 1px rgba(0,0,0,.16), 0 0 1px #b7b7b7, 0 4px 12px rgba(116,116,116,.24);
    display: flex; align-items: center; gap: 4px;
    transition: .2s;
}
.up-btn-follow:hover { opacity: .85; }
.up-btn-follow.following {
    background: transparent;
    box-shadow: none;
    color: var(--txt, #f5f5f5);
    opacity: 1;
}
.up-btn-follow.following:hover { background: rgba(255,255,255,.08); }
body.light-mode .up-btn-follow.following { color: #181d27; }
body.light-mode .up-btn-follow.following:hover { background: rgba(0,0,0,.06); }
.up-btn-follow.following img { width: 16px; height: 16px; filter: invert(1); }
body.light-mode .up-btn-follow.following img { filter: none; }
.up-btn-follow.blocked {
    background: transparent;
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: var(--txt, #f5f5f5);
    box-shadow: none;
}
.up-btn-follow.blocked:hover {
    background: rgba(255, 255, 255, 0.08);
    opacity: 1;
}
body.light-mode .up-btn-follow.blocked {
    background: transparent;
    border: 1px solid rgba(0, 0, 0, 0.15);
    color: #181d27;
}
body.light-mode .up-btn-follow.blocked:hover {
    background: rgba(0, 0, 0, 0.06);
}

.up-btn-action {
    height: 32px; padding: 0 12px 0 8px; border-radius: 8px;
    background: transparent; border: none;
    color: var(--txt, #f5f5f5); font-family: inherit; font-size: 12px;
    font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 4px;
    text-decoration: none; white-space: nowrap; transition: .2s;
}
.up-btn-action:hover { background: rgba(255,255,255,.08); }
.up-btn-action img { width: 16px; height: 16px; }

/* Social icons */
.up-social-icons { display: flex; justify-content: flex-end; gap: 4.704px; align-items: center; flex-wrap: wrap; }
.up-social-icon {
    width: 28.222px; height: 28.222px; border-radius: 100.794px;
    background: var(--primary-cont, rgba(241,0,57,.15));
    display: flex; align-items: center; justify-content: center;
    padding: 8.063px;
    overflow: hidden; text-decoration: none; flex-shrink: 0;
    transition: .2s;
}
.up-social-icon:hover { transform: scale(1.1); }
.up-social-icon img { width: 15px; height: 15px; flex-shrink: 0; object-fit: contain; }
.up-social-icon i { font-size: 14px; color: var(--primary-on, #fc819e); line-height: 1; }
body.light-mode .up-social-icon i { color: #f10039; }

/* Avatar */
.up-header-user { display: flex; align-items: flex-start; gap: 12px; }
.up-user-info { text-align: right; }
.up-user-name {
    font-size: 20px;
    font-weight: 600;
    color: var(--txt, #f5f5f5);
    line-height: 1.5;
    display: flex;
    align-items: center;
    gap: 4px;
}
.up-pro-badge {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    display: inline-block;
    vertical-align: middle;
}
.up-user-name .icon-blue-tick {
    color: #1570ef;
    font-size: 18px;
}
.up-rating {
    position: absolute; left: 50%; bottom: -10px; transform: translateX(-50%); z-index: 3;
    display: flex; align-items: center; gap: 3px; direction: ltr; white-space: nowrap;
    height: 22px; padding: 0 8px; border-radius: 11px;
    background: var(--bg-main, #111); border: 1px solid var(--border-color-hard, rgba(255,255,255,.15));
    font-size: 12px; font-weight: 600; line-height: 1; color: var(--txt, #f5f5f5);
}
.up-rating img { width: 14px; height: 14px; display: block; }
.up-rating span { display: block; line-height: 1; padding-top: 3px; }
body.light-mode .up-rating { background: #fff; color: #181d27; border-color: rgba(0,0,0,.1); }
.up-user-handle { font-size: 12px; color: var(--txt-sub, #9aa0ac); direction: ltr; text-align: right; }
.up-user-since { font-size: 12px; color: var(--txt-sub, #9aa0ac); margin-top: 8px; white-space: nowrap; }
.up-avatar-wrap { position: relative; width: 94px; height: 94px; flex-shrink: 0; }
.up-avatar-wrap.is-pro::before {
    content: '';
    position: absolute;
    inset: -4px;
    border-radius: 50%;
    padding: 4px;
    background: linear-gradient(180deg, #FF9600 0%, rgba(255, 205, 72, 0.1) 100%);
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask-composite: xor;
    mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    mask-composite: exclude;
    pointer-events: none;
    z-index: 2;
}
.up-avatar-wrap img.avatar-img {
    width: 94px; height: 94px; border-radius: 50%; object-fit: cover;
    position: relative; z-index: 1;
}
.up-avatar-wrap img.avatar-ring-img {
    position: absolute; inset: -3px; width: calc(100% + 6px); height: calc(100% + 6px);
    z-index: 2; pointer-events: none;
}

/* Follows row */
.up-follows-row {
    display: flex; gap: 24px; margin-bottom: 8px;
    font-size: 12px; color: var(--txt-sub, #9aa0ac);
    flex-direction: row-reverse; justify-content: flex-end;
}
.up-follows-row .num { font-size: 18px; font-weight: 600; color: var(--txt, #f5f5f5); margin-left: 4px; }

/* Bio */
.up-bio {
    font-size: 14px; color: var(--txt, #f5f5f5); opacity: .85;
    margin-bottom: 20px; line-height: 1.7; text-align: right;
}

/* Stats row */
.up-stats-row { display: grid; grid-template-columns: repeat(3,1fr); gap: 12px; margin-bottom: 20px; direction: rtl; }
.up-stat-card {
    background: var(--menu-item-bg, rgba(255,255,255,.04));
    border-radius: 13px;
    padding: 8.75px 16px;
    text-align: center;
}
.up-stat-card .val { font-size: 18px; font-weight: 600; color: var(--txt, #f5f5f5); line-height: 1.6; }
.up-stat-card .lbl { font-size: 12px; color: var(--txt-sub, #9aa0ac); }

/* Section header */
.up-section-header {
    display: flex; align-items: center; justify-content: flex-end; flex-direction: row-reverse; gap: 6px;
    font-size: 14px; font-weight: 600; color: var(--txt, #f5f5f5);
    margin-bottom: 12px;
}
.up-section-header img { width: 18px; height: 18px; }
.up-section-link {
    margin-right: auto;
    font-size: 13px; font-weight: 600; color: #f10039;
    text-decoration: none;
}
.up-section-link:hover { color: #f10039; opacity: .8; }
.up-games-empty {
    display: block;
    margin-bottom: 20px;
    padding: 16px;
    border: 1px dashed var(--glass-border, rgba(255,255,255,.1));
    border-radius: 13px;
    font-size: 13px; color: #9aa0ac; text-align: center;
    text-decoration: none;
}
.up-games-empty:hover { color: var(--txt, #f5f5f5); border-color: #f10039; }

/* Games row */
/* Swiper carousel at every width: 3 cards fit on desktop, more scroll */
.up-games-swiper { overflow: hidden; margin-bottom: 20px; }
.up-games-row { display: flex; }
.up-game-card {
    background: var(--menu-item-bg, rgba(255,255,255,.04));
    border: 0.547px solid var(--glass-border, rgba(255,255,255,.1));
    border-radius: 13px;
    padding: 8px;
    display: flex; flex-direction: row-reverse; align-items: center; justify-content: flex-end; gap: 10px;
    width: calc((100% - 24px) / 3);
    min-width: 242px;
    text-decoration: none;
}
.up-game-card .name { font-size: 16px; font-weight: 600; color: var(--txt, #f5f5f5); }
.up-game-thumb {
    width: 66px; height: 72px; border-radius: 8px; flex-shrink: 0;
    position: relative; overflow: hidden;
}
.up-game-thumb img { width: 100%; height: 100%; object-fit: cover; border-radius: 8px; }
.up-game-thumb::after {
    content: ''; position: absolute; inset: 0; border-radius: 8px;
    background: linear-gradient(180deg, rgba(241,0,57,.18) 1%, rgba(0,0,0,.3) 100%);
}

/* Tab switch */
.up-tab-switch {
    background: var(--glass-bg, rgba(65,70,81,.1));
    border: 1px solid var(--border-color-hard, rgba(255,255,255,.08));
    border-radius: 12px; display: flex; padding: 4.5px; gap: 4px;
    height: 42px; margin-bottom: 20px;
}
.up-tab-btn {
    flex: 1; border-radius: 8px; border: none; height: 100%;
    background: transparent; color: var(--txt-sub, #9aa0ac); font-family: inherit;
    font-size: 14px; font-weight: 600; cursor: pointer; transition: .2s;
}
.up-tab-btn.active {
    background: rgba(255,255,255,.12);
    color: #fff;
}
body.light-mode .up-tab-btn {
    color: #181d27;
}
body.light-mode .up-tab-btn.active {
    background: rgba(255,255,255,.8);
    color: #181d27;
    box-shadow: 0 1px 4px rgba(0,0,0,.1);
}

/* ─── Light mode: text colors ─── */
body.light-mode .up-breadcrumb {
    color: #181d27;
}
body.light-mode .up-breadcrumb a { color: #414651; }
body.light-mode .up-breadcrumb__back { color: #414651; }
body.light-mode .up-user-name {
    color: #181d27;
}
body.light-mode .up-user-handle {
    color: #414651;
}
body.light-mode .up-user-since {
    color: #414651;
}
body.light-mode .up-follows-row {
    color: #414651;
}
body.light-mode .up-follows-row .num {
    color: #181d27;
}
body.light-mode .up-bio {
    color: #181d27;
}
body.light-mode .up-stat-card .val {
    color: #181d27;
}
body.light-mode .up-stat-card .lbl {
    color: #414651;
}
body.light-mode .up-section-header {
    color: #181d27;
}
body.light-mode .up-game-card .name {
    color: #181d27;
}
body.light-mode .up-btn-action {
    color: #181d27;
    background: transparent;
    border: none;
}
body.light-mode .up-btn-action:hover {
    background: rgba(0,0,0,.06);
}
body.light-mode .up-btn-action img {
    filter: brightness(0);
}
body.light-mode .up-btn-more {
    background: transparent;
    border: none;
}
body.light-mode .up-btn-more img {
    filter: brightness(0);
}
body.light-mode .up-page-btn {
    background: rgba(0,0,0,.05);
    color: #181d27;
}
body.light-mode .up-page-btn:hover:not(.current) {
    background: rgba(241,0,57,.1);
    color: #f10039;
}
body.light-mode .up-empty-state {
    color: #414651;
}
body.light-mode .up-private-title {
    color: #181d27;
}
body.light-mode .up-private-desc {
    color: #414651;
}
body.light-mode .up-d-item {
    color: #181d27;
}
body.light-mode .up-d-item:hover {
    background: rgba(0,0,0,.04);
}
body.light-mode .up-dropdown-menu {
    background: #ffffff;
    border-color: #e9eaeb;
    box-shadow: 0 8px 32px rgba(0,0,0,.12);
}
body.light-mode .up-d-sep {
    border-color: #e9eaeb;
}

/* Tab panes */
.up-tab-pane { display: none; }
.up-tab-pane.active { display: block; }

/* ─── CHAMPION / HONOR CARD ─── */
.up-honors-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 16px; margin-bottom: 20px; }
@media (max-width: 900px) { .up-honors-grid { grid-template-columns: 1fr; } }
.up-champion-card {
    position: relative;
    border-radius: 28px; overflow: hidden;
    border: 0.5px solid var(--champion-card-border, #d5d7da);
    padding: 16px;
    display: flex; flex-direction: column; align-items: center; gap: 16px;
    background: linear-gradient(180deg, #00B442 -106.92%, #004E1D 100%);
}
.up-champion-card.red {
    background: linear-gradient(180deg, #F10039 -36.62%, #8B0021 100%);
}
.up-champion-trophy-wrap {
    height: 222px; width: 100%;
    position: relative; z-index: 2;
    /*box-shadow: 0 6px 40px 0 rgba(0,0,0,.15);*/
    flex-shrink: 0;
}
.up-champion-trophy-wrap img {
    position: absolute; inset: 0; width: 100%; height: 100%;
    object-fit: contain; object-position: center; pointer-events: none;
}
.up-champion-trophy-wrap img.honor-wide {
    object-fit: cover;
}
.up-champion-title {
    font-size: 18px; font-weight: 600; color: #fff; line-height: 28px;
    text-align: center; width: 100%; position: relative; z-index: 2;
    word-break: break-word;
}
.up-champion-btn {
    display: flex; align-items: center; justify-content: center;
    height: 32px; padding: 0 12px; border-radius: 8px;
    background: #fafafa; border: none; color: #181d27; font-family: inherit;
    font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none;
    position: relative; z-index: 2; width: 100%;
    transition: opacity .2s;
}
.up-champion-btn:hover { opacity: .85; color: #181d27; }

/* ─── COMPETITIONS GRID ─── */
.up-comp-grid { display: grid; grid-template-columns: repeat(2,1fr); gap: 16px; margin-bottom: 20px; }

/* Empty state */
.up-empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 64px 24px;
    text-align: center;
}
.up-empty-img {
    width: 250px;
    height: 200px;
    object-fit: contain;
    pointer-events: none;
    user-select: none;
}
.up-empty-img-light {
    display: none;
}
.up-empty-img-dark {
    display: block;
}
body.light-mode .up-empty-img-dark {
    display: none;
}
body.light-mode .up-empty-img-light {
    display: block;
}
.up-empty-text {
    font-size: 18px;
    font-weight: 400;
    line-height: 28px;
    color: var(--txt-sub, #94979c);
    margin: 0;
}
body.light-mode .up-empty-text {
    color: #535862;
}

@media (max-width: 768px) {
    .up-empty-state {
        padding: 40px 16px;
    }
    .up-empty-img {
        width: 180px;
        height: 144px;
    }
    .up-empty-text {
        font-size: 14px;
        line-height: 22px;
    }
}

/* Dropdown */
.up-dropdown-wrap {
    position: absolute; top: 44px; left: 0; z-index: 200;
    display: none; min-width: 180px;
}
.up-dropdown-wrap.open { display: block; }
.up-dropdown-menu {
    background: var(--menu-bg, #1c2333);
    border: 1px solid var(--menu-border, rgba(255,255,255,.1));
    border-radius: 12px; padding: 6px;
    box-shadow: 0 8px 32px rgba(0,0,0,.32);
}
.up-d-item {
    display: flex; align-items: center; gap: 10px; padding: 10px 12px;
    border-radius: 8px; font-size: 13px; font-weight: 500;
    color: var(--txt, #f5f5f5); cursor: pointer; transition: .15s;
    justify-content: flex-start; white-space: nowrap;
}
.up-d-item:hover { background: rgba(255,255,255,.05); }
.up-d-item img { width: 18px; height: 18px; }
.up-d-item.danger { color: #f87171; }
.up-d-sep { border: none; border-top: 1px solid var(--sep, rgba(255,255,255,.08)); margin: 4px 0; }

/* Follow-button dropdown (unfollow) */
.up-follow-dropdown-wrap {
    position: absolute; top: 44px; left: 0; right: auto; z-index: 200;
    display: none; min-width: 200px;
}
.up-follow-dropdown-wrap.open { display: block; }
.up-follow-d-item {
    display: flex; align-items: center; gap: 12px; padding: 8px;
    border-radius: 12px; font-size: 14px; font-weight: 600; line-height: 20px;
    color: #f10039; cursor: pointer; transition: .15s;
    justify-content: flex-start; white-space: nowrap;
}
.up-follow-d-item:hover { background: rgba(241,0,57,.08); }
/* filter converts black → #f10039 */
.up-follow-d-item img { width: 24px; height: 24px; flex-shrink: 0; filter: invert(18%) sepia(99%) saturate(7477%) hue-rotate(342deg) brightness(98%) contrast(103%); }
.up-check-dot {
    width: 18px; height: 18px; border-radius: 50%; background: var(--primary, #f10039);
    display: flex; align-items: center; justify-content: center;
    font-size: 11px; color: #fff; flex-shrink: 0;
}

/* Pagination */
.up-pagination {
    display: flex; align-items: center; justify-content: center; gap: 6px; margin-top: 8px;
}
.up-page-btn {
    width: 40px; height: 40px; border-radius: 10px;
    background: rgba(255,255,255,.07); border: none;
    color: var(--txt, #f5f5f5); font-family: inherit; font-size: 14px; font-weight: 600;
    cursor: pointer; display: flex; align-items: center; justify-content: center;
    transition: .2s; text-decoration: none;
}
.up-page-btn.current { background: var(--primary, #f10039); color: #fff; }
.up-page-btn:hover:not(.current) { background: rgba(241,0,57,.2); color: #fff; }

/* Private profile */
.up-private-box {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    gap: 16px; padding: 64px 24px; text-align: center;
}
.up-private-lock {
    width: 72px; height: 72px; border-radius: 50%;
    background: rgba(255,255,255,.06);
    display: flex; align-items: center; justify-content: center;
}
.up-private-lock svg { opacity: .6; }
.up-private-title { font-size: 16px; font-weight: 600; color: var(--txt,#f5f5f5); }
.up-private-desc { font-size: 13px; color: var(--txt-sub,#9aa0ac); max-width: 340px; line-height: 1.7; }

/* Mobile action row — hidden on desktop */
.up-mobile-actions { display: none; }
/* Mobile-only sections — hidden on desktop */
.up-m-platforms, .up-m-suggested { display: none; }

/* Responsive */
@media (max-width: 1200px) {
    .up-grid { grid-template-columns: 240px 1fr; }
    .up-right { display: none; }
}
@media (max-width: 900px) {
    .up-grid { grid-template-columns: 1fr; }
    .up-left { display: none; }
    .up-stats-row { grid-template-columns: repeat(2,1fr); }
    .up-comp-grid { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
    .up-honors-grid { grid-template-columns: 1fr; }
    .up-btn-row { flex-wrap: wrap; }
}

/* Narrow desktop: keep the action buttons on one line, truncate a long name / handle instead */
@media (min-width: 769px) {
    .up-header-actions { flex-shrink: 0; }
    .up-header-user, .up-user-info { min-width: 0; }
    .up-user-name > span, .up-user-info .up-user-handle { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
}

/* ─── Mobile (≤ 768px) ─── */
@media (max-width: 768px) {
    /* Full-bleed below the fixed mobile header (~50px bar + 1px border). */
    body.user-profile-page .wrapper { margin-top: 64px !important; }
    body.user-profile-page .wrapper > .container { width: 100%; max-width: none; padding: 0; }
    body.user-profile-page .panel-main { padding: 0; }
    body.user-profile-page .panel-main .panel-body { margin: 0 !important; width: 100%; overflow: visible; }

    /* Strip card shell */
    .up-center {
        padding: 0;
        border: none;
        border-radius: 0;
        background: transparent;
        position: relative;
    }
    .up-center::before {
        content: '';
        position: absolute;
        top: 44px;
        right: 0;
        left: 0;
        height: 149px;
        background: var(--bg-all, #111827);
        z-index: 0;
    }
    .up-center > * { position: relative; z-index: 1; }

    /* Breadcrumb */
    .up-breadcrumb { height: 36px; padding: 8px 16px; margin-bottom: 16px; font-size: 14px; line-height: 20px; }

    /* ── Profile header ── */
    .up-header {
        flex-direction: row;
        align-items: flex-start;
        gap: 8px;
        height: 57px;
        padding: 4px 16px 0;
        margin-bottom: 0;
    }
    /* Avatar smaller */
    .up-avatar-wrap { width: 65px; height: 65px; }
    .up-avatar-wrap.is-pro::before {
        inset: -3px;
        padding: 3px;
    }
    .up-avatar-wrap img.avatar-img { width: 65px; height: 65px; }
    .up-avatar-wrap img.avatar-ring-img {
        inset: -2px;
        width: calc(100% + 4px); height: calc(100% + 4px);
    }

    /* Name / handle */
    .up-user-name { font-size: 14px; font-weight: 400; line-height: 20px; gap: 4px; }
    .up-pro-badge { width: 16px; height: 16px; }
    .up-rating { height: 18px; padding: 0 6px; font-size: 10px; bottom: -8px; }
    .up-rating img { width: 11px; height: 11px; }
    .up-rating span { padding-top: 2px; }
    .up-user-name .icon-blue-tick { font-size: 14px; }
    .up-user-handle { font-size: 11px; line-height: 14px; }
    .up-user-since {
        position: absolute;
        top: 85px;
        right: 16px;
        font-size: 11px;
        line-height: 14px;
        margin: 0;
        white-space: normal;
    }

    /* Hide desktop button row; keep social icons */
    .up-header-actions { gap: 6px; }
    .up-header-actions .up-btn-row { display: none; }

    /* Social icons — 24 × 24 px */
    .up-social-icon {
        width: 24px; height: 24px;
        padding: 6.857px;
        border-radius: 85.714px;
    }
    .up-social-icon i { font-size: 12px; }

    /* Follows row */
    .up-follows-row {
        /* Keep the counter group clear of the 65px avatar and its 16px gutter. */
        padding: 0 89px 0 16px;
        gap: 16px;
        margin-bottom: 8px;
        font-size: 11px;
        transform: translateY(-11px);
    }
    .up-follows-row .num { font-size: 14px; font-weight: 600; margin-left: 4px; }

    /* Bio */
    .up-bio {
        padding: 0 16px;
        font-size: 12px;
        line-height: 19px;
        height: 38px;
        margin-top: 29px;
        margin-bottom: 85px;
        overflow: hidden;
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
    }

    /* ── Mobile action buttons ── */
    .up-mobile-actions {
        display: flex;
        gap: 8px;
        padding: 0 16px;
        margin: 0;
        position: absolute;
        top: 217px;
        right: 0;
        left: 0;
    }
    .up-mobile-actions .up-btn-action {
        flex: 1;
        justify-content: center;
        height: 32px;
        border-radius: 8px;
        border: 1px solid var(--border-color-hard, rgba(255,255,255,.08));
        background: transparent;
        font-size: 12px; font-weight: 600;
    }
    body.light-mode .up-mobile-actions .up-btn-action {
        border-color: rgba(0,0,0,.1);
        color: #181d27;
    }
    body.light-mode .up-mobile-actions .up-btn-action img {
        filter: brightness(0);
    }
    .up-mobile-actions .up-btn-follow {
        flex: 1;
        height: 32px;
        border-radius: 8px;
        font-size: 12px; font-weight: 600;
        justify-content: center;
    }

    /* ── Stat cards ── */
    .up-stats-row {
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        padding: 0 16px;
        margin-bottom: 16px;
    }
    .up-stat-card {
        border-radius: 13.125px;
        padding: 8px 2px 16px;
        height: 80px;
        display: flex; flex-direction: column;
        align-items: center; justify-content: space-between;
    }
    .up-stat-card .val { font-size: 18px; font-weight: 600; line-height: 28px; }
    .up-stat-card .lbl { font-size: 11px; line-height: 14px; text-align: center; }

    /* ── Section headers ── */
    .up-section-header { height: 20px; padding: 0 16px; margin-bottom: 8px; line-height: 20px; }
    .up-games-empty { margin: 0 16px 16px; }

    /* ── Games row ── */
    .up-games-swiper { margin-bottom: 0; }
    .up-games-row {
        display: flex;
        gap: 8px;
        padding: 0 16px;
        margin-bottom: 16px;
        overflow: hidden;
    }
    .up-game-card { width: 241px; min-width: 242px; height: 88px; flex: 0 0 241px; }

    /* ── Tab switch ── */
    .up-tab-switch {
        position: relative;
        margin: 0 16px 16px;
        background: #1c1f23;
        border-color: #373a41;
        border-radius: 12px;
        height: 42px;
        padding: 4.482px;
        gap: 4px;
    }
    .up-tab-btn {
        color: #9aa0ac;
        font-size: 14px;
        font-weight: 600;
        border-radius: 8px;
    }
    .up-tab-btn:hover { background: rgba(255,255,255,.08); color: #f5f5f5; }
    .up-tab-btn.active {
        background: #181d27;
        color: #fff;
    }
    .up-tab-btn.active:hover { background: #23252a; color: #fff; }
    body.light-mode .up-tab-switch { background: #f2f4f7; border-color: #e9eaeb; }
    body.light-mode .up-tab-btn.active {
        background: #fff;
        color: #181d27;
        box-shadow: 0 1px 4px rgba(16,24,40,.12);
    }
    body.light-mode .up-tab-btn {
        color: #535862;
    }
    body.light-mode .up-tab-btn:hover { background: #e9eaeb; color: #181d27; }
    body.light-mode .up-tab-btn.active:hover { background: #fff; color: #181d27; }

    /* Honor cards full-width on mobile */
    .up-honors-grid { grid-template-columns: 1fr; padding: 0 16px; }
    .up-champion-card { border-radius: 28px; }
    .up-champion-trophy-wrap { height: 178px; }
    .up-champion-title { font-size: 14px; line-height: 20px; }

    /* Competitions */
    .up-comp-grid { padding: 0 16px; }

    /* Posts feed — same side gutter as the honors/competitions tabs */
    .posts-feed-wrapper { padding: 0 16px; }

    /* ── Mobile more button ── */
    .up-mobile-more {
        width: 32px; height: 32px; border-radius: 8px;
        background: transparent;
        border: 1px solid var(--border-color-hard, rgba(255,255,255,.08));
        display: flex; align-items: center; justify-content: center;
        cursor: pointer; flex-shrink: 0; transition: .2s;
    }
    body.light-mode .up-mobile-more { border-color: rgba(0,0,0,.1); }
    .up-mobile-more img { width: 16px; height: 16px; filter: brightness(10); }
    body.light-mode .up-mobile-more img { filter: brightness(0); }

    /* ── Mobile: Gaming Platforms ── */
    .up-m-platforms, .up-m-suggested { display: block; margin-bottom: 16px; }
    .up-m-suggested { margin-bottom: 33px; }
    .up-m-section-hdr {
        display: flex; flex-direction: row; align-items: center; gap: 4px;
        /*justify-content: flex-end;*/
        padding: 0 16px; margin-bottom: 8px;
    }
    .up-m-section-hdr .hdr-title {
        font-size: 14px; font-weight: 600; line-height: 20px;
        color: var(--txt, #f5f5f5); white-space: nowrap;
    }
    body.light-mode .up-m-section-hdr .hdr-title { color: #181d27; }
    .up-m-section-hdr img { width: 16px; height: 16px; flex-shrink: 0; }

    /* Swiper platforms */
    .up-m-platforms-swiper { height: 54px; padding: 0 16px !important; direction: rtl; overflow: hidden; }
    .up-m-platform-item {
        display: flex !important; flex-direction: column; gap: 4px;
        align-items: center; width: 71.6px !important;
        cursor: pointer;
    }
    .up-m-platform-icon-wrap {
        width: 32px; height: 32px; border-radius: 114.286px;
        background: rgba(241, 0, 57, 0.15);
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }
    .up-m-platform-icon-wrap i { font-size: 16px; color: #f10039; line-height: 1; display: block; }
    .up-m-platform-icon-wrap img.console-svg-icon { width: 18px; height: 18px; object-fit: contain; filter: invert(10%) sepia(99%) saturate(7000%) hue-rotate(342deg) brightness(100%) contrast(110%); }
    .up-m-platform-name {
        font-size: 12px; font-weight: 600; line-height: 18px;
        color: #9aa0ac; text-align: center;
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        width: 100%;
    }
    /* Swiper pagination → custom pill style */
    .up-m-platforms-pagination { height: 2.519px; margin-top: 8px !important; text-align: center; position: static !important; }
    .up-m-platforms-pagination .swiper-pagination-bullet {
        background: #d5d7da; opacity: 1;
        width: 6px; height: 2.519px; border-radius: 62.963px; display: inline-block;
    }
    .up-m-platforms-pagination .swiper-pagination-bullet-active {
        background: #f10039; width: 14.481px;
    }

    /* ── Mobile: Suggested Users ── */
    .up-m-suggested-row {
        direction: rtl;
        overflow: hidden;
        padding: 0 16px !important;
        scrollbar-width: none;
    }
    .up-m-suggested-row::-webkit-scrollbar { display: none; }
    .up-m-suggested-card {
        display: flex; flex-direction: column; gap: 4px;
        align-items: center; width: 112px; flex-shrink: 0;
        padding: 4.375px 0;
    }
    .up-m-suggested-link {
        display: flex; flex-direction: column; gap: 4px;
        align-items: center; width: 100%;
        text-decoration: none;
    }
    .up-m-sug-avatar {
        width: 56px; height: 56px; object-fit: cover; border-radius: 50%;
        flex-shrink: 0;
    }
    .up-m-suggested-name {
        font-size: 12px; font-weight: 400; line-height: 19px;
        color: #9aa0ac; text-align: center;
        overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        width: 100%;
    }
    .up-m-suggested-btn {
        margin-top: 8px;
        height: 35px; padding: 0 12px; border-radius: 8px;
        background: transparent;
        border: 1px solid var(--border-color-hard, rgba(255,255,255,.12));
        font-size: 12px; font-weight: 600; line-height: 18px;
        color: var(--txt, #f5f5f5); white-space: nowrap;
        display: flex; align-items: center; justify-content: center;
        text-decoration: none; cursor: pointer; transition: .15s;
    }
    .up-m-suggested-btn:hover { background: rgba(255,255,255,.06); }
    body.light-mode .up-m-suggested-btn { color: #181d27; border-color: rgba(0,0,0,.12); }
    body.light-mode .up-m-suggested-btn:hover { background: rgba(0,0,0,.04); }
    body.light-mode .up-bio { color: #414651; }
    body.light-mode .up-m-platform-name,
    body.light-mode .up-m-suggested-name { color: #414651; }
    .up-tab-switch::before {
        content: '';
        position: absolute;
        top: -17px;
        right: -16px;
        left: -16px;
        height: 1px;
        background: var(--border-color-hard, rgba(255,255,255,.08));
    }
}

/* ─── Gaming Platforms Modal ─── */
@keyframes up-overlay-in {
    from { opacity: 0; }
    to   { opacity: 1; }
}
@keyframes up-modal-in {
    from { opacity: 0; transform: scale(0.82) translateY(32px); }
    to   { opacity: 1; transform: scale(1)    translateY(0); }
}
.up-platforms-overlay {
    display: none;
    position: fixed; inset: 0; z-index: 9100;
    background: rgba(10,11,13,0.65);
    align-items: center; justify-content: center;
    padding: 16px;
}
.up-platforms-overlay.open {
    display: flex;
    animation: up-overlay-in 0.18s ease forwards;
}
.up-platforms-overlay.open .up-platforms-modal {
    animation: up-modal-in 0.38s cubic-bezier(0.22, 1, 0.36, 1) forwards;
}

.up-platforms-modal {
    background: rgba(255,255,255,0.92);
    backdrop-filter: blur(24px);
    -webkit-backdrop-filter: blur(24px);
    border-radius: 24px;
    width: 100%; max-width: 714px;
    overflow: hidden;
    direction: rtl;
}
body:not(.light-mode) .up-platforms-modal {
    background: var(--Modal-background, rgba(0, 0, 0, 0.85));
    border: 1px solid rgba(255,255,255,0.08);
}

.up-platforms-header {
    display: flex; flex-direction: row-reverse; align-items: center;
    justify-content: flex-end;
    padding: 8px 8px 8px 4px;
    border-bottom: 1px solid rgba(0,0,0,0.08);
}
body:not(.light-mode) .up-platforms-header {
    border-bottom-color: rgba(255,255,255,0.08);
}
.up-platforms-header-title {
    font-size: 16px; font-weight: 600; line-height: 24px;
    color: #181d27; padding: 0 8px;
    white-space: nowrap;
}
body:not(.light-mode) .up-platforms-header-title { color: #f5f5f5; }

.up-platforms-close {
    width: 44px; height: 44px; border-radius: 8px;
    background: transparent; border: none;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; flex-shrink: 0; transition: background .15s;
}
.up-platforms-close:hover { background: rgba(0,0,0,0.06); }
body:not(.light-mode) .up-platforms-close:hover { background: rgba(255,255,255,0.08); }
.up-platforms-close img { width: 24px; height: 24px; opacity: 0.7; }
body:not(.light-mode) .up-platforms-close img { filter: brightness(0) invert(1); opacity: 0.7; }

.up-platforms-body {
    padding: 24px;
    display: flex; flex-wrap: wrap;
    gap: 40px 24px;
    justify-content: center;
}

.up-platform-item {
    display: flex; flex-direction: column; align-items: center; gap: 8px;
    width: 154px;
}

.up-platform-icon-circle {
    width: 40px; height: 40px; border-radius: 50%;
    background: rgba(241,0,57,0.15);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.up-platform-icon-circle i {
    font-size: 18px; color: #f10039; line-height: 1; display: block;
}
.up-platform-icon-circle svg,
.up-platform-icon-circle img.console-svg-icon {
    width: 22px; height: 22px;
    object-fit: contain; color: #f10039;
    filter: invert(10%) sepia(99%) saturate(7000%) hue-rotate(342deg) brightness(100%) contrast(110%);
}

.up-platform-name {
    font-size: 14px; font-weight: 600; line-height: 20px;
    color: #181d27; text-align: center;
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    width: 100%;
}
body:not(.light-mode) .up-platform-name { color: #f5f5f5; }

.up-platform-username {
    display: flex; align-items: center; gap: 8px;
    background: rgba(250,250,250,0.7);
    padding: 4px 8px; border-radius: 100px;
    cursor: pointer; transition: background .15s;
    max-width: 100%;
}
body:not(.light-mode) .up-platform-username {
    background: rgba(255,255,255,0.08);
}
.up-platform-username:hover { background: rgba(241,0,57,0.08); }
.up-platform-username span {
    font-size: 14px; line-height: 20px; color: #414651;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    max-width: 100px;
    direction: ltr;
}
body:not(.light-mode) .up-platform-username span { color: #9aa0ac; }
.up-platform-username img.copy-icon { width: 16px; height: 16px; flex-shrink: 0; }
body:not(.light-mode) .up-platform-username img.copy-icon { filter: invert(1) opacity(0.5); }

@media (max-width: 560px) {
    .up-platform-item { width: 100px; }
    .up-platform-username span { max-width: 72px; font-size: 12px; }
    .up-platforms-body { gap: 24px 12px; padding: 16px; }
}

/* ─── Mobile platforms bottom sheet rows ─── */
.up-platforms-sheet-list {
    display: flex; flex-direction: column; gap: 8px;
    padding: 8px 16px 16px;
    direction: ltr;
}
.up-platforms-sheet-row {
    display: flex; align-items: center; gap: 4px;
    width: 100%;
    opacity: 0;
    transform: translateY(6px);
    transition: opacity .2s ease, transform .2s ease;
}
#up-platforms-sheet-overlay.open .up-platforms-sheet-row {
    opacity: 1; transform: translateY(0);
    transition: opacity .28s ease, transform .28s ease;
}
#up-platforms-sheet-overlay.open .up-platforms-sheet-row:nth-child(1) { transition-delay: .08s; }
#up-platforms-sheet-overlay.open .up-platforms-sheet-row:nth-child(2) { transition-delay: .13s; }
#up-platforms-sheet-overlay.open .up-platforms-sheet-row:nth-child(3) { transition-delay: .18s; }
#up-platforms-sheet-overlay.open .up-platforms-sheet-row:nth-child(4) { transition-delay: .23s; }
#up-platforms-sheet-overlay.open .up-platforms-sheet-row:nth-child(5) { transition-delay: .28s; }
#up-platforms-sheet-overlay.open .up-platforms-sheet-row:nth-child(6) { transition-delay: .33s; }
.up-platforms-sheet-name {
    font-size: 12px; line-height: 19px;
    color: rgba(206,207,210,1);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    margin-right: auto;
}
body.light-mode .up-platforms-sheet-name { color: #414651; }
.up-platforms-sheet-username {
    display: flex; align-items: center; gap: 4px;
    background: #fafafa; padding: 4px 8px; border-radius: 100px;
    cursor: pointer; transition: background .15s; flex-shrink: 0;
    direction: ltr;
}
body:not(.light-mode) .up-platforms-sheet-username { background: rgba(255,255,255,0.08); }
.up-platforms-sheet-username:hover { background: rgba(241,0,57,0.12); }
.up-platforms-sheet-username span {
    font-size: 12px; line-height: 19px; color: #414651;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    max-width: 120px;
}
body:not(.light-mode) .up-platforms-sheet-username span { color: #9aa0ac; }
.up-platforms-sheet-username img.copy-icon {
    width: 12px; height: 12px; flex-shrink: 0;
}
body:not(.light-mode) .up-platforms-sheet-username img.copy-icon { filter: invert(1) opacity(0.5); }
.up-m-section-hdr { cursor: pointer; }
.up-m-section-hdr:hover .hdr-title { color: var(--primary, #f10039); }

/* ─── Mobile bottom sheet ─── */
.up-sheet-overlay {
    display: flex;
    position: fixed; inset: 0; z-index: 9000;
    background: rgba(10,11,13,0.65);
    align-items: flex-end; justify-content: center;
    opacity: 0; visibility: hidden; pointer-events: none;
    transition: opacity .38s ease, visibility 0s linear .38s;
}
.up-sheet-overlay.open {
    opacity: 1; visibility: visible; pointer-events: auto;
    transition: opacity .38s ease, visibility 0s linear 0s;
}
.up-sheet {
    background: var(--bg-all, #111827);
    border-radius: 20px 20px 0 0;
    box-shadow: 0 -4px 12.2px 0 rgba(255,255,255,.04);
    width: 100%;
    overflow: hidden;
    transform: translateY(100%);
    will-change: transform;
    transition: transform .42s cubic-bezier(.22,1,.36,1);
}
.up-sheet-overlay.open .up-sheet {
    transform: translateY(0);
    transition: transform .42s cubic-bezier(.32,.72,0,1);
}
.up-sheet-item {
    opacity: 0;
    transform: translateY(6px);
    transition: background .15s, opacity .2s ease, transform .2s ease;
}
.up-sheet-overlay.open .up-sheet-item {
    opacity: 1;
    transform: translateY(0);
    transition: background .15s, opacity .28s ease, transform .28s ease;
}
.up-sheet-overlay.open .up-sheet-item:nth-child(1) { transition-delay: .08s; }
.up-sheet-overlay.open .up-sheet-item:nth-child(2) { transition-delay: .13s; }
.up-sheet-overlay.open .up-sheet-item:nth-child(3) { transition-delay: .18s; }
.up-sheet-overlay.open .up-sheet-item:nth-child(4) { transition-delay: .23s; }
body.light-mode .up-sheet { background: #ffffff; box-shadow: 0 -4px 12.2px 0 rgba(0,0,0,.08); }
.up-sheet-handle-wrap {
    display: flex; align-items: center; justify-content: center;
    padding: 10px;
}
.up-sheet-handle {
    width: 52px; height: 5px; border-radius: 200px;
    background: #23252a;
}
body.light-mode .up-sheet-handle { background: #d5d7da; }
.up-sheet-list {
    display: flex; flex-direction: column; align-items: flex-start;
    padding: 4px 16px 16px;
}
.up-sheet-item {
    display: flex; align-items: center; gap: 12px;
    padding: 8px; border-radius: 12px;
    cursor: pointer; transition: background .15s;
    text-decoration: none;
}
.up-sheet-item:hover { background: rgba(255,255,255,.05); }
body.light-mode .up-sheet-item:hover { background: rgba(0,0,0,.04); }
.up-sheet-item span {
    font-size: 14px; font-weight: 600; line-height: 20px;
    color: var(--txt-sub, #414651); text-align: right;
}
body.light-mode .up-sheet-item span { color: #414651; }
.up-sheet-item span.danger { color: #f10039; }
.up-sheet-item svg, .up-sheet-item img.sheet-icon { width: 20px; height: 20px; flex-shrink: 0; }
.up-sheet-item img.sheet-icon.danger-icon { filter: invert(18%) sepia(99%) saturate(7477%) hue-rotate(342deg) brightness(98%) contrast(103%); }

/* Block confirm modal */
.up-block-modal-overlay {
    position: fixed; inset: 0; z-index: 9999;
    background: rgba(0,0,0,.45);
    display: flex; align-items: center; justify-content: center;
}
.up-block-modal {
    background: #fff; border-radius: 10px;
    padding: 24px 28px; max-width: 320px; width: 90%;
    text-align: center; direction: rtl;
}
.up-block-modal p {
    font-size: 15px; font-weight: 600; color: #2d3748; margin-bottom: 18px;
}
@media (prefers-color-scheme: dark) {
    .up-block-modal { background: #1f2937; }
    .up-block-modal p { color: #e5e7eb; }
}
[data-theme="dark"] .up-block-modal { background: #1f2937; }
[data-theme="dark"] .up-block-modal p { color: #e5e7eb; }
[data-theme="light"] .up-block-modal,
body.light-mode .up-block-modal { background: #fff; }
[data-theme="light"] .up-block-modal p,
body.light-mode .up-block-modal p { color: #2d3748; }
</style>

{{-- ═══════════════════════════════════════════════════ --}}
<div class="up-center">

    {{-- Breadcrumb --}}
    <div class="up-breadcrumb">
        <a href="{{ route('dashboard') }}" class="up-breadcrumb__back">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M14.43 5.93L20.5 12L14.43 18.07" stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M3.5 12H20.33" stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
        {{ $user->displayName(false) }}
        @auth
            <a class="ms-auto" href="{{ route('dashboard.head-to-head', ['players' => [$user->id]]) }}">Head to Head</a>
        @endauth
    </div>

    {{-- Header --}}
    <div class="up-header align-items-start">

      {{-- RIGHT: avatar + info --}}
      <div class="up-header-user">
          <div class="up-avatar-wrap {{ $user->isVIP() ? 'is-pro' : '' }}">
              <img class="avatar-img" src="{{ $user->avatar() }}" onerror="this.src='/assets/img/default.jpg'" alt="{{ $user->displayName(false) }}">
              @if($user->rateCount() > 0)
                  <div class="up-rating" title="امتیاز به عنوان برگزارکننده ({{ number_format($user->rateCount()) }} رای)">
                      <img src="{{ asset('assets/img/icons/rating-star-filled.svg') }}" alt="">
                      <span>{{ number_format($user->rateAverage(), 1) }}</span>
                  </div>
              @endif
{{--              <img class="avatar-ring-img" src="{{ asset('assets/img/profile-icons/avatar-ring.svg') }}" alt="">--}}
          </div>
          <div class="up-user-info">
              <div class="up-user-name">
                  <span>{{ $user->displayName(false) }}</span>
                  @if($user->isVIP())
                      <img class="up-pro-badge" src="{{ asset('assets/img/profile-icons/icon-pro.svg') }}" alt="PRO" width="20" height="20" title="کاربر ویژه">
                  @endif
                  {!! $user->tickIcon() !!}
              </div>
              <div class="up-user-handle">{{ '@'.$user->username }}</div>
              <div class="up-user-since">
                  زمان عضویت: {{ \Morilog\Jalali\Jalalian::fromCarbon(\Carbon\Carbon::parse($user->created_at))->format('d F Y') }}
              </div>
          </div>
      </div>

      {{-- LEFT: buttons + social icons --}}
      <div class="up-header-actions">
          <div class="up-btn-row">
            <button class="up-btn-action" id="up-btn-platforms">
                <img src="{{ asset('assets/img/profile-icons/icon-user-tag.svg') }}" alt="">
                پلتفرم‌های گیمینگ
            </button>

            @auth
                @if(auth()->id() !== $user->id)
                    <a href="{{ route('chats') }}?chat_id=User_{{ $user->id }}" class="up-btn-action">
                        <img src="{{ asset('assets/img/profile-icons/icon-message.svg') }}" alt="">
                        ارسال پیام
                    </a>
                    @if($isBlocked)
                      <button class="up-btn-follow blocked" id="up-btn-unblock-main" data-user="{{ $user->id }}">
                        آنبلاک
                      </button>
                    @else
                      <div style="position:relative;">
                      <button class="up-btn-follow {{ $isFollowing ? 'following' : '' }}" id="up-btn-follow" data-user="{{ $user->id }}">
                          @if($isFollowing)
                              <img src="{{ asset('assets/img/profile-icons/icon-check.svg') }}" alt="">
                              دنبال شده
                          @elseif($hasRequested)
                              درخواست ارسال شد
                          @else
                              دنبال کردن
                          @endif
                      </button>
                      @if($isFollowing)
                      <div class="up-follow-dropdown-wrap" id="up-follow-dropdown">
                        <div class="up-dropdown-menu">
                          <div class="up-follow-d-item" id="up-dd-unfollow" data-user="{{ $user->id }}">
                            <img src="{{ asset('assets/img/profile-icons/icon-profile-remove.svg') }}" alt="">
                            لغو دنبال کردن
                          </div>
                        </div>
                      </div>
                      @endif
                      </div>
                    @endif
                @endif
            @else
                <a href="{{ route('login') }}" class="up-btn-follow">دنبال کردن</a>
            @endauth

            @if(!auth()->check() || auth()->id() !== $user->id)
            <div class="up-btn-more" id="up-btn-more">
              <img src="{{ asset('assets/img/profile-icons/icon-more.svg') }}" alt="">
            </div>
            @endif
          </div>
          <div class="up-social-icons">
            @php $socials = $user->socials(true, true); @endphp
            @foreach($socials as $social)
              <a class="up-social-icon" href="{{ $social['profileUrl'] ?? $social['url'] ?? '#' }}" target="_blank" rel="noopener" title="{{ $social['name'] ?? '' }}">
                {!! $social['icon'] ?? '' !!}
              </a>
            @endforeach
          </div>
      </div>


      {{-- Dropdown (visible only to authenticated non-owners) --}}
      @auth
        @if(auth()->id() !== $user->id)
          <div class="up-dropdown-wrap" id="up-profile-dropdown">
            <div class="up-dropdown-menu">
              @if($isBlocked)
              <div class="up-d-item" id="up-dd-unblock" data-user="{{ $user->id }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                  <path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/>
                  <circle cx="9" cy="7" r="4"/>
                  <polyline points="17 11 19 13 23 9"/>
                </svg>
                آنبلاک کردن
              </div>
              @else
              <div class="up-d-item" id="up-dd-block" data-user="{{ $user->id }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                  <path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/>
                  <circle cx="9" cy="7" r="4"/>
                  <line x1="18" y1="8" x2="23" y2="13"/>
                  <line x1="23" y1="8" x2="18" y2="13"/>
                </svg>
                بلاک کردن
              </div>
              @endif
              <div class="up-d-item" id="up-dd-report" data-user="{{ $user->id }}" data-username="{{ $user->username }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                  <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                  <line x1="12" y1="9" x2="12" y2="13"/>
                  <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
                گزارش
              </div>
            </div>
          </div>
        @endif
      @endauth
    </div>{{-- /up-header --}}

    {{-- Mobile action buttons (hidden on desktop) --}}
    @auth
      @if(auth()->id() !== $user->id)
        <div class="up-mobile-actions">

          @if($isBlocked)
            <button class="up-btn-follow blocked" id="up-btn-unblock-mobile" data-user="{{ $user->id }}">
              آنبلاک
            </button>
          @else
            <button class="up-btn-follow {{ $isFollowing ? 'following' : '' }}" id="up-btn-follow-mobile" data-user="{{ $user->id }}">
              @if($isFollowing)
                <img src="{{ asset('assets/img/profile-icons/icon-check.svg') }}" alt="">
                دنبال شده
              @elseif($hasRequested)
                درخواست ارسال شد
              @else
                دنبال کردن
              @endif
            </button>
          @endif
          <a href="{{ route('chats') }}?chat_id=User_{{ $user->id }}" class="up-btn-action">
            <img src="{{ asset('assets/img/profile-icons/icon-message.svg') }}" alt="">
            ارسال پیام
          </a>
              <button class="up-mobile-more" id="up-mobile-more">
                  <img src="{{ asset('assets/img/profile-icons/icon-more.svg') }}" alt="">
              </button>
        </div>

        {{-- Mobile unfollow sheet (shown when "دنبال شده" is tapped) --}}
        @if($isFollowing)
        <div class="up-sheet-overlay" id="up-unfollow-sheet-overlay">
          <div class="up-sheet">
            <div class="up-sheet-handle-wrap">
              <div class="up-sheet-handle"></div>
            </div>
            <div class="up-sheet-list">
              <div class="up-sheet-item" id="up-sheet-unfollow" data-user="{{ $user->id }}">
                <img src="{{ asset('assets/img/profile-icons/icon-profile-remove.svg') }}" alt="" class="sheet-icon danger-icon">
                <span class="danger">لغو دنبال کردن</span>
              </div>
            </div>
          </div>
        </div>
        @endif

        {{-- Mobile bottom sheet --}}
        <div class="up-sheet-overlay" id="up-sheet-overlay">
          <div class="up-sheet">
            <div class="up-sheet-handle-wrap">
              <div class="up-sheet-handle"></div>
            </div>
            <div class="up-sheet-list">
              @if($isBlocked)
              <div class="up-sheet-item" id="up-sheet-unblock" data-user="{{ $user->id }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                  <path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/>
                  <circle cx="9" cy="7" r="4"/>
                  <polyline points="17 11 19 13 23 9"/>
                </svg>
                <span>آنبلاک کردن</span>
              </div>
              @else
              <div class="up-sheet-item" id="up-sheet-block" data-user="{{ $user->id }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                  <path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/>
                  <circle cx="9" cy="7" r="4"/>
                  <line x1="18" y1="8" x2="23" y2="13"/>
                  <line x1="23" y1="8" x2="18" y2="13"/>
                </svg>
                <span>بلاک کردن</span>
              </div>
              @endif
              <div class="up-sheet-item" id="up-sheet-report" data-user="{{ $user->id }}" data-username="{{ $user->username }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                  <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                  <line x1="12" y1="9" x2="12" y2="13"/>
                  <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
                <span>گزارش</span>
              </div>
            </div>
          </div>
        </div>
      @endif
    @else
      <div class="up-mobile-actions">
        <a href="{{ route('login') }}" class="up-btn-follow" style="flex:1;text-align:center;">دنبال کردن</a>
      </div>
    @endauth

    {{-- Block Confirm Modal --}}
    <div class="up-block-modal-overlay" id="up-block-modal-overlay" style="display:none;">
      <div class="up-block-modal">
        <p>آیا از بلاک کردن این کاربر مطمئن هستید؟</p>
        <div class="invite-actions">
          <button type="button" id="up-block-confirm-yes" class="invite-btn accept-button">بلاک کن</button>
          <button type="button" id="up-block-confirm-no" class="invite-btn deny-button">انصراف</button>
        </div>
      </div>
    </div>

    {{-- Follows --}}
    <div class="up-follows-row">
      <div><span class="num">{{ number_format($user->countFollowings()) }}</span> دنبال میکند</div>
      <div><span class="num">{{ number_format($user->countFollowers()) }}</span> دنبال کننده</div>
    </div>

    {{-- Bio --}}
    <p class="up-bio">{{ $user->biography() }}</p>

    {{-- Stats --}}
    <div class="up-stats-row">
      <div class="up-stat-card">
        <div class="val">{{ number_format($user->rank ?? 0) }}</div>
        <div class="lbl">امتیاز</div>
      </div>
      <div class="up-stat-card">
        <div class="val">{{ number_format($user->participations()->count()) }}</div>
        <div class="lbl">تورنمنت های بازی شده</div>
      </div>
      <div class="up-stat-card">
        <div class="val">{{ number_format($user->placement() ?? 0) }}</div>
        <div class="lbl">رتبه جهانی</div>
      </div>
    </div>
    {{-- Mobile: Gaming Platforms --}}
    @if($favoriteGames->isNotEmpty())
        <div class="up-m-platforms">
            <div class="up-m-section-hdr">
                <img src="{{ asset('assets/img/profile-icons/icon-user-tag.svg') }}" alt="" width="16" height="16">
                <span class="hdr-title">آی‌دی من در پلتفرم‌های گیمینگ</span>
            </div>
            <div class="swiper swiper-container up-m-platforms-swiper">
                <div class="swiper-wrapper">
                    @foreach($favoriteGames->take(6) as $fg)
                        <div class="swiper-slide up-m-platform-item">
                            <div class="up-m-platform-icon-wrap">
                                {!! optional($fg->console)->icon !!}
                            </div>
                            <span class="up-m-platform-name">{{ optional($fg->console)->name('fa') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="swiper-pagination up-m-platforms-pagination"></div>
        </div>
    @endif

    {{-- Favorite games --}}
    @php
      $gamesWithData = $likedGames;
      $isOwnProfile = auth()->id() === $user->id;
    @endphp
    @if($gamesWithData->isNotEmpty() || $isOwnProfile)
      <div class="up-section-header">
        @if($isOwnProfile)
          <a href="{{ route('onboarding.games', ['from' => 'profile']) }}" class="up-section-link">{{ $gamesWithData->isNotEmpty() ? 'ویرایش' : 'انتخاب' }}</a>
        @endif
        بازی های محبوب
        <img src="{{ asset('assets/img/profile-icons/icon-heart.svg') }}" alt="">
      </div>
    @endif
    @if($gamesWithData->isEmpty() && $isOwnProfile)
      <a href="{{ route('onboarding.games', ['from' => 'profile']) }}" class="up-games-empty">هنوز بازی محبوبی انتخاب نکرده‌ای. برای انتخاب کلیک کن.</a>
    @endif
    @if($gamesWithData->isNotEmpty())
      <div class="swiper swiper-container up-games-swiper">
      <div class="swiper-wrapper up-games-row">
        @foreach($gamesWithData as $game)
          <a href="{{ $game->slug ? route('games.single', $game->slug) : '#' }}" class="swiper-slide up-game-card">
            <span class="name">{{ $game->name }}</span>
            <div class="up-game-thumb">
              @php
                $gameThumb = getImage($game->gamePictures, 0, 'thumb') ?: getImage($game->gamePictures, 0, 'original');
              @endphp
              @if($gameThumb)
                <img src="{{ $gameThumb }}" onerror="this.remove()" alt="{{ $game->name }}">
              @endif
            </div>
          </a>
        @endforeach
      </div>
      </div>
    @endif


    {{-- Mobile: Suggested Users --}}
    @if($suggestedUsers->isNotEmpty())
    <div class="up-m-suggested">
      <div class="up-m-section-hdr">
        <img src="{{ asset('assets/img/profile-icons/icon-user-tag.svg') }}" alt="" width="16" height="16">
        <span class="hdr-title">کاربران پیشنهادی</span>
      </div>
      <div class="swiper swiper-container up-m-suggested-row">
        <div class="swiper-wrapper">
        @foreach($suggestedUsers as $su)
          <div class="swiper-slide up-m-suggested-card">
            <a href="{{ route('dashboard.user.profile', $su->username) }}" class="up-m-suggested-link">
              <img src="{{ $su->avatar() }}" alt="{{ $su->displayName() }}" class="up-m-sug-avatar"
                   onerror="this.src='/assets/img/default.jpg'">
              <span class="up-m-suggested-name">{{ $su->displayName() }}</span>
            </a>
            <a href="{{ route('dashboard.user.profile', $su->username) }}" class="up-m-suggested-btn">دنبال کردن</a>
          </div>
        @endforeach
        </div>
      </div>
    </div>
    @endif

    {{-- Tab switch --}}
    <div class="up-tab-switch">
      <button class="up-tab-btn" data-tab="competitions">مسابقات</button>
      <button class="up-tab-btn" data-tab="posts">پست ها</button>
      <button class="up-tab-btn active" data-tab="honors">افتخارات</button>
    </div>

    {{-- ══ TAB: HONORS ══ --}}
    <div class="up-tab-pane active" id="up-tab-honors">
      @if($isPrivate)
        @include('frontend.dashboard.partials.private-profile')
      @elseif($awards->isNotEmpty())
        @php $honorImages = ['honor-1.png','honor-2.png','honor-3.png','honor-4.png','honor-5.png','honor-6.png','honor-7.png']; @endphp
        <div class="up-honors-grid">
          @foreach($awards as $award)
            @php
              $competition = $award->participant->competition ?? null;
              $colorClass = $loop->index % 2 === 0 ? '' : 'red';
              $honorImg = $honorImages[$loop->index % count($honorImages)];
            @endphp
            <div class="up-champion-card {{ $colorClass }}">
              <div class="up-champion-trophy-wrap">
                <img src="{{ asset('assets/img/awards/' . $honorImg) }}"
                     class="{{ $honorImg === 'honor-1.png' ? 'honor-wide' : '' }}"
                     alt="{{ $competition ? $competition->title : 'افتخار' }}">
              </div>
              <p class="up-champion-title">
                {{ $competition ? $competition->title : 'افتخار' }}
              </p>
              @if($competition)
                <a href="{{ $competition->url() }}" class="up-champion-btn">مشاهده نتایج</a>
              @endif
            </div>
          @endforeach
        </div>

        {{-- Pagination --}}
        @if($awards->lastPage() > 1)
          <div class="up-pagination">
            <a class="up-page-btn" href="{{ $awards->previousPageUrl() ?? '#' }}">‹</a>
            @for($p = 1; $p <= $awards->lastPage(); $p++)
              @if($p === 1 || $p === $awards->lastPage() || abs($p - $awards->currentPage()) <= 1)
                <a class="up-page-btn {{ $p === $awards->currentPage() ? 'current' : '' }}"
                   href="{{ $awards->url($p) }}">{{ $p }}</a>
              @elseif(abs($p - $awards->currentPage()) === 2)
                <span class="up-page-btn">…</span>
              @endif
            @endfor
            <a class="up-page-btn" href="{{ $awards->nextPageUrl() ?? '#' }}">›</a>
          </div>
        @endif
      @else
        <div class="up-empty-state">
          <img src="{{ asset('assets/img/empty-state-dark.svg') }}" alt="" class="up-empty-img up-empty-img-dark">
          <img src="{{ asset('assets/img/empty-state-light.svg') }}" alt="" class="up-empty-img up-empty-img-light">
          <p class="up-empty-text">چیزی برای نمایش وجود ندارد.</p>
        </div>
      @endif
    </div>

    {{-- ══ TAB: POSTS ══ --}}
    <div class="up-tab-pane" id="up-tab-posts">
      @if($isPrivate)
        @include('frontend.dashboard.partials.private-profile')
      @elseif($posts->isNotEmpty())
        @include('frontend.dashboard.partials.posts-feed', [
            'posts' => $posts,
            'profileActionUrl' => route('users.profile.action', $user->username),
        ])
      @else
        <div class="up-empty-state">
          <img src="{{ asset('assets/img/empty-state-dark.svg') }}" alt="" class="up-empty-img up-empty-img-dark">
          <img src="{{ asset('assets/img/empty-state-light.svg') }}" alt="" class="up-empty-img up-empty-img-light">
          <p class="up-empty-text">چیزی برای نمایش وجود ندارد.</p>
        </div>
      @endif {{-- /isPrivate --}}
    </div>

    {{-- ══ TAB: COMPETITIONS ══ --}}
    <div class="up-tab-pane" id="up-tab-competitions">
      @if($isPrivate)
        @include('frontend.dashboard.partials.private-profile')
      @elseif($userCompetitions->isNotEmpty())
        <div class="up-comp-grid">
          @foreach($userCompetitions as $participation)
            @php $comp = $participation->competition ?? null; @endphp
            @if($comp)
              <x-competition-card :competition="$comp" />
            @endif
          @endforeach
        </div>

        {{-- Competitions pagination --}}
        @if($userCompetitions->lastPage() > 1)
          <div class="up-pagination">
            <a class="up-page-btn" href="{{ $userCompetitions->previousPageUrl() ?? '#' }}">‹</a>
            @for($p = 1; $p <= $userCompetitions->lastPage(); $p++)
              @if($p === 1 || $p === $userCompetitions->lastPage() || abs($p - $userCompetitions->currentPage()) <= 1)
                <a class="up-page-btn {{ $p === $userCompetitions->currentPage() ? 'current' : '' }}"
                   href="{{ $userCompetitions->url($p) . '&tab=competitions' }}">{{ $p }}</a>
              @elseif(abs($p - $userCompetitions->currentPage()) === 2)
                <span class="up-page-btn">…</span>
              @endif
            @endfor
            <a class="up-page-btn" href="{{ $userCompetitions->nextPageUrl() ?? '#' }}">›</a>
          </div>
        @endif
      @else
        <div class="up-empty-state">
          <img src="{{ asset('assets/img/empty-state-dark.svg') }}" alt="" class="up-empty-img up-empty-img-dark">
          <img src="{{ asset('assets/img/empty-state-light.svg') }}" alt="" class="up-empty-img up-empty-img-light">
          <p class="up-empty-text">چیزی برای نمایش وجود ندارد.</p>
        </div>
      @endif
    </div>


    {{-- ══ Gaming Platforms Mobile Sheet ══ --}}
    @if($favoriteGames->isNotEmpty())
    <div class="up-sheet-overlay" id="up-platforms-sheet-overlay">
      <div class="up-sheet">
        <div class="up-sheet-handle-wrap">
          <div class="up-sheet-handle"></div>
        </div>
        <div class="up-platforms-sheet-list">
          @foreach($favoriteGames as $fg)
            <div class="up-platforms-sheet-row">
              <div class="up-m-platform-icon-wrap">
                {!! optional($fg->console)->icon !!}
              </div>
              <span class="up-platforms-sheet-name">{{ optional($fg->console)->name('fa') }}</span>
              @if($fg->account_name)
              <div class="up-platforms-sheet-username" data-username="{{ $fg->account_name }}" title="کپی نام کاربری">
                <span>{{ '@'.$fg->account_name }}</span>
                <img src="{{ asset('assets/img/profile-icons/icon-copy.svg') }}" alt="کپی" class="copy-icon">
              </div>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    </div>
    @endif

    {{-- ══ Gaming Platforms Modal ══ --}}
    @if($favoriteGames->isNotEmpty())
    <div class="up-platforms-overlay" id="up-platforms-overlay">
      <div class="up-platforms-modal">
        <div class="up-platforms-header">
          <span class="up-platforms-header-title">پلتفرم‌های گیمینگ</span>
          <button class="up-platforms-close" id="up-platforms-close" aria-label="بستن">
            <img src="{{ asset('assets/img/profile-icons/icon-x-close.svg') }}" alt="بستن">
          </button>
        </div>
        <div class="up-platforms-body">
          @foreach($favoriteGames as $fg)
            <div class="up-platform-item">
              <div class="up-platform-icon-circle">
                {!! optional($fg->console)->icon !!}
              </div>
              <span class="up-platform-name">{{ optional($fg->console)->name('fa') }}</span>
              @if($fg->account_name)
              <div class="up-platform-username" data-username="{{ $fg->account_name }}" title="کپی نام کاربری">
                <span>{{ $fg->account_name }}</span>
                <img src="{{ asset('assets/img/profile-icons/icon-copy.svg') }}" alt="کپی" class="copy-icon">
              </div>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    </div>
    @endif

</div>{{-- /up-center --}}
@endsection

@section('script')
<script>
$(function () {

    // ── Restore active tab from URL ──
    var urlTab = new URLSearchParams(window.location.search).get('tab');
    if (urlTab) {
        $('.up-tab-btn').removeClass('active');
        $('.up-tab-pane').removeClass('active');
        $('.up-tab-btn[data-tab="' + urlTab + '"]').addClass('active');
        $('#up-tab-' + urlTab).addClass('active');
        // Audio players inside a pane that was hidden (display:none) measured
        // 0 width when the waveform script ran on load, so their bars never
        // got drawn — the script's own resize handler redraws them correctly.
        // Deferred because the waveform script (included further down the
        // page) hasn't registered its resize listener yet at this point.
        setTimeout(function () { window.dispatchEvent(new Event('resize')); }, 0);
    }

    // ── Tab switch ──
    $('.up-tab-btn').on('click', function () {
        var tab = $(this).data('tab');
        $('.up-tab-btn').removeClass('active');
        $(this).addClass('active');
        $('.up-tab-pane').removeClass('active');
        $('#up-tab-' + tab).addClass('active');
        // Update URL without reload
        var url = new URL(window.location.href);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url.toString());
        window.dispatchEvent(new Event('resize'));
    });

    // ── More dropdown ──
    $('#up-btn-more').on('click', function (e) {
        e.stopPropagation();
        $('#up-profile-dropdown').toggleClass('open');
        $(this).toggleClass('open');
    });
    $(document).on('click', function () {
        $('#up-profile-dropdown').removeClass('open');
        $('#up-btn-more').removeClass('open');
    });
    $('#up-profile-dropdown').on('click', function (e) { e.stopPropagation(); });

    // ── Follow / Unfollow ──
    function doFollow(userId) {
        $.ajax({
            url: '{{ route("api.toggleFollow") }}',
            type: 'POST',
            data: { _token: $('meta[name="csrf-token"]').attr('content'), type: 'User', id: userId },
            success: function (res) {
                if (res.ok) {
                    location.reload();
                } else {
                    showDashToast('error', res.msg ?? 'خطا');
                }
            }
        });
    }
    // Desktop follow button: if following → toggle unfollow dropdown; else → doFollow
    $('#up-btn-follow').on('click', function (e) {
        e.stopPropagation();
        if ($(this).hasClass('following')) {
            $('#up-follow-dropdown').toggleClass('open');
        } else {
            doFollow($(this).data('user'));
        }
    });
    $(document).on('click', function () {
        $('#up-follow-dropdown').removeClass('open');
    });
    $('#up-follow-dropdown').on('click', function (e) { e.stopPropagation(); });

    // Mobile follow button: if following → open unfollow sheet; else → doFollow
    $('#up-btn-follow-mobile').on('click', function () {
        if ($(this).hasClass('following')) {
            openUnfollowSheet();
        } else {
            doFollow($(this).data('user'));
        }
    });

    // Private-profile follow button (shown in the private-profile placeholder)
    $(document).on('click', '.up-private-follow', function () {
        doFollow($(this).data('user'));
    });

    // Unfollow actions
    $('#up-dd-unfollow, #up-sheet-unfollow').on('click', function () {
        closeUnfollowSheet();
        $('#up-follow-dropdown').removeClass('open');
        doFollow($(this).data('user'));
    });

    // Unfollow sheet helpers
    function openUnfollowSheet() { $('#up-unfollow-sheet-overlay').addClass('open'); $('body').css('overflow', 'hidden'); }
    function closeUnfollowSheet() { $('#up-unfollow-sheet-overlay').removeClass('open'); $('body').css('overflow', ''); }
    $('#up-unfollow-sheet-overlay').on('click', function (e) {
        if ($(e.target).is('#up-unfollow-sheet-overlay')) closeUnfollowSheet();
    });

    // ── Platforms Swiper (mobile only) ──
    if (window.innerWidth <= 768 && $('.up-m-platforms-swiper').length) {
        new Swiper('.up-m-platforms-swiper', {
            direction: 'horizontal',
            slidesPerView: 'auto',
            spaceBetween: 0,
            freeMode: true,
            rtl: true,
            pagination: {
                el: '.up-m-platforms-pagination',
                clickable: true,
            },
        });
    }

    // ── Mobile carousels ──
    if ($('.up-games-swiper').length) {
        new Swiper('.up-games-swiper', {
            direction: 'horizontal',
            slidesPerView: 'auto',
            spaceBetween: window.innerWidth <= 768 ? 8 : 12,
            freeMode: true,
            rtl: true,
        });
    }

    if (window.innerWidth <= 768 && $('.up-m-suggested-row').length) {
        new Swiper('.up-m-suggested-row', {
            direction: 'horizontal',
            slidesPerView: 'auto',
            spaceBetween: 8,
            freeMode: true,
            rtl: true,
        });
    }

    // ── Suggested users follow ──
    $(document).on('click', '.up-sug-follow', function () {
        doFollow($(this).data('user'));
    });

    // ── Block ──
    var _blockUserId = null;
    $('#up-dd-block, #up-sheet-block').on('click', function () {
        closeSheet();
        _blockUserId = $(this).data('user');
        $('#up-block-modal-overlay').fadeIn(150);
    });
    $('#up-block-confirm-yes').on('click', function () {
        if (_blockUserId) window.location.href = '/u/block/' + _blockUserId;
    });
    $('#up-block-confirm-no').on('click', function () {
        $('#up-block-modal-overlay').fadeOut(150);
        _blockUserId = null;
    });
    $('#up-block-modal-overlay').on('click', function (e) {
        if ($(e.target).is('#up-block-modal-overlay')) {
            $('#up-block-modal-overlay').fadeOut(150);
            _blockUserId = null;
        }
    });

    // ── Unblock ──
    $('#up-dd-unblock, #up-sheet-unblock, #up-btn-unblock-main, #up-btn-unblock-mobile').on('click', function () {
        closeSheet();
        var userId = $(this).data('user');
        window.location.href = '/u/unblock/' + userId;
    });

    // ── Report ──
    $('#up-dd-report, #up-sheet-report').on('click', async function () {
        closeSheet();
        var username = $(this).data('username');
        var reportText = await showDashPrompt({
            title: 'دلیل گزارش را بنویسید',
            placeholder: 'توضیح تخلف...',
            confirmText: 'ثبت گزارش',
            danger: true
        });
        if (reportText === null) return;
        if (!reportText) { showDashToast('error', 'لطفاً دلیل گزارش را بنویسید'); return; }
        $.ajax({
            url: '/u/' + username + '/action',
            type: 'POST',
            data: { _token: $('meta[name="csrf-token"]').attr('content'), action: 'add-report', reportText: reportText },
            success: function (res) {
                showDashToast(res.ok ? 'success' : 'error', res.msg ?? (res.ok ? 'گزارش ارسال شد' : 'خطا'));
            },
            error: function () { showDashToast('error', 'مشکلی رخ داد'); }
        });
    });

    // ── Mobile bottom sheet ──
    function openSheet() { $('#up-sheet-overlay').addClass('open'); $('body').css('overflow', 'hidden'); }
    function closeSheet() { $('#up-sheet-overlay').removeClass('open'); $('body').css('overflow', ''); }

    $('#up-mobile-more').on('click', function (e) { e.stopPropagation(); openSheet(); });
    $('#up-sheet-overlay').on('click', function (e) {
        if ($(e.target).is('#up-sheet-overlay')) closeSheet();
    });

    // ── Gaming Platforms Modal / Sheet ──
    function openPlatformsModal() {
        $('#up-platforms-overlay').addClass('open');
        $('body').css('overflow', 'hidden');
    }
    function closePlatformsModal() {
        $('#up-platforms-overlay').removeClass('open');
        $('body').css('overflow', '');
    }
    function openPlatformsSheet() {
        $('#up-platforms-sheet-overlay').addClass('open');
        $('body').css('overflow', 'hidden');
    }
    function closePlatformsSheet() {
        $('#up-platforms-sheet-overlay').removeClass('open');
        $('body').css('overflow', '');
    }

    $('#up-btn-platforms').on('click', function () {
        if (window.innerWidth <= 768) {
            openPlatformsSheet();
        } else {
            openPlatformsModal();
        }
    });
    $('.up-m-platforms .up-m-section-hdr').on('click', openPlatformsSheet);
    $(document).on('click', '.up-m-platform-item', openPlatformsSheet);
    $('#up-platforms-sheet-overlay').on('click', function (e) {
        if ($(e.target).is('#up-platforms-sheet-overlay')) closePlatformsSheet();
    });

    $('#up-platforms-close').on('click', closePlatformsModal);
    $('#up-platforms-overlay').on('click', function (e) {
        if ($(e.target).is('#up-platforms-overlay')) closePlatformsModal();
    });

    // Copy username (sheet)
    $(document).on('click', '.up-platforms-sheet-username', function () {
        var username = $(this).data('username');
        if (!username) return;
        navigator.clipboard && navigator.clipboard.writeText(username).then(function () {
            showDashToast('success', 'نام کاربری کپی شد');
        });
    });

    // Copy username (modal)
    $(document).on('click', '.up-platform-username', function () {
        var username = $(this).data('username');
        if (!username) return;
        navigator.clipboard && navigator.clipboard.writeText(username).then(function () {
            showDashToast('success', 'نام کاربری کپی شد');
        });
    });

    // ── New post (ajax form) ──
    function upAjaxForm(form) {
        event.preventDefault();
        var action = $(form).data('action');
        var fd = new FormData(form);
        fd.append('_token', $('meta[name=csrf-token]').attr('content'));
        fd.append('action', action);
        $.ajax({
            url: $(form).attr('action'), type: 'POST',
            processData: false, contentType: false, data: fd,
            beforeSend: function () { showLoader && showLoader(); },
            success: function (res) {
                showDashToast(res.ok ? 'success' : 'error', res.msg);
                if (res.ok) { setTimeout(() => location.reload(), 1000); }
            },
            complete: function () { closeLoader && closeLoader(); }
        });
    }
    window.upAjaxForm = upAjaxForm;

});
</script>

@include('frontend.dashboard.partials.post-interactions-script')
@include('frontend.dashboard.partials.audio-player-script')
@endsection
