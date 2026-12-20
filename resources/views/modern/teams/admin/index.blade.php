<x-modern.layout title="مدیریت تیم‌ها">
    <main class="tw:mx-auto tw:max-w-6xl tw:p-4 tw:sm:p-8">
        <nav class="tw:flex tw:gap-4"><a href="{{ route('admin.home') }}">مدیریت سایت</a><a href="{{ route('admin.teams.settings') }}">تنظیمات تیم‌ها</a></nav>
        <h1 class="tw:my-4 tw:text-2xl tw:font-bold">مدیریت تیم‌ها</h1>
        <form method="GET" class="tw:mb-4 tw:flex tw:flex-wrap tw:gap-3">
            <label>نام یا شناسه عمومی <input name="q" value="{{ $search }}" maxlength="100" class="tw:rounded-lg tw:border tw:p-2"></label>
            <label>بازی <select name="game" class="tw:rounded-lg tw:border tw:p-2"><option value="">همه</option>@foreach ($games as $item)<option value="{{ $item->id }}" @selected($game === (string) $item->id)>{{ $item->faName ?: $item->name }}</option>@endforeach</select></label>
            <label>وضعیت <select name="status" class="tw:rounded-lg tw:border tw:p-2"><option value="">همه</option>@foreach (['active'=>'فعال','suspended'=>'معلق','dissolved'=>'منحل'] as $value=>$label)<option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>@endforeach</select></label>
            <button class="tw:rounded-lg tw:bg-indigo-700 tw:px-4 tw:text-white">جستجو</button>
        </form>
        <div class="tw:overflow-x-auto tw:rounded-xl tw:bg-white tw:p-4">
            <table class="tw:w-full tw:text-right"><thead><tr><th>تیم</th><th>بازی</th><th>مالک</th><th>اعضا</th><th>وضعیت</th></tr></thead><tbody>
                @forelse ($teams as $team)
                    <tr class="tw:border-t"><td class="tw:py-3"><a class="tw:text-indigo-700" href="{{ route('admin.teams.show', $team->public_id) }}">{{ $team->name }}</a></td><td>{{ $team->game?->faName ?: $team->game?->name }}</td><td>{{ $team->owner?->username }}</td><td>{{ $team->members_count }}</td><td>{{ ['active'=>'فعال','suspended'=>'معلق','dissolved'=>'منحل'][$team->lifecycle_status] ?? $team->lifecycle_status }}</td></tr>
                @empty<tr><td colspan="5" class="tw:py-4">تیمی یافت نشد.</td></tr>@endforelse
            </tbody></table>
        </div>
        {{ $teams->links('modern.teams.pagination') }}
    </main>
</x-modern.layout>
