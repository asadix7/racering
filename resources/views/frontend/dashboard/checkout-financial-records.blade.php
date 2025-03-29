@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','پرداخت های من')
@section('content')
    <style>
        .tab-title__item{
            margin-left: 29px;
        }
        .tab-title .active{
            border-bottom: 2px solid #dd293f;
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

    <div class="matches-body">
        <div class="matches-body__header">
            <h4 class="header__text">پرداخت ها</h4>

            <div class="message-body__header-tabs" style=" flex-grow: 1;  margin-right: 49px;">
                <div class="tab-title" style=" align-items: center;  cursor: pointer;  display: flex; justify-content: flex-start;">
                    <div class="tab-title__item font-weight-bold {{ $requestData->get('status')==0  ?  "active" : "" }}  "  >
                        <a href="{{route('dashboard.checkouts', ['status' => 0])}}">همه </a>
                    </div>

                    <div class="tab-title__item font-weight-bold {{ $requestData->get('status')==2  ?  "active" : "" }}  "  >
                        <a href="{{route('dashboard.checkouts', ['status' => 2])}}">تایید شده </a>
                    </div>
                    <div class="tab-title__item font-weight-bold {{ $requestData->get('status')==3  ?  "active" : "" }}  "  >
                        <a href="{{route('dashboard.checkouts', ['status' => 3])}}">رد شده  </a>
                    </div>
                    <div class="tab-title__item font-weight-bold {{ $requestData->get('status')==1  ?  "active" : "" }}  "  >
                        <a href="{{route('dashboard.checkouts', ['status' => 1])}}">درحال بررسی </a>
                    </div>

                </div>
            </div>


           {{-- <form action="">
                <label>
                    <input class="message-search__input" value="{{$requestData->get('s') ?? "" }}" name="s" type="search" placeholder="جستجو">
                </label>
                <button class="message-search__button" type="submit"><span class="icon-search"></span></button>
            </form>--}}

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
             ListData.ListType = 2 ;
             ListData.status = "<?php  echo $requestData->get('status') ?? 0;  ?>";

            $.ajax({
                url: `{{route('dashboard.payments.ajax')}}`,
                type: "GET",
                data: ListData,
                success: function (response){
                    let html = '';
                    if (response.payments.length > 0){

                        html += `<ul class="matches-body__table-list">
                                    <li class="matches-body__table-item" style="justify-content: unset;">
                                        <h5 class="matches__item-head-type-game text-center"> ردیف</h5>
                                        <h5 class="matches__item-head-name-match text-center">بابت</h5>
                                        <h5 class="matches__item-head-date text-center">مبلغ  <span>تومان</span> </h5>
                                        <h5 class="matches__item-head-date text-center" style="width:15% !important;">تاریخ</h5>
                                        <h5 class="matches__item-head-type-game text-center" style="width:15% !important;"> وضعیت</h5>

                                        <h5 class="matches__item-head-type-game text-center" style="width:15% !important;"> توضیحات</h5>

                                    </li>`;
                        let rowCounter = (response.currentPage * response.perPage) + 1 - response.perPage;

                        response.payments.forEach(function(rowItem){

                            switch (rowItem.color) {
                                case "green":
                                    typeOfAction = "تایید شده";
                                    break
                                case "red":
                                    typeOfAction = "رد شده";
                                    break
                                default:
                                    typeOfAction = "در حال بررسی ";
                                    break
                            }

                            let colorClass = rowItem.color =="green" ? "green-row" : "red-row" ;
                            let titleLink = rowItem.titleLink;
                            let details = rowItem.discount.hasOwnProperty("details") ?rowItem.discount.details : "-" ;
                            html += `<li class="matches-body__table-item">
                                        <div class="table-item__top">
                                            <h4 data-value="ردیف " class="table-item__top-type-game text-center">${rowCounter}</h4>
                                            <a data-value="بابت" class="table-item__top-name-match text-center">
                                               ${rowItem.title} - ${titleLink}</a>

                                            <h4 data-value="مبلغ" class="table-item__top-date ${colorClass} text-center">${rowItem.amount}</h4>

                                            <h4 data-value="تاریخ" class="table-item__top-date text-center" style="width:15% !important;">${rowItem.createdAt}</h4>
                                            <h4 data-value="وضعیت" class="table-item__top-type-game green text-center" style="width:15% !important;">${typeOfAction}</h4>

                                            <h4 data-value="کد پیگیری" class="table-item__top-type-game green text-center" style="width:15% !important;">${details}</h4>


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

