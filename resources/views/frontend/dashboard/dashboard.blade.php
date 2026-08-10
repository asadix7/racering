{{--@extends('frontend.dashboard.layouts.master')--}}
{{--@section('title','داشبورد')--}}
{{--@section('content')--}}
{{--    <div class="dashboard-body">--}}
{{--        <div class="dashboard-body-top">--}}
{{--            <div class="dashboard-body-top-matches">--}}
{{--                <div class="matches-head">--}}
{{--                    <p class="head-title">مسابقات ایجاد شده من</p>--}}
{{--                    @if(count($myCompetitions) > 0)--}}
{{--                        <a class="head-link"><p class="head-link-text">مشاهده کامل</p>--}}
{{--                            <span class="icon-arr-l-no-l"></span>--}}
{{--                        </a>--}}
{{--                    @endif--}}
{{--                </div>--}}
{{--                @if(count($myCompetitions) > 0)--}}
{{--                    @foreach($myCompetitions as $competition)--}}
{{--                        <div class="matches-body">--}}
{{--                            <div class="matches-body__top">--}}
{{--                                <a href="{{$competition->url()}}" class="matches-body-title">{{$competition->title}}</a>--}}
{{--                                <a href="{{route('dashboard.competitions.edit',$competition->id)}}"--}}
{{--                                   class="matches-body-link"><span class="matches-body-link__text">ویرایش</span><span--}}
{{--                                            class="matches-body-link__icon icon-pen-border-square"></span></a>--}}
{{--                            </div>--}}
{{--                            <div class="matches-body__bottom">--}}
{{--                                <div class="matches-body__bottom-right">--}}
{{--                                    @if(!is_null($notification = $competition->notifications()->where('type',\App\Notifications\competition\CompetitionLog::class)->first()))--}}
{{--                                        <div class="matches-body__bottom-right-bracket">--}}
{{--                                            <span class="matches-body__bottom-right-icon icon-message2"></span>--}}
{{--                                            <span class="matches-body__bottom-right-text">{{$notification->data['text']}}</span>--}}
{{--                                        </div>--}}
{{--                                        <span class="matches-body__bottom-right-date">{{verta($notification->created_at)->formatDifference()}}</span>--}}
{{--                                    @endif--}}
{{--                                </div>--}}
{{--                                <div class="matches-body__bottom-left">--}}
{{--                                    <ul class="matches-body__bottom-left-list">--}}
{{--                                        <li class="matches-body__bottom-left-list-item"><span--}}
{{--                                                    class="item-icon icon-user1"></span>--}}
{{--                                            <div class="item-value"><span--}}
{{--                                                        class="item-value-val">{{$competition->capacity}}</span> <span--}}
{{--                                                        class="item-value-unit">نفر</span></div>--}}
{{--                                        </li>--}}
{{--                                        <li class="matches-body__bottom-left-list-item"><span--}}
{{--                                                    class="item-icon icon-target"></span>--}}
{{--                                            <div class="item-value"><span--}}
{{--                                                        class="item-value-unit">{{$competition->game()->name('fa')}}</span>--}}
{{--                                            </div>--}}
{{--                                        </li>--}}
{{--                                        <li class="matches-body__bottom-left-list-item"><span--}}
{{--                                                    class="item-icon icon-fork"></span>--}}
{{--                                            <div class="item-value"><span--}}
{{--                                                        class="item-value-unit">{{$competition->type()->get('name')}}</span>--}}
{{--                                            </div>--}}
{{--                                        </li>--}}
{{--                                        <li class="matches-body__bottom-left-list-item"><span--}}
{{--                                                    class="item-icon icon-layers"></span>--}}
{{--                                            <div class="item-value"><span--}}
{{--                                                        class="item-value-unit">{{!$competition->categories->isEmpty() ? $competition->categories()->first()->name : 'ندارد'}}</span>--}}
{{--                                            </div>--}}
{{--                                        </li>--}}
{{--                                        <li class="matches-body__bottom-left-list-item"><span--}}
{{--                                                    class="item-icon icon-cart "></span>--}}
{{--                                            <div class="item-value">--}}
{{--                                                @if(($price = $competition->entry_price) > 0)--}}
{{--                                                    <span class="item-value-val">{{number_format($price)}}</span> <span--}}
{{--                                                            class="item-value-unit">تومان</span>--}}
{{--                                                @else--}}
{{--                                                    <span class="item-value-unit">رایگان</span>--}}
{{--                                                @endif--}}
{{--                                            </div>--}}
{{--                                        </li>--}}
{{--                                        <li class="matches-body__bottom-left-list-item"><span--}}
{{--                                                    class="item-icon icon-box"></span>--}}
{{--                                            <div class="item-value"><span--}}
{{--                                                        class="item-value-unit">{{\Illuminate\Support\Str::limit($competition->stringConsoles(),23)}}</span>--}}
{{--                                            </div>--}}
{{--                                        </li>--}}
{{--                                    </ul>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    @endforeach--}}
{{--                @else--}}
{{--                    <div class="empty-body mt-5">--}}
{{--                        <div class="empty-section__main">--}}
{{--                            <span class="empty-body__main-icon icon-trash"></span>--}}
{{--                            <span class="empty-body__main-text">متاسفانه هنوز چیزی ثبت نشده است</span>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                @endif--}}
{{--            </div>--}}
{{--            <div class="dashboard-body-top-suggestion">--}}
{{--                <div class="swiper swiper-suggestion-game">--}}
{{--                    <div class="suggestion-game-head">--}}
{{--                        <span>مسابقات پیشنهادی به شما</span>--}}
{{--                        <div class="swiper-pagination-suggestion-game"></div>--}}
{{--                    </div>--}}
{{--                    <div class="swiper-wrapper">--}}
{{--                        <!-- Slides -->--}}
{{--                        @foreach($suggestions as $competition)--}}
{{--                            <div class="swiper-slide">--}}
{{--                                <a href="{{$competition->url()}}"><img class="suggestion-game-banner"--}}
{{--                                                                       src="{{$competition->thumbnail('xs-thumb')}}"--}}
{{--                                                                       alt="{{$competition->title}}"/></a>--}}
{{--                                <div class="suggestion-game-info">--}}
{{--                                    @if($competition->registration_deadline and !$competition->registrationDeadlinePassed() and $competition->status == 1)--}}
{{--                                        <div class="countdown" data-deadline="{{ $competition->registration_deadline ?? '' }}">--}}
{{--                                            <div class="time-box">--}}
{{--                                                <span id="days" data-part="days">0</span>--}}
{{--                                                <div class="time-label">روز</div>--}}
{{--                                            </div>--}}
{{--                                            <div class="time-box">--}}
{{--                                                <span id="hours" data-part="hours">0</span>--}}
{{--                                                <div class="time-label">ساعت</div>--}}
{{--                                            </div>--}}
{{--                                            <div class="time-box">--}}
{{--                                                <span id="minutes" data-part="minutes">0</span>--}}
{{--                                                <div class="time-label">دقیقه</div>--}}
{{--                                            </div>--}}
{{--                                            <div class="time-box">--}}
{{--                                                <span id="seconds" data-part="seconds">0</span>--}}
{{--                                                <div class="time-label">ثانیه</div>--}}
{{--                                            </div>--}}
{{--                                        </div>--}}
{{--                                    @endif--}}

{{--                                    <div class="row">--}}
{{--                                        <a href="{{$competition->creator()->url()}}"><img--}}
{{--                                                    class="suggestion-game-info_icon"--}}
{{--                                                    src="{{$competition->creator()->avatar()}}"--}}
{{--                                                    alt="{{$competition->creator()->displayName()}}" onerror="this.src='/assets/img/default.jpg'"></a>--}}

{{--                                        <div>--}}
{{--                                            <a href="{{$competition->url()}}"--}}
{{--                                               class="suggestion-game-title">{{$competition->title}}</a>--}}
{{--                                            <a href="{{$competition->creator()->url()}}"--}}
{{--                                               class="suggestion-game-publisher">{{$competition->creator()->displayName()}}</a>--}}
{{--                                        </div>--}}
{{--                                    </div>--}}
{{--                                    <ul>--}}
{{--                                        <li><span>بازی </span><span--}}
{{--                                                    class="suggestion-game-name">{{$competition->game()->name()}}</span>--}}
{{--                                        </li>--}}
{{--                                        <li><span>تاریخ شروع</span><span--}}
{{--                                                    class="suggestion-game-date">{{verta($competition->start_at)->format('Y/n/j')}}</span>--}}
{{--                                        </li>--}}
{{--                                        <li>--}}
{{--                                            <div><span>ظرفیت کلی:</span><span--}}
{{--                                                        class="suggestion-game-full-capacity"><b>{{$competition->capacity}}</b> نفر</span>--}}
{{--                                            </div>--}}
{{--                                            <div>--}}
{{--                                                @if($competition->filledCapacity() === 0)--}}
{{--                                                    <span>ظرفیت خالی</span>--}}
{{--                                                @elseif($competition->filledCapacity() !== $competition->capacity)--}}
{{--                                                    <span>باقی مانده:</span><span--}}
{{--                                                            class="suggestion-game-capacity"><b>{{$competition->remainingCapacity()}}</b> نفر</span>--}}
{{--                                                @else--}}
{{--                                                    <span>ظرفیت تکمیل شده</span>--}}
{{--                                                @endif--}}
{{--                                            </div>--}}
{{--                                        </li>--}}
{{--                                    </ul>--}}
{{--                                    <div>--}}
{{--                                        <a href="{{$competition->url()}}" class="suggestion-game-link"><span--}}
{{--                                                    class="suggestion-game-link-before icon-heart"></span>--}}
{{--                                            <span>مشاهده توضیحات</span><span--}}
{{--                                                    class="suggestion-game-link-after icon-arr-l-no-l"></span></a></div>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        @endforeach--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--            </div>--}}
{{--        </div>--}}
{{--        <div class="dashboard-body-bottom-last-match">--}}
{{--            <div class="dashboard-body-bottom-last-match__head">--}}
{{--                <span class="head__title">مسابقاتی که اخیرا شرکت کردم</span>--}}
{{--                <div>--}}
{{--                    @if(count($myParticipation) > 0)--}}
{{--                        <a href="{{route('users.profile',$user->username)}}" class="head__link"><span--}}
{{--                                    class="head__link-text">مشاهده کامل</span>--}}
{{--                            <span class="head__link-icon icon-arr-l-no-l"></span></a>--}}
{{--                    @endif--}}
{{--                </div>--}}
{{--            </div>--}}
{{--            <div class="dashboard-body-bottom-last-match__body">--}}
{{--                @if(count($myParticipation) > 0)--}}
{{--                    <div class="swiper swiper-last-match">--}}
{{--                        <div class="swiper-wrapper">--}}
{{--                            @foreach($myParticipation as $participation)--}}
{{--                                @if($participation->competition )--}}
{{--                                    <div class="swiper-slide">--}}
{{--                                        @if($participation->competition->status === 3)--}}
{{--                                            <div class="swiper-slide__status">--}}
{{--                                                <div class="swiper-slide__status-layer1">--}}
{{--                                                    <span></span>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                        @endif--}}
{{--                                        <a href="{{$participation?->competition?->url()}}"--}}
{{--                                           class="last-match__title">{{$participation?->competition->title}}</a>--}}
{{--                                        <div>--}}
{{--                                            <a href="{{$user->url()}}"><img class="last-match__img"--}}
{{--                                                                            src="{{$user->avatar()}}"--}}
{{--                                                                            alt="{{$user->displayName()}}" onerror="this.src='/assets/img/default.jpg'"></a>--}}
{{--                                            <div>--}}
{{--                                                <a href="{{$user->url()}}"--}}
{{--                                                   class="last-match__publisher">{{$user->displayName()}}</a>--}}
{{--                                                <div class="last-match__rate">--}}
{{--                                                    <span class="last-match__rate-me">رتبه من</span>--}}
{{--                                                    <span class="last-match__rate-value">{{$participation->placement}}</span>--}}
{{--                                                    <span class="last-match__rate-icon icon-chart"></span>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                        </div>--}}
{{--                                        @if(!is_null($notification = $participation->competition->notifications()->first()))--}}
{{--                                            <hr>--}}
{{--                                            <div class="last-match__footer">--}}
{{--                                                @if($notification->type == \App\Notifications\competition\CompetitionReport::class)--}}
{{--                                                    <span class="last-match__footer-icon icon-alert-tiangle"></span>--}}
{{--                                                    <span class="last-match__footer-text active">{{@$notification->data['text']}}</span>--}}
{{--                                                @else--}}
{{--                                                    <span class="last-match__footer-icon icon-message2"></span>--}}
{{--                                                    <span class="last-match__footer-text">{{@$notification->data['text']}}</span>--}}
{{--                                                @endif--}}
{{--                                            </div>--}}
{{--                                            <span class="last-match__footer-date">{{verta($notification->created_at)->formatDifference()}}</span>--}}
{{--                                        @endif--}}
{{--                                    </div>--}}
{{--                                @endif--}}


{{--                            @endforeach--}}
{{--                        </div>--}}
{{--                        <div class="swiper-button-next"><span class="icon-arr-l-no-l"></span></div>--}}
{{--                        <div class="swiper-button-prev"><span class="icon-arr-r-no-r"></span></div>--}}
{{--                    </div>--}}
{{--                @else--}}
{{--                    <div class="empty-body">--}}
{{--                        <div class="empty-section__main">--}}
{{--                            <span class="empty-body__main-icon icon-trash"></span>--}}
{{--                            <span class="empty-body__main-text">متاسفانه هنوز چیزی ثبت نشده است</span>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                @endif--}}
{{--                        <div class="dashboard-body-bottom-last-match">--}}
{{--                            <div class="dashboard-body-bottom-last-match__head">--}}
{{--                                <span class="head__title">پست‌های دوستان من</span>--}}

{{--                            </div>--}}

{{--                            @if(count($posts) > 0)--}}

{{--                            <div class="single-blog__suggest-posts mt-5">--}}
{{--                                <div class="swiper-container">--}}


{{--                                    <div class="swiper-wrapper">--}}
{{--                                        @foreach($posts as $post)--}}
{{--                                            <?php /* @var App\Models\BlogPost  $post */  ?>--}}
{{--                                            <div class="swiper-slide">--}}
{{--                                                <article class="post post--blog" style="min-height: unset;">--}}
{{--                                                    <h2>--}}
{{--                                                        <a href="{{$post->url()}}" title="{{$post->title}}">--}}
{{--                                                            {{$post->user->UserRealName()}} یک {{$post->type->label()}} منتشر کرد--}}
{{--                                                        </a>--}}
{{--                                                    </h2>--}}
{{--                                                    <h2>--}}
{{--                                                        <a href="{{$post->url()}}" title="{{$post->title}}">--}}
{{--                                                            {{$post->title}}--}}
{{--                                                        </a>--}}
{{--                                                    </h2>--}}
{{--                                                    <p>{{$post->excerpt()}}</p>--}}
{{--                                                    <div class="post__footer">--}}

{{--                                                        <div class="post__footer-date">--}}
{{--                                                            {{verta($post->created_at)->format('j . n . Y')}}--}}
{{--                                                        </div>--}}
{{--                                                        --}}{{--@if(!is_null($category = $post->categories()->first()))--}}
{{--                                                            --}}{{--<a href="{{route('blog.category',$category->slug)}}" title="{{$category->name}}">--}}
{{--                                                                --}}{{--{{$category->name}}--}}
{{--                                                            --}}{{--</a>--}}
{{--                                                        --}}{{--@else--}}
{{--                                                            --}}{{--<span class="post-category">بدون دسته بندی</span>--}}
{{--                                                        --}}{{--@endif--}}

{{--                                                    </div>--}}

{{--                                                </article>--}}

{{--                                            </div>--}}
{{--                                        @endforeach--}}
{{--                                    </div>--}}


{{--                                </div>--}}
{{--                            </div>--}}
{{--                    @else--}}
{{--                        <div class="empty-body">--}}
{{--                            <div class="empty-section__main">--}}
{{--                                <span class="empty-body__main-icon icon-trash"></span>--}}
{{--                                <span class="empty-body__main-text">پستی یافت نشد</span>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    @endif--}}
{{--                        </div>--}}

{{--            </div>--}}
{{--        </div>--}}
{{--    </div>--}}
{{--@endsection--}}
@extends('frontend.dashboard.layouts.master')
@section('title','داشبورد')
@section('content')

    <!-- باکس ایجاد پست جدید -->
    <div class="create-post-card">
        <div class="card-title">ایجاد پست</div>
        <form onsubmit="ajaxForm(this)" data-action="new-tweet"
              action="{{route('users.profile.action',$user->username)}}"
              method="POST">
            @csrf
            <input type="text" name="title" class="post-title-input" placeholder="عنوان پست">
            <textarea name="text" class="post-textarea" placeholder="چیزی بنویسید..."></textarea>
            <div class="post-actions-footer">

                <div class="media-attachments">

                    <button type="button" class="attach-btn" title="گالری">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5.05884 13.7158C5.05884 13.7158 5.7355 12.3516 6.7205 12.3516C7.7055 12.3516 8.20884 13.4975 9.3005 13.4975C10.3913 13.4975 11.6155 10.6241 12.8522 10.6241C14.0872 10.6241 14.9755 12.6166 14.9755 12.6166" stroke="#252B37" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M8.44935 7.5874C8.44935 8.30406 7.86852 8.88573 7.15102 8.88573C6.43435 8.88573 5.85352 8.30406 5.85352 7.5874C5.85352 6.87073 6.43435 6.28906 7.15102 6.28906C7.86852 6.2899 8.44935 6.87073 8.44935 7.5874Z" stroke="#252B37" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M2.29175 10.0001C2.29175 15.7809 4.21925 17.7084 10.0001 17.7084C15.7809 17.7084 17.7084 15.7809 17.7084 10.0001C17.7084 4.21925 15.7809 2.29175 10.0001 2.29175C4.21925 2.29175 2.29175 4.21925 2.29175 10.0001Z" stroke="#252B37" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <button type="button" class="attach-btn" title="ویدیو">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M13.4595 8.06065C14.9912 6.84636 17.0468 5.67176 17.4357 6.09239C18.0785 6.78287 18.023 13.3543 17.4357 13.9813C17.0785 14.3702 15.0071 13.1956 13.4595 11.9892" stroke="#252B37" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M2.09546 10.0308C2.09546 5.70378 3.53276 4.26172 7.84625 4.26172C12.159 4.26172 13.5963 5.70378 13.5963 10.0308C13.5963 14.357 12.159 15.7998 7.84625 15.7998C3.53276 15.7998 2.09546 14.357 2.09546 10.0308Z" stroke="#252B37" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <button type="button" class="attach-btn" title="صدا">


                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5.30396 11.3986C5.30396 14.0077 7.41896 16.1227 10.0281 16.1227C12.6381 16.1227 14.7531 14.0077 14.7531 11.3986" stroke="#252B37" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M14.7529 8.68575V6.80742C14.7529 4.19825 12.6379 2.08325 10.0279 2.08325C7.41871 2.08325 5.30371 4.19825 5.30371 6.80742V8.68575" stroke="#252B37" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M10.028 17.9164V16.123" stroke="#252B37" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M4.08325 11.3986H15.9733" stroke="#252B37" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                </div>
                <button type="submit" class="btn-submit-post">انتشار</button>

            </div>
        </form>
    </div>

    <!-- لیست فید پست‌های دوستان -->
    <div class="posts-feed-wrapper mt-4">
        @if(count($posts) > 0)
            @foreach($posts as $post)
                <article class="feed-post-card">
                    <div class="post-header">
                        <div class="post-author-info">
                            <img src="{{$post->user->avatar() ?? '/assets/img/default.jpg'}}" onerror='this.src="/assets/img/default.jpg"' alt="avatar" class="author-avatar">
                            <div>
                                <h3 class="author-name">{{$post->user->UserRealName()}}</h3>
                                <span class="post-date">{{verta($post->created_at)->format('j F Y ساعت H:i')}}</span>
                            </div>
                        </div>
                        <div class="post-more-options">
                            <small style="color: rgba(255, 255, 255, 0.70);

/* Text xxs/Regular */
font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF");
                            font-size: 11px;
                            font-style: normal;
                            font-weight: 325;
                            line-height: 14px; /* 127.273% */">

                                بازدید

                                ۱۸k
                            </small>
                            <span class="icon-dots">•••</span>
                        </div>
                    </div>

                    {{-- اصلاح بخش نمایش پست در فید اصلی (کد اول شما) --}}

                    <div class="post-main-body">
                        <h2 class="feed-post-title">
                            <a href="{{ route('dashboard.tweets.show', $post->id) }}" style="color: #fff; text-decoration: none; hover: underline;">
                                {{$post->title}}
                            </a>
                        </h2>

                        <p class="feed-post-text">{{$post->excerpt ?? 'متن یا کپشن پست در این قسمت قرار می‌گیرد.'}}</p>

                        @if($post->image)
                            <a href="{{ route('dashboard.tweets.show', $post->id) }}" class="post-media-container d-block">
                                <img src="{{$post->image}}" alt="{{$post->title}}" class="post-main-img">
                            </a>
                        @endif
                    </div>

                    <div class="post-interaction-footer">
                        <div class="left-actions">
                            <span class="stat-item toggleLikeEvent {{has_like($post,'active','like')}}" data-type="{{$post->getMorphClass()}}" data-id="{{$post->id}}">

                                <span class="icon-like">
                                </span>
                                <span>                             {{$post->likes()->where(['action' => 'like'])->count()}}

                                 نفر پسندیدن </span>
                            </span>
                            <span class="stat-item toggleDislikeEvent {{has_like($post,'active','dislike')}}" data-type="{{$post->getMorphClass()}}" data-id="{{$post->id}}">
                                <span class="icon-dislike"></span>
                            {{$post->likes()->where(['action' => 'dislike'])->count()}}
                                دیس‌لایک </span>
                            <span class="stat-item">

                                <span class="icon-message">

                                </span>
                                <a href="{{route('dashboard.tweets.show',$post->id)}}">

                                    {{$post->replies->count()}}
                                    کامنت

                                </a>
                                </span>
                            <span class="stat-item">
                                <span class="icon-reload"></span>
                                ۶ بازنشر </span>
                        </div>
                        <div class="right-actions">
                            <button class="action-btn share-btn">
                                <span class="icon-share"></span>
                            </button>
                        </div>

                    </div>
                </article>
            @endforeach
        @else
            <div class="empty-body">
                <div class="empty-section__main">
                    <span class="empty-body__main-icon icon-trash"></span>
                    <span class="empty-body__main-text">پستی یافت نشد.</span>
                </div>
            </div>
        @endif
    </div>

@endsection
    @section('script')

        <script>
            const token = $('meta[name=csrf-token]').attr('content');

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
@endsection