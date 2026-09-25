@extends('frontend.dashboard.layouts.master')
@section('title','کاربران پیشنهادی')
@section('content')

<div class="suggested-users-container">
    <div class="suggested-users-header">
        <span class="icon-arr-right suggested-users-back-icon"></span>
        <h2 class="suggested-users-title">کاربران پیشنهادی</h2>
    </div>

    <div class="suggested-users-grid">
        @foreach($suggestedUsers as $suggestedUser)
            <x-su-card
                :user="$suggestedUser"
                :is-following="in_array($suggestedUser->id, $followingIds)"
                :primary-game="$primaryGames[$suggestedUser->id] ?? null"
                :placement="$placements[$suggestedUser->id] ?? null"
            />
        @endforeach
    </div>
</div>

@endsection

@section('left-sidebar')
    @include('frontend.dashboard.layouts.left-sidebar')
@endsection

@section('script')
<script>
$(function () {
    $(document).on('click', '.su-card__follow-btn', function () {
        var $btn = $(this);
        var userId = $btn.data('user-id');
        var isFollowing = parseInt($btn.data('following')) === 1;

        $btn.addClass('is-loading');

        $.ajax({
            url: '{{ route('api.toggleFollow') }}',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                type: 'User',
                id: userId,
            },
            success: function (res) {
                if (!res.ok) {
                    showDashToast('error', res.msg || 'خطایی رخ داد');
                    return;
                }
                var nowFollowing = res.status === 'followed';
                $btn.data('following', nowFollowing ? 1 : 0);
                $btn.text(nowFollowing ? 'دنبال می‌کنید' : 'دنبال کردن');
                $btn.toggleClass('is-following', nowFollowing);
                showDashToast('success', res.msg || (nowFollowing ? 'دنبال شد' : 'از دنبال شده‌ها حذف شد'));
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
