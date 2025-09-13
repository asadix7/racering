<div data-tabc="rankingTab" data-parent="popular">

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
                <th>بازی</th>
                <th>برد</th>
                <th>باخت</th>
                <th>تساوی</th>
                <th> امتیاز</th>
                <th> تفاضل</th>
            </tr>
            @foreach($overallRank as $participant)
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
                                        @if($participant['participant']->user->blueTick())
                                            <i class="icon-blue-tick {{$participant['participant']->user->blueTick() ? 'visible' : 'invisible'}}"></i>
                                        @endif
                                        <a href="{{$participant['participant']->user->url()}}" title="                                            {{$participant['participant']->user->displayName()}}
">
                                            <img src="{{$participant['participant']->user->avatar()}}" alt="                                            {{$participant['participant']->user->displayName()}}
" class="pic-player-tbl"  onerror="this.src='/assets/img/default.jpg'">
                                        </a>
                                          <a href="{{$participant['participant']->user->url()}}" title="                                            {{$participant['participant']->user->displayName()}}
">
                                            {{$participant['participant']->user->displayName()}}
                                          </a>
                                    </span>
                    </td>
                    <td class="num-of-wins-tbl">{{$participant['countOfGame']}}</td>
                    <td class="num-of-wins-tbl">{{$participant['participant']->countGroupingWins()}}</td>
                    <td class="num-oflosses-tbl">{{$participant['participant']->countGroupingLoses()}}</td>
                    <td class="num-of-draws-tbl">{{$participant['participant']->countGroupingDraws()}}</td>
                    <td class="earn-points-tbl">{{$participant['points']}}</td>
                    <td class="earn-points-tbl">{{$participant['goalDifference']}}</td>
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
                            <th>بازی</th>
                            <th>برد</th>
                            <th>باخت</th>
                            <th>تساوی</th>
                            <th> امتیاز</th>
                            <th> تفاضل</th>
                        </tr>
                        @foreach($participants as $participant)
                            <?php

                                $countOfGame     = $rank_data_by_participant_id[$participant->id]["countOfGame"]    ?? "";
                                $goalDifference  = $rank_data_by_participant_id[$participant->id]["goalDifference"] ?? "";
                                $points          = $rank_data_by_participant_id[$participant->id]["points"]         ?? "";

                            ?>

                            <tr  @if($participant->pivot->allow_to_go_next_step) style="background-color: #aae0aa;" @endif   class="the-first-winners-tbl">
                                <td class="rank-number-tbl">{{$loop->iteration}}</td>
                                <td class="player-name-tbl">
                                    <span>
{{--                                        @if($participant->participant->blueTick())--}}
                                            <i class="icon-blue-tick {{$participant->participant->blueTick() ? 'visible' : 'invisible'}}"></i>
                                        {{--@endif--}}
                                        <a href="{{$participant->participant->url()}}" title="{{$participant->displayName()}}">
                                            <img src="{{$participant->participant->avatar()}}" alt="{{$participant->displayName()}}" class="pic-player-tbl"  onerror="this.src='/assets/img/default.jpg'">
                                        </a>
                                          <a href="{{$participant->participant->url()}}" title="{{$participant->displayName()}}">
                                            {{$participant->displayName()}}
                                          </a>
                                    </span>
                                </td>
                                <td class="num-of-wins-tbl">{{$countOfGame}}</td>
                                <td class="num-of-wins-tbl">{{$participant->countGroupingWins()}}</td>
                                <td class="num-oflosses-tbl">{{$participant->countGroupingLoses()}}</td>
                                <td class="num-of-draws-tbl">{{$participant->countGroupingDraws()}}</td>
                                <td class="earn-points-tbl">{{$points}}</td>
                                <td class="earn-points-tbl">{{$goalDifference}}</td>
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
        <div class="alert-top-beraket">
            <span><i class="icon-alert-tiangle"></i>هنوز مسابقه ای قرار نگرفته</span>
        </div>
    @endif
</div>