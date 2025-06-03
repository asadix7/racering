@extends('frontend.layouts.master')
@section('title',"جست و جو ")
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
                                        جست وجو {{$slug}}
                                    </li>
                                </ul>
                            </div>
                            <!--		end-breadcrumb-->
                            <div class="menu-games__main">
                                <span>{{$slug}}</span>
                                <ul>
                                    <li><a href="#competitions">مسابقات</a></li>
                                    <li><a href="#ranking">کابران ها</a></li>
                                    <li><a href="#news">اخبار مرتبط</a></li>
                                </ul>
                            </div>
                        </div>
                        <a href="{{route('dashboard.competitions.create')}}" class="menu-games__left">
                            <i class="icon-cup"></i>
                            <span>ایجاد مسابقه</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container container--1500">
        @if(count($competitions) > 0)
            <div id="competitions" class="rankings-games-more">
                <div>
                    <span>مسابقات </span>
                    <span>{{$slug}}</span>
                </div>
                <a href="{{route('competitions',['s' => $slug])}}">
                    مشاهده بیشتر
                </a>
            </div>
            <div class="row p28">
                @foreach($competitions as $competition)
                    <div class="col-xl-6 col-lg-8 col-md-12 col-24">
                        <div class="competitions-item competitions-item--@@games-modifier">
                            <a href="{{$competition->url()}}"><img class="competitions-item__img" src="{{$competition->thumbnail('sm-thumb')}}" alt="{{$competition->title}}"></a>
                            <div class="competitions-item__des">
                                <div class="competitions-item__shadow">
                                    <div class="competitions-item__title">
                                        <a href="{{$competition->creator()->url()}}">
                                            <img src="{{$competition->creator()->avatar()}}" alt="{{$competition->creator()->displayName(false)}}"  onerror="this.src='/assets/img/default.jpg'">
                                        </a>
                                        <div>
                                            <h3><a href="{{$competition->url()}}">{{$competition->title}}</a></h3>
                                            <a href="{{$competition->creator()->url()}}" class="creator">{{  $competition->creator()->displayName(true)}}</a>
                                        </div>
                                    </div>
                                    <ul class="competitions-item__specifications">
                                        <li>
                                            <span>بازی</span>
                                            <a href="{{$competition->game()->url()}}">{{$competition->game()->name()}}</a>
                                        </li>
                                        <li>
                                            <span>سطح</span>
                                            <span>{{$competition->level()}}</span>
                                        </li>
                                        <li>
                                            <span>نوع بازی</span>
                                            <span>{{$competition->type()->get('name')}}</span>
                                        </li>
                                        <li>
                                            <span>تاریخ شروع</span>
                                            <span>{{verta($competition->start_at)->format('Y.n.j')}}</span>
                                        </li>
                                    </ul>
                                    <div class="competitions-item__capacity">
                                        <div>
                                            <span>ظرفیت کلی   :</span>
                                            <span>{{$competition->capacity}} نفر</span>
                                        </div>
                                        <div>
                                            <span>باقی مانده   :</span>
                                            <span>{{$competition->remainingCapacity()}} نفر</span>
                                        </div>
                                    </div>
                                    @if($competition->is_online)
                                        <div class="competitions-item__address-custom">
                                            <span class="competitions-item__address-custom__status">آنلاین</span>
                                            <div>
                                                <span>{{ $competition->province() != null ? $competition->province()->name : '' }} </span>
                                                <span>{{ $competition->city() != null ? $competition->city()->name : '' }} </span>
                                            </div>
                                        </div>
                                    @else
                                        <div class="competitions-item__address">
                                            <div class="tip__slider-content-loc" style="width: 90%">
                                                <span>{{ $competition->province() != null ? $competition->province()->name : '' }} </span>
                                                <address style="max-width:65%" class="tip__slider-content-loc-addr">
                                                    {{$competition->address}}
                                                </address>
                                            </div>
                                            <i class="icon-map-mark"></i>
                                        </div>
                                    @endif
                                </div>
                                <div class="competitions-item__award">
                                    <div>
                                        <span>جایزه :</span>
                                        @if(($prize = $competition->allPrizes()) == 0)
                                            <span>ندارد</span>
                                        @else
                                            <ins>{{$prize}}</ins>
                                            <span>تومان</span>
                                        @endif
                                    </div>
                                    <div>
                                        <span>ورودی :</span>
                                        @if(($price = $competition->entry_price) == 0)
                                            <span>رایگان</span>
                                        @else
                                            <ins>{{number_format($price)}}</ins>
                                            <span>تومان</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="competitions-item__notify">
                                    <a class="heart {{auth()->check() && !is_null($competition->likes()->firstWhere(['user_id' => auth()->id(),'action' => 'follow']))?'active':''}} toggleFollowEvent" data-type="{{$competition->getMorphClass()}}" data-id="{{$competition->id}}">به من اطلاع بده</a>
                                    <a href="{{$competition->url()}}">{{$competition->status()['name']}}</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="banner-games">
                {!! getBanner('games.first') !!}
            </div>
        @endif
        @if(count($players) > 0)
        <div id="ranking" class="rankings-games-more">
            <div>
                <span>کاربران </span>
                <span>{{$slug}}</span>
            </div>
            <a href="{{route('rankings',['s' => $slug])}}">
                مشاهده بیشتر
            </a>
        </div>
        <div class="row">
            <div class="rankings-games row w-100 p28">
                @foreach($players as $player)
                    <div class="col-xl-6 col-lg-8 col-md-12 col-24">
                    <div style="width: unset;margin-bottom: 28px;box-shadow: 0 1px 5px 5px rgba(140, 160, 180, 0.23)" class="rankings-game-item ml-0 ">
                    <span class="rankings-game-item__like toggleFollowEvent {{auth()->check() && !is_null($player->likes()->firstWhere(['user_id' => auth()->id(),'action' => 'follow']))?'active':''}}" data-type="{{$player->getMorphClass()}}" data-id="{{$player->id}}"><i class="icon-heart1"></i></span>
                    <div class="rankings-game-item__pic">
                        <a href="{{$player->url()}}"><img src="{{$player->avatar('xs')}}" onerror="this.src='/assets/img/default.jpg'" alt="{{$player->displayName(false)}}"></a>
                    </div>
                    <div class="rankings-game-item__title">
                        <a href="{{$player->url()}}">{{$player->displayName(true)}}</a>
                        <a href="{{$player->url()}}">{{$player->username}}@</a>
                    </div>
                    <p style="min-height: 40px;">{{$player->status()}}<p>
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
                        <span>{{$loop->iteration}}</span>
                        <a href="{{$player->url()}}">مشاهده پروفایل</a>
                    </div>
                </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="banner-games">
            {!! getBanner('games.second') !!}
        </div>
        @endif
        @if(count($posts) > 0)
            <div id="news" class="rankings-games-more">
                <div>
                    <span>اخبار و مقالات </span>
                    <span>{{$slug}}</span>
                </div>
                <a href="{{route('blog',['s' => $slug])}}">
                    مشاهده بیشتر
                </a>
            </div>
            <div class="row p40">
                <x-blog.item-list :posts="$posts" />
            </div>
            <div class="banner-games">
                {!! getBanner('games.third') !!}
            </div>
            @endif
        </div>
@endsection
