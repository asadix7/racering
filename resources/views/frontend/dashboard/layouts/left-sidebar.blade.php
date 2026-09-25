<aside class="dashboard-sidebar-left">

    {{-- My Competitions --}}
    <div class="sidebar-block">
        <div class="sidebar-block-head">
            <span class="title">مسابقات من</span>
            <a href="{{ route('competitions') }}" class="more-link">مشاهده بیشتر</a>
        </div>
        <div class="sidebar-block-body">
            @if(isset($myCompetitions) && count($myCompetitions) > 0)
                @foreach($myCompetitions->take(4) as $competition)
                    <div class="mini-match-card">
                        <div class="mini-match-info">
                            <a href="{{ $competition->url() }}" class="mini-match-title">{{ $competition->title }}</a>
                            @if($competition->game())
                                <span class="mini-match-game">{{ $competition->game()->name('fa') }}</span>
                            @endif
                        </div>
                        <div class="mini-match-meta">
                            <span class="mini-match-text">{{ $competition->filledCapacity() ?? 4 }}/{{ $competition->capacity }}</span>
                            <span><img src="{{ asset('assets/img/dashboard/people.svg') }}" alt=""></span>
                        </div>
                    </div>
                @endforeach
            @else
                <p class="empty-text">مسابقاتی یافت نشد.</p>
            @endif
        </div>
    </div>

    {{-- Suggested Users --}}
    <div class="sidebar-block mt-4">
        <div class="sidebar-block-head">
            <span class="title">کاربران پیشنهادی</span>
            <a href="/dashboard/suggested-users/" class="more-link">مشاهده بیشتر</a>
        </div>
        <div class="sidebar-block-body">
            @if(isset($suggestedUsers) && count($suggestedUsers) > 0)
                @foreach($suggestedUsers as $su)
                    <div class="suggested-user-card">
                        <a href="{{ $su->url() }}" style="display:contents;">
                            <img src="{{ $su->avatar() }}" onerror="this.src='/assets/img/default.jpg'" alt="{{ $su->displayName() }}" class="avatar">
                            <span class="username">{{ $su->displayName() }}</span>
                        </a>
                        <button type="button"
                                class="follow-btn toggleFollowEvent"
                                data-type="User"
                                data-id="{{ $su->id }}"
                                data-following="0"
                                title="دنبال کردن">
                            <span class="icon-add-user"></span>
                        </button>
                    </div>
                @endforeach
            @else
                <p class="empty-text">کاربری یافت نشد.</p>
            @endif
        </div>
    </div>

    {{-- Top Players --}}
    <div class="sidebar-block mt-4">
        <div class="sidebar-block-head">
            <span class="title">بازیکنان برتر</span>
            <a href="{{ route('rankings') }}" class="more-link">مشاهده بیشتر</a>
        </div>
        <div class="sidebar-block-body">
            @if(isset($players))
                @foreach($players->take(6) as $player)
                    <a href="{{ $player->url() }}" class="leaderboard-item" style="text-decoration:none;">
                        <div class="user-info">
                            <span class="rank-number">{{ $loop->iteration }}</span>
                            <img alt="{{ $player->displayName(false) }}" class="avatar"
                                 src="{{ $player->avatar() }}" onerror="this.src='/assets/img/default.jpg'">
                            <span class="name">{{ $player->displayName() }}</span>
                        </div>
                        <div class="coins">
                            <span>{{ number_format($player->rank) }}</span>
                            <span class="coin-icon" style="width:17px">🪙</span>
                        </div>
                    </a>
                @endforeach
            @endif
        </div>
    </div>

</aside>

<script>
$(document).on('click', '.toggleFollowEvent', function() {
    if (!$(this).hasClass('follow-btn')) return;
    const $btn = $(this);
    const isFollowing = $btn.data('following') == 1;
    const token = $('meta[name=csrf-token]').attr('content');
    $.ajax({
        url: '{{ route('api.toggleFollow') }}',
        type: 'POST',
        data: { _token: token, type: $btn.data('type'), id: $btn.data('id') },
        success(res) {
            if (res.ok) {
                const nowFollowing = res.status === 'followed';
                $btn.data('following', nowFollowing ? 1 : 0);
                $btn.toggleClass('is-following', nowFollowing);
                $btn.attr('title', nowFollowing ? 'لغو دنبال کردن' : 'دنبال کردن');
                const $icon = $btn.find('span');
                $icon.toggleClass('icon-add-user', !nowFollowing);
                $icon.toggleClass('icon-check', nowFollowing);
                showDashToast('success', res.msg);
            }
        }
    });
});
</script>
