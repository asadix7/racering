<x-modern.ui.card id="invitations" class="tw:mb-4">
    <x-modern.ui.section-heading title="دعوت‌نامه‌ها" />
    @forelse ($invitations as $invitation)
        <div class="tw:my-3 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
            <span>{{ $invitation->name }}</span>
            @include('modern.teams.resolve-form', ['requestId' => $invitation->id])
        </div>
    @empty
        <x-modern.feedback.empty-state title="دعوت‌نامه فعالی ندارید." />
    @endforelse
    {{ $invitations->links('modern.teams.pagination') }}
    @foreach ($consents as $consent)
        <p class="tw:mt-3 tw:text-sm">{{ $consent->name }} — دعوت پذیرفته شده؛ تغییر تیم لازم است.
            <a href="{{ route('dashboard.teams.transfer.index', ['consent' => $consent->id]) }}" class="tw:text-indigo-700">ادامه انتقال عضویت</a>
        </p>
    @endforeach
    {{ $consents->links('modern.teams.pagination') }}
</x-modern.ui.card>
