<x-modern.ui.card id="my-requests" data-glass="dense" class="tw:mb-4">
    <x-modern.ui.section-heading title="درخواست‌های من" description="وضعیت درخواست‌های عضویت ارسالی شما" />
    @forelse ($outgoing as $item)
        @php($quote = $paymentQuotes[$item->team_id] ?? null)
        @php($status = in_array($item->status, ['pending', 'transfer_ready'], true) && \Illuminate\Support\Carbon::parse($item->expires_at)->lte(now()) ? 'expired' : $item->status)
        <x-modern.ui.member-card :data-async-key="'outgoing-'.$item->id" :name="$item->name" class="tw:my-2">
            <x-modern.ui.date-time :value="$item->created_at" />
            <x-modern.ui.status :value="$status" :labels="['pending'=>'در انتظار بررسی','accepted'=>'پذیرفته شده','rejected'=>'رد شده','expired'=>'منقضی شده','transfer_ready'=>'آماده تغییر تیم','cancelled'=>'لغو شده']" :tones="['pending'=>'warning','accepted'=>'success','transfer_ready'=>'info']" />
            @if ($status === 'pending' && ($quote['amount'] ?? 0) > 0 && in_array((int) $item->id,$approvedRequests,true))
                <x-modern.ui.badge>تأیید شده؛ در انتظار پرداخت</x-modern.ui.badge>
                @if ($paymentBlocked[$item->team_id] ?? true)
                    <p class="ui-muted">ابتدا وضعیت عضویت فعلی در همین بازی را تعیین تکلیف کنید.</p>
                @else
                    <x-modern.public.payment-confirmation :id="'pay-request-'.$item->id" :team-public-id="$item->team_public_id" :team-name="$item->name" :quote="$quote" :balance="$walletBalance" :request-id="$item->id" />
                @endif
            @endif
            @if ($status === 'transfer_ready')
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.transfer.index', ['consent' => $item->id])">ادامه تغییر تیم</x-modern.ui.button>
            @endif
        </x-modern.ui.member-card>
    @empty
        <x-modern.feedback.empty-state title="هنوز درخواست عضویتی ارسال نکرده‌اید." />
    @endforelse
    {{ $outgoing->links('modern.teams.pagination') }}
    @if ($hasPendingTransfer)
        <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.transfer.index')">پیگیری تغییر تیم در انتظار تأیید پیامکی</x-modern.ui.button>
    @endif
</x-modern.ui.card>
