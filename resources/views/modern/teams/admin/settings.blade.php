<x-modern.layout title="تنظیمات تیم‌ها">
    <main class="tw:mx-auto tw:max-w-4xl tw:p-4 tw:sm:p-8">
        <a href="{{ route('admin.teams.index') }}" class="tw:text-indigo-700">مدیریت تیم‌ها</a>
        <h1 class="tw:my-4 tw:text-2xl tw:font-bold">تنظیمات تیم‌ها</h1>
        @if (session('team_notice'))<p role="status">{{ session('team_notice') }}</p>@endif
        @foreach ($errors->all() as $error)<p role="alert" class="tw:text-red-700">{{ $error }}</p>@endforeach
        <form method="GET" action="{{ route('admin.teams.settings') }}" class="tw:mb-4">
            <label>دامنه تنظیمات <select name="game" class="tw:rounded-lg tw:border tw:p-2"><option value="">پیش‌فرض سراسری</option>@foreach ($games as $item)<option value="{{ $item->id }}" @selected($game && $game->id === $item->id)>{{ $item->faName ?: $item->name }}</option>@endforeach</select></label>
            <button class="tw:rounded-lg tw:border tw:p-2">نمایش</button>
        </form>
        @php($labels = ['max_teams_created'=>'سقف ایجاد تیم','max_members'=>'حداکثر اعضا','renewal_grace_days'=>'مهلت تمدید (روز)','annual_fee_min'=>'حداقل حق عضویت (تومان)','annual_fee_max'=>'حداکثر حق عضویت (تومان)'])
        <form method="POST" action="{{ route('admin.teams.settings.save') }}" class="tw:grid tw:gap-3 tw:rounded-xl tw:bg-white tw:p-4">
            @csrf
            <input type="hidden" name="revision" value="{{ is_scalar(old('revision', $revision)) ? old('revision', $revision) : $revision }}">
            @if ($game)<input type="hidden" name="game_id" value="{{ $game->id }}"><p>فیلد خالی از پیش‌فرض سراسری ارث می‌برد.</p>@endif
            @foreach ($labels as $key=>$label)
                @if (!$game || in_array($key, ['max_teams_created','max_members'], true))
                    <label>{{ $label }} (مقدار مؤثر: {{ $effective[$key] }})
                        @php($value = old('settings.'.$key, $game ? ($overrides[$key] ?? '') : $defaults[$key]))
                        <input type="number" min="1" name="settings[{{ $key }}]" value="{{ is_scalar($value) ? $value : '' }}" @required(!$game) class="tw:block tw:w-full tw:rounded-lg tw:border tw:p-2">
                    </label>
                @endif
            @endforeach
            <p class="tw:text-sm tw:text-slate-600">تنظیمات مالی فقط ذخیره می‌شوند؛ پرداخت و برداشت هنوز فعال نیستند.</p>
            <button class="tw:rounded-lg tw:bg-indigo-700 tw:p-2 tw:text-white">ذخیره تنظیمات</button>
        </form>
        <section class="tw:mt-4 tw:rounded-xl tw:bg-white tw:p-4">
            <h2 class="tw:font-bold">تاریخچه تغییرات</h2>
            @forelse ($history as $row)<div class="tw:border-t tw:py-2"><p>{{ $row->username }} — {{ $row->created_at }}</p><pre class="tw:whitespace-pre-wrap tw:break-words" dir="ltr">{{ $row->old_values }}
→ {{ $row->new_values }}</pre></div>@empty<p>سابقه‌ای وجود ندارد.</p>@endforelse
            {{ $history->links('modern.teams.pagination') }}
        </section>
    </main>
</x-modern.layout>
