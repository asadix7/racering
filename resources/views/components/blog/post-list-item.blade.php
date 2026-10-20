@php
/**
 * @var \App\Models\BlogPost $post
 */
@endphp
<a href="{{ route('blog.single', $post->slug) }}" class="blog__post-list-item" title="{{ $post->title }}">
    <div class="blog__post-list-text">
        <div class="blog__post-list-meta">
            <div class="blog__post-list-time">
                <span>{{ verta($post->created_at)->formatDifference() }}</span>
                <i class="blog__post-list-sep"></i>
                <span>{{ $post->readingTime() }} دقیقه</span>
            </div>
            <div class="blog__post-list-comments">
                <span>{{ $post->comments()->count() }}</span>
                <img src="{{ asset('assets/img/icons/blog-chat-circle.svg') }}" alt="">
            </div>
        </div>
        <p class="blog__post-list-title">{{ $post->title }}</p>
    </div>
    <div class="blog__post-list-thumb">
        <img src="{{ $post->getImage('sm-thumb') }}" alt="{{ $post->title }}" loading="lazy" decoding="async">
        <x-blog.video-badge :post="$post" size="xs" />
    </div>
</a>
