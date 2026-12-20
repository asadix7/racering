<nav aria-label="عملیات تیم‌ها" class="tw:mb-4 tw:flex tw:flex-wrap tw:gap-2">
    @can('create', \App\Models\Team::class)
        <x-modern.ui.button :href="route('dashboard.teams.create')">ایجاد تیم</x-modern.ui.button>
    @endcan
    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index')">دعوت‌ها و عضویت</x-modern.ui.button>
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
                    <div class="tw:min-w-0">
                        <strong class="tw:block tw:break-words" dir="auto">{{ $item->name }}</strong>
                        <span class="ui-muted">{{ $item->game?->faName ?: $item->game?->name }} · {{ $item->members_count }} عضو</span>
                    </div>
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
        <x-modern.ui.section-heading :title="$team->name">
            <x-modern.ui.status :value="$team->lifecycle_status" :labels="['active' => 'فعال', 'suspended' => 'معلق', 'dissolved' => 'منحل‌شده']" :tones="['active' => 'success', 'suspended' => 'warning', 'dissolved' => 'error']" />
        </x-modern.ui.section-heading>
        <p class="ui-muted">{{ (int) $team->owner_id === (int) $user->id ? 'نقش شما: مالک' : 'نقش شما: عضو' }}</p>
        @if ($team->description)<p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $team->description }}</p>@endif
        <nav aria-label="عملیات تیم انتخاب‌شده" class="tw:my-4 tw:flex tw:flex-wrap tw:gap-2">
            @if (config('teams.public_enabled') && $team->isActive() && $team->game?->teams_enabled && $team->game?->publish)
                <x-modern.ui.button variant="secondary" :href="route('teams.public.show', $team->public_id)">صفحه عمومی تیم</x-modern.ui.button>
            @endif
            @can('update', $team)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.edit', $team->public_id)">ویرایش تیم</x-modern.ui.button>
            @endcan
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index', ['team' => $team->public_id])">مدیریت عضویت این تیم</x-modern.ui.button>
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
        <x-modern.ui.section-heading title="اعضای فعلی" />
        <ul class="ui-list">
            @forelse ($members as $member)
                <li>
                    <bdi class="tw:break-all">{{ $member->username }}</bdi>
                    <x-modern.ui.badge>{{ (int) $member->user_id === (int) $team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</x-modern.ui.badge>
                </li>
            @empty
                <li>عضوی برای نمایش وجود ندارد.</li>
            @endforelse
        </ul>
        <x-modern.navigation.pagination :paginator="$members" label="صفحه‌بندی اعضای تیم" />
    </x-modern.ui.card>
@endif
