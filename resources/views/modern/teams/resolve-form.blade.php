<form method="POST" action="{{ route('dashboard.teams.membership.resolve') }}" class="tw:flex tw:gap-2">
    @csrf
    <input type="hidden" name="request_id" value="{{ $requestId }}">
    <button name="accept" value="1" class="tw:rounded-lg tw:bg-indigo-700 tw:px-3 tw:py-2 tw:text-white">پذیرش</button>
    <button name="accept" value="0" class="tw:rounded-lg tw:border tw:border-slate-300 tw:px-3 tw:py-2">رد</button>
</form>
