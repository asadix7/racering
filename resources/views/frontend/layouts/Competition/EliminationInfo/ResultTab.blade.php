<div data-tabc="apps-b2" data-parent="popular">
    @php
        if($competition->is_fake){
            $matches = App\Models\FakeMatch::where('competition_id',$competition->id)->get();
        }
    @endphp

    @if(!$competition->is_fake)

        @if($matches->count() > 0)
            <div class="rounds">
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
                                مرحله {{ $season->first()->isFinal() ? 'فینال' : ($season->first()->is_third_place ? 'رده‌بندی' : $season->first()->step) }}
                            </h2>
                            <p class="round-period">
                                {{ verta($season->first()->created_at)->format('l n %B Y') }} - {{ verta($season->first()->created_at)->format('H:i') }}
                            </p>
                        </header>

                        <div class="match-grid {{ $gridClass }}">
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
                                مرحله {{ $season->first()->is_final ? 'فینال' : ($season->first()->is_third_place ? 'رده‌بندی' : $season->first()->step) }}
                            </h2>
                            <p class="round-period">
                                {{ verta($season->first()->created_at)->format('l n %B Y') }} - {{ verta($season->first()->created_at)->format('H:i') }}
                            </p>
                        </header>

                        <div class="match-grid {{ $gridClass }}">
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