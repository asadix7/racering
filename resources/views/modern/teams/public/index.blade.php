<x-modern.public.layout title="تیم‌های آتوریت">
    <div class="ui-public-team-directory">
        <x-modern.layouts.page-header title="تیم‌های آتوریت" description="تیم‌های فعال بازی مورد علاقه‌تان را پیدا کنید.">
            @auth
                @if (config('teams.dashboard_enabled'))
                    @can('accessDashboard', \App\Models\Team::class)
                        <x-modern.ui.button :href="route('dashboard.teams.index')">تیم‌های من</x-modern.ui.button>
                    @endcan
                @endif
            @endauth
        </x-modern.layouts.page-header>
        <x-modern.public.card class="ui-public-team-filter">
            <x-modern.public.filters :action="route('teams.public.index')" label="جستجوی تیم‌ها" role="search">
                <x-modern.forms.input name="q" label="نام یا نام کاربری تیم" :value="$search" maxlength="100" type="search" dir="auto" placeholder="نام یا نام کاربری تیم را وارد کنید" />
                <x-modern.forms.select name="game" label="بازی">
                    <option value="">همه بازی‌ها</option>
                    @foreach ($games as $item)
                        <option value="{{ $item->id }}" @selected($game === (string) $item->id)>{{ $item->faName ?: $item->name }}</option>
                    @endforeach
                </x-modern.forms.select>
                <div class="tw:flex tw:flex-wrap tw:gap-2">
                    <x-modern.ui.button type="submit">جستجو</x-modern.ui.button>
                    @if ($search !== '' || $game !== '')
                        <x-modern.ui.button variant="secondary" :href="route('teams.public.index')">پاک‌کردن فیلترها</x-modern.ui.button>
                    @endif
                </div>
            </x-modern.public.filters>
        </x-modern.public.card>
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
    </div>
</x-modern.public.layout>
