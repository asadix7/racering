<x-modern.ui.card data-glass="dense" class="ui-editor-section" data-editor-section="review">
    <x-modern.ui.section-heading title="بررسی اطلاعات" description="پیش از ثبت نهایی، اطلاعات واردشده را مرور کنید." />
    <div x-cloak class="ui-team-create-preview">
        <div class="ui-team-create-preview-hero">
        <div class="ui-team-create-preview-cover">
            <img x-show="reviewCover" x-bind:src="reviewCover || null" alt="" x-on:error="$el.hidden=true" x-on:load="$el.hidden=false">
        </div>
        <div class="ui-team-create-preview-identity">
            <img x-show="reviewAvatar" x-bind:src="reviewAvatar || null" alt="">
            <span class="ui-avatar" x-show="!reviewAvatar" x-text="(review.name || 'ت').slice(0,1)"></span>
            <div><span class="ui-team-preview-eyebrow">پیش‌نمایش پروفایل</span><strong dir="auto" x-text="review.name || 'نام تیم'"></strong><p class="ui-muted" x-text="gameLabel"></p></div>
        </div>
        </div>
        <dl class="ui-key-grid ui-team-review-details">
            <x-modern.ui.key-value label="نام کاربری"><bdi x-text="username.trim() || 'تولید خودکار'"></bdi></x-modern.ui.key-value>
            <x-modern.ui.key-value label="روش ایجاد"><span x-text="mode === 'other' ? 'پیشنهاد ایجاد تیم' : 'ایجاد مستقیم'"></span></x-modern.ui.key-value>
            <x-modern.ui.key-value label="نخستین عضو"><bdi x-text="mode === 'other' ? review.first_member_username : 'خودم'"></bdi></x-modern.ui.key-value>
            <x-modern.ui.key-value label="شعار"><span dir="auto" x-text="review.tagline || '—'"></span></x-modern.ui.key-value>
            <x-modern.ui.key-value label="منطقه"><span dir="auto" x-text="review.region || '—'"></span></x-modern.ui.key-value>
            <x-modern.ui.key-value label="توضیحات"><span dir="auto" x-text="review.description || '—'"></span></x-modern.ui.key-value>
        </dl>
        <p class="ui-alert" data-tone="info" x-show="mode === 'other'">تصاویر انتخاب‌شده ارسال نمی‌شوند؛ تیم پس از پذیرش نخستین عضو ایجاد خواهد شد.</p>
    </div>
    <noscript><p>اطلاعات مراحل بالا را مرور کرده و سپس ثبت کنید.</p></noscript>
</x-modern.ui.card>
