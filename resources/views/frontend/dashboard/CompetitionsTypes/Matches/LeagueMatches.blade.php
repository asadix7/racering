{{-- League matches tab. Figma 5480:216420 (empty 5480:219144, full 5480:221420). --}}
@php
    /** @var \App\Models\Competition\Competition $competition */
    $rankColors = [1 => 'gold', 2 => 'silver', 3 => 'bronze'];
    $firstWeek  = count($leagueWeeks) ? $leagueWeeks->first() : null;
    $ordinals   = ['', 'اول', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم', 'هفتم', 'هشتم', 'نهم', 'دهم', 'یازدهم', 'دوازدهم', 'سیزدهم', 'چهاردهم', 'پانزدهم', 'شانزدهم', 'هفدهم', 'هجدهم', 'نوزدهم', 'بیستم'];
    $leagueButtons = [];
    if ($competition->canManage('draw')) {
        $leagueButtons[] = ['label' => $competition->haveMatches() ? 'قرعه کشی و هفته بندی دوباره' : 'قرعه کشی و هفته بندی', 'action' => 'drawLeague', 'primary' => true, 'dice' => true, 'disabled' => !$competition->canDrawing()];
    }
    if ($competition->canManage('start_end')) {
        $leagueButtons[] = ['label' => 'ثبت و اتمام لیگ', 'action' => 'new-step', 'disabled' => !$competition->canMakeNewStep()];
    }
@endphp
<div class="matches-body mgt-stage" data-competition-type="{{ $competition->type }}">
    <div class="mgt-stage__box">
        <div class="mgt-stage__hero">
            @include('frontend.dashboard.CompetitionsTypes.Matches._stage-head', [
                'title'   => 'جدول تیم‌های حاضر',
                'chip'    => @$competition->status()['name'],
                'buttons' => $leagueButtons,
            ])

            @if(count($participants) > 0)
                <div class="mgt-standings">
                    <div class="mgt-standings__head">
                        <span class="mgt-st--rank">رتبه</span>
                        <span class="mgt-st--team">تیم</span>
                        <span class="mgt-st--num">تعداد بازی</span>
                        <span class="mgt-st--num">برد</span>
                        <span class="mgt-st--num">باخت</span>
                        <span class="mgt-st--num">تساوی</span>
                        <span class="mgt-st--points">امتیاز</span>
                        <span class="mgt-st--num">تفاضل گل</span>
                    </div>
                    @foreach($participants as $participant)
                        @php
                            /** @var \App\Models\Participant $pm */
                            $pm = $participant['participant'];
                            $gd = (int) $participant['goalDifference'];
                            $registered = $pm && $pm->isRegistered();
                        @endphp
                        <div class="mgt-standings__row{{ isset($rankColors[$loop->iteration]) ? ' is-' . $rankColors[$loop->iteration] : '' }}">
                            <span class="mgt-st--rank">{{ $loop->iteration }}</span>
                            <span class="mgt-st--team">
                                <img src="{{ $registered ? $pm->participant->avatar('xs') : asset('assets/img/default.jpg') }}" alt="" onerror="this.src='/assets/img/default.jpg'">
                                {{ \Illuminate\Support\Str::limit($participant['Name'], 24) }}
                            </span>
                            <span class="mgt-st--num">{{ $participant['countOfGame'] }}</span>
                            <span class="mgt-st--num">{{ $pm ? $pm->countWins() : 0 }}</span>
                            <span class="mgt-st--num">{{ $pm ? $pm->countLoses() : 0 }}</span>
                            <span class="mgt-st--num">{{ $pm ? $pm->countDraws() : 0 }}</span>
                            <span class="mgt-st--points">
                                <span class="mgt-score mgt-score--auto">
                                    <img src="{{ asset('assets/img/icons/mgt-medal-gold.svg') }}" alt="" width="17" height="17">
                                    {{ $participant['points'] }}
                                </span>
                            </span>
                            <span class="mgt-st--num" dir="ltr">{{ $gd > 0 ? '+' . $gd : $gd }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                @include('frontend.dashboard.CompetitionsTypes.Matches._empty', [
                    'title' => 'لیگ تشکیل نشده است',
                    'text' => 'برای شروع مسابقه قرعه کشی انجام بدید',
                    'action' => $competition->canManage('draw') ? 'drawLeague' : null,
                    'actionLabel' => 'قرعه کشی و هفته بندی',
                    'disabled' => !$competition->canDrawing(),
                ])
            @endif
        </div>

        @if($firstWeek)
            <div class="mgt-stage__body">
                <div class="mgt-stage__label">
                    <h4>هفته‌ها</h4>
                    <p>کل بازی ها در {{ count($leagueWeeks) }} هفته و هر هفته شامل {{ intdiv(count($participants), 2) }} بازی است.</p>
                </div>
                <div class="mgt-chips mgt-chips--weeks" role="tablist" aria-label="هفته‌های لیگ">
                    @foreach($leagueWeeks as $leagueWeek)
                        @php $weekDone = $leagueWeek->league_matches()->exists() && !$leagueWeek->league_matches()->whereNull('end_at')->exists(); @endphp
                        <button type="button" class="mgt-chipcard showMatchesBTN{{ $weekDone ? ' is-done' : ' is-open' }}{{ $loop->first ? ' is-active' : '' }}" data-action="showMatches"
                                data-id="{{ $leagueWeek->id }}" onclick="actions(this)" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                            <strong>هفته {{ $ordinals[$leagueWeek->week] ?? $leagueWeek->week }}</strong>
                            <span>{{ $leagueWeek->league_matches()->count() }} مسابقه · {{ $weekDone ? 'ثبت شده' : 'ثبت نشده' }}</span>
                        </button>
                    @endforeach
                </div>
                <div id="showMatch">
                    @include('frontend.dashboard.CompetitionsTypes.Matches.LeagueMatchItems', [
                        'matches' => $competition->matches()->where(['league_weeks_id' => $firstWeek->id])->get(),
                    ])
                </div>
            </div>
            @include('frontend.dashboard.CompetitionsTypes.Matches._stage-foot', ['buttons' => $leagueButtons])
        @endif
    </div>
</div>

<script>
    // Week end time popup (button inside each week's matches box)
    $(document).off('click.mgtWeekTime').on('click.mgtWeekTime', '.set-time-grouping', function () {
        const WeekId = $(this).data('info');
        const popup = '#set-time';
        $(popup).html(`
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین زمان پایان بازی های هفته</h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__form">
                        <form onsubmit="ajaxForm(this)" data-action="set-time" action="{{ route('dashboard.competitions.action', $competition->id) }}" method="POST">
                            <label>
                                زمان پایان بازی ها
                                <input class="pickedTime" type="hidden" name="start_at" value="">
                                <input type="hidden" name="WeekId" value="${WeekId}">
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
