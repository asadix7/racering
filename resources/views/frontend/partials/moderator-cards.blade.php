@forelse($players as $player)
    <x-moderator-card
        :user="$player"
        :is-following="has_like($player, true)"
        :primary-game="optional($player->gameSkills(1)->first())->name('en')"
        :placement="$player->placement()"
        :rating="$player->rateAverage()"
        :votes="$player->rateCount()"
    />
    @if($loop->iteration === 8 && $suggestedCompetitions->isNotEmpty())
        <section class="mods-suggested">
            <h2 class="mods-suggested__title">مسابقات پیشنهادی</h2>
            <div class="swiper mods-suggested__slider">
                <div class="swiper-wrapper">
                    @foreach($suggestedCompetitions as $competition)
                        <div class="swiper-slide">
                            <x-competition-card :competition="$competition" />
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@empty
    <div class="mods-empty">مجری ای یافت نشد</div>
@endforelse
