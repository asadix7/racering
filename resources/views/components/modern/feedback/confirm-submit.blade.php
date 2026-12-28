@props(['id','title','description'=>null,'variant'=>'primary','disabled'=>false,'consentName'=>'consent'])
<x-modern.ui.button type="button" :variant="$variant" data-confirm-trigger :data-confirm-open="$id" :disabled="$disabled">{{ $title }}</x-modern.ui.button>
<x-modern.feedback.dialog :id="$id" :title="$title" :description="$description" size="sm">
    <p class="ui-muted">پیش از ادامه، اطلاعات و آثار عملیات را بررسی کنید.</p>
    {{ $slot }}
    <x-modern.forms.checkbox :name="$consentName" required disabled data-confirm-consent label="اطلاعات و شرایط عملیات را تأیید می‌کنم." />
    <x-slot:actions>
        <x-modern.ui.button variant="secondary" data-ui-kit-close>بازگشت</x-modern.ui.button>
        <x-modern.ui.button type="submit" :variant="$variant" data-confirm-submit>تأیید نهایی</x-modern.ui.button>
    </x-slot:actions>
</x-modern.feedback.dialog>
<noscript><x-modern.forms.checkbox :name="$consentName" required label="شرایط عملیات را تأیید می‌کنم." /><x-modern.ui.button type="submit" :variant="$variant" :disabled="$disabled">{{ $title }}</x-modern.ui.button></noscript>
