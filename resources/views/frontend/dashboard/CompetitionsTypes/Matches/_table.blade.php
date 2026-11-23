{{-- Match table: optional status filter, red-tint header, rows, client pager (Figma 5480:221654 / 5418:59728).
     Params: $matches, $competition, $filter (bool), $timeMode, $currentUser --}}
@php $filter = $filter ?? false; @endphp
<div class="mgt-mtable" data-mgt-mtable>
    @if($filter)
        <div class="mgt-filter" role="tablist" aria-label="فیلتر وضعیت مسابقات">
            @foreach(['all' => 'همه', 'running' => 'در حال برگزاری', 'schedule_pending' => 'در انتظار تعیین زمان', 'result_pending' => 'در انتظار ثبت نتیجه', 'ended' => 'پایان یافته'] as $key => $text)
                <button type="button" class="mgt-filter__item{{ $key === 'all' ? ' is-active' : '' }}" data-mgt-filter="{{ $key }}">{{ $text }}</button>
            @endforeach
        </div>
    @endif
    <div class="mgt-mtable__head">
        <span class="mgt-match__player">میزبان</span>
        <span class="mgt-match__player">میهمان</span>
        <span class="mgt-match__time">زمان برگزاری</span>
        <span class="mgt-match__status">وضعیت</span>
        <span class="mgt-match__actions">عملیات</span>
    </div>
    @forelse($matches as $match)
        @include('frontend.dashboard.CompetitionsTypes.Matches._row')
    @empty
        <p class="mgt-empty mgt-mtable__empty" hidden>مسابقه ای وجود ندارد</p>
    @endforelse
    <div class="dl-pager mgt-pager" data-mgt-pager></div>
</div>
