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
        .green-row  {
            color: #3DAA4F !important;
        }
        .red-row  {
            color: #DD293F !important;
        }

    </style>

    <div class="checkouts matches-body">
        <div class="matches-body__header flex-wrap">
            <h4 class="header__text">پرداخت ها</h4>

            <div class="message-body__header-tabs" style=" flex-grow: 1;  margin-right: 49px;">
                <div class="tab-title" style=" align-items: center;  cursor: pointer;  display: flex; justify-content: flex-start;">
                    <div class="tab-title__item font-weight-bold {{ $requestData->get('status')==0  ?  "active" : "" }}  "  >
                        <a href="{{route('dashboard.WalletTransactions', ['status' => 0])}}">همه </a>
                    </div>

                    <div class="tab-title__item font-weight-bold {{ $requestData->get('status')==1  ?  "active" : "" }}  "  >
                        <a href="{{route('dashboard.WalletTransactions', ['status' => 1])}}">واریز </a>
                    </div>
                    <div class="tab-title__item font-weight-bold {{ $requestData->get('status')==2  ?  "active" : "" }}  "  >
                        <a href="{{route('dashboard.WalletTransactions', ['status' => 2])}}">برداشت </a>
                    </div>

                </div>
            </div>


            <form class="mb-1" action="">
                <label>
                    <input class="message-search__input font-weight-bold m-0" value="{{$requestData->get('s') ?? "" }}" name="s" type="search" placeholder="جستجو">
                </label>
                <button class="message-search__button bg-transparent" type="submit"><span class="icon-search"></span></button>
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
             ListData.ListType = 1 ;
             ListData.status = "<?php  echo $requestData->get('status') ?? 0;  ?>";

            $.ajax({
                url: `{{route('dashboard.payments.ajax')}}`,
                type: "GET",
                data: ListData,
                success: function (response){
                    let html = '';
                    if (response.payments.length > 0){

                        html += `<ul class="matches-body__table-list">
                                    <li class="matches-body__table-item" style="justify-content: unset !important;">
                                        <h5 class="matches__item-head-type-game text-center"> ردیف</h5>
                                        <h5 class="matches__item-head-name-match text-center">بابت</h5>
                                        <h5 class="matches__item-head-name-match text-center">مبلغ  <span>تومان</span> </h5>
                                        <h5 class="matches__item-head-date text-center"> موجودی کیف پول</h5>
                                        <h5 class="matches__item-head-type-game text-center"> نوع</h5>

                                        <h5 class="matches__item-head-date mx-auto text-center">تاریخ</h5>
                                    </li>`;
                        let rowCounter = (response.currentPage * response.perPage) + 1 - response.perPage;

                        response.payments.forEach(function(rowItem){

                            let colorClass = rowItem.color =="green" ? "green-row" : "red-row" ;
                            let typeOfAction = rowItem.color =="green" ? "واریز" : "برداشت" ;
                            let titleLink = rowItem.titleLink;

                            html += `<li class="matches-body__table-item">
                                        <div class="table-item__top">
                                            <h4 data-value="ردیف " class="table-item__top-type-game text-center">${rowCounter}</h4>
                                            <h4 data-value="بابت" class="table-item__top-name-match text-center">
                                               ${rowItem.title} - ${titleLink}
                                            </h4>

                                            <h4 data-value="مبلغ" class="table-item__top-name-match ${colorClass} text-center">${rowItem.amount}</h4>
                                            <h4 data-value="مبلغ" class="table-item__top-date text-center">${rowItem.walletBalance}</h4>
                                            <h4 data-value="کد پیگیری" class="table-item__top-type-game green text-center">${typeOfAction}</h4>

                                            <h4 data-value="تاریخ" class="table-item__top-date mx-auto">${rowItem.createdAt}</h4>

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


    </script>
@endsection

