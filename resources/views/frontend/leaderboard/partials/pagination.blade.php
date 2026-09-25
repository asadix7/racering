@if ($paginator->hasPages())
    <nav class="d-flex justify-content-center mt-5" aria-label="صفحات">
        <ul class="lb-pagination">
            {{-- Previous Page Link (points rightwards in RTL to move toward page 1) --}}
            @if ($paginator->onFirstPage())
                <li class="lb-page-item lb-page-nav disabled" aria-disabled="true" aria-label="صفحه قبلی">
                    <span class="lb-page-link" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </li>
            @else
                <li class="lb-page-item lb-page-nav">
                    <a class="lb-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="صفحه قبلی">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <li class="lb-page-item lb-page-dots disabled" aria-disabled="true"><span class="lb-page-link">{{ $element }}</span></li>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="lb-page-item active" aria-current="page"><span class="lb-page-link">{{ $page }}</span></li>
                        @else
                            <li class="lb-page-item"><a class="lb-page-link" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link (points leftwards in RTL to move toward next pages) --}}
            @if ($paginator->hasMorePages())
                <li class="lb-page-item lb-page-nav">
                    <a class="lb-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="صفحه بعدی">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </li>
            @else
                <li class="lb-page-item lb-page-nav disabled" aria-disabled="true" aria-label="صفحه بعدی">
                    <span class="lb-page-link" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
