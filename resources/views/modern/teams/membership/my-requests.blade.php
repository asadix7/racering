<x-modern.ui.card id="my-requests" class="tw:mb-4">
    <x-modern.ui.section-heading title="درخواست‌های من" description="وضعیت درخواست‌های عضویت ارسالی شما" />
    @forelse ($outgoing as $item)
        @php($status = in_array($item->status, ['pending', 'transfer_ready'], true) && \Illuminate\Support\Carbon::parse($item->expires_at)->lte(now()) ? 'expired' : $item->status)
        <div class="tw:my-3 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
            <div>
                <strong dir="auto">{{ $item->name }}</strong>
                <p class="ui-muted"><x-modern.ui.date-time :value="$item->created_at" /></p>
            </div>
            <x-modern.ui.status :value="$status" :labels="['pending'=>'در انتظار بررسی','accepted'=>'پذیرفته شده','rejected'=>'رد شده','expired'=>'منقضی شده','transfer_ready'=>'آماده تغییر تیم','cancelled'=>'لغو شده']" :tones="['pending'=>'warning','accepted'=>'success','transfer_ready'=>'info']" />
            @if ($status === 'transfer_ready')
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.transfer.index', ['consent' => $item->id])">ادامه تغییر تیم</x-modern.ui.button>
            @endif
        </div>
    @empty
        <x-modern.feedback.empty-state title="هنوز درخواست عضویتی ارسال نکرده‌اید." />
    @endforelse
    {{ $outgoing->links('modern.teams.pagination') }}
    @if ($hasPendingTransfer)
        <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.transfer.index')">پیگیری تغییر تیم در انتظار تأیید پیامکی</x-modern.ui.button>
    @endif
</x-modern.ui.card>
