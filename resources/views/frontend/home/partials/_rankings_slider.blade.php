{{--
    This section displays a dynamic slider for competitions.
    It's designed to be included on pages like the homepage.
    It expects a `$competitions` collection to be passed to it.
--}}

@if(isset($competitions) && $competitions->count() > 0)

    <div id="dynamic-hero" class="hero-section" style="background-image: url('{{ $competitions->first()?->thumbnail('md-thumb') ?? '/assets/img/default-hero.jpg' }}');">
        <div class="hero-content-wrapper container h-100 d-flex flex-column justify-content-center py-5">

            <div class="row align-items-center mb-5">
                <!-- LEfT SIDE: Prize Card -->
                <div class="col-lg-6 d-flex justify-content-lg-end justify-content-center mb-5 mb-lg-0 order-2 order-lg-2">
                    <div class="prize-card d-flex align-items-center gap-4">
                        <div class="prize-text-wrapper relative">
                            <span class="prize-label d-block text-white mb-2">جایزه:


                            </span>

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
                            <img src="{{asset('assets/img/home/cup-1.svg')}}" alt="Trophy" class="trophy-img" onerror="this.src='https://cdni.iconscout.com/illustration/premium/thumb/golden-trophy-5691167-4741315.png'">
                        </div>
                    </div>
                </div>

                <!-- RIGHT SIDE: Text Content -->
                <div class="col-lg-6 text-white text-lg-start text-center order-2 order-lg-1">
                    <h1 id="tournament-title" class="fw-bold mb-3">
                        {{ $competitions->first()?->title ?? 'عنوان مسابقه' }}
                    </h1>
                    <div class="d-flex justify-content-lg-start justify-content-center">
                        <div id="tournament-desc" class="small-desc mb-4 text-justify">
                            {{  $competitions->first()?->excerpt() ?? '' }}
                        </div>
                    </div>

                    <!-- Buttons/Info Group -->
                    <div class="d-flex flex-wrap flex-column align-items-start gap-3 mb-3 cta-group justify-content-lg-start justify-content-center">
                        <div class="date-badge px-3 py-2">
                        <span id="tournament-date">
                            📅 {{ verta($competitions->first()?->start_at)->format('d F') }} - {{ verta($competitions->first()?->registration_deadline)->format('d F') }}
                        </span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <a id="tournament-link" href="{{ $competitions->first()?->url() ?? '#' }}" class="btn btn-light enter-btn fw-bold">
                                <span class="fs-5">🏆</span> ورود به تورنومنت
                            </a>
                            <a href="{{ route('rules') }}" class="text-decoration-none rules-link">قوانین؟</a>
                        </div>
                    </div>

                    <div class="user-count d-flex  gap-2">
                        <div class="participants-wrapper">
                            <!-- Participant Count Label -->
                            <span id="tournament-capacity" class="participant-text">
            {{ $competitions->first()?->participants->count() ?? 250 }} شرکت کننده
        </span>

                            <!-- Avatar Stack -->
                            <div class="avatar-stack" id="avatar-stack-container">
                                @if($competitions->first()->participants)
                                    @foreach($competitions->first()->participants->take(6) as $participant)
                                        <img class="avatar-item"
                                             src="{{ $participant->user->avatar() }}"
                                             alt="{{ $participant->user->name }}"
                                             onerror="this.src='/assets/img/default.jpg'">
                                    @endforeach
                                @else
                                    <!-- حالت پیش‌فرض (Mock Data) -->
                                    <img class="avatar-item" src="https://i.pravatar.cc/100?img=47" alt="User 1">
                                    <img class="avatar-item" src="https://i.pravatar.cc/100?img=12" alt="User 2">
                                    <img class="avatar-item" src="https://i.pravatar.cc/100?img=68" alt="User 3">
                                    <img class="avatar-item" src="https://i.pravatar.cc/100?img=33" alt="User 4">
                                    <img class="avatar-item" src="https://i.pravatar.cc/100?img=15" alt="User 5">
                                    <img class="avatar-item" src="https://i.pravatar.cc/100?img=5" alt="User 6">
                                @endif
                            </div>


                        </div>
                    </div>
                </div>
            </div>
            <div class="custom-nav-wrapper">
                <!-- دکمه قبلی (فلش چپ) -->
                <div class="nav-btn custom-prev">
                    <svg viewBox="0 0 24 24">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </div>

                <!-- خطوط نشانگر اسلاید -->
                <div class="swiper-pagination custom-pagination"></div>

                <!-- دکمه بعدی (فلش راست) -->
                <div class="nav-btn custom-next">
                    <svg viewBox="0 0 24 24">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </div>
            </div>

        </div>
    </div>

    <!-- Swiper Track Area -->
    <div class="container swiper-container-row">
        <div class="row align-items-center">
            <!-- Thumbnails Track -->
            <div class="col-md-10 col-9">
                <div class="swiper gameSwiper">

                    <div class="swiper-wrapper">
                        @foreach($competitions as $competition)
                            <div class="swiper-slide"
                                 data-title="{{ $competition->title }}"
                                 data-desc="{{  $competition->excerpt() }}"
                                 data-prize="{{ $competition->allPrizes() > 0 ? $competition->allPrizes() : '0' }}"
                                 data-bg="{{ $competition->thumbnail('md-thumb') }}"
                                 data-url="{{ $competition->url() }}"
                                 data-date="📅 {{ verta($competition->start_at)->format('d F') }} - {{ verta($competition->registration_deadline)->format('d F') }}"
                                 data-capacity="{{ $competition->participants->count() }} شرکت کننده">
                                <img src="{{ $competition->thumbnail('sm-thumb') }}" alt="{{ $competition->title }}">
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>


    </div>
    </div>



@endif
