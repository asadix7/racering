<aside class="dashboard-sidebar-left">
    <!-- بخش مسابقات من -->
    <div class="sidebar-block">
        <div class="sidebar-block-head">
            <span class="title">مسابقات من</span>
            <a href="#" class="more-link">مشاهده بیشتر</a>
        </div>
        <div class="sidebar-block-body">
            @if(isset($myCompetitions) && count($myCompetitions) > 0)
                @foreach($myCompetitions->take(4) as $competition)
                    <div class="mini-match-card">
                        <div class="mini-match-info">
                            <a href="{{$competition->url()}}" class="mini-match-title">{{$competition->title}}</a>
                            <span class="mini-match-game">{{$competition->game()->name('fa')}}</span>
                        </div>
                        <div class="mini-match-meta">
                            <span class="mini-match-text">{{$competition->filledCapacity() ?? 4}}/{{$competition->capacity}}</span>
                            <span><img src="{{asset('assets/img/dashboard/people.svg')}}" alt=""></span>
                        </div>
                    </div>
                @endforeach
            @else
                <p class="empty-text">مسابقاتی یافت نشد.</p>
            @endif
        </div>
    </div>

    <!-- بخش کاربران پیشنهادی -->
    <div class="sidebar-block mt-4">
        <div class="sidebar-block-head">
            <span class="title">کاربران پیشنهادی</span>
            <a href="#" class="more-link">مشاهده بیشتر</a>
        </div>
        <div class="sidebar-block-body">
            <!-- نمونه استاتیک طبق طراحی تصویر image_761a3d.jpg -->
            <div class="suggested-user-card">
                <img src="/assets/img/default.jpg" alt="user" class="avatar">
                <span class="username">مجید محمدعلی حیدریان</span>
                <button class="follow-btn"><span class="icon-add-user"></span></button>
            </div>
            <div class="suggested-user-card">
                <img src="/assets/img/default.jpg" alt="user" class="avatar">
                <span class="username">Farhad</span>
                <button class="follow-btn"><span class="icon-add-user"></span></button>
            </div>
        </div>
    </div>

    <!-- بخش بازیکنان برتر -->
    <div class="sidebar-block mt-4">
        <div class="sidebar-block-head">
            <span class="title">بازیکنان برتر</span>
            <a href="#" class="more-link">مشاهده بیشتر</a>
        </div>
        <div class="sidebar-block-body">
            <!-- نمونه رتبه‌بندی طبق دیزاین -->
            @foreach($players as $player)
                <div class="leaderboard-item">
                    <div class="user-info">
                        <span class="">{{$loop->iteration}}</span>
                        <img alt="{{$player->displayName(false)}}" class="avatar"
                             src="{{$player->avatar()}}"  onerror="this.src='/assets/img/default.jpg'">
                        <span class="name">{{$player->displayName}}</span>
                    </div>
                    <div class="coins">
                        <span>{{$player->rank}}</span>
                        <span class="coin-icon" style="width: 17px">🪙</span>
                    </div>
                </div>
            @endforeach

        </div>
    </div>
</aside>