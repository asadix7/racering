@php
    $firstMember = is_scalar(old('first_member_username')) ? trim((string) old('first_member_username')) : '';
    $title = $team ? 'ویرایش تیم' : 'ایجاد تیم';
    $back = route('dashboard.teams.index', array_merge($team ? ['team'=>$team->public_id] : [], ['theme'=>request()->query('theme') === 'dark' ? 'dark' : 'light']));
@endphp
<x-modern.team-panel.layout :title="$title">
    <x-modern.layouts.page size="wide" class="ui-team-editor-page">
        <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌های من','href'=>$back],['label'=>$title]]" />
        <x-modern.layouts.page-header :title="$title" :description="$team ? 'هویت و اطلاعات عمومی تیم را مدیریت کنید.' : 'هویت تیم و بازی مورد نظر را مشخص کنید.'" />
        @if ($errors->any())
            <x-modern.feedback.alert tone="error" class="tw:mb-4">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </x-modern.feedback.alert>
        @endif
        <form data-async-form data-team-identity-form method="POST" action="{{ $team ? route('dashboard.teams.update', $team->public_id) : route('dashboard.teams.store') }}" class="ui-profile-editor ui-team-editor" x-data="teamEditor" data-member-mode="{{ !$team && $firstMember !== '' ? 'other' : 'self' }}" data-public-base="{{ url('/teams') }}" data-preflight-url="{{ route('dashboard.teams.preflight', [], false) }}" data-editor-team="{{ $team?->public_id }}" enctype="multipart/form-data">
            @csrf
            @if ($team) @method('PATCH') @endif
            <x-modern.ui.card data-glass="dense" class="ui-editor-section" data-editor-section="identity">
                <x-modern.ui.section-heading title="هویت تیم" description="نام، بازی و نشانی عمومی تیم" />
                @if ($team)<div class="ui-team-editor-current">@if ($team->avatar_path)<img class="ui-team-editor-avatar" src="{{ $team->avatar() }}" alt="" width="48" height="48">@else<x-modern.ui.avatar :name="$team->name" size="md" />@endif<div><strong><bdi>{{ $team->name }}</bdi></strong><p class="ui-muted">اطلاعات فعلی تیم</p></div></div>@endif
                <div class="ui-editor-fields">
                    @unless ($team)
                        <x-modern.forms.select name="game_id" x-on:change="schedule('membership')" label="بازی" required :error="$errors->first('game_id')">
                            <option value="">انتخاب بازی</option>
                            @foreach ($games as $game)
                                <option value="{{ $game->id }}" @selected(is_scalar(old('game_id')) && (string) old('game_id') === (string) $game->id)>{{ $game->faName ?: $game->name }}</option>
                            @endforeach
                        </x-modern.forms.select>
                    @endunless
                    <x-modern.forms.input name="name" label="نام تیم" required maxlength="255" dir="auto" :value="old('name', $team?->name)" :error="$errors->first('name')" />
                    <x-modern.forms.input name="username" label="نام کاربری عمومی تیم" :required="(bool) $team" maxlength="30" dir="ltr" x-model="username" x-on:input="schedule('username')"
                        :value="old('username', $team?->username)" :error="$errors->first('username')"
                        hint="۳ تا ۳۰ نویسه انگلیسی کوچک، عدد، خط تیره یا زیرخط. هنگام ایجاد، در صورت خالی بودن خودکار تولید می‌شود." />
                </div>
                <x-modern.forms.editor-check kind="username" />
                <div class="ui-team-editor-url"><span>نشانی عمومی تیم</span><bdi dir="ltr" x-text="publicAddress">{{ url('/teams') }}/{{ $team?->username ?? '…' }}</bdi></div>
            </x-modern.ui.card>
            @unless ($team)
                <x-modern.ui.card data-glass="dense" class="ui-editor-section" data-editor-section="membership">
                    <x-modern.ui.section-heading title="نخستین عضو تیم" description="ایجاد مستقیم یا ارسال پیشنهاد ایجاد تیم" />
                    <div class="ui-team-member-options" x-cloak role="group" aria-label="روش ایجاد تیم">
                        <label class="ui-team-member-option"><input type="radio" name="editor_member_mode" value="self" x-model="mode" x-on:change="schedule('membership')"><span><strong>خودم نخستین عضو تیم هستم</strong><small>ایجاد مستقیم تیم و شروع مدیریت</small></span></label>
                        <label class="ui-team-member-option"><input type="radio" name="editor_member_mode" value="other" x-model="mode"><span><strong>انتخاب کاربر دیگر</strong><small>ارسال پیشنهاد و انتظار برای پذیرش عضو</small></span></label>
                    </div>
                    <div x-show="mode === 'other'">
                        <x-modern.forms.input name="first_member_username" label="نام کاربری نخستین عضو" maxlength="255" dir="ltr"
                            :value="$firstMember" :error="$errors->first('first_member_username')" x-bind:disabled="mode === 'self'" x-bind:required="mode === 'other'" x-on:input="schedule('membership')"
                            hint="نام کاربری دقیق شخص مورد نظر را وارد کنید." />
                    </div>
                    <x-modern.forms.editor-check kind="membership" />
                    <noscript><p class="ui-muted">برای ایجاد مستقیم، نام کاربری نخستین عضو را خالی بگذارید. برای ارسال پیشنهاد، تصاویر را انتخاب نکنید.</p></noscript>
                </x-modern.ui.card>
            @endunless
            <x-modern.ui.card data-glass="dense" class="ui-editor-section" data-editor-section="media">
                <x-modern.ui.section-heading title="تصاویر تیم" description="لوگو و تصویر پس‌زمینه پروفایل" />
                @unless ($team)<p class="ui-muted" x-show="mode === 'other'" x-cloak>پس از پذیرش پیشنهاد ایجاد تیم، می‌توانید لوگو و کاور را اضافه کنید. فایل‌های انتخاب‌شده تا بازگشت به حالت ایجاد مستقیم در مرورگر باقی می‌مانند و ارسال نمی‌شوند.</p>@endunless
                <fieldset class="ui-team-editor-media-fieldset" x-show="mode !== 'other'" x-bind:disabled="mode === 'other'">
                <div class="ui-editor-media">
                    <div class="ui-editor-media-field">
                        <x-modern.forms.file-upload name="avatar" id="team-avatar" label="تصویر تیم (لوگو)" accept="image/jpeg,image/png,image/webp" hint="JPG، PNG یا WebP؛ حداکثر ۲ مگابایت." :error="$errors->first('avatar')" :preview="$team?->avatar_path ? $team->avatar() : null" ratio="1:1" :enhanced="true" :max-bytes="2 * 1024 * 1024" />
                        @if ($team?->avatar_path)<x-modern.forms.checkbox name="remove_avatar" label="حذف لوگوی فعلی" :checked="(bool) old('remove_avatar')" />@endif
                    </div>
                    <div class="ui-editor-media-field">
                        <x-modern.forms.file-upload name="cover" id="team-cover" label="تصویر کاور تیم" accept="image/jpeg,image/png,image/webp" hint="حداکثر ۵ مگابایت؛ ابعاد ۶۰۰×۲۰۰ تا ۶۰۰۰×۶۰۰۰ پیکسل؛ نسبت پیشنهادی ۳:۱." :error="$errors->first('cover')" :preview="$team?->cover_path ? $team->coverUrl() : null" ratio="3:1" :enhanced="true" :max-bytes="5 * 1024 * 1024" :min-width="600" :min-height="200" :max-width="6000" :max-height="6000" />
                        @if ($team?->cover_path)<x-modern.forms.checkbox name="remove_cover" label="حذف کاور فعلی" :checked="(bool) old('remove_cover')" />@endif
                    </div>
                </div>
                </fieldset>
            </x-modern.ui.card>
            <x-modern.ui.card data-glass="dense" class="ui-editor-section" data-editor-section="about">
                <x-modern.ui.section-heading title="معرفی تیم" description="اطلاعات قابل نمایش در پروفایل عمومی" />
                <div class="ui-editor-fields">
                    <x-modern.forms.input name="tagline" label="شعار تیم" maxlength="255" dir="auto" :value="old('tagline', $team?->tagline)" :error="$errors->first('tagline')" />
                    <x-modern.forms.input name="region" label="منطقه جغرافیایی تیم" maxlength="120" dir="auto" :value="old('region', $team?->region)" :error="$errors->first('region')" hint="مانند تهران، ایران؛ این فیلد صرفاً برای معرفی تیم است و شرایط عضویت را تغییر نمی‌دهد." />
                </div>
                <x-modern.forms.textarea name="description" label="توضیحات" rows="5" maxlength="5000" dir="auto" :value="old('description', $team?->description)" :error="$errors->first('description')" />
            </x-modern.ui.card>
            <div class="ui-editor-actions">
                <span class="ui-muted" x-text="mode === 'other' ? 'تیم پس از پذیرش پیشنهاد ایجاد می‌شود.' : 'پیش از ثبت، اطلاعات تیم را بررسی کنید.'">پیش از ثبت، اطلاعات تیم را بررسی کنید.</span>
                <div class="ui-editor-action-buttons">
                    <x-modern.ui.button variant="secondary" :href="$back">انصراف</x-modern.ui.button>
                    <x-modern.ui.button type="submit"><x-modern.ui.icon name="check" /><span x-text="mode === 'other' ? 'ارسال پیشنهاد ایجاد تیم' : $el.dataset.defaultLabel" data-default-label="{{ $team ? 'ذخیره تغییرات' : 'ایجاد تیم' }}">{{ $team ? 'ذخیره تغییرات' : 'ایجاد تیم' }}</span></x-modern.ui.button>
                </div>
            </div>
        </form>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
