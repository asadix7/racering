@extends('frontend.onboarding.layout')
@section('title', 'بازیکنان برتر')
@section('content')
    <div class="onb" id="onb-players">
        @include('frontend.onboarding._stepper', ['step' => 2])

        <h1 class="onb__title">بازیکنان برتر در بازی‌های مورد علاقه شما</h1>
        <p class="onb__subtitle">بازیکنان مورد علاقه‌ات رو انتخاب کن تا اخبار، پست ها و اعلانات مرتبط با آنها را ببینی</p>

        <label class="onb-search">
            <input type="search" class="onb-search__input" id="onb-search" placeholder="جستجوی بازیکن" autocomplete="off">
        </label>

        <div class="onb-grid onb-grid--players" id="onb-players-grid">
            @forelse($players as $player)
                <div class="onb-player" data-name="{{ \Illuminate\Support\Str::lower($player->displayName(false) . ' ' . $player->username) }}">
                    <img class="onb-player__avatar" src="{{ $player->avatar() ?? '/assets/img/default.jpg' }}" onerror="this.src='/assets/img/default.jpg'" alt="{{ $player->displayName(false) }}">
                    <p class="onb-player__name">{{ $player->displayName(false) }}</p>
                    <span class="onb-player__tag">{{ ($primaryGames[$player->id] ?? null) ? 'حرفه‌ای در ' . $primaryGames[$player->id] : 'گیمر' }}</span>
                    <span class="onb-player__rank">رتبه جهانی: <strong>{{ $placements[$player->id] ?? '—' }}</strong></span>
                    <button type="button" class="onb-player__follow" data-user-id="{{ $player->id }}" data-following="0">دنبال کردن</button>
                </div>
            @empty
                <p class="onb__empty">بازیکنی برای پیشنهاد پیدا نشد.</p>
            @endforelse
        </div>

        <p class="onb__empty" id="onb-no-result" hidden>بازیکنی با این نام پیدا نشد.</p>

        <hr class="onb__divider">

        <div class="onb-actions">
            <a class="onb-btn onb-btn--ghost" href="{{ route('onboarding.games') }}">برگشت به مرحله قبل</a>
            <a class="onb-btn onb-btn--primary" href="{{ route('onboarding.done') }}"><span>مرحله بعد</span></a>
        </div>
    </div>
@endsection
@section('script')
    <script>
        $(function () {
            var $grid = $('#onb-players-grid');

            $('#onb-search').on('input', function () {
                var query = $.trim(this.value).toLowerCase();
                var $items = $grid.find('.onb-player');
                $items.each(function () {
                    $(this).toggleClass('is-hidden', query !== '' && $(this).data('name').indexOf(query) === -1);
                });
                $('#onb-no-result').prop('hidden', $items.not('.is-hidden').length > 0);
            });

            $grid.on('click', '.onb-player__follow', function () {
                var $btn = $(this);
                if ($btn.hasClass('is-loading')) return;
                $btn.addClass('is-loading');

                $.ajax({
                    url: `{{ route('api.toggleFollow') }}`,
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        type: 'User',
                        id: $btn.data('user-id')
                    },
                    success: function (response) {
                        if (!response.ok) {
                            showDashToast('error', response.msg || 'خطایی رخ داد');
                            return;
                        }
                        var following = response.status === 'followed';
                        $btn.toggleClass('is-following', following).text(following ? 'دنبال شده' : 'دنبال کردن');
                    },
                    error: function () {
                        showDashToast('error', 'مشکلی پیش آمد');
                    },
                    complete: function () {
                        $btn.removeClass('is-loading');
                    }
                });
            });
        });
    </script>
@endsection
