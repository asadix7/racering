<x-modern.layout title="گالری سیستم طراحی آتوریت" :theme="$theme">
    <x-modern.layouts.page size="wide">
        <x-modern.layouts.page-header title="گالری سیستم طراحی آتوریت" description="داده ساختگی — فقط محیط آزمون">
            <x-modern.ui.button variant="secondary" href="#forms">فرم‌ها</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.navigation.section-links :items="[['id'=>'buttons','label'=>'عملیات'],['id'=>'forms','label'=>'فرم‌ها'],['id'=>'records','label'=>'اطلاعات']]" />
        <x-modern.ui.card id="buttons" class="tw:mb-4">
            <x-modern.ui.section-heading title="عملیات و وضعیت‌ها" />
            <div class="tw:flex tw:flex-wrap tw:gap-2">
                <x-modern.ui.button>اصلی</x-modern.ui.button>
                <x-modern.ui.button variant="secondary">ثانویه</x-modern.ui.button>
                <x-modern.ui.button variant="danger">حذف</x-modern.ui.button>
                <x-modern.ui.button variant="ghost" href="#forms">لینک</x-modern.ui.button>
                <x-modern.ui.button disabled>غیرفعال</x-modern.ui.button>
                <x-modern.ui.status value="active" :labels="['active'=>'فعال']" :tones="['active'=>'success']" data-testid="status" />
                <x-modern.ui.badge tone="warning">در انتظار</x-modern.ui.badge>
                <x-modern.ui.badge tone="error">خطا</x-modern.ui.badge>
            </div>
        </x-modern.ui.card>
        <div class="tw:grid tw:gap-4 tw:lg:grid-cols-2">
            <x-modern.ui.card id="forms">
                <x-modern.ui.section-heading title="فرم‌ها و اعتبارسنجی" />
                <x-modern.feedback.form-notices notice="ثبت آزمایشی موفق بود." :messages="['نمونه خطای اعتبارسنجی']" />
                <form method="POST" action="/gallery-submit" class="tw:grid tw:gap-3" id="gallery-form">
                    <x-modern.forms.input name="name" label="نام" :value="['invalid']" error="نام معتبر نیست." hint="نام را وارد کنید." required />
                    <x-modern.forms.select name="game" label="بازی" required><option value="1">بازی نمونه</option></x-modern.forms.select>
                    <x-modern.forms.textarea name="description" label="توضیحات" rows="3" :value="'<script>not executable</script>'" dir="auto" />
                    <x-modern.forms.checkbox name="acknowledge" label="تأیید می‌کنم." required />
                    <x-modern.forms.otp id="gallery-otp" />
                    <x-modern.feedback.countdown :expires-at="$expiresAt" />
                    <div class="tw:flex tw:flex-wrap tw:gap-2">
                        <x-modern.ui.button type="submit" name="accept" value="1">پذیرش</x-modern.ui.button>
                        <x-modern.ui.button type="submit" variant="secondary" name="accept" value="0">رد</x-modern.ui.button>
                    </div>
                </form>
            </x-modern.ui.card>
            <x-modern.ui.card id="records">
                <x-modern.ui.section-heading title="نمایش اطلاعات" />
                <x-modern.ui.identity :name="str_repeat('LongMixedName', 15)" description="نمونه فارسی و English" />
                <dl class="ui-key-grid"><x-modern.ui.key-value label="شناسه"><bdi>01ARZ3NDEKTSV4RRFFQ69G5FAV</bdi></x-modern.ui.key-value></dl>
                <x-modern.ui.table label="جدول نمونه">
                    <x-slot:head><tr><th scope="col">نام</th><th scope="col">وضعیت</th></tr></x-slot:head>
                    <tr><th scope="row">کاربر نمونه</th><td><x-modern.ui.badge tone="success">فعال</x-modern.ui.badge></td></tr>
                </x-modern.ui.table>
                <x-modern.ui.audit-entry actor="sample" :date="$date" title="تغییر نمونه">
                    <x-modern.ui.change-list :before="['limit'=>10,'private'=>'hidden']" :after="['limit'=>20,'private'=>'secret']" :labels="['limit'=>'سقف']" />
                </x-modern.ui.audit-entry>
                <x-modern.feedback.confirm-panel title="تأیید عملیات حساس" description="نمونه؛ هیچ تغییری در داده واقعی ایجاد نمی‌شود." />
                <x-modern.feedback.empty-state title="موردی وجود ندارد." description="نمونه وضعیت خالی." />
                <x-modern.navigation.pagination :paginator="$paginator" label="صفحه‌بندی نمونه" />
            </x-modern.ui.card>
        </div>
    </x-modern.layouts.page>
</x-modern.layout>
