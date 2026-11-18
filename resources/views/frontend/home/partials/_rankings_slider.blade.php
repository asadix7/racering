{{--
    Competition slider section — mobile card swiper + desktop full-width hero.
    Expects a `$competitions` collection.
--}}

@if(isset($competitions) && $competitions->count() > 0)

    {{-- ===================================================
         MOBILE HERO  (hidden on lg+)
         Hero itself is now a draggable Swiper (one full slide
         per competition) that peeks the prev/next slide edges,
         kept in sync with the thumbnail swiper below.
         =================================================== --}}
    <div class="d-lg-none mobile-hero-section" style="padding-top: 5rem !important;">

        {{-- Hero swiper — draggable, shows a sliver of the prev/next slide --}}
        <div class="mobile-hero-swiper-wrapper">
            <div class="swiper mobileHeroSwiper">
                <div class="swiper-wrapper">
                    @foreach($competitions->take(7) as $competition)
                        <div class="swiper-slide mobile-hero-card"
                             style="--mhc-img:url('{{ $competition->thumbnail('md-thumb') ?? '/assets/img/default-hero.jpg' }}')">

                            <div class="mhc-content">

                                {{-- Top group: date badge + title + description --}}
                                <div class="mhc-top-group">
                                    <div class="mhc-date-badge">
                                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="flex-shrink:0">
                                            <rect x="1.5" y="3" width="13" height="11.5" rx="2" stroke="white" stroke-width="1.2"/>
                                            <path d="M1.5 6.5h13" stroke="white" stroke-width="1.2"/>
                                            <path d="M5 1.5v2M11 1.5v2" stroke="white" stroke-width="1.2" stroke-linecap="round"/>
                                        </svg>
                                        <span>{{ verta($competition->start_at)->format('d F') }} – {{ verta($competition->registration_deadline)->format('d F') }}</span>
                                    </div>
                                    <h2 class="mhc-title" title="{{ $competition->title }}">
                                        <span class="mhc-title-text">{{ $competition->title }}</span>
                                    </h2>
                                    <p class="mhc-desc">{{ $competition->excerpt() }}</p>
                                </div>

                                {{-- Prize pill with floating trophy --}}
                                <div class="mhc-prize-wrapper">
                                    <img src="{{ asset('assets/img/home/cup-1.svg') }}"
                                         alt="" class="mhc-trophy-float"
                                         onerror="this.style.display='none'">
                                    <div class="mhc-prize-pill">
                                        <span class="mhc-prize-label">جایزه:</span>
                                        <div class="mhc-prize-amount-row">
                                            <div class="mhc-toman"><span>تومان</span></div>
                                            <span class="mhc-amount">
                                                {{ $competition->allPrizes() > 0 ? $competition->allPrizes() : '0' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Bottom group: participants + buttons --}}
                                <div class="mhc-bottom-group">
                                    <div class="mhc-participants">
                                        <a href="{{ $competition->url() }}#participants" class="mhc-avatars text-decoration-none">
                                            @foreach($competition->participants->filter(fn($p) => $p->isRegistered() && $p->user !== null)->take(3) as $p)
                                                <span class="mhc-avatar-wrap">
                                                    <img class="mhc-avatar"
                                                         src="{{ $p->user->avatar() }}"
                                                         alt="{{ $p->user->name }}"
                                                         onerror="this.src='/assets/img/default.jpg'">
                                                </span>
                                            @endforeach
                                            <span class="mhc-count">
                                                {{ $competition->participants->count() }} شرکت کننده
                                            </span>
                                        </a>
                                    </div>
                                    <div class="mhc-buttons">
                                        <a href="{{ $competition->url() }}"
                                           class="mhc-btn-enter">
                                            <img src="{{ asset('assets/img/home/enter-tournament-icon.png') }}" alt="" class="figma-trophy-icon" aria-hidden="true">

                                            ورود به تورنومنت
                                        </a>
                                        <a href="{{ $competition->url() }}#rules" class="mhc-btn-rules">قوانین؟</a>
                                    </div>
                                </div>

                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Thumbnail swiper — stays in sync with the hero swiper above --}}
        <div class="mhc-thumbs-track">
            <div class="swiper mobileThumbSwiper swiper-overflow-visible">
                <div class="swiper-wrapper">
                    @foreach($competitions->take(7) as $competition)
                        <div class="swiper-slide mhc-thumb-slide">
                            <div class="thumb-media-frame">
                                <img src="{{ $competition->thumbnail('sm-thumb') }}"
                                     alt="{{ $competition->title }}"
                                     draggable="false">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Nav: prev – dots – next --}}
        <div class="mhc-nav-wrapper">
            <div class="mhc-nav-btn mhc-next">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
            </div>
            <div class="mhc-pagination"></div>
            <div class="mhc-nav-btn mhc-prev">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="5" y1="12" x2="19" y2="12"/>
                    <polyline points="12 5 19 12 12 19"/>
                </svg>
            </div>
        </div>

    </div>{{-- /mobile-hero-section --}}


    {{-- ===================================================
         DESKTOP HERO  (hidden below lg) — original structure
         =================================================== --}}
    <div id="dynamic-hero" class="hero-section d-none d-lg-block" style="padding-top: 5rem !important;background-image: url('{{ $competitions->first()?->thumbnail('md-thumb') ?? '/assets/img/default-hero.jpg' }}');">
        <div class="hero-content-wrapper container h-100 d-flex flex-column justify-content-center py-5">

            <div class="row align-items-center mb-5">
                <!-- Left Side: Prize Card -->
                <div class="col-lg-6 d-flex justify-content-lg-end justify-content-center mb-5 mb-lg-0 order-2 order-lg-2">
                    <div class="prize-card d-flex align-items-center gap-4">
                        <div class="prize-text-wrapper relative">
                            <span class="prize-label d-block text-white mb-2">جایزه:</span>
                            <span id="prize-amount" class="prize-value fw-bold">
                                @if(($firstPrize = $competitions->first()?->allPrizes()) > 0)
                                    {{ $firstPrize }}
                                @else
                                    0
                                @endif
                            </span>
                            <span class="currency">تومان</span>
                        </div>
                        <div class="trophy-container ms-auto">
                            <img src="{{ asset('assets/img/home/cup-1.svg') }}" alt="Trophy" class="trophy-img"
                                 onerror="this.src='https://cdni.iconscout.com/illustration/premium/thumb/golden-trophy-5691167-4741315.png'">
                        </div>
                    </div>
                </div>

                <!-- Right Side: Text Content -->
                <div class="col-lg-6 text-white text-lg-start text-center order-2 order-lg-1">
                    <h1 id="tournament-title" class="mb-3" title="{{ $competitions->first()?->title }}">
                        <span class="tournament-title-text">{{ $competitions->first()?->title ?? 'عنوان مسابقه' }}</span>
                    </h1>
                    <div class="d-flex justify-content-lg-start justify-content-center">
                        <div id="tournament-desc" class="small-desc mb-4 text-justify">
                            {{ $competitions->first()?->excerpt() ?? '' }}
                        </div>
                    </div>

                    <div class="d-flex flex-wrap flex-column align-items-start gap-3 mb-3 cta-group justify-content-lg-start justify-content-center">
                        <div class="date-badge">
                            <svg class="date-icon" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <rect x="1.5" y="3" width="13" height="11.5" rx="2" stroke="white" stroke-width="1.2"/>
                                <path d="M1.5 6.5h13" stroke="white" stroke-width="1.2"/>
                                <path d="M5 1.5v2M11 1.5v2" stroke="white" stroke-width="1.2" stroke-linecap="round"/>
                            </svg>
                            <span id="tournament-date" style="font-size: 16px;
  font-style: normal;
  font-weight: 600;
  line-height: 32px;">{{ verta($competitions->first()?->start_at)->format('d F') }} - {{ verta($competitions->first()?->registration_deadline)->format('d F') }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <a id="tournament-link" href="{{ $competitions->first()?->url() ?? '#' }}" class="enter-btn">
                                <img src="{{ asset('assets/img/home/enter-tournament-icon.png') }}" alt="" class="figma-trophy-icon" aria-hidden="true">

                                ورود به تورنومنت
                            </a>
                            <a id="rules-link" href="{{ ($competitions->first()?->url() ?? '#') }}#rules" class="text-decoration-none rules-link">قوانین؟</a>
                        </div>
                    </div>

                    <div class="user-count d-flex gap-2">
                        <a id="participants-link" href="{{ ($competitions->first()?->url() ?? '#') }}#participants" class="participants-wrapper text-decoration-none">
                            <span id="tournament-capacity" class="participant-text">
                                {{ $competitions->first()?->participants->count() ?? 250 }} شرکت کننده
                            </span>
                            <div class="avatar-stack" id="avatar-stack-container">
                                @foreach(($competitions->first()?->participants->filter(fn($p) => $p->isRegistered() && $p->user !== null)->take(6) ?? collect()) as $participant)
                                    <span class="avatar-item-wrap">
                                        <img class="avatar-item"
                                             src="{{ $participant->user->avatar() }}"
                                             alt="{{ $participant->user->name }}"
                                             onerror="this.src='/assets/img/default.jpg'">
                                    </span>
                                @endforeach
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <div class="custom-nav-wrapper">
                <div class="nav-btn custom-next">
                    <svg viewBox="0 0 24 24">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </div>
                <div class="swiper-pagination custom-pagination"></div>
                <div class="nav-btn custom-prev">
                    <svg viewBox="0 0 24 24">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </div>
            </div>

        </div>
        <!-- Desktop Swiper Track -->
        <div class="container swiper-container-row d-none d-lg-block m-auto">
            <div class="row align-items-center">
                <div class="col-md-10 col-9">
                    <div class="swiper gameSwiper">
                        <div class="swiper-wrapper">
                            @foreach($competitions->take(7) as $competition)
                                @php
                                    $slideAvatars = $competition->participants->filter(fn($p) => $p->isRegistered() && $p->user !== null)->take(6)->map(fn($p) => [
                                        'src'  => $p->user->avatar(),
                                        'name' => $p->user->name ?? '',
                                    ])->values()->toJson();
                                @endphp
                                <div class="swiper-slide"
                                     data-title="{{ $competition->title }}"
                                     data-desc="{{ $competition->excerpt() }}"
                                     data-prize="{{ $competition->allPrizes() > 0 ? $competition->allPrizes() : '0' }}"
                                     data-bg="{{ $competition->thumbnail('md-thumb') }}"
                                     data-url="{{ $competition->url() }}"
                                     data-rules-url="{{ $competition->url() }}#rules"
                                     data-participants-url="{{ $competition->url() }}#participants"
                                     data-date="{{ verta($competition->start_at)->format('d F') }} - {{ verta($competition->registration_deadline)->format('d F') }}"
                                     data-capacity="{{ $competition->participants->count() }} شرکت کننده"
                                     data-avatars="{{ $slideAvatars }}">
                                    <div class="thumb-media-frame">
                                        <img src="{{ $competition->thumbnail('sm-thumb') }}" alt="{{ $competition->title }}" draggable="false">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>


@endif
