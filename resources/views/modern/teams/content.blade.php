<dl class="ui-metric-grid" aria-label="خلاصه تیم‌های من">
    <div class="ui-metric"><dt>تیم‌های تحت مالکیت</dt><dd>{{ $owned->total() }}</dd></div>
    <div class="ui-metric"><dt>عضویت در سایر تیم‌ها</dt><dd>{{ $joined->total() }}</dd></div>
</dl>
<nav aria-label="عملیات تیم‌ها" class="ui-action-bar">
    @can('create', \App\Models\Team::class)
        <x-modern.ui.button :href="route('dashboard.teams.create')">ایجاد تیم</x-modern.ui.button>
    @endcan
    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index')">عضویت و دعوت‌نامه‌ها</x-modern.ui.button>
    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.ownership.index')">پیگیری انتقال مالکیت</x-modern.ui.button>
    @if (config('teams.public_enabled'))
        <x-modern.ui.button variant="ghost" :href="route('teams.public.index')">جستجوی تیم‌ها</x-modern.ui.button>
    @endif
</nav>
<div class="tw:grid tw:gap-4 tw:md:grid-cols-2">
    @foreach ([['تیم‌های تحت مالکیت', $owned], ['عضویت در سایر تیم‌ها', $joined]] as [$heading, $items])
        <x-modern.ui.card>
            <x-modern.ui.section-heading :title="$heading">
                <x-modern.ui.badge>{{ $items->total() }}</x-modern.ui.badge>
            </x-modern.ui.section-heading>
            @forelse ($items as $item)
                <a class="ui-choice-card" @if ($team?->id === $item->id) aria-current="true" @endif
                   href="{{ route('dashboard.teams.index', ['team' => $item->public_id]) }}">
                    <x-modern.ui.identity :name="$item->name" :description="($item->game?->faName ?: $item->game?->name).' · '.$item->members_count.' عضو'" />
                    <x-modern.ui.status :value="$item->lifecycle_status" :labels="['active' => 'فعال', 'suspended' => 'معلق', 'dissolved' => 'منحل‌شده']" :tones="['active' => 'success', 'suspended' => 'warning', 'dissolved' => 'error']" />
                </a>
            @empty
                <x-modern.feedback.empty-state title="تیمی در این بخش وجود ندارد." description="از ایجاد تیم یا دعوت‌های عضویت برای شروع استفاده کنید." />
            @endforelse
            <x-modern.navigation.pagination :paginator="$items" :label="$heading" />
        </x-modern.ui.card>
    @endforeach
</div>
@if ($team)
    <x-modern.ui.card class="tw:mt-4">
        <div class="ui-hero">
            @if ($team->avatar_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) }}" alt="تصویر تیم {{ $team->name }}" class="tw:h-20 tw:w-20 tw:rounded-xl tw:object-cover" width="80" height="80" loading="lazy">
            @endif
            <x-modern.ui.identity :name="$team->name" :description="$team->game?->faName ?: $team->game?->name" size="lg" />
            <x-modern.ui.status :value="$team->lifecycle_status" :labels="['active' => 'فعال', 'suspended' => 'معلق', 'dissolved' => 'منحل‌شده']" :tones="['active' => 'success', 'suspended' => 'warning', 'dissolved' => 'error']" />
        </div>
        <p class="ui-muted">{{ (int) $team->owner_id === (int) $user->id ? 'نقش شما: مالک' : 'نقش شما: عضو' }}</p>
        @if ($team->tagline)<p dir="auto" class="tw:font-semibold">{{ $team->tagline }}</p>@endif
        @if ($team->region)<p dir="auto" class="ui-muted">منطقه: {{ $team->region }}</p>@endif
        @if ($team->description)<p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $team->description }}</p>@endif
        @php($publicTeamAvailable = config('teams.public_enabled') && $team->isActive() && $team->game?->teams_enabled && $team->game?->publish)
        <nav aria-label="عملیات تیم انتخاب‌شده" class="tw:my-4 tw:flex tw:flex-wrap tw:gap-2">
            @if ($publicTeamAvailable)
                <x-modern.ui.button variant="secondary" :href="route('teams.public.show', $team->username)">صفحه عمومی تیم</x-modern.ui.button>
            @endif
            @can('view', $team)
                <x-modern.ui.button :href="route('dashboard.teams.finance.wallet.dashboard', $team->public_id)"><x-modern.ui.icon name="wallet" />کیف پول تیم</x-modern.ui.button>
            @endcan
            @can('update', $team)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.edit', $team->public_id)">ویرایش تیم</x-modern.ui.button>
            @endcan
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index', ['team' => $team->public_id])">عضویت و اعضای تیم</x-modern.ui.button>
            @can('manageCaptains', $team)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.captains.index', ['team' => $team->public_id])">مدیریت کاپیتان‌ها</x-modern.ui.button>
            @endcan
            @can('transferOwnership', $team)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.ownership.index', ['team' => $team->public_id])">انتقال مالکیت این تیم</x-modern.ui.button>
            @endcan
            @if ($team->isActive() && $team->game?->teams_enabled && $team->game?->publish)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.content.index', ['team' => $team->public_id])">محتوای تیم</x-modern.ui.button>
            @endif
        </nav>
        @unless ($publicTeamAvailable)
            <p class="ui-muted tw:text-sm" role="status">صفحه عمومی تیم در حال حاضر در دسترس نیست.</p>
        @endunless
        <x-modern.ui.section-heading title="اعضای فعلی" />
        <ul class="ui-list">
            @forelse ($members as $member)
                <li>
                    <x-modern.ui.identity :name="$member->username" size="sm" />
                    <x-modern.ui.badge>{{ (int) $member->user_id === (int) $team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</x-modern.ui.badge>
                </li>
            @empty
                <li>عضوی برای نمایش وجود ندارد.</li>
            @endforelse
        </ul>
        <x-modern.navigation.pagination :paginator="$members" label="صفحه‌بندی اعضای تیم" />
    </x-modern.ui.card>
@endif
