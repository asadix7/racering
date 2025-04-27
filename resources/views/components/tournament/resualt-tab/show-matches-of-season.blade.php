
@if($season->isNotEmpty())
    @foreach($season as $match)
        @php
            $dateFormat = 'l d %B Y H:i';

            $DeadLineDate = is_null($match->start_at) ? "-" : verta($match->start_at)->format($dateFormat);


        @endphp

        <div class="competition-stages__participant px-2" style="flex-wrap: wrap; gap:10px;">
            @if($match->has_host())
                <div class="competition-stages__participant-right">
                    <a href="{{$match->host->participant->url()}}" title="{{$match->host->displayName()}}" class="competition-stages__participant-name">
                        {{$match->host->displayName()}}
                    </a>
                    <a href="{{$match->host->participant->url()}}" title="{{$match->host->displayName()}}">
                        <img src="{{$match->host->participant->avatar()}}" onerror="this.src='/assets/img/default.jpg'" alt="{{$match->host->displayName()}}" class="competition-stages__participant-pic">
                    </a>
                    <ins class="competition-stages__participant-score">{{$match->host_score}}</ins>
                </div>
            @endif
            @if($match->has_guest())
                <div class="competition-stages__participant-left">
                    <ins class="competition-stages__participant-score competition-stages__participant-score--two">{{$match->guest_score}}</ins>
                    <a href="{{$match->guest->participant->url()}}" title="{{$match->guest->displayName()}}">
                        <img src="{{$match->guest->participant->avatar()}}" onerror="this.src='/assets/img/default.jpg'" alt="{{$match->guest->displayName()}}" class="competition-stages__participant-pic competition-stages__participant-pic--pic-two">
                    </a>
                    <a href="{{$match->guest->participant->url()}}" title="{{$match->guest->displayName()}}" class="competition-stages__participant-name competition-stages__participant-name--name-two">
                        {{$match->guest->displayName()}}
                    </a>
                </div>
            @endif
            <div class="competition-stages__participant-left">
                <ins class="competition-stages__participant-score ">{{$DeadLineDate}}</ins>
            </div>

        </div>
    @endforeach
@endif

