{{--
    Wall post: "competition created" (Figma 14:77946).
    Props: $post (Tweet of type competition), $competition (Competition)
--}}
<article class="feed-post-card competition-post" data-id="{{ $post->id }}" data-url="{{ route('dashboard.tweets.show', $post->id) }}">
    @include('frontend.dashboard.partials.competition-post-body', ['post' => $post, 'competition' => $competition])
    @include('frontend.dashboard.partials.post-footer', ['post' => $post])
</article>
