<x-modern.ui.card data-glass="dense" class="ui-editor-section" data-editor-section="media">
                <x-modern.ui.section-heading title="تصاویر تیم" description="لوگو و تصویر پس‌زمینه پروفایل" />
                @unless ($team)<p class="ui-muted" x-show="mode === 'other'" x-cloak>پس از پذیرش پیشنهاد ایجاد تیم، می‌توانید لوگو و کاور را اضافه کنید. فایل‌های انتخاب‌شده تا بازگشت به حالت ایجاد مستقیم در مرورگر باقی می‌مانند و ارسال نمی‌شوند.</p>@endunless
                @unless($team)<p class="ui-muted" x-cloak x-show="mode !== 'other' && gameCover && !coverFile">در صورت انتخاب‌نکردن کاور اختصاصی، تصویر بازی نمایش داده می‌شود.</p>@endunless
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
