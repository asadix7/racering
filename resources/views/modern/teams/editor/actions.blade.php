<div class="ui-editor-actions">
                <span class="ui-muted">پیش از ثبت، اطلاعات تیم را بررسی کنید.</span>
                <div class="ui-editor-action-buttons">
                    @if($team)<x-modern.ui.button variant="secondary" :href="$back">انصراف</x-modern.ui.button>@endif
                    <x-modern.ui.button type="submit" data-team-create-submit="{{ $team ? 'false' : 'true' }}"><x-modern.ui.icon name="check" /><span data-submit-label>{{ $team ? 'ذخیره تغییرات' : 'ایجاد تیم' }}</span></x-modern.ui.button>
                    @unless($team)
                        <span class="ui-muted" role="status" aria-live="polite" data-team-create-status hidden>در حال ایجاد تیم…</span>
                    @endunless
                </div>
            </div>
