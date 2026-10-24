@extends('frontend.onboarding.layout')
@section('title', 'بازی مورد علاقه')
@section('content')
    <form class="onb" id="onb-games" method="POST" action="{{ route('onboarding.games.store') }}">
        @csrf
        @if($fromProfile)
            <input type="hidden" name="from" value="profile">
        @else
            @include('frontend.onboarding._stepper', ['step' => 1])
        @endif

        <h1 class="onb__title">بازی مورد علاقه‌ات چیه؟</h1>
        <p class="onb__subtitle">بازی مورد علاقه‌ات رو انتخاب کن تا تجربه‌ی شخصی سازی شده‌تری برات بسازیم.</p>

        <div class="onb-switch" role="tablist">
            <button type="button" class="onb-switch__item is-active" data-mode="online" role="tab">بازی‌های آنلاین</button>
            <button type="button" class="onb-switch__item" data-mode="offline" role="tab">بازی‌های آفلاین</button>
        </div>

        <label class="onb-search">
            <input type="search" class="onb-search__input" id="onb-search" placeholder="جستجوی بازی" autocomplete="off">
        </label>

        <div class="onb-grid onb-grid--games" id="onb-games-grid" data-visible="{{ $visible }}">
            @foreach($games as $game)
                @php($cover = getImage($game->gamePictures, 0, 'thumb') ?: getImage($game->gamePictures, 0, 'original'))
                <label class="onb-game {{ in_array($game->id, $selected) ? 'is-selected' : '' }} {{ $loop->iteration > $visible ? 'is-collapsed' : '' }} {{ $cover ? '' : 'is-empty' }}" data-name="{{ \Illuminate\Support\Str::lower($game->name . ' ' . $game->faName) }}">
                    <input type="checkbox" name="games[]" value="{{ $game->id }}" {{ in_array($game->id, $selected) ? 'checked' : '' }}>
                    @if($cover)
                        <img class="onb-game__cover" src="{{ $cover }}" onerror="this.parentNode.classList.add('is-empty');this.remove()" alt="{{ $game->name($lang ?? 'fa') }}" loading="lazy">
                    @endif
                    <span class="onb-game__name">{{ $game->name($lang ?? 'fa') }}</span>
                    <span class="onb-game__check" aria-hidden="true"></span>
                </label>
            @endforeach
        </div>

        <p class="onb__empty" id="onb-offline-empty" hidden>بازی آفلاینی برای نمایش وجود ندارد.</p>
        <p class="onb__empty" id="onb-no-result" hidden>بازی‌ای با این نام پیدا نشد.</p>

        @if($games->count() > $visible)
            <button type="button" class="onb-more" id="onb-more"><span>مشاهده بیشتر</span></button>
        @endif

        <hr class="onb__divider">

        <div class="onb-actions">
            @if($fromProfile)
                <a class="onb-btn onb-btn--ghost" href="{{ route('dashboard.user.profile', auth()->user()->username) }}">انصراف</a>
                <button type="submit" class="onb-btn onb-btn--primary"><span>ذخیره</span></button>
            @else
                <a class="onb-btn onb-btn--ghost" href="{{ route('competitions') }}">بعداً انجام می‌دهم</a>
                <button type="submit" class="onb-btn onb-btn--primary"><span>مرحله بعد</span></button>
            @endif
        </div>
    </form>
@endsection
@section('script')
    <script>
        $(function () {
            var $grid = $('#onb-games-grid');

            $grid.on('change', 'input', function () {
                $(this).closest('.onb-game').toggleClass('is-selected', this.checked);
            });

            $('#onb-more').on('click', function () {
                $grid.find('.is-collapsed').removeClass('is-collapsed');
                $(this).remove();
            });

            $('#onb-search').on('input', function () {
                var query = $.trim(this.value).toLowerCase();
                var $items = $grid.find('.onb-game');
                $items.each(function () {
                    $(this).toggleClass('is-hidden', query !== '' && $(this).data('name').indexOf(query) === -1);
                });
                if (query !== '') { $grid.find('.is-collapsed').removeClass('is-collapsed'); $('#onb-more').hide(); }
                $('#onb-no-result').prop('hidden', $items.not('.is-hidden').length > 0);
            });

            // Offline games have no data source yet; show an empty state.
            $('.onb-switch').on('click', '.onb-switch__item', function () {
                var offline = $(this).data('mode') === 'offline';
                $(this).addClass('is-active').siblings().removeClass('is-active');
                $grid.prop('hidden', offline);
                $('#onb-offline-empty').prop('hidden', !offline);
                $('#onb-more').toggle(!offline);
            });
        });
    </script>
@endsection
