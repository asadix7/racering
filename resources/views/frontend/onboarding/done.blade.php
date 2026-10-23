@extends('frontend.onboarding.layout')
@section('title', 'شروع کنیم')
@section('content')
    <div class="onb onb--done">
        <span class="onb-glow" aria-hidden="true"></span>

        <div class="onb-recap">
            @if($games->isNotEmpty())
                <div class="onb-recap__games">
                    @foreach($games as $game)
                        @php($cover = getImage($game->gamePictures, 0, 'thumb') ?: getImage($game->gamePictures, 0, 'original'))
                        <span class="onb-recap__game {{ $cover ? '' : 'is-empty' }}">
                            @if($cover)
                                <img src="{{ $cover }}" onerror="this.parentNode.classList.add('is-empty');this.remove()" alt="{{ $game->name($lang ?? 'fa') }}">
                            @endif
                            <span class="onb-recap__game-name">{{ $game->name($lang ?? 'fa') }}</span>
                        </span>
                    @endforeach
                </div>
            @endif
            @if($followed->isNotEmpty())
                <div class="onb-recap__players">
                    @foreach($followed as $player)
                        <img src="{{ $player->avatar() ?? '/assets/img/default.jpg' }}" onerror="this.src='/assets/img/default.jpg'" alt="{{ $player->displayName(false) }}">
                    @endforeach
                </div>
            @endif
        </div>

        <h1 class="onb__title">انتخاب‌های فوق‌العاده‌ای داشتی! 🔥</h1>
        <hr class="onb__divider">
        <p class="onb__subtitle">آماده‌ای شروع کنیم؟</p>

        <div class="onb-actions">
            <a class="onb-btn onb-btn--ghost" href="{{ route('onboarding.players') }}">برگشت به مرحله قبل</a>
            <a class="onb-btn onb-btn--primary" href="{{ route('dashboard') }}"><span>بزن بریم!</span></a>
        </div>
    </div>
@endsection
