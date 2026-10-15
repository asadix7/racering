@extends('frontend.dashboard.layouts.master')
@section('title','سوابق مالی')
@section('content')
    <div class="ntf-card fin-card" id="fin-card">
        <div class="ntf-card__head">
            <h1 class="ntf-card__title">سوابق مالی</h1>
            <div class="fin-card__tools">
                <a class="fin-btn" href="{{ route('dashboard.checkouts') }}"><span>لیست تسویه ها</span></a>
                <a class="fin-btn fin-btn--wallet" href="{{ route('dashboard.WalletTransactions') }}"><span>تراکنش‌های کیف پول</span></a>
                <a class="fin-btn fin-btn--filled fin-btn--settle" href="{{ route('dashboard.wallet') }}"><span>درخواست تسویه جدید</span></a>
                <a class="fin-btn fin-btn--filled fin-btn--add" href="{{ route('dashboard.wallet') }}"><span>افزایش کیف پول</span></a>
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
@endsection
@section('script')
    @include('frontend.dashboard.partials.fin-table-scripts')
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
                var link = payment.titleLink ? payment.titleLink : '';
                var discount = payment.discount && payment.discount[0] !== undefined ? payment.discount[0] : '-';
                return '<div class="fin-table__row">' +
                    Fin.cell(number) +
                    '<div class="fin-cell"><span>' + payment.title + (link ? ' - ' + link : '') + '</span><span class="fin-cell__sub">' + payment.id + '</span></div>' +
                    Fin.cell(payment.type, 'fin-optional') +
                    Fin.date(payment.createdAt, 'fin-optional') +
                    Fin.date(payment.payedAt ? payment.payedAt : 'پرداخت نشده', 'fin-optional') +
                    Fin.cell(payment.amount, 'fin-cell--amount') +
                    Fin.cell(discount, 'fin-optional') +
                    '<button type="button" class="fin-cell fin-cell--copy fin-optional"><span>' + (payment.payment_id ?? payment.competition_id ?? '-') + '</span></button>' +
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
