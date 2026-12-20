<x-modern.layout :title="$team ? 'ویرایش تیم' : 'ایجاد تیم'">
    <main class="tw:mx-auto tw:max-w-xl tw:p-4 tw:sm:p-8">
        <a href="{{ route('dashboard.teams.index', $team ? ['team' => $team->public_id] : []) }}" class="tw:text-indigo-700">بازگشت به تیم‌های من</a>
        <h1 class="tw:my-4 tw:text-2xl tw:font-bold">{{ $team ? 'ویرایش تیم' : 'ایجاد تیم' }}</h1>
        @if ($errors->any())
            <div role="alert" class="tw:mb-4 tw:rounded-lg tw:border tw:border-red-300 tw:bg-red-50 tw:p-3">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
        <form method="POST" action="{{ $team ? route('dashboard.teams.update', $team->public_id) : route('dashboard.teams.store') }}" class="tw:grid tw:gap-4 tw:rounded-xl tw:bg-white tw:p-4">
            @csrf
            @if ($team)
                @method('PATCH')
            @else
                <label class="tw:grid tw:gap-2">
                    <span>بازی</span>
                    <select name="game_id" required class="tw:rounded-lg tw:border tw:border-slate-300 tw:p-2">
                        <option value="">انتخاب بازی</option>
                        @foreach ($games as $game)
                            <option value="{{ $game->id }}" @selected((string) old('game_id') === (string) $game->id)>{{ $game->faName ?: $game->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="tw:grid tw:gap-2">
                    <span>نام کاربری نخستین عضو دیگر (اختیاری)</span>
                    <input name="first_member_username" maxlength="255" value="{{ old('first_member_username') }}" class="tw:rounded-lg tw:border tw:border-slate-300 tw:p-2">
                </label>
                <p class="tw:text-sm tw:text-slate-600">اگر خالی باشد، خودتان نخستین عضو هستید. در غیر این صورت ایجاد تیم منوط به پذیرش پیشنهاد توسط عضو دیگر است.</p>
            @endif
            <label class="tw:grid tw:gap-2">
                <span>نام تیم</span>
                <input name="name" required maxlength="255" value="{{ old('name', $team?->name) }}" class="tw:rounded-lg tw:border tw:border-slate-300 tw:p-2">
            </label>
            <label class="tw:grid tw:gap-2">
                <span>توضیحات</span>
                <textarea name="description" rows="5" maxlength="5000" class="tw:rounded-lg tw:border tw:border-slate-300 tw:p-2">{{ old('description', $team?->description) }}</textarea>
            </label>
            <button type="submit" class="tw:rounded-lg tw:bg-indigo-700 tw:px-4 tw:py-2 tw:text-white">{{ $team ? 'ذخیره تغییرات' : 'ایجاد تیم' }}</button>
        </form>
    </main>
</x-modern.layout>
