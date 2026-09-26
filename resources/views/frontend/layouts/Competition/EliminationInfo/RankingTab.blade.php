<style>
    .competition-ranking-skin {
        position: relative;
        margin-top: 24px;
    }

    .competition-ranking-skin::before {
        content: "";
        position: absolute;
        inset: auto 8% -32px;
        height: 260px;
        background: radial-gradient(circle, rgba(0, 180, 66, 0.24) 0%, rgba(0, 180, 66, 0) 72%);
        filter: blur(90px);
        pointer-events: none;
        z-index: 0;
    }

    .competition-ranking-skin .ranking-tables {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 10px;
        position: relative;
        z-index: 1;
    }

    .competition-ranking-skin .ranking-tables tr {
        transition: transform 0.2s ease, border-color 0.2s ease, background-color 0.2s ease;
    }

    .competition-ranking-skin .ranking-tables tr:first-child {
        transform: none;
    }

    .competition-ranking-skin .ranking-tables th {
        color: rgba(255, 255, 255, 0.62);
        font-size: 13px;
        font-weight: 700;
        padding: 0 18px 12px;
        text-align: center;
        white-space: nowrap;
    }

    .competition-ranking-skin .ranking-tables th:nth-child(2) {
        text-align: right;
    }

    .competition-ranking-skin .ranking-tables td {
        background: rgba(26, 15, 20, 0.68);
        border-top: 1px solid rgba(255, 255, 255, 0.06);
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        color: #fff;
        font-size: 14px;
        font-weight: 600;
        padding: 16px 18px;
        text-align: right;
        vertical-align: middle;
        backdrop-filter: blur(14px);
    }

    .competition-ranking-skin .ranking-tables td:first-child {
        border-right: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 0 14px 14px 0;
    }

    .competition-ranking-skin .ranking-tables td:last-child {
        border-left: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 14px 0 0 14px;
    }

    .competition-ranking-skin .the-first-winners-tbl:hover td {
        background: rgba(42, 20, 29, 0.82);
        border-color: rgba(214, 28, 78, 0.24);
        transform: translateX(-4px);
    }

    .competition-ranking-skin .rank-number-tbl {
        color: #e3f071;
        font-size: 18px;
        font-weight: 800;
    }

    .competition-ranking-skin .rank-number-tbl__inner {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 1px;
    }

    .competition-ranking-skin .rank-number-tbl__arrow {
        width: 24px;
        height: 24px;
        flex-shrink: 0;
    }

    .competition-ranking-skin .player-name-tbl {
        text-align: right;
    }

    .competition-ranking-skin .player-name-tbl span {
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .competition-ranking-skin .player-name-tbl a {
        color: #fff;
        text-decoration: none;
    }

    .competition-ranking-skin .pic-player-tbl {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        object-fit: cover;
        border: 1px solid rgba(255, 255, 255, 0.12);
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.2);
    }

    .competition-ranking-skin .icon-blue-tick {
        color: #3b82f6;
    }

    .competition-ranking-skin .prize-money-tbl {
        color: #fbbf24;
        font-weight: 800;
    }

    .competition-ranking-skin .prize-money-tbl em {
        color: rgba(255, 255, 255, 0.62);
        font-size: 12px;
        font-style: normal;
        font-weight: 500;
        margin-right: 4px;
    }

    .competition-ranking-skin .competition-stages__header {
        align-items: center;
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin: 28px 0 12px;
    }

    .competition-ranking-skin .competition-stages__header span {
        color: #fff;
        font-size: 18px;
        font-weight: 800;
        line-height: 28px;
    }

    .competition-ranking-skin .competition-stages__date,
    .competition-ranking-skin .competition-stages__lavel {
        color: rgba(255, 255, 255, 0.62);
        font-size: 13px;
        font-style: normal;
        font-weight: 600;
        line-height: 20px;
    }

    .competition-ranking-skin .competition-stages__lavel {
        color: #e3f071;
    }

    .competition-ranking-skin .ranking-row--qualified td {
        background: linear-gradient(180deg, rgba(17, 72, 44, 0.78) 0%, rgba(21, 43, 28, 0.78) 100%);
        border-color: rgba(85, 174, 113, 0.32);
    }

    body.light-mode .competition-ranking-skin::before {
        background: radial-gradient(circle, rgba(0, 180, 66, 0.14) 0%, rgba(0, 180, 66, 0) 72%);
    }

    body.light-mode .competition-ranking-skin .ranking-tables th {
        color: #535862;
    }

    body.light-mode .competition-ranking-skin .ranking-tables td {
        background: rgba(255, 255, 255, 0.86);
        border-top-color: #e9eaeb;
        border-bottom-color: #e9eaeb;
        color: #181d27;
    }

    body.light-mode .competition-ranking-skin .ranking-tables td:first-child {
        border-right-color: #e9eaeb;
    }

    body.light-mode .competition-ranking-skin .ranking-tables td:last-child {
        border-left-color: #e9eaeb;
    }

    body.light-mode .competition-ranking-skin .the-first-winners-tbl:hover td {
        background: #fff4f6;
        border-color: rgba(214, 28, 78, 0.16);
    }

    body.light-mode .competition-ranking-skin .player-name-tbl a {
        color: #181d27;
    }

    body.light-mode .competition-ranking-skin .prize-money-tbl em {
        color: #717680;
    }

    body.light-mode .competition-ranking-skin .competition-stages__header span {
        color: #181d27;
    }

    body.light-mode .competition-ranking-skin .competition-stages__date {
        color: #717680;
    }

    body.light-mode .competition-ranking-skin .competition-stages__lavel {
        color: #067647;
    }

    body.light-mode .competition-ranking-skin .ranking-row--qualified td {
        background: linear-gradient(180deg, rgba(236, 253, 243, 0.98) 0%, rgba(220, 252, 231, 0.92) 100%);
        border-color: rgba(18, 183, 106, 0.18);
    }

    @media (max-width: 768px) {
        .competition-ranking-skin .ranking-tables {
            display: none;
        }

        .competition-ranking-skin .ranking-mobile-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            width: 100%;
        }

        .competition-ranking-skin .ranking-mobile-row {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            background: rgba(241, 0, 57, 0.05);
            border-radius: 12px;
            padding: 6px 8px;
            width: 100%;
            box-sizing: border-box;
            direction: rtl;
        }

        .competition-ranking-skin .ranking-mobile-rank-player {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }

        .competition-ranking-skin .ranking-mobile-rank {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: flex-end;
            gap: 1px;
            width: 48px;
            flex-shrink: 0;
        }

        .competition-ranking-skin .ranking-mobile-rank-num {
            font-size: 14px;
            font-weight: 600;
            line-height: 20px;
            color: #ffffff;
            white-space: nowrap;
        }

        .competition-ranking-skin .ranking-mobile-rank-arrow {
            width: 24px;
            height: 24px;
            flex-shrink: 0;
        }

        .competition-ranking-skin .ranking-mobile-player {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: flex-start;
            gap: 8px;
            min-width: 0;
        }

        .competition-ranking-skin .ranking-mobile-player-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
            align-items: flex-start;
        }

        .competition-ranking-skin .ranking-mobile-player-name {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            color: #ffffff;
            white-space: nowrap;
            text-align: right;
        }

        .competition-ranking-skin .ranking-mobile-player-username {
            font-size: 12px;
            font-weight: 300;
            line-height: 16px;
            color: #535862;
            white-space: nowrap;
            text-align: right;
            direction: ltr;
        }

        .competition-ranking-skin .ranking-mobile-player-name .icon-blue-tick {
            color: #1570ef;
            font-size: 14px;
            flex-shrink: 0;
        }

        .competition-ranking-skin .ranking-mobile-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
        }

        .competition-ranking-skin .ranking-mobile-points {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            flex-shrink: 0;
        }

        .competition-ranking-skin .ranking-mobile-points-badge {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 4px;
            background: rgba(65, 70, 81, 0.1);
            border-radius: 6px;
            padding: 6px 8px;
        }

        .competition-ranking-skin .ranking-mobile-points-badge img {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }

        .competition-ranking-skin .ranking-mobile-points-badge span {
            font-size: 14px;
            font-weight: 600;
            line-height: 20px;
            color: #ffffff;
            white-space: nowrap;
        }

        .competition-ranking-skin .ranking-mobile-pagination {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            gap: 0;
            width: 100%;
            margin-top: 8px;
        }

        .competition-ranking-skin .ranking-mobile-pagination-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(244, 244, 244, 0.1);
            border: none;
            cursor: pointer;
            flex-shrink: 0;
        }

        .competition-ranking-skin .ranking-mobile-pagination-btn img {
            width: 24px;
            height: 24px;
        }

        .competition-ranking-skin .ranking-mobile-pagination-pages {
            display: flex;
            flex-direction: row;
            align-items: center;
        }

        .competition-ranking-skin .ranking-mobile-pagination-page {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            line-height: 1.22;
            color: #ffffff;
            white-space: nowrap;
        }

        .competition-ranking-skin .ranking-mobile-pagination-page.active {
            background: rgba(244, 244, 244, 0.1);
        }

        body.light-mode .competition-ranking-skin .ranking-mobile-rank-num,
        body.light-mode .competition-ranking-skin .ranking-mobile-player-name,
        body.light-mode .competition-ranking-skin .ranking-mobile-points-badge span,
        body.light-mode .competition-ranking-skin .ranking-mobile-pagination-page {
            color: #181d27;
        }
    }

    @media (min-width: 769px) {
        .competition-ranking-skin .ranking-mobile-list {
            display: none;
        }

        .competition-ranking-skin .ranking-mobile-pagination {
            display: none;
        }

        .competition-ranking-skin {
            overflow-x: auto;
            padding-bottom: 8px;
        }

        .competition-ranking-skin .ranking-tables {
            min-width: 720px;
        }

        .competition-ranking-skin .ranking-tables th,
        .competition-ranking-skin .ranking-tables td {
            padding: 13px 12px;
            font-size: 13px;
        }

        .competition-ranking-skin .rank-number-tbl {
            font-size: 16px;
        }

        .competition-ranking-skin .pic-player-tbl {
            width: 36px;
            height: 36px;
        }

        .competition-ranking-skin .competition-stages__header {
            min-width: 720px;
        }
    }
</style>
<div data-tabc="rankingTab" data-parent="popular" class="competition-ranking-skin">
    @if($participants->count() > 0)
        <table class="ranking-tables">
            <tr>
                <th>رتبه</th>
                <th><span>نام بازیکن</span></th>
                <th>دنبال کنندگان</th>
                <th>برد</th>
                <th>باخت</th>
                <th>تساوی</th>
                <th>جایزه</th>
                <th>امتیاز</th>
            </tr>
            @foreach($participants as $participant)
                <?php
                    /** @var \App\Models\Participant $participant */
                    $participantUser = $participant->participant;
                    $followersCount = method_exists($participantUser, 'countFollowers') ? $participantUser->countFollowers() : 0;
                    ?>
                <tr class="the-first-winners-tbl">
                    <td class="rank-number-tbl">
                        <span class="rank-number-tbl__inner">
                            {{$loop->iteration}}
                            <img class="rank-number-tbl__arrow" src="{{ asset('assets/img/arrow-rank-up.svg') }}" alt="">
                        </span>
                    </td>
                    <td class="player-name-tbl">
                        <span class="player-identity">
                            <a class="player-avatar-link" href="{{$participantUser->url()}}" title="{{$participant->displayName()}}">
                                <img src="{{$participantUser->avatar()}}" alt="{{$participant->displayName()}}" class="pic-player-tbl"  onerror="this.src='/assets/img/default.jpg'">
                            </a>
                            <a class="player-name-link" href="{{$participantUser->url()}}" title="{{$participant->displayName()}}">
                                @if($participantUser->blueTick())
                                    <i class="icon-blue-tick"></i>
                                @endif
                                <bdi>{{$participant->displayName()}}</bdi>
                            </a>
                        </span>
                    </td>
                    <td class="followers-count-tbl">{{$followersCount}}</td>
                    <td class="num-of-wins-tbl">{{$participant->countWins()}}</td>
                    <td class="num-oflosses-tbl">{{$participant->countLoses()}}</td>
                    <td class="num-of-draws-tbl">{{$participant->countDraws()}}</td>
                    <td><span class="prize-money-tbl">{!! ($prize = $participant->prize()) !== 0?$prize." <em>تومان</em>":"<em>ندارد</em>" !!}</span></td>
                    <td class="earn-points-tbl">
                        <div class="points-badge">
                            <span class="coin-value">{{ number_format($participant->score()) }}</span>
                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold">
                        </div>
                    </td>
                </tr>
            @endforeach
        </table>

        <div class="ranking-mobile-list">
            @foreach($participants as $participant)
                <?php
                    $participantUser = $participant->participant;
                ?>
                <div class="ranking-mobile-row">
                    <div class="ranking-mobile-rank-player">
                        <div class="ranking-mobile-rank">
                            <span class="ranking-mobile-rank-num">{{ $loop->iteration }}</span>
                            <img class="ranking-mobile-rank-arrow" src="{{ asset('assets/img/arrow-rank-up.svg') }}" alt="">
                        </div>
                        <div class="ranking-mobile-player">
                            <img class="ranking-mobile-avatar" src="{{ $participantUser->avatar() }}" alt="{{ $participant->displayName() }}" onerror="this.src='/assets/img/default.jpg'">
                            <div class="ranking-mobile-player-info">
                                <span class="ranking-mobile-player-name">
                                    @if($participantUser && method_exists($participantUser, 'blueTick') && $participantUser->blueTick())<i class="icon-blue-tick"></i>@endif
                                    <bdi>{{ $participant->displayName() }}</bdi>
                                </span>
                                <span class="ranking-mobile-player-username">{{ '@' . ($participantUser->username ?? '') }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="ranking-mobile-points">
                        <div class="ranking-mobile-points-badge">
                            <span>{{ number_format($participant->score()) }}</span>
                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold">
                        </div>
                    </div>
                </div>
            @endforeach
            @if($participants instanceof \Illuminate\Pagination\LengthAwarePaginator && $participants->lastPage() > 1)
                <div class="ranking-mobile-pagination">
                    <button class="ranking-mobile-pagination-btn" onclick="window.location='{{ $participants->previousPageUrl() }}'">
                        <img src="{{ asset('assets/img/arrow-right.svg') }}" alt="قبلی">
                    </button>
                    <div class="ranking-mobile-pagination-pages">
                        @for($p = 1; $p <= min($participants->lastPage(), 5); $p++)
                            <button class="ranking-mobile-pagination-page {{ $participants->currentPage() === $p ? 'active' : '' }}" onclick="window.location='{{ $participants->url($p) }}'">{{ $p }}</button>
                        @endfor
                        @if($participants->lastPage() > 5)
                            <button class="ranking-mobile-pagination-page">...</button>
                            <button class="ranking-mobile-pagination-page" onclick="window.location='{{ $participants->url($participants->lastPage()) }}'">{{ $participants->lastPage() }}</button>
                        @endif
                    </div>
                    <button class="ranking-mobile-pagination-btn" onclick="window.location='{{ $participants->nextPageUrl() }}'">
                        <img src="{{ asset('assets/img/arrow-rank-down.svg') }}" alt="بعدی">
                    </button>
                </div>
            @endif
        </div>

    @else
        <div class="tournament-awards-figma__empty">
            <div class="tournament-awards-figma__empty-visual" aria-hidden="true">
                <img class="tournament-awards-figma__empty-layer" src="{{ asset('assets/img/tournament/background.svg') }}" alt="">
                <img class="tournament-awards-figma__empty-search" src="{{ asset('assets/img/tournament/search.svg') }}" alt="">
                <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--one" src="{{ asset('assets/img/tournament/lineOne.svg') }}" alt="">
                <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--two" src="{{ asset('assets/img/tournament/lineTwo.svg') }}" alt="">
            </div>
            <div class="tournament-awards-figma__empty-text">هنوز مسابقه ای قرار نگرفته</div>
        </div>
    @endif
</div>
