@php /** @var \App\Models\User $player */ @endphp
@php
    $primaryGame = ($skills = $player->gameSkills(1))->isNotEmpty()
        ? $skills->first()->name('en')
        : null;
    $isFollowing = auth()->check()
        && !is_null($player->likes()->firstWhere(['user_id' => auth()->id(), 'action' => 'follow']));
@endphp
<a href="{{ route('dashboard.user.profile', $player->username) }}" class="sc-user-card su-card">
    <div class="su-card__avatar">
        <img src="{{ $player->avatar() ?? '/assets/img/default.jpg' }}"
             onerror="this.src='/assets/img/default.jpg'"
             alt="{{ $player->name }}"
             class="su-card__avatar-img">
    </div>
    <div class="su-card__info">
        <p class="su-card__name">{{ $player->displayName(false) }}</p>
        <span class="su-card__badge">
            {{ $primaryGame ? 'حرفه‌ای در ' . $primaryGame : 'گیمر' }}
        </span>
    </div>
    <div class="su-card__rank-row">
        <div class="su-card__rank">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4.8 11.733H8c2.667 0 3.733-1.066 3.733-3.733V4.8C11.733 2.133 10.667 1.067 8 1.067H4.8C2.133 1.067 1.067 2.133 1.067 4.8V8c0 2.667 1.066 3.733 3.733 3.733Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M8.267 9.867c.586 0 1.066-.48 1.066-1.067V4c0-.587-.48-1.067-1.066-1.067-.587 0-1.067.48-1.067 1.067v4.8c0 .587.474 1.067 1.067 1.067Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M4.533 9.867c.587 0 1.067-.48 1.067-1.067V6.933c0-.587-.48-1.066-1.067-1.066-.586 0-1.066.48-1.066 1.066V8.8c0 .587.474 1.067 1.066 1.067Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>{{ $rankLabel ?? 'رتبه کلی: ' . ($player->rank ?? '—') }}</span>
        </div>
    </div>
    <div class="su-card__btn-wrap">
        <button type="button"
                class="su-card__follow-btn {{ $isFollowing ? 'is-following' : '' }}"
                data-user-id="{{ $player->id }}"
                data-following="{{ $isFollowing ? '1' : '0' }}"
                onclick="event.preventDefault()">
            {{ $isFollowing ? 'دنبال می‌کنید' : 'دنبال کردن' }}
        </button>
    </div>
</a>
