<x-modern.ui.card id="invitations" data-glass="dense" class="tw:mb-4">
    <x-modern.ui.section-heading title="دعوت‌نامه‌ها" />
    @forelse ($invitations as $invitation)
        @php($quote = $paymentQuotes[$invitation->team_id] ?? null)
        @php($paid = ($quote['amount'] ?? 0) > 0)
        <x-modern.ui.member-card :name="$invitation->name" subtitle="دعوت به عضویت" class="tw:my-2">
            <x-modern.ui.button variant="secondary" :data-ui-kit-open="'invitation-'.$invitation->id" :aria-controls="'invitation-'.$invitation->id" aria-haspopup="dialog">بررسی دعوت</x-modern.ui.button>
        </x-modern.ui.member-card>
        <x-modern.feedback.dialog :id="'invitation-'.$invitation->id" title="بررسی دعوت‌نامه" size="sm">
            <x-modern.feedback.confirm-panel :title="$invitation->name" description="با پذیرش دعوت، شرایط عضویت و انتقال احتمالی توسط سامانه بررسی می‌شود." />
            @if ($paid)
                <x-modern.public.membership-price :amount="$quote['amount']" />
                <p class="ui-muted">پذیرش دعوت پولی فقط پس از تأیید و پرداخت توسط خود شما انجام می‌شود.</p>
                <form data-async-form method="POST" action="{{ route('dashboard.teams.membership.resolve') }}">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ $invitation->id }}">
                    <x-modern.ui.button type="submit" variant="secondary" name="accept" value="0">رد دعوت</x-modern.ui.button>
                </form>
            @elseif ($quote !== null)
                @include('modern.teams.resolve-form', ['requestId' => $invitation->id])
            @else
                <p class="ui-muted">عضویت در این تیم فعلاً در دسترس نیست.</p>
            @endif
        </x-modern.feedback.dialog>
        @if ($paid)
            @if ($paymentBlocked[$invitation->team_id] ?? true)
                <form data-async-form method="POST" action="{{ route('dashboard.teams.membership.resolve') }}" class="tw:my-2">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ $invitation->id }}">
                    <input type="hidden" name="accept" value="1">
                    <p class="ui-muted">پذیرش برای انتقال؛ هنوز هیچ وجهی برداشت نمی‌شود.</p>
                    <x-modern.ui.button type="submit">پذیرش دعوت برای انتقال</x-modern.ui.button>
                </form>
            @else
                <x-modern.public.payment-confirmation :id="'pay-invite-'.$invitation->id" :team-public-id="$invitation->team_public_id" :team-name="$invitation->name" :quote="$quote" :balance="$walletBalance" :request-id="$invitation->id" />
            @endif
        @endif
    @empty
        <x-modern.feedback.empty-state title="دعوت‌نامه فعالی ندارید." />
    @endforelse
    {{ $invitations->links('modern.teams.pagination') }}
    @foreach ($consents as $consent)
        <p class="tw:mt-3 tw:text-sm">{{ $consent->name }} — دعوت پذیرفته شده؛ تغییر تیم لازم است.
            <a href="{{ route('dashboard.teams.transfer.index', ['consent' => $consent->id]) }}" class="ui-button" data-variant="secondary">ادامه انتقال عضویت</a>
        </p>
    @endforeach
    {{ $consents->links('modern.teams.pagination') }}
</x-modern.ui.card>
