@unless ($team)
                <x-modern.ui.card data-glass="dense" class="ui-editor-section" data-editor-section="membership">
                    <x-modern.ui.section-heading title="نخستین عضو تیم" description="ایجاد مستقیم یا ارسال پیشنهاد ایجاد تیم" />
                    <div class="ui-team-member-options" x-cloak role="group" aria-label="روش ایجاد تیم">
                        <label class="ui-team-member-option"><input type="radio" name="editor_member_mode" value="self" x-model="mode" x-on:change="schedule('membership')"><span><strong>خودم نخستین عضو تیم هستم</strong><small>ایجاد مستقیم تیم و شروع مدیریت</small></span></label>
                        <label class="ui-team-member-option"><input type="radio" name="editor_member_mode" value="other" x-model="mode" x-on:change="schedule('membership')"><span><strong>انتخاب کاربر دیگر</strong><small>ارسال پیشنهاد و انتظار برای پذیرش عضو</small></span></label>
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
