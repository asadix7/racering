@foreach($replies as $reply)
    @include('frontend.dashboard.partials.tweet-comment', ['reply' => $reply, 'depth' => 0])
    @if(!$loop->last)<div class="cm-divider"></div>@endif
@endforeach
