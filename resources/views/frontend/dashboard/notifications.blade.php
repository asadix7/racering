@extends('frontend.dashboard.layouts.master')
@inject('requestData', 'Illuminate\Http\Request')
@section('title','اعلانات دریافتی')
@section('content')
    <div class="ntf-card" id="ntf-card">
        <div class="ntf-card__head">
            <div class="ntf-card__title-wrap">
                <span class="ntf-card__title-icon" aria-hidden="true"></span>
                <button type="button" class="ntf-card__menu" aria-label="فیلترها" aria-expanded="false">
                    <span class="ntf-card__menu-icon"></span>
                </button>
                <h1 class="ntf-card__title">اعلانات</h1>
            </div>
            <div class="ntf-card__tools">
                <a class="ntf-markall" href="{{ route('dashboard.notifications.readAll') }}" title="علامت گذاری همه بعنوان خوانده شده">
                    <span class="ntf-markall__icon" aria-hidden="true"></span>
                    <span class="ntf-markall__label">علامت گذاری همه بعنوان خوانده شده</span>
                </a>
                <div class="ntf-card__filters">
                    <div class="ntf-select" id="ntf-select">
                        <select class="ntf-select__native" id="filterNotifications" name="notificationType">
                            <option value="-1" @if($requestData->get("notificationType", -1) == -1) selected @endif>نمایش همه</option>
                            @foreach($notificationsTypes as $key => $notificationsType)
                                <option @if($requestData->get("notificationType", -1) == $key) selected @endif value="{{ $key }}">{{ $notificationsType }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="ntf-select__btn" aria-haspopup="listbox" aria-expanded="false"></button>
                        <ul class="ntf-select__menu" role="listbox"></ul>
                    </div>
                    <form class="ntf-search" id="FitlerForm" action="">
                        <input type="hidden" id="notificationType" name="notificationType" value="{{ $requestData->get('notificationType', -1) }}">
                        <input class="ntf-search__input" name="s" type="search" placeholder="جستجو" autocomplete="off" value="{{ $requestData->get('s') }}">
                        <button class="ntf-search__btn" type="button" aria-label="جستجو"></button>
                    </form>
                </div>
            </div>
        </div>

        <div class="ntf-switch" role="tablist">
            <button type="button" class="ntf-switch__item is-active" data-tab="all" role="tab">همه</button>
            <button type="button" class="ntf-switch__item" data-tab="read" data-status="1" role="tab">خوانده شده</button>
            <button type="button" class="ntf-switch__item" data-tab="unread" data-status="0" role="tab">خوانده نشده</button>
        </div>

        <div class="ntf-list" id="ntf-list"></div>
        <div class="ntf-pagination support-pagination" id="ntf-pagination"></div>
    </div>
@endsection
@section('script')
    <script>
        $(function () {
            var $card = $('#ntf-card');
            var $list = $('#ntf-list');
            var $pagination = $('#ntf-pagination');
            var $search = $('#FitlerForm');
            var data = {page: 1};
            var tab = 'all';

            var urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('s')) {
                data.s = urlParams.get('s');
                $search.addClass('is-open');
            }
            if (urlParams.has('notificationType')) {
                data.notificationType = urlParams.get('notificationType');
            }

            var months = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];

            function formatDate(date, time) {
                var parts = String(date).split(/[.\/-]/);
                var month = months[parseInt(parts[1], 10) - 1];
                return (month ? parseInt(parts[2], 10) + ' ' + month : date) + '، ' + time;
            }

            function item(n) {
                var read = n.markedAsRead;
                var isAdminInvite = n.type === 'App\\Notifications\\competition\\CompetitionAdminInvitedNotification';
                var isInvite = isAdminInvite || n.type === 'App\\Notifications\\InvitedNotifications';
                var isFollow = n.type === 'App\\Notifications\\User\\FollowRequestNotification';
                var avatars = n.avatars || [];
                var html = '<div class="ntf-item' + (read ? ' is-read' : '') + (avatars.length ? '' : ' ntf-item--plain') + '" data-marked="' + read + '" data-id="' + n.id + '"' + (isInvite ? ' data-invite-id="' + (isAdminInvite ? n.data.admin_invite_id : n.data.invite_id) + '" data-invite-kind="' + (isAdminInvite ? 'admin' : 'player') + '"' : '') + (isFollow ? ' data-requester-id="' + n.requesterId + '"' : '') + '>';
                html += '<div class="ntf-item__row">';
                html += '<div class="ntf-item__main"><span class="ntf-item__dot"></span><div class="ntf-item__who">' + (avatars.length ? '<span class="ntf-item__avatars' + (avatars.length > 1 ? ' is-stack' : '') + '">' + avatars.slice(0, 3).map(function (src) { return '<img class="ntf-item__avatar" src="' + src + '" alt="" onerror="this.onerror=null;this.src=\'/assets/img/default.jpg\'">'; }).join('') + '</span>' : '') + '<div class="ntf-item__title">' + n.data.title + '</div></div></div>';
                html += '<div class="ntf-item__side">';
                if (isInvite && typeof n.status !== 'undefined') {
                    var code = parseInt(n.status.code, 10);
                    html += '<div class="ntf-actions">';
                    if (code === 1) {
                        html += '<button type="button" data-value="1" class="invite-btn ntf-btn ntf-btn--accept">تایید</button>' +
                            '<button type="button" data-value="0" class="invite-btn ntf-btn ntf-btn--deny">رد کردن</button>';
                    } else {
                        html += '<span class="ntf-item__status">' + n.status.text + '</span>';
                    }
                    html += '</div>';
                }
                // opponent's proposed time / submitted result
                var ma = n.matchAction;
                if (ma) {
                    html += '<div class="ntf-actions">';
                    if (ma.pending) {
                        var attrs = ' data-kind="' + ma.kind + '" data-match-id="' + ma.matchId + '" data-type="' + ma.type + '"';
                        html += '<button type="button" data-decision="accept"' + attrs + ' class="match-respond-btn ntf-btn ntf-btn--accept">تایید</button>' +
                            '<button type="button" data-decision="reject"' + attrs + ' class="match-respond-btn ntf-btn ntf-btn--deny">رد کردن</button>';
                    } else {
                        html += '<span class="ntf-item__status">این درخواست قبلا بررسی شده است</span>';
                    }
                    html += '</div>';
                }
                if (isFollow) {
                    html += '<div class="ntf-actions">';
                    if (n.pending) {
                        html += '<button type="button" data-value="1" class="follow-request-btn invite-btn ntf-btn ntf-btn--accept">تایید</button>' +
                            '<button type="button" data-value="0" class="follow-request-btn invite-btn ntf-btn ntf-btn--deny">رد کردن</button>';
                    } else {
                        html += '<span class="ntf-item__status">این درخواست قبلا بررسی شده است</span>';
                    }
                    html += '</div>';
                }
                html += '<span class="ntf-item__date">' + formatDate(n.createdAt.date, n.createdAt.time) + '</span>';
                html += '</div></div>';
                if (n.data.text) {
                    html += '<div class="ntf-item__text">' + n.data.text + '</div>';
                }
                return html + '</div>';
            }

            function group(title, items) {
                if (!items.length) return '';
                return '<div class="ntf-group"><div class="ntf-group__title">' + title + '</div>' + items.map(item).join('') + '</div>';
            }

            function pageList(current, total) {
                if (total <= 5) return Array.from({length: total}, function (_, i) { return i + 1; });
                if (current <= 3) return [1, 2, 3, '…', total];
                if (current >= total - 2) return [1, '…', total - 2, total - 1, total];
                return [1, '…', current, '…', total];
            }

            function renderPagination(current, perPage, count) {
                var total = Math.ceil(count / perPage);
                if (total <= 1) return '';
                var html = '<button type="button" class="support-pagination__btn support-pagination__btn--prev" data-page="' + (current - 1) + '"' + (current <= 1 ? ' disabled' : '') + ' aria-label="قبلی"></button>';
                pageList(current, total).forEach(function (p) {
                    html += p === '…'
                        ? '<span class="support-pagination__page support-pagination__page--gap">...</span>'
                        : '<button type="button" class="support-pagination__page' + (p === current ? ' is-active' : '') + '" data-page="' + p + '">' + p + '</button>';
                });
                return html + '<button type="button" class="support-pagination__btn support-pagination__btn--next" data-page="' + (current + 1) + '"' + (current >= total ? ' disabled' : '') + ' aria-label="بعدی"></button>';
            }

            function load() {
                $card.addClass('is-loading');
                $.ajax({
                    url: `{{ route('dashboard.notifications.ajax') }}`,
                    type: 'GET',
                    data: data,
                    success: function (response) {
                        var list = response.notifications;
                        if (list.length) {
                            if (tab === 'all') {
                                $list.html(
                                    group('جدید', list.filter(function (n) { return !n.markedAsRead; })) +
                                    group('خوانده شده', list.filter(function (n) { return n.markedAsRead; }))
                                );
                            } else {
                                $list.html('<div class="ntf-group">' + list.map(item).join('') + '</div>');
                            }
                            $pagination.html(renderPagination(+response.currentPage, response.perPage, response.countAll));
                        } else {
                            $list.html($('.empty-container-notif').html());
                            $pagination.empty();
                        }
                    },
                    complete: function () {
                        $card.removeClass('is-loading');
                    }
                });
            }

            load();

            $('.ntf-switch').on('click', '.ntf-switch__item', function () {
                var $btn = $(this);
                $btn.addClass('is-active').siblings().removeClass('is-active');
                tab = $btn.data('tab');
                data.page = 1;
                if ($btn.data('status') !== undefined) {
                    data.status = $btn.data('status');
                } else {
                    delete data.status;
                }
                load();
            });

            $pagination.on('click', '[data-page]:not([disabled])', function () {
                data.page = $(this).data('page');
                load();
            });

            $('.ntf-card__menu').on('click', function () {
                var isOpen = $('.ntf-switch').toggleClass('is-open').hasClass('is-open');
                $(this).attr('aria-expanded', isOpen);
            });

            // glass dropdown mirroring the hidden #filterNotifications select
            var $select = $('#filterNotifications');
            var $dd = $('#ntf-select');
            var $ddBtn = $dd.find('.ntf-select__btn');
            var $ddMenu = $dd.find('.ntf-select__menu');

            $select.find('option').each(function () {
                $ddMenu.append($('<li class="ntf-select__option" role="option">').attr('data-value', this.value).text($(this).text()));
            });

            function syncDropdown() {
                $ddBtn.text($select.find('option:selected').text());
                $ddMenu.children().each(function () {
                    $(this).toggleClass('is-active', $(this).attr('data-value') === $select.val());
                });
            }
            syncDropdown();

            function toggleDropdown(open) {
                $dd.toggleClass('is-open', open);
                $ddBtn.attr('aria-expanded', open);
            }

            $ddBtn.on('click', function () { toggleDropdown(!$dd.hasClass('is-open')); });
            $ddMenu.on('click', '.ntf-select__option', function () {
                $select.val($(this).attr('data-value')).trigger('change');
                toggleDropdown(false);
            });
            $(document).on('click', function (e) {
                if (!$(e.target).closest($dd).length) toggleDropdown(false);
            }).on('keydown', function (e) {
                if (e.key === 'Escape') toggleDropdown(false);
            });

            $select.on('change', function () {
                syncDropdown();
                $('#notificationType').val($(this).val());
                $search.trigger('submit');
            });

            // keep an empty `s=` out of the URL (it would reopen the search box)
            $search.on('submit', function () {
                var $input = $search.find('.ntf-search__input');
                $input.prop('disabled', !$.trim($input.val()));
            });

            $search.on('click', '.ntf-search__btn', function () {
                if (!$search.hasClass('is-open')) {
                    $search.addClass('is-open').find('.ntf-search__input').trigger('focus');
                } else {
                    $search.trigger('submit');
                }
            });

            // Follow request response
            $list.on('click', '.follow-request-btn', function (e) {
                e.stopPropagation();
                var $button = $(this);
                var $container = $button.closest('.ntf-actions');
                $.ajax({
                    url: `{{ route('dashboard.notifications.followRequestResponse') }}`,
                    type: 'POST',
                    data: {
                        id: $button.closest('.ntf-item').data('requester-id'),
                        confirm: $button.data('value'),
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        showDashToast(response.ok ? 'success' : 'error', response.msg);
                        if (response.ok) {
                            $container.html('<span class="ntf-item__status">' + response.status + '</span>');
                        }
                    },
                    error: function (xhr) {
                        showError(xhr.status);
                    }
                });
            });

            // Proposed time / submitted result: accept here, reject continues on the matches page or the complaint form
            $list.on('click', '.match-respond-btn', function (e) {
                e.stopPropagation();
                var $button = $(this);
                var $container = $button.closest('.ntf-actions');
                $container.find('button').prop('disabled', true);
                $.ajax({
                    url: `{{ route('dashboard.matches.respond') }}`,
                    type: 'POST',
                    data: {
                        kind: $button.data('kind'),
                        decision: $button.data('decision'),
                        match_id: $button.data('match-id'),
                        type: $button.data('type'),
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        if (response.ok && response.redirect) {
                            window.location.href = response.redirect;
                            return;
                        }
                        showDashToast(response.ok ? 'success' : 'error', response.msg);
                        if (response.ok) {
                            $container.html('<span class="ntf-item__status">تایید شد</span>');
                        } else {
                            $container.find('button').prop('disabled', false);
                        }
                    },
                    error: function (xhr) {
                        showError(xhr.status);
                        $container.find('button').prop('disabled', false);
                    }
                });
            });

            // Invite response
            $list.on('click', '.invite-btn:not(.follow-request-btn)', function () {
                var $button = $(this);
                var $container = $button.closest('.ntf-actions');
                var $item = $button.closest('.ntf-item');
                $.ajax({
                    url: $item.data('invite-kind') === 'admin'
                        ? `{{ route('dashboard.notifications.adminInviteResponse') }}`
                        : `{{ route('dashboard.notifications.inviteResponse') }}`,
                    type: 'POST',
                    data: {
                        id: $item.data('invite-id'),
                        confirm: $button.data('value'),
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        if (response.ok) {
                            showDashToast('success', response.msg);
                            $container.html('<span class="ntf-item__status">' + response.status + '</span>');
                        } else {
                            showDashToast('error', response.msg);
                        }
                    },
                    error: function (xhr) {
                        showError(xhr.status);
                    }
                });
            });

            // Expand details and mark as read
            $list.on('click', '.ntf-item', function (e) {
                if ($(e.target).closest('.ntf-actions, a').length) return;
                var $item = $(this);
                $item.toggleClass('is-open');
                if ($item.attr('data-marked') !== 'false') return;
                $item.addClass('is-read').attr('data-marked', 'true');
                $.ajax({
                    url: `{{ route('dashboard.notifications.mark') }}`,
                    type: 'PATCH',
                    data: {
                        id: $item.data('id'),
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        if (!response.ok) {
                            showDashToast('error', response.msg);
                        }
                    },
                    error: function (xhr) {
                        showError(xhr.status);
                    }
                });
            });
        });
    </script>
@endsection
