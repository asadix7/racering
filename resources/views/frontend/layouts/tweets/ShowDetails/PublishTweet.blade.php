{{--@if($tweet->publish==0 && isLogin())--}}

    {{--<span style="color: red">این نوشته منتظر تایید برای انتشار است   </span>--}}

    {{--@if($tweet->to_id==auth()->user()->id)--}}
        {{--<div class="comments__like" onclick="actions(this)" data-action="accept-tweet"--}}
             {{--data-id="{{$tweet->id}}"--}}
             {{--id="tweets{{$tweet->id}}">--}}
            {{--<i class="icon-check"></i>--}}
            {{--<span>تایید</span>--}}
        {{--</div>--}}
    {{--@endif--}}

    {{--@if($tweet->from_id==auth()->user()->id)--}}
        {{--<div class="comments__like" onclick="actions(this)" data-action="delete-tweet"--}}
             {{--data-id="{{$tweet->id}}">--}}
            {{--<i class="icon-remove-circle"></i>--}}
            {{--<span>حذف</span>--}}
        {{--</div>--}}
    {{--@endif--}}
{{--@endif--}}