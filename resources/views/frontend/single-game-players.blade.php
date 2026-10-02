@extends('frontend.layouts.master')
@section('title',"بازیکنان {$game->name()}")
@section('content')
    <div class="games-menu-container">
        <div class="container container--1500">
            <div class="row">
                <div class="col-24">
                    <div class="menu-games">
                        <div class="menu-games__right">
                            <!--		breadcrumb-->
                            <div class="breadcrumb breadcrumb_games">
                                <i class="icon-home2"></i>
                                <ul>
                                    <li>
                                        <a href="{{route('home')}}" title="{{config('app.name')}}">{{config('app.name')}}</a>
                                    </li>
                                    <li class="breadcrumb__last">
                                        بازی {{$game->name()}}
                                    </li>
                                </ul>
                            </div>
                            <!--		end-breadcrumb-->
                            <div class="menu-games__main">
                                <span>{{$game->name()}}</span>
                                <ul>
                                    <li><a href="{{route('competitions',['game_id' => $game->id])}}">مسابقات</a></li>
                                    <li><a href="{{route('games.single.players',$game->slug)}}" class="active">رنکینگ ها</a></li>
                                    <li><a href="{{route('blog',['game_id' => $game->id])}}">اخبار مرتبط</a></li>
                                </ul>
                            </div>
                        </div>
                        <a href="" class="menu-games__left">
                            <i class="icon-cup"></i>
                            <span>ایجاد مسابقه</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="container container--1500">
        <div class="rankings-games-more">
            <div>
                <span>برترین های</span>
                <span>{{$game->name()}}</span>
            </div>
        </div>
        <div class="row">
            <div class="rankings-games">
                @foreach($players as $player)
                    <div class="rankings-game-item">
                        <span class="rankings-game-item__like toggleFollowEvent {{auth()->check() && !is_null($player->likes()->firstWhere(['user_id' => auth()->id(),'action' => 'follow']))?'active':''}}" data-type="{{$player->getMorphClass()}}" data-id="{{$player->id}}"><i class="icon-heart1"></i></span>
                        <div class="rankings-game-item__pic">
                            <a href="{{$player->url()}}"><img src="{{$player->avatar('xs')}}" alt="{{$player->displayName(false)}}" onerror="this.src='/assets/img/default.jpg'"></a>
                        </div>
                        <div class="rankings-game-item__title">
                            <a href="{{$player->url()}}">{{$player->displayName(true)}}</a>
                            <a href="{{$player->url()}}">{{$player->username}}@</a>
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
                            <span>{{($players->currentPage() * $players->perPage() - $players->perPage()) + $loop->iteration}}</span>
                            <a href="{{$player->url()}}">مشاهده پروفایل</a>
                        </div>
                    </div>
                @endforeach
            </div>
            {{ $players->links('frontend.layouts.blog_pagination') }}
        </div>
    </div>
@endsection
