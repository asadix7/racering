@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','لیست تورنومنت ها')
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
        .cansel_route{
            background-color: #e52d2d;
            border-radius: 7px;
            color: #fff;
            font-size: 13px;
            font-weight: bold;
            padding: 12px 15px 12px;

        }

    </style>
                <div class="history-game-body">

                    <div class="message-body__header flex-wrap">
                        <div class="message-body__header-title">
                            لیست تورنومنت ها
                        </div>
                        <div class="message-body__header-tabs" style=" flex-grow: 1;  margin-right: 49px;">
                            <div class="tab-title" style=" align-items: center;  cursor: pointer;  display: flex; justify-content: flex-start;">
                                <div class="tab-title__item {{ $requestData->get('status')==0  ?  "active" : "" }}  "  >
                                    <a href="{{route('dashboard.competitions.plays', ['status' => 0])}}">همه </a>
                                </div>
                                @foreach(config('app.competitionStatuses') as $type)
                                    @if($type['status_id'] <6 )
                                        <div class="tab-title__item {{ $requestData->get('status')==$type['status_id']  ?  "active" : "" }}  "  >
                                            <a href="{{route('dashboard.competitions.plays', ['status' => $type['status_id']])}}">{{@$type['name']}} </a>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>


                        <div class="message-body__header-search">
                            <form action="">
                                <label>
                                    <input class="message-search__input font-weight-bold" value="<?php echo e($requestData->get('s') ?? ""); ?>" name="s" type="search" placeholder="جستجو">
                                </label>
                                <button class="message-search__button bg-transparent" type="submit"><span class="icon-search"></span></button>
                            </form>
                        </div>

                    </div>



                    <div class="history-game-body__table"></div>
                    <div class="history-game-body__pagination"></div>
                </div>
@endsection
@section('script')
    <script>
        let playsData = {'page': 1}
        $(document).ready(function(){
            const urlParams = new URLSearchParams(window.location.search);
            if(urlParams.has('s')){
                playsData.s = urlParams.get('s');
                $('input#search-tickets').val(urlParams.get('s'));
            }
            ajaxPlays();


            $(document).on('click','.cansel_route',function(e){
                e.preventDefault();
                let link = $(this).attr("href");


                let cancellationRole ="اگر تورنومنت شروع شده باشه همه مسابقات رو مبازه ۳- ۰  بازنده خواهید شد و هزینه ثبت نام برگشت داده نمیشود " +
                    "در صورتی که 48 ساعت قبل از شروع مسابقه درخواست انصراف بدهید هزینه ثبت نام برگشت داده میشود ";


                showDashConfirm({
                    title: 'آیا از انصراف بازی مطمئن هستید ، در صورت انصراف هزینه ورودی  ؟\n' + cancellationRole,
                    confirmText: 'تایید',
                    cancelText: 'لغو',
                    danger: true,
                }).then((confirmed) => {
                    if (confirmed) {
                        window.location.href = link;
                    }
                });





            });



        });





        $(document).on('click','.history-game-body__pagination li[data-page]',function(){
            //Paginate Play History
            $('.history-game-body').addClass('loading');
            playsData.page = $(this).data('page');
            ajaxPlays();
        });


        function ajaxPlays(){
            playsData.status = {{$requestData->get('status') ?? 0 }} ;
            playsData.s ="{{$requestData->get('s') ?? 0 }} " ;

            ajaxLoadingTab(`.history-game-body__table`);
            $.ajax({
                url: `{{route('dashboard.competitions.plays.ajax')}}`,
                type: "GET",
                data: playsData,
                success: function (response){
                    let html = '';
                    if (response.competitions.length > 0){
                        html += `<ul class="history-game-body__table-list">
                                    <li class="history-game-body__table-item d-none d-xl-flex">
                                        <h5 class="history-game__item-head-name-match col-lg-5" style="padding-left: 10px">نام مسابقه</h5>
                                        <h5 class="history-game__item-head-name-game col-lg">بازی</h5>
                                        <h5 class="history-game__item-head-type-game col-lg">نوع بازی</h5>
                                        <h5 class="history-game__item-head-publisher col-lg">گردآورنده</h5>
                                        <h5 class="history-game__item-head-date col-lg">تاریخ</h5>
                                        <h5 class="history-game__item-head-status col-lg">وضعیت </h5>
                                        <h5 class="history-game__item-head-rate col-lg">رتبه من</h5>
                                        <h5 class="history-game__item-head-status col-lg">عملیات</h5>
                                    </li>`;
                        let rowCounter = (response.currentPage * response.perPage) + 1 - response.perPage;
                        response.competitions.forEach(function(competition){
                            let color;
                            switch (competition.status.status_id) {
                                case 1:
                                    color = 'text-primary';
                                    break;
                                case 2:
                                    color = 'pink';
                                    break;
                                case 3:
                                    color = 'green';
                                    break;
                                case 4:
                                    color = 'text-secondary';
                                    break;
                                case 5:
                                    color = 'text-danger';
                                    break;
                                case 6:
                                    color = 'text-warning';
                                    break;
                            }
                            let can_cansel = '';
                            if(competition.game.cansel_route)
                             can_cansel =` <a class="cansel_route" href="${competition.game.cansel_route}">انصراف</a>`;

                            html += `<li class="history-game-body__table-item">
                                        <div class="history-game-body__table-main">
                                            <div class="table-item__top">
                                                <div data-value="نام مسابقه" class="table-item__top-name-match content-item col-xl-5">
                                                ${competition.status.status_id === 3?`<div class="table-item__top-active-match"><div class="table-item__top-active-match-layer1"><span></span></div></div>`:``}
                                                <h4><a href="${competition.url}">${competition.title}</a></h4></div>
                                                <h4 data-value="بازی" class="table-item__top-name-game content-item col-xl"><a href="${competition.game.url}">${competition.game.name}</a></h4>
                                                <h4 data-value="نوع بازی" class="table-item__top-type-game content-item col-xl">${competition.type}</h4>
                                                <h4 data-value="گردآورنده" class="table-item__top-publisher content-item col-xl"><a href="${competition.creator.url}">${competition.creator.displayName}</a></h4>
                                                <h4 data-value="تاریخ" class="table-item__top-date content-item col-xl">${competition.createdAt}</h4>
                                                <h4 data-value="وضعیت" class="table-item__top-status content-item ${color} col-xl">${competition.status.name}</h4>
                                                <div data-value="رتبه من" class="table-item__top-rate content-item col-xl justify-content-start">
                                                    <span class="table-item__top-rate-number">${competition.game.placement}</span>
                                                    <span class="table-item__top-rate-icon icon-chart"></span>
                                                </div>
                                                <div data-value="عملیات" class="table-item__top-rate col-xl content-item justify-content-start">
                                                    ${can_cansel}
                                                </div>

                                            </div>
                                            <div class="table-item__bottom">`;
                            if(competition.notification){
                                html += `<div class="table-item__message">
                                            <span class="table-item__message-icon icon-message21"></span>
                                            <div class="table-item__message-message">
                                                <span>${competition.notification.text}</span>
                                            </div>
                                        </div>
                                        <div class="table-item__date"><span>${competition.notification.time}</span></div>`;
                            }
                            html += `</div>
                                    </div>
                                    </li>`;
                            rowCounter++;
                        });
                        html += `</ul>`;
                        generatePagination('.history-game-body__pagination',response.currentPage,response.perPage,response.countAll);
                        $(`.history-game-body__table`).html(html);
                    }else {
                        $(`.history-game-body__table`).html($('.empty-container').html());
                        $(`.history-game-body__pagination`).html('');
                    }
                    $('.history-game-body').removeClass('loading');
                },
                error: function (xhr){
                    showError(xhr.status);
                    $('.history-game-body').removeClass('loading');
                }
            });
        }
    </script>
@endsection
