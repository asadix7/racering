@extends('frontend.dashboard.layouts.master')
@section('title','داشبورد')
@section('content')
    <div class="dashboard-body">
        <div class="dashboard-body-top">
            <div class="dashboard-body-top-matches">
                <div class="matches-head">
                    <p class="head-title">مسابقات ایجاد شده من</p>
                    @if(count($myCompetitions) > 0)
                        <a class="head-link"><p class="head-link-text">مشاهده کامل</p>
                            <span class="icon-arr-l-no-l"></span>
                        </a>
                    @endif
                </div>
                @if(count($myCompetitions) > 0)
                    @foreach($myCompetitions as $competition)
                        <div class="matches-body">
                            <div class="matches-body__top">
                                <a href="{{$competition->url()}}" class="matches-body-title">{{$competition->title}}</a>
                                <a href="{{route('dashboard.competitions.edit',$competition->id)}}"
                                   class="matches-body-link"><span class="matches-body-link__text">ویرایش</span><span
                                            class="matches-body-link__icon icon-pen-border-square"></span></a>
                            </div>
                            <div class="matches-body__bottom">
                                <div class="matches-body__bottom-right">
                                    @if(!is_null($notification = $competition->notifications()->where('type',\App\Notifications\competition\CompetitionLog::class)->first()))
                                        <div class="matches-body__bottom-right-bracket">
                                            <span class="matches-body__bottom-right-icon icon-message2"></span>
                                            <span class="matches-body__bottom-right-text">{{$notification->data['text']}}</span>
                                        </div>
                                        <span class="matches-body__bottom-right-date">{{verta($notification->created_at)->formatDifference()}}</span>
                                    @endif
                                </div>
                                <div class="matches-body__bottom-left">
                                    <ul class="matches-body__bottom-left-list">
                                        <li class="matches-body__bottom-left-list-item"><span
                                                    class="item-icon icon-user1"></span>
                                            <div class="item-value"><span
                                                        class="item-value-val">{{$competition->capacity}}</span> <span
                                                        class="item-value-unit">نفر</span></div>
                                        </li>
                                        <li class="matches-body__bottom-left-list-item"><span
                                                    class="item-icon icon-target"></span>
                                            <div class="item-value"><span
                                                        class="item-value-unit">{{$competition->game()->name('fa')}}</span>
                                            </div>
                                        </li>
                                        <li class="matches-body__bottom-left-list-item"><span
                                                    class="item-icon icon-fork"></span>
                                            <div class="item-value"><span
                                                        class="item-value-unit">{{$competition->type()->get('name')}}</span>
                                            </div>
                                        </li>
                                        <li class="matches-body__bottom-left-list-item"><span
                                                    class="item-icon icon-layers"></span>
                                            <div class="item-value"><span
                                                        class="item-value-unit">{{!$competition->categories->isEmpty() ? $competition->categories()->first()->name : 'ندارد'}}</span>
                                            </div>
                                        </li>
                                        <li class="matches-body__bottom-left-list-item"><span
                                                    class="item-icon icon-cart "></span>
                                            <div class="item-value">
                                                @if(($price = $competition->entry_price) > 0)
                                                    <span class="item-value-val">{{number_format($price)}}</span> <span
                                                            class="item-value-unit">تومان</span>
                                                @else
                                                    <span class="item-value-unit">رایگان</span>
                                                @endif
                                            </div>
                                        </li>
                                        <li class="matches-body__bottom-left-list-item"><span
                                                    class="item-icon icon-box"></span>
                                            <div class="item-value"><span
                                                        class="item-value-unit">{{\Illuminate\Support\Str::limit($competition->stringConsoles(),23)}}</span>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="empty-body mt-5">
                        <div class="empty-section__main">
                            <span class="empty-body__main-icon icon-trash"></span>
                            <span class="empty-body__main-text">متاسفانه هنوز چیزی ثبت نشده است</span>
                        </div>
                    </div>
                @endif
            </div>
            <div class="dashboard-body-top-suggestion">
                <div class="swiper swiper-suggestion-game">
                    <div class="suggestion-game-head">
                        <span>مسابقات پیشنهادی به شما</span>
                        <div class="swiper-pagination-suggestion-game"></div>
                    </div>
                    <div class="swiper-wrapper">
                        <!-- Slides -->
                        @foreach($suggestions as $competition)
                            <div class="swiper-slide">
                                <a href="{{$competition->url()}}"><img class="suggestion-game-banner"
                                                                       src="{{$competition->thumbnail('xs-thumb')}}"
                                                                       alt="{{$competition->title}}"/></a>
                                <div class="suggestion-game-info">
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

                                    <div class="row">
                                        <a href="{{$competition->creator()->url()}}"><img
                                                    class="suggestion-game-info_icon"
                                                    src="{{$competition->creator()->avatar()}}"
                                                    alt="{{$competition->creator()->displayName()}}" onerror="this.src='/assets/img/default.jpg'"></a>

                                        <div>
                                            <a href="{{$competition->url()}}"
                                               class="suggestion-game-title">{{$competition->title}}</a>
                                            <a href="{{$competition->creator()->url()}}"
                                               class="suggestion-game-publisher">{{$competition->creator()->displayName()}}</a>
                                        </div>
                                    </div>
                                    <ul>
                                        <li><span>بازی </span><span
                                                    class="suggestion-game-name">{{$competition->game()->name()}}</span>
                                        </li>
                                        <li><span>تاریخ شروع</span><span
                                                    class="suggestion-game-date">{{verta($competition->start_at)->format('Y/n/j')}}</span>
                                        </li>
                                        <li>
                                            <div><span>ظرفیت کلی:</span><span
                                                        class="suggestion-game-full-capacity"><b>{{$competition->capacity}}</b> نفر</span>
                                            </div>
                                            <div>
                                                @if($competition->filledCapacity() === 0)
                                                    <span>ظرفیت خالی</span>
                                                @elseif($competition->filledCapacity() !== $competition->capacity)
                                                    <span>باقی مانده:</span><span
                                                            class="suggestion-game-capacity"><b>{{$competition->remainingCapacity()}}</b> نفر</span>
                                                @else
                                                    <span>ظرفیت تکمیل شده</span>
                                                @endif
                                            </div>
                                        </li>
                                    </ul>
                                    <div>
                                        <a href="{{$competition->url()}}" class="suggestion-game-link"><span
                                                    class="suggestion-game-link-before icon-heart"></span>
                                            <span>مشاهده توضیحات</span><span
                                                    class="suggestion-game-link-after icon-arr-l-no-l"></span></a></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="dashboard-body-bottom-last-match">
            <div class="dashboard-body-bottom-last-match__head">
                <span class="head__title">مسابقاتی که اخیرا شرکت کردم</span>
                <div>
                    @if(count($myParticipation) > 0)
                        <a href="{{route('users.profile',$user->username)}}" class="head__link"><span
                                    class="head__link-text">مشاهده کامل</span>
                            <span class="head__link-icon icon-arr-l-no-l"></span></a>
                    @endif
                </div>
            </div>
            <div class="dashboard-body-bottom-last-match__body">
                @if(count($myParticipation) > 0)
                    <div class="swiper swiper-last-match">
                        <div class="swiper-wrapper">
                            @foreach($myParticipation as $participation)
                                @if($participation->competition )
                                    <div class="swiper-slide">
                                        @if($participation->competition->status === 3)
                                            <div class="swiper-slide__status">
                                                <div class="swiper-slide__status-layer1">
                                                    <span></span>
                                                </div>
                                            </div>
                                        @endif
                                        <a href="{{$participation?->competition?->url()}}"
                                           class="last-match__title">{{$participation?->competition->title}}</a>
                                        <div>
                                            <a href="{{$user->url()}}"><img class="last-match__img"
                                                                            src="{{$user->avatar()}}"
                                                                            alt="{{$user->displayName()}}" onerror="this.src='/assets/img/default.jpg'"></a>
                                            <div>
                                                <a href="{{$user->url()}}"
                                                   class="last-match__publisher">{{$user->displayName()}}</a>
                                                <div class="last-match__rate">
                                                    <span class="last-match__rate-me">رتبه من</span>
                                                    <span class="last-match__rate-value">{{$participation->placement}}</span>
                                                    <span class="last-match__rate-icon icon-chart"></span>
                                                </div>
                                            </div>
                                        </div>
                                        @if(!is_null($notification = $participation->competition->notifications()->first()))
                                            <hr>
                                            <div class="last-match__footer">
                                                @if($notification->type == \App\Notifications\competition\CompetitionReport::class)
                                                    <span class="last-match__footer-icon icon-alert-tiangle"></span>
                                                    <span class="last-match__footer-text active">{{@$notification->data['text']}}</span>
                                                @else
                                                    <span class="last-match__footer-icon icon-message2"></span>
                                                    <span class="last-match__footer-text">{{@$notification->data['text']}}</span>
                                                @endif
                                            </div>
                                            <span class="last-match__footer-date">{{verta($notification->created_at)->formatDifference()}}</span>
                                        @endif
                                    </div>
                                @endif


                            @endforeach
                        </div>
                        <div class="swiper-button-next"><span class="icon-arr-l-no-l"></span></div>
                        <div class="swiper-button-prev"><span class="icon-arr-r-no-r"></span></div>
                    </div>
                @else
                    <div class="empty-body">
                        <div class="empty-section__main">
                            <span class="empty-body__main-icon icon-trash"></span>
                            <span class="empty-body__main-text">متاسفانه هنوز چیزی ثبت نشده است</span>
                        </div>
                    </div>
                @endif
                        <div class="dashboard-body-bottom-last-match">
                            <div class="dashboard-body-bottom-last-match__head">
                                <span class="head__title">پست‌های دوستان من</span>

                            </div>

                            @if(count($posts) > 0)

                            <div class="single-blog__suggest-posts mt-5">
                                <div class="swiper-container">


                                    <div class="swiper-wrapper">
                                        @foreach($posts as $post)
                                            <?php /* @var App\Models\BlogPost  $post */  ?>
                                            <div class="swiper-slide">
                                                <article class="post post--blog" style="min-height: unset;">
                                                    <h2>
                                                        <a href="{{$post->url()}}" title="{{$post->title}}">
                                                            {{$post->user->UserRealName()}} یک {{$post->type->label()}} منتشر کرد
                                                        </a>
                                                    </h2>
                                                    <h2>
                                                        <a href="{{$post->url()}}" title="{{$post->title}}">
                                                            {{$post->title}}
                                                        </a>
                                                    </h2>
{{--                                                    <p>{{$post->excerpt()}}</p>--}}
                                                    <div class="post__footer">

                                                        <div class="post__footer-date">
                                                            {{verta($post->created_at)->format('j . n . Y')}}
                                                        </div>
                                                        {{--@if(!is_null($category = $post->categories()->first()))--}}
                                                            {{--<a href="{{route('blog.category',$category->slug)}}" title="{{$category->name}}">--}}
                                                                {{--{{$category->name}}--}}
                                                            {{--</a>--}}
                                                        {{--@else--}}
                                                            {{--<span class="post-category">بدون دسته بندی</span>--}}
                                                        {{--@endif--}}

                                                    </div>

                                                </article>

                                            </div>
                                        @endforeach
                                    </div>


                                </div>
                            </div>
                    @else
                        <div class="empty-body">
                            <div class="empty-section__main">
                                <span class="empty-body__main-icon icon-trash"></span>
                                <span class="empty-body__main-text">پستی یافت نشد</span>
                            </div>
                        </div>
                    @endif
                        </div>

            </div>
        </div>
    </div>
@endsection
