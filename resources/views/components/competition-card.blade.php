@props(['competition' => $competition])

<div class="competition-card">
    <div class="competition-card__media">
        <img src="{{ $competition->thumbnail('sm-thumb') }}" alt="{{ $competition->title }}">
        <div class="competition-card__badge">
            @if($competition->is_online)
                <span>آنلاین</span>
                <i class="icon-wifi"></i>
            @else
                <span>{{ $competition->province() ? $competition->province()->name : ($competition->city() ? $competition->city()->name : '') }}</span>
                <i class="icon-map-mark"></i>
            @endif
        </div>
    </div>

    <div class="competition-card__body">
        <div class="competition-card__title-row">
            <h3 class="competition-card__title">
                {{-- Stretched link: its ::after covers the whole card, making the
                     entire card one click target. Controls that need their own
                     click behaviour are raised above it in the SCSS. --}}
                <a href="{{ $competition->url() }}" class="competition-card__link">{{ $competition->title }}</a>
            </h3>
            <button class="toggleFollowEvent {{ has_like($competition, 'active') ? 'is-liked' : '' }}"
                    data-type="{{ $competition->getMorphClass() }}"
                    data-id="{{ $competition->id }}"
                    aria-label="favorite">
                <i class="{{ has_like($competition, 'active') ? 'icon-heart' : 'icon-heart1' }}"></i>
            </button>
        </div>

        <div class="competition-card__meta">
            <div class="competition-card__game">
                <svg class="card-meta-icon" width="14" height="14" viewBox="0 0 13.7307 13.7287" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M4.8591 7.06424V9.44771" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M6.07547 8.25572H3.64363" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M9.00748 7.13667H8.93938" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M10.1613 9.41143H10.0932" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M4.36529 0.5C4.36974 0.976057 4.75988 1.35792 5.23594 1.35347H5.90802C6.64311 1.34774 7.24454 1.93708 7.25472 2.67217V3.34361" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M13.2307 8.28614C13.2307 4.57951 11.6396 3.34355 6.86567 3.34355C2.0911 3.34355 0.5 4.57951 0.5 8.28614C0.5 11.9934 2.0911 13.2287 6.86567 13.2287C11.6396 13.2287 13.2307 11.9934 13.2307 8.28614Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>{{ $competition->game()->name() }}</span>
            </div>
            <div class="competition-card__capacity">
                <span style="direction: ltr">{{ $competition->filledCapacity() }} / {{ $competition->capacity }}</span>@if($competition->is_team)<span>تیم</span>@endif
                <svg class="card-meta-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M12 4.77334C11.96 4.76667 11.9133 4.76667 11.8733 4.77334C10.9533 4.74 10.22 3.98667 10.22 3.05333C10.22 2.1 10.9867 1.33333 11.94 1.33333C12.8933 1.33333 13.66 2.10667 13.66 3.05333C13.6533 3.98667 12.92 4.74 12 4.77334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M11.3133 9.62667C12.2267 9.78001 13.2333 9.62001 13.94 9.14667C14.88 8.52001 14.88 7.49334 13.94 6.86667C13.2267 6.39334 12.2067 6.23334 11.2933 6.39334" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M3.98 4.77334C4.02 4.76667 4.06667 4.76667 4.10667 4.77334C5.02667 4.74 5.76 3.98667 5.76 3.05333C5.76 2.1 4.99333 1.33333 4.04 1.33333C3.08667 1.33333 2.32 2.10667 2.32 3.05333C2.32667 3.98667 3.06 4.74 3.98 4.77334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M4.66667 9.62667C3.75333 9.78001 2.74667 9.62001 2.04 9.14667C1.1 8.52001 1.1 7.49334 2.04 6.86667C2.75334 6.39334 3.77333 6.23334 4.68667 6.39334" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M8 9.75334C7.96 9.74667 7.91333 9.74667 7.87333 9.75334C6.95333 9.72 6.22 8.96667 6.22 8.03334C6.22 7.08 6.98667 6.31333 7.94 6.31333C8.89333 6.31333 9.66 7.08667 9.66 8.03334C9.65333 8.96667 8.92 9.72667 8 9.75334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M6.06 11.8533C5.12 12.48 5.12 13.5067 6.06 14.1333C7.12667 14.8467 8.87333 14.8467 9.94 14.1333C10.88 13.5067 10.88 12.48 9.94 11.8533C8.88 11.1467 7.12667 11.1467 6.06 11.8533Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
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
            <div class="competition-card__date">
                {{ verta($competition->start_at)->format('Y/n/j') }}
            </div>
        </div>

        <div class="competition-card__footer">
            @php
                use App\Enums\CompetitionStatus;
                $cardStatus = $competition->status;
            @endphp
            @if($cardStatus == CompetitionStatus::CANCELED)
                <div class="competition-card__status status--cancelled">
                    <span>لغو شده</span>
                    <i class="icon-close-circle"></i>
                </div>
            @elseif($cardStatus == CompetitionStatus::FINISHED)
                <div class="competition-card__status status--ended">
                    <span>مسابقه پایان یافته است</span>
                    <i class="icon-close-circle"></i>
                </div>
            @elseif($cardStatus == CompetitionStatus::IN_PROGRESS)
                <div class="competition-card__status status--in-progress">
                    <span>در حال برگزاری</span>
                    <i class="icon-close-circle"></i>
                </div>
            @elseif($cardStatus == CompetitionStatus::BREAK_TIME)
                <div class="competition-card__status status--break">
                    <span>زنگ تفریح</span>
                    <i class="icon-close-circle"></i>
                </div>
            @elseif($competition->is_fake)
                <div class="competition-card__status status--ended">
                    <span>مسابقه غیررسمی</span>
                </div>
            @elseif($cardStatus == CompetitionStatus::SIGNING_UP && $competition->registrationDeadlinePassed())
                <div class="competition-card__status status--ended">
                    <span>پایان مهلت ثبت‌نام</span>
                    <i class="icon-close-circle"></i>
                </div>
            @elseif($cardStatus == CompetitionStatus::SIGNING_UP && $competition->remainingCapacity() <= 0)
                <div class="competition-card__status status--full">
                    <span>ثبت‌نام تکمیل شده</span>
                    <i class="icon-close-circle"></i>
                </div>
            @else
                <a href="{{ $competition->url() }}" class="competition-card__btn">
                    {{ $competition->is_team ? 'شرکت تیمی' : 'شرکت در مسابقه' }}
                </a>
            @endif
        </div>
    </div>
</div>
