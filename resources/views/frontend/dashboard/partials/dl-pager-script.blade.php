{{-- Ajax pager for dashboard list pages: renders the same markup as <x-pagination compact> into a .dl-pager container --}}
<script>
    window.dlPagination = function (container, currentPage, perPage, countAll) {
        var last = Math.ceil(countAll / perPage);
        var $c = $(container);
        if (last <= 1) { $c.html(''); return false; }

        var items;
        if (last <= 5) {
            items = []; for (var i = 1; i <= last; i++) items.push(i);
        } else if (currentPage <= 3) {
            items = [1, 2, 3, '...', last];
        } else if (currentPage >= last - 2) {
            items = [1, '...', last - 2, last - 1, last];
        } else {
            items = [1, '...', currentPage, '...', last];
        }

        var prev = Math.max(currentPage - 1, 1), next = Math.min(currentPage + 1, last);
        var arrowR = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        var arrowL = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

        var html = '<nav class="app-pager d-flex justify-content-center" aria-label="صفحات"><ul class="app-pagination">';
        html += '<li class="app-page-item app-page-nav' + (currentPage === 1 ? ' disabled' : '') + '" data-page="' + prev + '"><a class="app-page-link" href="javascript:void(0)" aria-label="صفحه قبلی">' + arrowR + '</a></li>';
        items.forEach(function (it) {
            if (it === '...') {
                html += '<li class="app-page-item app-page-dots disabled"><span class="app-page-link">...</span></li>';
            } else if (it === currentPage) {
                html += '<li class="app-page-item active" aria-current="page"><span class="app-page-link">' + it + '</span></li>';
            } else {
                html += '<li class="app-page-item" data-page="' + it + '"><a class="app-page-link" href="javascript:void(0)">' + it + '</a></li>';
            }
        });
        html += '<li class="app-page-item app-page-nav' + (currentPage === last ? ' disabled' : '') + '" data-page="' + next + '"><a class="app-page-link" href="javascript:void(0)" aria-label="صفحه بعدی">' + arrowL + '</a></li>';
        html += '</ul></nav>';
        $c.html(html);
    };
</script>
