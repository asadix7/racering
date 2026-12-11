<style>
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

        .competition-ranking-skin .ranking-mobile-player-link {
            color: inherit;
            text-decoration: none;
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

        body.light-mode .competition-ranking-skin .ranking-mobile-rank-num,
        body.light-mode .competition-ranking-skin .ranking-mobile-player-name,
        body.light-mode .competition-ranking-skin .ranking-mobile-points-badge span {
            color: #181d27;
        }
    }

    @media (min-width: 769px) {
        .competition-ranking-skin .ranking-mobile-list {
            display: none;
        }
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
</style>
<div data-tabc="rankingTab" data-parent="popular" class="competition-ranking-skin">

    @php
        $dateFormat = 'l d %B Y H:i';
        /** @var \App\Models\Participant $participant */
                    $GroupDeadLine = $groupData["end_time"] ?? "";

        $DeadLineDate  = is_null($GroupDeadLine)? "-" : verta($GroupDeadLine)->format($dateFormat);

    @endphp



    @if( $participants  &&   $participants->count() > 0)
        <div class="competition-stages__header">
            <span>جدول کلی </span>
            <em class="competition-stages__date">{{$DeadLineDate}}</em>
        </div>
        @php

            $rank_data  = $overallRank ?? [];
            $rank_data_by_participant_id =         array_column($rank_data,null ,"participant_id");
            $rankingPrizes = $competition->normalizedPrizes();
            $overallPositions = array_flip(array_column($rank_data, 'participant_id'));
        @endphp
        <table class="ranking-tables">
            <tr>
                <th>رتبه</th>
                <th><span>نام بازیکن</span></th>
                <th>دنبال کنندگان</th>
                <th>برد</th>
                <th>باخت</th>
                <th>تساوی</th>
                <th>تفاضل گل</th>
                <th>جایزه</th>
                <th> امتیاز</th>
            </tr>
        @foreach($overallRank as $participant)
            @php
                $participantUser = $participant['participant']->user;
                $followersCount = method_exists($participantUser, 'countFollowers') ? $participantUser->countFollowers() : 0;
                $overallPrize = (int) data_get($rankingPrizes, ($loop->iteration - 1).'.amount', 0);
                $goalDiff = $participant['goalDifference'] ?? 0;
            @endphp
                <tr class="the-first-winners-tbl">
                    <td class="rank-number-tbl">
                        <span class="rank-number-tbl__inner">
                            {{$loop->iteration}}
                            <img class="rank-number-tbl__arrow" src="{{ asset('assets/img/arrow-rank-up.svg') }}" alt="">
                        </span>
                    </td>
                    <td class="player-name-tbl">
                        <span class="player-identity">
                            <a class="player-avatar-link" href="{{$participantUser->url()}}" title="{{$participantUser->displayName()}}">
                                <img src="{{$participantUser->avatar()}}" alt="{{$participantUser->displayName()}}" class="pic-player-tbl"  onerror="this.src='/assets/img/default.jpg'">
                            </a>
                            <a class="player-name-link" href="{{$participantUser->url()}}" title="{{$participantUser->displayName()}}">
                                {!! $participantUser->tickIcon() !!}
                                <bdi>{{$participantUser->displayName()}}</bdi>
                            </a>
                        </span>
                    </td>
                    <td class="followers-count-tbl">{{$followersCount}}</td>
                    <td class="num-of-wins-tbl">{{$participant['participant']->countWins()}}</td>
                    <td class="num-oflosses-tbl">{{$participant['participant']->countLoses()}}</td>
                    <td class="num-of-draws-tbl">{{$participant['participant']->countDraws()}}</td>
                    <td class="goal-diff-tbl">{{ $goalDiff > 0 ? '+' . $goalDiff : $goalDiff }}</td>
                    <td><span class="prize-money-tbl">{!! !$competition->isFinished() ? "<em>-</em>" : ($overallPrize !== 0 ? $overallPrize." <em>تومان</em>" : "<em>ندارد</em>") !!}</span></td>
                    <td class="earn-points-tbl">
                        <div class="points-badge">
                            <span class="coin-value">{{ number_format($participant['points']) }}</span>
                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold">
                        </div>
                    </td>
                </tr>
            @endforeach
        </table>

        <div class="ranking-mobile-list">
            @foreach($overallRank as $participant)
                @php
                    $participantUser = $participant['participant']->user;
                @endphp
                <div class="ranking-mobile-row">
                    <div class="ranking-mobile-rank-player">
                        <div class="ranking-mobile-rank">
                            <span class="ranking-mobile-rank-num">{{ $loop->iteration }}</span>
                            <img class="ranking-mobile-rank-arrow" src="{{ asset('assets/img/arrow-rank-up.svg') }}" alt="">
                        </div>
                        <a class="ranking-mobile-player ranking-mobile-player-link" href="{{ $participantUser->url() }}" title="{{ $participant['participant']->displayName() }}">
                            <img class="ranking-mobile-avatar" src="{{ $participantUser->avatar() }}" alt="{{ $participant['participant']->displayName() }}" onerror="this.src='/assets/img/default.jpg'">
                            <div class="ranking-mobile-player-info">
                                <span class="ranking-mobile-player-name">
                                    @if($participantUser && method_exists($participantUser, 'tickIcon')){!! $participantUser->tickIcon() !!}@endif
                                    <bdi>{{ $participant['participant']->displayName() }}</bdi>
                                </span>
                                <span class="ranking-mobile-player-username">{{ '@' . ($participantUser->username ?? '') }}</span>
                            </div>
                        </a>
                    </div>
                    <div class="ranking-mobile-points">
                        <div class="ranking-mobile-points-badge">
                            <span>{{ number_format($participant['points']) }}</span>
                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{--
                @if(!$isInEliminationStep)
                @endif--}}

        @foreach($groupMatchesDetails as  $groupData)
            @php
                $GroupName     = $groupData["group_name"] ?? "";
                $GroupDeadLine = $groupData["end_time"] ?? "";
                $GroupMatches  = $groupData["matches"] ?? "";
                $rank_data  = $groupData["rank_data"] ?? [];
                $rank_data_by_participant_id =         array_column($rank_data,null ,"participant_id");
                $participants  = $groupData["participants"] ?? "";
                $DeadLineDate  = is_null($GroupDeadLine)? "-" : verta($GroupDeadLine)->format($dateFormat);

                /** @var \App\Models\Participant $participant */
            @endphp



            <div class="competition-stages__header">
                <span>جدول گروه  <ins class="competition-stages__lavel">{{ $GroupName }}</ins></span>
                <em class="competition-stages__date">{{$DeadLineDate}}</em>
            </div>

            <table class="ranking-tables">
                <tr>
                    <th>رتبه</th>
                    <th><span>نام بازیکن</span></th>
                    <th>دنبال کنندگان</th>
                    <th>برد</th>
                    <th>باخت</th>
                    <th>تساوی</th>
                    <th>تفاضل گل</th>
                    <th>جایزه</th>
                    <th> امتیاز</th>
                </tr>
                @foreach($participants as $participant)
                    <?php

                    $countOfGame     = $rank_data_by_participant_id[$participant->id]["countOfGame"]    ?? "";
                    $goalDifference  = $rank_data_by_participant_id[$participant->id]["goalDifference"] ?? 0;
                    $points          = $rank_data_by_participant_id[$participant->id]["points"]         ?? "";
                    $participantUser = $participant->participant;
                    $followersCount = method_exists($participantUser, 'countFollowers') ? $participantUser->countFollowers() : 0;

                    ?>

                <tr class="the-first-winners-tbl {{ $participant->pivot->allow_to_go_next_step ? 'ranking-row--qualified' : '' }}">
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
                                    {!! $participantUser->tickIcon() !!}
                                    <bdi>{{$participant->displayName()}}</bdi>
                                </a>
                            </span>
                        </td>
                        <td class="followers-count-tbl">{{$followersCount}}</td>
                        <td class="num-of-wins-tbl">{{$participant->countGroupingWins()}}</td>
                        <td class="num-oflosses-tbl">{{$participant->countGroupingLoses()}}</td>
                        <td class="num-of-draws-tbl">{{$participant->countGroupingDraws()}}</td>
                        <td class="goal-diff-tbl">{{ $goalDifference > 0 ? '+' . $goalDifference : $goalDifference }}</td>
                        <td><span class="prize-money-tbl">{!! !$competition->isFinished() ? "<em>-</em>" : (($prize = isset($overallPositions[$participant->id]) ? (int) data_get($rankingPrizes, $overallPositions[$participant->id].'.amount', 0) : 0) !== 0 ? $prize." <em>تومان</em>" : "<em>ندارد</em>") !!}</span></td>
                        <td class="earn-points-tbl">
                            <div class="points-badge">
                                <span class="coin-value">{{ number_format($points) }}</span>
                                <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold">
                            </div>
                        </td>
                    </tr>
                @endforeach
            </table>

            <div class="ranking-mobile-list">
                @foreach($participants as $participant)
                    @php
                        $participantUser = $participant->participant;
                        $groupPoints = $rank_data_by_participant_id[$participant->id]["points"] ?? "";
                    @endphp
                    <div class="ranking-mobile-row">
                        <div class="ranking-mobile-rank-player">
                            <div class="ranking-mobile-rank">
                                <span class="ranking-mobile-rank-num">{{ $loop->iteration }}</span>
                                <img class="ranking-mobile-rank-arrow" src="{{ asset('assets/img/arrow-rank-up.svg') }}" alt="">
                            </div>
                            <a class="ranking-mobile-player ranking-mobile-player-link" href="{{ $participantUser->url() }}" title="{{ $participant->displayName() }}">
                                <img class="ranking-mobile-avatar" src="{{ $participantUser->avatar() }}" alt="{{ $participant->displayName() }}" onerror="this.src='/assets/img/default.jpg'">
                                <div class="ranking-mobile-player-info">
                                    <span class="ranking-mobile-player-name">
                                        @if($participantUser && method_exists($participantUser, 'tickIcon')){!! $participantUser->tickIcon() !!}@endif
                                        <bdi>{{ $participant->displayName() }}</bdi>
                                    </span>
                                    <span class="ranking-mobile-player-username">{{ '@' . ($participantUser->username ?? '') }}</span>
                                </div>
                            </a>
                        </div>
                        <div class="ranking-mobile-points">
                            <div class="ranking-mobile-points-badge">
                                <span>{{ number_format($groupPoints) }}</span>
                                <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

        @endforeach




        @if($showSimpleTable=false)
            <table class="ranking-tables">
                <tr>
                    <th>رتبه</th>
                    <th><span>نام بازیکن</span></th>
                    <th>تعداد برد</th>
                    <th>تعداد باخت</th>
                    <th>تعداد تساوی</th>
                    <th>کسب امتیاز</th>
                    <th>جایزه</th>
                </tr>
                @foreach($participants as $participant)
                    <tr class="the-first-winners-tbl">
                        <td class="rank-number-tbl">{{$loop->iteration}}</td>
                        <td class="player-name-tbl">
                                                <span>
                                                    {!! $participant->participant->tickIcon() !!}
                                                    <a href="{{$participant->participant->url()}}" title="{{$participant->displayName()}}">
                                                        <img src="{{$participant->participant->avatar()}}" alt="{{$participant->displayName()}}" class="pic-player-tbl"  onerror="this.src='/assets/img/default.jpg'">
                                                    </a>
                                                      <a href="{{$participant->participant->url()}}" title="{{$participant->displayName()}}">
                                                        {{$participant->displayName()}}
                                                      </a>
                                                </span>
                        </td>
                        <td class="num-of-wins-tbl">{{$participant->countWins()}}</td>
                        <td class="num-oflosses-tbl">{{$participant->countLoses()}}</td>
                        <td class="num-of-draws-tbl">{{$participant->countDraws()}}</td>
                        <td class="earn-points-tbl">{{$participant->score()}}</td>
                        <td><span class="prize-money-tbl">{!! ($prize = $participant->prize()) !== 0?$prize." <em>تومان</em>":"<em>ندارد</em>" !!}</span></td>
                    </tr>
                @endforeach
            </table>
        @endif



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
