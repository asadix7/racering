@extends('frontend.dashboard.layouts.master')
@section('title','کد تخفیف شرکت‌کنندگان')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php
        $canCreate = $user->isVIP();
        $wallet = (int) $user->wallet;
        $icon = fn (string $name) => "--ico:url('" . asset('assets/img/icons/' . $name . '.svg') . "')";
    @endphp

    <div class="mycomp mycomp--created mycomp--codes matches-body">
        <div class="mycomp__card">

            <div class="mycomp__title">
                <div class="mycomp__title-right">
                    <button type="button" class="mycomp__icon-btn mycomp__filter-toggle" aria-label="فیلترها" aria-expanded="false">
                        <span class="mycomp__icon mycomp__icon--menu"></span>
                    </button>
                    <h4 class="mycomp__title-text">کد تخفیف شرکت‌کنندگان</h4>
                    <span class="mycomp__title-count"><span class="js-total-count">0</span> کد</span>
                </div>

                <div class="mycomp__title-left">
                    @if($canCreate)
                        <button type="button" class="mycomp__create" id="cdm-open" aria-haspopup="dialog" aria-label="ایجاد کد تخفیف">
                            <span class="dl-ico" style="--s:16px;{{ $icon('plus-light') }}"></span>
                            <span>ایجاد کد تخفیف</span>
                        </button>
                    @endif
                    <button type="button" class="mycomp__icon-btn mycomp__search-toggle" aria-label="جستجو" aria-expanded="false">
                        <span class="mycomp__icon mycomp__icon--search"></span>
                    </button>
                </div>
            </div>

            <form class="mycomp__search" id="cdm-search" action="" onsubmit="return false;">
                <input class="mycomp__search-input" name="s" type="search" placeholder="جستجوی کد تخفیف" autocomplete="off">
            </form>

            <div class="mycomp__top">
                <div class="mycomp__switch" id="cdm-tabs">
                    <button type="button" class="mycomp__toggle is-active" data-status="">همه</button>
                    @foreach($statues as $value => $name)
                        <button type="button" class="mycomp__toggle" data-status="{{ $value }}">{{ $name }}</button>
                    @endforeach
                </div>

                <div class="mycomp__stats">
                    <div class="mycomp__stat">
                        <span class="mycomp__stat-badge mycomp__stat-badge--plain"><img src="{{ asset('assets/img/icons/mc-stat-active.svg') }}" alt=""></span>
                        <span class="mycomp__stat-text"><span class="mycomp__stat-value js-stat-total">0</span><span class="mycomp__stat-label">کل کدها</span></span>
                    </div>
                    <div class="mycomp__stat">
                        <span class="mycomp__stat-badge"><img src="{{ asset('assets/img/icons/mc-stat-waiting.svg') }}" alt=""></span>
                        <span class="mycomp__stat-text"><span class="mycomp__stat-value js-stat-unused">0</span><span class="mycomp__stat-label">مصرف نشده</span></span>
                    </div>
                    <div class="mycomp__stat">
                        <span class="mycomp__stat-badge"><img src="{{ asset('assets/img/icons/mc-stat-canceled.svg') }}" alt=""></span>
                        <span class="mycomp__stat-text"><span class="mycomp__stat-value js-stat-reserved">0</span><span class="mycomp__stat-label">رزرو شده</span></span>
                    </div>
                    <div class="mycomp__stat">
                        <span class="mycomp__stat-badge"><img src="{{ asset('assets/img/icons/mc-stat-finished.svg') }}" alt=""></span>
                        <span class="mycomp__stat-text"><span class="mycomp__stat-value js-stat-used">0</span><span class="mycomp__stat-label">مصرف شده</span></span>
                    </div>
                </div>
            </div>

            <div class="matches-body__table"></div>
            <div class="matches-body__pagination mycomp__pagination"></div>
        </div>
    </div>

    @if($canCreate)
        {{-- Create discount code popup (same modal as the wallet popups) --}}
        <div class="support-modal-overlay wlt-modal cdm-modal" id="cdm-modal" aria-hidden="true">
            <div class="support-modal" role="dialog" aria-modal="true" aria-labelledby="cdm-title">
                <span class="support-modal__handle" aria-hidden="true"></span>
                <div class="support-modal__header">
                    <h2 class="support-modal__title" id="cdm-title">ایجاد کد تخفیف جدید</h2>
                    <button type="button" class="support-modal__close" data-close aria-label="بستن"></button>
                </div>

                {{-- Step 1: form --}}
                <form class="support-modal__body" id="cdm-form" method="POST" action="{{ route('dashboard.competitionCoupon.add') }}" novalidate>
                    @csrf
                    <div class="wlt-infobox">
                        <p class="wlt-infobox__label">موجودی کیف پول</p>
                        <p class="wlt-infobox__value"><strong id="cdm-wallet">{{ number_format($wallet) }}</strong><em>تومان</em></p>
                    </div>

                    <div class="wlt-modal__group">
                        <label class="wlt-field">
                            <span class="wlt-field__label">انتخاب مسابقه</span>
                            <span class="cdm-select">
                                <select name="competition_id" class="wlt-input" {{ $competitions->isEmpty() ? 'disabled' : '' }}>
                                    @if($competitions->isEmpty())
                                        <option value="">مسابقه‌ای برای ساخت کد تخفیف وجود ندارد</option>
                                    @else
                                        <option value="">یک مسابقه را انتخاب کنید</option>
                                        @foreach($competitions as $competitionId => $competitionTitle)
                                            <option value="{{ $competitionId }}">{{ $competitionTitle }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </span>
                            <p class="wlt-modal__note wlt-modal__note--error" data-error="competition_id" hidden></p>
                        </label>

                        <label class="wlt-field">
                            <span class="wlt-field__label">مبلغ تخفیف (تومان)</span>
                            <input type="text" inputmode="numeric" name="offValue" class="wlt-input" autocomplete="off" placeholder="مثلا ۵۰,۰۰۰">
                            <p class="wlt-modal__note wlt-modal__note--error" data-error="offValue" hidden></p>
                        </label>

                        <p class="wlt-modal__note" data-hint>
                            @if($competitions->isEmpty())
                                فقط برای مسابقات منتشر شده که هنوز شروع نشده‌اند می‌توان کد تخفیف ساخت.
                            @else
                                مبلغ تخفیف از کیف پول شما بلوکه می‌شود و با حذف کد، به کیف پول بازمی‌گردد.
                            @endif
                        </p>
                        <p class="wlt-modal__note wlt-modal__note--error" data-error="general" hidden></p>
                    </div>

                    <button type="submit" class="support-form__submit wlt-modal__submit" id="cdm-submit" {{ $competitions->isEmpty() ? 'disabled' : '' }}>ایجاد کد تخفیف</button>
                </form>

                {{-- Step 2: created code --}}
                <div class="support-modal__body" id="cdm-done" hidden>
                    <p class="wlt-modal__success">کد تخفیف با موفقیت ساخته شد</p>
                    <div class="wlt-infobox">
                        <p class="wlt-infobox__label">کد تخفیف شما</p>
                        <div class="cdm-code">
                            <strong class="cdm-code__value" id="cdm-code" dir="ltr"></strong>
                            <button type="button" class="mycomp__copy cdm-code__copy" id="cdm-copy" aria-label="کپی کد تخفیف" data-copy-target="#cdm-code">
                                <span class="mycomp__copy-ico"></span>
                                <span class="cdm-code__copy-text">کپی</span>
                            </button>
                        </div>
                    </div>
                    <button type="button" class="support-form__submit wlt-modal__submit" data-close>بستن</button>
                </div>
            </div>
        </div>
    @endif

    @include('frontend.dashboard.partials.dl-confirm-modal')
@endsection

@section('script')
    <script>
    (function () {
        let codesData = {'page': 1};
        let walletBalance = {{ $wallet }};
        const iconBase = `{{ asset('assets/img/icons') }}/`;

        const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
        const fmt = (value) => Number(value || 0).toLocaleString('en-US');
        const toDigits = (value) => parseInt(String(value).replace(/[۰-۹]/g, (d) => d.charCodeAt(0) - 1776).replace(/[^0-9]/g, ''), 10) || 0;

        $(document).ready(function () {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('type') && $(`#cdm-tabs [data-status="${urlParams.get('type')}"]`).length) {
                $('#cdm-tabs .mycomp__toggle').removeClass('is-active')
                    .filter(`[data-status="${urlParams.get('type')}"]`).addClass('is-active');
                codesData.status = urlParams.get('type');
            }
            ajaxCodes();
            if (urlParams.has('create')) $('#cdm-open').trigger('click');
        });

        /* ---------- list: filters, search, pagination ---------- */
        $(document).on('click', '.mycomp__search-toggle', function () {
            const form = $('.mycomp__search').toggleClass('is-open');
            $(this).attr('aria-expanded', form.hasClass('is-open'));
            if (form.hasClass('is-open')) form.find('.mycomp__search-input').trigger('focus');
        }).on('click', '.mycomp__filter-toggle', function () {
            const isOpen = $('.mycomp__top').toggleClass('is-open').hasClass('is-open');
            $(this).attr('aria-expanded', isOpen);
        }).on('click', '#cdm-tabs .mycomp__toggle', function () {
            $('#cdm-tabs .mycomp__toggle').removeClass('is-active');
            $(this).addClass('is-active');
            codesData.page = 1;
            if ($(this).data('status') === '' || $(this).data('status') === undefined) {
                delete codesData.status;
            } else {
                codesData.status = $(this).data('status');
            }
            ajaxCodes();
        }).on('click', '.matches-body__pagination li[data-page]', function () {
            codesData.page = $(this).data('page');
            ajaxCodes();
        });

        let searchTimer = null;
        $('#cdm-search .mycomp__search-input').on('input', function () {
            const value = $.trim(this.value);
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                codesData.page = 1;
                if (value) codesData.s = value; else delete codesData.s;
                ajaxCodes();
            }, 350);
        });

        /* ---------- copy ---------- */
        function copyText(text) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(text);
            }
            return new Promise(function (resolve, reject) {
                const area = document.createElement('textarea');
                area.value = text;
                area.setAttribute('readonly', '');
                area.style.cssText = 'position:fixed;top:-1000px;opacity:0';
                document.body.appendChild(area);
                area.select();
                try { document.execCommand('copy') ? resolve() : reject(); } catch (e) { reject(e); }
                document.body.removeChild(area);
            });
        }

        $(document).on('click', '.mycomp__copy', function () {
            const $btn = $(this);
            const target = $btn.data('copy-target');
            const text = target ? $.trim($(target).text()) : String($btn.data('code') || '');
            if (!text) return;
            copyText(text).then(function () {
                $btn.addClass('is-copied');
                $btn.find('.cdm-code__copy-text').text('کپی شد');
                if (typeof showDashToast === 'function') showDashToast('success', 'کد تخفیف کپی شد');
                setTimeout(function () {
                    $btn.removeClass('is-copied');
                    $btn.find('.cdm-code__copy-text').text('کپی');
                }, 1800);
            }).catch(function () {
                if (typeof showDashToast === 'function') showDashToast('error', 'کپی انجام نشد، کد را به‌صورت دستی کپی کنید');
            });
        });

        /* ---------- delete ---------- */
        $(document).on('click', '.js-delete-code', function () {
            const url = $(this).data('url');
            window.dlConfirm({
                text: 'آیا از حذف این کد تخفیف مطمئن هستید؟ مبلغ بلوکه شده به کیف پول شما بازمی‌گردد.',
                icon: `${iconBase}dl-delete.svg`,
                onConfirm: function () { window.location.href = url; }
            });
        });

        /* ---------- list render ---------- */
        function badgeModifier(statusId) {
            switch (Number(statusId)) {
                case 0: return 'mycomp__badge--green';
                case 2: return 'mycomp__badge--amber';
                default: return 'mycomp__badge--grey';
            }
        }

        function renderStats(stats) {
            if (!stats) return;
            $('.js-total-count, .js-stat-total').text(stats.total);
            $('.js-stat-unused').text(stats.unused);
            $('.js-stat-reserved').text(stats.reserved);
            $('.js-stat-used').text(stats.used);
        }

        function ajaxCodes() {
            $('.matches-body').addClass('loading');
            ajaxLoadingTab('.matches-body__table');

            $.ajax({
                url: `{{ route('dashboard.competitionCoupon.ajax') }}`,
                type: 'GET',
                data: codesData,
                success: function (response) {
                    let html = '';
                    renderStats(response.stats);
                    if (response.rows && response.rows.length > 0) {
                        const icon = (name) => `--ico:url('${iconBase}${name}.svg')`;
                        let cards = '';
                        html += `<ul class="mycomp__table-list">
                                    <li class="mycomp__head">
                                        <span class="mycomp__cell mycomp__cell--name">مسابقه</span>
                                        <span class="mycomp__cell mycomp__cell--code">کد تخفیف</span>
                                        <span class="mycomp__cell mycomp__cell--prize">مبلغ</span>
                                        <span class="mycomp__cell mycomp__cell--status">وضعیت</span>
                                        <span class="mycomp__cell mycomp__cell--date">زمان ایجاد</span>
                                        <span class="mycomp__cell mycomp__cell--action">عملیات</span>
                                    </li>`;

                        response.rows.forEach(function (row) {
                            const badge = badgeModifier(row.statusId);
                            const canDelete = row.url && row.url !== '-';
                            const cover = row.game.image ? `<img src="${esc(row.game.image)}" alt="${esc(row.game.name)}">` : '';
                            const deleteBtn = canDelete
                                ? `<button type="button" class="mycomp__delete js-delete-code" data-url="${esc(row.url)}"><span class="mycomp__delete-ico"></span><span>حذف</span></button>`
                                : `<span class="mycomp__dash">—</span>`;

                            html += `<li class="mycomp__row">
                                        <span class="mycomp__cell mycomp__cell--name">
                                            <a class="mycomp__cover" href="${esc(row.competitionUrl)}">${cover}</a>
                                            <span class="mycomp__name-text">
                                                <a class="mycomp__name-title" href="${esc(row.competitionUrl)}" title="${esc(row.competition)}">${esc(row.competition)}</a>
                                                <span class="mycomp__name-game">${esc(row.game.name)}</span>
                                                <span class="mycomp__name-type">شماره ${esc(row.id)}</span>
                                            </span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--code">
                                            <span class="mycomp__code" dir="ltr">${esc(row.code)}</span>
                                            <button type="button" class="mycomp__copy" data-code="${esc(row.code)}" aria-label="کپی کد تخفیف" title="کپی کد"><span class="mycomp__copy-ico"></span></button>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--prize">
                                            <span class="mycomp__stack"><span class="mycomp__prize-value">${fmt(row.amount)}</span><span class="mycomp__prize-unit">تومان</span></span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--status">
                                            <span class="mycomp__badge ${badge}">${esc(row.status)}</span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--date">
                                            <span class="mycomp__stack"><span dir="ltr">${esc(row.date)}</span><span dir="ltr">${esc(row.time)}</span></span>
                                            <span class="mycomp__ico" style="${icon('mc-calendar-2')}"></span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--action">${deleteBtn}</span>
                                    </li>`;

                            cards += `<li class="mycomp__gcard">
                                        <div class="mycomp__gcard__cover">
                                            ${cover}
                                        </div>
                                        <div class="mycomp__gcard__head">
                                            <a class="mycomp__gcard__title" href="${esc(row.competitionUrl)}">${esc(row.competition)}</a>
                                            <span class="mycomp__gcard__badge"><span class="mycomp__badge ${badge}">${esc(row.status)}</span></span>
                                        </div>
                                        <div class="mycomp__gcard__info">
                                            <span class="mycomp__gcard__meta">
                                                <span class="mycomp__gcard__game-ico" style="${icon('mc-game')}"></span>
                                                <span>${esc(row.game.name)}</span>
                                            </span>
                                            <span class="mycomp__gcard__meta mycomp__gcard__meta--people">
                                                <span class="mycomp__prize-value">${fmt(row.amount)}</span><span class="mycomp__prize-unit">تومان</span>
                                            </span>
                                        </div>
                                        <div class="mycomp__gcard__codebox">
                                            <span class="mycomp__code" dir="ltr">${esc(row.code)}</span>
                                            <button type="button" class="mycomp__copy mycomp__copy--text" data-code="${esc(row.code)}" aria-label="کپی کد تخفیف"><span class="mycomp__copy-ico"></span><span>کپی</span></button>
                                        </div>
                                        <div class="mycomp__gcard__foot">
                                            <div class="mycomp__gcard__row">
                                                <span class="mycomp__gcard__type">شماره ${esc(row.id)}</span>
                                                <span class="mycomp__gcard__date" dir="ltr">${esc(row.time)} - ${esc(row.date)}</span>
                                            </div>
                                            ${canDelete ? `<button type="button" class="mycomp__gcard__delete js-delete-code" data-url="${esc(row.url)}"><span class="mycomp__delete-ico"></span><span>حذف کد</span></button>` : ''}
                                        </div>
                                    </li>`;
                        });

                        html += `</ul><ul class="mycomp__cards">${cards}</ul>`;
                        generatePagination('.matches-body__pagination', response.currentPage, response.perPage, response.countAll);
                        $('.matches-body__table').html(html);
                    } else {
                        $('.matches-body__table').html($('.empty-container-notif').html());
                        $('.matches-body__pagination').html('');
                    }
                    $('.matches-body').removeClass('loading');
                },
                error: function (xhr) {
                    if (xhr.responseJSON && xhr.responseJSON.msg) {
                        showDashToast('error', xhr.responseJSON.msg);
                        $('.matches-body__table').html($('.empty-container-notif').html());
                        $('.matches-body__pagination').html('');
                    } else {
                        showError(xhr.status);
                    }
                    $('.matches-body').removeClass('loading');
                }
            });
        }

        /* ---------- create popup ---------- */
        (function () {
            const $modal = $('#cdm-modal');
            if (!$modal.length) return;
            const $form = $('#cdm-form');
            const $done = $('#cdm-done');
            const $submit = $('#cdm-submit');
            const $amount = $form.find('input[name=offValue]');
            const $competition = $form.find('select[name=competition_id]');

            function openModal() {
                resetForm();
                $modal.addClass('is-visible').attr('aria-hidden', 'false');
                $('body').addClass('support-modal-open');
                requestAnimationFrame(function () { $modal.addClass('show'); });
                $competition.trigger('focus');
            }

            function closeModal() {
                $modal.removeClass('show').attr('aria-hidden', 'true');
                setTimeout(function () {
                    $modal.removeClass('is-visible');
                    $('body').removeClass('support-modal-open');
                }, 200);
            }

            function resetForm() {
                $form.prop('hidden', false);
                $done.prop('hidden', true);
                $('#cdm-title').text('ایجاد کد تخفیف جدید');
                $competition.val('');
                $amount.val('');
                clearErrors();
                setBusy(false);
            }

            function setBusy(busy) {
                $submit.prop('disabled', busy || $competition.prop('disabled')).text(busy ? 'در حال ثبت...' : 'ایجاد کد تخفیف');
            }

            function clearErrors() {
                $form.find('[data-error]').prop('hidden', true).text('');
                $form.find('.wlt-input').removeClass('is-invalid');
            }

            function showError(field, message) {
                $form.find(`[data-error="${field}"]`).text(message).prop('hidden', false);
                $form.find(`[name="${field}"]`).addClass('is-invalid');
            }

            $('#cdm-open').on('click', openModal);
            $modal.on('click', '[data-close]', closeModal).on('mousedown', function (e) {
                if (e.target === this) closeModal();
            });
            $(document).on('keydown', function (e) {
                if (e.key === 'Escape' && $modal.hasClass('is-visible')) closeModal();
            });

            // thousands separators while typing
            $amount.on('input', function () {
                const value = toDigits(this.value);
                this.value = value ? value.toLocaleString('en-US') : '';
                $(this).removeClass('is-invalid');
                $form.find('[data-error="offValue"]').prop('hidden', true);
            });
            $competition.on('change', function () {
                $(this).removeClass('is-invalid');
                $form.find('[data-error="competition_id"]').prop('hidden', true);
            });

            $form.on('submit', function (e) {
                e.preventDefault();
                clearErrors();

                const amount = toDigits($amount.val());
                let valid = true;
                if (!$competition.val()) {
                    showError('competition_id', 'لطفا یک مسابقه را انتخاب کنید.');
                    valid = false;
                }
                if (!amount) {
                    showError('offValue', 'مبلغ تخفیف را وارد کنید.');
                    valid = false;
                } else if (amount < 1000) {
                    showError('offValue', 'مبلغ تخفیف نباید کمتر از ۱,۰۰۰ تومان باشد.');
                    valid = false;
                } else if (amount > walletBalance) {
                    showError('offValue', `موجودی کیف پول شما (${fmt(walletBalance)} تومان) برای این مبلغ کافی نیست.`);
                    valid = false;
                }
                if (!valid) return;

                setBusy(true);
                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    dataType: 'json',
                    headers: {'Accept': 'application/json'},
                    data: {
                        _token: $form.find('input[name=_token]').val(),
                        competition_id: $competition.val(),
                        offValue: amount
                    },
                    success: function (response) {
                        walletBalance -= amount;
                        $('#cdm-wallet').text(fmt(walletBalance));
                        $('#cdm-code').text(response.code);
                        $('#cdm-title').text('کد تخفیف جدید');
                        $form.prop('hidden', true);
                        $done.prop('hidden', false);
                        codesData.page = 1;
                        ajaxCodes();
                    },
                    error: function (xhr) {
                        setBusy(false);
                        const errors = xhr.responseJSON && xhr.responseJSON.errors;
                        if (xhr.status === 422 && errors) {
                            Object.keys(errors).forEach(function (field) {
                                showError(field, errors[field][0]);
                            });
                        } else if (xhr.status === 419) {
                            showError('general', 'نشست شما منقضی شده است. صفحه را بازنشانی کنید و دوباره تلاش کنید.');
                        } else if (xhr.status === 0) {
                            showError('general', 'ارتباط با سرور برقرار نشد. اتصال اینترنت خود را بررسی کنید.');
                        } else {
                            showError('general', 'خطایی رخ داد. لطفا دوباره تلاش کنید.');
                        }
                    }
                });
            });
        })();
    })();
    </script>
    @include('frontend.layouts.alerts')
@endsection
