@extends('frontend.layouts.master')
@php
    /** @var \App\Models\Competition\Competition  $competition */
@endphp
@section('title',$competition->title)
@section('head')
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/mapp.min.css">
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/fa/style.css">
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
            min-height: 100vh;
            background-position: center center;
            background-size: cover;
            background-repeat: no-repeat;
            display: flex;
            align-items: center;
            direction: rtl;
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.6);
            z-index: 1;
            backdrop-filter: blur(4px);
        }

        .hero-content-wrapper {
            z-index: 2;
        }

        .prize-card-glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 1.344px 1.344px -0.469px rgba(0, 0, 0, 0.03);
            min-height: 220px;
        }

        .avatar-stack {
            direction: ltr;
        }

        .avatar-item {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 2px solid #1a202c;
            margin-left: -10px;
            object-fit: cover;
        }

        .prize-number {
            font-size: 3.2rem;
            font-weight: 800;
            background: linear-gradient(180deg, #CEF535 0%, #9BC800 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-family: "Yekan Bakh FaNum VF", Tahoma, sans-serif;
        }

        .currency-vertical {
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            font-size: 0.8rem;
            color: #a0aec0;
        }

        .floating-action-bar {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 1.344px 1.344px -0.469px rgba(0, 0, 0, 0.03);
        }

        .action-btn {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            border-radius: 50%;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .action-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #cef535;
        }

        .grid-stats-bar .col {
            border-left: 1px solid rgba(255, 255, 255, 0.08);
        }

        .grid-stats-bar .col:last-child {
            border-left: none;
        }

        .fs-7 {
            font-size: 0.825rem;
        }

        .similar-competitions-tournoment {
            margin-top: 48px;
        }

        .similar-competitions-tournoment__header {
            align-items: center;
            color: #fff;
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
        }

        .similar-competitions-tournoment__header span {
            color: #fff;
            font-size: 18px;
            font-weight: 700;
            line-height: 28px;
        }

        .competition-card {
            background: #13161c;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.24);
            color: #fff;
            display: flex;
            flex-direction: column;
            height: 100%;
            overflow: hidden;
        }

        .competition-card__media {
            height: 156px;
            overflow: hidden;
            position: relative;
        }

        .competition-card__media::after {
            background: linear-gradient(180deg, rgba(241, 0, 57, 0.18) 0%, rgba(0, 0, 0, 0.32) 100%);
            content: "";
            inset: 0;
            position: absolute;
        }

        .competition-card__media img {
            height: 100%;
            object-fit: cover;
            width: 100%;
        }

        .competition-card__badge {
            align-items: center;
            background: rgba(65, 70, 81, 0.32);
            backdrop-filter: blur(6px);
            border-radius: 8px;
            display: inline-flex;
            gap: 4px;
            padding: 4px 8px;
            position: absolute;
            right: 8px;
            top: 8px;
            z-index: 2;
        }

        .competition-card__badge span,
        .competition-card__badge i {
            color: #fff;
            font-size: 11px;
            line-height: 18px;
        }

        .competition-card__body {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            gap: 10px;
            padding: 10px 12px 12px;
        }

        .competition-card__title-row,
        .competition-card__meta,
        .competition-card__info-row {
            align-items: center;
            display: flex;
            justify-content: space-between;
            gap: 12px;
        }

        .competition-card__title {
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            line-height: 24px;
            margin: 0;
        }

        .competition-card__title a,
        .competition-card__date,
        .competition-card__game span,
        .competition-card__capacity span {
            color: inherit;
        }

        .competition-card__title-row .toggleFollowEvent {
            align-items: center;
            background: transparent;
            border: 0;
            color: #f10039;
            display: inline-flex;
            height: 28px;
            justify-content: center;
            width: 28px;
        }

        .competition-card__meta,
        .competition-card__info-row,
        .competition-card__game,
        .competition-card__capacity,
        .competition-card__price {
            color: #c8cfdb;
            font-size: 12px;
            line-height: 19px;
        }

        .competition-card__game,
        .competition-card__capacity {
            align-items: center;
            display: inline-flex;
            gap: 6px;
        }

        .competition-card__price {
            align-items: center;
            color: #f10039;
            display: inline-flex;
            font-size: 18px;
            font-weight: 700;
            gap: 6px;
            line-height: 24px;
        }

        .competition-card__price .currency {
            color: #c8cfdb;
            font-size: 11px;
            writing-mode: vertical-rl;
            transform: rotate(180deg);
        }

        .competition-card__price .free {
            color: #fff;
            font-size: 14px;
            font-weight: 500;
        }

        .competition-card__footer {
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            margin-top: auto;
            padding-top: 10px;
        }

        .competition-card__btn,
        .competition-card__status {
            align-items: center;
            border-radius: 8px;
            display: flex;
            font-size: 12px;
            font-weight: 600;
            height: 32px;
            justify-content: center;
            line-height: 18px;
            width: 100%;
        }

        .competition-card__btn {
            background: linear-gradient(180deg, #f10039 0%, #8b0021 100%);
            box-shadow: 0 4px 12px rgba(116, 116, 116, 0.24);
            color: #fff;
        }

        .competition-card__status {
            color: #fff;
            gap: 6px;
        }

        .competition-card__status.status--cancelled {
            color: #ff8a8a;
        }

        .competition-card__status.status--ended {
            color: #ffd1dc;
        }

        body.light-mode .similar-competitions-tournoment__header span {
            color: #181d27;
        }

        body.light-mode .competition-card {
            background: #fafafa;
            border-color: #d5d7da;
            box-shadow: 0 18px 34px rgba(16, 24, 40, 0.08);
            color: #181d27;
        }

        body.light-mode .competition-card__badge {
            background: rgba(65, 70, 81, 0.14);
            border: 1px solid rgba(65, 70, 81, 0.14);
        }

        body.light-mode .competition-card__title,
        body.light-mode .competition-card__title a {
            color: #181d27;
        }

        body.light-mode .competition-card__title-row .toggleFollowEvent {
            color: #d60032;
        }

        body.light-mode .competition-card__meta,
        body.light-mode .competition-card__info-row,
        body.light-mode .competition-card__game,
        body.light-mode .competition-card__capacity,
        body.light-mode .competition-card__date,
        body.light-mode .competition-card__price .currency {
            color: #414651;
        }

        body.light-mode .competition-card__price {
            color: #d60032;
        }

        body.light-mode .competition-card__price .free {
            color: #181d27;
        }

        body.light-mode .competition-card__footer {
            border-top-color: #e9eaeb;
        }

        body.light-mode .competition-card__status {
            color: #181d27;
        }

        body.light-mode .competition-card__status.status--cancelled {
            color: #b42318;
        }

        body.light-mode .competition-card__status.status--ended {
            color: #6941c6;
        }

        body.light-mode .hero-tournament-section {
            color: #181d27;
        }

        body.light-mode .hero-overlay {
            background:
                linear-gradient(272deg, rgba(255, 255, 255, 0) 73.7%, rgba(255, 255, 255, 0.98) 99.24%),
                linear-gradient(180deg, rgba(255, 255, 255, 0) 80.31%, #ffffff 100%),
                linear-gradient(265deg, rgba(255, 255, 255, 0.98) 4.52%, rgba(255, 255, 255, 0.82) 26.42%, rgba(255, 255, 255, 0.45) 41.52%, rgba(255, 255, 255, 0) 56.88%);
            backdrop-filter: blur(1px);
        }

        body.light-mode .hero-content-wrapper {
            color: #181d27;
        }

        body.light-mode .hero-content-wrapper > .d-flex:first-child a,
        body.light-mode .hero-content-wrapper > .d-flex:first-child i {
            color: #181d27 !important;
        }

        body.light-mode .social-links a {
            align-items: center;
            background: rgba(233, 234, 235, 0.2);
            border-radius: 999px;
            color: #535862 !important;
            display: inline-flex;
            height: 28px;
            justify-content: center;
            opacity: 1 !important;
            width: 28px;
        }

        body.light-mode .hero-content-wrapper .badge {
            background: rgba(148, 151, 156, 0.1) !important;
            border-color: transparent !important;
            color: #00b442 !important;
        }

        body.light-mode .hero-content-wrapper .badge i {
            color: #00b442 !important;
        }

        body.light-mode .hero-content-wrapper .display-5 {
            background: linear-gradient(90deg, rgba(96, 96, 96, 0.9) 0%, #333333 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            color: transparent;
            letter-spacing: -0.96px;
        }

        body.light-mode .hero-content-wrapper .display-5 .toggleFollowEvent {
            background: transparent;
            border-color: transparent;
            color: #535862 !important;
        }

        body.light-mode .hero-content-wrapper .display-5 .toggleFollowEvent i {
            color: inherit !important;
        }

        body.light-mode .creator-avatar a,
        body.light-mode .creator-avatar {
            color: #181d27 !important;
        }

        body.light-mode .creator-avatar img {
            border-color: rgba(168, 85, 247, 0.25) !important;
            box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.08);
        }

        body.light-mode .hero-content-wrapper .bg-dark.bg-opacity-50 {
            background: rgba(255, 255, 255, 0.24) !important;
            border-color: rgba(255, 255, 255, 0.38) !important;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.18);
        }

        body.light-mode .hero-content-wrapper .bg-dark.bg-opacity-50 i,
        body.light-mode .hero-content-wrapper .bg-dark.bg-opacity-50 span {
            color: #414651 !important;
        }

        body.light-mode .hero-content-wrapper .btn-light.btn-lg {
            background: linear-gradient(180deg, #f10039 0%, #8b0021 100%);
            border: 2px solid #b86e9f;
            box-shadow: 0 1px 1px rgba(0, 0, 0, 0.16), 0 0 1px #b7b7b7, 0 4px 12px rgba(116, 116, 116, 0.24);
            color: #fff !important;
        }

        body.light-mode .hero-content-wrapper .btn-light.btn-lg i {
            color: #fff !important;
        }

        body.light-mode .hero-content-wrapper a.fs-7,
        body.light-mode .hero-content-wrapper .fs-7 {
            color: #535862 !important;
        }

        body.light-mode .hero-content-wrapper .avatar-item {
            border-color: #ffffff;
            box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.04);
        }

        body.light-mode .prize-card-glass {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.42);
            box-shadow: 0 12px 28px rgba(16, 24, 40, 0.08);
        }

        body.light-mode .prize-number {
            background: linear-gradient(180deg, #000000 0%, #e5990b 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        body.light-mode .currency-vertical {
            color: #414651;
        }

        body.light-mode .floating-action-bar {
            background: rgba(255, 214, 239, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.42);
            box-shadow: 0 12px 28px rgba(16, 24, 40, 0.08);
        }

        body.light-mode .action-btn {
            color: #181d27;
        }

        body.light-mode .action-btn:hover {
            background: rgba(255, 255, 255, 0.4);
            color: #f10039;
        }

        body.light-mode .grid-stats-bar {
            background: rgba(245, 245, 245, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 20px;
            padding: 8px;
            backdrop-filter: blur(10px);
        }

        body.light-mode .grid-stats-bar .col {
            border-left-color: rgba(83, 88, 98, 0.12);
            padding-bottom: 8px;
            padding-top: 8px;
        }

        body.light-mode .grid-stats-bar [style*="var(--text-primary)"] {
            color: #181d27 !important;
        }

        body.light-mode .grid-stats-bar [style*="var(--mini-match-text)"] {
            color: #535862 !important;
        }

        @media (max-width: 991px) {
            .hero-tournament-section {
                min-height: auto;
                padding: 48px 0;
            }

            .hero-content-wrapper .row {
                row-gap: 24px;
            }

            .floating-action-bar {
                flex-direction: row !important;
                justify-content: center;
                width: 100%;
            }

            .grid-stats-bar,
            .hero-content-wrapper .row.text-center {
                width: 100% !important;
            }

            .prize-card-glass {
                min-height: 180px;
            }

            .competition-card__title {
                font-size: 15px;
            }
        }

        @media (max-width: 575px) {
            .hero-content-wrapper .display-5 {
                font-size: 2rem;
            }
        }
    </style>

@endsection
@section('content')
    <div class="hero-tournament-section" style="background-image: url('{{ $competition->thumbnail('md-thumb') }}');">
        <div class="hero-overlay"></div>
        <div class="container hero-content-wrapper position-relative text-white py-4">
            <div class="d-flex justify-content-between align-items-center mb-5">
                <a href="{{ route('competitions') }}" class="text-white text-decoration-none d-flex align-items-center gap-2 font-weight-bold">
                    <span>{{ $competition->title }}</span>
                    <i class="fas me-1 fa-arrow-left"></i>
                </a>

                <div class="d-flex gap-3 social-links">
                    <a href="https://twitter.com/intent/tweet?url={{ $competition->url() }}" class="text-white opacity-75"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-white opacity-75"><i class="fab fa-discord"></i></a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ $competition->url() }}" class="text-white opacity-75"><i class="fab fa-facebook"></i></a>
                    <a href="https://www.linkedin.com/shareArticle?mini=true&url={{ $competition->url() }}" class="text-white opacity-75"><i class="fab fa-linkedin"></i></a>
                </div>
            </div>

            <div class="row align-items-center my-4">
                <div class="col-lg-9 col-md-9 text-start">
                    <div class="d-flex align-items-center justify-content-start gap-3 mb-2">
                        <span class="badge bg-opacity-20 text-success border border-success rounded-pill px-3 py-1 fs-7">
                            <i class="fas fa-wifi me-1"></i> {{ $competition->is_online ? 'آنلاین' : 'حضوری' }}
                        </span>
                    </div>

                    <div class="d-flex flex-column justify-content-start gap-3 mb-3">
                        <h1 class="display-5 font-weight-bold mb-0 me-2">{{ $competition->title }}
                            <button class="btn btn-outline-light btn-sm rounded-pill toggleFollowEvent {{ has_like($competition, 'active') ? 'active' : '' }}"
                                    data-type="{{ $competition->getMorphClass() }}"
                                    data-id="{{ $competition->id }}">
                                <i class="{{ has_like($competition, 'active') ? 'fas fa-heart text-danger' : 'far fa-heart' }}"></i>
                                <span>{{ has_like($competition, 'active') ? 'دنبال شده' : 'دنبال کردن' }}</span>
                            </button>
                        </h1>
                        <div class="creator-avatar position-relative">
                            <a href="{{ $creator->url() }}">
                                <img src="{{ $creator->avatar() }}" alt="{{ $creator->displayName() }}" class="rounded-circle border border-2 border-primary" width="48" height="48" onerror="this.src='/assets/img/default.jpg'">
                                {{$creator->displayName()}}
                            </a>
                        </div>
                    </div>

                    <div class="d-inline-flex align-items-center gap-2 bg-dark bg-opacity-50 border border-secondary rounded-pill px-3 py-1 mb-4">
                        <i class="far fa-calendar-alt text-muted"></i>
                        <span class="fs-7 text-light">
                            {{ verta($competition->start_at)->format('d F') }} - {{ verta($competition->registration_deadline)->format('d F') }}
                        </span>
                    </div>

                    <div class="d-flex align-items-center justify-content-start gap-4 mb-4 flex-wrap">
                        @if(!$competition->registrationDeadlinePassed() && $competition->status == 1 && $competition->remainingCapacity() > 0)
                            <a href="{{ $competition->url() }}" class="btn btn-light btn-lg rounded-pill px-4 font-weight-bold text-dark d-flex align-items-center gap-2 shadow">
                                <i class="fas fa-flag-checkered"></i> ثبت نام
                            </a>
                        @else
                            <button class="btn btn-secondary btn-lg rounded-pill px-4" disabled>پایان ثبت‌نام</button>
                        @endif
                        <a href="{{ route('rules') }}" class="text-white text-decoration-none opacity-75 hover-opacity-100 fs-7">قوانین؟</a>
                    </div>

                    <div class="d-flex align-items-center justify-content-start gap-2">
                        <span style="color:var(--mini-match-text)" class="fs-7 me-2">+{{ $competition->participants->count() }}</span>
                        <div class="avatar-stack d-flex align-items-center">
                            @forelse($competition->participants->take(5) as $participant)
                                <img class="avatar-item" src="{{ $participant->user->avatar() }}" alt="{{ $participant->user->name }}" onerror="this.src='/assets/img/default.jpg'">
                            @empty
                                <img class="avatar-item" src="/assets/img/default.jpg" alt="User">
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-3 my-4 my-lg-0 me-auto" style="display: flex;gap: 12px">
                    <div class="prize-card-glass p-4 rounded-4 position-relative d-flex flex-column align-items-center justify-content-center text-center">
                        <div class="prize-badge-icon mb-2">
                            <img src="{{ asset('assets/img/t-cup.svg') }}" alt="Prize Badge" width="80" onerror="this.src='https://cdni.iconscout.com/illustration/premium/thumb/golden-trophy-5691167-4741315.png'">
                        </div>
                        @if(($prize = $competition->allPrizes()) > 0)
                            <div class="prize-amount-wrapper d-flex align-items-baseline gap-2">
                                <span class="currency-vertical text-uppercase">تومان</span>
                                <span class="prize-number font-weight-bold">{{ $prize }}</span>
                            </div>
                        @else
                            <div class="prize-number">0</div>
                        @endif
                    </div>
                    <div class="col-auto d-none d-lg-flex flex-column gap-3 floating-action-bar p-2 rounded-pill">
                        <a href="https://t.me/share/url?url={{ $competition->url() }}" title="اشتراک‌گذاری" class="action-btn"><i class="far fa-paper-plane"></i></a>
                        <a href="javascript:void(0)" class="action-btn share-button" data-url="{{ $competition->url() }}"><i class="fas fa-share-alt"></i></a>
                        <a href="javascript:void(0)" class="action-btn popup-button" data-show="#embed"><i class="fas fa-code"></i></a>
                        <a href="{{ route('dashboard.tickets.create', ['type' => 'report', 'competition_id' => "AT{$competition->id}"]) }}" title="گزارش" class="action-btn text-danger"><i class="fas fa-exclamation-triangle"></i></a>
                    </div>
                </div>
            </div>

            <div class="row text-center mt-5 pt-3 grid-stats-bar" style="width: 70%">
                <div class="col">
                    <span style="color:var(--text-primary)" class="d-block font-weight-bold fs-5">{{ $competition->filledCapacity() }} از {{ $competition->capacity }}</span>
                    <span style="color:var(--mini-match-text)" class="fs-7"><i class="fas fa-users me-1"></i> شرکت کننده</span>
                </div>
                <div class="col">
                    <span style="color:var(--text-primary)" class="d-block font-weight-bold fs-5">{{ $game->name('fa') ?? 'FC 26' }}</span>
                    <span style="color:var(--mini-match-text)" class="fs-7"><i class="fas fa-gamepad me-1"></i> بازی</span>
                </div>
                <div class="col">
                    <span style="color:var(--text-primary)" class="d-block font-weight-bold fs-5">{{ $competition->type()->get('name') }}</span>
                    <span style="color:var(--mini-match-text)" class="fs-7"><i class="fas fa-sitemap me-1"></i> دسته‌بندی</span>
                </div>
                <div class="col">
                    <span style="color:var(--text-primary)" class="d-block font-weight-bold fs-5">
                        {{ \Carbon\Carbon::parse($competition->start_at)->diffForHumans() }}
                    </span>
                    <span style="color:var(--mini-match-text)" class="fs-7"><i class="fas fa-stopwatch me-1"></i> زمان شروع</span>
                </div>
                <div class="col">
                    <span style="color:var(--text-primary)" class="d-block font-weight-bold fs-5">
                        {{ $competition->entry_price > 0 ? number_format($competition->entry_price) : 'رایگان' }}
                    </span>
                    <span style="color:var(--mini-match-text)" class="fs-7"><i class="fas fa-ticket-alt me-1"></i> ورودی</span>
                </div>
                <div class="col">
                    <span style="color:var(--text-primary)" class="d-block font-weight-bold fs-5">{{ $competition->level() }}</span>
                    <span style="color:var(--mini-match-text)" class="fs-7"><i class="fas fa-trophy me-1"></i> سطح تورنومنت</span>
                </div>
            </div>
        </div>
    </div>
    <div class="container">
        @include('frontend.layouts.tournament')
        <div class="similar-competitions-tournoment">
            <div class="similar-competitions-tournoment__header">
        <span>
            <i class="icon-reload"></i>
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
                        <div class="competition-card">
                            <div class="competition-card__media">
                                <a href="{{$suggested->url()}}">
                                    <img src="{{$suggested->thumbnail('sm-thumb')}}" alt="{{$suggested->title}}">
                                </a>
                                <div class="competition-card__badge">
                                    @if($suggested->is_online)
                                        <span>آنلاین</span>
                                        <i class="icon-wifi"></i>
                                    @else
                                        <span>{{ $suggested->province() ? $suggested->province()->name : ($suggested->city() ? $suggested->city()->name : '') }}</span>
                                        <i class="icon-map-mark"></i>
                                    @endif
                                </div>
                            </div>

                            <div class="competition-card__body">
                                <div class="competition-card__title-row">
                                    <h3 class="competition-card__title">
                                        <a href="{{$suggested->url()}}">{{$suggested->title}}</a>
                                    </h3>
                                    <button class="toggleFollowEvent {{ has_like($suggested,'active') ? 'is-liked' : '' }}"
                                            data-type="{{$suggested->getMorphClass()}}"
                                            data-id="{{$suggested->id}}"
                                            aria-label="favorite">
                                        <i class="icon-heart"></i>
                                    </button>
                                </div>

                                <div class="competition-card__meta">
                                    <div class="competition-card__game">
                                        <span>{{$suggested->game()->name()}}</span>
                                        <i class="icon-gamepad"></i>
                                    </div>
                                    <div class="competition-card__capacity">
                                        <i class="icon-users"></i>
                                        <span>{{ $suggested->capacity }}/{{ $suggested->remainingCapacity() }}</span>
                                    </div>
                                </div>

                                <div class="competition-card__info-row">
                                    <div class="competition-card__price">
                                        @if(($price = $suggested->entry_price) == 0)
                                            <span class="free">رایگان</span>
                                        @else
                                            <span class="amount">{{ number_format($price) }}</span>
                                            <span class="currency">تومان</span>
                                        @endif
                                    </div>
                                    <div class="competition-card__date">
                                        {{ verta($suggested->start_at)->format('Y/n/j') }}
                                    </div>
                                </div>

                                <div class="competition-card__footer">
                                    @if($suggested->status == 0)
                                    <div class="competition-card__status status--cancelled">
                                        <span>لغو شده</span>
                                        <i class="icon-close-circle"></i>
                                    </div>
                                    @elseif($suggested->status == 1 && $suggested->registrationDeadlinePassed())
                                        <div class="competition-card__status status--ended">
                                            <span>مسابقه پایان یافته است</span>
                                            <i class="icon-close-circle"></i>
                                        </div>
                                    @else
                                        <a href="{{$suggested->url()}}" class="competition-card__btn">
                                            شرکت در مسابقه
                                        </a>
                                    @endif
                                </div>

                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>    </div>

@endsection
