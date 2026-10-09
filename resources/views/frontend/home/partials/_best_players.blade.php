@if(count($playersFrom) > 0)

    <section class="best-players">
        <div class="best-players-green-glow" aria-hidden="true"></div>
        {{-- Figma node 1:1460 — red radial glow behind title --}}
        <div class="bp-title-glow-wrap" aria-hidden="true">
            <img src="{{ asset('assets/img/bp-title-glow.svg') }}" alt="" class="bp-title-glow-img">
        </div>
        <div class="container container--1500 text-center mt-5">
            <h1 class="leaderboard-title">برترین های آتوریت</h1>

            <div data-tabindex="best-players" class="tip__tab-main">
                {{-- Mobile: custom dropdown --}}
                <div class="best-players-mobile-select d-md-none">
                    <div class="bp-select" id="bpSelect" role="listbox">
                        <button class="bp-select__trigger" type="button" aria-haspopup="listbox" aria-expanded="false">
                            <span class="bp-select__label">{{ $playersFrom->first()->name('en') }}</span>
                            <svg class="bp-select__chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="bp-select__menu" id="bpSelectMenu" role="listbox">
                            @foreach($playersFrom as $game)
                                <div class="bp-select__option {{ $loop->first ? 'is-active' : '' }}"
                                     role="option"
                                     data-slug="{{ $game->slug }}"
                                     data-label="{{ $game->name('en') }}">
                                    {{ $game->name('en') }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Desktop: pill tabs (hidden on mobile) --}}
                <div class="tab-title tip__tab-title-main tip__tab-title-main--best-players d-none d-md-inline-flex">
                    @foreach($playersFrom as $game)
                        <div class="tip__tab-title {{$loop->first?'active':''}}" data-tab="{{$game->slug}}" data-parent="best-players">{{$game->name('en')}}</div>
                    @endforeach
                </div>
                <div class="tab-content tip__tab-content-main">
                    @foreach($playersFrom as $game)

                        <div data-tabc="{{$game->slug}}" data-parent="best-players">
                            @php
                                // جداسازی سه نفر اول برای سکو (در صورتی که صفحه اول باشد)
                                $players = $game->players()->take(10)->get();
                                $topThree = $players->take(3);
                                $leaderboardPlayers = $players->slice(3, 7);
                                $rank2 = $topThree->get(1); // نفر دوم
                                $rank1 = $topThree->get(0); // نفر اول
                                $rank3 = $topThree->get(2); // نفر سوم
                                $gradSlug = preg_replace('/[^a-z0-9]/i', '_', $game->slug);
                            @endphp

                            @if($topThree->count() > 0)
                                <!-- Podium Section (Top 3) -->
                                <section class="row podium-container align-items-end justify-content-center g-2 mx-auto flex-nowrap-mobile" style="max-width: 1000px;">

                                    <!-- رتبه ۳: سمت راست -->
                                    <div class="col-12 col-md-4 order-mobile-1">
                                        @if($rank3)
                                            @php $rank3Stats = $rank3->getMatchStats(); @endphp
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
                                                            <linearGradient id="plt_{{ $gradSlug }}_r3" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                                                <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                                                <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                                            </linearGradient>
                                                        </defs>
                                                        <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#plt_{{ $gradSlug }}_r3)"/>
                                                    </svg>
                                                    <div class="podium-block-front" style="height: 200px">
                                                        <div class="medal-badge medal-3"><img src="{{ asset('assets/img/bronze.svg') }}" alt="Bronze"></div>
                                                        <div class="text-white" style="font-weight: bold">{{ $rank3Stats['wins'] ?? 0 }} برد</div>
                                                        <hr class="d-none d-xl-block" style="width: 90%;margin-left: auto;margin-right: auto;">
                                                        <div class="fw-bold fs-5 score">

                                                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin">
                                                            {{ number_format($rank3->rank) }}
                                                        </div>
                                                        <div class="text-white d-none d-md-block" style="font-size: 14px">امتیاز</div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- رتبه ۱: وسط -->
                                    <div class="col-12 col-md-4 order-mobile-2">
                                        @if($rank1)
                                            @php $rank1Stats = $rank1->getMatchStats(); @endphp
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
                                                            <linearGradient id="plt_{{ $gradSlug }}_r1" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                                                <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                                                <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                                            </linearGradient>
                                                        </defs>
                                                        <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#plt_{{ $gradSlug }}_r1)"/>
                                                    </svg>
                                                    <div class="podium-block-front">
                                                        <img style="width: 178px"
                                                             class="theme-dependent-img"
                                                             src="{{ asset('assets/img/leaderboard_top_rank.svg') }}"
                                                             data-src-dark="{{ asset('assets/img/leaderboard_top_rank.svg') }}"
                                                             data-src-light="{{ asset('assets/img/leaderboard_top_rank_light.svg') }}"
                                                             alt="رتبه برتر">
                                                        <div class="text-white" style="font-weight: bold">{{ $rank1Stats['wins'] ?? 0 }} برد</div>
                                                        <hr class="d-none d-xl-block" style="width: 90%;margin-left: auto;margin-right: auto;">
                                                        <div class="fw-bold fs-4 score">
                                                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin">
                                                            {{ number_format($rank1->rank) }}
                                                        </div>
                                                        <div class="text-white d-none d-md-block" style="font-size: 14px">امتیاز</div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                    <!-- رتبه ۲: سمت چپ -->
                                    <div class="col-12 col-md-4 order-mobile-3">
                                        @if($rank2)
                                            @php $rank2Stats = $rank2->getMatchStats(); @endphp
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
                                                            <linearGradient id="plt_{{ $gradSlug }}_r2" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                                                <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                                                <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                                            </linearGradient>
                                                        </defs>
                                                        <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#plt_{{ $gradSlug }}_r2)"/>
                                                    </svg>
                                                    <div class="podium-block-front" style="height: 200px;">
                                                        <div class="medal-badge medal-2"><img src="{{ asset('assets/img/silver.svg') }}" alt="Silver"></div>
                                                        <div class="text-white" style="font-weight: bold">{{ $rank2Stats['wins'] ?? 0 }} برد</div>
                                                        <hr class="d-none d-xl-block" style="width: 90%;margin-left: auto;margin-right: auto;">
                                                        <div class="fw-bold fs-5 score">
                                                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin">
                                                            {{ number_format($rank2->rank) }}


                                                        </div>
                                                        <div class="text-white d-none d-md-block" style="font-size: 14px">امتیاز</div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>


                                </section>
                            @endif
                            <div class="container mt-4">
                                <div class="best-players-list-glow">
                                <div class="leaderboard-wrapper">
                                    <div class="lb-header d-flex align-items-center mb-2 d-none d-md-flex">
                                        <div class="lb-heading lb-col-rank">رنک</div>
                                        <div class="lb-heading lb-col-user">نام کاربر</div>
                                        <div class="lb-heading lb-col-followers">دنبال کنندگان</div>
                                        <div class="lb-heading lb-col-wins">برد</div>
                                        <div class="lb-heading lb-col-points text-start px-2">امتیاز</div>
                                    </div>

                                    <div class="lb-body">
                                        @forelse($leaderboardPlayers as $player)
                                            @php
                                                /** @var \App\Models\User $player */
                                                $matchesStatus = $player->getMatchStats();
                                                $countOfWins = $matchesStatus['wins'] ?? 0;
                                                $followersCount = $player->countFollowers();
                                            @endphp

                                            <div class="lb-row d-flex align-items-center">
                                                <div class="lb-col-start lb-col-rank d-flex align-items-center">
                                                    <span class="fw-bold me-1">{{ $loop->iteration + 3 }}</span>
                                                    <img src="{{ asset('assets/img/arrow-rank-up.svg') }}" alt="" class="rank-arrow">
                                                </div>
                                                <div class="lb-col lb-col-user d-flex align-items-center gap-2">
                                                    <div class="avatar-wrapper mb-0" style="width: 32px;height:32px;">
                                                        <a href="{{ $player->url() }}">
                                                            <img
                                                                    src="{{ $player->avatar() }}"
                                                                    alt="{{ $player->displayName() }}"
                                                                    class="avatar-img {{ $player->is_online()?'best-players__online':'' }}"
                                                                    onerror="this.src='/assets/img/default.jpg'"
                                                            />
                                                        </a>
                                                    </div>
                                                    <div class="user-info">
                                                        <div class="user-name">
                                                            <a href="{{ $player->url() }}" class="text-white text-decoration-none d-inline-flex align-items-center gap-1" style="direction: rtl;">
                                                                {!! $player->blueTick()?'<i class="icon-blue-tick"></i>':'' !!}<bdi>{{ $player->displayName(false) }}</bdi>
                                                            </a>
                                                            {{--                                                                <i class="icon-heart1 best-players__like toggleFollowEvent {{ has_like($player,'active') }}" data-type="{{ $player->getMorphClass() }}" data-id="{{ $player->id }}"></i>--}}
                                                        </div>
                                                        <div class="user-tag">{{ $player->username }}@</div>
                                                    </div>
                                                </div>
                                                <div class="lb-col lb-col-followers metric-value d-none d-md-flex">
                                                <span style="margin-right: 15%;">
                                                    {{ number_format($followersCount) }}
                                                </span>
                                                </div>
                                                <div class="lb-col lb-col-wins metric-value d-none d-md-flex">{{ number_format($countOfWins) }}</div>
                                                <div class="lb-col lb-col-points">
                                                    <a href="{{ $player->url() }}" class="points-badge text-decoration-none">
                                                        <span class="coin-value">{{ number_format($player->rank) }}</span>
                                                        <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold">
                                                    </a>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="text-center py-4">
                                                بازیکنی با این مشخصات یافت نشد.
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                                </div>{{-- /best-players-list-glow --}}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- CTA Button -->
        <div class="best-players-cta">
            <a href="{{ route('rankings') }}" class="btn-best-players-cta">
{{--                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">--}}
{{--                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>--}}
{{--                </svg>--}}
                مشاهده رنکینگ آتوریت
            </a>
        </div>
    </section>

    <script>
        (function () {
            var wrap    = document.getElementById('bpSelect');
            var trigger = wrap && wrap.querySelector('.bp-select__trigger');
            var menu    = document.getElementById('bpSelectMenu');
            var label   = wrap && wrap.querySelector('.bp-select__label');
            if (!wrap || !trigger || !menu) return;

            function open()  { wrap.classList.add('is-open');  trigger.setAttribute('aria-expanded', 'true'); }
            function close() { wrap.classList.remove('is-open'); trigger.setAttribute('aria-expanded', 'false'); }
            function toggle() { wrap.classList.contains('is-open') ? close() : open(); }

            trigger.addEventListener('click', function (e) { e.stopPropagation(); toggle(); });

            menu.addEventListener('click', function (e) {
                var opt = e.target.closest('.bp-select__option');
                if (!opt) return;
                var slug = opt.dataset.slug;

                // update label & active state
                label.textContent = opt.dataset.label;
                menu.querySelectorAll('.bp-select__option').forEach(function (o) { o.classList.remove('is-active'); });
                opt.classList.add('is-active');
                close();

                // fire existing tab system
                var tab = document.querySelector('.tip__tab-title[data-tab="' + slug + '"][data-parent="best-players"]');
                if (tab) tab.click();
            });

            document.addEventListener('click', function (e) {
                if (!wrap.contains(e.target)) close();
            });
        })();
    </script>
@endif
