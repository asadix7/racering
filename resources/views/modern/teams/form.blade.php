<x-modern.team-panel.layout :title="$team ? 'ویرایش تیم' : 'ایجاد تیم'">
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
            <form method="POST" action="{{ $team ? route('dashboard.teams.update', $team->public_id) : route('dashboard.teams.store') }}" class="tw:grid tw:gap-4" enctype="multipart/form-data">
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
                <x-modern.forms.input name="username" label="نام کاربری عمومی تیم" :required="(bool) $team" maxlength="30" dir="ltr"
                    :value="old('username', $team?->username)" :error="$errors->first('username')"
                    hint="نشانی عمومی تیم به شکل /teams/نام‌کاربری است. ۳ تا ۳۰ نویسه انگلیسی کوچک، عدد، خط تیره یا زیرخط؛ در صورت خالی بودن هنگام ایجاد، خودکار تولید می‌شود." />
                <x-modern.forms.input name="tagline" label="شعار تیم" maxlength="255" dir="auto" :value="old('tagline', $team?->tagline)" :error="$errors->first('tagline')" />
                <x-modern.forms.input name="region" label="منطقه جغرافیایی تیم" maxlength="120" dir="auto" :value="old('region', $team?->region)" :error="$errors->first('region')" hint="مانند تهران، ایران؛ این فیلد صرفاً برای معرفی تیم است و شرایط عضویت را تغییر نمی‌دهد." />
                <x-modern.forms.textarea name="description" label="توضیحات" rows="5" maxlength="5000" dir="auto" :value="old('description', $team?->description)" :error="$errors->first('description')" />
                @if ($team)
                    <div class="tw:grid tw:gap-2">
                        <label for="team-avatar" class="tw:text-sm tw:font-semibold">تصویر تیم</label>
                        @if ($team->avatar_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) }}" alt="تصویر فعلی تیم {{ $team->name }}" class="tw:h-24 tw:w-24 tw:rounded-xl tw:object-cover" width="96" height="96">
                        @endif
                        <input id="team-avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="ui-control" aria-describedby="team-avatar-help" />
                        <p id="team-avatar-help" class="ui-muted tw:text-sm">فرمت JPG، PNG یا WebP؛ حداکثر ۲ مگابایت.</p>
                        @if ($errors->has('avatar'))<p role="alert" class="tw:text-red-700">{{ $errors->first('avatar') }}</p>@endif
                        @if ($team->avatar_path)
                            <label class="tw:flex tw:items-center tw:gap-2">
                                <input type="checkbox" name="remove_avatar" value="1" />
                                حذف تصویر فعلی
                            </label>
                        @endif
                    </div>
                @else
                    <p class="ui-muted tw:text-sm">تصویر تیم پس از ایجاد، در بخش ویرایش پروفایل قابل افزودن است.</p>
                @endif
                <x-modern.ui.button type="submit">{{ $team ? 'ذخیره تغییرات' : 'ایجاد تیم' }}</x-modern.ui.button>
            </form>
        </x-modern.ui.card>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
