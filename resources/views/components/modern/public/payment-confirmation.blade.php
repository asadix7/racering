@props(['id','teamPublicId','teamName','quote','balance','operation'=>'accept','requestId'=>null,'previous'=>null,'nextStart'=>null,'nextEnd'=>null,'presentation'=>'modal'])
@php
    $amount = $quote['amount'];
    $operationKey = (string) \Illuminate\Support\Str::uuid();
    $sufficient = $balance >= $amount;
@endphp
<x-modern.ui.button :data-ui-kit-open="$id" :aria-controls="$id" aria-haspopup="dialog">{{ $operation === 'renew' ? 'بررسی و تمدید عضویت' : 'بررسی و پرداخت عضویت' }}</x-modern.ui.button>
<x-modern.feedback.dialog :id="$id" title="تأیید پرداخت عضویت" size="sm" :presentation="$presentation">
    <x-modern.feedback.confirm-panel :title="$teamName" description="پرداخت از موجودی نقدی کیف پول شخصی شما انجام می‌شود.">
        <x-modern.ui.stat-card label="مبلغ قابل پرداخت" :value="number_format($amount).' تومان'" icon="wallet" />
        <p>موجودی فعلی: {{ number_format($balance) }} تومان</p>
        @if ($sufficient)<p>مانده برآوردی پس از پرداخت: {{ number_format($balance-$amount) }} تومان</p>@endif
        <p class="ui-muted">اعتبار دوره: یک سال. مبلغ و شرایط در لحظه ثبت مجدداً بررسی می‌شوند.</p>
        @if ($nextStart && $nextEnd)
            <p class="ui-muted">شروع پیش‌بینی‌شده: <x-modern.ui.date-time :value="$nextStart" /></p>
            <p class="ui-muted">پایان پیش‌بینی‌شده: <x-modern.ui.date-time :value="$nextEnd" /></p>
        @endif
    </x-modern.feedback.confirm-panel>
    @if (!$sufficient)
        <x-modern.feedback.alert tone="warning">موجودی کیف پول کافی نیست؛ کسری {{ number_format($amount-$balance) }} تومان.</x-modern.feedback.alert>
        <x-modern.ui.button :href="route('dashboard.wallet')" data-async-native>رفتن به کیف پول شخصی</x-modern.ui.button>
    @else
        <form data-async-form data-membership-payment method="POST" action="{{ route('dashboard.teams.finance.membership',['publicId'=>$teamPublicId,'operation'=>$operation]) }}" class="tw:grid tw:gap-3">
            @csrf
            <input type="hidden" name="amount" value="{{ $amount }}">
            <input type="hidden" name="revision" value="{{ $quote['revision_id'] }}">
            <input type="hidden" name="key" value="{{ $operationKey }}">
            @if ($requestId !== null)<input type="hidden" name="request_id" value="{{ $requestId }}">@endif
            @if ($previous !== null)<input type="hidden" name="previous" value="{{ $previous }}">@endif
            <x-modern.forms.checkbox name="confirm_payment" label="مبلغ و برداشت از کیف پول شخصی را تأیید می‌کنم." required />
            <x-modern.ui.button type="submit">پرداخت {{ number_format($amount) }} تومان</x-modern.ui.button>
            <p class="ui-muted">در صورت تغییر تعرفه یا نامشخص بودن نتیجه، ابتدا صفحه را بازخوانی و سوابق را بررسی کنید؛ پرداخت را تکرار نکنید.</p>
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index').'#membership-history'" data-async-native>سوابق پرداخت من</x-modern.ui.button>
        </form>
    @endif
</x-modern.feedback.dialog>
