@if ($paginator->hasPages())
    <nav aria-label="صفحه‌بندی" class="tw:mt-4 tw:flex tw:items-center tw:justify-between tw:gap-2 tw:text-sm">
        @if ($paginator->previousPageUrl())
            <a class="tw:text-indigo-700" href="{{ $paginator->previousPageUrl() }}">قبلی</a>
        @else
            <span class="tw:text-slate-400">قبلی</span>
        @endif
        <span>{{ $paginator->currentPage() }} از {{ $paginator->lastPage() }}</span>
        @if ($paginator->nextPageUrl())
            <a class="tw:text-indigo-700" href="{{ $paginator->nextPageUrl() }}">بعدی</a>
        @else
            <span class="tw:text-slate-400">بعدی</span>
        @endif
    </nav>
@endif
