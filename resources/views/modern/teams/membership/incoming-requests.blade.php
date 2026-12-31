<x-modern.ui.card id="incoming-requests" data-glass="dense" class="tw:mb-4">
        <x-modern.ui.section-heading title="متقاضیان عضویت">
            <x-modern.ui.badge data-async-key="incoming-count">{{ $incomingCount }} در انتظار بررسی</x-modern.ui.badge>
        </x-modern.ui.section-heading>
        <form method="GET" action="{{ route('dashboard.teams.membership.index') }}" class="tw:my-3 tw:flex tw:flex-wrap tw:items-end tw:gap-2">
            <input type="hidden" name="section" value="management">
            <input type="hidden" name="theme" value="{{ $theme }}">
            <x-modern.forms.select name="team" label="فیلتر بر اساس تیم">
                    <option value="">همه تیم‌ها</option>
                    @foreach ($manageableTeams as $candidate)
                        <option value="{{ $candidate->public_id }}" @selected($team?->id === $candidate->id)>{{ $candidate->name }}</option>
                    @endforeach
            </x-modern.forms.select>
            <x-modern.ui.button type="submit" variant="secondary">نمایش</x-modern.ui.button>
        </form>
        @forelse ($requests as $item)
            @php($quote = $paymentQuotes[$item->team_id] ?? null)
            @php($paid = ($quote['amount'] ?? 0) > 0)
            @php($approved = in_array((int) $item->id, $approvedRequests, true))
            <x-modern.ui.member-card :name="$item->username" :subtitle="$item->team_name" class="tw:my-2">
                @if ($paid && $approved)<x-modern.ui.badge>در انتظار پرداخت متقاضی</x-modern.ui.badge>@endif
                <x-modern.ui.button variant="secondary" :data-ui-kit-open="'membership-request-'.$item->id" :aria-controls="'membership-request-'.$item->id" aria-haspopup="dialog">بررسی درخواست</x-modern.ui.button>
            </x-modern.ui.member-card>
            <x-modern.feedback.dialog :id="'membership-request-'.$item->id" title="بررسی درخواست عضویت" presentation="responsive" size="sm">
                <x-modern.feedback.confirm-panel :title="$item->username" :description="$item->team_name" />
                @if ($paid && !$approved)
                    <p class="ui-muted">تأیید مدیر فقط مجوز پرداخت است و از کیف پول متقاضی وجهی برداشت نمی‌کند.</p>
                    <form data-async-form method="POST" action="{{ route('dashboard.teams.finance.membership',['publicId'=>$item->team_public_id,'operation'=>'approve']) }}" class="tw:my-2">
                        @csrf
                        <input type="hidden" name="request_id" value="{{ $item->id }}">
                        <x-modern.ui.button type="submit">تأیید برای پرداخت</x-modern.ui.button>
                    </form>
                @endif
                <form data-async-form method="POST" action="{{ route('dashboard.teams.membership.resolve') }}" class="tw:flex tw:gap-2">
                    @csrf
                    <input type="hidden" name="management" value="1">
                    <input type="hidden" name="request_id" value="{{ $item->id }}">
                    @if ($team)
                        <input type="hidden" name="selected_team" value="{{ $team->public_id }}">
                    @endif
                    @if (!$paid && $quote !== null)<x-modern.ui.button type="submit" variant="primary" name="accept" value="1">پذیرش</x-modern.ui.button>@endif
                    <x-modern.ui.button type="submit" variant="secondary" name="accept" value="0">رد</x-modern.ui.button>
                </form>
            </x-modern.feedback.dialog>
        @empty
            <x-modern.feedback.empty-state title="درخواست عضویت فعالی وجود ندارد." />
        @endforelse
        {{ $requests->links('modern.teams.pagination') }}
    </x-modern.ui.card>
