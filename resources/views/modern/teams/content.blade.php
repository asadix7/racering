<a href="{{ route('dashboard.teams.ownership.index') }}" class="tw:mb-4 tw:mr-2 tw:inline-block tw:rounded-lg tw:border tw:border-slate-300 tw:px-4 tw:py-2">پیگیری انتقال مالکیت</a>
<a href="{{ route('dashboard.teams.membership.index') }}" class="tw:mb-4 tw:mr-2 tw:inline-block tw:rounded-lg tw:border tw:border-slate-300 tw:px-4 tw:py-2">دعوت‌ها و عضویت</a>
@can('create', \App\Models\Team::class)
    <a href="{{ route('dashboard.teams.create') }}" class="tw:mb-4 tw:inline-block tw:rounded-lg tw:bg-indigo-700 tw:px-4 tw:py-2 tw:text-white">ایجاد تیم</a>
@endcan
<div class="tw:grid tw:gap-4 tw:md:grid-cols-2">
    @foreach ([['تیم‌های تحت مالکیت', $owned], ['تیم‌های عضو', $joined]] as [$heading, $items])
        <section class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4">
            <h2 class="tw:mb-4 tw:font-bold">{{ $heading }}</h2>
            @forelse ($items as $item)
                <a class="tw:mb-2 tw:block tw:rounded-lg tw:border tw:border-slate-200 tw:p-3 tw:text-slate-900"
                   href="{{ route('dashboard.teams.index', ['team' => $item->public_id]) }}">
                    <span class="tw:block tw:font-semibold">{{ $item->name }}</span>
                    <span class="tw:text-sm tw:text-slate-600">{{ $item->game?->faName ?: $item->game?->name }} · {{ $item->members_count }} عضو</span>
                    <span class="tw:block tw:text-xs tw:text-slate-500">{{ ['active' => 'فعال', 'suspended' => 'معلق', 'dissolved' => 'منحل‌شده'][$item->lifecycle_status] ?? 'نامشخص' }}</span>
                </a>
            @empty
                <p class="tw:text-sm tw:text-slate-500">تیمی در این بخش وجود ندارد.</p>
            @endforelse
            {{ $items->links('modern.teams.pagination') }}
        </section>
    @endforeach
</div>
@if ($team)
    <section class="tw:mt-6 tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4">
        <h2 class="tw:text-xl tw:font-bold">{{ $team->name }}</h2>
        @if (config('teams.public_enabled') && $team->isActive() && $team->game?->teams_enabled && $team->game?->publish)
            <a href="{{ route('teams.public.show', $team->public_id) }}" class="tw:block tw:py-2 tw:text-indigo-700">صفحه عمومی تیم</a>
        @endif
        @can('update', $team)
            <a href="{{ route('dashboard.teams.edit', $team->public_id) }}" class="tw:inline-block tw:py-2 tw:text-indigo-700">ویرایش تیم</a>
        @endcan
        <p class="tw:whitespace-pre-wrap tw:text-slate-600">{{ $team->description }}</p>
        <p class="tw:text-sm">{{ (int) $team->owner_id === (int) $user->id ? 'نقش شما: مالک' : 'نقش شما: عضو' }}</p>
        <a href="{{ route('dashboard.teams.membership.index', ['team' => $team->public_id]) }}" class="tw:block tw:py-2 tw:text-indigo-700">مدیریت عضویت این تیم</a>
        @can('manageCaptains', $team)
            <a href="{{ route('dashboard.teams.captains.index', ['team' => $team->public_id]) }}" class="tw:block tw:py-2 tw:text-indigo-700">مدیریت کاپیتان‌ها</a>
        @endcan
        @can('transferOwnership', $team)
            <a href="{{ route('dashboard.teams.ownership.index', ['team' => $team->public_id]) }}" class="tw:block tw:py-2 tw:text-indigo-700">انتقال مالکیت این تیم</a>
        @endcan
        @if ($team->isActive())
            <a href="{{ route('dashboard.teams.content.index', ['team' => $team->public_id]) }}" class="tw:block tw:py-2 tw:text-indigo-700">محتوای تیم</a>
        @endif
        <h3 class="tw:mt-4 tw:font-semibold">اعضای فعلی</h3>
        <ul class="tw:divide-y tw:divide-slate-100">
            @foreach ($members as $member)
                <li class="tw:flex tw:justify-between tw:gap-3 tw:py-3">
                    <span>{{ $member->username }}</span>
                    <span class="tw:text-sm tw:text-slate-600">{{ (int) $member->user_id === (int) $team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</span>
                </li>
            @endforeach
        </ul>
        {{ $members->links('modern.teams.pagination') }}
    </section>
@endif
