<x-modern.ui.card id="offers" class="tw:mb-4">
    <x-modern.ui.section-heading title="پیشنهادهای ایجاد تیم" />
    @forelse ($creationOffers as $offer)
        @php($payload = json_decode($offer->attributes, true, 512, JSON_THROW_ON_ERROR))
        <div class="tw:my-3 tw:border-b tw:border-slate-200 tw:pb-3">
            <p>{{ $payload['name'] }} — {{ $offer->game_name }} — {{ $offer->username }}</p>
            <p class="tw:text-sm">{{ $payload['description'] ?? '' }}</p>
            <form method="POST" action="{{ route('dashboard.teams.membership.resolveCreation') }}" class="tw:mt-2 tw:flex tw:gap-2">
                @csrf
                <input type="hidden" name="offer_id" value="{{ $offer->id }}">
                <x-modern.ui.button type="submit" variant="primary" name="accept" value="1">پذیرش عضویت</x-modern.ui.button>
                <x-modern.ui.button type="submit" variant="secondary" name="accept" value="0">رد</x-modern.ui.button>
            </form>
        </div>
    @empty
        <x-modern.feedback.empty-state title="پیشنهاد فعالی ندارید." />
    @endforelse
    {{ $creationOffers->links('modern.teams.pagination') }}
</x-modern.ui.card>
