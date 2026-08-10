<div data-tabc="apps-b2" data-parent="popular">
    @if(count($matches) > 0)

        @foreach($matches as $season)
            @php
                $weekName     = $season->first()->leagueWeeks->week;
                $weekDeadLine = $season->first()->leagueWeeks->end_at;

                $DeadLineDate = is_null($weekDeadLine) ? "-" : verta($season->first()->leagueWeeks->end_at)->format('l n %B Y');
                $DeadLineTime = is_null($weekDeadLine) ? "-" : verta($season->first()->leagueWeeks->end_at)->format('H:i');

                $matchCount = $season->count();
                $gridClass  = $matchCount === 1 ? 'single' : ($matchCount === 5 ? 'five' : '');
            @endphp

            <section class="round-block">
                <header class="round-heading">
                    <h2 class="round-title">
                        هفته {{ $weekName }}
                    </h2>
                    <p class="round-period">{{ $DeadLineDate }} - {{ $DeadLineTime }}</p>
                </header>

                <div class="match-grid {{ $gridClass }}">
                    <x-tournament.resualt-tab.show-matches-of-season :season="$season" />
                </div>
            </section>
        @endforeach

    @else
        <div class="alert-top-beraket">
            <span><i class="icon-alert-tiangle"></i>هنوز مسابقه ای قرار نگرفته</span>
        </div>
    @endif
</div>