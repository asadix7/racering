<x-modern.ui.card data-glass="dense" class="ui-editor-section" data-editor-section="about">
                <x-modern.ui.section-heading title="معرفی تیم" description="اطلاعات قابل نمایش در پروفایل عمومی" />
                <div class="ui-editor-fields">
                    <x-modern.forms.input name="tagline" label="شعار تیم" maxlength="255" dir="auto" :value="old('tagline', $team?->tagline)" :error="$errors->first('tagline')" />
                    <x-modern.forms.input name="region" label="منطقه جغرافیایی تیم" maxlength="120" dir="auto" :value="old('region', $team?->region)" :error="$errors->first('region')" hint="مانند تهران، ایران؛ این فیلد صرفاً برای معرفی تیم است و شرایط عضویت را تغییر نمی‌دهد." />
                </div>
                <x-modern.forms.textarea name="description" label="توضیحات" rows="5" maxlength="5000" dir="auto" :value="old('description', $team?->description)" :error="$errors->first('description')" />
            </x-modern.ui.card>
