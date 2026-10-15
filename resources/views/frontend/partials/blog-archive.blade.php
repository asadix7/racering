<section class="blog">
    <div class="container">
        <div class="blog__archive-head">
            <nav class="blog__breadcrumb" aria-label="breadcrumb">
                <a href="{{ url('/') }}" class="blog__breadcrumb-home" aria-label="خانه">
                    <img src="{{ asset('assets/img/icons/blog-breadcrumb-home.svg') }}" alt="">
                </a>
                <img class="blog__breadcrumb-sep" src="{{ asset('assets/img/icons/blog-breadcrumb-arrow.svg') }}" alt="">
                <a href="{{ route('blog') }}" class="blog__breadcrumb-link">وبلاگ</a>
                <img class="blog__breadcrumb-sep" src="{{ asset('assets/img/icons/blog-breadcrumb-arrow.svg') }}" alt="">
                <span class="blog__breadcrumb-current">{{ $pageTitle }}</span>
            </nav>
            @if(!empty($pageLabel))
                <span class="blog__archive-label">{{ $pageLabel }}</span>
            @endif
            <h1 class="blog__archive-title">{{ $pageTitle }}</h1>
            @if(!empty($pageDescription))
                <p class="blog__archive-desc">{{ $pageDescription }}</p>
            @endif
        </div>
        <form action="{{ route('blog') }}" id="search_form" method="GET" class="blog__filter-search blog__archive-search">
            <button type="submit" class="blog__filter-search-btn" aria-label="جستجو">
                <img src="{{ asset('assets/img/icons/blog-search.svg') }}" alt="">
            </button>
            <input type="text" name="s" placeholder="جستجو ..." value="{{ request()->s }}" autocomplete="off">
            @foreach(request()->except('s', 'page') as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
        </form>
    </div>

    @if($posts->currentPage() === 1 && !request()->filled('s'))
        @if($posts->count() >= 5)
            @include('frontend.partials.blog-featured', ['posts' => $posts])
        @endif
        @include('frontend.partials.blog-carousel', ['posts' => $posts])
    @endif

    <div class="blog__cat-section">
        <div class="blog__green-glow" aria-hidden="true"></div>
    <div class="blog__latest-articles">
        <div class="container">
            <h2 class="blog__latest-articles-title">{{ $gridTitle ?? 'آخرین مطالب' }}</h2>
            @if($posts->count() > 0)
                <div class="blog__articles-grid">
                    @foreach($posts as $post)
                        <a href="{{ route('blog.single', $post->slug) }}"
                           class="blog__article-item"
                           title="{{ $post->title }}">
                            <div class="blog__article-thumb">
                                <img src="{{ $post->getImage('md-thumb') }}" alt="{{ $post->title }}">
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
                @if($posts->hasPages())
                    <div class="blog__pagination">
                        <x-pagination :paginator="$posts" :compact="true" />
                    </div>
                @endif
            @else
                <div class="post-not-found"><span>مقاله‌ای یافت نشد</span></div>
            @endif
        </div>
    </div>
    </div>

    @include('frontend.partials.blog-suggested')
</section>
