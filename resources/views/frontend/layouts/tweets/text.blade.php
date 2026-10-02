 @php
     $className = is_null($tweet->parent_id) ? "isParent" : "" ;
     $parentID = is_null($tweet->parent_id) ? $tweet->id : $tweet->parent_id ;

 @endphp

<div

     data-displayName="{{$user->displayName()}}"
     data-type="{{$tweet->type->value}}"
     data-id="{{$tweet->id}}"
     data-cmid="{{$tweet->id}}"
     id="tweets{{$tweet->id}}"

     class="profile__twits {{$className}}">
    <div style="font-size: 16px;
  font-weight: bold;display: flex;
  align-items: center;">
        <p style="margin-left: 5px">
            {{$tweet->views_count}}
        </p>
        <i class="fa fa-eye"></i>
    </div>
    @include('frontend.layouts.tweets.ShowDetails.senderInfo')

    <div class="profile__twits-content profile__twits-content--text">
        <div class="profile__twits-title">

            @include('frontend.layouts.tweets.ShowDetails.PublishTweet')

            <span><a href="{{$user->url()}}">{!! $user->blueTick()?'<i class="icon-blue-tick"></i>':'' !!} {{$user->displayName()}}</a> نوشته</span>

        </div>
        <div class="profile__twits-text-ttl">
            <div class="title font-weight-bold" style="font-size: 20px">
                {{$tweet->title}}
            </div>
            <div class="content">

                {!! @$tweet->content['text'] !!}

                @include('frontend.layouts.tweets.ShowDetails.showUserTags')

            </div>
        </div>


        @include('frontend.layouts.tweets.ShowDetails.actions')



        @if(/*is_null($tweet->parent_id) &&*/ $replies_count ?? 0  > 0)
            <div class="tweet-replies" data-parentid="{{$tweet->parent_id}}" data-total="{{$replies_count}}">
                @foreach($tweet->replies as $tweet)
                    {!! $tweet->render() !!}
                @endforeach
            </div>
        @endif

    </div>
</div>
