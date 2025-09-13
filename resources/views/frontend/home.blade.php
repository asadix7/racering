@extends('frontend.layouts.master')
@section('title','صفحه اصلی')
@section('content')
    @if(config()->has('app.theme.sliders.home') && count($homeSlider = config('app.theme.sliders.home')) > 0)
        <section class="slider-index">
            <img class="bg-index-1" src="{{asset('assets/img/bg-index1.png')}}">
            <img class="bg-index-2" style=" left:0" src="{{asset('assets/img/bg-index2.png')}}">
            <div class="container container--1500">
                <div class="row">
                    <div class="col-xl-6 col-lg-6 col-sm-8 col-24">
                        <ul class="slider-index__item-main">
                            @foreach($homeSlider as $slide)
                            <li data-slide="{{$loop->index}}" class="{{$loop->first?'active':''}}">
                                <div class="slider-index__item-title">
                                    {!! @$slide['icon'] !!}
                                    {{ @$slide['title'] }}
                                    <i class="icon-arr-l-no-l"></i>
                                </div>
                                <p class="slider-index__item-description">
                                    {{ \Illuminate\Support\Str::limit(@$slide['description'],40) }}
                                </p>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="col-xl-18 col-lg-18 col-sm-16 col-24">
                        <div class="swiper index-main-slider">
                            <div class="swiper-wrapper">
                                @foreach($homeSlider as $slide)
                                    <div class="swiper-slide">
                                    <div class="slider-index__slide-main">
                                        <figure class="slider-index__slide-img" style="margin:0 20px">
                                            <img src="{{@$slide['picture']}}" alt="{{@$slide['title']}}">
                                        </figure>
                                        <div class="slider-index__slide-content">
                                            @if(!is_null(@$slide['headingPicture']))
                                                <figure class="slider-index__slide-img">
                                                    <img src="{{$slide['headingPicture']}}" alt="{{@$slide['title']}}">
                                                </figure>
                                            @endif
                                            <p class="slider-index__slide-description">{{@$slide['description']}}</p>
                                            <div class="slider-index__main-btn">
                                                @foreach(@$slide['buttons'] as $button)
                                                    <a href="{{@$button['url']}}" class="slider-index__btn-item">{!! @$button['content'] !!} {!! @$button['icon'] !!}</a>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if(!is_null($items = config('app.theme.home.howWorks')) && count($items) > 0)
    <section class="index-steps">
        <img class="bg-index-3" src="{{asset('assets/img/Layer_170.png')}}" alt="bg-sec">
        <div class="container container--1500">
            <div class="index-steps__title-main">
                <span class="index-steps__title"><em class="index-steps__title--item">{{config('app.name')}} </em>چگـونه کـار میکـنـد  </span>
            </div>
            <ul class="index-steps__main-steps">
                @foreach($items as $item)
                    <li class="index-steps__item-step">
                        <a href="{{@$item['url']}}" class="index-steps__item-step-info">
                            {!! @$item['icon'] !!}
                            <span class="index-steps__item-step-title">{{@$item['title']}}</span>
                            <span class="index-steps__item-step-btn">{{@$item['button']}}</span>
                        </a>
                        @if(!$loop->last)
                            <i class="icon-arr-l-no-l index-steps__item-step-icon"></i>
                        @endif
                        @if(!is_null(@$item['description']))
                            <span data-tippy-content="{{@$item['description']}}" class="index-steps__question-mark"><i class="icon-question-mark-boarder"></i></span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
    @endif
    <section class="atorit-support">
        <div class="container container--1500">
            <div class="atorit-support__main">
                <div class="atorit-support__right">
                    <figure class="atorit-support__right-img">
                        <img src="{{asset('assets/img/3-layers.png')}}">
                    </figure>
                    @if(!is_null($chats = config('app.theme.home.support.chats')) && count($chats) > 0)
                        <div class="atorit-support__right-msg-main">
                        <ul class="atorit-support__right-msg">
                            @foreach($chats as $message)
                                <li class="{{@$message['is_support']?'atorit-support__sender':'atorit-support__client'}} {{$loop->first?'active':''}}">
                                    <span>{{@$message['text']}}</span>
                                    <i class="icon-points"></i>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif
                </div>
                <i class="icon-atorit atorit-support__icon-bg"></i>
                <div class="atorit-support__left">
                    <div class="atorit-support__left-info">
                        <a href="{{$themeOptions['url']}}" class="atorit-support__left-link">
                            جهت ایجاد <span> مسابقه </span> خود راهنمایی نیاز دارید
                            @if(!is_null(config('app.home.theme.support.description')))
                                <i class="icon-question-mark-boarder"></i>
                            @endif
                        </a>
                        <em class="atorit-support__left-footer">{{ $themeOptions['description']  }}</em>
                    </div>
                    <a href="{{config('app.theme.home.support.url')}}" class="atorit-support__left-phone">
                        {!! $themeOptions['icon'] !!}
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{--@if (!$agent->isMobile())--}}


        @if(!is_null($popularGames = config('app.theme.home.popularGames')) && count($popularGames) > 0)
            <section class="popular-games">
                <div class="container container--1500">
                    <div class="index-steps__title-main popular-games__title">
                        <span class="index-steps__title"> محبوب ترین بازی ها<em class="index-steps__title--item"> {{config('app.name')}}</em></span>
                    </div>
                    <div class="popular-games__main">
                        <div style="overflow: visible;" class="swiper-container w-100 popular-games__slider pop__slider position-relative">
                            <div class="swiper-wrapper">
                                @foreach($popularGames as $game)
                                    <div class="swiper-slide">
                            <a href="{{@$game['url']}}" class="popular-games__item js-tilt" data-tilt>
                                <img class="popular-games__character" src="{{@$game['picture']}}" alt="{{@$game['title']}}">
                                <img class="popular-games__logo" src="{{@$game['icon']}}" alt="{{@$game['title']}}">
                                <span class="popular-games__item-footer">
                    <span class="popular-games__game-title">{{@$game['title']}}</span>
                    <span class="popular-games__see-game">مشاهده مسابقه <i class="icon-arr-l-no-l"></i></span>
                </span>
                            </a>
                                    </div>
                        @endforeach
                    </div>
                            <div class="swiper-button-next"><i class="icon-arr-r-no-r"></i></div>
                            <div class="swiper-button-prev"><i class="icon-arr-l-no-l"></i></div>
                </div>
                    </div>
                </div>
            </section>
        @endif

    {{--@endif--}}


    <section class="creat-brackets">
        <img class="bg-index-4" src="{{asset('assets/img/bg-index-3.png')}}" alt="creat-brackets-bg-sec">
        <div class="container container--1500">
            <div class="creat-brackets__main">
            <span class="creat-brackets__header">
                <i class="icon-user2 creat-brackets__user-icon"></i>
                <i class="icon-creat-brocket-text creat-brackets__text-icon"></i>
                    <em>{{config('app.theme.home.brackets.first-caption')}}</em>
            </span>
                <p class="creat-brackets__content">
                    {{config('app.theme.home.brackets.description')}}
                </p>
                <span class="creat-brackets__footer">{{config('app.theme.home.brackets.second-caption')}}</span>
                @if(!is_null($lists = config('app.theme.home.brackets.lists')) && count($lists) > 0)
                    <div class="creat-brackets__sub-footer">
                        @foreach($lists as $list)
                            <div class="creat-brackets__list-main">
                            <span class="creat-brackets__list-title">{{@$list['title']}} </span>
                            <ul class="creat-brackets__list-item">
                                @foreach(@$list['items'] as $item)
                                    <li>{{$item}}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        <div class="creat-brackets__left">
            <div>
                <ul class="creat-brackets__matchItem-main">
                    <li class="creat-brackets__matchItem" data-number="1">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__winner-brackt bracket-tilt"><span class="score">7</span> کیان<img src="../../assets/img/avatars/avatar_nerd_guy.png"></div>
                            <div class="creat-brackets__loser-brackt"> <span class="score">4</span> آرش<img src="../../assets/img/avatars/avatar_singer_guy.png"></div>
                        </div>
                    </li>
                    <li class="creat-brackets__matchItem" data-number="2">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__winner-brackt bracket-tilt"><span class="score">8</span> سینا<img src="../../assets/img/avatars/avatar_latin_guy.png"></div>
                            <div class="creat-brackets__loser-brackt"> <span class="score">2</span> نیما<img src="../../assets/img/avatars/avatar_hipster_guy.png"></div>
                        </div>
                    </li>
                    <li class="creat-brackets__matchItem" data-number="3">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__winner-brackt bracket-tilt"><span class="score">9</span> آتوریت<img src="../../assets/img/avatars/avatar_smart_guy.png"></div>
                            <div class="creat-brackets__loser-brackt"> <span class="score">5</span> پارسا<img src="../../assets/img/avatars/avatar_bussiness_man.png"></div>
                        </div>
                    </li>
                    <li class="creat-brackets__matchItem" data-number="4">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__winner-brackt bracket-tilt"><span class="score">6</span> رایان<img src="../../assets/img/avatars/avatar_afro_guy.png"></div>
                            <div class="creat-brackets__loser-brackt"> <span class="score">3</span> مازیار<img src="../../assets/img/avatars/avatar_handsome_guy.png"></div>
                        </div>
                    </li>
                    <li class="creat-brackets__matchItem" data-number="5">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__loser-brackt"><span class="score">4</span> رامتین<img src="../../assets/img/avatars/avatar_hoody_guy.png"></div>
                            <div class="creat-brackets__winner-brackt bracket-tilt"> <span class="score">10</span> نازنین<img src="../../assets/img/avatars/avatar_ginger_girl.png"></div>
                        </div>
                    </li>
                    <li class="creat-brackets__matchItem" data-number="6">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__loser-brackt"><span class="score">1</span> فرهاد<img src="../../assets/img/avatars/avatar_mexican_guy.png"></div>
                            <div class="creat-brackets__winner-brackt bracket-tilt"> <span class="score">7</span> سارا<img src="../../assets/img/avatars/avatar_beanie_girl.png"></div>
                        </div>
                    </li>
                    <li class="creat-brackets__matchItem" data-number="7">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__winner-brackt bracket-tilt"><span class="score">8</span> نوید<img src="../../assets/img/avatars/avatar_basketball_guy.png"></div>
                            <div class="creat-brackets__loser-brackt"> <span class="score">5</span> مهراد<img src="../../assets/img/avatars/avatar_nice_guy.png"></div>
                        </div>
                    </li>
                    <li class="creat-brackets__matchItem" data-number="8">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__winner-brackt bracket-tilt"><span class="score">9</span> مهسا<img src="../../assets/img/avatars/avatar_longhair_girl.png"></div>
                            <div class="creat-brackets__loser-brackt"> <span class="score">3</span> سروش<img src="../../assets/img/avatars/avatar_old_wise_man.png"></div>
                        </div>
                    </li>
                </ul>            </div>
            <div>
                <ul class="creat-brackets__matchItem-main">
                    <li class="creat-brackets__matchItem" data-number="1">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__winner-brackt bracket-tilt"><span class="score">7</span> کیان<img src="../../assets/img/avatars/avatar_nerd_guy.png"></div>
                            <div class="creat-brackets__loser-brackt"> <span class="score">3</span> سینا<img src="../../assets/img/avatars/avatar_latin_guy.png"></div>
                        </div>
                    </li>
                    <li class="creat-brackets__matchItem" data-number="2">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__winner-brackt bracket-tilt "><span class="score">3</span>  آتوریت<img src="../../assets/img/avatars/avatar_smart_guy.png"></div>
                            <div class="creat-brackets__loser-brackt"> <span class="score">2</span> رایان<img src="../../assets/img/avatars/avatar_afro_guy.png"></div>
                        </div>
                    </li>
                    <li class="creat-brackets__matchItem" data-number="3">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__winner-brackt bracket-tilt"><span class="score">5</span>  نازنین<img src="../../assets/img/avatars/avatar_ginger_girl.png"></div>
                            <div class="creat-brackets__loser-brackt"> <span class="score">1</span> سارا<img src="../../assets/img/avatars/avatar_beanie_girl.png"></div>
                        </div>
                    </li>
                    <li class="creat-brackets__matchItem" data-number="4">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__loser-brackt"><span class="score">4</span>  نوید<img src="../../assets/img/avatars/avatar_basketball_guy.png"></div>
                            <div class="creat-brackets__winner-brackt bracket-tilt"> <span class="score">7</span> مهسا<img src="../../assets/img/avatars/avatar_longhair_girl.png"></div>
                        </div>
                    </li>
                </ul>
            </div>
            <div>
                <ul class="creat-brackets__matchItem-main">
                    <li class="creat-brackets__matchItem" data-number="1">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__loser-brackt"> <span class="score">0</span> کیان<img src="../../assets/img/avatars/avatar_nerd_guy.png"></div>
                            <div class="creat-brackets__winner-brackt bracket-tilt"><span class="score">5</span>  آتوریت<img src="../../assets/img/avatars/avatar_smart_guy.png"></div>

                        </div>
                    </li>
                    <li class="creat-brackets__matchItem" data-number="2">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__loser-brackt"><span class="score">1</span>  نازنین<img src="../../assets/img/avatars/avatar_ginger_girl.png"></div>
                            <div class="creat-brackets__winner-brackt bracket-tilt"> <span class="score">2</span> مهسا<img src="../../assets/img/avatars/avatar_longhair_girl.png"></div>
                        </div>
                    </li>
                </ul>
            </div>
            <div>
                <ul class="creat-brackets__matchItem-main">
                    <li class="creat-brackets__matchItem" data-number="1">
                        <div class="creat-brackets__match">
                            <div class="creat-brackets__winner-brackt bracket-tilt"><span class="score">3</span>  آتوریت<img src="../../assets/img/avatars/avatar_smart_guy.png"></div>
                            <div class="creat-brackets__loser-brackt"> <span class="score">1</span> مهسا<img src="../../assets/img/avatars/avatar_longhair_girl.png"></div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </section>
    <section class="tip">
        <div class="container container--1500">
            <div class="index-steps__title-main tip__title">
                <span class="index-steps__title">مسابقات در <em class="index-steps__title--item">{{config('app.name')}}</em></span>
            </div>
            <div data-tabindex="tip" class="tip__tab-main">
                <div class="tab-title tip__tab-title-main">
                    <div class="tip__tab-title active" data-tab="all" data-parent="tip">همه</div>
                    <div class="tip__tab-title" data-tab="progress" data-parent="tip">در حال برگزاری</div>
                    <div class="tip__tab-title" data-tab="soon" data-parent="tip">بزودی</div>
                    <a class="tip__tab-title-link" href="{{route('competitions')}}">مشاهده بیشتر <i class="icon-points"></i></a>
                </div>
                <div class="tab-content tip__tab-content-main">
                    <div data-tabc="all" data-parent="tip">
                        <div class="swiper tip__slider tip__slider-all">
                            <div class="swiper-wrapper">
                                @foreach($competitions['all'] as $competition)
                                    <div class="swiper-slide">
                                    <div class="tip__slider-main position-relative">
                                        <figure class="tip__slider-image">
                                            <a href="{{$competition->url()}}">
                                                <img src="{{$competition->thumbnail('sm-thumb')}}" alt="{{$competition->title}}">
                                                <img class="tip__image-blur" src="{{$competition->thumbnail('sm-thumb')}}" alt="{{$competition->title}}">
                                            </a>
                                        </figure>
                                        <div class="tip__slider-header-main">
                                            @if(!is_null($creator = $competition->creator()))
                                                <a class="tip__slider-header-author-img" href="{{$creator->url()}}">
                                                    <img src="{{$creator->avatar()}}" alt="{{$creator->displayName()}}" onerror="this.src='/assets/img/default.jpg'">
                                                </a>
                                                @if($competition->registration_deadline and !$competition->registrationDeadlinePassed() and $competition->status == 1)
                                                    <div class="countdown" data-deadline="{{ $competition->registration_deadline ?? '' }}">
                                                        <div class="time-box">
                                                            <span id="days" data-part="days">0</span>
                                                            <div class="time-label">روز</div>
                                                        </div>
                                                        <div class="time-box">
                                                            <span id="hours" data-part="hours">0</span>
                                                            <div class="time-label">ساعت</div>
                                                        </div>
                                                        <div class="time-box">
                                                            <span id="minutes" data-part="minutes">0</span>
                                                            <div class="time-label">دقیقه</div>
                                                        </div>
                                                        <div class="time-box">
                                                            <span id="seconds" data-part="seconds">0</span>
                                                            <div class="time-label">ثانیه</div>
                                                        </div>
                                                    </div>
                                                @endif

                                            @endif
                                            <div class="tip__slider-header">
                                                <h2 class="tip__slider-header-title">
                                                    <a href="{{$competition->url()}}">
                                                        {{$competition->title}}
                                                    </a>
                                                </h2>
                                                <span class="tip__slider-header-sub-title">
                                                    @if(!is_null($creator))
                                                        <a href="{{$creator->url()}}">
                                                        {{$creator->displayName()}}
                                                        </a>
                                                    @endif
                                            </span>
                                            </div>
                                        </div>
                                        <div class="tip__slider-content">
                                            <ul class="tip__slider-content-info">
                                                @if(!is_null($game = $competition->game()))
                                                <li>
                                                    <span>بازی</span>
                                                    <a href="{{$game->url()}}">
                                                        {{$game->name('fa')}}
                                                    </a>
                                                </li>
                                                @endif
                                                <li>
                                                    <span>سطح</span>
                                                    {{$competition->level()}}
                                                </li>
                                                <li>
                                                    <span>نوع بازی</span>
                                                    {{$competition->type()->get('name')}}
                                                </li>
                                                <li>
                                                    <span>تاریخ شروع</span>
                                                    {{verta($competition->start_at)->format('Y/n/j')}}
                                                </li>
                                                <li>
                                                    <span>ظرفیت کلی :</span>
                                                    {{$competition->capacity}} نفر
                                                </li>
                                                <li>
                                                    <span>ظرفیت باقی مانده   :</span>
                                                    {{$competition->remainingCapacity()}} نفر
                                                </li>
                                            </ul>

                                            <div class="tip__slider-content-status">
                                                @if($competition->is_online)
                                                    <span class="tip__slider-content-online">
                                                    <i class="icon-online-text"></i>
                                                        <i class="icon-wifi"></i>
                                                    </span>
                                                @else
                                                    <div class="tip__slider-content-loc">
                                                        <span class="tip__slider-content-loc-city">
                                                            @if(!is_null($province = $competition->province()) && !is_null($city = $competition->city()))
                                                                {{$competition->province()->name}} ، {{$competition->city()->name}}
                                                            @endif
                                                        </span>
                                                        <address class="tip__slider-content-loc-addr">
                                                            {{$competition->address}}
                                                        </address>
                                                        <i class="icon-map-mark"></i>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                        <ul class="tip__slider-footer">
                                            <li class="tip__slider-footer-price">
                                                <span>جایزه  :</span>
                                                @if(($prize = $competition->allPrizes()) > 0)
                                                    <ins>{{$prize}}</ins>
                                                    تومــان
                                                @else
                                                    ندارد
                                                @endif
                                            </li>
                                            <li class="tip__slider-footer-price">
                                                <span>ورودی  :</span>
                                                @if(($entry = $competition->entry_price) > 0)
                                                    <ins>{{number_format($entry)}}</ins>
                                                    تومــان
                                                @else
                                                    رایگان
                                                @endif
                                            </li>
                                            <li class="tip__slider-footer-notif toggleFollowEvent {{has_like($competition,'active')}}" data-type="{{$competition->getMorphClass()}}" data-id="{{$competition->id}}">
                                                <i class="icon-heart"></i>
                                                به من اطلاع بده
                                            </li>
                                            <li class="tip__slider-footer-go-to-game">
                                                <a href="{{$competition->url()}}">
                                                    @if($competition->status==1 and $competition->registrationDeadlinePassed())
                                                        در انتظار شروع
                                                    @else
                                                        {{$competition->status()['name']}}
                                                    @endif
                                                    <i class="icon-arr-left-bold"></i>
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            <div class="swiper-button-next main-swiper-button-next"><i class="icon-arr-r-no-r"></i></div>
                            <div class="swiper-button-prev main-swiper-button-prev"><i class="icon-arr-l-no-l"></i></div>
                        </div>
                    </div>
                    <div data-tabc="progress" data-parent="tip">
                        <div class="swiper tip__slider2 tip__slider-all">
                            <div class="swiper-wrapper">
                                @foreach($competitions['in-progress'] as $competition)
                                    <div class="swiper-slide">
                                        <div class="tip__slider-main">
                                            <figure class="tip__slider-image">
                                                <a href="{{$competition->url()}}">
                                                    <img src="{{$competition->thumbnail('sm-thumb')}}" alt="{{$competition->title}}">
                                                    <img class="tip__image-blur" src="{{$competition->thumbnail('sm-thumb')}}" alt="{{$competition->title}}">
                                                </a>
                                            </figure>
                                            <div class="tip__slider-header-main">
                                                @if(!is_null($creator = $competition->creator()))
                                                    <a class="tip__slider-header-author-img" href="{{$creator->url()}}">
                                                        <img src="{{$creator->avatar()}}" alt="{{$creator->displayName()}}" onerror="this.src='/assets/img/default.jpg'">
                                                    </a>
                                                @endif
                                                <div class="tip__slider-header">
                                                    <h2 class="tip__slider-header-title">
                                                        <a href="{{$competition->url()}}">
                                                            {{$competition->title}}
                                                        </a>
                                                    </h2>
                                                    <span class="tip__slider-header-sub-title">
                                                    @if(!is_null($creator))
                                                            <a href="{{$creator->url()}}">
                                                        {{$creator->displayName()}}
                                                        </a>
                                                        @endif
                                            </span>
                                                </div>
                                            </div>
                                            <div class="tip__slider-content">
                                                <ul class="tip__slider-content-info">
                                                    @if(!is_null($game = $competition->game()))
                                                        <li>
                                                            <span>بازی</span>
                                                            <a href="{{$game->url()}}">
                                                                {{$game->name('fa')}}
                                                            </a>
                                                        </li>
                                                    @endif
                                                    <li>
                                                        <span>سطح</span>
                                                        {{$competition->level()}}
                                                    </li>
                                                    <li>
                                                        <span>نوع بازی</span>
                                                        {{$competition->type()->get('name')}}
                                                    </li>
                                                    <li>
                                                        <span>تاریخ شروع</span>
                                                        {{verta($competition->start_at)->format('Y/n/j')}}
                                                    </li>
                                                    <li>
                                                        <span>ظرفیت کلی :</span>
                                                        {{$competition->capacity}} نفر
                                                    </li>
                                                    <li>
                                                        <span>ظرفیت باقی مانده   :</span>
                                                        {{$competition->remainingCapacity()}} نفر
                                                    </li>
                                                </ul>

                                                <div class="tip__slider-content-status">
                                                    @if($competition->is_online)
                                                        <span class="tip__slider-content-online">
                                                    <i class="icon-online-text"></i>
                                                        <i class="icon-wifi"></i>
                                                    </span>
                                                    @else
                                                        <div class="tip__slider-content-loc">
                                                        <span class="tip__slider-content-loc-city">
                                                            @if(!is_null($province = $competition->province()) && !is_null($city = $competition->city()))
                                                                {{$competition->province()->name}} ، {{$competition->city()->name}}
                                                            @endif
                                                        </span>
                                                            <address class="tip__slider-content-loc-addr">
                                                                {{$competition->address}}
                                                            </address>
                                                            <i class="icon-map-mark"></i>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                            <ul class="tip__slider-footer">
                                                <li class="tip__slider-footer-price">
                                                    <span>جایزه  :</span>
                                                    @if(($prize = $competition->allPrizes()) > 0)
                                                        <ins>{{$prize}}</ins>
                                                        تومــان
                                                    @else
                                                        ندارد
                                                    @endif
                                                </li>
                                                <li class="tip__slider-footer-price">
                                                    <span>ورودی  :</span>
                                                    @if(($entry = $competition->entry_price) > 0)
                                                        <ins>{{number_format($entry)}}</ins>
                                                        تومــان
                                                    @else
                                                        رایگان
                                                    @endif
                                                </li>
                                                <li class="tip__slider-footer-notif toggleFollowEvent {{has_like($competition,'active')}}" data-type="{{$competition->getMorphClass()}}" data-id="{{$competition->id}}">
                                                    <i class="icon-heart"></i>
                                                    به من اطلاع بده
                                                </li>
                                                <li class="tip__slider-footer-go-to-game">
                                                    <a href="{{$competition->url()}}">
                                                        @if($competition->status==1 and $competition->registrationDeadlinePassed())
                                                            در انتظار شروع
                                                        @else
                                                            {{$competition->status()['name']}}
                                                        @endif
                                                            <i class="icon-arr-left-bold"></i>
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="swiper-button-next2 main-swiper-button-next"><i class="icon-arr-r-no-r"></i></div>
                            <div class="swiper-button-prev2 main-swiper-button-prev"><i class="icon-arr-l-no-l"></i></div>
                        </div>
                    </div>
                    <div data-tabc="soon" data-parent="tip">
                        <div class="swiper tip__slider3 tip__slider-all">
                            <div class="swiper-wrapper">
                                @foreach($competitions['soon'] as $competition)
                                    <div class="swiper-slide">
                                        <div class="tip__slider-main">
                                            <figure class="tip__slider-image">
                                                <a href="{{$competition->url()}}">
                                                    <img src="{{$competition->thumbnail('sm-thumb')}}" alt="{{$competition->title}}">
                                                    <img class="tip__image-blur" src="{{$competition->thumbnail('sm-thumb')}}" alt="{{$competition->title}}">
                                                </a>
                                            </figure>
                                            <div class="tip__slider-header-main">
                                                @if(!is_null($creator = $competition->creator()))
                                                    <a class="tip__slider-header-author-img" href="{{$creator->url()}}">
                                                        <img src="{{$creator->avatar()}}" alt="{{$creator->displayName()}}" onerror="this.src='/assets/img/default.jpg'">
                                                    </a>
                                                @endif
                                                <div class="tip__slider-header">
                                                    <h2 class="tip__slider-header-title">
                                                        <a href="{{$competition->url()}}">
                                                            {{$competition->title}}
                                                        </a>
                                                    </h2>
                                                    <span class="tip__slider-header-sub-title">
                                                    @if(!is_null($creator))
                                                            <a href="{{$creator->url()}}">
                                                        {{$creator->displayName()}}
                                                        </a>
                                                        @endif
                                            </span>
                                                </div>
                                            </div>
                                            <div class="tip__slider-content">
                                                <ul class="tip__slider-content-info">
                                                    @if(!is_null($game = $competition->game()))
                                                        <li>
                                                            <span>بازی</span>
                                                            <a href="{{$game->url()}}">
                                                                {{$game->name('fa')}}
                                                            </a>
                                                        </li>
                                                    @endif
                                                    <li>
                                                        <span>سطح</span>
                                                        {{$competition->level()}}
                                                    </li>
                                                    <li>
                                                        <span>نوع بازی</span>
                                                        {{$competition->type()->get('name')}}
                                                    </li>
                                                    <li>
                                                        <span>تاریخ شروع</span>
                                                        {{verta($competition->start_at)->format('Y/n/j')}}
                                                    </li>
                                                    <li>
                                                        <span>ظرفیت کلی :</span>
                                                        {{$competition->capacity}} نفر
                                                    </li>
                                                    <li>
                                                        <span>ظرفیت باقی مانده   :</span>
                                                        {{$competition->remainingCapacity()}} نفر
                                                    </li>
                                                </ul>

                                                <div class="tip__slider-content-status">
                                                    @if($competition->is_online)
                                                        <span class="tip__slider-content-online">
                                                    <i class="icon-online-text"></i>
                                                        <i class="icon-wifi"></i>
                                                    </span>
                                                    @else
                                                        <div class="tip__slider-content-loc">
                                                        <span class="tip__slider-content-loc-city">
                                                            @if(!is_null($province = $competition->province()) && !is_null($city = $competition->city()))
                                                                {{$competition->province()->name}} ، {{$competition->city()->name}}
                                                            @endif
                                                        </span>
                                                            <address class="tip__slider-content-loc-addr">
                                                                {{$competition->address}}
                                                            </address>
                                                            <i class="icon-map-mark"></i>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                            <ul class="tip__slider-footer">
                                                <li class="tip__slider-footer-price">
                                                    <span>جایزه  :</span>
                                                    @if(($prize = $competition->allPrizes()) > 0)
                                                        <ins>{{$prize}}</ins>
                                                        تومــان
                                                    @else
                                                        ندارد
                                                    @endif
                                                </li>
                                                <li class="tip__slider-footer-price">
                                                    <span>ورودی  :</span>
                                                    @if(($entry = $competition->entry_price) > 0)
                                                        <ins>{{number_format($entry)}}</ins>
                                                        تومــان
                                                    @else
                                                        رایگان
                                                    @endif
                                                </li>
                                                <li class="tip__slider-footer-notif toggleFollowEvent {{has_like($competition,'active')}}" data-type="{{$competition->getMorphClass()}}" data-id="{{$competition->id}}">
                                                    <i class="icon-heart"></i>
                                                    به من اطلاع بده
                                                </li>
                                                <li class="tip__slider-footer-go-to-game">
                                                    <a href="{{$competition->url()}}">
                                                        @if($competition->status==1 and $competition->registrationDeadlinePassed())
                                                            در انتظار شروع
                                                        @else
                                                            {{$competition->status()['name']}}
                                                        @endif
                                                            <i class="icon-arr-left-bold"></i>
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="swiper-button-next3 main-swiper-button-next"><i class="icon-arr-r-no-r"></i></div>
                            <div class="swiper-button-prev3 main-swiper-button-prev"><i class="icon-arr-l-no-l"></i></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="game-baners">
        <div class="container container--1500">
            <div class="row p30">
                <div class="col-xl-8 col-lg-8 col-24">
                    @if(!empty($banner = getBanner('home.first')))
                        <figure class="game-baners__img" data-aos="fade-left" data-aos-delay="50">
                            {!! $banner !!}
                        </figure>
                    @endif
                </div>
                <div class="col-xl-8 col-lg-8 col-24">
                    @if(!empty($banner = getBanner('home.second')))
                        <figure class="game-baners__img" data-aos="fade-down" data-aos-delay="500">
                            {!! $banner !!}
                        </figure>
                    @endif
                </div>
                <div class="col-xl-8 col-lg-8 col-24">
                    @if(!empty($banner = getBanner('home.third')))
                        <figure class="game-baners__img" data-aos="fade-right" data-aos-delay="1000">
                            {!! $banner !!}
                        </figure>
                    @endif
                </div>
            </div>
        </div>
    </section>
    <section class="platforms">
        <div class="container container--1500">
            <div class="index-steps__title-main platforms__title">
            <span class="index-steps__title">
                پلتفرم ها شامل مسابقه
            </span>
            </div>
            <div class="swiper platforms__platform-slider">
                <div class="swiper-wrapper">
                    @foreach($consoles as $console)
                        <div class="swiper-slide">
                            <div class="platforms__slider-main">
                                <div class="platforms__slider-img">
                                    {!! $console->icon !!}
                                </div>
                                <span class="platforms__slider-title">{{$console->faName}}</span>
                                <span class="platforms__slider-sub-title">{{$console->name}}</span>
                                <i class="icon-points platforms__slider-see-more"></i>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @if(count($playersFrom) > 0)
        <section class="best-players">
        <div class="container container--1500">
            <div class="index-steps__title-main tip__title">
                <span class="index-steps__title">بازیکنان برتر<em class="index-steps__title--item"> {{config('app.name')}}</em></span>
            </div>
            <div data-tabindex="best-players" class="tip__tab-main">
                <div class="tab-title tip__tab-title-main tip__tab-title-main--best-players" style="  overflow-x: auto;
  white-space: nowrap;">
                    @foreach($playersFrom as $game)
                        <div class="tip__tab-title {{$loop->first?'active':''}}" data-tab="{{$game->slug}}" data-parent="best-players">{{$game->name('en')}}</div>
                    @endforeach
                </div>
                <div class="tab-content tip__tab-content-main">
                    @foreach($playersFrom as $game)
                        <div data-tabc="{{$game->slug}}" data-parent="best-players">
                            <div class="best-players__item-main">
                        @foreach($game->players()->take(5)->get()->reverse() as $player)
                                    <div class="best-players__item">
                                        <div class="best-players__pic {{$player->is_online()?'best-players__online':''}}">
                                            <i class="icon-heart1 best-players__like toggleFollowEvent {{has_like($player,'active')}}" data-type="{{$player->getMorphClass()}}" data-id="{{$player->id}}"></i>
                                            <img src="{{$player->avatar()}}" alt="{{$player->displayName()}}" onerror="this.src='/assets/img/default.jpg'">
                                        </div>
                                        <div class="best-players__content-main">
                                            <div class="best-players__title">
                                                <a href="{{$player->url()}}" class="best-players__title-name">{!! $player->blueTick()?'<i class="icon-blue-tick"></i>':'' !!} {{$player->displayName(true)}}</a>
                                                <a href="{{$player->url()}}" class="best-players__title-id">{{$player->username}}@</a>
                                            </div>
                                            <p class="best-players__content">
                                                {{$player->status()}}
                                            </p>
                                            @if(count($skills = $player->gameSkills(6)) > 0)
                                                <div class="best-players__professional">
                                                    <span>حرفه ایی در </span>
                                                    <div class="swiper rankings-game-item-professional-cat ">
                                                        <div class="swiper-wrapper">
                                                            @foreach($skills as $skill)
                                                                <div class="swiper-slide"><a href="{{$skill->url()}}">{{$skill->name('en')}}</a></div>
                                                            @endforeach
                                                        </div>
                                                        <div class="swiper-next-games"><i class="icon-arrow-side"></i></div>
                                                        <div class="swiper-prev-games"></div>
                                                        <span class="swiper-notification"></span></div>
                                                    <!-- If we need pagination -->
                                                    <div class="swiper-pagination"></div>
                                                    <!-- If we need navigation buttons -->
                                                </div>
                                            @endif
                                            <div class="best-players__more-info">
                                                <span class="best-players__info-rank"><i class="icon-chart"></i>{{$loop->iteration}}</span>
                                                <a href="{{$player->url()}}" class="best-players__see-profile">مشاهده پروفایل</a>
                                            </div>
                                        </div>
                                    </div>
                        @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @endif


    @if(!is_null($statistics))
        <div class="container container--1500">
            <div class="statistics-tournaments">
                @foreach($statistics as $stat)
                <div class="statistics-tournaments-item">
                    <div>
                        <span>{{ @$stat['title'] }}</span>
                    </div>
                    <span>{{ @$stat['count'] }}</span>
                </div>
                @endforeach
            </div>
        </div>
    @endif
    @if(!is_null($sponsors = config('app.theme.home.sponsors')) && count($sponsors) > 0)
        <div class="container container--1500">
        <div class="sponser-index">
		<span class="titr-index-sec">
			<a href=""></a>
			<span>	برخی از اسپانسرها</span>
		</span>
            <div class="swiper sponser-main">
                <div class="swiper-wrapper sponser-swiper">
                    @foreach($sponsors as $sponsor)
                        <div class="swiper-slide">
                            @if(!is_null(@$sponsor['url']))
                                <a href="{{$sponsor['url']}}" title="{{@$sponsor['name']}}">
                            @endif
                                <img src="{{@$sponsor['picture']}}" alt="{{@$sponsor['name']}}">
                            @if(!is_null(@$sponsor['url']))
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif
@endsection
@section('script')
    <script>
        tippy("[data-tippy-content]", {
            placement: "top",
            arrow: true,
            animation: "fade",
        });
        var swiper5 = new Swiper('.popular-games__slider', {
            slidesPerView: 1,
            // centeredSlides: true,
            spaceBetween: 30,
            // loop: true,
            // speed:3000,
            // autoplay:true,
            navigation: {
                nextEl: ".pop__slider .swiper-button-next",
                prevEl: ".pop__slider .swiper-button-prev",
            },
            breakpoints: {
                1700: {
                    slidesPerView: 4,
                    spaceBetween: 8,
                },
                1600: {
                    slidesPerView: 3.2,
                    spaceBetween: 30,
                },

                1500: {
                    slidesPerView: 3.3,
                    spaceBetween: 30,
                },
                1400: {
                    slidesPerView: 3.3,
                    spaceBetween: 20,
                },
                1300: {
                    slidesPerView: 3.3,
                    spaceBetween: 20,
                },
                1210: {
                    slidesPerView: 3,
                    spaceBetween: 20,
                },

                992: {
                    slidesPerView: 2.5,
                    spaceBetween: 10,
                },
                768: {
                    slidesPerView: 2,
                    spaceBetween: 5,
                },
                576: {
                    slidesPerView: 1.5,
                    spaceBetween: 5,
                },
                400: {
                    slidesPerView: 1.2,
                    spaceBetween: 5,
                },
                300: {
                    slidesPerView: 1.2,
                    spaceBetween: 5,
                },
                300: {
                    slidesPerView: 1.1,
                    spaceBetween: 5,
                },
            }
        });
    </script>
@endsection
