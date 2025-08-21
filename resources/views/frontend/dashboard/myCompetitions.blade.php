@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','مسابقات ایجاد شده')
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
        @media (max-width: 768px) {
            .tab-title__item{
                margin-left: 29px;
                background: #ebeef1;
                border-radius: 10px;
            }
            .tab-title .active{
                background: #dd293f;
                color: white;
            }
            .matches-body__header form{
                margin-top: 1rem;
            }

        }
    </style>

    <div class="matches-body">
        <div class="matches-body__header d-block d-md-flex">
            <h4 class="header__text">مسابقات ایجاد شده</h4>

            <div class="message-body__header-tabs" style=" flex-grow: 1;  margin-right: 49px;">
                <div class="tab-title" style=" gap: 10px;align-items: center;  cursor: pointer;  display: flex; justify-content: flex-start;">
                    <div class="tab-title__item font-weight-bold {{ $requestData->get('status')==0  ?  "active" : "" }}  "  >
                        <a href="{{route('dashboard.competitions', ['status' => 0])}}">همه </a>
                    </div>
                    @foreach(config('app.competitionStatuses') as $type)
                        @if($type['status_id']  )
                            <div class="tab-title__item font-weight-bold {{ $requestData->get('status')==$type['status_id']  ?  "active" : "" }}  "  >
                                <a href="{{route('dashboard.competitions', ['status' => $type['status_id']])}}">{{@$type['name']}} </a>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>


            <form action="">
                <label>
                    <input class="message-search__input font-weight-bold" value="{{$requestData->get('s') ?? "" }}" name="s" type="search" placeholder="جستجو">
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
        let competitionsData = {'page': 1}
        $(document).ready(function(){
            const urlParams = new URLSearchParams(window.location.search);
            if(urlParams.has('s')){
                competitionsData.s = urlParams.get('s');
                $('.matches-body__header input.header__input').val(urlParams.get('s'));
            }
            ajaxCompetitions();
        });

        $(document).on('click','.matches-body__pagination li[data-page]',function(){
            //Paginate Tickets
            $('.matches-body').addClass('loading');
            competitionsData.page = $(this).data('page');
            ajaxCompetitions();
        });

        function ajaxCompetitions(){
            ajaxLoadingTab('.matches-body__table');
            competitionsData.status = {{$requestData->get('status') ?? 0 }} ;


            $.ajax({
                url: `{{route('dashboard.competitions.ajax')}}`,
                type: "GET",
                data: competitionsData,
                success: function (response){
                    let html = '';
                    if (response.competitions.length > 0){
                        html += `<ul class="matches-body__table-list">
                                    <li class="matches-body__table-item">
                                        <h5 class="matches__item-head-name-match">نام مسابقه</h5>
                                        <h5 class="matches__item-head-name-game">بازی</h5>
                                        <h5 class="matches__item-head-type-game">نوع بازی</h5>
                                        <h5 class="matches__item-head-participant ">شرکت کننده</h5>
                                        <h5 class="matches__item-head-date">تاریخ</h5>
                                        <h5 class="matches__item-head-date">جایزه </h5>
                                        <h5 class="matches__item-head-status">وضعیت</h5>
                                        <h5 class="matches__item-head-progress">پیشرفت</h5>
                                        <h5 class="matches__item-head-action">عملیات</h5>
                                    </li>`;
                        let rowCounter = (response.currentPage * response.perPage) + 1 - response.perPage;
                        response.competitions.forEach(function(competition){
                            let color;
                            switch (competition.status.status_id) {
                                case 1:
                                    color = 'text-primary';
                                    break;
                                case 2:
                                    color = 'pink'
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
                            let processBarValue = competition.status.name == "تمام شده" ? ~"100%" : "40%";

                            html += `<li class="matches-body__table-item">
                                        <div class="table-item__top">
                                            <a data-value="نام مسابقه" href="${competition.url}" class="table-item__top-name-match">${competition.title}</a>
                                            <a data-value="بازی" href="${competition.game.url}" class="table-item__top-name-game">${competition.game.name}</a>
                                            <h4 data-value="نوع بازی" class="table-item__top-type-game">${competition.type}</h4>
                                            <div data-value="شرکت کننده" class="table-item__top-participant">
                                                <span class="participant__capacity">${competition.filled}</span>
                                                <span class="participant__separator"> / </span>
                                                <span class="participant__all">${competition.capacity}</span>
                                            </div>
                                            <h4 data-value="تاریخ" class="table-item__top-date">${competition.createdAt}</h4>
                                            <h4 data-value="جایزه" class="table-item__top-date">${competition.allPrizes}</h4>
                                            <h4 data-value="وضعیت" class="table-item__top-status ${color}">${competition.status.name}</h4>
                                            <div  data-value="پیشرفت" class="table-item__top-progress">
                                                <div class="progress__container"><div style="width: ${processBarValue}" class="progress__container-value"></div></div>
                                            </div>
                                            <div data-value="عملیات" class="table-item__top-action">
                                                <a href="${competition.editUrl}" >
                                                    <span class="table-item__top-action-text ml-0 bg-success" style="padding: 5px;border-radius: 5px;padding: ;color: white;">مدیریت
                                                    <span class="table-item__top-action-icon icon-pen-border-square" style="color:white"></span>

</span>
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
    </script>
@endsection
