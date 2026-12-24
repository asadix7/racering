<x-modern.layout title="تیم‌ها">
    <x-modern.layouts.page size="wide">
        <x-modern.layouts.page-header title="تیم‌ها" description="تیم‌های فعال بازی مورد علاقه‌تان را پیدا کنید.">
            <x-modern.ui.button variant="secondary" :href="route('home')">صفحه اصلی</x-modern.ui.button>
            @auth
                @if (config('teams.dashboard_enabled'))
                    @can('accessDashboard', \App\Models\Team::class)
                        <x-modern.ui.button :href="route('dashboard.teams.index')">تیم‌های من</x-modern.ui.button>
                    @endcan
                @endif
            @endauth
        </x-modern.layouts.page-header>
        <div class="ui-hero">
            <div>
                <div class="ui-hero-eyebrow">جامعه بازیکنان آتوریت</div>
                <strong class="tw:text-xl">هم‌تیمی بعدی خود را پیدا کنید</strong>
                <p class="ui-muted">تیم‌ها را بر اساس بازی، نام یا نام کاربری پیدا کنید.</p>
            </div>
        </div>
        <x-modern.ui.card class="tw:mb-4">
            <form method="GET" action="{{ route('teams.public.index') }}" class="ui-filter-grid" role="search" aria-label="جستجوی تیم‌ها">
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
            </form>
        </x-modern.ui.card>
        <x-modern.ui.section-heading title="نتایج جستجو">
            <x-modern.ui.badge>{{ $teams->total() }} تیم</x-modern.ui.badge>
        </x-modern.ui.section-heading>
        @if ($teams->isEmpty())
            <x-modern.ui.card>
                <x-modern.feedback.empty-state title="تیمی یافت نشد." description="نام دیگری جستجو کنید یا فیلتر بازی را تغییر دهید.">
                    <x-modern.ui.button variant="secondary" :href="route('teams.public.index')">مشاهده همه تیم‌ها</x-modern.ui.button>
                </x-modern.feedback.empty-state>
            </x-modern.ui.card>
        @else
            <div class="tw:grid tw:gap-4 tw:sm:grid-cols-2 tw:lg:grid-cols-3">
                @foreach ($teams as $team)
                    <x-modern.ui.card class="ui-directory-card">
                        @if ($team->avatar_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) }}" alt="تصویر تیم {{ $team->name }}" class="tw:h-16 tw:w-16 tw:rounded-lg tw:object-cover" width="64" height="64" loading="lazy">
                        @endif
                        <x-modern.ui.identity :name="$team->name" :description="$team->game?->faName ?: $team->game?->name" />
                        <p class="ui-muted tw:text-sm"><bdi dir="ltr">{{ $team->username }}</bdi></p>
                        @if ($team->tagline)<p dir="auto" class="ui-muted tw:text-sm">{{ $team->tagline }}</p>@endif
                        @if ($team->region)<p dir="auto" class="ui-muted tw:text-sm">منطقه: {{ $team->region }}</p>@endif
                        <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                            <x-modern.ui.status :value="$team->membership_mode" :labels="['open'=>'عضویت آزاد','approval'=>'با تأیید مدیر','invite'=>'فقط دعوت']" :tones="['open'=>'success','approval'=>'warning']" />
                            <x-modern.ui.button variant="secondary" :href="route('teams.public.show', $team->username)" :aria-label="'مشاهده تیم '.$team->name">مشاهده تیم</x-modern.ui.button>
                        </div>
                    </x-modern.ui.card>
                @endforeach
            </div>
            <x-modern.navigation.pagination :paginator="$teams" label="صفحه‌بندی نتایج تیم‌ها" />
        @endif
    </x-modern.layouts.page>
</x-modern.layout>
