<style>
    .competition-bracket-tab .match--decided .rank-first {
        border-right: 4px solid #EDB70C !important;
    }

    .competition-bracket-tab .match--decided .rank-second {
        border-right: 4px solid #B3C0CE !important;
    }

    .competition-bracket-tab .match--decided .rank-third {
        border-right: 4px solid #F19D55 !important;
    }

    .competition-bracket-tab .match--decided .rank-fourth {
        border-right: 4px solid #808080 !important;
    }
</style>
<div data-tabc="apps-b" data-parent="popular"
     class="competition-bracket-tab {{ (int) $competition->status === \App\Enums\CompetitionStatus::FINISHED ? 'competition-bracket-tab--finished' : '' }}">
    {{-- bracket Alerts --}}
    @php
        if($competition->is_fake){
            $matches = App\Models\FakeMatch::where('competition_id',$competition->id)->get();
        }

        $bracketSteps = $matches->when($competition->HasStepAble(), function ($collection) {
            return $collection->groupBy(function ($match) {
                $step = (int) data_get($match, 'step', 0);

                return (bool) data_get($match, 'is_third_place', false)
                    ? "third-place-{$step}"
                    : "step-{$step}";
            })->map(function ($stepMatches) {
                return $stepMatches->sortBy('created_at');
            });
        }, function ($collection) {
            return collect([$collection]);
        })->sortBy(function ($stepMatches) {
            $isThirdPlaceStep = $stepMatches->contains(fn ($match) => (bool) $match->is_third_place);

            return $isThirdPlaceStep ? PHP_INT_MAX : (int) ($stepMatches->first()->step ?? 0);
        })->values();

        // Older competitions could create the final without setting is_final
        // when the third-place match was created at the same time.
        $finalStepIndex = $bracketSteps->keys()
            ->filter(fn ($index) => !$bracketSteps->get($index)->contains(fn ($match) => (bool) $match->is_third_place))
            ->last();
    @endphp
    @if($matches->count() === 0)
        <div class="tournament-awards-figma__empty">
            <div class="tournament-awards-figma__empty-visual" aria-hidden="true">
                <img class="tournament-awards-figma__empty-layer" src="{{ asset('assets/img/tournament/background.svg') }}" alt="">
                <img class="tournament-awards-figma__empty-search" src="{{ asset('assets/img/tournament/search.svg') }}" alt="">
                <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--one" src="{{ asset('assets/img/tournament/lineOne.svg') }}" alt="">
                <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--two" src="{{ asset('assets/img/tournament/lineTwo.svg') }}" alt="">
            </div>
            <div class="tournament-awards-figma__empty-text">هنوز مسابقه ای وجود ندارد</div>
        </div>
    @else
    @if($competition->status === 1)
    <div class="alert-top-beraket">
        <span><i class="icon-alert-tiangle"></i>این براکت پیش نمایش است و تا زمان شروع مسابقات قابل تغییر است .</span>
        <i class="icon-close close-alert-beraket"></i>
    </div>
    @endif
    @endif
    @if($matches->count() > 0)
    <div class="container" >
        <div class="competition-bracket-tab__stage-switch" hidden></div>
        <div class="brackets" id="draggable" style="cursor: move;user-select:none;position: relative;">
            @php
                $counter = 1;
                $rankClasses = [
                    1 => 'rank-first',
                    2 => 'rank-second',
                    3 => 'rank-third',
                    4 => 'rank-fourth',
                ];
            @endphp

            @if($competition->is_fake)
                @foreach($bracketSteps as $stepIndex => $step)
                    @php
                        $isThirdPlaceStep = $step->contains(fn ($match) => (bool) $match->is_third_place);
                        $isFinalStep = !$isThirdPlaceStep && $step->count() === 1
                            && ((bool) $step->first()->is_final || $stepIndex === $finalStepIndex);
                        $isSemiFinalStep = !$isFinalStep && !$isThirdPlaceStep && $stepIndex === $finalStepIndex - 1;
                    @endphp
                    <div class="{{ $isThirdPlaceStep ? 'step-third-place' : ($isFinalStep ? 'step-final' : ($isSemiFinalStep ? 'step-semi-final' : '')) }}">

                        <header>مرحله {{$isFinalStep ? 'فینال' : ($isThirdPlaceStep ? 'رده‌بندی' : number2string($loop->iteration))}}</header>
                        <ul>
                            @foreach($step as $match)
                                <li class="matchItem{{$isFinalStep ? ' final' : ($match->is_third_place ? ' third-place' : ($isSemiFinalStep ? ' semi-final' : ''))}}" data-id="{{$match->id}}" data-number="{{$match->is_third_place ? '' :$counter}}">
                                    <div class="match{{ !empty($match->winner) ? ' match--decided' : '' }}">

                                        <div class="{{ $match->winner === $match->host_name ? ($isFinalStep ? 'winner-brackt final-winner rank-first' : ($match->is_third_place ? 'winner-brackt rank-third' : 'winner-brackt')) : ($isFinalStep ? 'loser-brackt rank-second' : ($match->is_third_place ? 'loser-brackt rank-fourth' : 'loser-brackt')) }}">
                                            <div class="team-info">
                                                <span class="team-name">{{$match->host_name}}</span>
                                            </div>
                                            <span class="score">{{$match->host_score}}</span>
                                        </div>

                                        <div class="{{ $match->winner === $match->guest_name ? ($isFinalStep ? 'winner-brackt final-winner rank-first' : ($match->is_third_place ? 'winner-brackt rank-third' : 'winner-brackt')) : ($isFinalStep ? 'loser-brackt rank-second' : ($match->is_third_place ? 'loser-brackt rank-fourth' : 'loser-brackt')) }}">
                                            <div class="team-info">
                                                <span class="team-name">{{$match->guest_name}}</span>
                                            </div>
                                            <span class="score">{{$match->guest_score}}</span>
                                        </div>
                                    </div>
                                </li>
                                @php $counter++; @endphp
                            @endforeach
                        </ul>
                    </div>
                @endforeach

            @else

                @foreach($bracketSteps as $stepIndex => $step)
                    @php
                        $isThirdPlaceStep = $step->contains(fn ($match) => (bool) $match->is_third_place);
                        $isFinalStep = !$isThirdPlaceStep && $step->count() === 1
                            && ($step->first()->isFinal() || $stepIndex === $finalStepIndex);
                        $isSemiFinalStep = !$isFinalStep && !$isThirdPlaceStep && $stepIndex === $finalStepIndex - 1;
                    @endphp
                    <div class="{{ $isThirdPlaceStep ? 'step-third-place' : ($isFinalStep ? 'step-final' : ($isSemiFinalStep ? 'step-semi-final' : '')) }}">

                        <header>مرحله {{$isFinalStep ? 'فینال' : ($isThirdPlaceStep ? 'رده‌بندی' : number2string($loop->iteration))}}</header>
                        <ul>
                            @foreach($step as $match)
                                <li class="matchItem{{$isFinalStep ? ' final' : ($match->is_third_place ? ' third-place' : ($isSemiFinalStep ? ' semi-final' : ''))}}{{$match->isRunning()?' playing':''}}" data-id="{{$match->id}}" data-number="{{$match->is_third_place ? '' :$counter}}">
                                    <div class="match{{ !empty($match->winner) ? ' match--decided' : '' }}">

                                        @if($match->has_host())
                                            <div class="{{ $match->winner === $match->host_id ? ($isFinalStep ? 'winner-brackt final-winner rank-first' : ($match->is_third_place ? 'winner-brackt rank-third' : 'winner-brackt')) : ($isFinalStep ? 'loser-brackt rank-second' : ($match->is_third_place ? 'loser-brackt rank-fourth' : 'loser-brackt')) }} {{ $isFinalStep || in_array((int) $match->host->placement, [3, 4], true) ? ($rankClasses[(int) $match->host->placement] ?? '') : '' }}">
                                                <div class="team-info">
                                                    <img src="{{$match->host->participant->avatar('xs')}}" class="pic-abator-braket" alt="{{$match->host->displayName()}}" onerror="this.src='/assets/img/default.jpg'">
                                                    <span class="team-name">{{$match->host->displayName()}}</span>
                                                </div>
                                                <span class="score">{{$match->host_score}}</span>
                                            </div>
                                        @else
                                            <div class="match-bye">
                                                <span>استراحت</span>
                                            </div>
                                        @endif

                                        @if($match->has_guest())
                                            <div class="{{ $match->winner === $match->guest_id ? ($isFinalStep ? 'winner-brackt final-winner rank-first' : ($match->is_third_place ? 'winner-brackt rank-third' : 'winner-brackt')) : ($isFinalStep ? 'loser-brackt rank-second' : ($match->is_third_place ? 'loser-brackt rank-fourth' : 'loser-brackt')) }} {{ $isFinalStep || in_array((int) $match->guest->placement, [3, 4], true) ? ($rankClasses[(int) $match->guest->placement] ?? '') : '' }}">
                                                <div class="team-info">
                                                    <img src="{{$match->guest->participant->avatar('xs')}}" class="pic-abator-braket" alt="{{$match->guest->displayName()}}" onerror="this.src='/assets/img/default.jpg'">
                                                    <span class="team-name">{{$match->guest->displayName()}}</span>
                                                </div>
                                                <span class="score">{{$match->guest_score}}</span>
                                            </div>
                                        @else
                                            <div class="match-bye">
                                                <span>استراحت</span>
                                            </div>
                                        @endif

                                        @if($match->isRunning())
                                            <i class="icon-eleman1 online-play" title="در حال برگزاری"></i>
                                        @endif
                                    </div>
                                </li>
                                @php $counter++; @endphp
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
    @endif
</div>
<script>
    (function () {
        document.querySelectorAll('.competition-bracket-tab').forEach(function (container) {
            if (container.dataset.stageSwitchInitialized === 'true') {
                return;
            }

            container.dataset.stageSwitchInitialized = 'true';

            var switcher = container.querySelector('.competition-bracket-tab__stage-switch');
            var panels = Array.from(container.querySelectorAll('.brackets > div'));

            // On mobile, the CSS only shows the active stage. Initialize even
            // when the bracket currently contains just the first round.
            if (!switcher || panels.length === 0) {
                return;
            }

            var syncStagePanels = function (activeIndex) {
                var isMobile = window.innerWidth <= 991;

                panels.forEach(function (panel, index) {
                    var isActive = index === activeIndex;

                    panel.classList.toggle('is-active', !isMobile || isActive);
                    panel.toggleAttribute('hidden', isMobile && !isActive);
                });

                switcher.hidden = !isMobile;

                Array.from(switcher.querySelectorAll('.competition-bracket-tab__stage-button')).forEach(function (button, index) {
                    var isActive = index === activeIndex;

                    button.classList.toggle('is-active', isActive);
                    button.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });
            };

            panels.forEach(function (panel, index) {
                var header = panel.querySelector('header');
                var button = document.createElement('button');

                button.type = 'button';
                button.className = 'competition-bracket-tab__stage-button';
                button.textContent = header ? header.textContent.trim() : 'مرحله ' + (index + 1);
                button.setAttribute('role', 'tab');
                button.addEventListener('click', function () {
                    syncStagePanels(index);
                });

                switcher.appendChild(button);
            });

            syncStagePanels(0);

            window.addEventListener('resize', function () {
                var activeButtonIndex = Array.from(switcher.querySelectorAll('.competition-bracket-tab__stage-button')).findIndex(function (button) {
                    return button.classList.contains('is-active');
                });

                syncStagePanels(activeButtonIndex === -1 ? 0 : activeButtonIndex);
            });
        });
    })();
</script>
<script>
    // JavaScript to handle dragging
    // Wrapped so tournament-live.js can run it again after replacing the bracket.
    (function bracketDragInit() {
        const draggable = document.getElementById('draggable');
        let isDragging = false;
        let currentX;
        let currentY;
        let initialX;
        let initialY;

        if (draggable && window.innerWidth > 991) {
            draggable.addEventListener('mousedown', startDragging);
            currentX = 0;
            currentY = 0;
            draggable.style.left = '0px';
            draggable.style.top = '0px';
        }

        function startDragging(e) {
            initialX = e.clientX - currentX;
            initialY = e.clientY - currentY;
            isDragging = true;

            // Add event listeners for dragging and stopping
            document.addEventListener('mousemove', drag);
            document.addEventListener('mouseup', stopDragging);
        }

        function drag(e) {
            if (isDragging) {
                e.preventDefault(); // Prevent default behaviors like text selection
                currentX = e.clientX - initialX;
                currentY = e.clientY - initialY;

                // Update the element's position
                draggable.style.left = currentX + 'px';
                // draggable.style.top = currentY + 'px';
            }
        }

        function stopDragging() {
            isDragging = false;
            // Remove event listeners when dragging stops
            document.removeEventListener('mousemove', drag);
            // document.removeEventListener('mouseup', stopDragging);
        }
    })();
</script>
