@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','پست های ذخیره شده')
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


    </style>

    <div class="favorite-matches-body">

                <div class="message-body__header row">
                    <div class="message-body__header-title mb-3 mb-lg-0">پست های ذخیره شده</div>
                    <div class="message-body__header-tabs col-lg-6 mb-3 mb-lg-0 mr-0 mr-lg-4" style=" flex-grow: 1;  margin-right: 49px;">
                        <div class="tab-title" style=" align-items: center;  cursor: pointer;  display: flex; justify-content: flex-start;">
                            <div class="tab-title__item {{ $requestData->get('type')==0  ?  "active" : "" }}  "  >
                                <a href="{{route('dashboard.blogs.followings', ['type' => 0])}}">پست های خودم  </a>
                            </div>
                            <div class="tab-title__item {{ $requestData->get('type')==1  ?  "active" : "" }}"   >
                                <a href="{{route('dashboard.blogs.followings', ['type' => 1])}}">پست های دنبال شوندگان </a>
                            </div>
                        </div>
                    </div>
                    <div class="message-body__header-search col-24 col-lg-6">
                        <form action="">
                            <input type="hidden" value="{{ $requestData->get('type') ?? 0 }}" name="type">
                            <label>
                                <input class="message-search__input font-weight-bold" value="{{$requestData->get('s') ?? "" }}" name="s" type="search" placeholder="جستجو">
                            </label>
                            <button class="message-search__button bg-transparent"  type="submit"><span class="icon-search"></span></button>
                        </form>
                    </div>

                </div>

                    <div class="favorite-matches-body__main"></div>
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
        }).on('click','.unfollowEvent',function (){
            $('.favorite-matches-body').addClass('loading');
            ajaxFollowings();
        });

        function ajaxFollowings(){

            followingData.type = {{$requestData->get('type') ?? 0 }} ;
            followingData.s = "{{$requestData->get('s') ?? 0 }}" ;


            ajaxLoadingTab(`.favorite-matches-body__main`);
            $.ajax({
                url: `{{route('dashboard.blogs.followings.ajax')}}`,
                type: "GET",
                data: followingData,
                success: function (response){
                    let html = '';
                    if (response.blogs.length > 0){
                        response.blogs.forEach(function(blog){
                            html += `<div class="favorite-matches__item">
                                        <a href="${blog.url}"><img src="${blog.thumbnail}" alt="${blog.title}" class="favorite-matches__item-img"></a>
                                        <div class="favorite-matches__item-publisher">
                                            <a href="${blog.creator.url}">
                                                <img src="${blog.creator.avatar}" alt="${blog.creator.displayName}" class="publisher__match-icon">
                                            </a>
                                            <div class="publisher__match-info">
                                                <a href="${blog.url}" class="publisher__match-name">${blog.title}</a>
                                                <a href="${blog.creator.url}" class="publisher__match-id">${blog.creator.displayName}</a>
                                            </div>
                                        </div>
                                        <div class="favorite-matches__item-info">
                                            <ul class="info__list">

                                                <li class="info__list-item">
                                                    <span class="info__list-item-right">تاریخ ایجاد</span>
                                                    <span class="info__list-item-left">${blog.created_at}</span>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="favorite-matches__item-footer">
                                            <hr>
                                            <div class="favorite-matches__item-footer-links">
                                                <a data-type="${response.type}" data-id="${blog.id}" class="trash-link unfollowEvent"><span class="icon-trash"></span></a>
                                                <a href="${blog.url}" class="more-link"><span>مشاهده توضیحات</span></a>
                                            </div>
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
