<x-modern.ui.card id="offers" data-glass="dense" class="tw:mb-4">
    <x-modern.ui.section-heading title="پیشنهادهای ایجاد تیم" />
    @forelse ($creationOffers as $offer)
        @php($payload = json_decode($offer->attributes, true, 512, JSON_THROW_ON_ERROR))
        <x-modern.ui.member-card :name="$payload['name']" :subtitle="$offer->game_name" class="tw:my-2">
            <x-modern.ui.button variant="secondary" :data-ui-kit-open="'creation-offer-'.$offer->id" :aria-controls="'creation-offer-'.$offer->id" aria-haspopup="dialog">بررسی پیشنهاد</x-modern.ui.button>
        </x-modern.ui.member-card>
        <x-modern.feedback.dialog :id="'creation-offer-'.$offer->id" title="پیشنهاد ایجاد تیم" size="md">
            <x-modern.feedback.confirm-panel :title="$payload['name']" :description="$offer->game_name.' — '.$offer->username" />
            <p class="tw:whitespace-pre-wrap">{{ $payload['description'] ?? '' }}</p>
            <form data-async-form method="POST" action="{{ route('dashboard.teams.membership.resolveCreation') }}" class="tw:mt-2 tw:flex tw:gap-2">
                @csrf
                <input type="hidden" name="offer_id" value="{{ $offer->id }}">
                <p class="ui-muted">روش ایجاد تیم تغییر کرده است. این پیشنهاد دیگر قابل پذیرش نیست؛ سازنده باید ابتدا تیم خود را ایجاد کند و سپس شما را دعوت کند.</p>
                <x-modern.ui.button type="submit" variant="secondary" name="accept" value="0">رد پیشنهاد قدیمی</x-modern.ui.button>
            </form>
        </x-modern.feedback.dialog>
    @empty
        <x-modern.feedback.empty-state title="پیشنهاد فعالی ندارید." />
    @endforelse
    {{ $creationOffers->links('modern.teams.pagination') }}
</x-modern.ui.card>
