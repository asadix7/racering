<x-modern.layout :title="$team ? 'ویرایش تیم' : 'ایجاد تیم'">
    <x-modern.layouts.page size="compact">
        <x-modern.layouts.page-header :title="$team ? 'ویرایش تیم' : 'ایجاد تیم'">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', $team ? ['team' => $team->public_id] : [])">بازگشت به تیم‌های من</x-modern.ui.button>
        </x-modern.layouts.page-header>
        @if ($errors->any())
            <x-modern.feedback.alert tone="error" class="tw:mb-4">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </x-modern.feedback.alert>
        @endif
        <x-modern.ui.card>
            <form method="POST" action="{{ $team ? route('dashboard.teams.update', $team->public_id) : route('dashboard.teams.store') }}" class="tw:grid tw:gap-4">
                @csrf
                @if ($team)
                    @method('PATCH')
                @else
                    <x-modern.forms.select name="game_id" label="بازی" required :error="$errors->first('game_id')">
                        <option value="">انتخاب بازی</option>
                        @foreach ($games as $game)
                            <option value="{{ $game->id }}" @selected(is_scalar(old('game_id')) && (string) old('game_id') === (string) $game->id)>{{ $game->faName ?: $game->name }}</option>
                        @endforeach
                    </x-modern.forms.select>
                    <x-modern.forms.input name="first_member_username" label="نام کاربری نخستین عضو دیگر (اختیاری)" maxlength="255" dir="ltr"
                        :value="old('first_member_username')" :error="$errors->first('first_member_username')"
                        hint="اگر خالی باشد، خودتان نخستین عضو هستید. در غیر این صورت ایجاد تیم منوط به پذیرش پیشنهاد توسط عضو دیگر است." />
                @endif
                <x-modern.forms.input name="name" label="نام تیم" required maxlength="255" dir="auto" :value="old('name', $team?->name)" :error="$errors->first('name')" />
                <x-modern.forms.textarea name="description" label="توضیحات" rows="5" maxlength="5000" dir="auto" :value="old('description', $team?->description)" :error="$errors->first('description')" />
                <x-modern.ui.button type="submit">{{ $team ? 'ذخیره تغییرات' : 'ایجاد تیم' }}</x-modern.ui.button>
            </form>
        </x-modern.ui.card>
    </x-modern.layouts.page>
</x-modern.layout>
