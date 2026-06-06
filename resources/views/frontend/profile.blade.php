@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.layouts.master')
@section('title',"کاربر {$user->displayName(false)}")
@section('content')
    <style xmlns="http://www.w3.org/1999/html">

        .userInput-tags{
            background-color: #eef5fd;
        }
        .mention-list {
            list-style: none;
            padding: 0;
            margin: 0;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #fff;
            position: absolute;
            max-width: 10%;
            width: 10%;
            z-index: 1000;
        }

        .mention-list li {
            display: flex;
            align-items: center;
            padding: 8px;
            cursor: pointer;
            border-bottom: 1px solid #f1f1f1;
        }

        .mention-list li:last-child {
            border-bottom: none;
        }

        .mention-list li:hover {
            background-color: #f0f8ff;
        }

        .mention-list .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 10px;
            flex-shrink: 0;
        }

        .mention-list .avatar img {
            width: 100%;
            height: auto;
            display: block;
        }

        .mention-list .info {
            display: flex;
            flex-direction: column;
        }

        .mention-list .name {
            font-weight: bold;
            color: #333;
        }

        .mention-list .username {
            font-size: 12px;
            color: #777;
        }

        .mention-list .type {
            font-size: 12px;
            color: #888;
            margin-top: 4px;
        }


        .tag {
            font-size: .75rem;
            color: #fff;
            border-radius: 0;
            padding: 0 .5rem;
            line-height: 2em;
            display: inline-flex;
            cursor: default;
            font-weight: 400;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

    </style>
    <section class="profile">
        <div class="container">
            <div class="profile__baner {{auth()->check() && auth()->id() == $user->id?'uploadable':''}}">
                {!! $user->banner()->htmlTag('lg-banner') !!}
                @if(auth()->check() && auth()->id() == $user->id)
                    <form onsubmit="ajaxForm(this)" data-action="upload-banner"
                          action="{{route('users.profile.action',$user->username)}}" method="POST">
                        @csrf
                        <div class="profile__baner-edit-img">
                            <input name="banner" type="file" id="upload-banner">
                            <label for="upload-banner">
                                <i class="icon-camera" style="color: rgba(30, 35, 40, 0.9);"></i>
                            </label>
                        </div>
                    </form>
                @endif
            </div>
            <div class="profile__profile-info">
                <div class="profile__profile-info-right" style="max-width: 70%">
                    <div class="profile__profile-info-right-t">
                        <i class="icon-message2"></i>
                        <span>استاتوس </span>
                        <em class="overflow-hidden pl-2 text-justify" title="{{$user->status()}}">{{Str::limit($user->status(), 255)}}</em>
                    </div>
                    <div class="profile__profile-info-right-b">
                        <div class="profile__profile-users-count">
                            <span>{{$user->countFollowers()}}</span>
                            <em>دنبال کننده</em>
                        </div>
                        <div class="profile__profile-users-count">
                            <span>{{$user->countFollowings()}}</span>
                            <em>دنبال شونده</em>
                        </div>
                        <div class="profile__profile-update d-none d-md-flex">
                            <span>آخرین آپدیت</span>
                            <em>{{$user->lastSeen()}}</em>
                        </div>
                        <div class="profile__profile-update d-none d-md-flex">
                            <span> عضویت</span>
                            <em>{{verta($user->created_at)->format('l j %B Y')}} </em>
                        </div>
                    </div>
                </div>
                <div class="profile__profile-info-center">
                    <div class="profile__profile-info-center-img">
                        @if(auth()->check() && auth()->id() == $user->id)
                            <form onsubmit="ajaxForm(this)" data-action="upload-avatar"
                                  action="{{route('users.profile.action',$user->username)}}" method="POST">
                                <input name="avatar" type="file" id="avatarchooser">
                            </form>
                        @endif
                        <label for="avatarchooser" id="avat-img">
                            <img class="{{auth()->check() && auth()->id() == $user->id?'uploadable':''}}"
                                 src="{{$user->avatar('small')}}" alt="{{$user->displayName(false)}}" onerror="this.src='/assets/img/default.jpg'">
                            <div class="profile__profile-info-center-blur">
                                <img src="{{$user->avatar('small')}}" alt="{{$user->displayName(false)}}">
                            </div>
                        </label>
                        @if($user->is_online())
                            <i class="profile__online-mode"></i>
                        @endif
                    </div>
                    <div class="profile__profile-info-center-name">
                        <i class="icon-check-star"></i>
                        {!! $user->blueTick()?'<i class="icon-blue-tick"></i>':'' !!} {{$user->displayName()}}
                    </div>
                    <span>{{$user->username()}}</span>
                </div>
                <div class="profile__profile-info-left">
                    @if($socials->count() > 0)
                        <div class="profile__profile-info-social d-none d-md-flex">
                            <ul>
                                @foreach($socials as $social)
                                    <li>
                                        <a href="{{@$social['profileUrl']}}" title="">{!! @$social['icon'] !!}</a>
                                    </li>
                                @endforeach
                            </ul>
                            <span>شبکه های اجتماعی</span>
                        </div>
                    @endif
                    @if(auth()->check() && (auth()->user()->id != $user->id))
                        <div class="profile__profile-fav  "
                             data-type="{{$user->getMorphClass()}}" data-id="{{$user->id}}">

                            @if(auth()->user()->isOnYourBlockList($user->id))

                                <a href="{{ route('unblock.user',$user->id) }}">
                                    <i class="icon-remove-circle d-block"></i>

                                    <span>آنبلاک</span>
                                </a>
                            @else
                                <a href="{{ route('block.user',$user->id) }}">
                                    <i class="icon-remove-circle d-block"></i>

                                    <span>بلاک</span>
                                </a>

                            @endif
                        </div>
                    @endif

                    @if(auth()->check() && (auth()->user()->id != $user->id))
                        <x-profile.report-btn :user="$user"  />
                    @endif

                    @if(auth()->user()->id ?? 0  != ($user->id))
                        <div class="profile__profile-fav toggleFollowEvent {{has_like($user,'active')}}"
                             data-type="{{$user->getMorphClass()}}" data-id="{{$user->id}}">
                            @if(has_like($user,'active'))
                                <i class="icon-heart"></i>
                                <span id="follow_text" > دنبال شده</span>
                            @else
                                <i class="icon-heart1"></i>
                                <span id="follow_text" > دنبال کن</span>
                            @endif
                        </div>
                        <a href="{{$user->chatUrl()}}" class="profile__profile-info-msg">
                            <i class="icon-message2"></i>
                            <span>ارسال پیام</span>
                        </a>
                    @endif


                </div>

            </div>
            <div class="profile__tab-contents">
                <div data-tabindex="game-infos" class="profile__profile-game-infos">
                    <div class="tab-title profile__tab-title">
                        <div data-tab="competitions" data-parent="game-infos" class="profile__tab-ttl ">مسابقات
                            شرکت کرده
                        </div>
                        <div data-tab="review" data-parent="game-infos" class="profile__tab-ttl ">مرور کلی</div>
                        <div active data-tab="biography" data-parent="game-infos" class="profile__tab-ttl active">بیوگرافی</div>

                        <div data-tab="made" data-parent="game-infos" class="profile__tab-ttl"> مسابقات ساخته شده</div>
                        <div data-tab="wall" data-parent="game-infos" class="profile__tab-ttl">دیوار</div>

                    </div>
                    <div class="tab-content profile__tab-content">
                        <!--tab 1 مرور کلی-->
                        <div data-tabc="review" data-parent="game-infos">

                            @if( $isPrivate  )
                                <div class="profile__login">
                                    <span>پروفایل این کاربر خصوصی است برای مشاهده پروفایل باید دنبال کننده این شخص باشید</span>
                                    <a class="toggleFollowEvent " href="#" data-type="{{$user->getMorphClass()}}" data-id="{{$user->id}}">
                                        دنبال کنید
                                        <i class="icon-arr-left-border"></i>
                                    </a>
                                </div>

                            @else
                                <div class="profile__infos">
                                    <div class="row p40">
                                        <div class="col-xl-6">
                                            <div class="profile__info-item">
                                                <span>{{$user->competitions()->count()}}</span>
                                                <em>مجموع مسابقات ساخته شده</em>
                                            </div>
                                        </div>
                                        <div class="col-xl-6">
                                            <div class="profile__info-item">
                                                <span>{{$user->participatedCompetitions()->count()}}</span>
                                                <em>کل مسابقات شرکت کرده</em>
                                            </div>
                                        </div>
                                        <div class="col-xl-6">
                                            <div class="profile__info-item">
                                                <span>{{$user->countParticipators()}}</span>
                                                <em>مجموعه افراد که در مسابقات شرکت کردند</em>
                                            </div>
                                        </div>
                                        <div class="col-xl-6">
                                            <div class="profile__info-item">
                                                <span>{{$numberOfWins}}</span>
                                                <em>مجموعه بردهای مسابقاتی</em>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!--rank-->
                                <div class="profile__ranking">
                                    <div class="row p40">
                                        @foreach($winningMedals as $medal)
                                            <div class="col-xl-6">
                                                <div class="profile__rank-item">
                                                    <div class="profile__rank-item-img">
                                                        <div class="results_beraket">
                                                            <div class="results_beraket__top-left">
                                                                <div class="profile__img">
                                                                    <figure><img
                                                                                src="{{$medal->participant->participant->avatar('xs')}}"
                                                                                alt="{{$medal->participant->displayName(false)}}" onerror="this.src='/assets/img/default.jpg'">
                                                                    </figure>
                                                                    <span class="profile__img-rate icon-rank-back2 rate-{{$medal->participant->placement}}">
														        <span class="rate__icon icon-rank-front">
                                                                   <span
                                                                           class="rate__number"><em>{{$medal->participant->placement}}</em></span>
                                                                </span>
                                                            </span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="profile__rank-item-footer">
                                                        <div class="profile__rank-right">
                                                            <span>{{$medal->participant->score()}}</span>
                                                            <em>
                                                                به رتبه
                                                                <b> {{$medal->participant->placement()}}</b>
                                                                دست یافت
                                                            </em>
                                                        </div>
                                                        <a href="{{$medal->competition->url()}}"
                                                           title="{{$medal->competition->title}}">
                                                            <i class="icon-arr-left-border"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                            @endif


                        </div>
                        <!--..tab 1 مرور کلی-->

                        <!--tab 2  مسابقات شزکت کرده-->
                        <div data-tabc="competitions" data-parent="game-infos">
                            @if( $isPrivate  )
                                <div class="profile__login">
                                    <span>پروفایل این کاربر خصوصی است برای مشاهده پروفایل باید دنبال کننده این شخص باشید</span>
                                    <a class="toggleFollowEvent " href="#" data-type="{{$user->getMorphClass()}}" data-id="{{$user->id}}">
                                        دنبال کنید
                                        <i class="icon-arr-left-border"></i>
                                    </a>
                                </div>

                            @else

                                <div class="row p28">
                                    @if(($userParticipations = $user->participatedCompetitions)->isNotEmpty())
                                        @foreach($userParticipations as $competition)
                                            <div class="col-xl-6 col-lg-8 col-md-12 col-24">
                                                <div class="competitions-item competitions-item--@@games-modifier">
                                                    <a href="{{$competition->url()}}">
                                                    <img class="competitions-item__img"
                                                         src="{{$competition->thumbnail()}}" alt="">
                                                    </a>
                                                    <div class="competitions-item__des">

                                                        <div class="competitions-item__shadow">

                                                            <div class="competitions-item__title">
                                                                <img src="{{$competition->creator()->avatar()}}"
                                                                     alt="">
                                                                <div>
                                                                    <h3><a href="{{$competition->url()}}">{{ $competition->title }}</a></h3>
                                                                    <span>{{ $competition->slug }}</span>
                                                                </div>
                                                            </div>
                                                            <ul class="competitions-item__specifications">
                                                                <li>
                                                                    <span>بازی</span>
                                                                    <a href="{{$competition->game()->url()}}">{{$competition->game()->name()}}</a>
                                                                </li>
                                                                <li>
                                                                    <span>سطح</span>
                                                                    <span>{{ $competition->level() }}</span>
                                                                </li>
                                                                <li>
                                                                    <span>نوع بازی</span>
                                                                    <span>{{$competition->type()->get('name')}}</span>
                                                                </li>
                                                                <li>
                                                                    <span>تاریخ شروع</span>
                                                                    <span>{{ jdate($competition->start_at)->format('Y.m.d') }}</span>
                                                                </li>
                                                            </ul>
                                                            <div class="competitions-item__capacity">
                                                                <div>
                                                                    <span>ظرفیت   :</span>
                                                                    <span>{{ $competition->capacity }} نفر </span>
                                                                </div>
                                                                <div>
                                                                    <span>باقی مانده   :</span>
                                                                    <span>{{ $competition->remainingCapacity() }} نفر </span>
                                                                </div>
                                                            </div>
                                                            @if($competition->is_online)
                                                                <div class="competitions-item__address-custom">
                                                                    <span class="competitions-item__address-custom__status">آنلاین </span>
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
                                                                            {{ $competition->address }}
                                                                        </address>
                                                                    </div>
                                                                    <i class="icon-map-mark"></i>
                                                                </div>

                                                            @endif

                                                        </div>
                                                        <div class="competitions-item__award">

                                                            <div>
                                                                <span>جایزه :</span>
                                                                @if($competition->allPrizes())
                                                                    <ins>{{ $competition->allPrizes() }}</ins>
                                                                    <span>تومان</span>
                                                                @else
                                                                    بدون جایزه
                                                                @endif

                                                            </div>

                                                            <div>
                                                                <span>ورودی :</span>
                                                                <ins>{{ number_format($competition->entry_price) }}</ins>
                                                                <span>تومان</span>
                                                            </div>

                                                        </div>
                                                        <div class="competitions-item__notify">
                                                            @if(has_like($competition,'active'))
                                                                <a class="heart-active toggleFollowEvent" data-type="{{$competition->getMorphClass()}}" data-id="{{$competition->id}}">دنبال شده</a>
                                                            @else
                                                                <a class="heart toggleFollowEvent" data-type="{{$competition->getMorphClass()}}" data-id="{{$competition->id}}">دنبال کردن</a>

                                                            @endif
                                                            <a href={{$competition->url()}}>{{$competition->status()['name']}}</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="profile__empty-box">کاربر در مسابقه ای حضور نداشته</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <!--..tab 2 مسابقات شزکت کرده-->

                        <!--tab 3  مسابقات ساخته شده-->
                        <div data-tabc="made" data-parent="game-infos">
                            @if( $isPrivate  )
                                <div class="profile__login">
                                    <span>پروفایل این کاربر خصوصی است برای مشاهده پروفایل باید دنبال کننده این شخص باشید</span>
                                    <a class="toggleFollowEvent " href="#" data-type="{{$user->getMorphClass()}}" data-id="{{$user->id}}">
                                        دنبال کنید
                                        <i class="icon-arr-left-border"></i>
                                    </a>
                                </div>

                            @else

                                <div class="row p28">
                                    @if(($userCompetitions = $user->competitions)->isNotEmpty())
                                        @foreach($userCompetitions as $competition)
                                            <div class="col-xl-6 col-lg-8 col-md-12 col-24">
                                                <div class="competitions-item competitions-item--@@games-modifier">
                                                    <a href="{{$competition->url()}}">
                                                    <img class="competitions-item__img"
                                                         src="{{$competition->thumbnail()}}" alt="">
                                                    </a>
                                                    <div class="competitions-item__des">

                                                        <div class="competitions-item__shadow">

                                                            <div class="competitions-item__title">
                                                                <img src="{{$competition->creator()->avatar()}}"
                                                                     alt="">
                                                                <div>
                                                                    <h3><a href="{{$competition->url()}}">{{ $competition->title }}</a></h3>
                                                                    <span>{{ $competition->slug }}</span>
                                                                </div>
                                                            </div>
                                                            <ul class="competitions-item__specifications">
                                                                <li>
                                                                    <span>بازی</span>
                                                                    <a href="{{$competition->game()->url()}}">{{$competition->game()->name()}}</a>
                                                                </li>
                                                                <li>
                                                                    <span>سطح</span>
                                                                    <span>{{ $competition->level() }}</span>
                                                                </li>
                                                                <li>
                                                                    <span>نوع بازی</span>
                                                                    <span>{{$competition->type()->get('name')}}</span>
                                                                </li>
                                                                <li>
                                                                    <span>تاریخ شروع</span>
                                                                    <span>{{ jdate($competition->start_at)->format('Y.m.d') }}</span>
                                                                </li>
                                                            </ul>
                                                            <div class="competitions-item__capacity">
                                                                <div>
                                                                    <span>ظرفیت   :</span>
                                                                    <span>{{ $competition->capacity }} نفر </span>
                                                                </div>
                                                                <div>
                                                                    <span>باقی مانده   :</span>
                                                                    <span>{{ $competition->remainingCapacity() }} نفر </span>
                                                                </div>
                                                            </div>
                                                            @if($competition->is_online)
                                                                <div class="competitions-item__address-custom">
                                                                    <span class="competitions-item__address-custom__status">آنلاین </span>
                                                                    <div>
                                                                        <span>{{ $competition->province() != null ? $competition->province()->name : '' }} </span>
                                                                        <span>{{ $competition->city() != null ? $competition->city()->name : '' }} </span>
                                                                    </div>
                                                                </div>
                                                            @else
                                                                <div class="competitions-item__address">
                                                                    <div>
                                                                        <span>{{ $competition->province() != null ? $competition->province()->name : '' }} </span>
                                                                        <span>{{ $competition->address }}</span>
                                                                    </div>
                                                                    <i class="icon-map-mark"></i>
                                                                </div>
                                                            @endif
                                                        </div>
                                                        <div class="competitions-item__award">
                                                            <div>
                                                                <span>جایزه :</span>
                                                                @if($competition->allPrizes())
                                                                    <ins>{{ $competition->allPrizes() }}</ins>
                                                                    <span>تومان</span>
                                                                @else
                                                                    بدون جایزه
                                                                @endif
                                                            </div>
                                                            <div>
                                                                <span>ورودی :</span>
                                                                <ins>{{ number_format($competition->entry_price) }}</ins>
                                                                <span>تومان</span>
                                                            </div>
                                                        </div>
                                                        <div class="competitions-item__notify">
                                                            @if(has_like($competition,'active'))
                                                                <a class="heart-active" href="">دنبال شده</a>
                                                            @else
                                                                <a class="heart" href="">دنبال کردن</a>

                                                            @endif
                                                                <a href={{$competition->url()}}>{{$competition->status()['name']}}</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="profile__empty-box">مسابقه ای توسط کاربر ایجاد نشده است</span>
                                    @endif
                                </div>

                            @endif
                        </div>
                        <!--..tab 3 مسابقات ساخته شده-->


                        <!--tab 4 دیوار-->
                        <div data-tabc="wall" data-parent="game-infos">
                            @if( $isPrivate  )
                                <div class="profile__login">
                                    <span>پروفایل این کاربر خصوصی است برای مشاهده پروفایل باید دنبال کننده این شخص باشید</span>
                                    <a class="toggleFollowEvent " href="#" data-type="{{$user->getMorphClass()}}" data-id="{{$user->id}}">
                                        دنبال کنید
                                        <i class="icon-arr-left-border"></i>
                                    </a>
                                </div>

                            @else
                                @if( auth()->check() )
                                    <div id="tweet" class="profile__post-type">
                                        <div class="profile__post-type-title">
                                            <div class="profile__post-type-title-r">
                                                <figure>
                                                    <img src="{{auth()->user()->avatar()}}"
                                                         alt="{{auth()->user()->displayName(false)}}"
                                                         title="{{auth()->user()->displayName(false)}}" onerror="this.src='/assets/img/default.jpg'">
                                                </figure>
                                                <div class="profile__post-type-title-txt">
                                                    <span>{{auth()->user()->displayName(true)}} بنویس</span>
                                                    <em>بر روی پروفایل {{$user->displayName(true)}} پستی ارسال نمایید</em>
                                                </div>
                                            </div>
                                            <b class="tweet-details"></b>
                                        </div>
                                        <div class="profile__post-types-content">
                                            <span class="mx-auto">نوع پست مورد نظرتان را انتخاب کنید</span>
                                            <div class="profile__post-types">
                                                <div class="row p28 justify-content-center">
                                                    <div class="col-6" style="max-width: 250px">
                                                        <span data-tab="text" class="profile__post-types-item">
                                                            <i class="icon-text"></i>
                                                            <em>پست متنی</em>
                                                        </span>
                                                    </div>
                                                    <div class="col-6" style="max-width: 250px">
                                                        <span data-tab="photo" class="profile__post-types-item">
                                                            <i class="icon-camera"></i>
                                                            <em>پست عکس</em>
                                                        </span>
                                                    </div>
                                                    <div class="col-6" style="max-width: 250px">
                                                        <span data-tab="video" class="profile__post-types-item">
                                                            <i class="icon-video-pl"></i>
                                                            <em>پست ویدیویی</em>
                                                        </span>
                                                    </div>
                                                    <div class="col-6" style="max-width: 250px">
                                                        <span data-tab="audio" class="profile__post-types-item">
                                                            <i class="icon-music"></i>
                                                            <em>پست صوتی</em>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!--uploader-->
                                    <div class="profile__content-items">
                                        <div data-tabindex="media_types" class="profile__tab-contents-types">


                                            @include("frontend.layouts.tweets.submitTypes.TweetTypes")


                                            <div class="profile__content-items-foot">

                                                <button  type="submit" class="submit-button profile__send-post">
                                                    ارسال پست <span>بر روی دیوار</span>
                                                </button>
                                                <div class="tab-title profile__types-tab-title">
                                                    <div data-tab="text" data-parent="media_types"
                                                         class="profile__types-tab-ttl">
                                                        <i class="icon-text"></i>
                                                    </div>
                                                    <div data-tab="audio" data-parent="media_types"
                                                         class="profile__types-tab-ttl">
                                                        <i class="icon-music"></i>
                                                    </div>
                                                    <div data-tab="photo" data-parent="media_types"
                                                         class="profile__types-tab-ttl">
                                                        <i class="icon-camera"></i>
                                                    </div>
                                                    <div data-tab="video" data-parent="media_types"
                                                         class="profile__types-tab-ttl">
                                                        <i class="icon-video-pl"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!--enduploader-->
                                @else
                                    <div class="profile__login">
                                        <span>ثبت پست روی دیوار کاربر تنها برای کاربران عضو قابل مشاهده است</span>
                                        <a href="{{route('login')}}" title="ورود">ورود به حساب کاربری
                                            <i class="icon-arr-left-border"></i>
                                        </a>
                                    </div>

                                @endif
                                @if(count((array)@$tweets['renderedData']) > 0)

                                    {{-- Print Rendered HTML Data --}}
                                    @foreach($tweets['renderedData'] as $data)
                                        <div class="isParent" data-cmid="{{$data['tweetID']}}">

                                            {!! $data['html'] !!}

                                            @if(isset($data['replies']) && count($data['replies']) > 0)
                                                <div class="replies-container">
                                                    <p>{{count($data['replies'])}}</p>
                                                    @include('frontend.layouts.tweets.replies', ['replies' => $data['replies']])
                                                </div>
                                            @endif

                                        </div>
                                        {{-- نمایش Replies --}}




                                    @endforeach



                                    <div class="loding-cat-tournament">
                                        <div class="circle circle-1"></div>
                                        <div class="circle circle-2"></div>
                                        <div class="circle circle-3"></div>
                                    </div>
                                    @if(@$tweets['hasMore'])
                                        <span data-page="2" data-action="tweets" onclick="actions(this)"
                                              class="cat-tournament__content-see-more">مشاهده بیشتر</span>
                                    @endif
                                @else
                                <!-- View post-->
                                    <div class="profile__post no_post">
                                        @if(auth()->check())
                                            <a href="#tweet">
                                                ارسال پست <span>بر روی دیوار</span>
                                            </a>
                                        @endif
                                        <em>هنوز پستی منتشر نشده است</em>
                                    </div>
                                @endif



                            @endif

                        </div>


                        <div data-tabc="biography" data-parent="game-infos">
                            <div class="row p28 justify-content-center" style="font-weight: bold;padding: 0 23px">
                                <section class="col-lg-24 text-center mb-5">
                                    <p>
                                        {{ $user->biography() }}
                                    </p>
                                </section>
                                <section class="best-game col-lg-24">
                                    <div class="best-game__header">
                                        <span>
                                            <i class="icon-ball"></i>
                                            آیدی  پلتفرم‌های گیمینگ من
                                        </span>
                                    </div>
                                    <div class="swiper best-game-swiper-profile">
                                        <div class="swiper-wrapper game-ids ">
                                            @foreach(( $profileGames ?? []) as $profileGame)
                                                <div class="p-3 best-game-slide-item"
                                                     style="height: 33.6px; margin-bottom: 11px;">
                                                    <span>{{$profileGame->account_name}}</span>

                                                        <?php if (isset($profileGame->console->name)): ?>
                                                                <em> {{$profileGame->console->name}}</em>

                                                        <?php  endif; ?>




                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </section>

                            </div>
                        </div>

                        <!--..tab 4 دیوار-->
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
@section('script')

    <script>
        $(document).ready(function () {
            $(document).on('click', '.comments__dropdown-toggle', function () {
                $(this).next('.comments__dropdown-menu').toggleClass('active');
            });
        });
        const token = $('meta[name=csrf-token]').attr('content');

        if (window.location.hash === "#wall" ||  urlParams.get('did')) {
            setTimeout(function () { $('[data-tab="wall"]').trigger("click");}, 500);
        }

        @if($requestData->has('wall'))
        setTimeout(function () { $('[data-tab="wall"]').trigger("click"); }, 500);

        @if($requestData->get('wall'))
        setTimeout(function () {
            $('html, body').animate({
                scrollTop: $("#{{$requestData->get('wall')}}").offset().top
            }, 2000);

        }, 600);
        @endif
        @endif

        @if($requestData->get('see'))

        @endif


        $(document).on('click','.reply-to-tweet',function(){
            if($('.profile__login').length){
                Toast.fire({
                    'icon': 'error',
                    'title': 'لطفا ابتدا وارد حساب کاربری خود شوید'
                });
                return false;
            }
            cancelCommentReply();
            const tweet = $(this).parents('.profile__twits');

            const displayName = tweet.attr('data-displayName');
            const parent_id = tweet.attr('data-id');

            $('#tweet b.tweet-details').html(`<i class="icon-close-circle-border" onclick="cancelCommentReply()"></i>در پاسخ به <em>${displayName}</em>`);
            $('.profile__content-items div[data-parent=media_types] form').append(`<input type="hidden" name="parent_id" value="${parent_id}">`);
            $([document.documentElement, document.body]).animate({
                scrollTop: $('#tweet').offset().top
            },500)
        });

        audioPlayer();
        videoPlayer();

        function cancelCommentReply(){
            $('#tweet b.tweet-details').empty();
            $('.profile__content-items div[data-parent=media_types] form input[name=parent_id]').remove();
        }
        function videoPlayer() {
            $(document).on('click', '.profile__twits[data-type=video] .profile__video-play i', function () {
                $(this).parents('.profile__video-single').addClass('playing');
                $(this).parents('.profile__video-single').find('video').get(0).play();
                $(this).parents('.profile__video-single').find('video').attr('controls', 'controls');
            });
        }
        function audioPlayer() {
            $(`.profile__twits[data-type=audio] .profile__audio > audio`).each(function (index, item) {
                const player = new Plyr(item, {
                    invertTime: true,
                });
                if ($(item).parents('.profile__twits').find('.plyr--full-ui input[type="range"]').length) {
                    setTimeout(function () {
                        const player = $(item).parents('.profile__twits');
                        let time_d = player.find('.plyr--full-ui input[type="range"]').attr('aria-valuetext');
                        let index = time_d.indexOf("of");
                        let dd_time = time_d.substring(index + 3, time_d.length);
                        player.find('.profile__remind-au').text(dd_time);
                    }, 500);
                }
            });
        }
        //actions to need confirm
        const confirmables = {
            "delete-tweet": {
                icon : 'info',
                title:'  آیا از حذف مطمئن هستید؟ '
            }
        };
        //Ajax Callback's
        const callbacks = {
            'upload-avatar': function (elem, data, response) {
                if (response.ok) {
                    $('#avat-img img').attr('src', response.url);
                }
            },
            'upload-banner': function (elem, data, response) {
                if (response.ok) {
                    $(`.profile__baner img`).attr('src', response.url);
                }
            },
            'new-tweet': function (elem, data, response) {

                if (response.ok) {
                    cmid = response.cmid;
                    setTimeout(function () {
                        window.location.href = `?did=${cmid}#wall`;
                    }, 1000);
                }
            },
            'accept-tweet': function (elem, data, response) {
                if (response.ok) {
                    setTimeout(function () {
                        location = "#wall";
                        location.reload(true);
                    }, 1000);
                }
            },
            'tweets': function (elem, data, response) {

                if (typeof response.renderedData !== 'undefined') {
                    response.renderedData.forEach(function (tweetData) {
                        // شروع ایجاد ساختار
                        let parentHtml = `<div class="isParent" data-cmid="${tweetData.tweetID}">`;

                        // اضافه کردن HTML پست اصلی
                        parentHtml += tweetData.html;

                        // ایجاد و اضافه کردن HTML پاسخ‌ها
                        if (tweetData.replies && tweetData.replies.length > 0) {
                            parentHtml += `<div class="replies-container">`;
                            parentHtml += renderReplies(tweetData.replies); // تولید HTML برای پاسخ‌ها
                            parentHtml += `</div>`;
                        }

                        // بستن ساختار
                        parentHtml += `</div>`;

                        // تبدیل به jQuery object و اضافه کردن به صفحه
                        $(parentHtml).insertBefore(".loding-cat-tournament:last");
                    });
                }



                if (response.hasMore) {
                    $(elem).attr('data-page', response.page + 1);
                } else {
                    $('.cat-tournament__content-see-more').hide(200);
                }
                audioPlayer();

            },
            'delete-tweet': function (elem,data,response){
                if(response.ok){
                    $(elem).parents('.profile__twits').hide(200);
                }
            },
            'add-report': function (elem, data, response) {
                if (response.ok) {
                    setTimeout(function () {
                        location.reload(true);
                    }, 1000);
                }

            },
        };


        function renderReplies(replies) {
            let html = '';

            replies.forEach(function (reply) {
                // HTML برای پاسخ فعلی
                html += `<div class="reply isReply show">${reply.html}`;

                // بررسی وجود پاسخ‌های تو در تو
                if (reply.replies && reply.replies.length > 0) {
                    html += `<div class="nested-replies">${renderReplies(reply.replies)}</div>`;
                }

                html += `</div>`; // بستن پاسخ فعلی
            });

            return html;
        }




        //Action buttons
        function actions(elem) {
            let action = $(elem).attr('data-action');

            if (action in confirmables) {
                Swal.fire({
                    ...confirmables[action],
                    showCancelButton: true,
                    confirmButtonText: `تایید`,
                    cancelButtonText: `لغو`,
                }).then((result) => {
                    if (result.isConfirmed) {
                        actionRequest(elem)
                    }
                });
            } else {
                actionRequest(elem);
            }
        }

        function actionRequest(elem) {
            let data = {
                ...getDataAttributes(elem),
                _token: token,
                did :  urlParams.get('did')

            };
            $.ajax({
                url: `{{route('users.profile.action',$user->username)}}`,
                type: "POST",
                data: data,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    if(typeof response.msg !== 'undefined'){
                        if (response.ok) {
                            Swal.fire({
                                icon: 'success',
                                title: response.msg
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: response.msg
                            });
                        }
                    }
                    if(typeof response.action_for_wall !== 'undefined' && response.action_for_wall ==1 ){
                        $('[data-tab="wall"]').trigger("click");
                    }

                    if (data.action in callbacks) {
                        callbacks[data.action](elem, data, response);

                    }

                },
                error: function (xhr) {
                    showError(xhr.status);
                },
                complete: function () {
                    closeLoader();
                }
            });
        }

        // Action Forms
        function ajaxForm(form) {
            event.preventDefault();
            let action = $(form).attr('data-action');
            if (action in confirmables) {
                Swal.fire({
                    ...confirmables[action],
                    showCancelButton: true,
                    confirmButtonText: `تایید`,
                    cancelButtonText: `لغو`,
                }).then((result) => {
                    if (result.isConfirmed) {
                        formRequest(form, action);
                    }
                });
            } else {
                formRequest(form, action);
            }
        }

        function formRequest(form, action) {
            let fd = new FormData(form);
            fd.append('_token', token);
            fd.append('action', action);
            $.ajax({
                url: $(form).attr('action'),
                type: $(form).attr('method'),
                processData: false,
                contentType: false,
                data: fd,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    $('#add-participant').removeClass('active');
                    Swal.fire({
                        icon: response.ok ? 'success' : 'error',
                        title: response.msg,
                    });
                    if (action in callbacks) {
                        callbacks[action](form, fd, response);
                    }
                },
                error: function (xhr) {
                    showError(xhr.status);
                },
                complete: function () {
                    closeLoader();
                }
            });
        }

        function getDataAttributes(elem, dataAttributes = ['id','action', 'page']) {
            let results = {};
            dataAttributes.forEach(function (attribute) {
                let dataValue = $(elem).attr(`data-${attribute}`);
                if (typeof dataValue !== 'undefined')
                    results[attribute] = $(elem).attr(`data-${attribute}`);
            });
            return results;
        }

        $(document).on("click",".attachedComment",function (e){
            let commentID = $(this).parents('div.isParent').attr('data-cmid');
            reloadWithQueryStringVars({"did": commentID});
        })




    </script>


    @yield('customScript')


@endsection
