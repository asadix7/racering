@php
    $extraClass   = $extraClass   ?? '';
    $imageSize    = $imageSize    ?? 'md-thumb';
    $blog_image   = str_contains($post->thumbnail()->url($imageSize), 'default-thumbnail')
        ? getImage($post['postPictures'], 0, $imageSize)
        : $post->thumbnail()->url($imageSize);
    $category     = $post->categories()->first();
    $postViews    = number_format(visits($post)->count());
    $postComments = $post->comments_count ?? $post->comments()->count();
@endphp

<a href="{{ route('blog.single', $post->slug) }}" title="{{ $post->title }}" class="bp-custom-card {{ $extraClass }}">
    <div class="bp-card-img-wrapper">
        <img src="{{ $blog_image }}" alt="{{ $post->title }}" title="{{ $post->title }}">
    </div>
    <div class="bp-card-content">
        <div class="bp-card-label-row">
            <div class="bp-card-tag">{{ $category->name ?? 'بدون دسته بندی' }}</div>
            <div class="bp-card-readtime">
                <img src="{{ asset('assets/img/icons/blog-read-time.svg') }}" width="16" height="16" alt="">
                <span>{{ estimatedReadingTime($post->content) }}</span>
            </div>
        </div>
        <h3 class="bp-card-title">{{ $post->title }}</h3>
        <p class="bp-card-desc">{{ $post->excerpt() }}</p>
        <div class="bp-card-footer">
            <span class="bp-card-time">{{ $post->created_at->diffForHumans() }}</span>
            <div class="bp-card-stats">
                <div class="bp-card-stat">
                    <span>{{ $postComments }}</span>
                    <img src="{{ asset('assets/img/icons/blog-comments.svg') }}" width="16" height="16" alt="">
                </div>
                <div class="bp-card-stat">
                    <span>{{ $postViews }}</span>
                    <img src="{{ asset('assets/img/icons/blog-views.svg') }}" width="16" height="16" alt="">
                </div>
            </div>
        </div>
    </div>
</a>
