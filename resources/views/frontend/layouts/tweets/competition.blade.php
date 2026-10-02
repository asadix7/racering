<div data-type="{{$tweet->type->value}}" class="profile__twits">

    <div style="font-size: 16px;
  font-weight: bold;display: flex;
  align-items: center;">
        <p style="margin-left: 5px">
        {{$tweet->views_count}}
        </p>
        <i class="fa fa-eye"></i>
    </div>
    <div class="comments__date-avatar comments__date-avatar--profile">
        <figure class="bg-transparent">
            <a href="{{$user->url()}}">
                <img src="{{$user->avatar('small')}}" alt="{{$user->displayName()}}" title="{{$user->displayName()}}"  onerror="this.src='/assets/img/default.jpg'">
            </a>
        </figure>
        <div class="comments__date bg-transparent">
            <em>{{$time->format('j')}}</em>
            <span>{{$time->format('%B')}}</span>
            <span>{{$time->format('Y')}}</span>
        </div>
    </div>
    <div class="profile__twits-content profile__twits-content--text">
        @include('frontend.layouts.tweets.PublishTweet')


        @php $isEnded = !empty($tweet->content['is_ended']); @endphp
        <div class="profile__twits-text-ttl">{{$tweet->title}}</div>
        <div class="row">
            <div class="col-xl-15 mx-auto">
                <figure class="profile__twits-text-img text-center">
                    <a href="{{$competition->url()}}" title="{{$competition->title}}">
                        <img style="max-width: 500px" src="{{$competition->thumbnail('sm-thumb')}}" alt="{{$competition->title}}" title="{{$competition->title}}">
                    </a>
                </figure>
            </div>
            <div class="col-xl-18">
                <div class="profile__twits-text-caption">
                    <h2>
                        <a href="{{$competition->url()}}" title="{{$competition->title}}">{{$competition->title}}</a>
                    </h2>
                    <p>{{$competition->excerpt()}}</p>
                    @if($isEnded)
                        <a href="{{$competition->url()}}" title="{{$competition->title}}" class="profile__twits-txt-more">
                            <i style="font-size: 16px;margin-left: 10px;" class="icon-arr-down-border"></i>
                            مشاهده نتایج
                        </a>
                    @else
                        <a href="{{$competition->url()}}" title="{{$competition->title}}" class="profile__twits-txt-more">
                            <i style="font-size: 16px;margin-left: 10px;" class="icon-arr-down-border"></i>
                            توضیحات بیشتر
                        </a>
                    @endif
                </div>
            </div>
        </div>
        <div class="comments__footer position-relative justify-content-end justify-content-lg-start mt-5">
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
        </div>
        </div>
</div>
