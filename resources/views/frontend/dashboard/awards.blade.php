@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','جوایز من')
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
    <div class="awards-body">

        <div class="message-body__header">
            <div class="message-body__header-title">سوابق جوایز من</div>
            <div class="message-body__header-tabs" style=" flex-grow: 1;  margin-right: 49px;">
                <div class="tab-title" style=" align-items: center;  cursor: pointer;  display: flex; justify-content: flex-start;">
                    <div class="tab-title__item {{ $requestData->get('rank')==0  ?  "active" : "" }}  "  >
                        <a href="{{route('dashboard.awards', ['rank' => 0])}}">همه </a>
                    </div>
                    <div class="tab-title__item {{ $requestData->get('rank')==1  ?  "active" : "" }}"   >
                        <a href="{{route('dashboard.awards', ['rank' => 1])}}">رتبه اول </a>
                    </div>
                    <div class="tab-title__item {{ $requestData->get('rank')==2  ?  "active" : "" }}"  >
                        <a href="{{route('dashboard.awards', ['rank' => 2])}}">رتبه دوم </a>
                    </div>
                    <div class="tab-title__item {{ $requestData->get('rank')==3  ?  "active" : "" }}"  >
                        <a href="{{route('dashboard.awards', ['rank' => 3])}}">رتبه سوم</a>
                    </div>
                </div>
            </div>
            <div class="message-body__header-search">
                <form action="">
                    <label>
                        <input class="message-search__input font-weight-bold" value="{{$requestData->get('s') ?? "" }}" name="s" type="search" placeholder="جستجو">
                    </label>
                    <button class="message-search__button bg-transparent" type="submit"><span class="icon-search"></span></button>
                </form>
            </div>
        </div>

        <div class="awards-body__main"></div>
        <div class="awards-body__pagination"></div>
    </div>
@endsection
@section('script')
    <script>
        let awardsData = {'page': 1}

        $(document).ready(function(){
            ajaxAwards();
        });

        $(document).on('click','.awards-body__pagination li[data-page]',function(){
            //Paginate Play History
            $('.awards-body').addClass('loading');
            awardsData.page = $(this).data('page');
            ajaxAwards();
        });

        function ajaxAwards(){
            awardsData.type = {{$requestData->get('rank') ?? 0 }} ;
            awardsData.s = "{{$requestData->get('s') ?? 0 }}" ;

            ajaxLoadingTab(`.awards-body__main`);
            $.ajax({
                url: `{{route('dashboard.awards.ajax')}}`,
                type: "GET",
                data: awardsData,
                success: function (response){
                    var result = $.parseJSON(response);
                    result.awards = Object.values(result.awards);
                    if (result.awards.length > 0){
                        console.log(result.awards.length);
                        let html = '<ul class="awards-body__main-list">';
                        result.awards.forEach(function(award){
                            html += `<li class="awards-body__main-item">
                                        <div class="awards-item__main">
                                            <div class="awards-item__main-me">
                                                <div class="awards-item__main-profile">
                                                    <div class="profile__id">
                                                        <a href="${award.host.url}" class="profile__id-name">${award.host.hasTick?'<span class="icon-blue-tick"></span>':''} ${award.host.displayName}</a>
                                                        <a href="${award.host.url}" class="profile__id-id">${award.host.username}@</a>
                                                    </div>
                                                    <a href="${award.host.url}" class="profile__img">
                                                        <img src="${award.host.avatar}" alt="${award.host.displayName}">
                                                        <span class="profile__img-rate icon-rank-back2 rate-${award.host.placement}">
                                                                <span class="rate__icon icon-rank-front">
                                                                    <span class="rate__number">${award.host.placement}</span>
                                                           </span>
                                                        </span>
                                                    </a>
                                                </div>
                                                <span class="awards-item__main-score">${award.host.competitionRank}</span>
                                            </div>
                                            <div class="awards-item__main-match">
                                                <a href="${award.competition.creator.url}">
                                                    <img src="${award.competition.creator.avatar}" alt="${award.competition.creator.displayName}">
                                                </a>
                                                <div class="match__info">
                                                    <a href="${award.competition.url}" class="match__info-title">${award.competition.title}</a>
                                                    <a href="${award.competition.creator.url}" class="match__info-publisher">${award.competition.creator.displayName}</a>
                                                </div>
                                            </div>
                                            <div class="awards-item__main-rival">
                                                <div class="awards-item__main-profile">
                                                    <a href="${award.guest.url}" class="profile__img">
                                                        <img src="${award.guest.avatar}" alt="${award.guest.displayName}">
                                                        <span class="profile__img-rate rate-left icon-rank-back rate-${award.guest.placement}">
                                                           <span class="rate__icon icon-rank-front">
                                                               <span class="rate__number">${award.guest.placement}</span>
                                                           </span>
                                                        </span>
                                                    </a>
                                                    <div class="profile__id">
                                                        <a href="${award.guest.url}" class="profile__id-name">${award.guest.hasTick?'<span class="icon-blue-tick"></span>':''} ${award.guest.displayName}</a>
                                                            <a href="${award.guest.url}" class="profile__id-id">${award.guest.username}@</a>
                                                    </div>
                                                </div>
                                                <span class="awards-item__main-score rate-score-left">${award.guest.competitionRank}</span>
                                            </div>
                                        </div>
                                        <div class="awards-item__footer">
                                            <a href="${award.competition.url}" class="awards-item__footer-right">
                                                <span class="footer-right__icon icon-target"></span>
                                                <span class="footer-right__text">مشاهده براکت بازی</span>
                                            </a>
                                            <div class="awards-item__footer-left">
                                                <div class="footer-left__info">
                                                    <ul class="footer-left__info-list">
                                                        <li class="footer-left__info-list-item">
                                                            <span class="list-item__text">${award.competition.game}</span>
                                                            <span class="list-item__icon icon-target"></span>
                                                        </li>
                                                        <li class="footer-left__info-list-item">
                                                            <span class="list-item__text">${award.competition.type.name}</span>
                                                            <span class="list-item__icon icon-fork2"></span>
                                                        </li>
                                                        <li class="footer-left__info-list-item">
                                                            <span class="list-item__text">${award.startAt}</span>
                                                            <span class="list-item__icon icon-clock"></span>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </li>`;
                        });
                        html += '</ul>';
                        generatePagination('.awards-body__pagination',response.currentPage,response.perPage,response.countAll);
                        $(`.awards-body__main`).html(html);
                    }else {
                        $(`.awards-body__main`).html($('.empty-container').html());
                        $(`.awards-body__pagination`).html('');
                    }
                    $('.awards-body').removeClass('loading');
                },
                error: function (xhr){
                    showError(xhr.status);
                    $('.awards-body').removeClass('loading');
                }
            });
        }
    </script>
@endsection
