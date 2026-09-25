@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.layouts.master')

@php
    $author = $post->creator();
    $commentsCount = $post->comments()->where('publish', '1')->count();
    $readingTime = $post->readingTime();
    $visitCount = visits($post)->count();
    $rateAverage = number_format((float) $post->rateAverage(), 1);
    $rateCount = $post->rateCount();
    $categories = $post->categories()->get();
    $mentionedUsers = $post->getUserTagsData();
    $selectedRate = (int) ($rate ?? 0);
@endphp

@section('title', $post->title)

@section('content')
    <style>
        .single-blog-figma {
            --sb-bg: #09090b;
            --sb-surface: rgba(17, 17, 19, 0.88);
            --sb-surface-soft: rgba(22, 22, 24, 0.72);
            --sb-surface-strong: #141417;
            --sb-border: rgba(255, 255, 255, 0.08);
            --sb-border-soft: rgba(255, 255, 255, 0.05);
            --sb-text: #f4f4f5;
            --sb-text-soft: #c7c9d1;
            --sb-text-muted: #9ca3af;
            --sb-accent: #16a34a;
            --sb-accent-soft: rgba(22, 163, 74, 0.16);
            --sb-shadow: 0 30px 80px rgba(0, 0, 0, 0.34);
            position: relative;
            padding: 24px 0 96px;
            color: var(--sb-text);
        }

        body.light-mode .single-blog-figma {
            --sb-bg: #f3f4f6;
            --sb-surface: rgba(255, 255, 255, 0.94);
            --sb-surface-soft: rgba(255, 255, 255, 0.82);
            --sb-surface-strong: #ffffff;
            --sb-border: rgba(15, 23, 42, 0.10);
            --sb-border-soft: rgba(15, 23, 42, 0.06);
            --sb-text: #101828;
            --sb-text-soft: #475467;
            --sb-text-muted: #667085;
            --sb-shadow: 0 24px 70px rgba(15, 23, 42, 0.10);
        }

        .single-blog-figma::before {
            content: "";
            position: absolute;
            inset: 120px auto auto -120px;
            width: 440px;
            height: 440px;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(22, 163, 74, 0.16), rgba(22, 163, 74, 0));
            pointer-events: none;
            filter: blur(10px);
        }

        body.light-mode .single-blog-figma::before {
            background: radial-gradient(circle, rgba(22, 163, 74, 0.12), rgba(22, 163, 74, 0));
        }

        .single-blog-figma__breadcrumb {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 28px;
            color: var(--sb-text-muted);
            font-size: 13px;
        }

        .single-blog-figma__breadcrumb a {
            color: inherit;
        }

        .single-blog-figma__breadcrumb i {
            font-size: 16px;
        }

        .single-blog-figma__hero {
            text-align: center;
            margin-bottom: 24px;
        }

        .single-blog-figma__eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 14px;
            border-radius: 999px;
            background: var(--sb-surface-soft);
            border: 1px solid var(--sb-border-soft);
            color: var(--sb-text-soft);
            font-size: 13px;
            margin-bottom: 16px;
        }

        .single-blog-figma__hero h1 {
            max-width: 760px;
            margin: 0 auto 14px;
            font-size: 40px;
            line-height: 1.45;
            font-weight: 700;
            color: var(--sb-text);
        }

        .single-blog-figma__hero p {
            max-width: 860px;
            margin: 0 auto;
            color: var(--sb-text-muted);
            font-size: 16px;
            line-height: 1.9;
        }

        .single-blog-figma__cover {
            position: relative;
            margin-bottom: 24px;
            border-radius: 32px;
            overflow: hidden;
            border: 1px solid var(--sb-border);
            box-shadow: var(--sb-shadow);
            background: var(--sb-surface-strong);
        }

        .single-blog-figma__cover img {
            width: 100%;
            height: 641px;
            object-fit: cover;
            display: block;
        }

        .single-blog-figma__meta-bar {
            display: none;
            gap: 14px;
            flex-wrap: wrap;
            margin: 0 0 20px;
            color: var(--sb-text-muted);
            font-size: 13px;
        }

        .single-blog-figma__layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 298px;
            gap: 24px;
            align-items: start;
        }

        .single-blog-figma__main {
            min-width: 0;
        }

        .single-blog-figma__sidebar {
            position: sticky;
            top: 112px;
        }

        .single-blog-figma__card,
        .single-blog-figma__surface,
        .single-blog-figma .comments,
        .single-blog-figma .post {
            background: var(--sb-surface);
            border: 1px solid var(--sb-border);
            box-shadow: var(--sb-shadow);
        }

        .single-blog-figma__surface {
            border-radius: 28px;
            padding: 24px;
        }

        .single-blog-figma__article {
            margin-bottom: 24px;
        }

        .single-blog-figma .single-blog__content {
            color: var(--sb-text-soft);
        }

        .single-blog-figma .single-blog__content > *:last-child {
            margin-bottom: 0 !important;
        }

        .single-blog-figma .single-blog__content p,
        .single-blog-figma .single-blog__content li,
        .single-blog-figma .single-blog__content blockquote {
            color: var(--sb-text-soft);
            font-size: 15px;
            line-height: 2.15;
            font-weight: 500;
        }

        .single-blog-figma .single-blog__content h2,
        .single-blog-figma .single-blog__content h3,
        .single-blog-figma .single-blog__content h4,
        .single-blog-figma .single-blog__content h5,
        .single-blog-figma .single-blog__content h6 {
            color: var(--sb-text);
            line-height: 1.7;
            margin-bottom: 24px;
        }

        .single-blog-figma .single-blog__content img {
            width: 100%;
            display: block;
            border-radius: 24px;
            margin: 28px 0;
            border: 1px solid var(--sb-border-soft);
        }

        .single-blog-figma .single-blog__content a {
            color: #f43f5e;
        }

        .single-blog-figma__comments-jump {
            display: none;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 18px;
            color: var(--sb-text-soft);
            font-size: 13px;
        }

        .single-blog-figma__sidebar-stack {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .single-blog-figma__side-card {
            position: relative;
            overflow: hidden;
            border-radius: 28px;
            padding: 22px;
            background: var(--sb-surface);
            border: 1px solid var(--sb-border);
            box-shadow: var(--sb-shadow);
        }

        .single-blog-figma__side-card::before {
            content: "";
            position: absolute;
            inset: auto auto -48px -36px;
            width: 180px;
            height: 180px;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(22, 163, 74, 0.18), rgba(22, 163, 74, 0));
            pointer-events: none;
        }

        .single-blog-figma__side-card > * {
            position: relative;
            z-index: 1;
        }

        .single-blog-figma__side-actions {
            display: flex;
            gap: 10px;
            margin-bottom: 18px;
        }

        .single-blog__side-fav,
        .single-blog__side-share {
            flex: 1;
            min-height: 48px;
            border-radius: 16px;
            border: 1px solid var(--sb-border);
            background: var(--sb-surface-strong);
            color: var(--sb-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: 0.2s ease;
            font-size: 13px;
            font-weight: 700;
        }

        .single-blog__side-fav.active,
        .single-blog__side-share.active,
        .single-blog__side-fav:hover,
        .single-blog__side-share:hover {
            border-color: rgba(22, 163, 74, 0.5);
            box-shadow: inset 0 0 0 1px rgba(22, 163, 74, 0.16);
        }

        .single-blog-figma__info-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .single-blog-figma__info-list li {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            padding: 14px 0;
            border-bottom: 1px solid var(--sb-border-soft);
            color: var(--sb-text-soft);
            font-size: 13px;
        }

        .single-blog-figma__info-list li:first-child {
            padding-top: 4px;
        }

        .single-blog-figma__info-list li:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }

        .single-blog-figma__info-list label {
            margin: 0;
            color: var(--sb-text-muted);
            font-weight: 500;
        }

        .single-blog-figma__info-list span,
        .single-blog-figma__info-list a {
            color: var(--sb-text);
            font-weight: 600;
        }

        .single-blog-figma__inline-tags {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 6px;
        }

        .single-blog-figma__chip-list,
        .single-blog-figma__mention-list,
        .single-blog-figma .single-blog__review ul {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .single-blog-figma__chip-list a,
        .single-blog-figma .single-blog__review a {
            display: inline-flex;
            align-items: center;
            min-height: 32px;
            padding: 0 12px;
            border-radius: 999px;
            background: var(--sb-surface-strong);
            border: 1px solid var(--sb-border-soft);
            color: var(--sb-text-soft);
            font-size: 12px;
            font-weight: 600;
        }

        .single-blog-figma__section-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
        }

        .single-blog-figma__section-title h3 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: var(--sb-text);
        }

        .single-blog-figma__mentions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .single-blog-figma__mention-list a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 14px;
            background: var(--sb-surface-strong);
            border: 1px solid var(--sb-border-soft);
            color: var(--sb-text);
            font-size: 12px;
            font-weight: 600;
        }

        .single-blog-figma__mention-list img {
            width: 28px;
            height: 28px;
            border-radius: 999px;
            object-fit: cover;
        }

        .single-blog-figma__rating-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
        }

        .single-blog-figma__stars {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            color: #fbbf24;
        }

        .single-blog-figma__stars i {
            font-size: 16px;
        }

        .single-blog-figma__stars i:not(.active) {
            color: rgba(156, 163, 175, 0.48);
        }

        .single-blog-figma__rating-meta {
            text-align: left;
        }

        .single-blog-figma__rating-meta strong {
            display: block;
            color: var(--sb-text);
            font-size: 22px;
            line-height: 1;
            margin-bottom: 6px;
        }

        .single-blog-figma__rating-meta span {
            color: var(--sb-text-muted);
            font-size: 12px;
        }

        .single-blog-figma__rate-trigger {
            width: 100%;
            margin-top: 16px;
            min-height: 44px;
            border-radius: 14px;
            border: 1px solid rgba(22, 163, 74, 0.35);
            background: linear-gradient(180deg, rgba(22, 163, 74, 0.18), rgba(22, 163, 74, 0.08));
            color: #dcfce7;
            font-size: 13px;
            font-weight: 700;
        }

        body.light-mode .single-blog-figma__rate-trigger {
            color: #166534;
        }

        .single-blog-figma .socials--share {
            display: none;
            position: static;
            background: transparent;
            margin: 0;
            padding: 0;
        }

        .single-blog-figma .single-blog__side-share.active + .socials--share {
            display: flex;
            margin-top: 12px;
        }

        .single-blog-figma .socials--share ul {
            width: 100%;
            justify-content: space-between;
            margin: 0;
        }

        .single-blog-figma .socials--share ul li {
            margin: 0 !important;
        }

        .single-blog-figma .socials--share ul li a {
            width: 44px;
            height: 44px;
            justify-content: center;
            border-radius: 14px;
            border: 1px solid var(--sb-border);
            background: var(--sb-surface-strong);
        }

        .single-blog-figma .socials--share ul li a i {
            margin: 0 !important;
            color: var(--sb-text-soft) !important;
        }

        .single-blog-figma .socials--share ul li a span {
            display: none !important;
        }

        .single-blog-figma .socials--share .close {
            display: none;
        }

        .single-blog-figma__ad img,
        .single-blog-figma__ad picture,
        .single-blog-figma__ad figure {
            width: 100%;
            display: block;
            border-radius: 22px;
            overflow: hidden;
        }

        .single-blog-figma__related {
            margin-top: 24px;
        }

        .single-blog-figma__related-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .single-blog-figma .post {
            min-height: 100%;
            border-radius: 24px;
            padding: 16px;
            margin-bottom: 0;
            background: var(--sb-surface);
            border: 1px solid var(--sb-border);
        }

        .single-blog-figma .post figure {
            margin-bottom: 16px;
        }

        .single-blog-figma .post figure img {
            width: 100%;
            height: 190px;
            object-fit: cover;
            border-radius: 18px;
        }

        .single-blog-figma .post h2,
        .single-blog-figma .post h2 a,
        .single-blog-figma .post p,
        .single-blog-figma .post__footer,
        .single-blog-figma .post__footer a,
        .single-blog-figma .post__footer-date,
        .single-blog-figma .post__footer-time em {
            color: var(--sb-text-soft);
        }

        .single-blog-figma .post h2 {
            color: var(--sb-text);
            font-size: 15px;
            line-height: 1.9;
        }

        .single-blog-figma .post__footer-time span {
            color: #f43f5e;
        }

        .single-blog-figma .comments {
            margin-top: 24px;
            border-radius: 28px;
            padding: 24px;
            background: var(--sb-surface);
            border: 1px solid var(--sb-border);
        }

        .single-blog-figma .comments__title {
            margin-bottom: 28px;
        }

        .single-blog-figma .comments__title::after,
        .single-blog-figma .comments__form-input::after,
        .single-blog-figma .comments__lists::before {
            background-color: var(--sb-border) !important;
        }

        .single-blog-figma .comments__tab-ttl,
        .single-blog-figma .comments__title-left span,
        .single-blog-figma .comments__more-load span {
            color: var(--sb-text-muted);
        }

        .single-blog-figma .comments__tab-ttl.active,
        .single-blog-figma .comments__user-name a,
        .single-blog-figma .comments__subject,
        .single-blog-figma .comments__content p,
        .single-blog-figma .comments__reply span,
        .single-blog-figma .comments__like span,
        .single-blog-figma .comments__dropdown-item span {
            color: var(--sb-text);
        }

        .single-blog-figma .comments__select .selectize-input .item,
        .single-blog-figma .comments__select .selectize-control.single .selectize-input::after,
        .single-blog-figma .comments__date em,
        .single-blog-figma .comments__date span,
        .single-blog-figma .comments__like i,
        .single-blog-figma .comments__dropdown-item i {
            color: var(--sb-text-soft) !important;
        }

        .single-blog-figma .comments__date,
        .single-blog-figma .comments__date-avatar figure,
        .single-blog-figma .comments__content,
        .single-blog-figma .comments__dropdown-menu {
            background: var(--sb-surface-strong) !important;
            border-color: var(--sb-border) !important;
        }

        .single-blog-figma .comments__form form,
        .single-blog-figma .comments-reply-form textarea,
        .single-blog-figma .comments__form input,
        .single-blog-figma .comments__form textarea {
            background: var(--sb-surface-strong);
            color: var(--sb-text);
            border-color: var(--sb-border);
        }

        .single-blog-figma .comments__form textarea::placeholder,
        .single-blog-figma .comments-reply-form textarea::placeholder,
        .single-blog-figma .comments__form input::placeholder {
            color: var(--sb-text-muted);
        }

        .single-blog-figma .comments__form form {
            margin-right: 0;
            border-radius: 22px;
            padding: 22px;
        }

        .single-blog-figma__modal {
            position: fixed;
            inset: 0;
            z-index: 1200;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .single-blog-figma__modal.is-open {
            display: flex;
        }

        .single-blog-figma__modal-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(10, 11, 13, 0.58);
            backdrop-filter: blur(10px);
        }

        body.light-mode .single-blog-figma__modal-backdrop {
            background: rgba(15, 23, 42, 0.22);
        }

        .single-blog-figma__modal-card {
            position: relative;
            width: min(516px, 100%);
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(255, 255, 255, 0.58);
            box-shadow: 0 28px 90px rgba(15, 23, 42, 0.20);
            padding: 24px;
            text-align: center;
            color: #101828;
        }

        .single-blog-figma__modal-card h3 {
            margin: 16px 0 12px;
            font-size: 18px;
            line-height: 1.9;
            color: #101828;
        }

        .single-blog-figma__modal-card p {
            margin: 0;
            color: #667085;
            font-size: 14px;
            line-height: 1.9;
        }

        .single-blog-figma__modal-close {
            position: absolute;
            top: 12px;
            left: 12px;
            width: 36px;
            height: 36px;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: #667085;
        }

        .single-blog-figma__modal-stars {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin: 22px 0 18px;
        }

        .single-blog-figma__modal-star {
            width: 28px;
            height: 28px;
            border: 0;
            background: transparent;
            color: #d0d5dd;
            font-size: 24px;
            line-height: 1;
        }

        .single-blog-figma__modal-star.is-active {
            color: #fbbf24;
        }

        .single-blog-figma__modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .single-blog-figma__btn {
            min-width: 72px;
            height: 44px;
            padding: 0 18px;
            border-radius: 12px;
            border: 1px solid rgba(16, 24, 40, 0.08);
            background: #ffffff;
            color: #101828;
            font-size: 13px;
            font-weight: 700;
        }

        .single-blog-figma__btn--confirm {
            border-color: rgba(22, 163, 74, 0.16);
            background: linear-gradient(180deg, #16a34a, #15803d);
            color: #ffffff;
        }

        @media (max-width: 1199.98px) {
            .single-blog-figma__hero h1 {
                font-size: 32px;
            }

            .single-blog-figma__layout {
                grid-template-columns: minmax(0, 1fr);
            }

            .single-blog-figma__sidebar {
                position: static;
            }

            .single-blog-figma__related-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 767.98px) {
            .single-blog-figma {
                padding-top: 12px;
                padding-bottom: 72px;
            }

            .single-blog-figma__breadcrumb {
                margin-bottom: 16px;
                overflow-x: auto;
                white-space: nowrap;
            }

            .single-blog-figma__hero {
                text-align: right;
            }

            .single-blog-figma__hero h1 {
                font-size: 26px;
                line-height: 1.7;
                margin-bottom: 10px;
            }

            .single-blog-figma__hero p {
                font-size: 14px;
            }

            .single-blog-figma__eyebrow {
                width: 100%;
                justify-content: space-between;
            }

            .single-blog-figma__cover {
                border-radius: 22px;
            }

            .single-blog-figma__cover img {
                height: 205px;
            }

            .single-blog-figma__meta-bar,
            .single-blog-figma__comments-jump {
                display: flex;
            }

            .single-blog-figma__surface,
            .single-blog-figma .comments,
            .single-blog-figma__side-card {
                border-radius: 22px;
                padding: 18px;
            }

            .single-blog-figma .single-blog__content p,
            .single-blog-figma .single-blog__content li,
            .single-blog-figma .single-blog__content blockquote {
                font-size: 14px;
                line-height: 2;
            }

            .single-blog-figma__related-grid {
                grid-template-columns: 1fr;
            }

            .single-blog-figma .post figure img {
                height: 184px;
            }

            .single-blog-figma .comments__title {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
            }

            .single-blog-figma .comments__title-right,
            .single-blog-figma .comments__title-left {
                width: 100%;
                justify-content: space-between;
            }

            .single-blog-figma .comments__title-right i {
                margin-left: 18px;
            }

            .single-blog-figma__modal-card {
                width: min(326px, 100%);
            }

            .single-blog-figma__modal-card h3 {
                font-size: 16px;
            }
        }
    </style>

    <section class="single-blog-figma">
        <div class="container">
            <nav class="single-blog-figma__breadcrumb" aria-label="breadcrumb">
                <i class="icon-home2"></i>
                <a href="{{ config('app.url') }}" title="{{ config('app.name') }}">{{ config('app.name') }}</a>
                <span>/</span>
                <a href="{{ route('blog') }}" title="بلاگ">وبلاگ</a>
                <span>/</span>
                <span>{{ \Illuminate\Support\Str::limit($post->title, 50) }}</span>
            </nav>

            <header class="single-blog-figma__hero">
                <div class="single-blog-figma__eyebrow">
                    <span>{{ $post->lastUpdate() }}</span>
                    <span>{{ $commentsCount }} دیدگاه</span>
                    @if($categories->isNotEmpty())
                        <span>{{ $categories->first()->name }}</span>
                    @endif
                </div>
                <h1>{{ $post->title }}</h1>
                <p>{{ $post->excerpt ?: 'بررسی تاثیر شبکه‌های اجتماعی، چت و تعامل کاربران در رشد پلتفرم‌های گیمینگ' }}</p>
            </header>

            <div class="single-blog-figma__cover">
                <img src="{{ $thumbnail }}" alt="{{ $post->title }}" title="{{ $post->title }}">
            </div>

            <div class="single-blog-figma__meta-bar">
                <span>{{ $readingTime }} دقیقه مطالعه</span>
                <span>{{ $visitCount }} بازدید</span>
                <span>{{ $commentsCount }} دیدگاه</span>
            </div>

            <div class="single-blog-figma__layout">
                <main class="single-blog-figma__main">
                    <article class="single-blog-figma__surface single-blog-figma__article">
                        <div class="single-blog__content">
                            {!! $post->content !!}
                        </div>
                        <a href="#comments" class="single-blog-figma__comments-jump">
                            <span>مشاهده نظرات ({{ $commentsCount }})</span>
                            <i class="icon-message2"></i>
                        </a>
                    </article>

                    @if(count($suggestions) > 0)
                        <section class="single-blog-figma__surface single-blog-figma__related">
                            <div class="single-blog-figma__section-title">
                                <h3>مطالب مرتبط</h3>
                            </div>
                            <div class="single-blog-figma__related-grid">
                                @foreach($suggestions->take(3) as $suggest)
                                    <article class="post post--blog">
                                        <figure>
                                            <a href="{{ $suggest->url() }}" title="{{ $suggest->title }}">
                                                <img src="{{ $suggest->getImage() }}" alt="{{ $suggest->title }}" title="{{ $suggest->title }}">
                                            </a>
                                        </figure>
                                        <h2>
                                            <a href="{{ $suggest->url() }}" title="{{ $suggest->title }}">{{ $suggest->title }}</a>
                                        </h2>
                                        <p>{{ $suggest->excerpt() }}</p>
                                        <div class="post__footer">
                                            <div class="post__footer-time">
                                                <span>{{ $suggest->readingTime() }}</span>
                                                <em>دقیقه</em>
                                            </div>
                                            <div class="post__footer-date">{{ verta($suggest->created_at)->format('j . n . Y') }}</div>
                                            @if(!is_null($category = $suggest->categories()->first()))
                                                <a href="{{ route('blog.category', $category->slug) }}" title="{{ $category->name }}">{{ $category->name }}</a>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if($post->active_comments == 0)
                        <section class="comments" id="comments">
                            <div data-tabindex="comments">
                                <div class="comments__title">
                                    <div class="comments__title-right">
                                        <i class="icon-message2"></i>
                                        <div class="tab-title comments__tab-title">
                                            @if($commentActivate == 1)
                                                <div data-tab="comment-post" data-parent="comments" class="comments__tab-ttl">ارسال نظر</div>
                                            @endif
                                            <div data-tab="comment-view" data-parent="comments" class="active comments__tab-ttl">مشاهده نظرات</div>
                                        </div>
                                    </div>
                                    <div class="comments__title-left">
                                        <span>فیلتر</span>
                                        <div class="comments__select">
                                            <select name="sortComments">
                                                <option value="latest">جدید</option>
                                                <option value="popular" selected>محبوب</option>
                                                <option value="oldest">قدیمی</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-content">
                                    @if($commentActivate == 1)
                                        <div data-tabc="comment-post" data-parent="comments">
                                            @if(auth()->check())
                                                <div class="comments__form">
                                                    <div class="comments__form-title">
                                                        <div class="comments__form-title-right">
                                                            <figure>
                                                                <a href="{{ auth()->user()->url() }}"><img src="{{ auth()->user()->avatar() }}" onerror="this.src='/assets/img/default.jpg'"></a>
                                                            </figure>
                                                            <div class="comments__form-title-info">
                                                                <span>{{ auth()->user()->displayName(true) }} بنویس</span>
                                                                <em>بر روی پست {{ $post->title }}</em>
                                                            </div>
                                                        </div>
                                                        <div class="comments__form-title-left">
                                                            شما با حساب کاربری <a href="{{ auth()->user()->url() }}">{{ auth()->user()->displayName(true) }}</a> وارد شدید
                                                        </div>
                                                    </div>
                                                    <form onsubmit="sendComment($(this).find('input[name=title]').val(), $(this).find('textarea[name=content]').val(), null, this)">
                                                        <div class="comments__form-input">
                                                            <input name="title" type="text" placeholder="عنوان خود را اینجا وارد نمایید ...">
                                                        </div>
                                                        @include('frontend.hashtag.suggest', ['txtName' => 'content', 'txtId' => 'content'])
                                                        <button type="submit">ارسال دیدگاه</button>
                                                    </form>
                                                </div>
                                            @else
                                                <div class="user-not-authorized">
                                                    <a href="{{ route('login') }}">لطفا ابتدا وارد حساب کاربری خود شوید</a>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                    <div data-tabc="comment-view" data-parent="comments">
                                        <div class="comments__lists">
                                            <ul></ul>
                                            <div class="comments__more-load">
                                                <i class="icon-loading"></i>
                                                <span>در حال بارگذاری دیدگاه‌های بیشتر</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    @endif
                </main>

                <aside class="single-blog-figma__sidebar">
                    <div class="single-blog-figma__sidebar-stack">
                        <section class="single-blog-figma__side-card">
                            <div class="single-blog-figma__side-actions">
                                <div class="single-blog__side-fav saveEvent {{ isset($saved) ? 'active' : '' }}" data-type="{{ $post->getMorphClass() }}" data-id="{{ $post->id }}">
                                    <i class="{{ isset($saved) ? 'icon-heart' : 'icon-heart1' }}"></i>
                                    <span>{{ isset($saved) ? 'ذخیره شده' : 'علاقه‌مندی‌ها' }}</span>
                                </div>
                                <div class="single-blog__side-share">
                                    <i class="icon-share"></i>
                                    <span>اشتراک گذاری</span>
                                </div>
                            </div>

                            <div class="socials socials--share">
                                <i class="icon-close close"></i>
                                <ul>
                                    <li><a href="https://wa.me/?text={{ $post->url() }}" title="واتس اپ" target="_blank" rel="nofollow"><i class="icon-whatsapp"></i><span>Whatsapp</span></a></li>
                                    <li><a href="https://t.me/share/url?url={{ $post->url() }}" title="تلگرام" target="_blank" rel="nofollow"><i class="icon-telegram"></i><span>Telegram</span></a></li>
                                    <li><a href="https://www.linkedin.com/shareArticle?mini=true&url={{ $post->url() }}" title="لینکدین" target="_blank" rel="nofollow"><i class="icon-linkedin"></i><span>Linkedin</span></a></li>
                                    <li><a href="{{ $post->url() }}" title="کپی لینک" data-copy-link><i class="icon-link2"></i><span>Copy</span></a></li>
                                </ul>
                            </div>

                            <ul class="single-blog-figma__info-list">
                                <li>
                                    <label>زمان مطالعه</label>
                                    <span>{{ $readingTime }} دقیقه</span>
                                </li>
                                <li>
                                    <label>آپدیت</label>
                                    <span>{{ $post->lastUpdate() }}</span>
                                </li>
                                <li>
                                    <label>دسته‌بندی</label>
                                    <span class="single-blog-figma__inline-tags">
                                        @if($categories->isNotEmpty())
                                            @foreach($categories as $category)
                                                <a href="{{ route('blog.category', $category->slug) }}" title="{{ $category->name }}">{{ $category->name }}</a>
                                            @endforeach
                                        @else
                                            <span>بدون دسته‌بندی</span>
                                        @endif
                                    </span>
                                </li>
                                <li>
                                    <label>نویسنده</label>
                                    <span><a href="{{ route('users.profile', $author->username) }}">{{ $author->displayName(true) }}</a></span>
                                </li>
                                <li>
                                    <label>بازدید</label>
                                    <span>{{ number_format($visitCount) }}</span>
                                </li>
                                <li>
                                    <label>دیدگاه‌ها</label>
                                    <span>{{ $commentsCount ?: 'بدون دیدگاه' }}</span>
                                </li>
                            </ul>
                        </section>

                        <section class="single-blog-figma__side-card">
                            <div class="single-blog-figma__section-title">
                                <h3>آنچه در این مقاله می‌خوانیم</h3>
                            </div>
                            <div class="single-blog__review"></div>
                        </section>

                        <section class="single-blog-figma__side-card">
                            <div class="single-blog-figma__section-title">
                                <h3>کاربرانی که در این مقاله اسم برده شدند</h3>
                            </div>
                            <div class="single-blog-figma__mentions">
                                <ul id="listUserTags" class="single-blog-figma__mention-list">
                                    @foreach($mentionedUsers as $userTagData)
                                        <li>
                                            <a href="{{ $userTagData['url'] }}" title="{{ $userTagData['displayName'] }}">
                                                <img src="{{ $userTagData['avatar'] }}" alt="{{ $userTagData['username'] }}" title="{{ $userTagData['username'] }}" onerror="this.src='/assets/img/default.jpg'">
                                                <span>{{ $userTagData['displayName'] }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </section>

                        @if(count($tags) > 0)
                            <section class="single-blog-figma__side-card">
                                <div class="single-blog-figma__section-title">
                                    <h3>هشتگ‌ها</h3>
                                </div>
                                <div class="single-blog-figma__chip-list">
                                    @foreach($tags as $tag)
                                        <a href="{{ $tag->url() }}" title="{{ $tag->name }}">#{{ \Illuminate\Support\Str::limit($tag->name, 30) }}</a>
                                    @endforeach
                                </div>
                            </section>
                        @endif

                        <section class="single-blog-figma__side-card">
                            <div class="single-blog-figma__section-title">
                                <h3>امتیاز کاربران</h3>
                            </div>
                            <div class="single-blog-figma__rating-summary">
                                <div class="single-blog-figma__stars">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="icon-star-fill {{ $i <= round($post->rateAverage()) ? 'active' : '' }}"></i>
                                    @endfor
                                </div>
                                <div class="single-blog-figma__rating-meta">
                                    <strong>{{ $rateAverage }}</strong>
                                    <span>{{ number_format($rateCount) }} رای</span>
                                </div>
                            </div>
                            <button type="button" class="single-blog-figma__rate-trigger" data-open-rate-modal>به این مقاله امتیاز دهید</button>
                        </section>

                        @if(trim((string) getBanner('blog.single-first')) !== '')
                            <section class="single-blog-figma__side-card single-blog-figma__ad">
                                {!! getBanner('blog.single-first') !!}
                            </section>
                        @endif
                    </div>
                </aside>
            </div>
        </div>

        <div class="single-blog-figma__modal" data-rate-modal>
            <div class="single-blog-figma__modal-backdrop" data-close-rate-modal></div>
            <div class="single-blog-figma__modal-card" role="dialog" aria-modal="true" aria-labelledby="single-blog-rate-title">
                <button type="button" class="single-blog-figma__modal-close" data-close-rate-modal>
                    <i class="icon-close"></i>
                </button>
                <h3 id="single-blog-rate-title">در حال امتیاز دادن به پست {{ $post->title }}</h3>
                <p>امتیاز شما به بهبود کیفیت این محتوا کمک می‌کند.</p>
                <div class="single-blog-figma__modal-stars" data-rate-stars>
                    @for($i = 1; $i <= 5; $i++)
                        <button type="button" class="single-blog-figma__modal-star {{ $i <= $selectedRate ? 'is-active' : '' }}" data-value="{{ $i }}">★</button>
                    @endfor
                </div>
                <div class="single-blog-figma__modal-actions">
                    <button type="button" class="single-blog-figma__btn" data-close-rate-modal>لغو</button>
                    <button type="button" class="single-blog-figma__btn single-blog-figma__btn--confirm" data-confirm-rate>تایید</button>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('script')
    <script>
        $(document).ready(function () {
            const blogContent = $('.single-blog__content');
            const rateModal = $('[data-rate-modal]');
            let selectedRate = {{ $selectedRate > 0 ? $selectedRate : '0' }};
            let paginationComments = 1;
            let sortComments;
            let rendering = false;

            function setModalState(isOpen) {
                rateModal.toggleClass('is-open', isOpen);
                $('body').toggleClass('single-blog-rate-open', isOpen);
            }

            function updateSelectedStars(value) {
                selectedRate = value;
                $('[data-rate-stars] [data-value]').each(function () {
                    $(this).toggleClass('is-active', Number($(this).data('value')) <= value);
                });
            }

            function copyText(value) {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(value);
                    return;
                }

                const temp = $('<input>');
                $('body').append(temp);
                temp.val(value).select();
                document.execCommand('copy');
                temp.remove();
            }

            $(document).on('click', '[data-open-rate-modal]', function () {
                setModalState(true);
            });

            $(document).on('click', '[data-close-rate-modal]', function () {
                setModalState(false);
            });

            $(document).on('click', '[data-rate-stars] [data-value]', function () {
                updateSelectedStars(Number($(this).data('value')));
            });

            $(document).on('click', '[data-confirm-rate]', function () {
                if (!selectedRate) {
                    showDashToast('error', 'لطفا امتیاز خود را انتخاب کنید');
                    return;
                }

                $.ajax({
                    url: `{{ route('api.rate') }}`,
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        type: `{{ $post->getMorphClass() }}`,
                        id: `{{ $post->id }}`,
                        value: selectedRate
                    },
                    success: function (response) {
                        showDashToast(response.ok ? 'success' : 'error', response.msg);

                        if (response.ok) {
                            setModalState(false);
                        }
                    },
                    error: function (xhr) {
                        showError(xhr.status);
                    },
                    beforeSend: function () {
                        showLoader();
                    },
                    complete: function () {
                        closeLoader();
                    }
                });
            });

            $(document).on('click', '.single-blog__side-share', function (event) {
                event.preventDefault();
                $(this).toggleClass('active');
            });

            $(document).on('click', '[data-copy-link]', function (event) {
                event.preventDefault();
                copyText(`{{ $post->url() }}`);
                showDashToast('success', 'لینک مقاله کپی شد');
            });

            $(document).on('keydown', function (event) {
                if (event.key === 'Escape' && rateModal.hasClass('is-open')) {
                    setModalState(false);
                }
            });

            $(document).on('click', '.comments__show-replies', function () {
                const $parent = $(this).closest('.parent');
                const $replies = $parent.nextUntil('.parent', '.isReply');
                $replies.toggleClass('show');

                const isVisible = $replies.hasClass('show');
                $(this).find('span').text(isVisible ? 'مخفی کردن پاسخ‌ها' : 'نمایش پاسخ‌ها');
                $(this).find('i').toggleClass('icon-eye icon-eye-off');
            });

            $(document).on('click', '.comments__dropdown-toggle', function () {
                $(this).next('.comments__dropdown-menu').toggleClass('active');
            });

            const hasComment = urlParams.get('comment');
            if (hasComment) {
                $('[data-tab="comment-view"]').trigger('click');
                scrollToComment('[data-cmid="' + hasComment + '"]', 8);
            }

            let anchors = {};
            blogContent.find('a[id]').each(function () {
                const text = $(this).parent().text();
                const anchorId = $(this).attr('id');
                anchors[anchorId] = text;
            });

            if (Object.keys(anchors).length > 0) {
                let htmlContent = '<ul>';
                for (const [key, value] of Object.entries(anchors)) {
                    htmlContent += `<li><a href="#${key}">${value}</a></li>`;
                }
                htmlContent += '</ul>';
                $('.single-blog__review').html(htmlContent);
            }

            const mentionElements = blogContent.find('a.mention');
            if (mentionElements.length > 0) {
                let htmlRender = '';
                mentionElements.each(function () {
                    htmlRender += `<li><a href="${$(this).attr('href')}" title="${$(this).attr('data-username')}">` +
                        `<img src="${$(this).attr('data-avatar')}" onerror="this.src='/assets/img/default.jpg'" alt="${$(this).text()}" title="${$(this).text()}">` +
                        `<span>${$(this).text()}</span></a></li>`;
                });
                $('#listUserTags').append(htmlRender);
            }

            $('select[name=sortComments]').on('change', function () {
                $('.comments__lists ul').empty();
                paginationComments = 1;
                sortComments = $(this).val();
                getComments();
            }).change();

            window.addEventListener('scroll', function () {
                let element = document.querySelector('.comments__more-load');
                if (!element) {
                    return;
                }

                let position = element.getBoundingClientRect();
                if (!$(element).is(':hidden') && position.top >= 0 && position.bottom <= window.innerHeight && !rendering) {
                    getComments();
                }
            });

            window.getComments = function () {
                rendering = true;
                $.ajax({
                    url: `{{ route('blog.single.comments', $post->slug) }}`,
                    type: 'GET',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        page: paginationComments,
                        did: {{ $requestData->get('did') ?? 0 }},
                        comment: {{ $requestData->get('comment') ?? 0 }},
                        sort: sortComments
                    },
                    success: function (response) {
                        if (response.countAll > 0) {
                            response.items.forEach(function (item) {
                                pushComment(item);
                            });

                            if (response.hasMore) {
                                $('.comments__lists .comments__more-load').show(200);
                            } else {
                                $('.comments__lists .comments__more-load').hide(200);
                            }
                        } else {
                            $('.comments__lists ul').html('<div class="post-not-found"><span>دیدگاهی یافت نشد</span></div>');
                            $('.comments__lists .comments__more-load').hide();
                        }

                        rendering = false;
                    },
                    error: function (xhr) {
                        rendering = false;
                        showError(xhr.status);
                    }
                });

                paginationComments++;
            };

            window.pushComment = function (comment, location = 'bottom', currentDepth = 1, maxDepth = 50) {
                const parentClass = currentDepth === 1 ? 'parent' : 'isReply';
                let html = `<li class="${parentClass}" data-cmid="${comment.id}" data-id="${comment.id}">
                    <div class="comments__date-avatar">
                        <figure ${parentClass === 'isReply' ? 'style="background:#f4f4f4"' : ''}>
                            <a href="${comment.user.url}"><img src="${comment.user.avatar}" onerror="this.src='/assets/img/default.jpg'"></a>
                        </figure>
                        <div class="comments__date" ${parentClass === 'isReply' ? 'style="background:#f4f4f4"' : ''}>
                            <em>${comment.date.day}</em>
                            <span>${comment.date.month}</span>
                            <span>${comment.date.year}</span>
                        </div>
                    </div>
                    <div class="comments__content">
                        <div class="comments__user-name"><a href="${comment.user.url}">${comment.user.blueTick} ${comment.user.name}</a> نوشته</div>`;

                if (currentDepth === 1 && comment.title != null) {
                    html += `<div class="comments__subject">${comment.title.replace(/(<([^>]+)>)/gi, '')}</div>`;
                }

                html += `<p>${comment.content.replace(/(<([^>]+)>)/gi, '')}</p>`;

                if (comment.user_tags != null) {
                    comment.user_tags.forEach(function (item) {
                        html += `<a href="/u/${item}" style="color:orangered"><b>@${item}</b></a><br>`;
                    });
                }

                if (currentDepth < maxDepth) {
                    html += `<form class="comments-reply-form" onsubmit="sendComment(null,$(this).find('textarea[name=content]').val(),${comment.id},this)">
                        <textarea name="content" placeholder="متن دیدگاه خود را اینجا وارد نمایید ..."></textarea>
                        <button type="submit">ارسال پاسخ</button>
                    </form>`;
                }

                html += `<div class="comments__footer row position-relative justify-content-end justify-content-lg-start">
                        <div title="می‌پسندم" class="comments__like ml-3 toggleLikeEvent ${comment.liked ? 'active' : ''}" data-type="Comment" data-id="${comment.id}">
                            <i class="icon-like"></i>
                            <em class="counter">${comment.likes}</em>
                        </div>
                        <div title="نمی‌پسندم" class="comments__like mr-2 ml-3 toggleDislikeEvent ${comment.disliked ? 'active' : ''}" data-type="Comment" data-id="${comment.id}">
                            <i class="icon-dislike"></i>
                            <em class="counter">${comment.dislikes}</em>
                        </div>`;

                if (comment.replies.length > 0 && parentClass === 'parent') {
                    html += `<div class="comments__show-replies comments__like ml-0 ml-lg-2">
                        <i class="icon-eye"></i>
                        <span style="align-self:center">نمایش پاسخ‌ها</span>
                    </div>`;
                }

                html += `<div style="margin-left:auto;" title="پاسخ دهید" onclick="replyComment(this)" class="comments__reply comments__like">
                        <i class="icon-arr-right-down-curve"></i>
                        <span>پاسخ</span>
                    </div>
                    <div class="d-none d-lg-flex align-self-center">
                        <div title="گزارش خطا" class="comments__like ml-0 ml-lg-2 report_comment" data-type="Comment" data-id="${comment.id}">
                            <i class="icon-alert"></i>
                            <span>گزارش خطا</span>
                        </div>
                        <div title="پیوند ثابت" class="comments__like ml-0 ml-lg-2" onclick="attachedComment(this)" data-id="${comment.id}">
                            <i class="icon-link2"></i>
                            <span>پیوند ثابت</span>
                        </div>
                    </div>
                    <div class="comments__dropdown-toggle d-block d-lg-none align-self-center">
                        <i class="icon-arr-l-no-d"></i>
                    </div>
                    <div class="comments__dropdown-menu d-none">
                        <div title="گزارش خطا" class="comments__like comments__dropdown-item report_comment" data-type="Comment" data-id="${comment.id}">
                            <i class="icon-alert"></i>
                            <span>گزارش خطا</span>
                        </div>
                        <div title="پیوند ثابت" class="comments__like comments__dropdown-item" onclick="attachedComment(this)" data-id="${comment.id}">
                            <i class="icon-link2"></i>
                            <span>پیوند ثابت</span>
                        </div>
                    </div>
                </div></div></li>`;

                if (location === 'top') {
                    $('.comments__lists ul:eq(0)').prepend(html);
                } else {
                    $('.comments__lists ul:eq(0)').append(html);
                }

                if (comment.replies && comment.replies.length > 0) {
                    comment.replies.forEach(function (reply) {
                        pushComment(reply, 'bottom', currentDepth + 1, maxDepth);
                    });
                }
            };

            window.attachedComment = function (element) {
                let commentID = $(element).attr('data-id');
                reloadWithQueryStringVars({ did: commentID });
            };

            window.replyComment = function (element) {
                $(element).closest('li').find('.comments-reply-form').first().slideToggle(150);
            };

            window.sendComment = function (title, content, parent_id = null, resetFormElement = null) {
                $.ajax({
                    url: `{{ route('blog.single.comments.new', $post->slug) }}`,
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        title: title,
                        content: content,
                        parent_id: parent_id
                    },
                    success: function (response) {
                        showDashToast(response.ok ? 'success' : 'error', response.msg);

                        if (response.ok && resetFormElement) {
                            $(resetFormElement).trigger('reset');
                            if (response.item && response.item.id) {
                                reloadWithQueryStringVars({ comment: response.item.id });
                            }
                        }
                    },
                    error: function (xhr) {
                        showError(xhr.status);
                    },
                    beforeSend: function () {
                        showLoader();
                    },
                    complete: function () {
                        closeLoader();
                    }
                });

                return false;
            };
        });
    </script>
@endsection
