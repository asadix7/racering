
<div class="comments__footer position-relative justify-content-end justify-content-lg-start">
    <div class="comments__like toggleLikeEvent ml-3 {{has_like($tweet,'active','like')}}" data-type="{{$tweet->getMorphClass()}}" data-id="{{$tweet->id}}">
        <i class="icon-like"></i>
        {{--<span>می پسندم</span>--}}
        <em class="counter">{{$tweet->likes()->where(['action' => 'like'])->count()}}</em>
    </div>
    <div class="comments__like toggleDislikeEvent ml-3 {{has_like($tweet,'active','dislike')}}" data-type="{{$tweet->getMorphClass()}}" data-id="{{$tweet->id}}">
        <i class="icon-dislike"></i>
        {{--<span>نمیپسندم</span>--}}
        <em class="counter">{{$tweet->likes()->where(['action' => 'dislike'])->count()}}</em>
    </div>
    <div class="d-none d-lg-flex">
        <div class="comments__like ml-0 ml-lg-2" onclick="actions(this)" data-action="delete-tweet" data-id="{{$tweet->id}}">
            <i class="icon-remove-circle"></i>
            <span>حذف</span>
        </div>
        @if($tweet->report <= 0)
            <div title="گزارش خطا" class="comments__like ml-0 ml-lg-2 report_comment"
                 data-type="Comment" data-id="{{$tweet->id}}">
                <i class="icon-alert"></i>
                <span>گزارش خطا</span>
            </div>
        @endif
        <div class="comments__like ml-0 ml-lg-2 reply-to-tweet">
            <i class="icon-arr-left-down-curve"></i>
            <span>پاسخ</span>
            <em class="counter">{{$replies_count = $tweet->replies()->count()}}</em>
        </div>

        <div class="comments__like ml-0 ml-lg-2 attachedComment"
             data-id="{{ $parentID ?? 0}}">
            <i class="icon-alert"></i>
            <span>پیوند ثابت</span>
        </div>
    </div>

    <div class="comments__dropdown-toggle d-block d-lg-none">
        <i class="icon-arr-l-no-d"></i>
    </div>

    <div class="comments__dropdown-menu d-none">
    @if($tweet->canDelete())
        <div class="comments__like comments__dropdown-item" onclick="actions(this)" data-action="delete-tweet" data-id="{{$tweet->id}}">
            <i class="icon-remove-circle"></i>
            <span>حذف</span>
        </div>
    @endif
    @if($tweet->report <= 0)
    <div title="گزارش خطا" class="comments__like comments__dropdown-item report_comment"
         data-type="Comment" data-id="{{$tweet->id}}">
        <i class="icon-alert"></i>
        <span>گزارش خطا</span>
    </div>
@endif
    <div class="comments__like reply-to-tweet comments__dropdown-item">
        <i class="icon-arr-left-down-curve"></i>
        <span>پاسخ</span>
        <em class="counter">{{$replies_count = $tweet->replies()->count()}}</em>
    </div>

    <div class="comments__like attachedComment comments__dropdown-item"
         data-id="{{ $parentID ?? 0}}">
        <i class="icon-alert"></i>
        <span>پیوند ثابت</span>
    </div>

</div>
</div>
