<div class="ui-editor-actions">
                <span class="ui-muted">پیش از ثبت، اطلاعات تیم را بررسی کنید.</span>
                <div class="ui-editor-action-buttons">
                    @if($team)<x-modern.ui.button variant="secondary" :href="$back">انصراف</x-modern.ui.button>@endif
                    <x-modern.ui.button type="submit"><x-modern.ui.icon name="check" /><span>{{ $team ? 'ذخیره تغییرات' : 'ایجاد تیم' }}</span></x-modern.ui.button>
                </div>
            </div>
