@props(['paginator', 'compact' => false])

@if ($paginator->hasPages())
    @php
        $elements = \Illuminate\Pagination\UrlWindow::make($paginator);
        // compact: at most five slots (e.g. 1 2 3 … 10), as in the tournaments design
        $compactItems = [];
        if ($compact) {
            $current = $paginator->currentPage();
            $last    = $paginator->lastPage();
            if ($last <= 5) {
                $compactItems = range(1, $last);
            } elseif ($current <= 3) {
                $compactItems = [1, 2, 3, '...', $last];
            } elseif ($current >= $last - 2) {
                $compactItems = [1, '...', $last - 2, $last - 1, $last];
            } else {
                $compactItems = [1, '...', $current, '...', $last];
            }
        }
    @endphp
    <nav class="app-pager d-flex justify-content-center mt-5" aria-label="صفحات">
        <ul class="app-pagination">
            {{-- Previous (points rightwards in RTL, toward page 1) --}}
            <li class="app-page-item app-page-nav {{ $paginator->onFirstPage() ? 'disabled' : '' }}" @if($paginator->onFirstPage()) aria-disabled="true" @endif>
                @if ($paginator->onFirstPage())
                    <span class="app-page-link" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                @else
                    <a class="app-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="صفحه قبلی">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                @endif
            </li>

            @if ($compact)
                @foreach ($compactItems as $item)
                    @if ($item === '...')
                        <li class="app-page-item app-page-dots disabled" aria-disabled="true"><span class="app-page-link">...</span></li>
                    @elseif ($item == $paginator->currentPage())
                        <li class="app-page-item active" aria-current="page"><span class="app-page-link">{{ $item }}</span></li>
                    @else
                        <li class="app-page-item"><a class="app-page-link" href="{{ $paginator->url($item) }}">{{ $item }}</a></li>
                    @endif
                @endforeach
            @else
            @foreach (array_filter([$elements['first'], is_array($elements['slider']) ? '...' : null, $elements['slider'], is_array($elements['last']) ? '...' : null, $elements['last']]) as $element)
                    @if (is_string($element))
                        <li class="app-page-item app-page-dots disabled" aria-disabled="true"><span class="app-page-link">{{ $element }}</span></li>
                    @else
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li class="app-page-item active" aria-current="page"><span class="app-page-link">{{ $page }}</span></li>
                            @else
                                <li class="app-page-item"><a class="app-page-link" href="{{ $url }}">{{ $page }}</a></li>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endif

            {{-- Next (points leftwards in RTL) --}}
            <li class="app-page-item app-page-nav {{ $paginator->hasMorePages() ? '' : 'disabled' }}" @unless($paginator->hasMorePages()) aria-disabled="true" @endunless>
                @if ($paginator->hasMorePages())
                    <a class="app-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="صفحه بعدی">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                @else
                    <span class="app-page-link" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
