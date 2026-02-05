
@if(!($season instanceof App\Models\FakeMatch))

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
                    <ins class="competition-stages__participant-score">
                        @if($match->has_guest()){{$match->host_score}}@endif
                    </ins>
                </div>
            @else
                    <div class="competition-stages__participant-right">
                        <a href="#" class="competition-stages__participant-name">
                            استراحت
                        </a>
                        <a href="#">
                            <img src="/assets/img/bye.jpeg" class="competition-stages__participant-pic">
                        </a>
                        <ins class="competition-stages__participant-score"></ins>

                    </div>
            @endif

        @if($match->has_guest())
                <div class="competition-stages__participant-left">
                    <ins class="competition-stages__participant-score competition-stages__participant-score--two">
                        @if($match->has_host()){{$match->guest_score}}@endif
                    </ins>
                    <a href="{{$match->guest->participant->url()}}" title="{{$match->guest->displayName()}}">
                        <img src="{{$match->guest->participant->avatar()}}" onerror="this.src='/assets/img/default.jpg'" alt="{{$match->guest->displayName()}}" class="competition-stages__participant-pic competition-stages__participant-pic--pic-two">
                    </a>
                    <a href="{{$match->guest->participant->url()}}" title="{{$match->guest->displayName()}}" class="competition-stages__participant-name competition-stages__participant-name--name-two">
                        {{$match->guest->displayName()}}
                    </a>
                </div>
                @else
                    <div class="competition-stages__participant-left">
                        <ins class="competition-stages__participant-score competition-stages__participant-score--two"></ins>
                        <a href="#" >
                            <img src="/assets/img/bye.jpeg"  class="competition-stages__participant-pic competition-stages__participant-pic--pic-two">
                        </a>
                        <a href="#" class="competition-stages__participant-name competition-stages__participant-name--name-two">
                            استراحت
                        </a>
                    </div>
                @endif
                <div class="competition-stages__participant-left">
                <ins class="competition-stages__participant-score mr-0 ">{{$DeadLineDate}}</ins>
            </div>

        </div>
    @endforeach
@endif
@else
    @if($season->isNotEmpty())
        @foreach($season as $match)
            @php
                $dateFormat = 'l d %B Y H:i';

                $DeadLineDate = is_null($match->start_at) ? "-" : verta($match->start_at)->format($dateFormat);


            @endphp

            <div class="competition-stages__participant px-2" style="flex-wrap: wrap; gap:10px;">
                    <div class="competition-stages__participant-right">
                        <a href="#" title="{{$match->host_name}}" class="competition-stages__participant-name">
                            {{$match->host_name}}
                        </a>
                        <a href="#" title="{{$match->host_name}}">
                            <img src="/assets/img/default.jpg" alt="{{$match->host_name}}" class="competition-stages__participant-pic">
                        </a>
                        <ins class="competition-stages__participant-score">
                            {{$match->host_score}}
                        </ins>
                    </div>


                    <div class="competition-stages__participant-left">
                        <ins class="competition-stages__participant-score competition-stages__participant-score--two">
                            {{$match->guest_score}}
                        </ins>
                        <a href="#" title="{{$match->guest_name}}">
                            <img src="/assets/img/default.jpg"  alt="{{$match->guest_name}}" class="competition-stages__participant-pic competition-stages__participant-pic--pic-two">
                        </a>
                        <a href="#" title="{{$match->guest_name}}" class="competition-stages__participant-name competition-stages__participant-name--name-two">
                            {{$match->guest_name}}
                        </a>
                    </div>

                <div class="competition-stages__participant-left">
                    <ins class="competition-stages__participant-score mr-0 ">{{$DeadLineDate}}</ins>
                </div>

            </div>
        @endforeach
    @endif
    @endif
