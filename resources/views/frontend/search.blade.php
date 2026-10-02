@extends('frontend.layouts.master')
@section('title', 'جستجوی ' . $slug)

@section('head')
<style>
    :root {
        --bp-card-bg: rgba(255,255,255,0.02);
        --bp-card-border: rgba(255,255,255,0.08);
        --bp-text-primary: #FFFFFF;
        --bp-text-secondary: rgba(206,207,210,1);
        --bp-text-muted: #535862;
        --bp-shadow: none;
    }
    body.light-mode {
        --bp-card-bg: #FFFFFF;
        --bp-card-border: rgba(0,0,0,0.08);
        --bp-text-primary: #181d27;
        --bp-text-secondary: rgba(65,70,81,1);
        --bp-text-muted: #535862;
        --bp-shadow: 0 10px 30px rgba(0,0,0,0.04);
    }

    /* ── Search page: equal-height cards ── */
    .search-swiper .swiper-wrapper { align-items: stretch; }
    .sc-competition-card { display: flex; flex-direction: column; text-decoration: none; color: inherit; height: 100%; }
    .sc-competition-card .competition-card__body { flex: 1; display: flex; flex-direction: column; }
    .sc-competition-card .competition-card__footer { margin-top: auto; }
    .sc-user-card { height: 100%; display: flex; flex-direction: column; }

    /* ── Competition card: linked ── */
    .sc-competition-card:hover { text-decoration: none; }

    /* ── Competition status (search only) — matches Figma node 2413:111878 ── */
    /* Base: 12px/450/18px, gap 4px, pr-12px pl-8px, rounded-8px, full-width, h-32px */
    .sc-st {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px !important;
        padding: 0 12px 0 8px !important;
        border-radius: 8px !important;
        height: 32px !important;
        width: 100% !important;
        font-size: 12px !important;
        font-weight: 450 !important;
        line-height: 18px !important;
        overflow: hidden !important;
    }
    .sc-st svg { flex-shrink: 0; }
    .sc-st--ended, .sc-st--cancelled { color: #f2f4f7 !important; }
    .sc-st--inprogress { color: #f59e0b !important; }
    .sc-st--break { color: #94a3b8 !important; }
    .sc-st--joined { color: #22c55e !important; }
    .sc-st--rank { color: #f5c518 !important; }
    body.light-mode .sc-st--ended,
    body.light-mode .sc-st--cancelled { color: #414651 !important; }
    body.light-mode .sc-st--inprogress { color: #93370d !important; }
    body.light-mode .sc-st--break { color: #475467 !important; }
    body.light-mode .sc-st--joined { color: #15803d !important; }
    body.light-mode .sc-st--rank { color: #854d0e !important; }
    .sc-st--open {
        background: linear-gradient(180deg, #f10039 0%, #8b0021 100%) !important;
        color: #fff !important;
        box-shadow: 0 4px 12px rgba(116,116,116,0.24) !important;
    }

    /* ── User card: linked ── */
    .sc-user-card { text-decoration: none; color: inherit; display: block; }
    .sc-user-card:hover { text-decoration: none; }
    .bp-custom-card {
        background-color: var(--bp-card-bg);
        border: 1px solid var(--bp-card-border);
        border-radius: 18px;
        overflow: hidden;
        box-shadow: var(--bp-shadow);
        display: flex;
        flex-direction: column;
        height: 100%;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        cursor: pointer;
        text-decoration: none;
    }
    .bp-custom-card:hover { transform: translateY(-4px); }
    .bp-card-img-wrapper { position: relative; width: 100%; overflow: hidden; height: 195px; }
    .bp-card-img-wrapper img { width: 100%; height: 100%; object-fit: cover; }
    .bp-card-content { padding: 16px; display: flex; flex-direction: column; flex-grow: 1; }
    .bp-card-label-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; direction: rtl; }
    .bp-card-tag { font-size: 12px; font-weight: 450; color: #94979c; border-radius: 4px; background: rgba(255,255,255,0.07); display: inline-flex; padding: 0 6px; align-items: center; line-height: 18px; white-space: nowrap; }
    body.light-mode .bp-card-tag { background: rgba(0,0,0,0.05); color: #535862; }
    .bp-card-readtime { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 325; line-height: 19px; color: var(--bp-text-secondary); white-space: nowrap; }
    .bp-card-readtime img { display: block; flex-shrink: 0; filter: brightness(0) invert(1) opacity(0.45); }
    body.light-mode .bp-card-readtime img { filter: none; }
    body.light-mode .bp-card-readtime { color: #414651; }
    .bp-card-title { font-size: 15px; font-weight: 600; line-height: 1.6; margin-bottom: 10px; color: var(--bp-text-primary); text-align: right; }
    body.light-mode .bp-card-title { color: #181d27; }
    .bp-card-desc { font-size: 12px; font-weight: 325; color: #94979c; line-height: 19px; margin-bottom: 0; text-align: right; }
    body.light-mode .bp-card-desc { color: #535862; }
    .bp-card-footer { display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 12px; width: 100%; direction: rtl; }
    .bp-card-stats { display: flex; align-items: center; gap: 8px; }
    .bp-card-stat { display: flex; gap: 4px; font-size: 12px; font-weight: 325; line-height: 19px; color: var(--bp-text-secondary); }
    .bp-card-stat img { display: block; flex-shrink: 0; filter: brightness(0) invert(1) opacity(0.45); }
    body.light-mode .bp-card-stat img { filter: none; }
    body.light-mode .bp-card-stat { color: #414651; }
    .bp-card-time { font-size: 12px; font-weight: 325; line-height: 19px; color: var(--bp-text-secondary); white-space: nowrap; }
    body.light-mode .bp-card-time { color: #414651; }
    .search-filter-tabs .tab.active,
    .search-filter-tabs .tab:hover {
        background: #f0f0f1;
        color: #000;
    }

</style>
@endsection

@section('content')

<div class="search-page">
    <div class="search-hero__bg"></div>
    <div class="search-hero__gradient"></div>
    <div class="search-red-glow-wrap" aria-hidden="true">
        <img src="{{ asset('assets/img/bp-title-glow.svg') }}" alt="" class="search-red-glow-img">
    </div>
    <div class="search-green-glow" aria-hidden="true"></div>

    {{-- ── Hero ── --}}
    <section class="search-hero">
        <div class="search-hero__content">
            <h1 class="search-hero__title">جستجوی &laquo;{{ $slug }}&raquo;</h1>

            <div class="search-hero__form">
                <form class="w-100 header-search-form">
                    <div class="search-hero__bar">
                        <input type="text" name="s" value="{{ $slug }}" placeholder="جستجوی مسابقه، بازیکن و ...">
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

    {{-- ── Results ── --}}
    @if(count($competitions) > 0 || count($players) > 0 || count($posts) > 0)
    <div class="search-results container">

    {{-- Tournaments --}}
    @if(count($competitions) > 0)
    <div class="search-section" id="section-tournaments">
        <div class="search-section__header">
            <span class="search-section__title">مسابقات</span>
            <a href="{{ route('competitions', ['s' => $slug]) }}" class="search-section__see-all">مشاهده بیشتر</a>
        </div>
        <div class="swiper search-swiper search-swiper--tournaments">
            <div class="swiper-wrapper">
                @foreach($competitions as $competition)
                    @php
                        $userParticipant = null;
                        $userJoined = false;
                        if (auth()->check()) {
                            $userParticipant = $competition->participants()
                                ->firstWhere([
                                    'participant_type' => auth()->user()->getMorphClass(),
                                    'participant_id'   => auth()->id(),
                                ]);
                            $userJoined = !is_null($userParticipant);
                        }
                        $compStatus = (int) $competition->status;
                    @endphp
                    <div class="swiper-slide search-swiper__slide">
                        <a href="{{ $competition->url() }}" class="competition-card sc-competition-card">
                            <div class="competition-card__media">
                                <img src="{{ $competition->thumbnail('sm-thumb') }}" alt="{{ $competition->title }}">
                                <div class="competition-card__badge">
                                    @if($competition->is_online)
                                        <span>آنلاین</span><i class="icon-wifi"></i>
                                    @else
                                        <span>{{ optional($competition->province())->name ?? optional($competition->city())->name ?? '' }}</span>
                                        <i class="icon-map-mark"></i>
                                    @endif
                                </div>
                            </div>
                            <div class="competition-card__body">
                                <div class="competition-card__title-row">
                                    <h3 class="competition-card__title">{{ $competition->title }}</h3>
                                    <span class="toggleFollowEvent {{ has_like($competition,'active') ? 'is-liked' : '' }}"
                                          data-type="{{ $competition->getMorphClass() }}"
                                          data-id="{{ $competition->id }}"
                                          onclick="event.preventDefault()">
                                        <i class="{{ has_like($competition,'active') ? 'icon-heart' : 'icon-heart1' }}"></i>
                                    </span>
                                </div>
                                <div class="competition-card__meta">
                                    <div class="competition-card__game">
                                        <svg class="card-meta-icon" width="14" height="14" viewBox="0 0 13.7307 13.7287" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M4.8591 7.06424V9.44771" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.07547 8.25572H3.64363" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.00748 7.13667H8.93938" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M10.1613 9.41143H10.0932" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path fill-rule="evenodd" clip-rule="evenodd" d="M13.2307 8.28614C13.2307 4.57951 11.6396 3.34355 6.86567 3.34355C2.0911 3.34355 0.5 4.57951 0.5 8.28614C0.5 11.9934 2.0911 13.2287 6.86567 13.2287C11.6396 13.2287 13.2307 11.9934 13.2307 8.28614Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        <span>{{ $competition->game()->name() }}</span>
                                    </div>
                                    <div class="competition-card__capacity">
                                        <span style="direction:ltr">{{ $competition->remainingCapacity() }} / {{ $competition->capacity }}</span>
                                        <svg class="card-meta-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 4.77334C11.96 4.76667 11.9133 4.76667 11.8733 4.77334C10.9533 4.74 10.22 3.98667 10.22 3.05333C10.22 2.1 10.9867 1.33333 11.94 1.33333C12.8933 1.33333 13.66 2.10667 13.66 3.05333C13.6533 3.98667 12.92 4.74 12 4.77334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M11.3133 9.62667C12.2267 9.78001 13.2333 9.62001 13.94 9.14667C14.88 8.52001 14.88 7.49334 13.94 6.86667C13.2267 6.39334 12.2067 6.23334 11.2933 6.39334" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.98 4.77334C4.02 4.76667 4.06667 4.76667 4.10667 4.77334C5.02667 4.74 5.76 3.98667 5.76 3.05333C5.76 2.1 4.99333 1.33333 4.04 1.33333C3.08667 1.33333 2.32 2.10667 2.32 3.05333C2.32667 3.98667 3.06 4.74 3.98 4.77334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M4.66667 9.62667C3.75333 9.78001 2.74667 9.62001 2.04 9.14667C1.1 8.52001 1.1 7.49334 2.04 6.86667C2.75334 6.39334 3.77333 6.23334 4.68667 6.39334" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 9.75334C7.96 9.74667 7.91333 9.74667 7.87333 9.75334C6.95333 9.72 6.22 8.96667 6.22 8.03334C6.22 7.08 6.98667 6.31333 7.94 6.31333C8.89333 6.31333 9.66 7.08667 9.66 8.03334C9.65333 8.96667 8.92 9.72667 8 9.75334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.06 11.8533C5.12 12.48 5.12 13.5067 6.06 14.1333C7.12667 14.8467 8.87333 14.8467 9.94 14.1333C10.88 13.5067 10.88 12.48 9.94 11.8533C8.88 11.1467 7.12667 11.1467 6.06 11.8533Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </div>
                                </div>
                                <div class="competition-card__info-row">
                                    <div class="competition-card__price">
                                        @if(($price = $competition->entry_price) == 0)
                                            <span class="free">رایگان</span>
                                        @else
                                            <span class="amount">{{ number_format($price) }}</span>
                                            <span class="currency">تومان</span>
                                        @endif
                                    </div>
                                    <div class="competition-card__date">{{ verta($competition->start_at)->format('Y/n/j') }}</div>
                                </div>
                                <div class="competition-card__footer">
                                    @php
                                        // SVG icons (vuesax/linear style, matches Figma node 2413:111878)
                                        $svgClose = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 14.667C11.667 14.667 14.667 11.667 14.667 8S11.667 1.333 8 1.333 1.333 4.333 1.333 8 4.333 14.667 8 14.667z" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.113 9.887L9.887 6.113M9.887 9.887L6.113 6.113" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                                        $svgTick  = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 14.667C11.667 14.667 14.667 11.667 14.667 8S11.667 1.333 8 1.333 1.333 4.333 1.333 8 4.333 14.667 8 14.667z" stroke="#22c55e" stroke-linecap="round" stroke-linejoin="round"/><path d="M5.167 8l1.833 1.833L10.833 6.167" stroke="#22c55e" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                                        $svgPlay  = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 14.667C11.667 14.667 14.667 11.667 14.667 8S11.667 1.333 8 1.333 1.333 4.333 1.333 8 4.333 14.667 8 14.667z" stroke="#f59e0b" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.333 5.447v5.107c0 .44.493.7.853.447l3.76-2.553a.534.534 0 0 0 0-.9L7.187 5a.534.534 0 0 0-.854.447z" stroke="#f59e0b" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                                        $svgClock = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M14.667 8A6.667 6.667 0 1 1 1.333 8a6.667 6.667 0 0 1 13.334 0z" stroke="#94a3b8" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 5.333V8l1.667 1.667" stroke="#94a3b8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                                        $svgTrophy= '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 10.667c-2.2 0-4-1.8-4-4V3.333h8v3.334c0 2.2-1.8 4-4 4z" stroke="#f5c518" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 4.667H2.667A1.333 1.333 0 0 0 1.333 6v.667A2.667 2.667 0 0 0 4 9.333M12 4.667h1.333A1.333 1.333 0 0 1 14.667 6v.667A2.667 2.667 0 0 1 12 9.333M8 10.667v2M5.333 13.333h5.334" stroke="#f5c518" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                                        $svgArrow = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9.62 3.953L13.667 8l-4.047 4.047M2.333 8h11.227" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                                    @endphp
                                    @if($compStatus === 5)
                                        <div class="competition-card__status sc-st sc-st--cancelled">
                                            {!! $svgClose !!}
                                            <span>لغو شده</span>
                                        </div>
                                    @elseif($compStatus === 4)
                                        @if($userJoined && $userParticipant && $userParticipant->placement)
                                            <div class="competition-card__status sc-st sc-st--rank">
                                                {!! $svgTrophy !!}<span>رتبه شما: {{ $userParticipant->placement }}</span>
                                            </div>
                                        @else
                                            <div class="competition-card__status sc-st sc-st--ended">
                                                {!! $svgClose !!}  <span>مسابقه پایان یافته است</span>
                                            </div>
                                        @endif
                                    @elseif($compStatus === 3)
                                        <div class="competition-card__status sc-st sc-st--inprogress">
                                            {!! $svgPlay !!}  <span>در حال برگزاری</span>
                                        </div>
                                    @elseif($compStatus === 2)
                                        <div class="competition-card__status sc-st sc-st--break">
                                            {!! $svgClock !!}  <span>زنگ تفریح</span>
                                        </div>
                                    @elseif($compStatus === 1)
                                        @if($competition->registrationDeadlinePassed())
                                            <div class="competition-card__status sc-st sc-st--ended">
                                                {!! $svgClose !!}   <span>مهلت ثبت‌نام تمام شده</span>
                                            </div>
                                        @elseif($userJoined)
                                            <div class="competition-card__status sc-st sc-st--joined">
                                                {!! $svgTick !!}<span>شرکت کرده‌اید</span>
                                            </div>
                                        @else
                                            <div class="competition-card__status sc-st sc-st--open">
                                                {!! $svgArrow !!}<span>شرکت در مسابقه</span>



                                            </div>
                                        @endif
                                    @else
                                        <div class="competition-card__status sc-st">
                                            <span>{{ \App\Enums\CompetitionStatus::getStatusName($compStatus) }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- Users --}}
    @if(count($players) > 0)
    <div class="search-section" id="section-users">
        <div class="search-section__header">
            <span class="search-section__title">کاربران</span>
            <a href="{{ route('rankings', ['s' => $slug]) }}" class="search-section__see-all">مشاهده بیشتر</a>
        </div>
        <div class="swiper search-swiper search-swiper--users">
            <div class="swiper-wrapper">
                @foreach($players as $player)
                    @php
                        $primaryGame = ($skills = $player->gameSkills(1))->isNotEmpty()
                            ? $skills->first()->name('en')
                            : null;
                        $isFollowing = auth()->check()
                            && !is_null($player->likes()->firstWhere(['user_id' => auth()->id(), 'action' => 'follow']));
                    @endphp
                    <div class="swiper-slide search-swiper__slide">
                        <a href="{{ route('dashboard.user.profile', $player->username) }}" class="sc-user-card su-card">
                            <div class="su-card__avatar">
                                <img src="{{ $player->avatar() ?? '/assets/img/default.jpg' }}"
                                     onerror="this.src='/assets/img/default.jpg'"
                                     alt="{{ $player->name }}"
                                     class="su-card__avatar-img">
                            </div>
                            <div class="su-card__info">
                                <p class="su-card__name">{{ $player->displayName(false) }}</p>
                                <span class="su-card__badge">
                                    {{ $primaryGame ? 'حرفه‌ای در ' . $primaryGame : 'گیمر' }}
                                </span>
                            </div>
                            <div class="su-card__rank-row">
                                <div class="su-card__rank">
                                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4.8 11.733H8c2.667 0 3.733-1.066 3.733-3.733V4.8C11.733 2.133 10.667 1.067 8 1.067H4.8C2.133 1.067 1.067 2.133 1.067 4.8V8c0 2.667 1.066 3.733 3.733 3.733Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M8.267 9.867c.586 0 1.066-.48 1.066-1.067V4c0-.587-.48-1.067-1.066-1.067-.587 0-1.067.48-1.067 1.067v4.8c0 .587.474 1.067 1.067 1.067Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M4.533 9.867c.587 0 1.067-.48 1.067-1.067V6.933c0-.587-.48-1.066-1.067-1.066-.586 0-1.066.48-1.066 1.066V8.8c0 .587.474 1.067 1.066 1.067Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <span>رتبه کلی: {{ $player->rank ?? '—' }}</span>
                                </div>
                            </div>
                            <div class="su-card__btn-wrap">
                                <button type="button"
                                        class="su-card__follow-btn {{ $isFollowing ? 'is-following' : '' }}"
                                        data-user-id="{{ $player->id }}"
                                        data-following="{{ $isFollowing ? '1' : '0' }}"
                                        onclick="event.preventDefault()">
                                    {{ $isFollowing ? 'دنبال می‌کنید' : 'دنبال کردن' }}
                                </button>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- Ad Banner --}}
    @php $adBanner = getBanner('games.second'); @endphp
    <div class="search-section">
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
            <a href="{{ route('blog', ['s' => $slug]) }}" class="search-section__see-all">مشاهده بیشتر</a>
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
    @endif

</div>{{-- /.search-page --}}

@endsection

@section('script')
<script>
(function () {
    function initSwipers() {
        // Desktop (>= 992px) is a plain 4-column CSS grid — see search.scss.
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

    var $tabs = $('#search-filter-tabs .tab');
    $tabs.on('click', function () {
        var filter = $(this).data('filter');
        $tabs.removeClass('active');
        $(this).addClass('active');

        if (filter === 'all') {
            $('#section-tournaments, #section-users, #section-news').show();
        } else if (filter === 'tournaments') {
            $('#section-tournaments').show();
            $('#section-users, #section-news').hide();
        } else if (filter === 'users') {
            $('#section-users').show();
            $('#section-tournaments, #section-news').hide();
        } else if (filter === 'news') {
            $('#section-news').show();
            $('#section-tournaments, #section-users').hide();
        }
    });
});
</script>
@endsection
