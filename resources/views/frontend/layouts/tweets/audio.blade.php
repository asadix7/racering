<?php

?>
<div data-type="{{$tweet->type->value}}" class="profile__twits">
    <div class="comments__date-avatar comments__date-avatar--profile">
        <figure>
            <a href="{{$user->url()}}">
                <img src="{{$user->avatar('small')}}" alt="{{$user->displayName()}}" title="{{$user->displayName()}}"  onerror="this.src='/assets/img/default.jpg'">
            </a>
        </figure>
        <div class="comments__date">
            <em>{{$time->format('j')}}</em>
            <span>{{$time->format('%B')}}</span>
            <span>{{$time->format('Y')}}</span>
        </div>
    </div>
    <div class="profile__twits-content">
        <div class="profile__twits-title">
            @include('frontend.layouts.tweets.PublishTweet')

            <span><a href="{{$user->url()}}">{!! $user->blueTick()?'<i class="icon-blue-tick"></i>':'' !!}{{$user->displayName()}}</a> نوشته</span>
            <em>{{$tweet->title}}</em>
            <div class="content">
                {!! @$tweet->content['text'] !!}
                @include('frontend.layouts.tweets.ShowDetails.showUserTags')

            </div>

        </div>
        @if(!is_null($media = $tweet->media()))
        <div class="profile__audio-out">
            <div class="profile__audio-top">
                <figure>
                    <img src="{{asset('assets/img/sound-waves.png')}}" alt="{{$media->name}}" title="{{$media->name}}">
                </figure>
                <div class="profile__audio-left">
                    <span>{{$media->name}}</span>
                    <b class="profile__remind-au"></b>
                </div>
            </div>
            <div class="profile__audio">
                <audio controls class="player">
                    <source src="{{$media->url()}}" type="audio/mpeg">
                </audio>
            </div>
        </div>
        @endif




        <div class="comments__footer position-relative justify-content-end justify-content-lg-start">
            <div class="comments__like toggleLikeEvent ml-3 {{has_like($tweet,'active','like')}}" data-type="{{$tweet->getMorphClass()}}" data-id="{{$tweet->id}}">
                <i class="icon-like"></i>
                {{--<span>می پسندم</span>--}}
                <em class="counter">{{$tweet->likes()->where(['action' => 'like'])->count()}}</em>
            </div>
            <div style="margin-left: auto;" class="comments__like toggleDislikeEvent ml-3 {{has_like($tweet,'active','dislike')}}" data-type="{{$tweet->getMorphClass()}}" data-id="{{$tweet->id}}">
                <i class="icon-dislike"></i>
                {{--<span>نمیپسندم</span>--}}
                <em class="counter">{{$tweet->likes()->where(['action' => 'dislike'])->count()}}</em>
            </div>
            <div class="comments__like ml-2 reply-to-tweet">
                <i class="icon-arr-right-down-curv"></i>
                <span style="margin-left: 10px;">پاسخ</span>
                <em class="counter">{{$replies_count = $tweet->replies()->count()}}</em>
            </div>
            <div class="d-none d-lg-flex">
                @if($tweet->canDelete())

                <div style="padding:4px;  border-radius:5px;" class=" bg-danger comments__like ml-0 ml-lg-2" onclick="actions(this)" data-action="delete-tweet" data-id="{{$tweet->id}}">
                    <i class="icon-close-circle-border text-white"></i>
                    <span class="text-white">حذف</span>
                </div>
                @endif
                @if($tweet->publish==0 && isLogin())

                    @if($tweet->to_id==auth()->user()->id)
                        <div  style="padding:4px;  border-radius:5px;" class="bg-success comments__like ml-0 ml-lg-2" onclick="actions(this)" data-action="accept-tweet"
                              data-id="{{$tweet->id}}"
                              id="tweets{{$tweet->id}}">
                            <i class="text-white icon-check"></i>
                            <span class="text-white ">تایید</span>
                        </div>
                    @endif
                @endif

                @if($tweet->report() <= 0)
                <div title="گزارش خطا" class="comments__like ml-0 ml-lg-2 report_comment"
                     data-type="Tweet" data-id="{{$tweet->id}}">
                    <i class="icon-alert"></i>
                    <span>گزارش خطا</span>
                </div>
                @endif


                <div class="comments__like ml-0 ml-lg-2 attachedComment"
                     data-id="{{ $parentID ?? 0}}">
                    <i class="icon-link2"></i>
                    <span>پیوند ثابت</span>
                </div>
            </div>

            <div class="comments__dropdown-toggle d-block d-lg-none">
                <i class="icon-arr-l-no-d"></i>
            </div>

            <div class="comments__dropdown-menu d-none">
                @if($tweet->canDelete())
                    <div class="comments__like comments__dropdown-item" onclick="actions(this)" data-action="delete-tweet" data-id="{{$tweet->id}}">
                        <i class="icon-close-circle-border"></i>
                        <span>حذف</span>
                    </div>
                @endif
                @if($tweet->publish==0 && isLogin())

                    @if($tweet->to_id==auth()->user()->id)
                        <div  class=" comments__like comments__dropdown-item" onclick="actions(this)" data-action="accept-tweet"
                              data-id="{{$tweet->id}}"
                              id="tweets{{$tweet->id}}">
                            <i class=" icon-check"></i>
                            <span>تایید</span>
                        </div>
                    @endif
                @endif
                @if($tweet->report() <= 0)
                    <div title="گزارش خطا" class="comments__like comments__dropdown-item report_comment"
                         data-type="Tweet" data-id="{{$tweet->id}}">
                        <i class="icon-alert"></i>
                        <span>گزارش خطا</span>
                    </div>
                @endif

                <div class="comments__like attachedComment comments__dropdown-item"
                     data-id="{{ $parentID ?? 0}}">
                    <i class="icon-link2"></i>
                    <span>پیوند ثابت</span>
                </div>

            </div>
        </div>
</div>
</div>