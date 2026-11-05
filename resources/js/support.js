$(function () {
    var $card = $('#support-card');
    if (!$card.length) return;

    var config = window.supportTickets || {};
    var ajaxUrl = $card.data('ajax-url');
    var ticketUrl = $card.data('ticket-url');
    var state = {page: 1, s: $('#support-search-input').val() || ''};
    var $body = $('#support-table-body');
    var $pagination = $('#support-pagination');

    var STATUS_CLASS = {1: 'waiting', 2: 'answered', 3: 'waiting', 4: 'closed'};

    function esc(value) {
        return $('<div>').text(value == null ? '' : value).html();
    }

    // ── Tickets list ──
    function renderRows(tickets) {
        if (!tickets.length) {
            return '<div class="support-table__empty">تیکتی یافت نشد</div>';
        }
        return tickets.map(function (t) {
            var statusClass = STATUS_CLASS[t.statusId] || 'waiting';
            return '<div class="support-table__row">' +
                '<div class="support-table__cell support-table__cell--subject"><a href="' + esc(t.url) + '">' + esc(t.subject) + '</a></div>' +
                '<div class="support-table__cell support-table__cell--department">' + esc(t.department) + '</div>' +
                '<div class="support-table__cell support-table__cell--competition">' + esc(t.competition) + '</div>' +
                '<div class="support-table__cell support-table__cell--date">' + esc(t.createdAt) + '</div>' +
                '<div class="support-table__cell support-table__cell--status"><span class="support-badge support-badge--' + statusClass + '">' + esc(t.status) + '</span></div>' +
                '<div class="support-table__cell support-table__cell--actions">' +
                '<a class="support-table__action" href="' + esc(t.url) + '" aria-label="مشاهده تیکت"></a>' +
                '<button type="button" class="support-table__action support-table__action--delete" data-id="' + esc(t.id) + '" aria-label="حذف تیکت"></button></div>' +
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

    function loadTickets() {
        $card.addClass('is-loading');
        var data = {page: state.page};
        if (state.s) data.s = state.s;
        $.ajax({
            url: ajaxUrl,
            type: 'GET',
            data: data,
            success: function (response) {
                $body.html(renderRows(response.tickets || []));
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

    $pagination.on('click', '[data-page]:not([disabled])', function () {
        state.page = +$(this).data('page');
        loadTickets();
    });

    // ── Delete ──
    $body.on('click', '.support-table__action--delete', function () {
        var id = $(this).data('id');
        showDashConfirm({
            variant: 'card',
            title: 'حذف تیکت',
            description: 'تیکت و تمام پیام‌های آن برای همیشه حذف می‌شود.',
            confirmText: 'حذف',
            cancelText: 'انصراف'
        }).then(function (confirmed) {
            if (!confirmed) return;
            $card.addClass('is-loading');
            $.ajax({
                url: ticketUrl + '/' + id,
                type: 'POST',
                data: {_method: 'DELETE', _token: $('meta[name="csrf-token"]').attr('content')},
                success: function () {
                    if (typeof showDashToast === 'function') showDashToast('success', 'تیکت حذف شد');
                    // step back a page when the last ticket of a page is removed
                    if ($body.children('.support-table__row').length === 1 && state.page > 1) state.page--;
                    loadTickets();
                },
                error: function (xhr) {
                    $card.removeClass('is-loading');
                    var msg = xhr.responseJSON && xhr.responseJSON.msg;
                    if (msg && typeof showDashToast === 'function') {
                        showDashToast('error', msg);
                    } else if (typeof showError === 'function') {
                        showError(xhr.status);
                    }
                }
            });
        });
    });

    // ── Search ──
    var $searchForm = $('#support-search-form');
    var $searchInput = $('#support-search-input');
    $searchForm.on('submit', function (e) {
        e.preventDefault();
        if (!$searchForm.hasClass('is-open')) {
            $searchForm.addClass('is-open');
            $searchInput.trigger('focus');
            return;
        }
        state.s = $.trim($searchInput.val());
        state.page = 1;
        loadTickets();
    });
    if (state.s) $searchForm.addClass('is-open');

    // ── New ticket modal ──
    var $modal = $('#support-modal');
    var $parent = $('#support-parent');
    var $topic = $('#support-topic');
    var $subject = $('#support-subject');
    var $competition = $('#support-competition');
    var $topicOptions = $topic.find('option[data-parent]').detach();

    function openModal() {
        $modal.addClass('is-visible').attr('aria-hidden', 'false');
        $('body').addClass('support-modal-open');
        requestAnimationFrame(function () { $modal.addClass('show'); });
    }

    function closeModal() {
        $modal.removeClass('show').attr('aria-hidden', 'true');
        setTimeout(function () {
            $modal.removeClass('is-visible');
            $('body').removeClass('support-modal-open');
        }, 200);
    }

    $('#support-create-btn').on('click', openModal);
    $('#support-modal-close').on('click', closeModal);
    $modal.on('mousedown', function (e) {
        if (e.target === this) closeModal();
    });
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $modal.hasClass('show')) closeModal();
    });

    function fillTopics(parentId, selectedId) {
        $topic.find('option[data-parent]').remove();
        $topicOptions.filter(function () {
            return !parentId || String($(this).data('parent')) === String(parentId);
        }).clone().appendTo($topic);
        $topic.val(selectedId ? String(selectedId) : '');
        if (!$topic.val()) $topic.prop('selectedIndex', 0);
    }

    function syncSubject() {
        if (!$topic.length) return; // complaint form: the subject is fixed
        var $selected = $topic.find('option:selected');
        $subject.val($selected.val() ? $.trim($selected.text()) : '');
    }

    $parent.on('change', function () {
        fillTopics($parent.val());
        syncSubject();
    });
    $topic.on('change', syncSubject);

    var oldTopic = $topicOptions.filter('[selected]').first();
    if (oldTopic.length) {
        $parent.val(String(oldTopic.data('parent')));
        fillTopics(oldTopic.data('parent'), oldTopic.val());
    } else {
        fillTopics(null);
    }

    if (config.reportType) {
        $topic.append('<option value="15">گزارش تخلف</option>').val('15');
    }
    syncSubject();

    if (config.competitionParam) {
        var competitionId = parseInt(String(config.competitionParam).toUpperCase().replace('AT', ''), 10);
        if (competitionId) {
            if (!$competition.find('option[value="' + competitionId + '"]').length) {
                $competition.append('<option value="' + competitionId + '">AT' + competitionId + '</option>');
            }
            $competition.val(String(competitionId));
        }
    }

    // ── Attachments ──
    var MAX_SIZE = 10 * 1024 * 1024;
    var MAX_FILES = 10;
    var attachInput = document.getElementById('support-attach-input');
    var $files = $('#support-attach-files');
    var selectedFiles = [];

    function syncInput() {
        var transfer = new DataTransfer();
        selectedFiles.forEach(function (file) { transfer.items.add(file); });
        attachInput.files = transfer.files;
    }

    function renderFiles(rejected) {
        var html = selectedFiles.map(function (file, index) {
            return '<li class="support-attach__file">' +
                '<span class="support-attach__file-icon" aria-hidden="true"></span>' +
                '<span class="support-attach__file-name">فایل ' + esc(file.name) + ' با موفقیت آپلود شد</span>' +
                '<button type="button" class="support-attach__file-remove" data-index="' + index + '" aria-label="حذف فایل"></button>' +
                '</li>';
        }).join('');
        (rejected || []).forEach(function (name) {
            html += '<li class="support-attach__file support-attach__file--error"><span class="support-attach__file-name">فایل ' + esc(name) + ' بیش از ۱۰ مگابایت است</span></li>';
        });
        $files.html(html);
    }

    $('#support-attach-drop').on('click', function () {
        attachInput.click();
    });

    $(attachInput).on('change', function () {
        var rejected = [];
        Array.prototype.forEach.call(attachInput.files, function (file) {
            if (file.size > MAX_SIZE) {
                rejected.push(file.name);
            } else if (selectedFiles.length < MAX_FILES) {
                selectedFiles.push(file);
            }
        });
        syncInput();
        renderFiles(rejected);
    });

    $files.on('click', '.support-attach__file-remove', function () {
        selectedFiles.splice(+$(this).data('index'), 1);
        syncInput();
        renderFiles();
    });

    loadTickets();
    if ($card.data('open-modal') || config.hasErrors) openModal();
});

// ── Ticket chat ──
$(function () {
    var chat = document.getElementById('ticket-chat');
    if (!chat) return;

    var messages = document.getElementById('ticket-chat-messages');
    messages.scrollTop = messages.scrollHeight;

    var input = document.getElementById('ticket-chat-file');
    if (!input) return;

    var $files = $('#ticket-chat-files');
    var picked = [];

    function render() {
        $files.html(picked.map(function (file, index) {
            return $('<li class="support-attach__file">')
                .append('<span class="support-attach__file-icon" aria-hidden="true"></span>')
                .append($('<span class="support-attach__file-name">').text(file.name))
                .append($('<button type="button" class="support-attach__file-remove" aria-label="حذف فایل">').attr('data-index', index));
        }));
        var transfer = new DataTransfer();
        picked.forEach(function (file) { transfer.items.add(file); });
        input.files = transfer.files;
    }

    // message sent in the background: drop the attached files
    $(document).on('chat:sent', function () {
        picked = [];
        render();
    });

    $('#ticket-chat-attach').on('click', function () {
        input.click();
    });

    $(input).on('change', function () {
        Array.prototype.forEach.call(input.files, function (file) {
            if (file.size <= 10 * 1024 * 1024 && picked.length < 10) picked.push(file);
        });
        render();
    });

    $files.on('click', '.support-attach__file-remove', function () {
        picked.splice(+$(this).data('index'), 1);
        render();
    });
});
