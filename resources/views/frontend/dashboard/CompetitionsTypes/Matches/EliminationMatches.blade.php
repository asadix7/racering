{{-- Knockout matches tab (also the knockout stage of group competitions, $isGrouping).
     Figma 4947:281652: step chips 5418:59264, stage header + stats 5418:23812, table 5418:24141, empty 5063:283618. --}}
@php
    /** @var \App\Models\Competition\Competition $competition */
    $isGrouping = $isGrouping ?? false;
    $deadlines  = $eliminationMatchesDeadLine ?? [];
    $steps      = collect($matchesList);
    $current    = $steps->keys()->last();
    $buttons = [];
    if (!$isGrouping && $competition->canManage('draw')) {
        $buttons[] = ['label' => $competition->haveMatches() ? 'قرعه کشی دوباره' : 'قرعه کشی', 'action' => $competition->ShuffleActionType(), 'primary' => true, 'dice' => true, 'disabled' => !$competition->canShuffle()];
    }
    if (!$isGrouping && $competition->canManage('start_end')) {
        $buttons[] = ['label' => 'ثبت نتایج', 'action' => 'new-step', 'disabled' => !$competition->canMakeNewStep()];
    }
    // Knockout stage of a group competition: the header buttons live in the group box, so repeat them here at the bottom.
    $footButtons = $buttons;
    if ($isGrouping) {
        $footButtons = [];
        if ($competition->canManage('draw')) {
            $footButtons[] = ['label' => 'قرعه کشی چارت حذفی', 'action' => $competition->ShuffleActionType(), 'primary' => true, 'dice' => true, 'disabled' => !$competition->canShuffle()];
            $footButtons[] = ['label' => $competition->CompetitionGroups()->exists() ? 'گروه بندی دوباره' : 'گروه بندی', 'action' => 'makeGroups', 'disabled' => !$competition->canGrouping()];
        }
        if ($competition->canManage('start_end')) {
            $footButtons[] = ['label' => 'ثبت نتایج', 'action' => 'new-step', 'disabled' => !$competition->canMakeNewStep()];
        }
    }
    $statusOf = function ($matches) {
        if (!count($matches)) return 'در انتظار قرعه کشی';
        return $matches->every(fn ($m) => $m->isEnd()) ? 'پایان یافته' : 'در حال انجام';
    };
@endphp
<div class="matches-body mgt-stage" data-competition-type="{{ $competition->type }}" data-mgt-steps>
    @if($steps->count() > 1)
        <div class="mgt-chips" role="tablist" aria-label="مراحل مسابقه">
            @foreach($steps as $step => $matches)
                <button type="button" class="mgt-chipcard{{ $step === $current ? ' is-active' : '' }}" data-mgt-step="{{ $step }}" aria-pressed="{{ $step === $current ? 'true' : 'false' }}">
                    <strong>مرحله {{ $loop->iteration }}</strong>
                    <span>{{ count($matches) }} مسابقه</span>
                </button>
            @endforeach
        </div>
    @endif

    @forelse($steps as $step => $matches)
        @php
            $count = fn ($group) => $matches->filter(function ($m) use ($group) {
                $c = (int) $m->status;
                return match ($group) {
                    'pending' => $c === \App\Enums\MatchStatus::SCHEDULE_PENDING->value,
                    'ended'   => in_array($c, [\App\Enums\MatchStatus::FINISHED->value, \App\Enums\MatchStatus::CANCELED->value]),
                    default   => !in_array($c, [\App\Enums\MatchStatus::SCHEDULE_PENDING->value, \App\Enums\MatchStatus::FINISHED->value, \App\Enums\MatchStatus::CANCELED->value]),
                };
            })->count();
        @endphp
        <div class="mgt-stage__box" data-mgt-step-pane="{{ $step }}" {{ $step === $current ? '' : 'hidden' }}>
            <div class="mgt-stage__hero">
                @include('frontend.dashboard.CompetitionsTypes.Matches._stage-head', [
                    'title' => 'مرحله ' . $loop->iteration, 'chip' => $statusOf($matches), 'buttons' => $buttons,
                ])
                <div class="mgt-stage__info">
                    <div class="mgt-deadline">
                        <span class="mgt-deadline__label">
                            <span class="dl-ico" style="--s:16px;--ico:url('{{ asset('assets/img/icons/mgt-calendar-16.svg') }}')"></span>
                            زمان پایان مرحله
                        </span>
                        <span class="mgt-deadline__value">
                            <button type="button" class="mgt-icon-btn mgt-icon-btn--label set-time-grouping" data-id="set-time-grouping" aria-label="تعیین زمان پایان بازی های این مرحله" {{ $competition->canManage('set_time') ? '' : 'disabled' }}>
                                <img src="{{ asset('assets/img/icons/mgt-edit.svg') }}" alt="" width="16" height="16">
                                <span>{{ ($deadlines[$step] ?? false) ? 'تغییر زمان' : 'تعیین زمان' }}</span>
                            </button>
                            @if($deadlines[$step] ?? false)
                                <span>{{ verta($deadlines[$step])->format('Y/n/j') }}</span>
                                <span>{{ verta($deadlines[$step])->format('H:i') }}</span>
                            @else
                                <span class="mgt-deadline__none">تعیین نشده</span>
                            @endif
                        </span>
                    </div>
                    <div class="mgt-kpis">
                        @foreach([
                            ['icon' => 'assets/img/mgt-trophy.png', 'label' => 'کل مسابقات', 'value' => count($matches)],
                            ['icon' => 'assets/img/icons/mgt-tick-circle.svg', 'label' => 'پایان یافته', 'value' => $count('ended')],
                            ['icon' => 'assets/img/icons/mgt-clock.svg', 'label' => 'در حال برگزاری', 'value' => $count('running')],
                            ['icon' => 'assets/img/icons/mgt-timer.svg', 'label' => 'منتظر تعیین زمان', 'value' => $count('pending')],
                        ] as $kpi)
                            <div class="mgt-kpi">
                                <div class="mgt-kpi__text">
                                    <span class="mgt-kpi__icon"><img src="{{ asset($kpi['icon']) }}" alt="" width="20" height="20"></span>
                                    <span class="mgt-kpi__label">{{ $kpi['label'] }}</span>
                                </div>
                                <strong class="mgt-kpi__value">{{ $kpi['value'] }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="mgt-stage__body">
                @include('frontend.dashboard.CompetitionsTypes.Matches._table', ['matches' => $matches, 'filter' => true, 'timeMode' => 'default'])
            </div>
            @include('frontend.dashboard.CompetitionsTypes.Matches._stage-foot', ['buttons' => $footButtons])
        </div>
    @empty
        <div class="mgt-stage__box">
            <div class="mgt-stage__hero">
                @include('frontend.dashboard.CompetitionsTypes.Matches._stage-head', ['title' => 'مرحله ۱', 'chip' => $statusOf(collect()), 'buttons' => $buttons])
                @include('frontend.dashboard.CompetitionsTypes.Matches._empty', [
                    'title' => 'هیچ مسابقه ای وجود ندارد',
                    'text' => 'برای شروع مسابقه قرعه کشی انجام بدید',
                    'action' => (!$isGrouping && $competition->canManage('draw')) ? $competition->ShuffleActionType() : null,
                    'actionLabel' => 'قرعه کشی',
                    'disabled' => !$competition->canShuffle(),
                ])
            </div>
        </div>
    @endforelse
</div>

@stack('MatchTimeConversation')

<script>
    // Stage end time popup
    $(document).off('click.mgtStageTime').on('click.mgtStageTime', '.mgt-stage .set-time-grouping:not([data-info]):not([data-group-time])', function () {
        const popup = '#set-time';
        $(popup).html(`
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین زمان پایان بازی های این مرحله</h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        <form onsubmit="ajaxForm(this)" data-action="set-time" action="{{ route('dashboard.competitions.action', $competition->id) }}" method="POST">
                            <label>
                                زمان پایان بازی ها
                                <input class="pickedTime" type="hidden" name="start_at" value="">
                                <div id="timePicker"></div>
                            </label>
                            <div class="actions">
                                <button class="success" type="submit">تنظیم زمان</button>
                            </div>
                            <input type="hidden" name="match_id" value="set-time-grouping">
                        </form>
                    </div>
                </div>
            </div>`);
        mgtInlinePicker(popup);
        showPopup(popup);
    });
</script>
