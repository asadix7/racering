@props(['post', 'size' => 'md'])
@if($post->isVideo())
    <span class="blog__video-badge blog__video-badge--{{ $size }}" aria-hidden="true">
        <img src="{{ asset('assets/img/icons/blog-video-play-sm.svg') }}" alt="">
    </span>
@endif
