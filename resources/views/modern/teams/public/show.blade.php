<x-modern.layout :title="$team->name">
    <main class="tw:mx-auto tw:max-w-4xl tw:p-4 tw:sm:p-8">
        <a href="{{ route('teams.public.index') }}" class="tw:text-indigo-700">همه تیم‌ها</a>
        <header class="tw:my-4 tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-5">
            <h1 class="tw:text-2xl tw:font-bold">{{ $team->name }}</h1>
            <p class="tw:text-slate-600">{{ $team->game?->faName ?: $team->game?->name }}</p>
            @if ($owner)
                <p>مالک: {{ $owner }}</p>
            @endif
            <p class="tw:my-3 tw:whitespace-pre-wrap">{{ $team->description }}</p>
            <p class="tw:text-sm">نوع عضویت: {{ ['open' => 'آزاد', 'approval' => 'با تأیید', 'invite' => 'دعوتی'][$team->membership_mode] ?? 'دعوتی' }}</p>
            @auth
                @if (config('teams.dashboard_enabled'))
                    @can('accessDashboard', \App\Models\Team::class)
                        @can('viewDashboard', $team)
                            <a href="{{ route('dashboard.teams.index', ['team' => $team->public_id]) }}" class="tw:block tw:py-2 tw:text-indigo-700">پنل تیم</a>
                        @else
                            @if (in_array($team->membership_mode, ['open', 'approval'], true))
                                <form method="POST" action="{{ route('dashboard.teams.membership.join') }}" class="tw:mt-3">
                                    @csrf
                                    <input type="hidden" name="team" value="{{ $team->public_id }}">
                                    <button class="tw:rounded-lg tw:bg-indigo-700 tw:px-4 tw:py-2 tw:text-white">{{ $team->membership_mode === 'open' ? 'درخواست عضویت' : 'ارسال درخواست عضویت' }}</button>
                                </form>
                            @endif
                        @endcan
                    @endcan
                @endif
            @endauth
        </header>
        <section class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-5">
            <h2 class="tw:font-bold">اعضای فعلی</h2>
            <ul class="tw:divide-y tw:divide-slate-100">
                @forelse ($members as $member)
                    <li class="tw:flex tw:justify-between tw:gap-3 tw:py-3">
                        <span>{{ $member->username }}</span>
                        <span class="tw:text-sm tw:text-slate-600">{{ (int) $member->user_id === (int) $team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</span>
                    </li>
                @empty
                    <li class="tw:py-3">عضوی برای نمایش وجود ندارد.</li>
                @endforelse
            </ul>
            {{ $members->links('modern.teams.pagination') }}
        </section>
        <section class="tw:mt-4 tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-5">
            <h2 class="tw:font-bold">محتوای تیم</h2>
            @forelse ($posts as $post)
                <article class="tw:border-t tw:border-slate-100 tw:py-3">
                    <p class="tw:whitespace-pre-wrap tw:break-words">{{ $post->body }}</p>
                </article>
            @empty
                <p>هنوز محتوایی منتشر نشده است.</p>
            @endforelse
            {{ $posts->links('modern.teams.pagination') }}
        </section>
    </main>
</x-modern.layout>
