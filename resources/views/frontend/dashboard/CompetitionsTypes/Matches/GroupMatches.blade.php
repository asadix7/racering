{{-- Group competition matches tab. Figma 5480:216417 (empty 5480:220022, full 5418:59671; group cards 5418:74823). --}}
@php
    /** @var \App\Models\Competition\Competition $competition */
    $groupPoints  = $groupPoints ?? [];
    $groupsList   = collect($groups);
    $matchesByGrp = collect($groupMatches)->keyBy('group_id');
    $endTime      = count($groupMatches) ? $groupMatches[0]['end_time'] : null;
    $knockoutOpen = $competition->step == \App\Competition\CompetitionStrategyFactory::FinishGroupingMatchesStep;
    $allMatches   = $matchesByGrp->pluck('matches')->flatten();
    $chip         = !$groupsList->count() ? 'در انتظار گروه بندی'
                  : ($allMatches->count() && $allMatches->every(fn ($m) => $m->isEnd()) ? 'پایان یافته' : 'در حال انجام');
    $buttons = [];
    if ($competition->canManage('draw')) {
        $buttons[] = ['label' => 'قرعه کشی چارت حذفی', 'action' => $competition->ShuffleActionType(), 'primary' => true, 'dice' => true, 'disabled' => !$knockoutOpen || !$competition->canShuffle()];
        $buttons[] = ['label' => $competition->CompetitionGroups()->exists() ? 'گروه بندی دوباره' : 'گروه بندی', 'action' => 'makeGroups', 'disabled' => !$competition->canGrouping()];
    }
    if ($competition->canManage('start_end')) {
        $buttons[] = ['label' => 'ثبت نتایج', 'action' => 'new-step', 'disabled' => !$competition->canMakeNewStep()];
    }
@endphp
<div class="matches-body mgt-stage" data-competition-type="{{ $competition->step }}">
    <div class="mgt-stage__box">
        <div class="mgt-stage__hero">
            @include('frontend.dashboard.CompetitionsTypes.Matches._stage-head', ['title' => 'مرحله گروهی', 'chip' => $chip, 'buttons' => $buttons])

            @if($groupsList->count())
                <div class="mgt-deadline">
                    <span class="mgt-deadline__label">
                        <span class="dl-ico" style="--s:16px;--ico:url('{{ asset('assets/img/icons/mgt-calendar-16.svg') }}')"></span>
                        زمان پایان مرحله
                    </span>
                    <span class="mgt-deadline__value">
                        <button type="button" class="mgt-icon-btn mgt-icon-btn--label set-time-grouping" data-id="set-time-grouping" data-group-time aria-label="تعیین زمان پایان بازی های گروهی" {{ $competition->canManage('set_time') ? '' : 'disabled' }}>
                            <img src="{{ asset('assets/img/icons/mgt-edit.svg') }}" alt="" width="16" height="16">
                            <span>{{ $endTime ? 'تغییر زمان' : 'تعیین زمان' }}</span>
                        </button>
                        @if($endTime)
                            <span>{{ verta($endTime)->format('Y/n/j') }}</span>
                            <span>{{ verta($endTime)->format('H:i') }}</span>
                        @else
                            <span class="mgt-deadline__none">تعیین نشده</span>
                        @endif
                    </span>
                </div>

                <div class="mgt-groups">
                    @foreach($groupsList as $group)
                        <div class="mgt-group">
                            <span class="mgt-group__name">{{ $group->group_name }}</span>
                            <div class="mgt-group__teams">
                                @foreach($group->participants()->withPivot('rank')->get()->sortBy('pivot.rank') as $participant)
                                    <div class="mgt-group__team">
                                        <span class="mgt-group__player">
                                            <img src="{{ $participant->isRegistered() ? $participant->participant->avatar('xs') : asset('assets/img/default.jpg') }}" alt="" onerror="this.src='/assets/img/default.jpg'">
                                            {{ \Illuminate\Support\Str::limit($participant->displayName(false), 22) }}
                                        </span>
                                        <span class="mgt-group__score{{ $participant->pivot->allow_to_go_next_step ? ' is-next' : '' }}"
                                              title="{{ $participant->pivot->allow_to_go_next_step ? 'صعود به مرحله بعد' : '' }}">{{ $groupPoints[$participant->id] ?? 0 }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                @include('frontend.dashboard.CompetitionsTypes.Matches._empty', [
                    'title' => 'گروه بندی انجام نشده است',
                    'text' => 'برای شروع مسابقه گروه بندی را انجام بدید',
                    'action' => $competition->canManage('draw') ? 'makeGroups' : null,
                    'actionLabel' => 'گروه بندی',
                    'disabled' => !$competition->canGrouping(),
                ])
            @endif
        </div>

        @if($matchesByGrp->count())
            <div class="mgt-stage__body" data-mgt-steps>
                <div class="mgt-stage__label"><h4>گروه ها</h4></div>
                <div class="mgt-chips" role="tablist" aria-label="گروه ها">
                    @foreach($matchesByGrp as $groupId => $data)
                        <button type="button" class="mgt-chipcard{{ $loop->first ? ' is-active' : '' }}" data-mgt-step="g{{ $groupId }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                            <strong>گروه {{ $data['group_name'] }}</strong>
                            <span>{{ count($data['matches']) }} مسابقه</span>
                        </button>
                    @endforeach
                </div>
                @foreach($matchesByGrp as $groupId => $data)
                    <section class="mgt-box mgt-matches" data-mgt-step-pane="g{{ $groupId }}" {{ $loop->first ? '' : 'hidden' }}>
                        <div class="mgt-box__head"><h2 class="mgt-box__title mgt-box__title--lg">مسابقات گروه {{ $data['group_name'] }}</h2></div>
                        @include('frontend.dashboard.CompetitionsTypes.Matches._table', [
                            'matches' => $data['matches'], 'filter' => true, 'timeMode' => 'conversation',
                        ])
                    </section>
                @endforeach
            </div>
            @include('frontend.dashboard.CompetitionsTypes.Matches._stage-foot', ['buttons' => $buttons])
        @endif
    </div>

    @if(!empty($nextStep))
        <div class="mgt-stage__section">
            <h3 class="mgt-stage__section-title">مرحله حذفی</h3>
            {!! $nextStep !!}
        </div>
    @endif
</div>

@stack('MatchTimeConversation')

<script>
    // Group stage end time popup
    $(document).off('click.mgtGroupTime').on('click.mgtGroupTime', '[data-group-time]', function (e) {
        e.stopImmediatePropagation();
        const popup = '#set-time';
        $(popup).html(`
            <div class="popup">
                <div class="content box-div">
                    <div class="box-div__header">
                        <h2>تعیین زمان پایان بازی های گروهی</h2>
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
