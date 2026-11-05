// ── Protests list (dashboard/complaint) ──
$(function () {
    var $card = $('#cmp-card');
    if (!$card.length) return;

    var ajaxUrl = $card.data('ajax-url');
    var params = new URLSearchParams(window.location.search);
    var state = {page: 1, s: $('#cmp-search-input').val() || '', status: params.get('type') || ''};
    var $body = $('#cmp-table-body');
    var $pagination = $('#cmp-pagination');
    var $sheet = $('#cmp-sheet');
    var rows = [];

    // App\Enums\ComplaintStatus → badge colour
    var STATUS_CLASS = {0: 'waiting', 1: 'answered', 2: 'rejected', 3: 'waiting', 4: 'rejected', 5: 'answered'};

    function esc(value) {
        return $('<div>').text(value == null ? '' : value).html();
    }

    // game artwork: no placeholder when the game has no picture
    function gameImg(src, cls) {
        return src ? '<img class="' + cls + '" src="' + esc(src) + '" alt="" loading="lazy" onerror="this.removeAttribute(\'src\')">' : '<span class="' + cls + '"></span>';
    }

    function img(src, cls) {
        return '<img class="' + cls + '" src="' + esc(src) + '" alt="" loading="lazy" onerror="this.src=\'/assets/img/default.jpg\'">';
    }

    function badge(row) {
        return '<span class="support-badge support-badge--' + (STATUS_CLASS[row.statusId] || 'waiting') + '">' + esc(row.complaintStatus) + '</span>';
    }

    function viewButton(row) {
        return '<a class="cmp-view" href="' + esc(row.url) + '">مشاهده</a>';
    }

    // "۲ - ۱": the right-hand number belongs to the right-hand (host) player; the winner's is highlighted
    function score(row) {
        var host = row.host ? row.host.score : 0;
        var guest = row.guest ? row.guest.score : 0;
        return '<span class="cmp-score">' +
            '<span class="' + (host > guest ? 'is-winner' : '') + '">' + host + '</span> - ' +
            '<span class="' + (guest > host ? 'is-winner' : '') + '">' + guest + '</span></span>';
    }

    function date(row, inline) {
        return '<span class="cmp-date' + (inline ? ' cmp-date--inline' : '') + '"><i class="cmp-date__icon" aria-hidden="true"></i>' +
            '<span class="cmp-date__lines"><span>' + esc(row.updatedDate) + (inline ? ' -' : '') + '</span><span>' + esc(row.updatedTime) + '</span></span></span>';
    }

    function profile(url, html) {
        return url ? '<a class="cmp-profile" href="' + esc(url) + '">' + html + '</a>' : html;
    }

    function player(side) {
        if (!side) return '<div class="cmp-player"><span class="cmp-player__name">-</span></div>';
        return '<div class="cmp-player">' + profile(side.url, img(side.avatar, 'cmp-player__avatar') +
            '<span class="cmp-player__name">' + esc(side.name) + '</span>') + '</div>';
    }

    function renderRows() {
        if (!rows.length) {
            return '<div class="support-table__empty">اعتراضی یافت نشد</div>';
        }
        return rows.map(function (row, index) {
            return '<div class="support-table__row cmp-table__row" data-index="' + index + '">' +
                '<div class="support-table__cell cmp-table__cell--competition">' +
                    gameImg(row.competition.image, 'cmp-table__thumb') +
                    '<div class="cmp-table__lines"><span class="cmp-table__title">' + esc(row.competition.title) + '</span>' +
                    '<span class="cmp-table__sub">' + esc(row.competition.game) + '</span></div></div>' +
                '<div class="support-table__cell cmp-table__cell--requester">' +
                    profile(row.requester.url, img(row.requester.avatar, 'cmp-table__avatar')) +
                    '<div class="cmp-table__lines">' + profile(row.requester.url, '<span class="cmp-table__name">' + esc(row.requester.name) + '</span>') +
                    '<span class="cmp-table__sub cmp-table__sub--mobile">' + esc(row.competition.title) + '</span></div></div>' +
                '<div class="support-table__cell cmp-table__cell--players">' + player(row.host) + score(row) + player(row.guest) + '</div>' +
                '<div class="support-table__cell cmp-table__cell--date">' + date(row, false) + '</div>' +
                '<div class="support-table__cell cmp-table__cell--status">' + badge(row) + '</div>' +
                '<div class="support-table__cell cmp-table__cell--actions">' + viewButton(row) + '</div>' +
                '</div>';
        }).join('');
    }

    function pageList(current, total) {
        if (total <= 5) {
            return Array.from({length: total}, function (_, i) { return i + 1; });
        }
        if (current <= 3) return [1, 2, 3, '…', total];
        if (current >= total - 2) return [1, '…', total - 2, total - 1, total];
        return [1, '…', current, '…', total];
    }

    function renderPagination(current, perPage, count) {
        var total = Math.ceil(count / perPage);
        if (total <= 1) return '';
        var html = '<button type="button" class="support-pagination__btn support-pagination__btn--prev" data-page="' + (current - 1) + '"' + (current <= 1 ? ' disabled' : '') + ' aria-label="قبلی"></button>';
        pageList(current, total).forEach(function (p) {
            if (p === '…') {
                html += '<span class="support-pagination__page support-pagination__page--gap">...</span>';
            } else {
                html += '<button type="button" class="support-pagination__page' + (p === current ? ' is-active' : '') + '" data-page="' + p + '">' + p + '</button>';
            }
        });
        html += '<button type="button" class="support-pagination__btn support-pagination__btn--next" data-page="' + (current + 1) + '"' + (current >= total ? ' disabled' : '') + ' aria-label="بعدی"></button>';
        return html;
    }

    function load() {
        $card.addClass('is-loading');
        var data = {page: state.page};
        if (state.s) data.s = state.s;
        if (state.status !== '') data.status = state.status;
        $.ajax({
            url: ajaxUrl,
            type: 'GET',
            data: data,
            success: function (response) {
                rows = response.rows || [];
                $body.html(renderRows());
                $pagination.html(renderPagination(+response.currentPage, response.perPage, response.countAll));
            },
            error: function (xhr) {
                var msg = xhr.responseJSON && xhr.responseJSON.msg;
                if (msg && typeof showDashToast === 'function') {
                    showDashToast('error', msg);
                } else if (typeof showError === 'function') {
                    showError(xhr.status);
                }
            },
            complete: function () {
                $card.removeClass('is-loading');
            }
        });
    }

    // ── Status tabs ──
    var $switch = $card.find('.cmp-switch');
    $switch.find('.cmp-switch__item').removeClass('is-active')
        .filter('[data-status="' + state.status + '"]').addClass('is-active');

    $switch.on('click', '.cmp-switch__item', function () {
        $(this).addClass('is-active').siblings().removeClass('is-active');
        state.status = String($(this).data('status'));
        state.page = 1;
        load();
    });

    // Mobile: the menu button toggles the status tabs
    $card.on('click', '.cmp-card__menu', function () {
        var isOpen = $switch.toggleClass('is-open').hasClass('is-open');
        $(this).attr('aria-expanded', isOpen ? 'true' : 'false');
    });

    $pagination.on('click', '[data-page]:not([disabled])', function () {
        state.page = +$(this).data('page');
        load();
    });

    // ── Search ──
    var $searchForm = $('#cmp-search-form');
    var $searchInput = $('#cmp-search-input');
    $searchForm.on('submit', function (e) {
        e.preventDefault();
        if (!$searchForm.hasClass('is-open')) {
            $searchForm.addClass('is-open');
            $searchInput.trigger('focus');
            return;
        }
        state.s = $.trim($searchInput.val());
        state.page = 1;
        load();
    });
    if (state.s) $searchForm.addClass('is-open');

    // results follow the typing, so the search also works from a phone keyboard
    var searchTimer;
    $searchInput.on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            var value = $.trim($searchInput.val());
            if (value === state.s) return;
            state.s = value;
            state.page = 1;
            load();
        }, 350);
    });

    // ── Mobile row details sheet ──
    var mobile = window.matchMedia('(max-width: 768px)');

    function openSheet(row) {
        var players = '<span class="cmp-sheet__players">' +
            '<span>' + esc(row.host ? row.host.name : '-') + '</span>' + score(row) +
            '<span>' + esc(row.guest ? row.guest.name : '-') + '</span></span>';
        $('#cmp-sheet-values').html(
            '<span>' + esc(row.competition.title) + '</span>' +
            '<span>' + gameImg(row.competition.image, 'cmp-sheet__thumb') + esc(row.competition.game) + '</span>' +
            '<span>' + profile(row.requester.url, img(row.requester.avatar, 'cmp-sheet__avatar') + esc(row.requester.name)) + '</span>' +
            players +
            date(row, true) +
            '<span>' + badge(row) + '</span>' +
            '<span>' + viewButton(row) + '</span>'
        );
        $sheet.addClass('is-visible').attr('aria-hidden', 'false');
        $('body').addClass('cmp-sheet-open');
        requestAnimationFrame(function () { $sheet.addClass('show'); });
    }

    function closeSheet() {
        $sheet.removeClass('show').attr('aria-hidden', 'true');
        setTimeout(function () {
            $sheet.removeClass('is-visible');
            $('body').removeClass('cmp-sheet-open');
        }, 300);
    }

    $body.on('click', '.cmp-table__row', function (e) {
        if (!mobile.matches || $(e.target).closest('a').length) return;
        openSheet(rows[+$(this).data('index')]);
    });

    $sheet.on('mousedown', function (e) {
        if (e.target === this) closeSheet();
    });
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $sheet.hasClass('show')) closeSheet();
    });

    load();
});
