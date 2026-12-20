<x-modern.layout title="تیم‌ها">
    <main class="tw:mx-auto tw:max-w-5xl tw:p-4 tw:sm:p-8">
        <h1 class="tw:mb-4 tw:text-2xl tw:font-bold">تیم‌ها</h1>
        <form method="GET" action="{{ route('teams.public.index') }}" class="tw:mb-6 tw:flex tw:flex-wrap tw:gap-3">
            <label class="tw:flex-1">نام تیم
                <input name="q" value="{{ $search }}" maxlength="100" class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
            </label>
            <label>بازی
                <select name="game" class="tw:block tw:rounded-lg tw:border tw:p-2">
                    <option value="">همه بازی‌ها</option>
                    @foreach ($games as $item)
                        <option value="{{ $item->id }}" @selected($game === (string) $item->id)>{{ $item->faName ?: $item->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="tw:self-end tw:rounded-lg tw:bg-indigo-700 tw:p-2 tw:text-white">جستجو</button>
        </form>
        <div class="tw:grid tw:gap-3 tw:sm:grid-cols-2 tw:lg:grid-cols-3">
            @forelse ($teams as $team)
                <a href="{{ route('teams.public.show', $team->public_id) }}" class="tw:rounded-xl tw:border tw:border-slate-200 tw:bg-white tw:p-4">
                    <h2 class="tw:font-bold">{{ $team->name }}</h2>
                    <p class="tw:text-sm tw:text-slate-600">{{ $team->game?->faName ?: $team->game?->name }}</p>
                </a>
            @empty
                <p>تیمی یافت نشد.</p>
            @endforelse
        </div>
        {{ $teams->links('modern.teams.pagination') }}
    </main>
</x-modern.layout>
