// ── My matches (dashboard/matches) ──
$(function () {
    var $card = $('#mt-card');
    if (!$card.length) return;

    var params = new URLSearchParams(window.location.search);
    var state = {
        page: 1,
        type: +(params.get('type') || 0),
        s: $('#mt-search-input').val() || '',
        status: +$card.data('status') || 0,
        matchId: $card.data('match-id') || 0
    };
    // ?open=time (from a rejected time offer) opens that match's time popup once the list loads
    var openOnLoad = params.get('open');
    var $body = $('#mt-table-body');
    var $pagination = $('#mt-pagination');
    var $modal = $('#mt-modal');
    var $alert = $('#mt-alert');
    var rows = [];
    var token = $('meta[name="csrf-token"]').attr('content');
    var mobile = window.matchMedia('(max-width: 768px)');

    // App\Enums\MatchStatus → badge colour
    var STATUS_CLASS = {0: 'rejected', 1: 'waiting', 2: 'waiting', 3: 'answered', 4: 'waiting', 5: 'answered', 6: 'waiting', 7: 'waiting'};

    function esc(value) {
        return $('<div>').text(value == null ? '' : value).html();
    }

    function img(src, cls) {
        return '<img class="' + cls + '" src="' + esc(src) + '" alt="" loading="lazy" onerror="this.src=\'/assets/img/default.jpg\'">';
    }

    // ── Cells ──
    function badge(row) {
        return '<span class="support-badge support-badge--' + (STATUS_CLASS[row.statusCode] || 'waiting') + '">' + esc(row.statusLabel) + '</span>';
    }

    function date(parts, inline) {
        if (!parts) return '<span class="mt-muted">-</span>';
        return '<span class="cmp-date' + (inline ? ' cmp-date--inline' : '') + '"><i class="cmp-date__icon" aria-hidden="true"></i>' +
            '<span class="cmp-date__lines"><span>' + esc(parts.date) + (inline ? ' -' : '') + '</span><span>' + esc(parts.time) + '</span></span></span>';
    }

    // "۲ - ۱": the right-hand number is the right-hand (host) player's; the winner's is highlighted
    function score(row) {
        var host = row.host ? row.host.score : 0;
        var guest = row.guest ? row.guest.score : 0;
        var winnerSide = row.winnerSide;
        // a result waiting for the opponent's confirmation is shown in place of the VS
        if (row.result && row.result.hostScore !== undefined) {
            host = row.result.hostScore;
            guest = row.result.guestScore;
            winnerSide = row.result.winnerSide || (host > guest ? 'host' : guest > host ? 'guest' : null);
        }
        if (!winnerSide && !host && !guest) return '<span class="cmp-score mt-vs">VS</span>';
        return '<span class="cmp-score">' +
            '<span class="' + (winnerSide === 'host' ? 'is-winner' : '') + '">' + host + '</span> - ' +
            '<span class="' + (winnerSide === 'guest' ? 'is-winner' : '') + '">' + guest + '</span></span>';
    }

    function profileLink(side, inner, cls) {
        if (!side.url) return '<span class="' + cls + '">' + inner + '</span>';
        return '<a class="' + cls + '" href="' + esc(side.url) + '">' + inner + '</a>';
    }

    function player(side, fallback) {
        if (!side) return '<div class="cmp-player"><span class="cmp-player__name">' + fallback + '</span></div>';
        return profileLink(side, img(side.avatar, 'cmp-player__avatar') +
            '<span class="cmp-player__name">' + esc(side.name) + '</span>', 'cmp-player');
    }

    function timeCell(row, index) {
        if (row.time.mode === 'fixed') return date(row.time, false);
        if (row.time.mode === 'action') return '<button type="button" class="mt-action" data-time="' + index + '">تعیین زمان</button>';
        return '<span class="mt-muted">-</span>';
    }

    function winner(name) {
        return '<span class="mt-winner"><span class="mt-winner__name">' + esc(name) + '</span><i class="mt-winner__crown" aria-hidden="true"></i></span>';
    }

    function resultCell(row, index) {
        if (row.result.mode === 'action') return '<button type="button" class="mt-action" data-result="' + index + '">تعیین نتیجه</button>';
        if (row.result.mode === 'confirm') return '<button type="button" class="mt-action mt-action--confirm" data-confirm-result="' + index + '">تایید نتیجه</button>';
        if (row.result.mode === 'waiting') return '<span class="mt-muted mt-waiting">در انتظار تایید حریف</span>';
        if (row.result.mode === 'disputed') {
            return row.result.url
                ? '<a class="mt-action mt-action--danger" href="' + esc(row.result.url) + '">مشاهده اعتراض</a>'
                : '<span class="mt-muted mt-waiting">نتیجه در حال بررسی</span>';
        }
        if (row.result.mode === 'winner') return winner(row.result.name);
        return '<span class="mt-muted">-</span>';
    }

    function complaintCell(row) {
        return row.complaintUrl
            ? '<a class="mt-action mt-action--danger" href="' + esc(row.complaintUrl) + '">ثبت اعتراض</a>'
            : '<span class="mt-muted">-</span>';
    }

    function renderRows() {
        if (!rows.length) {
            return '<div class="support-table__empty">بازی‌ای یافت نشد</div>';
        }
        return rows.map(function (row, index) {
            return '<div class="support-table__row cmp-table__row mt-table__row" data-index="' + index + '">' +
                '<div class="support-table__cell mt-table__cell--competition">' +
                    img(row.image, 'cmp-table__thumb') +
                    '<div class="cmp-table__lines"><a class="cmp-table__title" href="' + esc(row.url) + '">' + esc(row.title) + '</a>' +
                    '<span class="cmp-table__sub">' + esc(row.game.name) + '</span>' +
                    '<span class="cmp-table__sub mt-table__type">' + esc(row.type) + (row.step ? ' · ' + esc(row.step) : '') + '</span></div></div>' +
                '<div class="support-table__cell mt-table__cell--players">' +
                    player(row.host, 'میزبان ندارد') + score(row) + player(row.guest, 'میهمان ندارد') + '</div>' +
                '<div class="support-table__cell mt-table__cell--deadline">' + badge(row) + date(row.deadline, false) + '</div>' +
                '<div class="support-table__cell mt-table__cell--time">' + timeCell(row, index) + '</div>' +
                '<div class="support-table__cell mt-table__cell--result">' + resultCell(row, index) + '</div>' +
                '<div class="support-table__cell mt-table__cell--complaint">' + complaintCell(row) + '</div>' +
                '<div class="support-table__cell mt-table__cell--more"><button type="button" class="mt-more" data-sheet="' + index + '" aria-label="جزییات"></button></div>' +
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
        var data = {page: state.page, type: state.type, status: state.status, matchId: state.matchId};
        if (state.s) data.s = state.s;
        $.ajax({
            url: $card.data('ajax-url'),
            type: 'GET',
            data: data,
            success: function (response) {
                if (response.ok === false) {
                    if (typeof showDashToast === 'function') showDashToast('error', response.msg);
                    return;
                }
                rows = response.items || [];
                $body.html(renderRows());
                if (openOnLoad && state.matchId) {
                    var target = rows.filter(function (r) { return String(r.matchId) === String(state.matchId); })[0];
                    if (target && openOnLoad === 'time' && target.time.mode === 'action') {
                        // the player rejected the offer: go straight to picking another time when they still may
                        current = target;
                        if (target.time.state === 1) proposeModal(target); else openTime(target);
                    }
                    openOnLoad = null;
                }
                if (reopenTime) {
                    var again = rows.filter(function (r) { return String(r.matchId) === String(reopenTime); })[0];
                    reopenTime = null;
                    if (again && again.time.mode === 'action') openTime(again);
                }
                $pagination.html(renderPagination(+response.currentPage, response.perPage, response.countAll));
            },
            error: function (xhr) {
                if (typeof showError === 'function') showError(xhr.status);
            },
            complete: function () {
                $card.removeClass('is-loading');
            }
        });
    }

    // ── Type tabs / pagination / search ──
    var $switch = $card.find('.cmp-switch:not(.mt-status)');
    $switch.on('click', '.cmp-switch__item', function () {
        $(this).addClass('is-active').siblings().removeClass('is-active');
        state.type = +$(this).data('type');
        state.page = 1;
        state.matchId = 0;
        load();
    });

    $card.on('click', '.mt-status .cmp-switch__item', function () {
        $(this).addClass('is-active').siblings().removeClass('is-active');
        state.status = +$(this).data('status');
        state.page = 1;
        state.matchId = 0;
        load();
    });

    $card.on('click', '.cmp-card__menu', function () {
        var isOpen = $switch.toggleClass('is-open').hasClass('is-open');
        $(this).attr('aria-expanded', isOpen ? 'true' : 'false');
    });

    $pagination.on('click', '[data-page]:not([disabled])', function () {
        state.page = +$(this).data('page');
        state.matchId = 0;
        load();
    });

    var $searchForm = $('#mt-search-form');
    var $searchInput = $('#mt-search-input');
    $searchForm.on('submit', function (e) {
        e.preventDefault();
        if (!$searchForm.hasClass('is-open')) {
            $searchForm.addClass('is-open');
            $searchInput.trigger('focus');
            return;
        }
        state.s = $.trim($searchInput.val());
        state.page = 1;
        state.matchId = 0;
        load();
    });
    if (state.s) $searchForm.addClass('is-open');

    // ── Mobile details sheet ──
    var $sheet = $('#mt-sheet');

    function openSheet(index) {
        var row = rows[index];
        $('#mt-sheet-values').html(
            '<span>' + esc(row.title) + (row.step ? ' · ' + esc(row.step) : '') + '</span>' +
            '<span>' + img(row.image, 'cmp-sheet__thumb') + esc(row.game.name) + '</span>' +
            '<span class="cmp-sheet__players">' + (row.host ? profileLink(row.host, esc(row.host.name), '') : '<span>-</span>') + score(row) +
                (row.guest ? profileLink(row.guest, esc(row.guest.name), '') : '<span>-</span>') + '</span>' +
            date(row.deadline, true) +
            '<span>' + badge(row) + '</span>' +
            '<span>' + timeCell(row, index) + '</span>' +
            '<span>' + resultCell(row, index) + '</span>' +
            '<span>' + complaintCell(row) + '</span>'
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

    $body.on('click', '.mt-table__row', function (e) {
        if (!mobile.matches || $(e.target).closest('a, button').length) return;
        openSheet(+$(this).data('index'));
    });
    $body.on('click', '[data-sheet]', function () {
        openSheet(+$(this).data('sheet'));
    });
    $sheet.on('mousedown', function (e) {
        if (e.target === this) closeSheet();
    });

    // ── Modals ──
    function show($overlay) {
        $overlay.addClass('is-visible').attr('aria-hidden', 'false');
        $('body').addClass('support-modal-open');
        requestAnimationFrame(function () { $overlay.addClass('show'); });
    }

    function hide($overlay) {
        $overlay.removeClass('show').attr('aria-hidden', 'true');
        setTimeout(function () {
            $overlay.removeClass('is-visible');
            if (!$('.mt-overlay.show').length) $('body').removeClass('support-modal-open');
        }, 200);
    }

    function openModal(title, html, size) {
        $('#mt-modal-title').text(title);
        $('#mt-modal-body').html(html);
        $modal.find('.mt-modal').removeClass('mt-modal--narrow mt-modal--result').addClass(size ? 'mt-modal--' + size : '');
        if ($sheet.hasClass('show')) closeSheet();
        show($modal);
    }

    $(document).on('click', '[data-mt-close]', function () {
        hide($(this).closest('.mt-overlay'));
    });
    $('.mt-overlay').on('mousedown', function (e) {
        if (e.target === this) hide($(this));
    });
    $(document).on('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if ($alert.hasClass('show')) hide($alert);
        else if ($modal.hasClass('show')) hide($modal);
        else if ($sheet.hasClass('show')) closeSheet();
    });

    // onError(msg) replaces the corner toast, e.g. with the centred alert
    function post(url, data, onError) {
        var fd = new FormData();
        fd.append('_token', token);
        Object.keys(data).forEach(function (key) { fd.append(key, data[key]); });
        $.ajax({
            url: url,
            type: 'POST',
            processData: false,
            contentType: false,
            data: fd,
            beforeSend: function () { if (typeof showLoader === 'function') showLoader(); },
            success: function (response) {
                if (!response.ok && onError) {
                    onError(response.msg);
                    return;
                }
                if (typeof showDashToast === 'function') showDashToast(response.ok ? 'success' : 'error', response.msg);
                if (response.ok) {
                    hide($modal);
                    if (response.redirect) {
                        window.location.href = response.redirect;
                        return;
                    }
                    load();
                }
            },
            error: function (xhr) {
                if (typeof showError === 'function') showError(xhr.status);
            },
            complete: function () { if (typeof closeLoader === 'function') closeLoader(); }
        });
    }

    // ── Jalali calendar + time stepper ──
    var WEEKDAYS = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه شنبه', 'چهارشنبه', 'پنج شنبه', 'جمعه'];
    var MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    var picker = null;

    // persian-date's add() can leave valueOf() a day off from what it formats; rebuild from y/m/d
    function dayStart(pd) {
        return new persianDate([pd.year(), pd.month(), pd.date()]);
    }

    function minStart() {
        return Date.now() + 60 * 60 * 1000;
    }

    function pickerHtml(deadline) {
        return (deadline ? '<p class="mt-deadline"><span>آخرین زمان مجاز ثبت نتیجه:</span> ' + esc(deadline.text) + '</p>' : '') +
            '<div class="mt-cal">' +
                '<div class="mt-cal__month">' +
                    '<button type="button" class="mt-cal__nav mt-cal__nav--prev" data-cal-nav="-1" aria-label="ماه قبل"></button>' +
                    '<span class="mt-cal__title"></span>' +
                    '<button type="button" class="mt-cal__nav mt-cal__nav--next" data-cal-nav="1" aria-label="ماه بعد"></button>' +
                '</div>' +
                '<div class="mt-cal__actions">' +
                    '<span class="mt-select mt-select--grow"><select data-cal-day aria-label="روز"></select></span>' +
                    '<span class="mt-select mt-select--quick"><select data-cal-quick aria-label="انتخاب سریع">' +
                        '<option value="">-</option><option value="0">امروز</option><option value="1">فردا</option><option value="2">پس‌فردا</option>' +
                    '</select></span>' +
                '</div>' +
                '<div class="mt-cal__grid"></div>' +
            '</div>' +
            '<div class="mt-clock">' +
                '<span class="mt-clock__label">ساعت</span>' +
                '<div class="mt-clock__row">' +
                    '<button type="button" class="mt-step mt-step--plus" data-clock="30" aria-label="افزایش"></button>' +
                    '<span class="mt-clock__value"></span>' +
                    '<button type="button" class="mt-step mt-step--minus" data-clock="-30" aria-label="کاهش"></button>' +
                '</div>' +
            '</div>';
    }

    function initPicker(deadline) {
        var start = new persianDate(minStart());
        var minutes = (start.hour() + 1) * 60; // next full hour after the earliest allowed moment
        if (minutes >= 24 * 60) {
            minutes = 0;
            start = start.add('days', 1);
        }
        picker = {
            view: dayStart(start).date(1),
            selected: dayStart(start),
            minutes: minutes,
            deadline: deadline ? deadline.ts * 1000 : null,
            deadlineLabel: deadline ? deadline.time + ' - ' + deadline.date : ''
        };
        renderPicker();
    }

    function renderPicker() {
        var $root = $('#mt-modal-body');
        var view = picker.view;
        var today = dayStart(new persianDate()).valueOf();
        var first = view.day(); // 1 = Saturday
        var daysInMonth = view.daysInMonth();
        var prevMonth = view.clone().subtract('months', 1);
        var cells = WEEKDAYS.map(function (name) { return '<span class="mt-cal__weekday">' + name + '</span>'; });

        for (var i = first - 1; i > 0; i--) {
            cells.push('<span class="mt-cal__day is-outside">' + (prevMonth.daysInMonth() - i + 1) + '</span>');
        }
        for (var d = 1; d <= daysInMonth; d++) {
            var value = view.clone().date(d).valueOf();
            var cls = 'mt-cal__day';
            if (value < today) cls += ' is-disabled';
            if (value === today) cls += ' is-today';
            if (value === picker.selected.valueOf()) cls += ' is-selected';
            cells.push('<button type="button" class="' + cls + '" data-cal-date="' + d + '"' + (value < today ? ' disabled' : '') + '>' + d + '</button>');
        }
        for (var n = 1; cells.length < 7 + 42; n++) {
            cells.push('<span class="mt-cal__day is-outside">' + n + '</span>');
        }

        $root.find('.mt-cal__title').text(MONTHS[view.month() - 1] + ' ' + view.year());
        $root.find('.mt-cal__grid').html(cells.join(''));
        $root.find('[data-cal-nav="-1"]').prop('disabled', view.valueOf() <= dayStart(new persianDate()).date(1).valueOf());

        var options = '';
        for (var o = 1; o <= daysInMonth; o++) {
            var optValue = view.clone().date(o).valueOf();
            if (optValue < today) continue;
            options += '<option value="' + o + '"' + (optValue === picker.selected.valueOf() ? ' selected' : '') + '>' + o + ' ' + MONTHS[view.month() - 1] + '</option>';
        }
        $root.find('[data-cal-day]').html(options || '<option>-</option>');
        if (picker.selected.month() !== view.month() || picker.selected.year() !== view.year()) {
            $root.find('[data-cal-day]').prepend('<option value="" selected>' + picker.selected.date() + ' ' + MONTHS[picker.selected.month() - 1] + '</option>');
        }

        // quick pick shows امروز / فردا / پس‌فردا when the picked day is one of them
        var offset = Math.round((picker.selected.valueOf() - today) / 864e5);
        $root.find('[data-cal-quick]').val(offset >= 0 && offset <= 2 ? String(offset) : '');

        var h = Math.floor(picker.minutes / 60);
        var m = picker.minutes % 60;
        $root.find('.mt-clock__value').html('<span>' + (h < 10 ? '0' : '') + h + '</span>:<span>' + (m < 10 ? '0' : '') + m + '</span>');
    }

    function pickedTimestamp() {
        return picker.selected.valueOf() + picker.minutes * 60 * 1000;
    }

    function showAlert(text) {
        $('#mt-alert-text').text(text);
        show($alert);
    }

    function alertOutOfRange() {
        showAlert('زمان تعیین شده باید قبل از زمان پایان این مرحله یعنی ' + picker.deadlineLabel + ' باشد');
    }

    function selectDay(pd) {
        pd = dayStart(pd);
        if (picker.deadline && pd.valueOf() > picker.deadline) {
            alertOutOfRange();
            return;
        }
        picker.selected = pd;
        picker.view = dayStart(pd).date(1);
        renderPicker();
    }

    $modal.on('click', '[data-cal-nav]', function () {
        picker.view = dayStart(picker.view.clone().add('months', +$(this).data('cal-nav'))).date(1);
        renderPicker();
    });
    $modal.on('click', '[data-cal-date]', function () {
        selectDay(picker.view.clone().date(+$(this).data('cal-date')));
    });
    $modal.on('change', '[data-cal-day]', function () {
        if (this.value) selectDay(picker.view.clone().date(+this.value));
    });
    $modal.on('change', '[data-cal-quick]', function () {
        if (this.value === '') return;
        selectDay(dayStart(new persianDate()).add('days', +this.value));
    });
    $modal.on('click', '[data-clock]', function () {
        picker.minutes = (picker.minutes + +$(this).data('clock') + 24 * 60) % (24 * 60);
        renderPicker();
    });

    // ── Set time ──
    var current = null;
    var reopenTime = null;

    function opponentOf(row) {
        var me = String($card.data('user-id') || '');
        var hostIsMe = row.host && String(row.host.userId) === me;
        var side = hostIsMe ? row.guest : row.host;
        return side ? {player: side, label: hostIsMe ? 'میهمان' : 'میزبان'} : null;
    }

    function opponentCard(row) {
        var opponent = opponentOf(row);
        if (!opponent) return '';
        return '<div class="mt-opponent">' +
            '<span class="mt-opponent__role"><i class="mt-opponent__icon" aria-hidden="true"></i>' + opponent.label + '</span>' +
            profileLink(opponent.player, img(opponent.player.avatar, 'mt-avatar') + '<strong>' + esc(opponent.player.name) + '</strong>', 'mt-opponent__player') +
            '</div>';
    }

    function pill(parts, large) {
        return '<span class="mt-pill' + (large ? ' mt-pill--lg' : '') + '">' + esc(parts.time) + '</span>';
    }

    function timeUrl(row) {
        return $card.data('time-url').replace('__ID__', row.time.cpId);
    }

    function infoNote(text) {
        return '<p class="mt-note"><i class="mt-note__icon" aria-hidden="true"></i><span>' + text + '</span></p>';
    }

    function setTimeModal(row) {
        openModal('تعیین زمان بازی', pickerHtml(row.time.deadline) +
            infoNote('زمان پیشنهادی برای مسابقه شما تنها یک مرتبه مجاز به مشخص کردن زمان هستید. حتما با حریف خود از طریق چت هماهنگی های لازم رو انجام دهید هرشخص فقط یکبار فرصت مشخص کردن زمان دارد و بعد از آن توسط برگزارکننده مشخص میشود.') +
            '<div class="mt-actions"><button type="button" class="mt-btn mt-btn--text" data-mt-close>لغو</button>' +
            '<button type="button" class="mt-btn mt-btn--primary" data-submit-time>تایید</button></div>', 'narrow');
        initPicker(row.time.deadline);
    }

    function proposeModal(row) {
        openModal('پیشنهاد زمان بازی', '<p class="mt-lead">زمان جدید مسابقه را پیشنهاد دهید.</p>' + opponentCard(row) +
            '<div class="mt-box mt-box--picker">' + pickerHtml(row.time.deadline) + '</div>' +
            infoNote('پس از تایید، زمان بازی برای هر دو بازیکن ثبت مرشود و امکان تغییر مجدد وجود ندارد.') +
            '<button type="button" class="mt-btn mt-btn--success mt-btn--tick" data-submit-time>ثبت زمان پیشنهادی</button>');
        initPicker(row.time.deadline);
    }

    function offerModal(row, proposal) {
        openModal('پیشنهاد زمان بازی', '<p class="mt-lead">حریف شما زمان زیر را برای شروع بازی پیشنهاد داده است.</p>' + opponentCard(row) +
            '<div class="mt-box">' +
                '<div class="mt-offer"><span class="mt-offer__label"><i class="mt-offer__icon" aria-hidden="true"></i>پیشنهاد حریف</span>' +
                '<span class="mt-offer__when"><strong>' + esc(proposal.long) + '</strong>' + pill(proposal, true) + '</span></div>' +
                '<button type="button" class="mt-btn mt-btn--glass mt-btn--edit" data-propose>پیشنهاد زمان دیگر</button>' +
            '</div>' +
            '<button type="button" class="mt-btn mt-btn--success mt-btn--tick" data-accept-time>تایید زمان پیشنهادی</button>');
    }

    function proposalColumn(proposal) {
        return '<div class="mt-proposal">' + img(proposal.avatar, 'mt-avatar') + '<strong class="mt-proposal__name">' + esc(proposal.name) + '</strong>' +
            '<span class="mt-proposal__date">' + esc(proposal.long) + '</span>' + pill(proposal, false) + '</div>';
    }

    function proposalsModal(row, text, actions) {
        var cols = row.time.proposals.map(proposalColumn);
        openModal('تعیین زمان بازی', opponentCard(row) + '<p class="mt-status-text">' + text + '</p>' +
            '<div class="mt-box mt-box--versus">' + cols.join('<span class="mt-versus" aria-hidden="true"><span>VS</span></span>') + '</div>' + actions);
    }

    function openTime(row) {
        current = row;
        var t = row.time;
        var theirs = t.proposals.filter(function (p) { return !p.mine; })[0];
        switch (t.state) {
            case 1:
                if (theirs) return offerModal(row, theirs);
                return proposeModal(row);
            case 2:
                return proposalsModal(row, 'در انتظار تایید حریف', '<button type="button" class="mt-btn mt-btn--glass" data-mt-close>بستن</button>');
            case 3:
            case 4:
                return proposalsModal(row, 'زمان‌های پیشنهادی با هم یکسان نیست',
                    '<button type="button" class="mt-btn mt-btn--success mt-btn--tick" data-accept-time>تایید زمان پیشنهادی حریف</button>' +
                    '<button type="button" class="mt-btn mt-btn--danger" data-ask-owner>درخواست تعیین زمان توسط برگزارکننده</button>');
            case 5:
                return proposalsModal(row, 'در انتظار ثبت زمان توسط برگزارکننده',
                    (theirs ? '<button type="button" class="mt-btn mt-btn--success mt-btn--tick" data-accept-time>تایید زمان پیشنهادی حریف</button>' : '') +
                    '<button type="button" class="mt-btn mt-btn--glass" data-mt-close>بستن</button>');
            default:
                return setTimeModal(row);
        }
    }

    $body.add('#mt-sheet-values').on('click', '[data-time]', function () {
        openTime(rows[+$(this).data('time')]);
    });

    $modal.on('click', '[data-propose]', function () {
        proposeModal(current);
    });

    $modal.on('click', '[data-submit-time]', function () {
        var ts = pickedTimestamp();
        if (ts < minStart()) {
            showAlert('زمان بازی باید دست‌کم یک ساعت بعد از اکنون باشد');
            return;
        }
        if (picker.deadline && ts > picker.deadline) {
            alertOutOfRange();
            return;
        }
        post(timeUrl(current), {
            action: 'set-match-time',
            match_id: current.matchId,
            participantId: current.time.pid || '',
            start_at: Math.floor(ts / 1000)
        }, showAlert);
    });

    $modal.on('click', '[data-accept-time]', function () {
        post(timeUrl(current), {
            action: 'accept-match-time',
            match_id: current.matchId,
            participantId: current.time.pid || '',
            lastId: current.time.lastId
        }, showAlert);
    });

    $modal.on('click', '[data-ask-owner]', function () {
        var theirs = current.time.proposals.filter(function (p) { return !p.mine; })[0] || current.time.proposals[0];
        reopenTime = current.matchId;
        post(timeUrl(current), {
            action: 'set-match-time',
            match_id: current.matchId,
            participantId: current.time.pid || '',
            isThird: 'true',
            start_at: theirs ? theirs.ts : ''
        }, function (msg) { reopenTime = null; showAlert(msg); });
    });

    // ── Set result ──
    function stepper(side, value) {
        return '<div class="mt-score">' +
            '<button type="button" class="mt-step mt-step--lg mt-step--plus" data-score="' + side + '" data-delta="1" aria-label="افزایش"></button>' +
            '<span class="mt-score__value" data-score-value="' + side + '">' + value + '</span>' +
            '<button type="button" class="mt-step mt-step--lg mt-step--minus" data-score="' + side + '" data-delta="-1" aria-label="کاهش"></button>' +
            '</div>';
    }

    function resultColumn(side, data, missing, hostTag) {
        if (!data) return '<div class="mt-side"><strong class="mt-side__name mt-side__name--empty">' + missing + '</strong></div>';
        return '<div class="mt-side">' + img(data.avatar, 'mt-avatar') +
            '<strong class="mt-side__name">' + esc(data.name) + (hostTag ? ' (میزبان)' : '') + '</strong>' + stepper(side, data.score) + '</div>';
    }

    function winnerOption(side, label, checked) {
        return '<label class="mt-segment__item"><input type="radio" name="mt-winner" value="' + side + '"' + (checked ? ' checked' : '') + '><span>' + esc(label) + '</span></label>';
    }

    function openResult(row) {
        current = row;
        var bye = !row.host || !row.guest;
        var winnerSide = row.winnerSide || (bye ? (row.host ? 'host' : 'guest') : null);
        var options = '';
        if (row.host) options += winnerOption('host', bye ? 'میزبان' : row.host.name, winnerSide === 'host');
        if (!bye && row.result.ctype !== 1) options += winnerOption('tie', 'مساوی', winnerSide === 'tie');
        if (row.guest) options += winnerOption('guest', bye ? 'میهمان' : row.guest.name, winnerSide === 'guest');

        openModal('تعیین نتیجه بازی',
            '<p class="mt-lead mt-lead--strong">نتیجه نهایی مسابقه را ثبت کنید.</p>' +
            '<div class="mt-id"><span>شناسه مسابقه</span><button type="button" class="mt-id__copy" data-copy="' + esc(row.matchId) + '"><span>' + esc(row.matchId) + '</span><i aria-hidden="true"></i></button></div>' +
            '<div class="mt-box mt-box--versus">' + resultColumn('host', row.host, 'میزبان ندارد', bye && !!row.host) +
                '<span class="mt-versus" aria-hidden="true"><span>VS</span></span>' +
                resultColumn('guest', row.guest, 'میهمان ندارد', false) + '</div>' +
            '<div class="mt-winner-pick"><span class="mt-winner-pick__title">برنده مسابقه</span><div class="mt-segment">' + options + '</div></div>' +
            (row.result.canEnd ? '<label class="mt-check"><input class="mt-check__input" type="checkbox" data-result-end' + (row.result.isEnd || bye ? ' checked' : '') + '>مسابقه به پایان رسید</label>' : '') +
            '<button type="button" class="mt-btn mt-btn--primary" data-submit-result>ثبت نتیجه</button>', 'result');
    }

    $body.add('#mt-sheet-values').on('click', '[data-result]', function () {
        openResult(rows[+$(this).data('result')]);
    });

    // ── Confirm / reject the opponent's result ──
    function confirmSide(data, value, missing) {
        if (!data) return '<div class="mt-side"><strong class="mt-side__name mt-side__name--empty">' + missing + '</strong></div>';
        return '<div class="mt-side">' + img(data.avatar, 'mt-avatar') + '<strong class="mt-side__name">' + esc(data.name) + '</strong>' +
            '<span class="mt-score__value mt-score__value--static">' + value + '</span></div>';
    }

    function openConfirmResult(row) {
        current = row;
        var r = row.result;
        var winnerText = r.winner === 'tie' ? 'مساوی' : (r.hostScore > r.guestScore ? (row.host || {}).name : (row.guest || {}).name);
        var rejected = !!r.rejected;
        openModal('تایید نتیجه بازی',
            '<p class="mt-lead mt-lead--strong">' + (rejected ? 'شما نتیجه زیر را رد کرده‌اید.' : 'حریف شما نتیجه زیر را برای این بازی ثبت کرده است.') + '</p>' +
            '<div class="mt-box mt-box--versus">' + confirmSide(row.host, r.hostScore, 'میزبان ندارد') +
                '<span class="mt-versus" aria-hidden="true"><span>VS</span></span>' +
                confirmSide(row.guest, r.guestScore, 'میهمان ندارد') + '</div>' +
            (winnerText ? '<p class="mt-status-text">برنده: ' + esc(winnerText) + '</p>' : '') +
            infoNote(rejected ? 'در صورت تایید، نتیجه نهایی می‌شود. برای اعتراض از دکمه ثبت اعتراض استفاده کنید.' : 'در صورت تایید، نتیجه نهایی می‌شود. در صورت رد، به فرم ثبت اعتراض منتقل می‌شوید.') +
            '<div class="mt-actions">' + (rejected ? '' : '<button type="button" class="mt-btn mt-btn--danger" data-reject-result>رد و ثبت اعتراض</button>') +
            '<button type="button" class="mt-btn mt-btn--success mt-btn--tick" data-accept-result>تایید نتیجه</button></div>', 'result');
    }

    $body.add('#mt-sheet-values').on('click', '[data-confirm-result]', function () {
        openConfirmResult(rows[+$(this).data('confirm-result')]);
    });

    function respondResult(decision) {
        post($card.data('respond-url'), {kind: 'result', decision: decision, match_id: current.matchId, type: current.result.type});
    }
    $modal.on('click', '[data-accept-result]', function () { respondResult('accept'); });
    $modal.on('click', '[data-reject-result]', function () { respondResult('reject'); });

    // scores pick the winner automatically
    $modal.on('click', '[data-score]', function () {
        var side = $(this).data('score');
        var $value = $modal.find('[data-score-value="' + side + '"]');
        $value.text(Math.max(0, +$value.text() + +$(this).data('delta')));
        var host = +$modal.find('[data-score-value="host"]').text();
        var guest = +$modal.find('[data-score-value="guest"]').text();
        if (!current.host || !current.guest) return;
        var pick = host > guest ? 'host' : (host < guest ? 'guest' : 'tie');
        $modal.find('input[name="mt-winner"][value="' + pick + '"]').prop('checked', true);
    });

    $modal.on('click', '[data-copy]', function () {
        var value = String($(this).data('copy'));
        if (navigator.clipboard) navigator.clipboard.writeText(value);
        if (typeof showDashToast === 'function') showDashToast('success', 'شناسه مسابقه کپی شد');
    });

    $modal.on('click', '[data-submit-result]', function () {
        var winnerSide = $modal.find('input[name="mt-winner"]:checked').val();
        if (!winnerSide) {
            if (typeof showDashToast === 'function') showDashToast('error', 'برنده مسابقه را انتخاب کنید');
            return;
        }
        var data = {action: 'set-result', match_id: current.matchId, winner: winnerSide};
        if (current.host) data.host_score = +$modal.find('[data-score-value="host"]').text();
        if (current.guest) data.guest_score = +$modal.find('[data-score-value="guest"]').text();
        if ($modal.find('[data-result-end]').is(':checked')) data.is_end = 1;
        post($card.data('result-url').replace('__ID__', current.result.cpId), data);
    });

    load();
});
