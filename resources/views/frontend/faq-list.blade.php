@extends('frontend.layouts.master')
@section('title','راهنمای کاربران')

@php
    $activeCategoryName = isset($category) ? $category->name : 'راهنما';
@endphp

<style>
    .faq-directory {
        background: #090b0f;
        min-height: 100vh;
        padding: 8px 0 48px;
    }

    .faq-directory a {
        text-decoration: none;
    }

    .faq-directory__desktop {
        display: block;
    }

    .faq-directory__mobile {
        display: none;
    }

    .faq-directory__breadcrumb {
        margin-bottom: 16px;
    }

    .faq-directory__breadcrumb ul {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .faq-directory__breadcrumb li,
    .faq-directory__breadcrumb li a,
    .faq-directory__breadcrumb i {
        color: rgba(255, 255, 255, 0.66);
        font-size: 14px;
        line-height: 20px;
    }

    .faq-directory__breadcrumb .breadcrumb__last {
        color: rgba(255, 255, 255, 0.92);
    }

    .faq-directory__hero {
        align-items: center;
        display: flex;
        justify-content: space-between;
        margin-bottom: 16px;
    }

    .faq-directory__title {
        background: linear-gradient(90deg, #ffffff 0%, #868686 100%);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        font-size: 24px;
        font-weight: 700;
        line-height: 32px;
        margin: 0;
        text-align: right;
    }

    .faq-directory__ask {
        align-items: center;
        color: rgba(255, 255, 255, 0.78);
        display: inline-flex;
        font-size: 14px;
        gap: 12px;
        line-height: 20px;
    }

    .faq-directory__ask-link {
        align-items: center;
        background: transparent;
        border: 0;
        color: #f7f7f7;
        cursor: pointer;
        display: inline-flex;
        font-size: 12px;
        font-weight: 700;
        gap: 6px;
        line-height: 18px;
    }

    .faq-directory__ask-link i {
        color: #f10039;
        font-size: 16px;
    }

    .faq-directory__layout {
        align-items: flex-start;
        display: flex;
        flex-direction: row-reverse;
    }

    .faq-directory__main {
        flex: 1 1 auto;
        min-width: 0;
        padding-right: 40px;
    }

    .faq-directory__sidebar {
        flex: 0 0 298px;
        max-width: 298px;
        width: 298px;
    }

    .faq-directory__surface,
    .faq-directory__card {
        background: #121417;
        border: 0.547px solid rgba(255, 255, 255, 0.08);
        border-radius: 28px;
    }

    .faq-directory__surface {
        padding: 16px;
    }

    .faq-directory__search {
        align-items: center;
        background: rgba(65, 70, 81, 0.1);
        border-radius: 8px;
        display: flex;
        gap: 8px;
        margin-bottom: 16px;
        padding: 10px 16px 10px 8px;
    }

    .faq-directory__search input {
        background: transparent;
        border: 0;
        color: rgba(255, 255, 255, 0.9);
        flex: 1 1 auto;
        font-size: 16px;
        line-height: 24px;
        min-width: 0;
        outline: none;
        text-align: right;
    }

    .faq-directory__search input::placeholder {
        color: #717680;
    }

    .faq-directory__search button {
        background: transparent;
        border: 0;
        color: #717680;
        flex: 0 0 auto;
        font-size: 18px;
        padding: 0;
    }

    .faq-directory__sidebar-list {
        display: flex;
        flex-direction: column;
    }

    .faq-directory__sidebar-list a {
        border-radius: 12px;
        color: #a4a7ae;
        display: block;
        font-size: 14px;
        font-weight: 600;
        line-height: 20px;
        padding: 12px 8px 12px 12px;
        position: relative;
        text-align: right;
        transition: color 0.2s ease;
    }

    .faq-directory__sidebar-list a:hover {
        color: #fff;
    }

    .faq-directory__sidebar-list a.active,
    .faq-directory__sidebar-list a.faq-directory__sidebar-link--active {
        background: rgba(255, 255, 255, 0.03);
        color: #fff;
        overflow: hidden;
        padding-right: 12px;
    }

    .faq-directory__sidebar-list a.active::before,
    .faq-directory__sidebar-list a.faq-directory__sidebar-link--active::before {
        background: rgba(255, 255, 255, 0.26);
        border-radius: 20px;
        content: "";
        filter: blur(20px);
        height: 56px;
        left: 50%;
        opacity: 0.48;
        position: absolute;
        top: 50%;
        transform: translate(-50%, -50%);
        width: calc(100% - 5px);
        z-index: 0;
    }

    .faq-directory__sidebar-list a span,
    .faq-directory__sidebar-list a strong {
        position: relative;
        z-index: 1;
    }

    .faq-directory__items {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .faq-directory__status {
        color: rgba(255, 255, 255, 0.78);
        font-size: 14px;
        line-height: 20px;
        text-align: right;
    }

    .faq-directory__card {
        box-shadow: 0 20px 35px rgba(41, 15, 0, 0.2);
        padding: 24px;
    }

    .faq-directory__card-head {
        align-items: center;
        display: flex;
        gap: 8px;
        justify-content: flex-end;
    }

    .faq-directory__card-toggle {
        align-items: center;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(241, 0, 57, 0.28);
        border-radius: 999px;
        color: #f10039;
        cursor: pointer;
        display: inline-flex;
        flex: 0 0 auto;
        font-size: 10px;
        height: 24px;
        justify-content: center;
        padding: 0;
        transition: transform 0.2s ease, background-color 0.2s ease, border-color 0.2s ease;
        width: 24px;
    }

    .faq-directory__card-toggle i {
        display: inline-flex;
        transform: rotate(90deg);
    }

    .faq-directory__card-toggle:hover {
        background: rgba(241, 0, 57, 0.12);
        border-color: rgba(241, 0, 57, 0.5);
    }

    .faq-directory__card-title {
        color: #fff;
        flex: 1 1 auto;
        font-size: 18px;
        font-weight: 700;
        line-height: 28px;
        margin: 0;
        min-width: 0;
        text-align: right;
    }

    .faq-directory__card-title a {
        color: inherit;
    }

    .faq-directory__tag {
        background: rgba(255, 255, 255, 0.07);
        border-radius: 4px;
        color: #a4a7ae;
        display: inline-flex;
        font-size: 12px;
        font-weight: 600;
        line-height: 18px;
        margin-bottom: 16px;
        padding: 0 6px;
    }

    .faq-directory__card-body {
        display: none;
        padding-top: 16px;
    }

    .faq-directory__divider {
        background: rgba(255, 255, 255, 0.08);
        height: 1px;
        margin-bottom: 16px;
        width: 100%;
    }

    .faq-directory__excerpt {
        color: #c9cbd1;
        font-size: 14px;
        line-height: 20px;
        margin: 0 0 16px;
        text-align: right;
    }

    .faq-directory__answer {
        color: #c9cbd1;
        display: none;
        font-size: 14px;
        line-height: 20px;
        text-align: right;
    }

    .faq-directory__answer p,
    .faq-directory__answer li,
    .faq-directory__answer ul,
    .faq-directory__answer ol,
    .faq-directory__answer h1,
    .faq-directory__answer h2,
    .faq-directory__answer h3,
    .faq-directory__answer h4 {
        color: inherit;
        text-align: right;
    }

    .faq-directory__card.is-open .faq-directory__card-toggle {
        background: rgba(241, 0, 57, 0.12);
        border-color: rgba(241, 0, 57, 0.5);
        transform: rotate(180deg);
    }

    .faq-directory__card.is-open .faq-directory__card-body,
    .faq-directory__card.is-open .faq-directory__answer {
        display: block;
    }

    .faq-directory__card-foot {
        align-items: center;
        display: flex;
        justify-content: space-between;
        gap: 12px;
    }

    .faq-directory__action {
        color: #f10039;
        font-size: 14px;
        font-weight: 700;
        line-height: 20px;
    }

    .faq-directory__meta {
        color: rgba(255, 255, 255, 0.72);
        font-size: 13px;
        line-height: 20px;
        text-align: right;
    }

    .faq-directory__show-more {
        align-items: center;
        color: rgba(255, 255, 255, 0.78);
        display: flex;
        gap: 14px;
        justify-content: center;
        padding: 8px 0 0;
    }

    .faq-directory__show-more a {
        color: #f7f7f7;
        font-size: 12px;
        font-weight: 700;
        line-height: 18px;
    }

    .faq-directory__show-more div {
        align-items: center;
        display: flex;
        gap: 6px;
    }

    .faq-directory__show-more span {
        color: inherit;
        font-size: 13px;
        line-height: 20px;
    }

    .faq-directory__mobile-title {
        background: linear-gradient(90deg, #ffffff 0%, #868686 100%);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        font-size: 16px;
        font-weight: 700;
        line-height: 24px;
        margin: 0;
        text-align: center;
    }

    .faq-directory__mobile-toggle {
        align-items: center;
        background: rgba(255, 255, 255, 0.1);
        border: 0.547px solid rgba(255, 255, 255, 0.16);
        border-radius: 12px;
        color: rgba(255, 255, 255, 0.65);
        display: flex;
        font-size: 16px;
        gap: 8px;
        justify-content: space-between;
        line-height: 24px;
        padding: 10px 16px 10px 8px;
        text-align: right;
        width: 100%;
    }

    .faq-directory__mobile-toggle i {
        color: #bfc4cd;
        font-size: 16px;
        transition: transform 0.2s ease;
    }

    .faq-directory__mobile-toggle.is-open i {
        transform: rotate(180deg);
    }

    .faq-directory__mobile-sidebar {
        display: none;
        width: 100%;
    }

    .faq-directory__mobile-sidebar.is-open {
        display: block;
    }

    .faq-directory__modal-overlay {
        align-items: center;
        background: rgba(10, 11, 13, 0.7);
        backdrop-filter: blur(8px);
        display: flex;
        inset: 0;
        justify-content: center;
        opacity: 0;
        padding: 32px;
        pointer-events: none;
        position: fixed;
        transition: opacity 0.25s ease;
        z-index: 2000;
    }

    .faq-directory__modal-overlay.is-open {
        opacity: 1;
        pointer-events: auto;
    }

    .faq-directory__modal {
        background: rgba(11, 13, 16, 0.96);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 24px;
        box-shadow: 0 32px 80px rgba(0, 0, 0, 0.42);
        max-width: 714px;
        overflow: hidden;
        transform: translateY(22px) scale(0.98);
        transition: transform 0.25s ease;
        width: 100%;
    }

    .faq-directory__modal-overlay.is-open .faq-directory__modal {
        transform: translateY(0) scale(1);
    }

    .faq-directory__modal-header {
        align-items: center;
        background: rgba(255, 255, 255, 0.02);
        display: flex;
        gap: 8px;
        justify-content: space-between;
        padding: 8px;
    }

    .faq-directory__modal-title {
        color: #fff;
        font-size: 16px;
        font-weight: 700;
        line-height: 24px;
        margin: 0;
    }

    .faq-directory__modal-close {
        align-items: center;
        background: transparent;
        border: 0;
        border-radius: 8px;
        color: rgba(255, 255, 255, 0.82);
        cursor: pointer;
        display: inline-flex;
        font-size: 18px;
        height: 44px;
        justify-content: center;
        width: 44px;
    }

    .faq-directory__modal-body {
        display: flex;
        flex-direction: column;
        gap: 24px;
        padding: 24px;
    }

    .faq-directory__modal-intro {
        color: rgba(255, 255, 255, 0.92);
        font-size: 16px;
        font-weight: 600;
        line-height: 24px;
        margin: 0;
        text-align: right;
    }

    .faq-directory__modal-field {
        background: #252a34;
        border: 0.5px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        min-height: 147px;
        padding: 12px 20px;
    }

    .faq-directory__modal-field textarea {
        background: transparent;
        border: 0;
        color: #fff;
        display: block;
        font-size: 14px;
        line-height: 20px;
        min-height: 120px;
        outline: none;
        resize: none;
        width: 100%;
    }

    .faq-directory__modal-field textarea::placeholder {
        color: #717680;
    }

    .faq-directory__modal-hint {
        align-items: center;
        color: rgba(255, 255, 255, 0.86);
        display: flex;
        gap: 8px;
        justify-content: start;
        line-height: 20px;
        text-align: right;
    }

    .faq-directory__modal-hint i {
        align-items: center;
        background: rgba(0, 168, 90, 0.22);
        border-radius: 50%;
        color: #00a85a;
        display: inline-flex;
        flex: 0 0 20px;
        font-size: 11px;
        height: 20px;
        justify-content: center;
        width: 20px;
    }

    .faq-directory__modal-submit {
        background: linear-gradient(180deg, #f10039 0%, #8b0021 100%);
        border: 2px solid rgba(184, 110, 159, 0.82);
        border-radius: 12px;
        box-shadow: 0 1px 1px rgba(0, 0, 0, 0.16), 0 0 1px #b7b7b7, 0 4px 12px rgba(116, 116, 116, 0.24);
        color: #fff;
        font-size: 16px;
        font-weight: 700;
        line-height: 24px;
        padding: 9px 24px;
        width: 100%;
    }

    .faq-directory__modal-errors {
        background: rgba(241, 0, 57, 0.14);
        border: 1px solid rgba(241, 0, 57, 0.24);
        border-radius: 12px;
        color: #ffb0c1;
        font-size: 13px;
        line-height: 20px;
        list-style: none;
        margin: 0;
        padding: 12px 16px;
        text-align: right;
    }

    .faq-directory__modal-suggestions:empty {
        display: none;
    }

    .faq-directory__modal-suggestions span {
        color: rgba(255, 255, 255, 0.72);
        display: block;
        font-size: 13px;
        font-weight: 600;
        line-height: 20px;
        margin-bottom: 8px;
        text-align: right;
    }

    .faq-directory__modal-suggestions a {
        color: #ff4d76;
        display: block;
        font-size: 13px;
        font-weight: 600;
        line-height: 22px;
        text-align: right;
    }

    body.faq-directory-modal-open {
        overflow: hidden;
    }

    body.light-mode .faq-directory {
        background: #ffffff;
    }

    body.light-mode .faq-directory__breadcrumb li,
    body.light-mode .faq-directory__breadcrumb li a,
    body.light-mode .faq-directory__breadcrumb i {
        color: rgba(24, 29, 39, 0.6);
    }

    body.light-mode .faq-directory__breadcrumb .breadcrumb__last {
        color: #181d27;
    }

    body.light-mode .faq-directory__title {
        background: linear-gradient(90deg, rgba(98, 98, 98, 0.75) 0%, #2b2b2b 100%);
        -webkit-background-clip: text;
        background-clip: text;
    }

    body.light-mode .faq-directory__ask {
        color: #535862;
    }

    body.light-mode .faq-directory__ask-link {
        color: #181d27;
    }

    body.light-mode .faq-directory__surface,
    body.light-mode .faq-directory__card {
        background: #fafafa;
        border-color: #d5d7da;
        box-shadow: none;
    }

    body.light-mode .faq-directory__search input {
        color: #181d27;
    }

    body.light-mode .faq-directory__sidebar-list a {
        color: #535862;
    }

    body.light-mode .faq-directory__sidebar-list a:hover,
    body.light-mode .faq-directory__sidebar-list a.active,
    body.light-mode .faq-directory__sidebar-list a.faq-directory__sidebar-link--active {
        color: #181d27;
    }

    body.light-mode .faq-directory__sidebar-list a.active::before,
    body.light-mode .faq-directory__sidebar-list a.faq-directory__sidebar-link--active::before {
        background: rgba(250, 250, 250, 0.9);
    }

    body.light-mode .faq-directory__card-title {
        color: #181d27;
    }

    body.light-mode .faq-directory__card-toggle {
        background: rgba(255, 255, 255, 0.74);
        border-color: rgba(214, 0, 50, 0.22);
        color: #d60032;
    }

    body.light-mode .faq-directory__card-toggle:hover,
    body.light-mode .faq-directory__card.is-open .faq-directory__card-toggle {
        background: rgba(214, 0, 50, 0.08);
        border-color: rgba(214, 0, 50, 0.35);
    }

    body.light-mode .faq-directory__tag {
        color: #535862;
    }

    body.light-mode .faq-directory__divider {
        background: #e9eaeb;
    }

    body.light-mode .faq-directory__excerpt {
        color: #414651;
    }

    body.light-mode .faq-directory__meta,
    body.light-mode .faq-directory__status,
    body.light-mode .faq-directory__show-more,
    body.light-mode .faq-directory__show-more span {
        color: #535862;
    }

    body.light-mode .faq-directory__show-more a {
        color: #181d27;
    }

    body.light-mode .faq-directory__modal {
        background: rgba(255, 255, 255, 0.92);
        border-color: rgba(24, 29, 39, 0.08);
        box-shadow: 0 24px 70px rgba(16, 24, 40, 0.28);
    }

    body.light-mode .faq-directory__modal-title,
    body.light-mode .faq-directory__modal-intro,
    body.light-mode .faq-directory__modal-hint {
        color: #181d27;
    }

    body.light-mode .faq-directory__modal-close {
        color: #535862;
    }

    body.light-mode .faq-directory__modal-field {
        background: #f5f5f5;
        border-color: #d5d7da;
    }

    body.light-mode .faq-directory__modal-field textarea {
        color: #181d27;
    }

    body.light-mode .faq-directory__modal-suggestions span {
        color: #535862;
    }

    body.light-mode .faq-directory__modal-suggestions a {
        color: #d60032;
    }

    body.light-mode .faq-directory__modal-errors {
        background: rgba(214, 0, 50, 0.08);
        border-color: rgba(214, 0, 50, 0.18);
        color: #b42318;
    }

    @media (max-width: 991px) {
        .faq-directory {
            padding: 20px 0 40px;
        }

        .faq-directory__desktop {
            display: none;
        }

        .faq-directory__mobile {
            display: flex;
            flex-direction: column;
            gap: 20px;
            padding: 0 17px;
        }

        .faq-directory__mobile-title,
        body.light-mode .faq-directory__mobile-title {
            background: linear-gradient(90deg, #ffffff 0%, #868686 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .faq-directory__surface,
        .faq-directory__card {
            border-radius: 18px;
        }

        .faq-directory__surface {
            padding: 12px;
        }

        .faq-directory__card {
            box-shadow: 0 70px 35px rgba(41, 15, 0, 0.2);
        }

        .faq-directory__card-head {
            align-items: flex-start;
        }

        .faq-directory__card-foot {
            align-items: flex-end;
            flex-direction: column-reverse;
        }

        .faq-directory__excerpt,
        .faq-directory__meta,
        .faq-directory__status {
            text-align: center;
        }

        .faq-directory__show-more {
            flex-direction: column;
            gap: 8px;
        }

        .faq-directory__modal-overlay {
            align-items: flex-end;
            padding: 0;
        }

        .faq-directory__modal {
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
            border-left: 0;
            border-right: 0;
            max-width: none;
            transform: translateY(100%);
        }

        .faq-directory__modal-overlay.is-open .faq-directory__modal {
            transform: translateY(0);
        }

        .faq-directory__modal::before {
            background: #23252a;
            border-radius: 999px;
            content: "";
            display: block;
            height: 5px;
            margin: 10px auto 0;
            width: 52px;
        }

        .faq-directory__modal-header {
            background: transparent;
            padding-bottom: 8px;
        }

        .faq-directory__modal-close {
            height: 36px;
            width: 36px;
        }

        .faq-directory__modal-body {
            padding: 0 16px 24px;
        }

        .faq-directory__modal-intro {
            font-size: 14px;
            font-weight: 400;
            line-height: 20px;
        }

        .faq-directory__modal-hint {
            font-size: 12px;
            line-height: 19px;
        }
    }
</style>

@section('content')
    <div class="faq-directory" style="margin-top: 5rem;" data-faq-directory data-category-label="{{$activeCategoryName}}">
        <div class="container container--1500 faq-directory__desktop">
            <div class="row">
                <div class="col-24">
                    <div class="breadcrumb faq-directory__breadcrumb @@breadcrumb_modifier">
                        <i class="icon-home2"></i>
                        <ul>
                            <li><a href="{{route('home')}}" title="{{config('app.name')}}">آتوریت</a></li>
                            @isset($category)
                                <li><a href="{{route('faq')}}">مرکز راهنمایی</a></li>
                                <li class="breadcrumb__last">{{$category->name}}</li>
                            @else
                                <li class="breadcrumb__last">مرکز راهنمایی</li>
                            @endisset
                        </ul>
                    </div>
                    <div class="faq-directory__hero">
                        <h1 class="faq-directory__title">مرکز راهنمایی و سوالات متداول</h1>
                        <div class="faq-directory__ask">
                            <span>پاسخ خود را پیدا نکردید؟</span>
                            <button type="button" class="faq-directory__ask-link" data-faq-open>
                                <span>پرسیدن سوال</span>
                                <i class="icon-question-mark-border"></i>
                            </button>
                        </div>
                    </div>
                    <div class="faq-directory__layout">                        <div class="faq-directory__main">
                            <div class="faq-directory__items faq-list-left__items">
                                @isset($search)
                                    <div class="faq-directory__status">
                                        {{count($list) > 0?"نتیجه های یافت شده برای \"{$search}\" : ":"نتیجه ای برای \"{$search}\" یافت نشد"}}
                                    </div>
                                @endisset
                                @if(count($list) > 0)
                                    @foreach($list as $faq)
                                        <article class="faq-directory__card faq-list-left-items" data-faq-card>
                                            <div class="faq-directory__card-head">
                                                <button type="button" class="faq-directory__card-toggle" data-faq-toggle aria-label="نمایش پاسخ">
                                                    <i class="icon-arrow-side"></i>
                                                </button>
                                                <h2 class="faq-directory__card-title">{{$faq->question}}</h2>
                                            </div>
                                            <div class="faq-directory__card-body">
                                                <span class="faq-directory__tag">{{$activeCategoryName}}</span>
                                                <div class="faq-directory__divider"></div>
                                                <p class="faq-directory__excerpt">{{$faq->excerpt()}}</p>
                                                <div class="faq-directory__answer">{!! $faq->answer !!}</div>
                                                <div class="faq-directory__card-foot">
                                                    <span class="faq-directory__action">برای بستن پاسخ دوباره روی فلش بزنید</span>
                                                    <span class="faq-directory__meta">پرسش راهنما</span>
                                                </div>
                                            </div>
                                        </article>
                                    @endforeach
                                @elseif(!isset($search))
                                    <div class="faq-directory__status">پرسشی وجود ندارد</div>
                                @endif
                                @if($countAll > ($page * $limit))
                                    <div class="faq-directory__show-more faq-list-left__show-items">
                                        <a {{isset($category)?"data-category={$category->id}":""}} {{isset($search)?"data-search=".urlencode($search):""}} onclick="showMore(this)">مشاهده بیشتر</a>
                                        <div>
                                            <span class="countRemain">{{$countAll - ($page * $limit)}}</span>
                                            <span>پرسش دیگر</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="faq-directory__sidebar">
                            <div class="faq-directory__surface">
                                <form class="faq-directory__search" {{isset($category)?"data-category={$category->id}":""}} onsubmit="searchFAQ(event,this)">
                                    <input name="query" type="search" maxlength="255" placeholder="جستجو از بین پرسش ها">
                                    <button type="submit" aria-label="جستجو"><i class="icon-search"></i></button>
                                </form>
                                <div class="faq-directory__sidebar-list">
                                    <a class="{{!isset($category) ? 'faq-directory__sidebar-link--active' : ''}}" href="{{route('faq')}}"><span>پرتکرارترین پرسش ها</span></a>
                                    @foreach($categories as $cat)
                                        <a {{isset($category) && $category->id == $cat->id?'class=faq-directory__sidebar-link--active':''}} href="{{route('faq.category',$cat->slug)}}"><span>{{$cat->name}}</span></a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="faq-directory__mobile">
            <h1 class="faq-directory__mobile-title">مرکز راهنمایی و سوالات متداول</h1>
            <form class="faq-directory__search" {{isset($category)?"data-category={$category->id}":""}} onsubmit="searchFAQ(event,this)">
                <input name="query" type="search" maxlength="255" placeholder="جستجو از بین پرسش ها">
                <button type="submit" aria-label="جستجو"><i class="icon-search"></i></button>
            </form>
            <button type="button" class="faq-directory__mobile-toggle" data-faq-mobile-toggle>
                <i class="icon-arrow-down"></i>
                <span>{{isset($category) ? $category->name : 'پرتکرارترین پرسش ها'}}</span>
            </button>
            <div class="faq-directory__mobile-sidebar" data-faq-mobile-sidebar>
                <div class="faq-directory__surface">
                    <div class="faq-directory__sidebar-list">
                        <a class="{{!isset($category) ? 'faq-directory__sidebar-link--active' : ''}}" href="{{route('faq')}}"><span>پرتکرارترین پرسش ها</span></a>
                        @foreach($categories as $cat)
                            <a {{isset($category) && $category->id == $cat->id?'class=faq-directory__sidebar-link--active':''}} href="{{route('faq.category',$cat->slug)}}"><span>{{$cat->name}}</span></a>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="faq-directory__items faq-list-left__items">
                @isset($search)
                    <div class="faq-directory__status">
                        {{count($list) > 0?"نتیجه های یافت شده برای \"{$search}\" : ":"نتیجه ای برای \"{$search}\" یافت نشد"}}
                    </div>
                @endisset
                @if(count($list) > 0)
                    @foreach($list as $faq)
                        <article class="faq-directory__card faq-list-left-items" data-faq-card>
                            <div class="faq-directory__card-head">
                                <button type="button" class="faq-directory__card-toggle" data-faq-toggle aria-label="نمایش پاسخ">
                                    <i class="icon-arrow-side"></i>
                                </button>
                                <h2 class="faq-directory__card-title">{{$faq->question}}</h2>
                            </div>
                            <div class="faq-directory__card-body">
                                <span class="faq-directory__tag">{{$activeCategoryName}}</span>
                                <div class="faq-directory__divider"></div>
                                <p class="faq-directory__excerpt">{{$faq->excerpt()}}</p>
                                <div class="faq-directory__answer">{!! $faq->answer !!}</div>
                                <div class="faq-directory__card-foot">
                                    <span class="faq-directory__action">برای بستن پاسخ دوباره روی فلش بزنید</span>
                                    <span class="faq-directory__meta">پرسش راهنما</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                @elseif(!isset($search))
                    <div class="faq-directory__status">پرسشی وجود ندارد</div>
                @endif
                @if($countAll > ($page * $limit))
                    <div class="faq-directory__show-more faq-list-left__show-items">
                        <a {{isset($category)?"data-category={$category->id}":""}} {{isset($search)?"data-search=".urlencode($search):""}} onclick="showMore(this)">مشاهده بیشتر</a>
                        <div>
                            <span class="countRemain">{{$countAll - ($page * $limit)}}</span>
                            <span>پرسش دیگر</span>
                        </div>
                    </div>
                @endif
            </div>
            <div class="faq-directory__ask">
                <span>پاسخ خود را پیدا نکردید؟</span>
                <button type="button" class="faq-directory__ask-link" data-faq-open>
                    <span>پرسیدن سوال</span>
                    <i class="icon-question-mark-border"></i>
                </button>
            </div>
        </div>
        <div class="faq-directory__modal-overlay{{ $errors->any() ? ' is-open' : '' }}" data-faq-modal>
            <div class="faq-directory__modal" role="dialog" aria-modal="true" aria-labelledby="faq-directory-modal-title">
                <div class="faq-directory__modal-header">
                    <h2 id="faq-directory-modal-title" class="faq-directory__modal-title">ایجاد پرسش جدید</h2>

                    <button type="button" class="faq-directory__modal-close" aria-label="بستن" data-faq-close>
                        <i class="icon-close"></i>
                    </button>
                </div>
                <form method="POST" action="{{route('faq.store')}}" class="faq-directory__modal-body">
                    @csrf
                    <p class="faq-directory__modal-intro">ابتدا در سوالات متداول جستجو کنید؛ اگر پاسخ موردنظرتان را پیدا نکردید، سؤال خود را ثبت کنید.</p>
                    @if($errors->any())
                        <ul class="faq-directory__modal-errors">
                            @foreach($errors->all() as $error)
                                <li>{{$error}}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="faq-directory__modal-field">
                        <textarea rows="5" name="question" autocomplete="off" placeholder="سؤال خود را اینجا وارد کنید...">{{old('question')}}</textarea>
                    </div>
                    <div class="faq-directory__modal-suggestions" data-faq-suggestions></div>
                    <div class="faq-directory__modal-hint">
                        <i class="icon-info"></i>
                        <span>پس از بررسی و تأیید توسط تیم پشتیبانی، در بخش سوالات متداول منتشر خواهد شد.</span>
                    </div>
                    <button class="faq-directory__modal-submit" type="submit">ثبت سوال</button>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        @if(session('faq_message'))
        Toast.fire({
            'icon': `{{session('faq_message')['ok'] ? 'success' : 'error'}}`,
            'title': `{{session('faq_message')['text']}}`
        });
        @endif

        $(document).on('click', '[data-faq-mobile-toggle]', function() {
            const $toggle = $(this);
            const $sidebar = $('[data-faq-mobile-sidebar]');
            $toggle.toggleClass('is-open');
            $sidebar.toggleClass('is-open');
        });

        function setFaqModalState(isOpen) {
            const $modal = $('[data-faq-modal]');
            $modal.toggleClass('is-open', isOpen);
            $('body').toggleClass('faq-directory-modal-open', isOpen);
        }

        $(document).on('click', '[data-faq-open]', function() {
            setFaqModalState(true);
        });

        $(document).on('click', '[data-faq-close]', function() {
            setFaqModalState(false);
        });

        $(document).on('click', '[data-faq-modal]', function(event) {
            if ($(event.target).is('[data-faq-modal]')) {
                setFaqModalState(false);
            }
        });

        $(document).on('keydown', function(event) {
            if (event.key === 'Escape' && $('[data-faq-modal]').hasClass('is-open')) {
                setFaqModalState(false);
            }
        });

        @if($errors->any())
        $('body').addClass('faq-directory-modal-open');
        @endif

        $(document).on('click', '[data-faq-toggle]', function() {
            const $card = $(this).closest('[data-faq-card]');
            $('[data-faq-card]').not($card).removeClass('is-open');
            $card.toggleClass('is-open');
        });

        let page = {{$page+1}};
        let limit = {{$limit}};
        let faqTypingTimer;
        let faqDoneTypingInterval = 500;

        function faqCategoryLabel() {
            return $('[data-faq-directory]').data('category-label') || 'راهنما';
        }

        function renderFaqCard(item) {
            return `<article class="faq-directory__card faq-list-left-items" data-faq-card>
                        <div class="faq-directory__card-head">
                            <button type="button" class="faq-directory__card-toggle" data-faq-toggle aria-label="نمایش پاسخ">
                                <i class="icon-arrow-side"></i>
                            </button>
                            <h2 class="faq-directory__card-title">${item.question}</h2>
                        </div>
                        <span class="faq-directory__tag">${faqCategoryLabel()}</span>
                        <div class="faq-directory__divider"></div>
                        <p class="faq-directory__excerpt">${item.excerpt}</p>
                        <div class="faq-directory__answer">${item.answer}</div>
                        <div class="faq-directory__card-foot">
                            <span class="faq-directory__action">برای باز کردن پاسخ از فلش استفاده کنید</span>
                            <span class="faq-directory__meta">پرسش راهنما</span>
                        </div>
                    </article>`;
        }

        $(document).on('keyup', 'textarea[name=question]', function (){
            clearTimeout(faqTypingTimer);
            faqTypingTimer = setTimeout(function(){
                const value = $('textarea[name=question]').val();
                if(!value) {
                    $('[data-faq-suggestions]').html('');
                    return false;
                }
                $.ajax({
                    url: `{{route('faq.ajax')}}`,
                    type: "POST",
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        page: 1,
                        limit: 3,
                        search: value
                    },
                    success: function(response){
                        if (response.items.length){
                            let html = `<span>آیا سوال شما بین موارد زیر نیست ؟</span>`;
                            response.items.map(function(item){
                                html += `<a href="${item.url}">${item.question}</a>`;
                            });
                            $('[data-faq-suggestions]').html(html);
                        }else {
                            $('[data-faq-suggestions]').html('');
                        }
                    }
                });
            }, faqDoneTypingInterval);
        }).on('keydown', 'textarea[name=question]', function (){
            clearTimeout(faqTypingTimer);
        });

        function showMore(element){
            $(element).addClass('active');
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                page: page
            };
            if($(element).data('search')){
                data.search = decodeURIComponent($(element).data('search'));
            }
            if($(element).data('category')){
                data.category_id = $(element).data('category');
            }

            $.ajax({
                url: `{{route('faq.ajax')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    let html = ``;
                    response.items.map(function(item){
                        html += renderFaqCard(item);
                    });
                    $(html).insertBefore($(element).parent());
                    const countRemain = response.countAll - (limit * page);
                    if(countRemain > 0){
                        $('.countRemain').text(countRemain);
                    }else {
                        $(element).parent().remove();
                    }
                    $(element).removeClass('active');
                    page++;
                },
                error: function(){
                    Toast.fire({
                        'title': 'مشکلی در دریافت اطلاعات پیش آمد',
                        'icon': 'error'
                    });
                }
            });
        }

        function searchFAQ(event, form){
            event.preventDefault();
            page = 1;
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                page: page,
                search: $(form).children('[name=query]').val()
            };
            if($(form).data('category')){
                data.category_id = $(form).data('category');
            }
            $.ajax({
                url: `{{route('faq.ajax')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    let html = ``;
                    html += `<div class="faq-directory__status">${response.items.length === 0 ? `نتیجه ای برای "${$(form).children('[name=query]').val()}" یافت نشد` : `نتیجه های یافت شده برای "${$(form).children('[name=query]').val()}" :`}</div>`;
                    response.items.map(function(item){
                        html += renderFaqCard(item);
                    });
                    const countRemain = response.countAll - (limit * page);
                    if(countRemain > 0){
                        html += `<div class="faq-directory__show-more faq-list-left__show-items">
                                    <a data-search="${encodeURIComponent($(form).children('[name=query]').val())}" ${$(form).data('category') ? `data-category='${$(form).data('category')}'` : ''} onclick="showMore(this)">مشاهده بیشتر</a>
                                    <div>
                                        <span class="countRemain">${countRemain}</span>
                                        <span>پرسش دیگر</span>
                                    </div>
                                </div>`;
                    }
                    $('.faq-list-left__items').html(html);
                    page++;
                },
                error: function(){
                    Toast.fire({
                        'title': 'مشکلی در دریافت اطلاعات پیش آمد',
                        'icon': 'error'
                    });
                }
            });
        }
    </script>
@endsection
