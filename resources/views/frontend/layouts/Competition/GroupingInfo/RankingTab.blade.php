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
        @endphp
        <table class="ranking-tables">
            <tr>
                <th>رتبه</th>
                <th><span>نام بازیکن</span></th>
                <th>دنبال کنندگان</th>
                <th>برد</th>
                <th>باخت</th>
                <th>تساوی</th>
                <th>جایزه</th>
                <th> امتیاز</th>
            </tr>
        @foreach($overallRank as $participant)
            @php
                $participantUser = $participant['participant']->user;
                $followersCount = method_exists($participantUser, 'countFollowers') ? $participantUser->countFollowers() : 0;
                $overallPrize = method_exists($participant['participant'], 'prize') ? $participant['participant']->prize() : 0;
            @endphp
            <!--                --><?php
                //
                //                $countOfGame     = $rank_data_by_participant_id[$participant['id']]["countOfGame"]    ?? "";
                //                $goalDifference  = $rank_data_by_participant_id[$participant['id']]["goalDifference"] ?? "";
                //                $points          = $rank_data_by_participant_id[$participant['id']]["points"]         ?? "";
                //
                //                ?>

                <tr class="the-first-winners-tbl">
                    <td class="rank-number-tbl">{{$loop->iteration}}</td>
                    <td class="player-name-tbl">
                                    <span>
                                        @if($participantUser->blueTick())
                                            <i class="icon-blue-tick {{$participantUser->blueTick() ? 'visible' : 'invisible'}}"></i>
                                        @endif
                                        <a href="{{$participantUser->url()}}" title="                                            {{$participantUser->displayName()}}
                                                ">
                                            <img src="{{$participantUser->avatar()}}" alt="                                            {{$participantUser->displayName()}}
                                                    " class="pic-player-tbl"  onerror="this.src='/assets/img/default.jpg'">
                                        </a>
                                          <a href="{{$participantUser->url()}}" title="                                            {{$participantUser->displayName()}}
                                                  ">
                                            {{$participantUser->displayName()}}
                                          </a>
                                    </span>
                    </td>
                    <td class="followers-count-tbl">{{$followersCount}}</td>
                    <td class="num-of-wins-tbl">{{$participant['participant']->countWins()}}</td>
                    <td class="num-oflosses-tbl">{{$participant['participant']->countLoses()}}</td>
                    <td class="num-of-draws-tbl">{{$participant['participant']->countDraws()}}</td>
                    <td><span class="prize-money-tbl">{!! $overallPrize !== 0 ? $overallPrize." <em>تومان</em>" : "<em>ندارد</em>" !!}</span></td>
                    <td class="earn-points-tbl">
                        <div class="points-badge">
                            <span class="coin-value">{{ number_format($participant['points']) }}</span>
                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold">
                        </div>
                    </td>
                </tr>
            @endforeach
        </table>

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
                    <th>جایزه</th>
                    <th> امتیاز</th>
                </tr>
                @foreach($participants as $participant)
                    <?php

                    $countOfGame     = $rank_data_by_participant_id[$participant->id]["countOfGame"]    ?? "";
                    $goalDifference  = $rank_data_by_participant_id[$participant->id]["goalDifference"] ?? "";
                    $points          = $rank_data_by_participant_id[$participant->id]["points"]         ?? "";
                    $participantUser = $participant->participant;
                    $followersCount = method_exists($participantUser, 'countFollowers') ? $participantUser->countFollowers() : 0;

                    ?>

                <tr class="the-first-winners-tbl {{ $participant->pivot->allow_to_go_next_step ? 'ranking-row--qualified' : '' }}">
                        <td class="rank-number-tbl">{{$loop->iteration}}</td>
                        <td class="player-name-tbl">
                                    <span>
{{--                                        @if($participant->participant->blueTick())--}}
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
                        <td class="num-of-wins-tbl">{{$participant->countGroupingWins()}}</td>
                        <td class="num-oflosses-tbl">{{$participant->countGroupingLoses()}}</td>
                        <td class="num-of-draws-tbl">{{$participant->countGroupingDraws()}}</td>
                        <td><span class="prize-money-tbl">{!! ($prize = $participant->prize()) !== 0 ? $prize." <em>تومان</em>" : "<em>ندارد</em>" !!}</span></td>
                        <td class="earn-points-tbl">
                            <div class="points-badge">
                                <span class="coin-value">{{ number_format($points) }}</span>
                                <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold">
                            </div>
                        </td>
                    </tr>
                @endforeach
            </table>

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
                                                    @if($participant->participant->blueTick())
                                                        <i class="icon-blue-tick"></i>
                                                    @endif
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
