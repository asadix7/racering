@props(['team','tariff','limits'])
<x-modern.ui.card id="membership-tariff" data-glass="dense" :class="$attributes->get('class', '').' ui-editor-section'">
    <x-modern.ui.section-heading title="تعرفه سالانه عضویت" description="مبلغ عضویت جدید و تمدیدهای آتی" />
    <x-modern.ui.stat-card label="تعرفه فعلی" :value="$tariff['amount'] === 0 ? 'رایگان' : number_format($tariff['amount']).' تومان'" icon="wallet" />
    <p class="ui-muted">برای عضویت رایگان عدد صفر را وارد کنید. بازه مجاز تعرفه پولی: {{ number_format($limits['min']) }} تا {{ number_format($limits['max']) }} تومان در سال.</p>
    @if ($tariff['amount'] > 0 && ($tariff['amount'] < $limits['min'] || $tariff['amount'] > $limits['max']))
        <x-modern.feedback.alert tone="warning">تعرفه فعلی خارج از بازه جدید است. برای تغییر مبلغ، بازه مجاز را رعایت کنید.</x-modern.feedback.alert>
    @endif
    <x-modern.feedback.alert tone="info">تغییر تعرفه، مبلغ پرداخت‌های قبلی یا اعتبار عضویت‌های موجود را تغییر نمی‌دهد. ثبت تعرفه به‌تنهایی پرداخت یا برداشت مالی انجام نمی‌دهد.</x-modern.feedback.alert>
    <form data-async-form method="POST" action="{{ route('dashboard.teams.finance.membership', ['publicId'=>$team->public_id,'operation'=>'tariff']) }}" class="tw:grid tw:gap-3">
        @csrf
        {{-- Keep the revision from the current quote on fresh render, never from old input. --}}
        <input type="hidden" name="revision" value="{{ $tariff['revision_id'] }}">
        @if ($errors->has('revision'))<p role="alert" class="ui-error">{{ $errors->first('revision') }} مبلغ و تعرفه فعلی را دوباره بررسی کنید.</p>@endif
        <x-modern.forms.input name="amount" id="membership-annual-fee" label="مبلغ سالانه (تومان)" type="number" min="0" max="{{ $limits['max'] }}" step="1" inputmode="numeric" dir="ltr" required
            :value="old('amount', $tariff['amount'])" :error="$errors->first('amount')" hint="عدد صحیح به تومان، بدون جداکننده؛ صفر برای رایگان." />
        <x-modern.forms.checkbox name="confirm_tariff" label="مبلغ جدید را بررسی و تأیید کردم." required />
        <div class="ui-editor-action-buttons">
            <x-modern.ui.button type="submit"><x-modern.ui.icon name="check" />ذخیره تعرفه</x-modern.ui.button>
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index', ['team'=>$team->public_id])">بازخوانی تعرفه</x-modern.ui.button>
        </div>
    </form>
</x-modern.ui.card>
