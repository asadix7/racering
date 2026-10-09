@props([
    'user',
    'isFollowing' => false,
    'primaryGame' => null,
    'placement' => null,
    'rating' => null,
    'votes' => 0,
])

@php
    $filledStars = $rating !== null ? floor($rating * 2) / 2 : 0; // stars fill in 0.5 steps
@endphp

<div class="su-card mod-card">
    <a href="{{ $user->url() }}" class="su-card__avatar">
        <img src="{{ $user->avatar('xs') ?? '/assets/img/default.jpg' }}"
             onerror="this.src='/assets/img/default.jpg'"
             alt="{{ $user->displayName(false) }}"
             class="su-card__avatar-img">
    </a>
    @if($user->isVIP())
        <img class="mod-card__pro" src="{{ asset('assets/img/profile-icons/icon-pro.svg') }}" width="28" height="28" alt="PRO" title="کاربر ویژه">
    @endif

    <div class="su-card__info">
        <div class="mod-card__name-row">
            @if($user->blueTick())
                <i class="icon-blue-tick mod-card__tick"></i>
            @endif
            <a href="{{ $user->url() }}" class="su-card__name">{{ $user->displayName(false) }}</a>
        </div>
        <span class="su-card__badge">
            {{ $primaryGame ? 'حرفه‌ای در ' . $primaryGame : 'گیمر' }}
        </span>
    </div>

    <div class="su-card__rank-row">
        <div class="su-card__rank">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M4.8 11.733H8c2.667 0 3.733-1.066 3.733-3.733V4.8C11.733 2.133 10.667 1.067 8 1.067H4.8C2.133 1.067 1.067 2.133 1.067 4.8V8c0 2.667 1.066 3.733 3.733 3.733Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M8.267 9.867c.586 0 1.066-.48 1.066-1.067V4c0-.587-.48-1.067-1.066-1.067-.587 0-1.067.48-1.067 1.067v4.8c0 .587.474 1.067 1.067 1.067Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M4.533 9.867c.587 0 1.067-.48 1.067-1.067V6.933c0-.587-.48-1.066-1.067-1.066-.586 0-1.066.48-1.066 1.066V8.8c0 .587.474 1.067 1.066 1.067Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>رتبه جهانی: {{ $placement ?? '—' }}</span>
        </div>
    </div>

    <div class="su-card__btn-wrap">
        <button type="button"
                class="su-card__follow-btn {{ $isFollowing ? 'is-following' : '' }}"
                data-user-id="{{ $user->id }}"
                data-following="{{ $isFollowing ? '1' : '0' }}">
            {{ $isFollowing ? 'دنبال می‌کنید' : 'دنبال کردن' }}
        </button>
    </div>

    @if($rating !== null)
        <div class="mod-card__rating">
            <span class="mod-card__rating-label">امتیاز</span>
            <div class="mod-card__rating-value">
                <div class="mod-card__rating-top">
                    <div class="mod-card__stars">
                        @for($i = 1; $i <= 5; $i++)
                            <span class="mod-card__star is-{{ $filledStars >= $i ? 'full' : ($filledStars >= $i - 0.5 ? 'half' : 'empty') }}">
                                <img src="{{ asset('assets/img/icons/rating-star-empty.svg') }}" width="20" height="20" alt="">
                                <img class="mod-card__star-fill" src="{{ asset('assets/img/icons/rating-star-filled.svg') }}" width="20" height="20" alt="">
                            </span>
                        @endfor
                    </div>
                    <span class="mod-card__score">{{ number_format($rating, 1) }}</span>
                </div>
                <span class="mod-card__votes">{{ number_format($votes) }} رای</span>
            </div>
        </div>
    @endif
</div>
