@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.layouts.master')
@section('title',"برترین بازیکنان")
@section('content')
    <style>
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 20px;
            list-style: none;
            padding: 0;
        }

        .pagination .page-item {
            margin: 0 5px;
        }

        .pagination .page-link {
            display: block;
            padding: 8px 12px;
            color: #fff;
            background-color: #d94b60;
            border-radius: 5px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .pagination .page-link:hover {
            background-color: #d71541;
            color: #fff;
        }

        .pagination .page-item.active .page-link {
            background-color: #ff2424;
            color: #fff;
            border: none;
        }

        .pagination .page-item.disabled .page-link {
            background-color: #d6d6d6;
            color: #aaa;
            pointer-events: none;
            cursor: not-allowed;
        }
    </style>
    <div class="cat-tournament">
        <div class="cat-tournament__head">
            <div class="container">
                <div class="cat-tournament__header">
                    <div class="cat-tournament__header-top">
                        <div class="cat-tournament__header-right">
                            <!--		breadcrumb-->
                            <div class="breadcrumb breadcrumb_cat-tournament">
                                <i class="icon-home2"></i>
                                <ul>
                                    <li>
                                        <a href="{{route('home')}}" title="{{config('app.name')}}">{{config('app.name')}}</a>
                                    </li>
                                    <li class="breadcrumb__last">
                                        برترین بازیکنان
                                    </li>
                                </ul>
                            </div>
                            <!--		end-breadcrumb-->
                            <h2>برترین بازیکنان بر اساس رنکینگ</h2>
                        </div>
                        <div class="cat-tournament__header-left">
                            <span>
                                <ins>{{$countAll}}</ins>
                                بازیکن یافت شد
                            </span>
                        </div>
                    </div>
                    <div class="cat-tournament__header-bottom ">
                        <form id="rankingFilter" style="width: 100%">
                            <div style="display: flex;justify-content: space-between;align-items: flex-start">
                                <input type="hidden" value="{{ $page  }}" name="page" >
                                <div class="cat-tournament__header-bottom-right">
                                    <div class="select select--select-cat-tournament">
                                        <select name="game_id">
                                            <option value="">بازی</option>
                                            <option value="0" selected>همه بازی ها</option>

                                        @foreach($games as $game)
                                                <option
                                                        {{ $requestData->get('game_id')== $game->id ? ' selected' : ''}}

                                                        value="{{$game->id}}">{{$game->name()}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="select select--select-cat-tournament">
                                        <select name="province_id">
                                            <option value="0" selected> همه استان ها </option>
                                            @foreach($provinces as $province)
                                                <option
                                                        {{ $requestData->get('province_id')== $province->id ? ' selected' : ''}}

                                                        value="{{$province->id}}">{{$province->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="select select--select-cat-tournament">
                                        <select name="city_id">
                                            <option value="0" selected>همه شهرها </option>
                                            @foreach($cities as $city)
                                                <option value="{{$city->id}}" {{old('city_id',$requestData->get('city_id') ) == $city->id ? 'selected':''}}>{{$city->name}}</option>
                                            @endforeach

                                        </select>
                                    </div>
                                    <div class="select select--select-cat-tournament">
                                        <select name="gender">
                                            <option  value="0">همه</option>
                                            <option
                                                    {{ $requestData->get('gender')== 1? ' selected' : ''}}
                                                    value="1">مرد</option>
                                            <option
                                                    {{ $requestData->get('gender')== 2? ' selected' : ''}}
                                                    value="2">زن</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="cat-tournament__header-bottom-left">
                                    <div class="cat-tournament__header-bottom-search ranking-search">
                                        <input id="search" name="s"
                                             value=" {{ $requestData->get('s',"")}}"
                                               type="text" placeholder="جستجو">
                                        <button type="button"><i class="icon-search"></i></button>
                                    </div>
                                </div>
                            </div>

                        </form>

                    </div>
                </div>
            </div>
        </div>


        <div class="cat-tournament__content">

            <div class="container">

                <table class="ranking-tables">
                    <tr>
                        <th>#</th>
                        <th><span>نام بازیکن</span></th>
                        @if($selectedGameData)
                            <th> امتیاز بازی {{ $selectedGameData->name }}</th>
                            <th> برد {{ $selectedGameData->name }}</th>
                        @endif
                        <th>بازی</th>
                        <th>برد</th>
                        <th>باخت</th>
                        <th>امتیاز</th>
                        <th>رتبه</th>

                    </tr>
                    @foreach($players  as $player)
                            <?php

                                /** @var \App\Models\User $player  */

                                $rowCounter = $pageCounter + $loop->iteration;
                                $matchesStatus     =  $player->getMatchStats();


                                if($requestData->get("game_id") > 0 ){
                                    $matchStatsByGame     =  $player->getMatchStatsByGame((int) $requestData->get("game_id") );
                                }
                            //

                                $countOfGame     =  $matchesStatus["total_matches"]    ?? 0;
                                $countOfWins    =  $matchesStatus["wins"]    ?? 0;
                                $countOfLosses    =  $matchesStatus["losses"]    ?? 0;


                            ?>

                        <tr  class="the-first-winners-tbl">
                            <td class="rank-number-tbl">{{ $rowCounter }}</td>
                            <td class="player-name-tbl">
                                    <span>
{{--                                        @if($player->blueTick())--}}
                                            <i class="icon-blue-tick {{$player->blueTick() ? 'visible' : 'invisible'}}"></i>
                                        {{--@endif--}}
                                        <a href="{{$player->url()}}" title="{{$player->displayName()}}">
                                            <img src="{{$player->avatar()}}" alt="{{$player->displayName()}}" class="pic-player-tbl" onerror="this.src='/assets/img/default.jpg'">
                                        </a>
                                          <a href="{{$player->url()}}" title="{{$player->displayName()}}">
                                            {{$player->displayName()}}
                                          </a>
                                    </span>
                            </td>
                            @if($selectedGameData)
                                <td class="num-of-draws-tbl">{{($player->game_rank )}}</td>
                                <td class="num-of-draws-tbl">{{($matchStatsByGame["wins"] )}}</td>

                            @endif

                            <td class="num-of-wins-tbl">{{$countOfGame}}</td>
                            <td class="num-of-wins-tbl">{{ $countOfWins  }}</td>
                            <td class="num-oflosses-tbl">{{ $countOfLosses  }}</td>
                            <td class="earn-points-tbl">{{$player->rank}}</td>
                            <td class="num-of-draws-tbl">{{($player->placement())}}</td>


                        </tr>
                    @endforeach
                </table>

                <div class="pagination-wrapper">
                    {{ $players->links() }}
                </div>

            </div>


        @if(false)

                <div class="container">
                    <div class="rankings-games">
                        @foreach($players as $player)
                            <div class="rankings-game-item">
                                <span class="rankings-game-item__like toggleFollowEvent {{has_like($player,'active')}}" data-type="{{$player->getMorphClass()}}" data-id="{{$player->id}}"><i class="icon-heart1"></i></span>
                                <div class="rankings-game-item__pic">
                                    <a href="{{$player->url()}}"><img src="{{$player->avatar('xs')}}" alt="{{$player->displayName(false)}}" onerror="this.src='/assets/img/default.jpg'"></a>
                                </div>
                                <div class="rankings-game-item__title">
                                    <a href="{{$player->url()}}">{{$player->displayName(true)}}</a>
                                    <a href="{{$player->url()}}">{{$player->username()}}</a>
                                </div>
                                <p>{{$player->status()}}<p>
                                @if(count($skills = $player->gameSkills(6)))
                                    <div class="rankings-game-item__professional">
                                        <span>حرفه ایی در </span>
                                        <div class="swiper rankings-game-item-professional-cat">
                                            <div class="swiper-wrapper">
                                                @foreach($skills as $skill)
                                                    <div class="swiper-slide"><a href="{{$skill->url()}}">{{$skill->name('en')}}</a></div>
                                                @endforeach
                                            </div>
                                            <div class="swiper-next-games"><i class="icon-arrow-side"></i></div>
                                            <div class="swiper-prev-games"></div>
                                        </div>
                                        <!-- If we need pagination -->
                                        <div class="swiper-pagination"></div>
                                        <!-- If we need navigation buttons -->
                                    </div>
                                @endif
                                <div class="rankings-game-item__more">
                                    <span>{{($player->placement())}}</span>
                                    <a href="{{$player->url()}}">مشاهده پروفایل</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="loding-cat-tournament">
                    <div class="circle circle-1"></div>
                    <div class="circle circle-2"></div>
                    <div class="circle circle-3"></div>
                </div>
                @if($hasMore)
                    <span onclick="showMore();" class="cat-tournament__content-see-more">مشاهده بیشتر</span>
                @endif

            @endif
        </div>
    </div>
@endsection
@section('script')
    <script>
        /* input search  */
        $('.ranking-search button').on('click', function (e) {
            $(this).addClass('serach-cat-tournament');
            $('.ranking-search input').css({"visibility": "visible", "opacity": "1"});
            $('.cat-tournament__header-bottom-right .select').css({"filter": "blur(1px)"});
            $('.cat-tournament__header-bottom-right ul li').css("pointer-events", "none");
            e.stopPropagation();
        });
        $('.ranking-search input').on('click', function (e) {
            e.stopPropagation();
        });
        $('body').on('click', function (e) {
            $('.ranking-search input').css({"visibility": "hidden", "opacity": "0"});
            $('.cat-tournament__header-bottom-right .select').css({"filter": "blur(0)", "transform": "scale(1)"});
            $('.cat-tournament__header-bottom-right ul li').css("pointer-events", "auto");
            $('.ranking-search button').removeClass('serach-cat-tournament');
        });
        const csrfToken = $('meta[name="csrf-token"]').attr('content');

        let filters = {
            page: 1,
            _token: csrfToken
        };

        $('select[name=game_id]').on('change',function(){
            if($(this).val() >= 0){
                filters['game_id'] = $(this).val();
            }else {
                delete filters['game_id'];
            }
            doFilterAction();
        });

        let provinceElement = $('select[name=province_id]');
        let cityElement = $('select[name=city_id]');

        provinceElement.on('change',function(){
            if($(this).val() >= 0){
                filters['province_id'] = $(this).val();
            }else {
                delete filters['province_id'];
            }
            doFilterAction();
            getCities();
        });

        cityElement.on('change',function(){
            if($(this).val() >= 0){
                filters['city_id'] = $(this).val();
            }else {
                delete filters['city_id'];
            }
            // doFilterAction();
        });

        function getCities(){
            $.ajax({
                url: `{{route('api.cities')}}`,
                type: "GET",
                data: {
                    'province_id': provinceElement.val()
                },
                success: function(response){
                    cityElement[0].selectize.clearOptions();
                    cityElement[0].selectize.addOption({value:"-1",text:"شهر"});
                    if(response.ok) {
                        response.cities.forEach(function(city){
                            cityElement[0].selectize.addOption({value:city.id,text:city.name});
                        });
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                }
            });
        }

        $('select[name=gender]').on('change',function(){
            if($(this).val() >= 0){
                filters['gender'] = $(this).val();
            }else {
                delete filters['gender'];
            }
            doFilterAction();
        });

        let typingTimer;
        let doneTypingInterval = 500;
        $('input#search').on('keyup', function(){
            $('.loding-cat-tournament').css({'opacity':'1'});
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function(){
                filters['s'] = $('input#search').val();
                // doFilterAction();
            }, doneTypingInterval);
        }).on('keydown', function (){
            clearTimeout(typingTimer);
        });

        function doFilterAction(){
            $("#rankingFilter").submit();

            $('.loding-cat-tournament').css({'opacity':'1'});
            filters['page'] = 1;
            return false
            $.ajax({
                url: `{{route('rankings.ajax')}}`,
                type: "POST",
                data: filters,
                beforeSend: function () {
                    showLoader();
                },
                success: function(response){
                    addPosts(response,true);
                    $('.loding-cat-tournament').css({'opacity':'0'});
                },
                error: function(){
                    Toast.fire({
                        'title': 'مشکلی در دریافت اطلاعات پیش آمد',
                        'icon': 'error'
                    });
                    $('.loding-cat-tournament').css({'opacity':'0'});
                },
                complete: function (){
                    closeLoader();
                }
            });
        }

        function showMore(){
            $('.loding-cat-tournament').css({'opacity':'1'});
            filters.page += 1;
            $.ajax({
                url: `{{route('rankings.ajax',request()->except('page'))}}`,
                type: "POST",
                data: filters,
                success: function(response){
                    addPosts(response);
                    $('.loding-cat-tournament').css({'opacity':'0'});
                },
                error: function(){
                    Toast.fire({
                        'title': 'مشکلی در دریافت اطلاعات پیش آمد',
                        'icon': 'error'
                    });
                    $('.loding-cat-tournament').css({'opacity':'0'});
                }
            });
        }
        function addPosts(response,clear = false){
            let html = ``;
            if(response.items.length > 0) {
                response.items.forEach(function (item){
                    html += `<div class="rankings-game-item">
                                <span class="rankings-game-item__like toggleFollowEvent${item.followed?' active':''}" data-type="User" data-id="${item.id}"><i class="icon-heart1"></i></span>
                                <div class="rankings-game-item__pic"><a href="${item.url}"><img src="${item.avatar}" alt="${item.displayName}"></a></div>
                                <div class="rankings-game-item__title"><a href="${item.url}">${item.displayName}</a><a href="${item.url}">${item.proIcon} ${item.username}</a></div>
                                <p>${item.status}<p>`;
                    if (item.skills.length > 0){
                        html += `<div class="rankings-game-item__professional">
                                    <span>حرفه ایی در </span>
                                    <div class="swiper rankings-game-item-professional-cat">
                                        <div class="swiper-wrapper">`;
                        item.skills.forEach(function(game){
                            html += `<div class="swiper-slide"><a href="${game.url}">${game.name}</a></div>`;
                        });
                        html += `</div><div class="swiper-next-games"><i class="icon-arrow-side"></i></div>
                                <div class="swiper-prev-games"></div></div>
                                <div class="swiper-pagination"></div></div>`;
                    }
                    html += `<div class="rankings-game-item__more">
                                <span>${item.placement}</span>
                                <a href="${item.url}">مشاهده پروفایل</a>
                            </div></div>`;
                });
                if(!response.hasMore){
                    $('.cat-tournament__content-see-more').hide();
                }else {
                    $('.cat-tournament__content-see-more').show();
                }
            }else {
                html += `<div class="post-not-found"><span>کاربری یافت نشد</span></div>`;
            }
            if(clear){
                $('.rankings-games').html(html);
            }else {
                $('.rankings-games').append(html);
            }
        }
    </script>
@endsection
