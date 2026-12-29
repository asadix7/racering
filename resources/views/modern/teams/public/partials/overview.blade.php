<div class="ui-profile-detail-stack">
    <x-modern.public.card id="overview" class="ui-profile-intro-card">
        <div class="ui-public-profile-overview">
            <section aria-label="معرفی تیم" class="ui-public-profile-about">
                <h2>معرفی تیم</h2>
                @if ($team->tagline)<p dir="auto" class="tw:font-semibold">{{ $team->tagline }}</p>@endif
                @if ($team->description)<p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $team->description }}</p>@endif
                @if (!$team->tagline && !$team->description)<p class="ui-muted">هنوز معرفی تیم ثبت نشده است.</p>@endif
                <dl class="ui-profile-facts">
                    @if ($team->region)<div><dt>منطقه تیم</dt><dd dir="auto">{{ $team->region }}</dd></div>@endif
                    @if ($owner)<div><dt>مالک</dt><dd><bdi>{{ $owner }}</bdi></dd></div>@endif
                </dl>
            </section>
        </div>
    </x-modern.public.card>
    <div class="ui-profile-performance">
        <x-modern.ui.series-chart title="عملکرد عمومی در ۳۰ بازی اخیر" :points="$publicTrend" type="bar" unit="امتیاز بازی" :table-open="false" />
        <div class="ui-profile-social-actions ui-profile-performance-actions">
            <x-modern.ui.button variant="secondary" size="sm" :href="route('teams.public.rankings',['game'=>$team->game_id])">جدول رتبه‌بندی بازی</x-modern.ui.button>
            <x-modern.ui.button variant="quiet" size="sm" :href="route('teams.public.compare',['first'=>$team->public_id])">مقایسه با تیم دیگر</x-modern.ui.button>
        </div>
    </div>
</div>
