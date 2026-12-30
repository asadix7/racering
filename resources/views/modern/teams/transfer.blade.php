<x-modern.team-panel.layout title="انتقال عضویت">
    <x-modern.layouts.page size="wide" class="ui-team-polish-page ui-team-operations">
        @php($theme = request()->query('theme') === 'dark' ? 'dark' : 'light')
        <x-modern.navigation.breadcrumb :items="[['label'=>'عضویت و دعوت‌ها','href'=>route('dashboard.teams.membership.index',['theme'=>$theme])],['label'=>'انتقال عضویت']]" />
        <x-modern.layouts.page-header title="انتقال عضویت تیم" description="انتقال امن با تأیید پیامکی">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index',['theme'=>$theme])">بازگشت به عضویت</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        <x-modern.feedback.form-notices :messages="$errors->all()" />
        @if (!$verified)
            <x-modern.feedback.notice tone="warning">برای انتقال، شماره تلفن تأییدشده الزامی است.</x-modern.feedback.notice>
        @endif
        @if ($pending || ($target && $source))
            <x-modern.ui.card data-glass="medium" class="tw:mb-4">
                <x-modern.navigation.steps :items="['بررسی انتقال','تأیید پیامکی','تکمیل انتقال']" :current="$pending ? 2 : 1" />
            </x-modern.ui.card>
        @endif
        <div class="ui-team-operational-grid {{ $pending && $target && $source ? '' : 'ui-team-operational-grid--single' }}">
        @if ($target && $source)
            <x-modern.ui.card data-glass="dense">
                <x-modern.ui.section-heading title="۱. بررسی انتقال" />
                <div class="ui-transition-summary">
                    <x-modern.ui.member-card :name="$source->name" subtitle="تیم مبدأ" :avatar="$source->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($source->avatar_path) : null" />
                    <span aria-hidden="true">←</span>
                    <x-modern.ui.member-card :name="$target->name" subtitle="تیم مقصد" :avatar="$target->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($target->avatar_path) : null" />
                </div>
                <p class="ui-muted tw:my-3 tw:text-sm">پس از تأیید کد، عضویت و نقش کاپیتانی شما در تیم مبدأ خاتمه می‌یابد. مالکیت تیم منتقل نمی‌شود و سوابق و قفل‌های مسابقه حفظ می‌شوند. تا زمان تأیید موفق، عضویت فعلی تغییر نمی‌کند.</p>
                <p>تعرفه مقصد: <x-modern.public.membership-price :amount="$quote['amount']" /></p>
                <p class="ui-muted">اعتبار و پرداخت‌های مبدأ به مقصد منتقل نمی‌شوند؛ بازپرداخت خودکار انجام نمی‌شود.</p>
                @if ($quote['amount'] > 0)
                    <p>موجودی کیف پول شخصی: {{ number_format($walletBalance) }} تومان</p>
                    @if ($walletBalance < $quote['amount'])
                        <x-modern.feedback.alert tone="warning">موجودی کافی نیست.</x-modern.feedback.alert>
                        <x-modern.ui.button :href="route('dashboard.wallet')" data-async-native>کیف پول شخصی</x-modern.ui.button>
                    @endif
                @endif
                @if ($lastMember)
                    <x-modern.feedback.notice tone="warning">{{ \App\Services\Team\TeamMembershipTransfer::LAST_MEMBER_MESSAGE }}</x-modern.feedback.notice>
                    <p class="ui-muted tw:text-sm">پیش از انتقال، وضعیت تیم مبدأ را در پنل تیم بررسی کنید. هیچ انتقال یا انحلالی به‌صورت خودکار انجام نمی‌شود.</p>
                    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', ['team'=>$source->public_id, 'theme'=>$theme])">مشاهده تیم مبدأ</x-modern.ui.button>
                @endif
                @if (!$lastMember && $verified && $walletBalance >= $quote['amount'])
                    <form method="POST" action="{{ route('dashboard.teams.transfer.issue') }}" class="tw:grid tw:gap-3">
                        @csrf
                        <input type="hidden" name="target" value="{{ $target->public_id }}">
                        @if ($consent !== null)<input type="hidden" name="consent" value="{{ $consent }}">@endif
                        <x-modern.feedback.confirm-panel title="تأیید شرایط انتقال" description="تا زمان تأیید موفق کد، عضویت فعلی تغییر نمی‌کند." />
                        @if ($quote['amount'] > 0)
                            <input type="hidden" name="revision" value="{{ $quote['revision_id'] }}">
                            <input type="hidden" name="amount" value="{{ $quote['amount'] }}">
                            <x-modern.forms.checkbox name="confirm_payment" label="پرداخت تعرفه مقصد پس از تأیید پیامکی را می‌پذیرم." required />
                        @endif
                        <x-modern.forms.checkbox name="acknowledge" label="شرایط انتقال را خوانده و تأیید می‌کنم." required />
                        <x-modern.ui.button type="submit" variant="primary">ارسال کد پیامکی</x-modern.ui.button>
                    </form>
                @endif
            </x-modern.ui.card>
        @endif
        @if ($pending)
            <x-modern.ui.card data-glass="dense">
                <x-modern.ui.section-heading title="۲. تأیید انتقال در انتظار"><x-modern.ui.badge tone="warning">در انتظار کد</x-modern.ui.badge></x-modern.ui.section-heading>
                <div class="ui-transition-summary"><x-modern.ui.member-card :name="$pending->source_name" subtitle="تیم مبدأ" /><span aria-hidden="true">←</span><x-modern.ui.member-card :name="$pending->target_name" subtitle="تیم مقصد" /></div>
                <p class="ui-muted">تلاش باقی‌مانده: {{ max(0, 5 - (int) $pending->attempts) }}</p>
                <x-modern.feedback.countdown :expires-at="\Illuminate\Support\Carbon::parse($pending->expires_at)->toIso8601String()" />
                <form method="POST" action="{{ route('dashboard.teams.transfer.confirm') }}" class="tw:mt-3 tw:grid tw:gap-3">
                    @csrf
                    <input type="hidden" name="transfer_id" value="{{ $pending->id }}">
                    @if ($pendingQuote !== null)
                        <x-modern.feedback.confirm-panel title="مبلغ مورد تأیید" :description="number_format($pendingQuote['amount']).' تومان از کیف پول شخصی'" />
                        <x-modern.forms.checkbox name="confirm_payment" label="برداشت مبلغ فوق و انتقال عضویت را تأیید می‌کنم." required />
                    @endif
                    <x-modern.forms.otp id="membership-otp" :error="$errors->first('code')" />
                    <x-modern.ui.button type="submit" variant="primary">تأیید نهایی انتقال</x-modern.ui.button>
                </form>
            </x-modern.ui.card>
        @elseif (!$target)
            <x-modern.ui.card><x-modern.feedback.empty-state title="انتقال فعالی ندارید." description="برای شروع دوباره از دعوت یا شناسه تیم مقصد استفاده کنید." /></x-modern.ui.card>
        @endif
        </div>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
