@extends('frontend.dashboard.layouts.master')
@inject('requestData', 'Illuminate\Http\Request')
@section('title','پرداخت های من')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php($activeStatus = (int) $requestData->get('status', 0))
    <div class="ntf-card fin-card fin-card--dated" id="fin-card">
        <div class="ntf-card__head">
            <div class="ntf-card__title-wrap">
                <a class="fin-card__back" href="{{ route('dashboard.payments') }}" aria-label="بازگشت"></a>
                <h1 class="ntf-card__title">لیست تسویه حساب ها</h1>
            </div>
            <div class="fin-card__tools">
                <label class="fin-date">
                    <select id="fin-period" aria-label="انتخاب تاریخ">
                        <option value="">انتخاب تاریخ</option>
                        <option value="1">امروز</option>
                        <option value="7">هفته گذشته</option>
                        <option value="30">ماه گذشته</option>
                        <option value="90">سه ماه گذشته</option>
                        <option value="365">سال گذشته</option>
                    </select>
                </label>
                <form class="fin-search" role="search">
                    <button type="button" class="fin-icon-btn" aria-label="جستجو"></button>
                    <input type="search" class="fin-search__input" placeholder="جستجو" aria-label="جستجو در لیست تسویه ها">
                </form>
            </div>
        </div>

        <div class="ntf-switch" role="tablist">
            <button type="button" class="ntf-switch__item {{ $activeStatus === 0 ? 'is-active' : '' }}" data-status="0" role="tab">همه</button>
            <button type="button" class="ntf-switch__item {{ $activeStatus === 2 ? 'is-active' : '' }}" data-status="2" role="tab">عملیات موفق</button>
            <button type="button" class="ntf-switch__item {{ $activeStatus === 3 ? 'is-active' : '' }}" data-status="3" role="tab">عملیات ناموفق</button>
        </div>

        <div class="fin-table-wrap"><div class="fin-table fin-table--checkouts" id="fin-table"></div></div>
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
            var data = {page: 1, ListType: 2, status: {{ $activeStatus }}};

            var statuses = {
                green: ['تایید شده', ''],
                red: ['رد شده', 'fin-badge--rejected']
            };

            function head() {
                return '<div class="fin-table__head">' +
                    '<div class="fin-cell">ردیف</div>' +
                    '<div class="fin-cell">بابت</div>' +
                    '<div class="fin-cell">مبلغ (تومان)</div>' +
                    '<div class="fin-cell fin-optional">تاریخ ایجاد</div>' +
                    '<div class="fin-cell fin-optional">وضعیت</div>' +
                    '<div class="fin-cell fin-optional">توضیحات</div>' +
                    '</div>';
            }

            function row(item, number) {
                var status = statuses[item.color] || ['در حال بررسی', 'fin-badge--pending'];
                var details = item.discount && item.discount.hasOwnProperty('details') ? item.discount.details : '-';
                return '<div class="fin-table__row">' +
                    Fin.cell(number) +
                    '<div class="fin-cell"><span>' + Fin.title(item.title, item.titleLink) + '</span></div>' +
                    Fin.cell(Fin.amount(item.amount), 'fin-cell--amount') +
                    Fin.date(item.createdAt, 'fin-optional') +
                    '<div class="fin-cell fin-optional"><span class="fin-badge ' + status[1] + '">' + status[0] + '</span></div>' +
                    '<div class="fin-cell fin-cell--wrap fin-optional"><span>' + details + '</span></div>' +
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

            $('#fin-period').on('change', function () {
                data.page = 1;
                if (this.value) { data.period = this.value; } else { delete data.period; }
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
