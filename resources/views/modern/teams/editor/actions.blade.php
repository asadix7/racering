<div class="ui-editor-actions">
                <span class="ui-muted" x-text="mode === 'other' ? 'تیم پس از پذیرش پیشنهاد ایجاد می‌شود.' : 'پیش از ثبت، اطلاعات تیم را بررسی کنید.'">پیش از ثبت، اطلاعات تیم را بررسی کنید.</span>
                <div class="ui-editor-action-buttons">
                    @if($team)<x-modern.ui.button variant="secondary" :href="$back">انصراف</x-modern.ui.button>@endif
                    <x-modern.ui.button type="submit"><x-modern.ui.icon name="check" /><span x-text="mode === 'other' ? 'ارسال پیشنهاد ایجاد تیم' : $el.dataset.defaultLabel" data-default-label="{{ $team ? 'ذخیره تغییرات' : 'ایجاد تیم' }}">{{ $team ? 'ذخیره تغییرات' : 'ایجاد تیم' }}</span></x-modern.ui.button>
                </div>
            </div>
