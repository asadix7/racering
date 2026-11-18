@php /** @var \App\Models\Competition\Competition $competition */ @endphp
@php
    $userParticipant = null;
    $userJoined = false;
    if (auth()->check()) {
        $userParticipant = $competition->participants()
            ->firstWhere([
                'participant_type' => auth()->user()->getMorphClass(),
                'participant_id'   => auth()->id(),
            ]);
        $userJoined = !is_null($userParticipant);
    }
    $compStatus = (int) $competition->status;
@endphp
<a href="{{ $competition->url() }}" class="competition-card sc-competition-card">
    <div class="competition-card__media">
        <img src="{{ $competition->thumbnail('sm-thumb') }}" alt="{{ $competition->title }}">
        <div class="competition-card__badge">
            @if($competition->is_online)
                <span>آنلاین</span><i class="icon-wifi"></i>
            @else
                <span>{{ optional($competition->province())->name ?? optional($competition->city())->name ?? '' }}</span>
                <i class="icon-map-mark"></i>
            @endif
        </div>
    </div>
    <div class="competition-card__body">
        <div class="competition-card__title-row">
            <h3 class="competition-card__title">{{ $competition->title }}</h3>
            <span class="toggleFollowEvent {{ has_like($competition,'active') ? 'is-liked' : '' }}"
                  data-type="{{ $competition->getMorphClass() }}"
                  data-id="{{ $competition->id }}"
                  onclick="event.preventDefault()">
                <i class="{{ has_like($competition,'active') ? 'icon-heart' : 'icon-heart1' }}"></i>
            </span>
        </div>
        <div class="competition-card__meta">
            <div class="competition-card__game">
                <svg class="card-meta-icon" width="14" height="14" viewBox="0 0 13.7307 13.7287" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M4.8591 7.06424V9.44771" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.07547 8.25572H3.64363" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.00748 7.13667H8.93938" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M10.1613 9.41143H10.0932" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path fill-rule="evenodd" clip-rule="evenodd" d="M13.2307 8.28614C13.2307 4.57951 11.6396 3.34355 6.86567 3.34355C2.0911 3.34355 0.5 4.57951 0.5 8.28614C0.5 11.9934 2.0911 13.2287 6.86567 13.2287C11.6396 13.2287 13.2307 11.9934 13.2307 8.28614Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span>{{ $competition->game()->name() }}</span>
            </div>
            <div class="competition-card__capacity">
                <span style="direction:ltr">{{ $competition->remainingCapacity() }} / {{ $competition->capacity }}</span>
                <svg class="card-meta-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 4.77334C11.96 4.76667 11.9133 4.76667 11.8733 4.77334C10.9533 4.74 10.22 3.98667 10.22 3.05333C10.22 2.1 10.9867 1.33333 11.94 1.33333C12.8933 1.33333 13.66 2.10667 13.66 3.05333C13.6533 3.98667 12.92 4.74 12 4.77334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M11.3133 9.62667C12.2267 9.78001 13.2333 9.62001 13.94 9.14667C14.88 8.52001 14.88 7.49334 13.94 6.86667C13.2267 6.39334 12.2067 6.23334 11.2933 6.39334" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.98 4.77334C4.02 4.76667 4.06667 4.76667 4.10667 4.77334C5.02667 4.74 5.76 3.98667 5.76 3.05333C5.76 2.1 4.99333 1.33333 4.04 1.33333C3.08667 1.33333 2.32 2.10667 2.32 3.05333C2.32667 3.98667 3.06 4.74 3.98 4.77334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M4.66667 9.62667C3.75333 9.78001 2.74667 9.62001 2.04 9.14667C1.1 8.52001 1.1 7.49334 2.04 6.86667C2.75334 6.39334 3.77333 6.23334 4.68667 6.39334" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 9.75334C7.96 9.74667 7.91333 9.74667 7.87333 9.75334C6.95333 9.72 6.22 8.96667 6.22 8.03334C6.22 7.08 6.98667 6.31333 7.94 6.31333C8.89333 6.31333 9.66 7.08667 9.66 8.03334C9.65333 8.96667 8.92 9.72667 8 9.75334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.06 11.8533C5.12 12.48 5.12 13.5067 6.06 14.1333C7.12667 14.8467 8.87333 14.8467 9.94 14.1333C10.88 13.5067 10.88 12.48 9.94 11.8533C8.88 11.1467 7.12667 11.1467 6.06 11.8533Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
        </div>
        <div class="competition-card__info-row">
            <div class="competition-card__price">
                @if(($price = $competition->entry_price) == 0)
                    <span class="free">رایگان</span>
                @else
                    <span class="amount">{{ number_format($price) }}</span>
                    <span class="currency">تومان</span>
                @endif
            </div>
            <div class="competition-card__date">{{ verta($competition->start_at)->format('Y/n/j') }}</div>
        </div>
        <div class="competition-card__footer">
            @php
                // SVG icons (vuesax/linear style, matches Figma node 2413:111878)
                $svgClose = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 14.667C11.667 14.667 14.667 11.667 14.667 8S11.667 1.333 8 1.333 1.333 4.333 1.333 8 4.333 14.667 8 14.667z" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.113 9.887L9.887 6.113M9.887 9.887L6.113 6.113" stroke="#F10039" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                $svgTick  = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 14.667C11.667 14.667 14.667 11.667 14.667 8S11.667 1.333 8 1.333 1.333 4.333 1.333 8 4.333 14.667 8 14.667z" stroke="#22c55e" stroke-linecap="round" stroke-linejoin="round"/><path d="M5.167 8l1.833 1.833L10.833 6.167" stroke="#22c55e" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                $svgPlay  = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 14.667C11.667 14.667 14.667 11.667 14.667 8S11.667 1.333 8 1.333 1.333 4.333 1.333 8 4.333 14.667 8 14.667z" stroke="#f59e0b" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.333 5.447v5.107c0 .44.493.7.853.447l3.76-2.553a.534.534 0 0 0 0-.9L7.187 5a.534.534 0 0 0-.854.447z" stroke="#f59e0b" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                $svgClock = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M14.667 8A6.667 6.667 0 1 1 1.333 8a6.667 6.667 0 0 1 13.334 0z" stroke="#94a3b8" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 5.333V8l1.667 1.667" stroke="#94a3b8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                $svgTrophy= '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8 10.667c-2.2 0-4-1.8-4-4V3.333h8v3.334c0 2.2-1.8 4-4 4z" stroke="#f5c518" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 4.667H2.667A1.333 1.333 0 0 0 1.333 6v.667A2.667 2.667 0 0 0 4 9.333M12 4.667h1.333A1.333 1.333 0 0 1 14.667 6v.667A2.667 2.667 0 0 1 12 9.333M8 10.667v2M5.333 13.333h5.334" stroke="#f5c518" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                $svgArrow = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9.62 3.953L13.667 8l-4.047 4.047M2.333 8h11.227" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            @endphp
            @if($compStatus === 5)
                <div class="competition-card__status sc-st sc-st--cancelled">
                    {!! $svgClose !!}
                    <span>لغو شده</span>
                </div>
            @elseif($compStatus === 4)
                @if($userJoined && $userParticipant && $userParticipant->placement)
                    <div class="competition-card__status sc-st sc-st--rank">
                        {!! $svgTrophy !!}<span>رتبه شما: {{ $userParticipant->placement }}</span>
                    </div>
                @else
                    <div class="competition-card__status sc-st sc-st--ended">
                        {!! $svgClose !!}  <span>مسابقه پایان یافته است</span>
                    </div>
                @endif
            @elseif($compStatus === 3)
                <div class="competition-card__status sc-st sc-st--inprogress">
                    {!! $svgPlay !!}  <span>در حال برگزاری</span>
                </div>
            @elseif($compStatus === 2)
                <div class="competition-card__status sc-st sc-st--break">
                    {!! $svgClock !!}  <span>زنگ تفریح</span>
                </div>
            @elseif($competition->is_fake)
                <div class="competition-card__status sc-st sc-st--ended">
                    <span>مسابقه غیررسمی</span>
                </div>
            @elseif($compStatus === 1)
                @if($competition->registrationDeadlinePassed())
                    <div class="competition-card__status sc-st sc-st--ended">
                        {!! $svgClose !!}   <span>مهلت ثبت‌نام تمام شده</span>
                    </div>
                @elseif($userJoined)
                    <div class="competition-card__status sc-st sc-st--joined">
                        {!! $svgTick !!}<span>شرکت کرده‌اید</span>
                    </div>
                @else
                    <div class="competition-card__status sc-st sc-st--open">
                        {!! $svgArrow !!}<span>شرکت در مسابقه</span>



                    </div>
                @endif
            @else
                <div class="competition-card__status sc-st">
                    <span>{{ \App\Enums\CompetitionStatus::getStatusName($compStatus) }}</span>
                </div>
            @endif
        </div>
    </div>
</a>
