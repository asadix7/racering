@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','مسابقات دنبال شده')
@section('content')
    <style>
        .tab-title__item {
            margin-left: 29px;
        }

        .tab-title .active {
            /*border-bottom: 2px solid #dd293f;*/
            color: #dd293f;
        }

        .message-body__header {
            flex-wrap:wrap;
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
            <div class="message-body__header-title">مسابقات مورد علاقه</div>
            <div class="message-body__header-tabs" style=" flex-grow: 1;  margin-right: 49px;">
                <div class="tab-title"
                     style=" align-items: center;  cursor: pointer;  display: flex; justify-content: flex-start;">
                    <div class="tab-title__item {{ $requestData->get('status')==0  ?  "active" : "" }}  ">
                        <a href="{{route('dashboard.competitions.followings', ['status' => 0])}}">همه </a>
                    </div>
                    @foreach(config('app.competitionStatuses') as $type)
                        @if($type['status_id'] <6 )
                            <div class="tab-title__item {{ $requestData->get('status')==$type['status_id']  ?  "active" : "" }}  ">
                                <a href="{{route('dashboard.competitions.followings', ['status' => $type['status_id']])}}">{{@$type['name']}} </a>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
            <div class="message-body__header-search">
                <form action="">
                    <label>
                        <input class="message-search__input" value="{{$requestData->get('s') ?? "" }}" name="s"
                               type="search" placeholder="جستجو">
                    </label>
                    <button class="message-search__button bg-transparent" type="submit"><span class="icon-search"></span></button>
                </form>
            </div>
        </div>

        <div class="favorite-matches-body__header">
            <div class="favorite-header__right">
                <span>مسابقات مورد علاقه</span>
            </div>
            <div class="favorite-header__left unfollowEvent"
                 data-type="{{morphName(\App\Models\Competition\Competition::class)}}"></div>
        </div>
        <div class="favorite-matches-body__main"></div>
        <div class="favorite-matches-body__pagination"></div>
    </div>
@endsection
@section('script')
    <script>
        let followingData = {'page': 1}
        $(document).ready(function () {
            ajaxFollowings();
        });

        $(document).on('click', '.favorite-matches-body__pagination li[data-page]', function () {
            //Paginate Followings
            $('.favorite-matches-body').addClass('loading');
            followingData.page = $(this).data('page');
            ajaxFollowings();
        }).on('click', '.unfollowEvent', function () {
            $('.favorite-matches-body').addClass('loading');
            ajaxFollowings();
        });

        function ajaxFollowings() {
            followingData.status = {{$requestData->get('status') ?? 0 }};
            followingData.s = "{{$requestData->get('s') ?? 0 }} ";

            ajaxLoadingTab(`.favorite-matches-body__main`);
            $.ajax({
                url: `{{route('dashboard.competitions.followings.ajax')}}`,
                type: "GET",
                data: followingData,
                success: function (response) {
                    let html = '';
                    if (response.competitions.length > 0) {
                        response.competitions.forEach(function (competition) {
                            html += `<div class="favorite-matches__item">
                                        <a href="${competition.url}"><img src="${competition.thumbnail}" alt="${competition.title}" class="favorite-matches__item-img"></a>
                                        <div class="favorite-matches__item-publisher">
                                            <a href="${competition.creator.url}">
                                                <img src="${competition.creator.avatar}" alt="${competition.creator.displayName}" class="publisher__match-icon">
                                            </a>
                                            <div class="publisher__match-info">
                                                <a href="${competition.url}" class="publisher__match-name">${competition.title}</a>
                                                <a href="${competition.creator.url}" class="publisher__match-id">${competition.creator.displayName}</a>
                                            </div>
                                        </div>
                                        <div class="favorite-matches__item-info">
                                            <ul class="info__list">
                                                <li class="info__list-item">
                                                    <span class="info__list-item-right">بازی</span>
                                                    <a href="${competition.game.url}" class="info__list-item-left">${competition.game.name}</a>
                                                </li>
                                                <li class="info__list-item">
                                                    <span class="info__list-item-right">تاریخ شروع</span>
                                                    <span class="info__list-item-left">${competition.startAt}</span>
                                                </li>
                                                <li class="info__list-item">
                                                    <span class="info__list-item-right">
                                                        ظرفیت کلی : <b>${competition.capacity}</b> نفر
                                                    </span>
                                                        <span class="info__list-item-left">
                                                        ${competition.remainingCapacity !== 0 ? competition.remainingCapacity < competition.capacity ? `باقی مانده : <b>${competition.remainingCapacity}</b> نفر` : `ظرفیت تکمیل` : `ظرفیت خالی`}
                                                    </span>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="favorite-matches__item-footer">
                                            <hr>
                                            <div class="favorite-matches__item-footer-links">
                                                <a data-type="${response.type}" data-id="${competition.id}" class="trash-link unfollowEvent"><span class="icon-trash"></span></a>
                                                <a href="${competition.url}" class="more-link"><span>مشاهده توضیحات</span></a>
                                            </div>
                                        </div>
                                    </div>`;
                        });
                        generatePagination('.favorite-matches-body__pagination', response.currentPage, response.perPage, response.countAll);
                        $(`.favorite-matches-body__main`).html(html);
                        $(`.favorite-header__left`).html(`<span>حذف همه</span><span class="icon icon-trash"></span>`);
                    } else {
                        if (followingData.page > 1) {
                            followingData.page = 1;
                            ajaxFollowings();
                        } else {
                            $(`.favorite-matches-body__main`).html($('.empty-container').html());
                            $(`.favorite-header__left`).html('');
                            $(`.favorite-matches-body__pagination`).html('');
                        }
                    }
                    $('.favorite-matches-body').removeClass('loading');
                },
                error: function (xhr) {
                    showError(xhr.status);
                    $('.favorite-matches-body').removeClass('loading');
                }
            });
        }
    </script>
@endsection
