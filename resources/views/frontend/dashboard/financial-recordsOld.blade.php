@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','پرداخت های من')
@section('content')
    <style>
        .tab-title__item{
            margin-left: 29px;
        }
        .tab-title .active{
            /*border-bottom: 2px solid #dd293f;*/
            color: #dd293f;
        }
        .message-body__header{
            font-size: 14px;
            font-weight: 700;
            margin-left: 29px;
            padding-bottom: 32px;
            transition: all .3s ease-in;
            color: #959ea6;
            font-weight: 700;
        }
    </style>

    <div class="matches-body">
        <div class="matches-body__header">
            <h4 class="header__text">پرداخت ها</h4>

            <div class="message-body__header-tabs" style=" flex-grow: 1;  margin-right: 49px;">
                <div class="tab-title" style=" align-items: center;  cursor: pointer;  display: flex; justify-content: flex-start;">
                    <div class="tab-title__item {{ $requestData->get('status')==0  ?  "active" : "" }}  "  >
                        <a href="{{route('dashboard.competitions', ['status' => 0])}}">همه </a>
                    </div>

                    @foreach( App\Models\Financial::gettypeOfFinancials() as $key=>  $name)
                        @if($type['status_id']  )
                            <div class="tab-title__item {{ $requestData->get('status')==$key  ?  "active" : "" }}  "  >
                                <a href="{{route('dashboard.competitions', ['status' => $key])}}">{{@$name}} </a>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>


            <form action="">
                <label>
                    <input class="message-search__input" value="{{$requestData->get('s') ?? "" }}" name="s" type="search" placeholder="جستجو">
                </label>
                <button class="message-search__button" type="submit"><span class="icon-search"></span></button>
            </form>

        </div>
        <div class="matches-body__table"></div>
        <div class="matches-body__pagination"></div>
    </div>
@endsection


@section('script')
    <script>
        let ListData = {'page': 1}

        $(document).ready(function(){
            const urlParams = new URLSearchParams(window.location.search);
            if(urlParams.has('s')){
                ListData.s = urlParams.get('s');
                $('.matches-body__header input.header__input').val(urlParams.get('s'));
            }
            ajaxCompetitions();
        });


        $(document).on('click','.matches-body__pagination li[data-page]',function(){
            //Paginate Tickets
            $('.matches-body').addClass('loading');
            ListData.page = $(this).data('page');
            ajaxCompetitions();
        });

        function ajaxCompetitions(){
            ajaxLoadingTab('.matches-body__table');
            ListData.tyeo = {{$requestData->get('status') ?? 0 }} ;

            $.ajax({
                url: `{{route('dashboard.payments.ajax')}}`,
                type: "GET",
                data: ListData,
                success: function (response){
                    let html = '';
                    if (response.payments.length > 0){

                        html += `<ul class="matches-body__table-list">
                                    <li class="matches-body__table-item">
                                        <h5 class="matches__item-head-type-game"> ردیف</h5>
                                        <h5 class="matches__item-head-type-game"> تراکنش</h5>
                                        <h5 class="matches__item-head-name-match">بابت</h5>
                                        <h5 class="matches__item-head-type-game"> نوع</h5>
                                        <h5 class="matches__item-head-date">مبلغ  <span>تومان</span> </h5>
                                        <h5 class="matches__item-head-date">تاریخ</h5>
                                        <h5 class="matches__item-head-participant ">کدتخفیف</h5>

                                        <h5 class="matches__item-head-status">کد پیگیری </h5>

                                        <h5 class="matches__item-head-action">عملیات</h5>
                                    </li>`;
                        let rowCounter = (response.currentPage * response.perPage) + 1 - response.perPage;

                        response.payments.forEach(function(rowItem){
                            let colorClass = rowItem.color =="green" ? "green-row" : "red-row" ;

                            html += `<li class="matches-body__table-item">
                                        <div class="table-item__top">
                                            <h4 data-value="ردیف " class="table-item__top-type-game">${rowCounter}</h4>
                                            <h4 data-value="تراکنش " class="table-item__top-type-game">${rowItem.type}</h4>
                                            <a data-value="بابت" class="table-item__top-name-match">${rowItem.title}</a>
                                            <h4 data-value="نوع " class="table-item__top-type-game">${rowCounter}</h4>

                                            <h4 data-value="مبلغ" class="table-item__top-date">${rowItem.amount}</h4>
                                            <h4 data-value="تاریخ" class="table-item__top-date">${rowItem.payedAt}</h4>

                                            <div data-value="کدتخفیف " class="table-item__top-participant">
                                                <span class="participant__capacity">${rowCounter}</span>
                                                <span class="participant__separator"> / </span>
                                                <span class="participant__all">${rowCounter}</span>
                                            </div>

                                            <h4 data-value="کد پیگیری" class="table-item__top-status green">${rowItem.status.name}</h4>

                                            <div data-value="عملیات" class="table-item__top-action">
                                                <a href="#" class="completeOrder" data-url="${rowItem.completeOrderUrl}">
                                                    <span class="table-item__top-action-text">مدیریت</span>
                                                    <span class="table-item__top-action-icon icon-pen-border-square"></span>
                                                </a>
                                            </div>


                                        </div>
                                    </li>`;

                            rowCounter++;
                        });
                        html += `</ul>`;
                        generatePagination('.matches-body__pagination',response.currentPage,response.perPage,response.countAll);
                        $(`.matches-body__table`).html(html);
                    }else {
                        $(`.matches-body__table`).html($('.empty-container').html());
                        $(`.matches-body__pagination`).html('');
                    }
                    $('.matches-body').removeClass('loading');
                },
                error: function (xhr){
                    showError(xhr.status);
                    $('.matches-body').removeClass('loading');
                }
            });
        }


        function ajaxPayments(tab = 'all'){
            ajaxLoadingTab(`div[data-tabc=${tab}]`);
            $.ajax({
                url: `{{route('dashboard.payments.ajax')}}`,
                type: "GET",
                data: paymentsData,
                success: function (response){
                    let html = '';
                    if (response.payments.length > 0){
                        html += `<ul class="financial-records-body__title">
                                    <li class="item__row item">ردیف</li>
                                    <li class="item__code item">شماره</li>
                                    <li class="item__title item">عنوان و بابت</li>
                                    <li class="item__type item">نوع</li>
                                    <li class="item__create-date item">تاریخ ایجاد</li>
                                    <li class="item__pay-date item">تاریخ پرداخت</li>
                                    <li class="item__status item">وضعیت</li>
                                    <li class="item__code item">کد رهگیری</li>
                                    <li class="item__price item">مبلغ <span>تومان</span></li>
                                    <li class="item__action item">عملیات</li>
                                </ul>`;
                        let rowCounter = (response.currentPage * response.perPage) + 1 - response.perPage;
                        response.payments.forEach(function(payment){
                            if(payment.hasOwnProperty("id")){
                                let colorClass = payment.color =="green" ? "green-row" : "red-row" ;
                                html += `<ul class="content-list ${colorClass}">
                                        <li data-value="ردیف" class="item__row content-item overflow-auto">${rowCounter}</li>
                                        <li data-value="شماره" class="item__code content-item overflow-auto">${payment.id}</li>
                                        <li data-value="عنوان و بابت" class="item__title content-item overflow-auto">${payment.title}</li>
                                        <li data-value="نوع" class="item__type content-item overflow-auto">${payment.type}</li>
                                        <li data-value="تاریخ ایجاد" class="item__create-date content-item overflow-auto">${payment.createdAt}</li>
                                        <li data-value="تاریخ پرداخت" class="item__create-date content-item overflow-auto">${payment.payedAt?payment.payedAt:'پرداخت نشده'}</li>
                                        <li data-value="وضعیت" class="item__status content-item overflow-auto">${payment.status.name}</li>
                                        <li data-value="کد رهگیری" class="item__code content-item overflow-auto">${payment.payment_id ?? payment.competition_id}</li>
                                        <li data-value="مبلغ" class="item__price content-item overflow-auto">${payment.amount}</li>
                                        <li data-value="عملیات" class="item__action content-item overflow-auto">
                                            ${ payment.completeOrderUrl != '-'?`<div data-url="${payment.completeOrderUrl}" class="completeOrder"><span>پرداخت</span><span class="action-icon icon-not-blank-file"></span></div>`:''}
                                        </li>
                                    </ul>`;
                                rowCounter++;

                            }

                        });
                        generatePagination('.financial-records-body__pagination',response.currentPage,response.perPage,response.countAll);
                        $(`div[data-tabc=${tab}]`).html(html);
                    }else {
                        $(`div[data-tabc=${tab}]`).html($('.empty-container').html());
                        $(`.financial-records-body__pagination`).html('');
                    }
                    $('.financial-records-body').removeClass('loading');
                },
                error: function (xhr){
                    showError(xhr.status);
                    $('.financial-records-body').removeClass('loading');
                }
            });
        }

        $(document).on('click','.completeOrder',function(event){
            event.preventDefault();
            var url = $(this).data('url');
            if (!url || url === '-') return;
            $.ajax({
                url: url,
                type: "POST",
                headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
                beforeSend: function(){
                    Swal.fire({
                        title: 'انتقال به درگاه پرداخت ...',
                        allowEscapeKey: false,
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading()
                        }
                    });
                },
                success: function(response){
                    if(response.ok){
                        Swal.fire({
                            title: 'در حال انتقال ...',
                            icon: 'success',
                        });
                        window.location.href = response.result.action;
                    }else {
                        Swal.fire({
                            title: 'خطا',
                            text: response.error,
                            icon: 'error',
                        });
                    }
                },
                error: function(){
                    Swal.fire({
                        title: 'مشکلی در انتقال به درگاه رخ داد',
                        icon: 'error',
                    });
                }
            });
        });


    </script>
@endsection

