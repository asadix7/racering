@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','محرومیت ها')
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
    <div class="favorite-matches-body">

        <div class="message-body__header">
            <div class="message-body__header-title">محرومیت ها </div>
            <div class="message-body__header-tabs" style=" flex-grow: 1;  margin-right: 49px;">
                <div class="tab-title" style=" align-items: center;  cursor: pointer;  display: flex; justify-content: flex-start;">
                    <div class="tab-title__item {{ $requestData->get('type')==0  ?  "active" : "" }}  "  >
                        <a href="{{route('dashboard.banUsers', ['type' => 0])}}">محروم کردید  </a>
                    </div>
                    <div class="tab-title__item {{ $requestData->get('type')==1  ?  "active" : "" }}"   >
                        <a href="{{route('dashboard.banUsers', ['type' => 1])}}">محروم شدید توسط  </a>
                    </div>
                </div>
            </div>
            <div class="message-body__header-search">

                <form action="">
                    <input type="hidden" value="{{ $requestData->get('type') ?? 0 }}" name="type">
                    <label>
                        <input class="message-search__input font-weight-bold" value="{{$requestData->get('s') ?? "" }}" name="s" type="search" placeholder="جستجو">
                    </label>
                    <button class="message-search__button bg-transparent" type="submit"><span class="icon-search"></span></button>
                </form>

            </div>

        </div>


        <div class="favorite-matches-body__main following-users-body__main"></div>
        <div class="favorite-matches-body__pagination"></div>
    </div>
@endsection
@section('script')
    <script>
        let followingData = {'page': 1}
        $(document).ready(function(){
            ajaxFollowings();
        });

        $(document).on('click','.favorite-matches-body__pagination li[data-page]',function(){
            //Paginate Followings
            $('.favorite-matches-body').addClass('loading');
            followingData.page = $(this).data('page');
            ajaxFollowings();
        }).on('click','.unfollowEvent, .toggleFollowEvent',function (){
            $('.favorite-matches-body').addClass('loading');
            ajaxFollowings();
        });

        function ajaxFollowings(){

            followingData.type = {{$requestData->get('type',0 ) }}
            followingData.s = "{{$requestData->get('s',"") }}"


            ajaxLoadingTab(`.favorite-matches-body__main`);
            $.ajax({
                url: `{{route('dashboard.banUsers.ajax')}}`,
                type: "GET",
                data: followingData,
                success: function (response){
                    let html = '';
                    if (response.users.length > 0){
                        response.users.forEach(function(user){

                            removeBtn = user.removeLink ? `<a href="${user.removeLink}">لغو محرومیت</a>` : "" ;

                            html += `<div class="rankings-game-item">
                                        <span class="rankings-game-item__like toggleFollowEvent active" data-type="${response.type}" data-id="${user.id}"><i class="icon-heart1"></i></span>
                                        <div class="rankings-game-item__pic">
                                            <a href="${user.url}"><img src="${user.avatar}" alt="${user.displayName}" onerror="this.src='/assets/img/default.jpg'"></a>
                                        </div>
                                        <div class="rankings-game-item__title">
                                            <a href="${user.url}">${user.displayName}</a>
                                            <a href="${user.url}">${user.username}@</a>
                                        </div>
                                        <div class="rankings-game-item__more">
                                            <label style="color: #545b62;" class="font-weight-bold"> تورنومنت  : ${user.competition}<p>
                                            <label>   زمان : ${user.date}<p>
                                        </div>
                                        <p> دلیل  : ${user.reason}<p>

                                        <div class="rankings-game-item__more">
                                            ${removeBtn}
                                            <a href="${user.url}">مشاهده پروفایل</a>
                                        </div>
                                </div>`;
                        });
                        generatePagination('.favorite-matches-body__pagination',response.currentPage,response.perPage,response.countAll);
                        $(`.favorite-matches-body__main`).html(html);
                        $(`.favorite-header__left`).html(`<span>حذف همه</span><span class="icon icon-trash"></span>`);
                    }else {
                        if(followingData.page > 1){
                            followingData.page = 1;
                            ajaxFollowings();
                        }else {
                            $(`.favorite-matches-body__main`).html($('.empty-container').html());
                            $(`.favorite-header__left`).html('');
                            $(`.favorite-matches-body__pagination`).html('');
                        }
                    }
                    $('.favorite-matches-body').removeClass('loading');
                },
                error: function (xhr){
                    showError(xhr.status);
                    $('.favorite-matches-body').removeClass('loading');
                }
            });
        }
    </script>
@endsection
