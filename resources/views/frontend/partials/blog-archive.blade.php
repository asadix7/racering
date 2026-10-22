{{-- Shared listing layout for blog archive / category / tag pages.
     Expects: $pageTitle, $posts, $selectedCategories, optional $activeCategoryId, $activeAll --}}
<section class="blog">
    <div class="container">
        <div class="blog__filters">
            <div class="blog__filter-tabs">
                <nav>
                    <ul>
                        @php $isLatestTab = request('sort') === 'latest' && empty($activeCategoryId); @endphp
                        <li class="{{ !empty($activeAll) && !$isLatestTab ? 'active' : '' }}">
                            <a href="{{ route('blog') }}" title="{{ config('app.name') }}">همه پست ها</a>
                        </li>
                        <li class="{{ $isLatestTab ? 'active' : '' }}">
                            <a href="{{ route('blog', ['sort' => 'latest']) }}">تازه‌ترین ها</a>
                        </li>
                        @foreach($selectedCategories as $category)
                            <li class="{{ ($activeCategoryId ?? null) == $category->id ? 'active' : '' }}">
                                <a href="{{ route('blog.category', $category->slug) }}" title="{{ $category->name }}">{{ $category->name }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            </div>
            <form action="{{ route('blog') }}" id="search_form" method="GET" class="blog__filter-search">
                <button type="submit" class="blog__filter-search-btn" aria-label="جستجو">
                    <img src="{{ asset('assets/img/icons/blog-search.svg') }}" alt="">
                </button>
                <input type="text" name="s" placeholder="جستجو ..." value="{{ request()->s }}" autocomplete="off">
                @foreach(request()->except('s', 'page') as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
            </form>
        </div>
    </div>

    <div class="blog__latest-articles">
        <div class="container">
            <h1 class="blog__latest-articles-title">{{ $pageTitle }}</h1>
            @if($posts->count() > 0)
                <div class="blog__articles-grid">
                    @foreach($posts as $post)
                        <a href="{{ route('blog.single', $post->slug) }}"
                           class="blog__article-item"
                           title="{{ $post->title }}">
                            <div class="blog__article-thumb">
                                <img src="{{ $post->getImage('md-thumb') }}" alt="{{ $post->title }}">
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
</section>
