<div data-tabc="apps-b2" data-parent="popular">
    @if( count($matches) > 0)

        @foreach($matches as $season)
            @php

                $weekName =$season->first()->leagueWeeks->week ;
                $weekDeadLine = $season->first()->leagueWeeks->end_at ;

                $DeadLineDate = is_null($weekDeadLine)? "-" : verta($season->first()->leagueWeeks->end_at)->format('l n %B Y');
                $DeadLineTime = is_null($weekDeadLine)? "-" : verta($season->first()->leagueWeeks->end_at)->format('H:i');

            @endphp


            <div class="competition-stages">
                <div class="competition-stages__header">
                    <span>هفته <ins class="competition-stages__lavel">{{ $weekName }}</ins></span>
                    <em class="competition-stages__date">{{$DeadLineDate}}</em>
                    <em class="competition-stages__watch">{{$DeadLineTime}}</em>
                </div>


                <x-tournament.resualt-tab.show-matches-of-season  :season="$season" />

            </div>
        @endforeach

    @else
        <div class="alert-top-beraket">
            <span><i class="icon-alert-tiangle"></i>هنوز مسابقه ای قرار نگرفته</span>
        </div>
    @endif
</div>