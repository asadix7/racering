<form data-async-form method="POST" action="{{ route('dashboard.teams.membership.resolve') }}" class="tw:flex tw:gap-2">
    @csrf
    <input type="hidden" name="request_id" value="{{ $requestId }}">
    <x-modern.ui.button type="submit" variant="primary" name="accept" value="1">پذیرش</x-modern.ui.button>
    <x-modern.ui.button type="submit" variant="secondary" name="accept" value="0">رد</x-modern.ui.button>
</form>
