<x-modern.team-panel.layout title="انتقال عضویت">
    <x-modern.layouts.page size="compact">
        <x-modern.layouts.page-header title="انتقال عضویت تیم" description="انتقال امن با تأیید پیامکی">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index')">بازگشت به عضویت</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        <x-modern.feedback.form-notices :messages="$errors->all()" />
        @if (!$verified)
            <p role="alert" class="tw:rounded-lg tw:bg-red-50 tw:p-3">برای انتقال، شماره تلفن تأییدشده الزامی است.</p>
        @endif
        @if ($target && $source)
            <x-modern.ui.card class="tw:mb-4">
                <x-modern.ui.section-heading title="۱. بررسی انتقال" />
                <div class="ui-transition-summary"><div><span class="ui-muted">مبدأ</span><strong dir="auto">{{ $source->name }}</strong></div><span aria-hidden="true">←</span><div><span class="ui-muted">مقصد</span><strong dir="auto">{{ $target->name }}</strong></div></div>
                <p class="tw:my-3 tw:text-sm tw:text-slate-700">پس از تأیید کد، عضویت و نقش کاپیتانی شما در تیم مبدأ خاتمه می‌یابد. مالکیت تیم منتقل نمی‌شود و سوابق و قفل‌های مسابقه حفظ می‌شوند. تا زمان تأیید موفق، عضویت فعلی تغییر نمی‌کند.</p>
                @if ($verified)
                    <form method="POST" action="{{ route('dashboard.teams.transfer.issue') }}" class="tw:grid tw:gap-3">
                        @csrf
                        <input type="hidden" name="target" value="{{ $target->public_id }}">
                        @if ($consent !== null)<input type="hidden" name="consent" value="{{ $consent }}">@endif
                        <x-modern.forms.checkbox name="acknowledge" label="شرایط انتقال را خوانده و تأیید می‌کنم." required />
                        <x-modern.ui.button type="submit" variant="primary">ارسال کد پیامکی</x-modern.ui.button>
                    </form>
                @endif
            </x-modern.ui.card>
        @endif
        @if ($pending)
            <x-modern.ui.card>
                <x-modern.ui.section-heading title="۲. تأیید انتقال در انتظار" />
                <p>{{ $pending->source_name }} ← {{ $pending->target_name }}</p>
                <p class="ui-muted">تلاش باقی‌مانده: {{ max(0, 5 - (int) $pending->attempts) }}</p>
                <x-modern.feedback.countdown :expires-at="\Illuminate\Support\Carbon::parse($pending->expires_at)->toIso8601String()" />
                <form method="POST" action="{{ route('dashboard.teams.transfer.confirm') }}" class="tw:mt-3 tw:grid tw:gap-3">
                    @csrf
                    <input type="hidden" name="transfer_id" value="{{ $pending->id }}">
                    <x-modern.forms.otp id="membership-otp" :error="$errors->first('code')" />
                    <x-modern.ui.button type="submit" variant="primary">تأیید نهایی انتقال</x-modern.ui.button>
                </form>
            </x-modern.ui.card>
        @elseif (!$target)
            <x-modern.ui.card><x-modern.feedback.empty-state title="انتقال فعالی ندارید." description="برای شروع دوباره از دعوت یا شناسه تیم مقصد استفاده کنید." /></x-modern.ui.card>
        @endif
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
