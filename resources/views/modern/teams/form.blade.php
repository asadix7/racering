<x-modern.team-panel.layout :title="$team ? 'ویرایش تیم' : 'ایجاد تیم'">
    <x-modern.layouts.page size="wide">
        <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌های من','href'=>route('dashboard.teams.index',['theme'=>request()->query('theme') === 'dark' ? 'dark' : 'light'])],['label'=>$team ? 'ویرایش تیم' : 'ایجاد تیم']]" />
        <x-modern.layouts.page-header :title="$team ? 'ویرایش تیم' : 'ایجاد تیم'">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', $team ? ['team' => $team->public_id] : [])">بازگشت به تیم‌های من</x-modern.ui.button>
        </x-modern.layouts.page-header>
        @if ($errors->any())
            <x-modern.feedback.alert tone="error" class="tw:mb-4">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </x-modern.feedback.alert>
        @endif
        @if ($team)
            <x-modern.ui.profile-hero variant="compact" class="tw:mb-4" :title="$team->name" subtitle="ویرایش هویت تیم" :avatar="$team->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) : null" />
        @endif
        <form data-async-form method="POST" action="{{ $team ? route('dashboard.teams.update', $team->public_id) : route('dashboard.teams.store') }}" class="tw:grid tw:gap-4" enctype="multipart/form-data">
                @csrf
                <div class="tw:grid tw:gap-4 tw:lg:grid-cols-2">
                <x-modern.ui.card data-glass="dense" class="tw:grid tw:gap-3">
                    <x-modern.ui.section-heading title="هویت تیم" description="اطلاعات پایه و نشانی عمومی" />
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
                </x-modern.ui.card>
                <x-modern.ui.card data-glass="dense" class="tw:grid tw:gap-3">
                    <x-modern.ui.section-heading title="معرفی و تصویر تیم" description="اطلاعات قابل نمایش در پروفایل" />
                <x-modern.forms.input name="tagline" label="شعار تیم" maxlength="255" dir="auto" :value="old('tagline', $team?->tagline)" :error="$errors->first('tagline')" />
                <x-modern.forms.input name="region" label="منطقه جغرافیایی تیم" maxlength="120" dir="auto" :value="old('region', $team?->region)" :error="$errors->first('region')" hint="مانند تهران، ایران؛ این فیلد صرفاً برای معرفی تیم است و شرایط عضویت را تغییر نمی‌دهد." />
                <x-modern.forms.textarea name="description" label="توضیحات" rows="5" maxlength="5000" dir="auto" :value="old('description', $team?->description)" :error="$errors->first('description')" />
                <div class="tw:grid tw:gap-3">
                    <x-modern.forms.file-upload name="avatar" id="team-avatar" label="تصویر تیم" accept="image/jpeg,image/png,image/webp" hint="JPG، PNG یا WebP؛ حداکثر ۲ مگابایت." :error="$errors->first('avatar')" :preview="$team?->avatar_path ? $team->avatar() : null" ratio="1:1" />
                    @if ($team?->avatar_path)<x-modern.forms.checkbox name="remove_avatar" label="حذف تصویر فعلی" />@endif
                    <x-modern.forms.file-upload name="cover" id="team-cover" label="تصویر کاور تیم" accept="image/jpeg,image/png,image/webp" hint="حداکثر ۵ مگابایت؛ حداقل ۶۰۰×۲۰۰ پیکسل؛ نسبت پیشنهادی ۳:۱." :error="$errors->first('cover')" :preview="$team?->coverUrl()" ratio="3:1" />
                    @if ($team?->cover_path)<x-modern.forms.checkbox name="remove_cover" label="حذف کاور فعلی" />@endif
                    @unless ($team)<p class="ui-muted tw:text-sm">اگر عضو اول شخص دیگری است، تصاویر را پس از پذیرش پیشنهاد ایجاد تیم اضافه کنید.</p>@endunless
                </div>
                </x-modern.ui.card>
                </div>
                <x-modern.ui.card data-glass="dense">
                    <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3">
                        <span class="ui-muted">پیش از ثبت، اطلاعات تیم را بررسی کنید.</span>
                        <x-modern.ui.button type="submit"><x-modern.ui.icon name="check" />{{ $team ? 'ذخیره تغییرات' : 'ایجاد تیم' }}</x-modern.ui.button>
                    </div>
                </x-modern.ui.card>
            </form>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
