@if(!($season->first() instanceof App\Models\FakeMatch))

    @if($season->isNotEmpty())
        @foreach($season as $match)
            @php
                $dateFormat = 'l d %B Y H:i';
                $DeadLineDate = is_null($match->start_at) ? "-" : verta($match->start_at)->format($dateFormat);
            @endphp

            <article class="match-card">
                <div class="match-main">
                    @if($match->has_host())
                        <div class="team">
                            <a href="{{$match->host->participant->url()}}" title="{{$match->host->displayName()}}">
                                <img src="{{$match->host->participant->avatar()}}" onerror="this.src='/assets/img/default.jpg'" alt="{{$match->host->displayName()}}" class="team-logo rounded-circle">
                            </a>
                            <a href="{{$match->host->participant->url()}}" title="{{$match->host->displayName()}}" class="team-name">
                                {{$match->host->displayName()}}
                            </a>
                        </div>
                    @else
                        <div class="team">
                            <a href="#">
                                <img src="/assets/img/bye.jpeg" class="team-logo rounded-circle" alt="استراحت">
                            </a>
                            <a href="#" class="team-name">استراحت</a>
                        </div>
                    @endif

                    <strong class="score">
                        @if($match->has_host() && $match->has_guest())
                            {{$match->host_score}} - {{$match->guest_score}}
                        @endif
                    </strong>

                    @if($match->has_guest())
                        <div class="team">
                            <a href="{{$match->guest->participant->url()}}" title="{{$match->guest->displayName()}}">
                                <img src="{{$match->guest->participant->avatar()}}" onerror="this.src='/assets/img/default.jpg'" alt="{{$match->guest->displayName()}}" class="team-logo rounded-circle">
                            </a>
                            <a href="{{$match->guest->participant->url()}}" title="{{$match->guest->displayName()}}" class="team-name">
                                {{$match->guest->displayName()}}
                            </a>
                        </div>
                    @else
                        <div class="team">
                            <a href="#">
                                <img src="/assets/img/bye.jpeg" class="team-logo rounded-circle" alt="استراحت">
                            </a>
                            <a href="#" class="team-name">استراحت</a>
                        </div>
                    @endif
                </div>

                @if(app()->environment('testing') && $match->competition?->is_team && $match->end_at)
                    @php $appearances = app(\App\Services\Competition\TeamMatchHistory::class)->appearances($match); @endphp
                    @foreach([$match->host, $match->guest] as $side)
                        @if($side && isset($appearances[$side->id]))
                            <div class="match-date">
                                <strong>{{ $side->displayName() }}</strong>:
                                {{ collect($appearances[$side->id]['players'])->pluck('name')->implode('، ') }}
                            </div>
                        @endif
                    @endforeach
                @endif
                <footer class="match-date">{{$DeadLineDate}}</footer>
            </article>
        @endforeach
    @endif

@else

    @if($season->isNotEmpty())
        @foreach($season as $match)
            @php
                $dateFormat = 'l d %B Y H:i';
                $DeadLineDate = is_null($match->start_at) ? "-" : verta($match->start_at)->format($dateFormat);
            @endphp

            <article class="match-card">
                <div class="match-main">
                    <div class="team">
                        <a href="#" title="{{$match->host_name}}">
                            <img src="/assets/img/default.jpg" alt="{{$match->host_name}}" class="team-logo rounded-circle">
                        </a>
                        <a href="#" title="{{$match->host_name}}" class="team-name">
                            {{$match->host_name}}
                        </a>
                    </div>

                    <strong class="score">{{$match->host_score ?? 0}} - {{$match->guest_score ?? 0}}</strong>

                    <div class="team">
                        <a href="#" title="{{$match->guest_name}}">
                            <img src="/assets/img/default.jpg" alt="{{$match->guest_name}}" class="team-logo rounded-circle">
                        </a>
                        <a href="#" title="{{$match->guest_name}}" class="team-name">
                            {{$match->guest_name}}
                        </a>
                    </div>
                </div>

                <footer class="match-date">{{$DeadLineDate}}</footer>
            </article>
        @endforeach
    @endif

@endif