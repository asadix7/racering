<div data-tabc="rankingTab" data-parent="popular" class="competition-ranking-skin">
    @if( count($participants) > 0)
        <table class="ranking-tables">
            <tr>
                <th>رتبه</th>
                <th><span>نام بازیکن</span></th>
                <th>دنبال کنندگان</th>
                <th> برد</th>
                <th> باخت</th>
                <th> تساوی</th>
                <th>جایزه</th>
                <th> امتیاز</th>
            </tr>
            @foreach($participants as $participant_item)
                @php
                /** @var \App\Models\Participant $participant */
                    $participant = $participant_item["participant"];
                    $participantUser = $participant->participant;
                    $followersCount = method_exists($participantUser, 'countFollowers') ? $participantUser->countFollowers() : 0;
                @endphp
                <tr class="the-first-winners-tbl">
                    <td class="rank-number-tbl">{{$loop->iteration}}</td>
                    <td class="player-name-tbl">
                        <span>
{{--                            @if($participant->participant->blueTick())--}}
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
                            <span class="coin-value">{{ number_format($participant_item["points"]) }}</span>
                            <img src="{{ asset('assets/img/gold.svg') }}" alt="Gold">
                        </div>
                    </td>
                </tr>
            @endforeach
        </table>

    @else
        <div class="alert-top-beraket">
            <span><i class="icon-alert-tiangle"></i>هنوز مسابقه ای قرار نگرفته</span>
        </div>
    @endif
</div>
