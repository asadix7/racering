@if($latestPosts->count() > 0)
<div class="blog__latest-articles">
    <div class="container">
        <h2 class="blog__latest-articles-title">آخرین مطالب</h2>
        <div class="blog__articles-grid">
            @foreach($latestPosts as $post)
                <a href="{{ route('blog.single', $post->slug) }}"
                   class="blog__article-item"
                   title="{{ $post->title }}">
                    <div class="blog__article-thumb">
                        <img src="{{ $post->getImage('md-thumb') }}" alt="{{ $post->title }}" loading="lazy" decoding="async">
                        <x-blog.video-badge :post="$post" size="sm" />
                    </div>
                    <div class="blog__article-body">
                        <div class="blog__article-top">
                            <div class="blog__article-label">
                                <span class="blog__article-read">
                                    {{ $post->readingTime() }} دقیقه
                                    <img src="{{ asset('assets/img/icons/blog-glass.svg') }}" alt="">
                                </span>
                                @if($post->categories->isNotEmpty())
                                    <span class="blog__article-cat">{{ $post->categories->first()->name }}</span>
                                @endif
                            </div>
                            <h3 class="blog__article-title">{{ $post->title }}</h3>
                            <p class="blog__article-excerpt">{{ $post->excerpt() }}</p>
                        </div>
                        <div class="blog__article-foot">
                            <span>{{ verta($post->created_at)->formatDifference() }}</span>
                            <div class="blog__article-stats">
                                <span class="blog__article-stat">
                                    <img src="{{ asset('assets/img/icons/blog-eye.svg') }}" alt="">
                                    {{ number_format($post->visits()->count()) }}
                                </span>
                                <span class="blog__article-stat">
                                    <img src="{{ asset('assets/img/icons/blog-chat-circle-sm.svg') }}" alt="">
                                    {{ $post->comments_count ?? $post->comments()->count() }}
                                </span>
                            </div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="blog__pagination">
            <x-pagination :paginator="$latestPosts" :compact="true" />
        </div>
    </div>
</div>
@endif
