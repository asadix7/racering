<x-modern.ui.card id="incoming-requests" class="tw:mb-4">
        <x-modern.ui.section-heading title="متقاضیان عضویت">
            <x-modern.ui.badge>{{ $incomingCount }} در انتظار بررسی</x-modern.ui.badge>
        </x-modern.ui.section-heading>
        <form method="GET" action="{{ route('dashboard.teams.membership.index') }}" class="tw:my-3 tw:flex tw:flex-wrap tw:items-end tw:gap-2">
            <input type="hidden" name="section" value="management">
            <label class="tw:flex-1">فیلتر بر اساس تیم
                <select name="team" class="ui-control">
                    <option value="">همه تیم‌ها</option>
                    @foreach ($manageableTeams as $candidate)
                        <option value="{{ $candidate->public_id }}" @selected($team?->id === $candidate->id)>{{ $candidate->name }}</option>
                    @endforeach
                </select>
            </label>
            <x-modern.ui.button type="submit" variant="secondary">نمایش</x-modern.ui.button>
        </form>
        @forelse ($requests as $item)
            <div class="tw:my-3 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                <div>
                    <bdi>{{ $item->username }}</bdi>
                    <p class="ui-muted">{{ $item->team_name }}</p>
                </div>
                <form method="POST" action="{{ route('dashboard.teams.membership.resolve') }}" class="tw:flex tw:gap-2">
                    @csrf
                    <input type="hidden" name="management" value="1">
                    <input type="hidden" name="request_id" value="{{ $item->id }}">
                    @if ($team)
                        <input type="hidden" name="selected_team" value="{{ $team->public_id }}">
                    @endif
                    <x-modern.ui.button type="submit" variant="primary" name="accept" value="1">پذیرش</x-modern.ui.button>
                    <x-modern.ui.button type="submit" variant="secondary" name="accept" value="0">رد</x-modern.ui.button>
                </form>
            </div>
        @empty
            <x-modern.feedback.empty-state title="درخواست عضویت فعالی وجود ندارد." />
        @endforelse
        {{ $requests->links('modern.teams.pagination') }}
    </x-modern.ui.card>
