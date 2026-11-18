{{-- One league week's matches (Figma 5480:221654). Also returned by the "showMatches" ajax action. --}}
@php
    $ordinals = ['', 'اول', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم', 'هفتم', 'هشتم', 'نهم', 'دهم', 'یازدهم', 'دوازدهم', 'سیزدهم', 'چهاردهم', 'پانزدهم', 'شانزدهم', 'هفدهم', 'هجدهم', 'نوزدهم', 'بیستم'];
    $week     = count($matches) ? $matches[0]->leagueWeeks : null;
@endphp
<section class="mgt-box mgt-matches">
    <div class="mgt-box__head">
        <h2 class="mgt-box__title">{{ $week ? 'هفته ' . ($ordinals[$week->week] ?? $week->week) : 'مسابقات هفته' }}</h2>
        @if($week)
            <button type="button" class="mgt-row-btn set-time-grouping" data-id="set-time-grouping" data-info="{{ $week->id }}" {{ $competition->canManage('set_time') ? '' : 'disabled' }}>
                {{ is_null($week->end_at) ? 'تعیین زمان پایان بازی ها' : 'پایان: ' . verta($week->end_at)->format('j F Y - H:i') }}
            </button>
        @endif
    </div>
    @include('frontend.dashboard.CompetitionsTypes.Matches._table', ['matches' => $matches, 'timeMode' => 'default'])
</section>
