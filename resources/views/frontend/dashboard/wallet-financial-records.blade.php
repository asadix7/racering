@extends('frontend.dashboard.layouts.master')
@inject('requestData', 'Illuminate\Http\Request')
@section('title','پرداخت های من')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php($activeStatus = (int) $requestData->get('status', 0))
    <div class="ntf-card fin-card" id="fin-card">
        <div class="ntf-card__head">
            <h1 class="ntf-card__title">تراکنش ها</h1>
            <div class="fin-card__tools">
                <form class="fin-search" role="search">
                    <button type="button" class="fin-icon-btn" aria-label="جستجو"></button>
                    <input type="search" class="fin-search__input" placeholder="جستجو" aria-label="جستجو در تراکنش ها">
                </form>
            </div>
        </div>

        <div class="ntf-switch" role="tablist">
            <button type="button" class="ntf-switch__item {{ $activeStatus === 0 ? 'is-active' : '' }}" data-status="0" role="tab">همه</button>
            <button type="button" class="ntf-switch__item {{ $activeStatus === 1 ? 'is-active' : '' }}" data-status="1" role="tab">واریز</button>
            <button type="button" class="ntf-switch__item {{ $activeStatus === 2 ? 'is-active' : '' }}" data-status="2" role="tab">برداشت</button>
        </div>

        <div class="fin-table-wrap"><div class="fin-table fin-table--wallet" id="fin-table"></div></div>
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
            var data = {page: 1, ListType: 1, status: {{ $activeStatus }}};

            function head() {
                return '<div class="fin-table__head">' +
                    '<div class="fin-cell">ردیف</div>' +
                    '<div class="fin-cell">بابت</div>' +
                    '<div class="fin-cell">مبلغ (تومان)</div>' +
                    '<div class="fin-cell fin-optional">موجودی کیف پول</div>' +
                    '<div class="fin-cell fin-optional">تاریخ</div>' +
                    '</div>';
            }

            function row(item, number) {
                var amountClass = item.color === 'green' ? 'fin-cell--gain' : 'fin-cell--loss';
                var link = Fin.hasLink(item.titleLink) ? item.titleLink : '';
                return '<div class="fin-table__row">' +
                    Fin.cell(number) +
                    '<div class="fin-cell fin-cell--title"><span class="fin-cell__text">' + Fin.title(item.title, link) + '</span>' +
                    (link ? '<span class="fin-cell__link">' + link + '</span>' : '') + '</div>' +
                    Fin.cell(Fin.amount(item.amount), amountClass) +
                    Fin.cell(item.walletBalance, 'fin-optional') +
                    Fin.date(item.createdAt, 'fin-optional') +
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
                            response.payments.forEach(function (item) {
                                html += row(item, counter++);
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
                data.status = $btn.data('status');
                history.replaceState(null, '', '?status=' + data.status);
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
    </script>
@endsection
