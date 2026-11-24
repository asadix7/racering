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
        $bracketSteps = $matches->when($competition->HasStepAble(), function ($collection) {
            return $collection->groupBy(function ($match) {
                $step = (int) data_get($match, 'step', 0);

                return (bool) data_get($match, 'is_third_place', false)
                    ? "third-place-{$step}"
                    : "step-{$step}";
            })->map(fn ($stepMatches) => $stepMatches->sortBy('created_at'));
        }, function ($collection) {
            return collect([$collection]);
        })->sortBy(function ($stepMatches) {
            $isThirdPlaceStep = $stepMatches->contains(fn ($match) => (bool) data_get($match, 'is_third_place', false));

            return $isThirdPlaceStep ? PHP_INT_MAX : (int) data_get($stepMatches->first(), 'step', 0);
        })->values();

        $finalStepIndex = $bracketSteps->keys()
            ->filter(fn ($index) => !$bracketSteps->get($index)->contains(fn ($match) => (bool) data_get($match, 'is_third_place', false)))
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
        <div class="container">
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

                @foreach($bracketSteps as $stepIndex => $step)
                    @php
                        $isThirdPlaceStep = $step->contains(fn ($match) => (bool) data_get($match, 'is_third_place', false));
                        $hasExplicitFinal = method_exists($step->first(), 'isFinal') && $step->first()->isFinal();
                        $isFinalStep = !$isThirdPlaceStep && $step->count() === 1
                            && ($hasExplicitFinal || $stepIndex === $finalStepIndex);
                        $isSemiFinalStep = !$isFinalStep && !$isThirdPlaceStep && $stepIndex === $finalStepIndex - 1;
                    @endphp
                    <div class="{{ $isThirdPlaceStep ? 'step-third-place' : ($isFinalStep ? 'step-final' : ($isSemiFinalStep ? 'step-semi-final' : '')) }}">

                        <header>مرحله {{$isFinalStep ? 'فینال' : ($isThirdPlaceStep ? 'رده‌بندی' : number2string($loop->iteration))}}</header>
                        <ul>
                            @foreach($step as $match)
                                <li class="matchItem{{$isFinalStep ? ' final' : ($isThirdPlaceStep ? ' third-place' : ($isSemiFinalStep ? ' semi-final' : ''))}}{{$match->isRunning()?' playing':''}}" data-id="{{$match->id}}" data-number="{{$isThirdPlaceStep ? '' : $counter}}">
                                    <div class="match{{ !empty($match->winner) ? ' match--decided' : '' }}">
                                        @if($match->has_host())
                                            <div class="{{ $match->winner === $match->host_id ? ($isFinalStep ? 'winner-brackt final-winner rank-first' : ($isThirdPlaceStep ? 'winner-brackt rank-third' : 'winner-brackt')) : ($isFinalStep ? 'loser-brackt rank-second' : ($isThirdPlaceStep ? 'loser-brackt rank-fourth' : 'loser-brackt')) }} {{ $isFinalStep || $isThirdPlaceStep ? ($rankClasses[(int) $match->host->placement] ?? '') : '' }}">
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
                                            <div class="{{ $match->winner === $match->guest_id ? ($isFinalStep ? 'winner-brackt final-winner rank-first' : ($isThirdPlaceStep ? 'winner-brackt rank-third' : 'winner-brackt')) : ($isFinalStep ? 'loser-brackt rank-second' : ($isThirdPlaceStep ? 'loser-brackt rank-fourth' : 'loser-brackt')) }} {{ $isFinalStep || $isThirdPlaceStep ? ($rankClasses[(int) $match->guest->placement] ?? '') : '' }}">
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
    const draggableLeague = document.getElementById('draggable');
    let isDraggingLeague = false;
    let currentXLeague;
    let currentYLeague;
    let initialXLeague;
    let initialYLeague;

    if (draggableLeague && window.innerWidth > 991) {
        draggableLeague.addEventListener('mousedown', startDraggingLeague);
        currentXLeague = 0;
        currentYLeague = 0;
        draggableLeague.style.left = '0px';
        draggableLeague.style.top = '0px';
    }

    function startDraggingLeague(e) {
        initialXLeague = e.clientX - currentXLeague;
        initialYLeague = e.clientY - currentYLeague;
        isDraggingLeague = true;

        document.addEventListener('mousemove', dragLeague);
        document.addEventListener('mouseup', stopDraggingLeague);
    }

    function dragLeague(e) {
        if (isDraggingLeague) {
            e.preventDefault();
            currentXLeague = e.clientX - initialXLeague;
            currentYLeague = e.clientY - initialYLeague;
            draggableLeague.style.left = currentXLeague + 'px';
        }
    }

    function stopDraggingLeague() {
        isDraggingLeague = false;
        document.removeEventListener('mousemove', dragLeague);
    }
</script>

@section('script')
    <script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.env.js"></script>
    <script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.min.js"></script>
    <script>
        const token = $('meta[name=csrf-token]').attr('content');



        function legacyLeaguePrintBracket(){
            showLoader();
            const size = [400,600];
            let bracketWindow = window.open('', 'PRINT', `width=${size[0]},height=${size[1]},resizable=0`);
            bracketWindow.document.write(`<html>
                                            <head>
                                                ${document.querySelector('head').innerHTML}
                                                <style type="text/css" media="print">
                                                    @media print {
                                                        body {
                                                            print-color-adjust: exact;
                                                            -webkit-print-color-adjust: exact;
                                                        }
                                                    }
                                                    @page {
                                                        size:A4 landscape;
                                                        margin-left: 0px;
                                                        margin-right: 0px;
                                                        margin-top: 0px;
                                                        margin-bottom: 0px;
                                                        margin: 0;
                                                        print-color-adjust: exact;
                                                        -webkit-print-color-adjust: exact;
                                                    }
                                                </style>
                                            </head>
                                            <body class="print-bracket">
                                                <div class="tournament">
                                                    <div class="container">
                                                        <div class="head">
                                                            <div id="qrcode"></div>
                                                            <div class="competition-title"><a href="{{$competition->url()}}" title="{{$competition->title}}">{{$competition->title}}</a></div>
                                                        </div>
                                                        ${document.querySelector('.brackets').outerHTML}
                                                    </div>
                                                </div>
                                            </body>
                                        </html>`);
            bracketWindow.focus(); // necessary for IE >= 10*/
            const domListener = setInterval(function(){
                if (document.getElementsByClassName("print-bracket")){
                    try{
                        new QRCode(bracketWindow.document.getElementById('qrcode'), {
                            text: `{{$competition->url()}}`,
                            width: 128,
                            height: 128,
                            colorDark : "#000000",
                            colorLight : "#ffffff",
                            correctLevel : QRCode.CorrectLevel.H
                        });
                        closeLoader();
                        bracketWindow.print();
                        bracketWindow.document.close(); // necessary for IE >= 10
                        bracketWindow.close();
                    }catch (e){
                        //err
                    }
                    clearTimeout(domListener);
                }
            },300);
        }
    </script>
@endsection
