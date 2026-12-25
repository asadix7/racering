<x-modern.ui.section-heading title="نتایج جستجو">
    <x-modern.ui.badge>{{ $teams->total() }} تیم</x-modern.ui.badge>
</x-modern.ui.section-heading>
@if ($teams->isEmpty())
    <x-modern.public.card>
        <x-modern.feedback.empty-state title="تیمی یافت نشد." description="نام دیگری جستجو کنید یا فیلتر بازی را تغییر دهید.">
            <x-modern.ui.button variant="secondary" :href="route('teams.public.index')">مشاهده همه تیم‌ها</x-modern.ui.button>
        </x-modern.feedback.empty-state>
    </x-modern.public.card>
@else
    <div class="ui-public-team-grid">
        @foreach ($teams as $team)
            <x-modern.public.card class="ui-public-team-card">
                <x-modern.public.team-identity :team="$team" />
                <p class="ui-muted tw:text-sm"><bdi dir="ltr">{{ $team->username }}</bdi></p>
                @if ($team->tagline)<p dir="auto" class="ui-muted tw:text-sm">{{ $team->tagline }}</p>@endif
                @if ($team->region)<p dir="auto" class="ui-muted tw:text-sm">منطقه: {{ $team->region }}</p>@endif
                <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                    <x-modern.ui.status :value="$team->membership_mode" :labels="['open'=>'عضویت آزاد','approval'=>'با تأیید مدیر','invite'=>'فقط دعوت']" :tones="['open'=>'success','approval'=>'warning']" />
                    <x-modern.ui.button variant="secondary" :href="route('teams.public.show', $team->username)" :aria-label="'مشاهده تیم '.$team->name">مشاهده تیم</x-modern.ui.button>
                </div>
            </x-modern.public.card>
        @endforeach
    </div>
    <x-modern.navigation.pagination :paginator="$teams" label="صفحه‌بندی نتایج تیم‌ها" />
@endif
