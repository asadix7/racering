
<div class="comments__footer row">
    <div class="comments__like toggleLikeEvent col-6 ml-0 col-lg-2 mb-3 {{has_like($tweet,'active','like')}}" data-type="{{$tweet->getMorphClass()}}" data-id="{{$tweet->id}}">
        <i class="icon-like"></i>
        {{--<span>می پسندم</span>--}}
        <em class="counter">{{$tweet->likes()->where(['action' => 'like'])->count()}}</em>
    </div>
    <div class="comments__like toggleDislikeEvent col-6 ml-0 col-lg-2 mb-3 {{has_like($tweet,'active','dislike')}}" data-type="{{$tweet->getMorphClass()}}" data-id="{{$tweet->id}}">
        <i class="icon-dislike"></i>
        {{--<span>نمیپسندم</span>--}}
        <em class="counter">{{$tweet->likes()->where(['action' => 'dislike'])->count()}}</em>
    </div>
    @if($tweet->canDelete())
        <div class="comments__like col-6 ml-0 col-lg-2 mb-3" onclick="actions(this)" data-action="delete-tweet" data-id="{{$tweet->id}}">
            <i class="icon-remove-circle"></i>
            {{--<span>حذف</span>--}}
        </div>
    @endif
    @if($tweet->report <= 0){
    <div title="گزارش خطا" class="comments__like col-6 ml-0 col-lg-2 mb-3  report_comment"
         data-type="Comment" data-id="{{$tweet->id}}">
        <i class="icon-alert"></i>
    </div>`;
@endif
    <div class="comments__like reply-to-tweet col-6 ml-0 col-lg-2 mb-3">
        <i class="icon-arr-left-down-curve"></i>
        {{--<span>پاسخ</span>--}}
        <em class="counter">{{$replies_count = $tweet->replies()->count()}}</em>
    </div>

    <div class="comments__like attachedComment col-6 ml-0 col-lg-2 mb-3"
         data-id="{{ $parentID ?? 0}}">
        <i class="icon-alert"></i>
        {{--<span>پیوند ثابت</span>--}}
    </div>

</div>
