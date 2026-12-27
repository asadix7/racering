@props(['team','periods'])
<x-modern.ui.card id="membership-refunds" data-glass="dense" class="tw:my-3">
    <x-modern.ui.section-heading title="بازپرداخت حق عضویت" />
    <p class="ui-muted">استرداد استثنایی پس از خاتمه عضویت، به کیف پول پرداخت‌کننده اصلی انجام می‌شود. برای هر دوره فقط یک استرداد کامل یا جزئی مجاز است.</p>
    @forelse ($periods as $period)
        <x-modern.ui.member-card :name="$period->username" :subtitle="number_format($period->amount).' تومان'">
            <x-modern.ui.date-time :value="$period->ends_at" />
            <x-modern.ui.button :data-ui-kit-open="'refund-'.$period->id" aria-haspopup="dialog">بررسی استرداد</x-modern.ui.button>
        </x-modern.ui.member-card>
        <x-modern.feedback.dialog :id="'refund-'.$period->id" title="تأیید بازپرداخت" size="sm">
            <x-modern.feedback.confirm-panel :title="$period->username" :description="'حداکثر مبلغ: '.number_format($period->amount).' تومان'" />
            <form data-async-form method="POST" action="{{ route('dashboard.teams.finance.membership',['publicId'=>$team->public_id,'operation'=>'refund']) }}" class="tw:grid tw:gap-3">
                @csrf
                <input type="hidden" name="period_id" value="{{ $period->id }}">
                <x-modern.forms.input name="amount" :id="'refund-amount-'.$period->id" label="مبلغ استرداد (تومان)" type="number" min="1" max="{{ $period->amount }}" step="1" required />
                <label>علت استرداد<textarea class="ui-control" name="reason" maxlength="500" required></textarea></label>
                <x-modern.forms.checkbox name="confirm_refund" label="مبلغ و علت استرداد را تأیید می‌کنم." required />
                <x-modern.ui.button type="submit">ثبت بازپرداخت</x-modern.ui.button>
            </form>
        </x-modern.feedback.dialog>
    @empty
        <x-modern.feedback.empty-state title="دوره قابل استردادی وجود ندارد." />
    @endforelse
    {{ $periods->links('modern.teams.pagination') }}
</x-modern.ui.card>
