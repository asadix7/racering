<div data-tabc="rankingTab" data-parent="popular">
    @if( count($participants) > 0)
        <table class="ranking-tables">
            <tr>
                <th>رتبه</th>
                <th><span>نام بازیکن</span></th>
                <th> بازی</th>
                <th> برد</th>
                <th> باخت</th>
                <th> تساوی</th>
                <th> امتیاز</th>
                <th>تفاضل گل</th>
                <th>جایزه</th>
            </tr>
            @foreach($participants as $participant_item)
                @php
                /** @var \App\Models\Participant $participant */
                    $participant = $participant_item["participant"];
                @endphp
                <tr class="the-first-winners-tbl">
                    <td class="rank-number-tbl">{{$loop->iteration}}</td>
                    <td class="player-name-tbl">
                        <span>
{{--                            @if($participant->participant->blueTick())--}}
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
                    <td class="num-of-draws-tbl">{{$participant_item["countOfGame"]}}</td>

                    <td class="num-of-wins-tbl">{{$participant->countWins()}}</td>
                    <td class="num-oflosses-tbl">{{$participant->countLoses()}}</td>
                    <td class="num-of-draws-tbl">{{$participant->countDraws()}}</td>
                    <td class="earn-points-tbl">{{$participant_item["points"]}}</td>
                    <td class="earn-points-tbl">{{$participant_item["goalDifference"]}}</td>
                    <td><span class="prize-money-tbl">{!! ($prize = $participant->prize()) !== 0?$prize." <em>تومان</em>":"<em>ندارد</em>" !!}</span></td>
                </tr>
            @endforeach
        </table>

    @else
        <div class="alert-top-beraket">
            <span><i class="icon-alert-tiangle"></i>هنوز مسابقه ای قرار نگرفته</span>
        </div>
    @endif
</div>