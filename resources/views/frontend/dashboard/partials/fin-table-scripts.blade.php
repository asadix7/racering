{{-- Shared helpers for the finance tables (.fin-table): pagination, date cell, copy --}}
<script>
    window.Fin = {
        pageList: function (current, total) {
            if (total <= 5) return Array.from({length: total}, function (_, i) { return i + 1; });
            if (current <= 3) return [1, 2, 3, '…', total];
            if (current >= total - 2) return [1, '…', total - 2, total - 1, total];
            return [1, '…', current, '…', total];
        },

        pager: function (current, perPage, count) {
            var total = Math.ceil(count / perPage);
            if (total <= 1) return '';
            var html = '<button type="button" class="support-pagination__btn support-pagination__btn--prev" data-page="' + (current - 1) + '"' + (current <= 1 ? ' disabled' : '') + ' aria-label="قبلی"></button>';
            Fin.pageList(current, total).forEach(function (p) {
                html += p === '…'
                    ? '<span class="support-pagination__page support-pagination__page--gap">...</span>'
                    : '<button type="button" class="support-pagination__page' + (p === current ? ' is-active' : '') + '" data-page="' + p + '">' + p + '</button>';
            });
            return html + '<button type="button" class="support-pagination__btn support-pagination__btn--next" data-page="' + (current + 1) + '"' + (current >= total ? ' disabled' : '') + ' aria-label="بعدی"></button>';
        },

        // "1405/10/05 11:48" → calendar icon + date line + time line
        date: function (value, extraClass) {
            if (!value) return '<div class="fin-cell fin-cell--date ' + (extraClass || '') + '"><div><span>-</span></div></div>';
            var parts = String(value).trim().split(/[\s،]+/);
            var html = '<div class="fin-cell fin-cell--date ' + (extraClass || '') + '"><div><span>' + parts[0] + '</span>';
            if (parts[1]) html += '<span>' + parts[1] + '</span>';
            return html + '</div></div>';
        },

        cell: function (content, extraClass) {
            return '<div class="fin-cell ' + (extraClass || '') + '"><span>' + content + '</span></div>';
        },

        empty: function () {
            return $('.empty-container').html() || '<div class="fin-table__empty">موردی یافت نشد</div>';
        }
    };

    $(document).on('click', '.fin-cell--copy', function () {
        var text = $(this).find('span').text();
        if (navigator.clipboard && text) {
            navigator.clipboard.writeText(text).then(function () {
                showDashToast('success', 'کپی شد');
            });
        }
    });
</script>
