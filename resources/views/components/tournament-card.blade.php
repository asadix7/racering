@props(['competition'])

@php
    use App\Enums\CompetitionStatus;
    $status    = $competition->status;
    $liked     = has_like($competition, 'active');
    $province  = $competition->province() ? $competition->province()->name : ($competition->city() ? $competition->city()->name : '');
    $price     = $competition->entry_price;
    $statusLabel = null;
    $statusIcon  = 'status-close-circle.svg';
    $statusTone  = 'danger';
    if ($status == CompetitionStatus::CANCELED) {
        $statusLabel = 'لغو شده';
    } elseif ($status == CompetitionStatus::FINISHED) {
        $statusLabel = 'مسابقه پایان یافته است';
        $statusIcon  = null;
    } elseif ($competition->is_fake) {
        $statusLabel = 'مسابقه غیررسمی';
        $statusIcon  = null;
    } elseif ($status == CompetitionStatus::IN_PROGRESS) {
        $statusLabel = 'در حال برگزاری';
        $statusIcon  = 'status-arrow-right-circle.svg';
        $statusTone  = 'success';
    } elseif ($status == CompetitionStatus::BREAK_TIME) {
        $statusLabel = 'زنگ تفریح';
        $statusIcon  = 'chequered-flag.png';
    } elseif ($status == CompetitionStatus::SIGNING_UP && $competition->registrationDeadlinePassed()) {
        $statusLabel = 'پایان مهلت ثبت‌نام';
    } elseif ($status == CompetitionStatus::SIGNING_UP && $competition->remainingCapacity() <= 0) {
        $statusLabel = 'ثبت‌نام تکمیل شده';
    }
@endphp

<article class="trn-card" @if($competition->is_team) data-team-competition="1" @endif>
    <a href="{{ $competition->url() }}" class="trn-card__link" aria-label="{{ $competition->title }}"></a>

    <div class="trn-card__media">
        <img src="{{ $competition->thumbnail('sm-thumb') }}" alt="" loading="lazy">
        <span class="trn-card__tag">
            @if($competition->is_online)
                <img src="{{ asset('assets/img/icons/wifi.svg') }}" width="12" height="12" alt="">
                <span>آنلاین</span>
            @else
                <i class="trn-ico trn-ico--location"></i>
                <span>{{ $province }}</span>
            @endif
        </span>
    </div>

    <div class="trn-card__head">
        <h3 class="trn-card__title">{{ $competition->title }}</h3>
        <button type="button"
                class="trn-card__heart toggleFollowEvent {{ $liked ? 'is-liked' : '' }}"
                data-type="{{ $competition->getMorphClass() }}"
                data-id="{{ $competition->id }}"
                aria-label="دنبال کردن مسابقه">
            <span class="trn-card__followers-count" data-followers-count="{{ $competition->followers_count ?? 0 }}">
                {{ number_format($competition->followers_count ?? 0) }}
            </span>
            <i class="{{ $liked ? 'icon-heart' : 'icon-heart1' }}"></i>
        </button>
        <span class="trn-card__game">
            <i class="trn-ico trn-ico--game"></i>
            <span>{{ $competition->game()->name() }}</span>
        </span>
        <span class="trn-card__capacity">
            <i class="trn-ico trn-ico--people"></i>
            <span>{{ $competition->filledCapacity() }}/{{ $competition->capacity }}@if($competition->is_team) تیم @endif</span>
        </span>
    </div>

    <div class="trn-card__panel">
        <div class="trn-card__info">
            <div class="trn-card__price">
                @if($price == 0)
                    <span class="trn-card__price-free">رایگان</span>
                @else
                    <span class="trn-card__price-amount">{{ number_format($price) }}</span>
                    <span class="trn-card__price-unit">تومان</span>
                @endif
            </div>
            <span class="trn-card__date">{{ verta($competition->start_at)->format('Y/n/j') }}</span>
        </div>
        <i class="trn-card__divider"></i>
        <div class="trn-card__actions">
            @if($statusLabel)
                <span class="trn-card__btn trn-card__btn--ghost trn-card__btn--{{ $statusTone }}">
                    @if($statusIcon)
                        <img src="{{ asset('assets/img/icons/' . $statusIcon) }}" width="16" height="16" alt="">
                    @endif
                    <span>{{ $statusLabel }}</span>
                </span>
            @else
                <a href="{{ $competition->url() }}" class="trn-card__btn trn-card__btn--primary">{{ $competition->is_team ? 'شرکت تیمی' : 'شرکت در مسابقه' }}</a>
                <button type="button"
                        class="trn-card__btn trn-card__btn--ghost trn-card__follow toggleFollowEvent tournament-follow-btn {{ $liked ? 'is-liked' : '' }}"
                        data-type="{{ $competition->getMorphClass() }}"
                        data-id="{{ $competition->id }}">
                    <i class="{{ $liked ? 'icon-heart' : 'icon-heart1' }}"></i>
                    <span>{{ $liked ? 'دنبال شده' : 'دنبال کردن' }}</span>
                </button>
            @endif
        </div>
    </div>
</article>
