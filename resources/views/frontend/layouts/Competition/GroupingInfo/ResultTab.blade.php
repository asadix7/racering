<div data-tabc="apps-b2" data-parent="popular">
    @php
        $dateFormat = 'l d %B Y H:i';
    @endphp

    @if(count($matches) > 0)
        <div class="rounds">
            @if($isInEliminationStep)

                @foreach($matches->when($competition->HasStepAble(), function ($query) {
                                 return $query->groupBy('step');
                             }) as $season)
                    @php
                        $matchCount = $season->count();
                        $gridClass = $matchCount === 1 ? 'single' : ($matchCount === 5 ? 'five' : '');
                    @endphp

                    <section class="round-block">
                        <header class="round-heading">
                            <h2 class="round-title">
                                مرحله {{ $season->first()->isFinal() ? 'فینال' : $season->first()->step }}
                            </h2>
                            <p class="round-period">
                                {{ verta($season->first()->created_at)->format('l d %B Y') }} - {{ verta($season->first()->created_at)->format('H:i') }}
                            </p>
                        </header>

                        <div class="match-grid {{ $gridClass }}">
                            <x-tournament.resualt-tab.show-matches-of-season :season="$season" />
                        </div>
                    </section>
                @endforeach

            @endif

            @foreach($groupMatchesDetails as $groupData)
                @php
                    $GroupName     = $groupData["group_name"] ?? "";
                    $GroupDeadLine = $groupData["end_time"] ?? "";
                    $GroupMatches  = $groupData["matches"] ?? "";
                    $participants  = $groupData["participants"] ?? "";
                    $DeadLineDate  = is_null($GroupDeadLine) ? "-" : verta($GroupDeadLine)->format($dateFormat);

                    $matchCount = is_countable($GroupMatches) ? count($GroupMatches) : 0;
                    $gridClass  = $matchCount === 1 ? 'single' : ($matchCount === 5 ? 'five' : '');

                    /** @var \App\Models\Participant $participant */
                @endphp

                <section class="round-block">
                    <header class="round-heading">
                        <h2 class="round-title">
                            بازی های گروه {{ $GroupName }}
                        </h2>
                        <p class="round-period">{{ $DeadLineDate }}</p>
                    </header>

                    <div class="match-grid {{ $gridClass }}">
                        <x-tournament.resualt-tab.show-matches-of-season :season="$GroupMatches" />
                    </div>
                </section>
            @endforeach

            @if(false)
                @foreach($matches as $groupId => $season)
                    @php
                        $GroupName    = $groupMatchesDetails[$groupId]["name"] ?? "";
                        $DeadLineDate = $groupMatchesDetails[$groupId]["time"] ?? "";
                    @endphp

                    <section class="round-block">
                        <header class="round-heading">
                            <h2 class="round-title">{{ $GroupName }}</h2>
                            <p class="round-period">{{ $DeadLineDate }}</p>
                        </header>

                        <div class="match-grid">
                            <x-tournament.resualt-tab.show-matches-of-season :season="$season" />
                        </div>
                    </section>
                @endforeach
            @endif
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
</div>
