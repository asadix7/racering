@foreach($replies as $reply)
    <div class="reply isReply">
        {!! $reply['html'] !!}

        {{-- بررسی وجود پاسخ‌های تو در تو --}}
        @if(isset($reply['replies']) && count($reply['replies']) > 0)
            <div class="nested-replies">
{{--                @include('frontend.layouts.tweets.replies', ['replies' => $reply['replies']])--}}
            </div>
        @endif
    </div>
@endforeach
