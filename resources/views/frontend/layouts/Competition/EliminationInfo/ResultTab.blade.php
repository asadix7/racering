<div data-tabc="apps-b2" data-parent="popular">
    @php
        if($competition->is_fake){
            $matches = App\Models\FakeMatch::where('competition_id',$competition->id)->get();
        }

        $resultSeasons = $matches->when($competition->HasStepAble(), function ($collection) {
            return $collection->groupBy(function ($match) {
                $step = (int) data_get($match, 'step', 0);

                return (bool) data_get($match, 'is_third_place', false)
                    ? "third-place-{$step}"
                    : "step-{$step}";
            });
        }, function ($collection) {
            return collect([$collection]);
        })->sortBy(function ($season) {
            $isThirdPlaceSeason = $season->contains(
                fn ($match) => (bool) data_get($match, 'is_third_place', false)
            );

            return $isThirdPlaceSeason
                ? PHP_INT_MAX
                : (int) data_get($season->first(), 'step', 0);
        })->values();

        $resultFinalSeasonIndex = $resultSeasons->keys()
            ->filter(fn ($index) => !$resultSeasons->get($index)->contains(
                fn ($match) => (bool) data_get($match, 'is_third_place', false)
            ))
            ->last();
    @endphp

    @if(!$competition->is_fake)

        @if($matches->count() > 0)
            <div class="rounds">
                @foreach($resultSeasons as $seasonIndex => $season)
                    @php
                        $isThirdPlaceSeason = $season->contains(
                            fn ($match) => (bool) data_get($match, 'is_third_place', false)
                        );
                        $isFinalSeason = !$isThirdPlaceSeason
                            && $season->count() === 1
                            && ($season->first()->isFinal() || $seasonIndex === $resultFinalSeasonIndex);
                    @endphp
                    @php $stageEnd = $season->first()->getEndTime(); @endphp
                    <section class="round-block">
                        <header class="round-heading">
                            <h2 class="round-title">
                                مرحله {{ $isFinalSeason ? 'فینال' : ($isThirdPlaceSeason ? 'رده‌بندی' : $season->first()->step) }}
                            </h2>
                            <p class="round-period">
                                {{ $stageEnd ? verta($stageEnd)->format('l j %B Y - H:i') : '- - -' }}
                            </p>
                        </header>

                        <div class="match-grid">
                            <x-tournament.resualt-tab.show-matches-of-season :season="$season" />
                        </div>
                    </section>
                @endforeach
            </div>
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

    @else

        @if($matches->count() > 0)
            <div class="rounds">
                @foreach($resultSeasons as $seasonIndex => $season)
                    @php
                        $isThirdPlaceSeason = $season->contains(
                            fn ($match) => (bool) data_get($match, 'is_third_place', false)
                        );
                        $isFinalSeason = !$isThirdPlaceSeason
                            && $season->count() === 1
                            && ((bool) data_get($season->first(), 'is_final', false) || $seasonIndex === $resultFinalSeasonIndex);
                    @endphp
                    @php $stageEnd = $competition->eliminationMatchesDeadLine()->where('step', $season->first()->step)->value('end_at'); @endphp
                    <section class="round-block">
                        <header class="round-heading">
                            <h2 class="round-title">
                                مرحله {{ $isFinalSeason ? 'فینال' : ($isThirdPlaceSeason ? 'رده‌بندی' : $season->first()->step) }}
                            </h2>
                            <p class="round-period">
                                {{ $stageEnd ? verta($stageEnd)->format('l j %B Y - H:i') : '- - -' }}
                            </p>
                        </header>

                        <div class="match-grid">
                            <x-tournament.resualt-tab.show-matches-of-season :season="$season" :competition="$competition" />
                        </div>
                    </section>
                @endforeach
            </div>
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

    @endif
</div>
