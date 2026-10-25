@extends('frontend.dashboard.layouts.master')
@section('title','سوابق مالی')
@section('body-class','dl-layout dl-wide')
@section('content')
    <div class="ntf-card fin-card" id="fin-card">
        <div class="ntf-card__head">
            <h1 class="ntf-card__title">سوابق مالی</h1>
            <div class="fin-card__tools">
                <a class="fin-btn" href="{{ route('dashboard.checkouts') }}"><span>لیست تسویه ها</span></a>
                <a class="fin-btn fin-btn--wallet" href="{{ route('dashboard.WalletTransactions') }}"><span>تراکنش‌های کیف پول</span></a>
                <button type="button" class="fin-btn fin-btn--filled fin-btn--settle fin-btn--mobile" data-fin-modal="#wlt-withdraw-modal"><span>درخواست تسویه جدید</span></button>
                <a class="fin-btn fin-btn--filled fin-btn--add" href="{{ route('dashboard.wallet') }}"><span>افزایش کیف پول</span></a>
                <form class="fin-search" role="search">
                    <button type="button" class="fin-icon-btn" aria-label="جستجو"></button>
                    <input type="search" class="fin-search__input" placeholder="جستجو" aria-label="جستجو در سوابق مالی">
                </form>
                <div class="fin-more">
                    <button type="button" class="fin-icon-btn fin-icon-btn--more" aria-label="بیشتر"></button>
                    <div class="fin-more__menu">
                        <a class="fin-btn" href="{{ route('dashboard.checkouts') }}"><span>لیست تسویه ها</span></a>
                        <a class="fin-btn fin-btn--wallet" href="{{ route('dashboard.WalletTransactions') }}"><span>تراکنش‌های کیف پول</span></a>
                        <a class="fin-btn fin-btn--add" href="{{ route('dashboard.wallet') }}"><span>افزایش کیف پول</span></a>
                    </div>
                </div>
            </div>
        </div>

        <div class="ntf-switch" role="tablist">
            <button type="button" class="ntf-switch__item is-active" role="tab">همه</button>
            <button type="button" class="ntf-switch__item" data-status="2" role="tab">عملیات موفق</button>
            <button type="button" class="ntf-switch__item" data-status="0" role="tab">عملیات ناموفق</button>
        </div>

        <div class="fin-table-wrap"><div class="fin-table fin-table--records" id="fin-table"></div></div>
        <div class="support-pagination" id="fin-pagination"></div>
    </div>

    @include('frontend.dashboard.partials.fin-withdraw-modals', ['withdrawForm' => true])
@endsection
@section('script')
    @include('frontend.dashboard.partials.fin-table-scripts')
    @include('frontend.dashboard.partials.fin-withdraw-scripts')
    <script>
        // withdraw flow redirects back here: reopen the step it stopped at
        $(function () {
            if ($('#wlt-sms-modal').data('open')) {
                FinModal.open($('#wlt-sms-modal'));
            } else if ({{ $errors->any() ? 'true' : 'false' }}) {
                FinModal.open($('#wlt-withdraw-modal'));
            }
            @if(Session::has('message') && !$errors->any())
                showDashToast('success', @json(session('message')));
            @endif
        });
    </script>
    <script>
        $(function () {
            var $card = $('#fin-card');
            var $table = $('#fin-table');
            var $pagination = $('#fin-pagination');
            var data = {page: 1};

            function head() {
                return '<div class="fin-table__head">' +
                    '<div class="fin-cell">ردیف</div>' +
                    '<div class="fin-cell">عنوان و بابت</div>' +
                    '<div class="fin-cell fin-optional">نوع</div>' +
                    '<div class="fin-cell fin-optional">تاریخ ایجاد</div>' +
                    '<div class="fin-cell fin-optional">تاریخ پرداخت</div>' +
                    '<div class="fin-cell">مبلغ (تومان)</div>' +
                    '<div class="fin-cell fin-optional">کد تخفیف</div>' +
                    '<div class="fin-cell fin-optional">کد رهگیری</div>' +
                    '</div>';
            }

            function row(payment, number) {
                // discount = [formatted value, code] or [0, '-']
                var discount = payment.discount && payment.discount[0] && payment.discount[0] !== '0' ? payment.discount[0] : '-';
                var code = payment.payment_id || payment.competition_id || '-';
                return '<div class="fin-table__row">' +
                    Fin.cell(number) +
                    '<div class="fin-cell"><span>' + Fin.title(payment.title, payment.titleLink) + '</span><span class="fin-cell__sub">' + payment.id + '</span></div>' +
                    Fin.cell(Fin.type(payment.type), 'fin-optional') +
                    Fin.date(payment.createdAt, 'fin-optional') +
                    Fin.date(payment.payedAt ? payment.payedAt : 'پرداخت نشده', 'fin-optional') +
                    Fin.cell(Fin.amount(payment.amount), 'fin-cell--amount') +
                    Fin.cell(discount, 'fin-optional') +
                    '<button type="button" class="fin-cell fin-cell--copy fin-optional"><span>' + code + '</span></button>' +
                    '</div>';
            }

            function load() {
                $card.addClass('is-loading');
                $.ajax({
                    url: `{{ route('dashboard.payments.ajax') }}`,
                    type: 'GET',
                    data: data,
                    success: function (response) {
                        if (response.payments.length) {
                            var counter = (response.currentPage * response.perPage) + 1 - response.perPage;
                            var html = head();
                            response.payments.forEach(function (payment) {
                                if (payment.hasOwnProperty('id')) {
                                    html += row(payment, counter++);
                                }
                            });
                            $table.html(html);
                            $pagination.html(Fin.pager(+response.currentPage, response.perPage, response.countAll));
                        } else {
                            $table.html(Fin.empty());
                            $pagination.empty();
                        }
                    },
                    error: function (xhr) {
                        showError(xhr.status);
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
                data.page = 1;
                if ($btn.data('status') !== undefined) {
                    data.status = $btn.data('status');
                } else {
                    delete data.status;
                }
                load();
            });

            Fin.search(function (term) {
                data.page = 1;
                if (term) { data.s = term; } else { delete data.s; }
                load();
            });

            $pagination.on('click', '[data-page]:not([disabled])', function () {
                data.page = $(this).data('page');
                load();
            });
        });

        $(document).on('click', '.completeOrder', function () {
            $.ajax({
                url: $(this).data('url'),
                type: 'POST',
                beforeSend: function () {
                    showDashToast('info', 'انتقال به درگاه پرداخت ...');
                },
                success: function (response) {
                    if (response.ok) {
                        showDashToast('success', 'در حال انتقال ...');
                        window.location.href = response.result.action;
                    } else {
                        showDashToast('error', response.error);
                    }
                },
                error: function () {
                    showDashToast('error', 'مشکلی در انتقال به درگاه رخ داد');
                }
            });
        });
    </script>
@endsection
