<x-modern.layout title="تیم‌های من">
    <main class="tw:mx-auto tw:max-w-5xl tw:p-4 tw:sm:p-8">
        <header class="tw:mb-6 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3">
            <div>
                <p class="tw:text-sm tw:text-slate-500">پنل کاربری آتوریت</p>
                <h1 class="tw:text-2xl tw:font-bold">تیم‌های من</h1>
            </div>
            <a class="tw:text-indigo-700" href="{{ route('dashboard') }}">بازگشت به داشبورد</a>
        </header>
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
                <p class="tw:whitespace-pre-wrap tw:text-slate-600">{{ $team->description }}</p>
                <p class="tw:text-sm">{{ (int) $team->owner_id === (int) $user->id ? 'نقش شما: مالک' : 'نقش شما: عضو' }}</p>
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
    </main>
</x-modern.layout>
