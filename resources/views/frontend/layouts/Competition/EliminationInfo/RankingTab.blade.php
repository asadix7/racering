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

    @media (max-width: 767px) {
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
                    <td class="rank-number-tbl">{{$loop->iteration}}</td>
                    <td class="player-name-tbl">
                                                <span>
{{--                                                    @if($participant->participant->blueTick())--}}
                                                        <i class="icon-blue-tick {{$participantUser->blueTick() ? 'visible' : 'invisible'}}"></i>
                                                    {{--@endif--}}
                                                    <a href="{{$participantUser->url()}}" title="{{$participant->displayName()}}">
                                                        <img src="{{$participantUser->avatar()}}" alt="{{$participant->displayName()}}" class="pic-player-tbl"  onerror="this.src='/assets/img/default.jpg'">
                                                    </a>
                                                      <a href="{{$participantUser->url()}}" title="{{$participant->displayName()}}">
                                                        {{$participant->displayName()}}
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
