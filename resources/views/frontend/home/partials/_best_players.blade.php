@if(count($playersFrom) > 0)

    <section class="best-players">
        <div class="container container--1500 text-center">
            <h1 class="leaderboard-title">برترین های آتوریت</h1>

            <div data-tabindex="best-players" class="tip__tab-main">
                <div class="tab-title tip__tab-title-main tip__tab-title-main--best-players" style="overflow-x: auto; white-space: nowrap;">
                    @foreach($playersFrom as $game)
                        <div class="tip__tab-title {{$loop->first?'active':''}}" data-tab="{{$game->slug}}" data-parent="best-players">{{$game->name('en')}}</div>
                    @endforeach
                </div>
                <div class="tab-content tip__tab-content-main">
                    @foreach($playersFrom as $game)

                        <div data-tabc="{{$game->slug}}" data-parent="best-players">
                            @php
                                // جداسازی سه نفر اول برای سکو (در صورتی که صفحه اول باشد)
                                $players = $game->players()->take(5)->get();
                                $topThree = $players->take(3);
                                $rank2 = $topThree->get(1); // نفر دوم
                                $rank1 = $topThree->get(0); // نفر اول
                                $rank3 = $topThree->get(2); // نفر سوم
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
                                                    <a href="{{ $rank3->url() }}">
                                                        <img src="{{ $rank3->avatar() }}" alt="{{ $rank3->displayName() }}" class="avatar-circle rank-3-glow" onerror="this.src='/assets/img/default.jpg'">
                                                    </a>
                                                </div>
                                                <div class="player-name"><a href="{{ $rank3->url() }}" class="text-white text-decoration-none">{{ $rank3->displayName() }}</a></div>

                                                <div class="podium-block">
                                                    <svg class="podium-svg-top" viewBox="0 0 353 33" fill="none" preserveAspectRatio="none">
                                                        <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#paint_linear_p3)"/>
                                                        <defs>
                                                            <linearGradient id="paint_linear_p3" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                                                <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                                                <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                                            </linearGradient>
                                                        </defs>
                                                    </svg>
                                                    <div class="podium-block-front" style="height: 200px">
                                                        <div class="medal-badge medal-3"><img src="{{ asset('assets/img/bronze.svg') }}" alt="Bronze"></div>
                                                        <div class="text-white" style="font-weight: bold">{{ $rank3Stats['wins'] ?? 0 }} برد</div>
                                                        <hr style="width: 90%;margin-left: auto;margin-right: auto;">
                                                        <div class="fw-bold fs-5 score">{{ number_format($rank3->rank) }} <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin"></div>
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
                                                    <a href="{{ $rank1->url() }}">
                                                        <img src="{{ $rank1->avatar() }}" alt="{{ $rank1->displayName() }}" class="avatar-circle rank-1-glow" onerror="this.src='/assets/img/default.jpg'">
                                                    </a>
                                                </div>
                                                <div class="player-name"><a href="{{ $rank1->url() }}" class="text-white text-decoration-none">{{ $rank1->displayName() }}</a></div>

                                                <div class="podium-block">
                                                    <svg class="podium-svg-top" viewBox="0 0 353 33" fill="none" preserveAspectRatio="none">
                                                        <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#paint_linear_p3)"/>
                                                        <defs>
                                                            <linearGradient id="paint_linear_p3" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                                                <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                                                <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                                            </linearGradient>
                                                        </defs>
                                                    </svg>
                                                    <div class="podium-block-front">
                                                        <img style="width: 178px"
                                                             class="theme-dependent-img"
                                                             src="{{ asset('assets/img/leaderboard_leader.svg') }}"
                                                             data-src-dark="{{ asset('assets/img/leaderboard_leader.svg') }}"
                                                             data-src-light="{{ asset('assets/img/leaderboard_leader_light.svg') }}"
                                                             alt="">
                                                        <div class="text-white" style="font-weight: bold">{{ $rank1Stats['wins'] ?? 0 }} برد</div>
                                                        <hr style="width: 90%;margin-left: auto;margin-right: auto;">
                                                        <div class="fw-bold fs-4 score">{{ number_format($rank1->rank) }} <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin"></div>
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
                                                    <a href="{{ $rank2->url() }}">
                                                        <img src="{{ $rank2->avatar() }}" alt="{{ $rank2->displayName() }}" class="avatar-circle rank-2-glow" onerror="this.src='/assets/img/default.jpg'">
                                                    </a>
                                                </div>
                                                <div class="player-name"><a href="{{ $rank2->url() }}" class="text-white text-decoration-none">{{ $rank2->displayName() }}</a></div>

                                                <div class="podium-block">
                                                    <svg class="podium-svg-top" viewBox="0 0 353 33" fill="none" preserveAspectRatio="none">
                                                        <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#paint_linear_p3)"/>
                                                        <defs>
                                                            <linearGradient id="paint_linear_p3" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                                                <stop offset="0.0887564" stop-color="var(--platform-top-stop1)"/>
                                                                <stop offset="1" stop-color="var(--platform-top-stop2)"/>
                                                            </linearGradient>
                                                        </defs>
                                                    </svg>
                                                    <div class="podium-block-front" style="height: 200px;">
                                                        <div class="medal-badge medal-2"><img src="{{ asset('assets/img/silver.svg') }}" alt="Silver"></div>
                                                        <div class="text-white" style="font-weight: bold">{{ $rank2Stats['wins'] ?? 0 }} برد</div>
                                                        <hr style="width: 90%;margin-left: auto;margin-right: auto;">
                                                        <div class="fw-bold fs-5 score">{{ number_format($rank2->rank) }} <img src="{{ asset('assets/img/gold.svg') }}" alt="Coin"></div>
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
                                        @forelse($game->players()->take(5)->get() as $player)
                                            @php
                                                /** @var \App\Models\User $player */
                                                $matchesStatus = $player->getMatchStats();
                                                $countOfWins = $matchesStatus['wins'] ?? 0;
                                                $followersCount = method_exists($player, 'followersCount') ? $player->followersCount() : ($player->followers_count ?? 0);
                                            @endphp

                                            <div class="lb-row d-flex align-items-center">
                                                <div class="lb-col-start lb-col-rank d-flex align-items-center">
                                                    <span class="fw-bold me-1">{{ $loop->iteration }}</span>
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
                                                            <a href="{{ $player->url() }}" class="text-white text-decoration-none">
                                                                {!! $player->blueTick()?'<i class="icon-blue-tick"></i>':'' !!} {{ $player->displayName(false) }}
                                                            </a>
                                                            {{--                                                                <i class="icon-heart1 best-players__like toggleFollowEvent {{ has_like($player,'active') }}" data-type="{{ $player->getMorphClass() }}" data-id="{{ $player->id }}"></i>--}}
                                                        </div>
                                                        <div class="user-tag">{{ $player->username }}@</div>
                                                    </div>
                                                </div>
                                                <div class="lb-col lb-col-followers metric-value d-none d-md-flex">{{ number_format($followersCount) }}</div>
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
            <a href="{{ route('competitions') }}" class="btn-best-players-cta">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                </svg>
                شما هم شروع کنید
            </a>
        </div>
    </section>
@endif