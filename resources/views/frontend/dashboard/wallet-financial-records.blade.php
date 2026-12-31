@extends('frontend.dashboard.layouts.master')
@inject('requestData', 'Illuminate\Http\Request')
@section('title','پرداخت های من')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php($isGift = $requestData->boolean('gift'))
    @php($activeStatus = $isGift ? -1 : (int) $requestData->get('status', 0))
    <div class="ntf-card fin-card" id="fin-card">
        <div class="ntf-card__head">
            <h1 class="ntf-card__title">تراکنش ها</h1>
            @include('frontend.dashboard.partials.fin-toolbar', ['current' => 'wallet-tx', 'search' => true])
        </div>

        <div class="ntf-switch" role="tablist">
            <button type="button" class="ntf-switch__item {{ $activeStatus === 0 ? 'is-active' : '' }}" data-status="0" role="tab">همه</button>
            <button type="button" class="ntf-switch__item {{ $activeStatus === 1 ? 'is-active' : '' }}" data-status="1" role="tab">واریز</button>
            <button type="button" class="ntf-switch__item {{ $activeStatus === 2 ? 'is-active' : '' }}" data-status="2" role="tab">برداشت</button>
            <button type="button" class="ntf-switch__item {{ $isGift ? 'is-active' : '' }}" data-gift="1" role="tab">هدیه</button>
        </div>

        <div class="fin-table-wrap"><div class="fin-table fin-table--wallet" id="fin-table"></div></div>
        <div class="support-pagination" id="fin-pagination"></div>
    </div>
    @include('frontend.dashboard.partials.fin-withdraw-modals', ['withdrawForm' => true])
@endsection
@section('script')
    @include('frontend.dashboard.partials.fin-table-scripts')
    @include('frontend.dashboard.partials.fin-withdraw-scripts')
    <script>
        $(function () {
            var $card = $('#fin-card');
            var $table = $('#fin-table');
            var $pagination = $('#fin-pagination');
            var data = {page: 1, ListType: {{ $isGift ? 3 : 1 }}, status: {{ max($activeStatus, 0) }}};

            function head() {
                var balanceHead = data.ListType === 3 ? 'نوع' : 'موجودی کیف پول';
                return '<div class="fin-table__head">' +
                    '<div class="fin-cell">ردیف</div>' +
                    '<div class="fin-cell">بابت</div>' +
                    '<div class="fin-cell">مبلغ (تومان)</div>' +
                    '<div class="fin-cell fin-optional">' + balanceHead + '</div>' +
                    '<div class="fin-cell fin-optional">تاریخ</div>' +
                    '</div>';
            }

            function counterpart(item) {
                var person = item.giftCounterpart;
                if (data.ListType !== 3 || !person) return '';
                var label = person.role === 'sender' ? 'فرستنده: ' : 'دریافت‌کننده: ';
                var $name = $('<span>').text(person.name);
                if (person.url) {
                    var url = new URL(person.url, window.location.origin);
                    if (url.origin === window.location.origin && /^https?:$/.test(url.protocol)) {
                        $name = $('<a>').attr('href', url.href).text(person.name);
                    }
                }
                return $('<span>').addClass('fin-cell__link').text(label).append($name).prop('outerHTML');
            }

            function row(item, number) {
                var amountClass = item.color === 'green' ? 'fin-cell--gain' : 'fin-cell--loss';
                var link = Fin.hasLink(item.titleLink) ? item.titleLink : '';
                return '<div class="fin-table__row">' +
                    Fin.cell(number) +
                    '<div class="fin-cell fin-cell--title"><span class="fin-cell__text">' + Fin.title(item.title, link) + '</span>' +
                    (link ? '<span class="fin-cell__link">' + link + '</span>' : '') + counterpart(item) + '</div>' +
                    Fin.cell(Fin.amount(item.amount), amountClass) +
                    Fin.cell(data.ListType === 3 ? item.type : item.walletBalance, 'fin-optional') +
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
                if ($btn.data('gift')) {
                    data.ListType = 3;
                    data.status = 0;
                    history.replaceState(null, '', '?gift=1');
                } else {
                    data.ListType = 1;
                    data.status = $btn.data('status');
                    history.replaceState(null, '', '?status=' + data.status);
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
    </script>
@endsection
