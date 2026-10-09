@extends('frontend.layouts.master')
@section('title', $game->name())

@section('head')
@include('frontend.partials.search-cards-style')
@endsection

@section('content')
@php
    $heroImage = getImage($game->gamePictures, 0) ?: asset('assets/img/bg/search-hero-bg.png');
@endphp

<div class="search-page search-page--game">
    <div class="search-hero__bg" style="background-image: url('{{ $heroImage }}')"></div>
    <div class="search-hero__gradient"></div>
    <div class="search-red-glow-wrap" aria-hidden="true">
        <img src="{{ asset('assets/img/bp-title-glow.svg') }}" alt="" class="search-red-glow-img">
    </div>
    <div class="search-green-glow" aria-hidden="true"></div>

    {{-- ── Breadcrumb (desktop only, Figma node 2438:153544) ── --}}
    <div class="container game-breadcrumb-wrap d-none d-md-block">
        <nav class="mods-breadcrumb game-breadcrumb" aria-label="breadcrumb">
            <a href="{{ route('home') }}" class="mods-breadcrumb__crumb mods-breadcrumb__crumb--home" title="{{ config('app.name') }}"><i class="mods-breadcrumb__ico mods-breadcrumb__ico--home"></i></a>
            <i class="mods-breadcrumb__ico mods-breadcrumb__ico--chevron"></i>
            <span class="mods-breadcrumb__crumb">بازی‌ها</span>
            <i class="mods-breadcrumb__ico mods-breadcrumb__ico--chevron"></i>
            <span class="mods-breadcrumb__crumb mods-breadcrumb__crumb--current">{{ $game->name('en') }}</span>
        </nav>
    </div>

    {{-- ── Hero ── --}}
    <section class="search-hero">
        <div class="search-hero__content">
            <h1 class="search-hero__title">{{ $game->name('en') }}</h1>

            <div class="search-hero__form">
                {{-- Mobile design (Figma node 2423:152388) carries a search bar above the switch --}}
                <form class="w-100 header-search-form d-md-none" action="{{ route('search.index') }}" method="GET">
                    <div class="search-hero__bar">
                        <input type="text" name="s" value="{{ $game->name('en') }}" placeholder="جستجوی مسابقه، بازیکن و ...">
                        <i class="icon-search1"></i>
                    </div>
                </form>

                <div class="search-filter-tabs" id="search-filter-tabs">
                    <button class="tab active" data-filter="all">همه</button>
                    <button class="tab" data-filter="tournaments">مسابقات</button>
                    <button class="tab" data-filter="users">کاربران</button>
                    <button class="tab" data-filter="news">اخبار و مقالات</button>
                </div>
            </div>
        </div>

        @if(count($competitions) == 0 && count($players) == 0 && count($posts) == 0)
            <div class="search-empty">
                <i class="icon-search1"></i>
                <p>چیزی برای نمایش وجود ندارد.</p>
            </div>
        @endif
    </section>

    {{-- ── Sections ── --}}
    <div class="search-results container">

        {{-- Tournaments --}}
        @if(count($competitions) > 0)
        <div class="search-section" id="section-tournaments">
            <div class="search-section__header">
                <span class="search-section__title">مسابقات</span>
                <a href="{{ route('competitions', ['game_id' => $game->id]) }}" class="search-section__see-all">مشاهده بیشتر</a>
            </div>
            <div class="swiper search-swiper search-swiper--tournaments">
                <div class="swiper-wrapper">
                    @foreach($competitions as $competition)
                        <div class="swiper-slide search-swiper__slide">
                            @include('frontend.partials.search-competition-card', ['competition' => $competition])
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        {{-- Rankings --}}
        @if(count($players) > 0)
        <div class="search-section" id="section-users">
            <div class="search-section__header">
                <span class="search-section__title">رنکینگ ها</span>
                <a href="{{ route('games.single.players', $game->slug) }}" class="search-section__see-all">مشاهده بیشتر</a>
            </div>
            <div class="swiper search-swiper search-swiper--users">
                <div class="swiper-wrapper">
                    @foreach($players as $player)
                        <div class="swiper-slide search-swiper__slide">
                            @include('frontend.partials.search-user-card', ['player' => $player, 'rankLabel' => 'رتبه ' . $loop->iteration])
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        {{-- Ad Banner --}}
        @php $adBanner = getBanner('games.second'); @endphp
        <div class="search-section search-section--ad">
            @if(!empty(trim(strip_tags($adBanner))))
                {!! $adBanner !!}
            @else
                <div class="search-ad-placeholder">
                    <img class="search-ad-placeholder__icon" src="{{ asset('assets/img/icons/ad-placeholder.svg') }}" alt="" width="40" height="40">
                    <span class="search-ad-placeholder__label">تبلیغات</span>
                </div>
            @endif
        </div>

        {{-- Articles --}}
        @if(count($posts) > 0)
        <div class="search-section" id="section-news">
            <div class="search-section__header">
                <span class="search-section__title">اخبار و مقالات</span>
                <a href="{{ route('blog', ['game_id' => $game->id]) }}" class="search-section__see-all">مشاهده بیشتر</a>
            </div>
            <div class="swiper search-swiper search-swiper--news">
                <div class="swiper-wrapper">
                    @foreach($posts as $post)
                        <div class="swiper-slide search-swiper__slide search-swiper__slide--news">
                            @include('frontend.home.partials._bp_custom_card', ['post' => $post])
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

    </div>
</div>{{-- /.search-page --}}
@endsection

@section('script')
<script>
(function () {
    function initSwipers() {
        // Desktop (>= 992px) is a plain CSS grid — see search.scss.
        if (window.innerWidth >= 992) return;

        ['search-swiper--tournaments', 'search-swiper--users', 'search-swiper--news'].forEach(function (cls) {
            var el = document.querySelector('.' + cls);
            if (!el) return;
            new Swiper(el, {
                slidesPerView: 'auto',
                spaceBetween: 16,
                grabCursor: true,
                freeMode: true,
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSwipers);
    } else {
        initSwipers();
    }
})();
</script>
<script>
$(function () {
    $('.search-page').on('click', '.su-card__follow-btn', function (event) {
        event.preventDefault();
        event.stopPropagation();

        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        $btn.prop('disabled', true).addClass('is-loading');

        $.ajax({
            url: '{{ route('api.toggleFollow') }}',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                type: 'User',
                id: $btn.data('user-id'),
            },
            success: function (response) {
                showDashToast(response.ok ? 'success' : 'error', response.msg);
                if (!response.ok) return;

                var following = response.status === 'followed';
                $btn.data('following', following ? 1 : 0)
                    .attr('data-following', following ? '1' : '0')
                    .toggleClass('is-following', following)
                    .text(following ? 'دنبال می‌کنید' : 'دنبال کردن');
            },
            error: function (xhr) {
                showError(xhr.status);
            },
            complete: function () {
                $btn.prop('disabled', false).removeClass('is-loading');
            }
        });
    });

    var sections = {
        all: '#section-tournaments, #section-users, #section-news',
        tournaments: '#section-tournaments',
        users: '#section-users',
        news: '#section-news'
    };
    var $tabs = $('#search-filter-tabs .tab');
    $tabs.on('click', function () {
        var filter = $(this).data('filter');
        $tabs.removeClass('active');
        $(this).addClass('active');

        $(sections.all).hide();
        $(sections[filter]).show();
    });
});
</script>
@endsection
