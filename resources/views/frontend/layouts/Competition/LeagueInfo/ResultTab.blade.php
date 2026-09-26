<div data-tabc="apps-b2" data-parent="popular">
    @php
        // Read the `step` column directly: LeagueMatch has no such column but defines a step()
        // method, so data_get()/magic access would try to resolve it as a relationship and throw.
        $matchStep = fn ($match) => $match instanceof \Illuminate\Database\Eloquent\Model
            ? ($match->getAttributes()['step'] ?? null)
            : data_get($match, 'step');

        $resultSeasons = collect($matches)->sortBy(function ($season) use ($matchStep) {
            $isThirdPlaceSeason = $season->contains(
                fn ($match) => (bool) data_get($match, 'is_third_place', false)
            );

            if ($isThirdPlaceSeason) {
                return PHP_INT_MAX;
            }

            return (int) ($matchStep($season->first()) ?? data_get($season->first(), 'leagueWeeks.week', 0));
        })->values();

        $resultFinalSeasonIndex = $resultSeasons->keys()
            ->filter(fn ($index) => !$resultSeasons->get($index)->contains(
                fn ($match) => (bool) data_get($match, 'is_third_place', false)
            ))
            ->last();
    @endphp

    @if(count($matches) > 0)

        @foreach($resultSeasons as $seasonIndex => $season)
            @php
                $firstMatch = $season->first();
                $weekName = data_get($firstMatch, 'leagueWeeks.week');
                $weekDeadLine = data_get($firstMatch, 'leagueWeeks.end_at');
                $isThirdPlaceSeason = $season->contains(
                    fn ($match) => (bool) data_get($match, 'is_third_place', false)
                );
                $hasExplicitFinal = method_exists($firstMatch, 'isFinal')
                    ? $firstMatch->isFinal()
                    : (bool) data_get($firstMatch, 'is_final', false);
                $isStepBasedSeason = !is_null($matchStep($firstMatch));
                $isFinalSeason = !$isThirdPlaceSeason
                    && $isStepBasedSeason
                    && $season->count() === 1
                    && ($hasExplicitFinal || $seasonIndex === $resultFinalSeasonIndex);

                $DeadLineDate = is_null($weekDeadLine) ? "-" : verta($weekDeadLine)->format('l n %B Y');
                $DeadLineTime = is_null($weekDeadLine) ? "-" : verta($weekDeadLine)->format('H:i');
            @endphp

            <section class="round-block">
                <header class="round-heading">
                    <h2 class="round-title">
                        @if($isFinalSeason)
                            مرحله فینال
                        @elseif($isThirdPlaceSeason)
                            مرحله رده‌بندی
                        @else
                            هفته {{ $weekName }}
                        @endif
                    </h2>
                    <p class="round-period">{{ $DeadLineDate }} - {{ $DeadLineTime }}</p>
                </header>

                <div class="match-grid">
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
