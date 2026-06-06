@extends('frontend.layouts.master')
@php
    /** @var \App\Models\Competition\Competition  $competition */
@endphp
@section('title',$competition->title)
@section('head')
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/mapp.min.css">
    <link rel="stylesheet" href="https://cdn.map.ir/web-sdk/1.4.2/css/fa/style.css">
    <style>
        @media (max-width: 768px) {
            .tournament__sponser-content ul li {
                flex: 0 50%;

            }

            /*.tournament__top-header-left ul li {*/
            /*flex: 0.5 10%;*/
            /*}*/
        }
    </style>
@endsection
@section('content')
    <div class="tournament">
        <div class="bg-tour-white">
            <div class="tournament__header">
                <div class="container">
                    <div class="tournament__header-top">
                        <div class="tournament__top-header-right">
                            <!--		breadcrumb-->
                            <div class="breadcrumb breadcrumb_cat-tournament">
                                <i class="icon-home2"></i>
                                <ul>
                                    <li>
                                        <a href="{{route('home')}}"
                                           title="{{config('app.name')}}">{{config('app.name')}}</a>
                                    </li>
                                    <li>
                                        <a href="{{route('competitions')}}" title="مسابقات">مسابقات</a>
                                    </li>
                                    <li class="breadcrumb__last">
                                        {{\Illuminate\Support\Str::limit($competition->title)}}
                                    </li>
                                </ul>
                            </div>
                            <!--		end-breadcrumb-->
                        </div>
                        <div class="tournament__top-header-left">
                            <ul>

                                <li class="toggleFollowEvent {{has_like($competition,'active')}}"
                                    data-type="{{$competition->getMorphClass()}}" data-id="{{$competition->id}}">


                                    @if(has_like($competition,'active'))

                                        دنبال شده

                                        ({{$likes}})
                                        <i class="icon-heart"></i>
                                    @else
                                        دنبال کردن
                                        ({{$likes}})
                                        <i class="icon-heart1"></i>

                                    @endif
                                </li>
                                <li>
                                    <a href="{{route('dashboard.tickets.create',['type'=>'report','competition_id'=>"AT{$competition->id}"])}}">
                                        گزارش
                                        <i class="icon-alert-tiangle"></i>
                                    </a>
                                </li>
                                <li class="at-code">
                                    <span>
                                    AT{{$competition->id}}
                                    </span>
                                    <i class=" icon-3line"></i>
                                </li>
                                <li class="popup-button" data-show="#embed">
                                    <span class="d-none d-md-block">
                                    کد اشتراک
                                    </span>
                                    <i class="icon-andis"></i>
                                </li>
                                <li class="share-button" data-url="{{$competition->url()}}">
                                    <span class="d-none d-md-block">
                                    اشتراک گذاری
                                    </span>
                                    <i class="icon-share"></i>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <figure class="baner-header-tournament">
                        <a href="{{$competition->url()}}" title="{{$competition->title}}">

                            {!! $banner->htmlTag('lg-banner') ?? '' !!}
                        </a>
                        <img src="{{$banner->url('lg-banner') ?? $banner }}"
                             class="baner-header-tournament__blur">
                        @if(!$competition->registrationDeadlinePassed() and $competition->status == 1)
                            <div style="right: 0;
  left: unset;
  bottom: 0;
  top: unset;
  border-radius: 30px 0 15px;" class="countdown" data-deadline="{{ $competition->registration_deadline ?? '' }}">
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
                    </figure>
                </div>

            </div>
            <div class="container" id="tournament-information">
                <div class="tournament__top-head-award">
                    <div class="tournament__top-head-award-right">
                        <span>
                            {!! $competition->is_online?'<i class="icon-wifi"></i>آنلاین':'حضوری' !!}
                        </span>
                        <h2>{{$competition->title}}
                        </h2>
                    </div>
                    <div style="font-size: 16px;
  font-weight: bold;">
                        {{$competition->views_count}}
                        <i class="fa fa-eye"></i>
                    </div>

                @if(($prize = $competition->allPrizes()) > 0)
                        <div class="tournament__top-head-award-left">
                            <ins>{{$prize}}<em>تومــان</em></ins>
                            <div class="tournament__top-head-award-left-jayeze">
                                <i class="icon-rank-front"></i>
                                <em>جایزه</em>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="tournament__sponser">
                    {{--<div class="tournament__sponser-top">
                        <em>Sponser
                            <span>بانک سامان</span>
                        </em>
                    </div>--}}
                    <div class="tournament__sponser-content">
                        <ul style="flex-wrap: wrap;row-gap: 25px;">
                            <li>
					<span>
						<i class="icon-user1"></i>
						شرکت کننده ها
					</span>
                                <em>
                                    <ins>
                                        @if(($filled = $competition->filledCapacity()) > 0)
                                            {{$competition->filledCapacity()}} / {{$competition->capacity}}
                                            <b>نفر</b>
                                        @else
                                            <b>ظرفیت خالی</b>
                                        @endif
                                    </ins>
                                </em>
                            </li>
                            <li>
							<span>
						<i class="icon-target"></i>
						بازی
					</span>
                                <em><a href="{{$game->url()}}">{{$game->name('fa')}}</a></em>
                            </li>
                            <li>
							<span>
						<i class="icon-fork2"></i>
						نوع بازی
					</span>
                                <em>{{$competition->type()->get('name')}}</em>
                            </li>
                            <li>
							<span>
						<i class="icon-layers"></i>
						دسته بندی
					</span>
                                <em>
                                    @foreach($categories as $category)
                                        {{$category->name.(!$loop->last?' ، ':'')}}
                                    @endforeach
                                </em>
                            </li>
                            <li>
                                <span>
                                    <i class="icon-clock"></i>
                                زمان ساخت
                                </span>
                                <em>
                                    {{verta($competition->created_at)->format('Y.n.j H:i')}}
                                </em>
                            </li>
                            <li>
                                <span>
                                    <i class="icon-clock"></i>
                                زمان شروع
                                </span>
                                <em>
                                    {{verta($competition->start_at)->format('Y.n.j H:i')}}
                                </em>
                            </li>
                            <li>
							<span>
						<i class="fa fa-credit-card"></i>
					 ورودی
					</span>
                                <em>
                                    <ins>
                                        @if(($entry = $competition->entry_price) > 0)
                                            {{number_format($entry)}}
                                            <b>تومان</b>
                                        @else
                                            <b>رایگان</b>
                                        @endif
                                    </ins>
                                </em>
                            </li>
                            <li>
                                <span><i class="icon-box"></i>پلتفرم</span>
                                <em>
                                    @if(count($consoles) > 0)
                                        @foreach($consoles as $console)
                                            {{$console->name('fa').(!$loop->last?' ، ':'')}}
                                        @endforeach
                                    @else
                                        آزاد
                                    @endif
                                </em>
                            </li>
                            <li>
                                <span>
                                    <i class="icon-alert-circle"></i>
                                    سطح مسابقه
                                </span>
                                <em>{{$competition->level()}}</em>
                            </li>
                        </ul>
                        <div class="tournament__sponser-content-left">
                            <div class="tournament__sponser-content-left-text">
                                <h5>گردآورنده</h5>
                                <span>
{{--                                    <em>{{@$creator->type()['name']}}</em>--}}
                                    <a class="displayName" href="{{$creator->url()}}"
                                       title="{{$creator->displayName()}}">{!! $creator->blueTick()?'<i class="icon-blue-tick"></i>':'' !!}{{$creator->displayName(true)}}</a>
					            </span>
                            </div>
                            <a href="{{$creator->url()}}"><img src="{{$creator->avatar()}}"
                                                               onerror="this.src='/assets/img/default.jpg'"></a>
                        </div>
                    </div>
                </div>
                <div class="tournament__infor">
                    <div class="tournament__infor-right">
                        @if(!(bool)$competition->is_online)
                            <img src="{{asset('assets/img/mapp-tournament.png')}}">
                        @endif
                        <ul>
                            @if(!(bool)$competition->is_online && $location = $competition->getLocation())
                                <li>محل برگزاری مسابقه :<span>{{@$location['fullAddress']}}</span></li>
                            @endif
                            @if(count($supportPhones) > 0)
                                <li>شماره پشتیبانی و فنی :
                                    @foreach($supportPhones as $phone)
                                        <a href="tel:{{$phone->value}}"
                                           title="تلفن پشتیبان مسابقه">{{$phone->value}}</a>
                                    @endforeach
                                </li>
                            @endif                                @if(count($supportEmails) > 0)
                                <li>ایمیل :
                                    @foreach($supportEmails as $email)
                                        <a href="mailto:{{$email->value}}"
                                           title="ایمیل پشتیبان مسابقه">{{$email->value}}</a>
                                    @endforeach
                                </li>
                            @endif
                        </ul>
                    </div>
                    <div class="tournament__infor-left">
                        <a class="chat" href="{{$creator->chatUrl()}}"><i class="icon-massage2"></i>ارسال پیام برای
                            برگزار کننده </a>
                        <ul>
                            <li><a href="https://t.me/share/url?url={{$competition->url()}}"
                                   title="اشتراک گذاری در تلگرام"><i class="icon-telegram"></i></a></li>
                            <li><a href="https://wa.me/?text={{$competition->url()}}" title="اشتراک گذاری در واتس اپ"><i
                                            class="icon-whatsapp"></i></a></li>
                            <li><a href="https://twitter.com/intent/tweet?url={{$competition->url()}}"
                                   title="اشتراک گذاری در تویتر"><i class="icon-twitter"></i></a></li>
                            <li><a href="https://www.linkedin.com/shareArticle?mini=true&url={{$competition->url()}}"
                                   title="اشتراک گذاری در لینکدین"><i class="icon-linkedin"></i></a></li>
                            <li><a href="https://www.facebook.com/sharer/sharer.php?u={{$competition->url()}}"
                                   title="اشتراک گذاری در فیسبوک"><i class="icon-facebook"></i></a></li>
                        </ul>
                    </div>
                </div>
                @if(!(bool)$competition->is_online)
                    <div class="tournament__map" id="map" data-latitude="{{@$location['latitude']}}"
                         data-longitude="{{@$location['longitude']}}"></div>
                @endif

                <div class="tournament__register-race">
                    <div class="tournament__register-race-right">
                        @if($competition->is_fake)
                            <span></span>

                        @else
                        @switch($competition->status)
                            @case(1)
                            @if($competition->registrationDeadlinePassed())

                                <img style="width: 70px" src="{{asset('assets/img/deadline.png')}}">
                                <span>پایان مهلت ثبت نام</span>
                            @elseif(!$competition->remainingCapacity() > 0)
                                <img style="width: 75px" src="{{asset('assets/img/filled.png')}}">
                                <span>ظرفیت ثبت نام تکمیل شد !</span>
                            @else
                                <img src="{{asset('assets/img/racing_hat_.png')}}">
                                <span>این مسابقه ثبت نام باز دارد !</span>
                            @endif
                            @break
                            @case(2)
                            <img style="width: 80px" src="{{asset('assets/img/break.png')}}">
                            <span>زنگ تفریح</span>
                            @break
                            @case(3)
                            <img style="width: 70px" src="{{asset('assets/img/running.png')}}">
                            <span>در حال برگزاری</span>
                            @break
                            @case(4)
                            <img style="width: 70px" src="{{asset('assets/img/end.png')}}">
                            <span>مسابقه پایان یافته است</span>
                            @break
                            @case(5)
                            <img style="width: 75px" src="{{asset('assets/img/canceled.png')}}">
                            <span>لغو شده</span>
                            @break
                        @endswitch
                            @endif

                    </div>
                    @if(!$competition->is_fake)

                    @if($competition->participants()->where('participant_id',auth()->id())->doesntExist())
                    @if($competition->status == 1 and $competition->remainingCapacity() > 0 and !$competition->registrationDeadlinePassed())
                        <em class="register-button popup-button" data-show="#register">بریم برای ثبت نام<i
                                    class="icon-arr-left-bold"></i></em>
                    @endif
                        @elseif(isset($competition->retryChances()?->value))
                            @if($competition->checkRetries() < count(json_decode($competition->retryChances()->value))+1)
                                <em class="register-button popup-button" data-show="#register">خرید سهمیه اضافه<i
                                            class="icon-arr-left-bold"></i></em>
                                @else
                            <em class="register-button popup-button text-secondary" style="cursor: not-allowed">قبلا ثبت نام کردید</em>

                        @endif
@else
                        <em class="register-button popup-button text-secondary" style="cursor: not-allowed">قبلا ثبت نام کردید</em>

                    @endif
                        @else
                        <em class="fake-button popup-button text-secondary" data-show="#fake">مسابقه غیر رسمی است.</em>

                    @endif
                </div>

            </div>
        </div>
        <div class="container">
            @include('frontend.layouts.tournament')
            <div class="similar-competitions-tournoment">
                <div class="similar-competitions-tournoment__header">
                    <span>
                        <i class="icon-reload"></i>
                        مسابقات مشابه و پیشنهادی
                    </span>
                    <a href="{{route('competitions')}}">
                        مشاهده بیشتر
                        <i class="icon-arr-left-bold"></i>
                    </a>
                </div>
                <div class="row p28">
                    @foreach($suggestions as $suggested)
                        <div class="col-xl-6 col-lg-8 col-md-12 col-24">
                            <div class="competitions-item competitions-item--@@games-modifier">
                                <a href="{{$suggested->url()}}"><img class="competitions-item__img"
                                                                     src="{{$suggested->thumbnail('sm-thumb')}}"
                                                                     alt="{{$suggested->title}}"></a>
                                <div class="competitions-item__des">
                                    <div class="competitions-item__shadow">
                                        <div class="competitions-item__title">
                                            <a href="{{$suggested->creator()->url()}}">
                                                <img src="{{$suggested->creator()->avatar()}}"
                                                     alt="{{$suggested->creator()->displayName()}}"
                                                     onerror="this.src='/assets/img/default.jpg'">
                                            </a>
                                            <div>
                                                <h3><a href="{{$suggested->url()}}">{{$suggested->title}}</a></h3>
                                                <a href="{{$suggested->creator()->url()}}"
                                                   class="creator">{{$suggested->creator()->displayName(true)}}</a>
                                            </div>
                                        </div>
                                        <ul class="competitions-item__specifications">
                                            <li>
                                                <span>بازی</span>
                                                <a href="{{$suggested->game()->url()}}">{{$suggested->game()->name()}}</a>
                                            </li>
                                            <li>
                                                <span>سطح</span>
                                                <span>{{$suggested->level()}}</span>
                                            </li>
                                            <li>
                                                <span>نوع بازی</span>
                                                <span>{{$suggested->type()->get('name')}}</span>
                                            </li>
                                            <li>
                                                <span>تاریخ شروع</span>
                                                <span>{{verta($suggested->start_at)->format('Y.n.j')}}</span>
                                            </li>
                                        </ul>
                                        <div class="competitions-item__capacity">
                                            <div>
                                                <span>ظرفیت کلی   :</span>
                                                <span>{{$suggested->capacity}} نفر</span>
                                            </div>
                                            <div>
                                                <span>باقی مانده   :</span>
                                                <span>{{$suggested->remainingCapacity()}} نفر</span>
                                            </div>
                                        </div>
                                        @if($suggested->is_online)
                                            <div class="competitions-item__address-custom">
                                                <span class="competitions-item__address-custom__status">آنلاین</span>
                                                <div>
                                                    <span>{{ $suggested->province() != null ? $suggested->province()->name : '' }} </span>
                                                    <span>{{ $suggested->city() != null ? $suggested->city()->name : '' }} </span>
                                                </div>
                                            </div>
                                        @else
                                            <div class="competitions-item__address">
                                                <div class="tip__slider-content-loc" style="width:90%">
                                                    <span>{{ $suggested->province() != null ? $suggested->province()->name : '' }} </span>
                                                    <address style="max-width:65%" class="tip__slider-content-loc-addr">
                                                        {{$suggested->address}}</address>
                                                </div>
                                                <i class="icon-map-mark"></i>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="competitions-item__award">
                                        <div>
                                            <span>جایزه :</span>
                                            @if(($prize = $suggested->allPrizes()) > 0)
                                                <ins>{{$prize}}</ins>
                                                <span>تومان</span>
                                            @else
                                                <span>ندارد</span>
                                            @endif
                                        </div>
                                        <div>
                                            <span>ورودی :</span>
                                            @if(($price = $suggested->entry_price) == 0)
                                                <span>رایگان</span>
                                            @else
                                                <ins>{{number_format($price)}}</ins>
                                                <span>تومان</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="competitions-item__notify">
                                        @if(has_like($suggested,'active'))
                                            <a class="heart-active toggleFollowEvent"
                                               data-type="{{$suggested->getMorphClass()}}" data-id="{{$suggested->id}}">دنبال
                                                شده</a>
                                        @else
                                            <a class="heart toggleFollowEvent"
                                               data-type="{{$suggested->getMorphClass()}}" data-id="{{$suggested->id}}">دنبال
                                                کردن</a>

                                        @endif
                                        <a href="{{$suggested->url()}}">

                                            @if($suggested->status==1 and $suggested->registrationDeadlinePassed())
                                                در انتظار شروع
                                            @else
                                                {{$suggested->status()['name']}}
                                            @endif

                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection