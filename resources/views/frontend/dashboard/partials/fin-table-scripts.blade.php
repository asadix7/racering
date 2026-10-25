{{-- Shared helpers for the finance tables (.fin-table): pagination, cells, search, copy --}}
<script>
    window.Fin = {
        // payment gateway driver → label
        gateways: {
            wallet: 'کیف پول',
            zarinpal: 'زرین پال',
            payping: 'پی‌پینگ',
            zibal: 'زیبال',
            idpay: 'آیدی پی',
            nextpay: 'نکست پی',
            payir: 'پی.آی‌آر',
            sadad: 'سداد',
            saman: 'سامان',
            behpardakht: 'به‌پرداخت ملت',
            local: 'درگاه تست'
        },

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

        // "1405/10/05-11:48:12", "1405.10.5 11:48" → calendar icon + date line + "11:48" line
        date: function (value, extraClass) {
            var match = String(value || '').trim().match(/^(\S+?)[\s،-]+(\d{1,2}:\d{2})/);
            var html = '<div class="fin-cell fin-cell--date ' + (extraClass || '') + '"><div>';
            html += match ? '<span>' + match[1] + '</span><span>' + match[2] + '</span>' : '<span>' + (value || '-') + '</span>';
            return html + '</div></div>';
        },

        // "100.000" → "100,000"
        amount: function (value) {
            return String(value == null ? '' : value).replace(/\./g, ',');
        },

        type: function (driver) {
            return Fin.gateways[driver] || driver || '-';
        },

        // title + optional link part; "-" or empty links are dropped
        hasLink: function (link) {
            return !!link && $.trim($('<div>').html(link).text()) !== '-';
        },

        title: function (title, link) {
            return title + (Fin.hasLink(link) ? ' - ' + link : '');
        },

        cell: function (content, extraClass) {
            return '<div class="fin-cell ' + (extraClass || '') + '"><span>' + content + '</span></div>';
        },

        empty: function () {
            return $('.empty-container-notif').html() || '<div class="fin-table__empty">موردی یافت نشد</div>';
        },

        // expanding search box; calls onSearch(term) while typing (debounced), on Enter and when cleared
        search: function (onSearch) {
            var $form = $('.fin-search');
            var $input = $form.find('.fin-search__input');
            var last = '';
            var timer;

            function run() {
                clearTimeout(timer);
                var term = $.trim($input.val());
                if (term === last) return;
                last = term;
                onSearch(term);
            }

            $form.on('click', '.fin-icon-btn', function () {
                if ($form.hasClass('is-open') && $input.val()) {
                    run();
                } else {
                    $form.addClass('is-open');
                    $input.trigger('focus');
                }
            }).on('submit', function (e) {
                e.preventDefault();
                run();
            });
            $input.on('input', function () {
                clearTimeout(timer);
                timer = setTimeout(run, 400);
            }).on('search', run).on('blur', function () {
                if (!$input.val()) $form.removeClass('is-open');
            });
        }
    };

    $(document).on('click', '.fin-cell--copy', function () {
        var text = $(this).find('span').text();
        if (navigator.clipboard && text && text !== '-') {
            navigator.clipboard.writeText(text).then(function () {
                showDashToast('success', 'کپی شد');
            });
        }
    });

    // mobile "more" menu
    $(document).on('click', '.fin-more > .fin-icon-btn', function (e) {
        e.stopPropagation();
        $(this).parent().toggleClass('is-open');
    }).on('click', function () {
        $('.fin-more').removeClass('is-open');
    });
</script>
