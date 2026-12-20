@props(['paginator', 'label' => 'صفحه‌بندی'])
@if ($paginator->hasPages())
    <nav aria-label="{{ $label }}" {{ $attributes->class('ui-pagination') }}>
        @if ($paginator->previousPageUrl())
            <x-modern.ui.button variant="secondary" :href="$paginator->previousPageUrl()" rel="prev">قبلی</x-modern.ui.button>
        @else
            <span aria-disabled="true">قبلی</span>
        @endif
        <span class="ui-muted">صفحه {{ $paginator->currentPage() }} از {{ $paginator->lastPage() }}</span>
        @if ($paginator->nextPageUrl())
            <x-modern.ui.button variant="secondary" :href="$paginator->nextPageUrl()" rel="next">بعدی</x-modern.ui.button>
        @else
            <span aria-disabled="true">بعدی</span>
        @endif
    </nav>
@endif
