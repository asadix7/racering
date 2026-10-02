@extends('frontend.layouts.master')
@section('title',"مقالات بلاگ")
@section('content')
<section class="blog">

    {{-- ═══════════════════════════════════════════════
         1. Filter tabs + Search
    ═══════════════════════════════════════════════ --}}
    <div class="container">
        <div class="blog__filters">
            <div class="blog__filter-tabs">
                <nav>
                    <ul>
                        <li class="active">
                            <a href="{{ route('blog') }}" title="{{ config('app.name') }}">همه پست ها</a>
                        </li>
                        <li>
                            <a href="{{ route('blog', ['sort' => 'latest']) }}">تازه‌ترین ها</a>
                        </li>
                        @foreach($selectedCategories as $category)
                            <li>
                                <a href="{{ route('blog.category', $category->slug) }}" title="{{ $category->name }}">{{ $category->name }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            </div>
            <form action="{{ route('blog') }}" id="search_form" method="GET" class="blog__filter-search">
                <input type="text" name="s" placeholder="جستجو کنید ..." value="{{ request()->s }}" autocomplete="off">
                <button type="submit" class="blog__filter-search-btn">
                    <i class="icon-search"></i>
                </button>
                @foreach(request()->except('s') as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
            </form>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════
         2. Featured posts 3-column grid
    ═══════════════════════════════════════════════ --}}
    @php $featuredPosts = $latestPosts->take(5); @endphp
    @if($featuredPosts->count() > 0)
    <div class="container">
        <div class="blog__featured">
            {{-- Left column: posts 1 & 2 (stacked) --}}
            <div class="blog__featured-stack">
                @foreach($featuredPosts->take(2) as $post)
                    <a href="{{ route('blog.single', $post->slug) }}"
                       class="blog__featured-card"
                       title="{{ $post->title }}"
                       style="background-image: url('{{ $post->getImage('sm-thumb') }}')">
                        <div class="blog__featured-card-overlay">
                            <h3>{{ $post->title }}</h3>
                            <div class="blog__featured-card-meta">
                                <span>{{ verta($post->created_at)->format('j . n . Y') }}</span>
                                <span class="blog__featured-card-sep"></span>
                                <span>{{ $post->readingTime() }} دقیقه</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- Middle column: post 3 (tall) --}}
            @if($featuredPosts->count() >= 3)
                @php $mainPost = $featuredPosts->skip(2)->first(); @endphp
                <div class="blog__featured-main">
                    <a href="{{ route('blog.single', $mainPost->slug) }}"
                       class="blog__featured-card blog__featured-card--tall"
                       title="{{ $mainPost->title }}"
                       style="background-image: url('{{ $mainPost->getImage('lg-thumb') }}')">
                        <div class="blog__featured-card-overlay">
                            <h3>{{ $mainPost->title }}</h3>
                            <div class="blog__featured-card-meta">
                                <span>{{ verta($mainPost->created_at)->format('j . n . Y') }}</span>
                                <span class="blog__featured-card-sep"></span>
                                <span>{{ $mainPost->readingTime() }} دقیقه</span>
                            </div>
                        </div>
                    </a>
                </div>
            @endif

            {{-- Right column: posts 4 & 5 (stacked) --}}
            <div class="blog__featured-stack">
                @foreach($featuredPosts->skip(3) as $post)
                    <a href="{{ route('blog.single', $post->slug) }}"
                       class="blog__featured-card"
                       title="{{ $post->title }}"
                       style="background-image: url('{{ $post->getImage('sm-thumb') }}')">
                        <div class="blog__featured-card-overlay">
                            <h3>{{ $post->title }}</h3>
                            <div class="blog__featured-card-meta">
                                <span>{{ verta($post->created_at)->format('j . n . Y') }}</span>
                                <span class="blog__featured-card-sep"></span>
                                <span>{{ $post->readingTime() }} دقیقه</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif


    {{-- ═══════════════════════════════════════════════
         3. Latest posts carousel (تازه‌ترین‌ها)
    ═══════════════════════════════════════════════ --}}
    @if($latestPosts->count() > 0)
    <div class="blog__latest-carousel">
        <div class="container">
            <h2 class="blog__carousel-title">تازه‌ترین‌ها</h2>
            <div class="blog__carousel-wrap">
                <button class="blog__carousel-nav blog__carousel-nav--prev" type="button" aria-label="قبلی">
                    <i class="icon-arr-right-bold"></i>
                </button>
                <div class="swiper-container blog-carousel-swiper">
                    <div class="swiper-wrapper">
                        @foreach($latestPosts as $post)
                            <div class="swiper-slide">
                                <a href="{{ route('blog.single', $post->slug) }}"
                                   class="blog__carousel-card"
                                   title="{{ $post->title }}"
                                   style="background-image: url('{{ $post->getImage('sm-thumb') }}')">
                                    <span class="blog__carousel-card-time">{{ verta($post->created_at)->format('j . n . Y') }}</span>
                                    <div class="blog__carousel-card-overlay">
                                        <h3>{{ $post->title }}</h3>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
                <button class="blog__carousel-nav blog__carousel-nav--next" type="button" aria-label="بعدی">
                    <i class="icon-arr-left-bold"></i>
                </button>
            </div>
            <div class="blog__carousel-pagination"></div>
        </div>
    </div>
    @endif


    {{-- ═══════════════════════════════════════════════
         4. Category columns  (big-post card + list items)
         Uses: x-blog.big-post and x-blog.post-list-item
    ═══════════════════════════════════════════════ --}}
    @if($showPostsFrom->count() > 0)
    <div class="container">
        <div class="blog__cat-columns">
            @foreach($showPostsFrom->take(3) as $category)
                @php
                    $catPosts = $category->blogPosts()
                        ->where('publish', '1')
                        ->orderBy('id', 'DESC')
                        ->take(7)
                        ->get();
                @endphp
                <div class="blog__cat-column">
                    {{-- Column header --}}
                    <div class="blog__cat-column-header">
                        <span class="blog__cat-column-name">{{ $category->name }}</span>
                        <a href="{{ route('blog.category', $category->slug) }}"
                           class="blog__cat-column-more"
                           title="{{ $category->name }}">
                            <i class="icon-arr-right-bold"></i>
                            مشاهده بیشتر
                        </a>
                    </div>

                    @if($catPosts->isNotEmpty())
                        {{-- Big card: first post --}}
                        @php $firstPost = $catPosts->first(); @endphp
                        <a href="{{ route('blog.single', $firstPost->slug) }}"
                           class="blog__cat-big-card"
                           title="{{ $firstPost->title }}"
                           style="background-image: url('{{ $firstPost->getImage('sm-thumb') }}')">
                            <div class="blog__cat-big-card-overlay">
                                <div class="blog__cat-big-card-meta">
                                    <span>{{ verta($firstPost->created_at)->format('j . n . Y') }}</span>
                                    <i class="blog__cat-big-card-sep"></i>
                                    <span>{{ $firstPost->readingTime() }} دقیقه</span>
                                </div>
                                <h3>{{ $firstPost->title }}</h3>
                            </div>
                        </a>

                        {{-- List items: remaining posts (uses x-blog.post-list-item component) --}}
                        @foreach($catPosts->skip(1) as $post)
                            <x-blog.post-list-item :post="$post" />
                        @endforeach
                    @else
                        <div class="post-not-found">
                            <span>مقاله‌ای یافت نشد</span>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="blog__baner">
            {!! getBanner('blog.third') !!}
        </div>
    </div>
    @endif


    {{-- ═══════════════════════════════════════════════
         5. Suggested competitions carousel (مسابقات پیشنهادی)
    ═══════════════════════════════════════════════ --}}
    @if(isset($suggestedCompetitions) && $suggestedCompetitions->count() > 0)
    <div class="blog__suggested">
        <div class="container">
            <h2 class="blog__suggested-title">مسابقات پیشنهادی</h2>
            <div class="blog__suggested-wrap">
                <button class="blog__suggested-nav blog__suggested-nav--prev" type="button" aria-label="قبلی">
                    <i class="icon-arr-right-bold"></i>
                </button>
                <div class="swiper-container blog-suggested-swiper">
                    <div class="swiper-wrapper">
                        @foreach($suggestedCompetitions as $competition)
                            <div class="swiper-slide blog__suggested-slide">
                                <x-competition-card :competition="$competition" />
                            </div>
                        @endforeach
                    </div>
                </div>
                <button class="blog__suggested-nav blog__suggested-nav--next" type="button" aria-label="بعدی">
                    <i class="icon-arr-left-bold"></i>
                </button>
            </div>
            <div class="blog__suggested-pagination"></div>
        </div>
    </div>
    @endif


    {{-- ═══════════════════════════════════════════════
         6. Latest articles grid (آخرین مطالب)
    ═══════════════════════════════════════════════ --}}
    @if($latestPosts->count() > 0)
    <div class="blog__latest-articles">
        <div class="container">
            <h2 class="blog__latest-articles-title">آخرین مطالب</h2>
            <div class="blog__articles-grid">
                @foreach($latestPosts as $post)
                    <a href="{{ route('blog.single', $post->slug) }}"
                       class="blog__article-item"
                       title="{{ $post->title }}"
                       style="background-image: url('{{ $post->getImage('sm-thumb') }}')">
                        <span class="blog__article-item-time">
                            {{ verta($post->created_at)->format('j . n . Y') }}
                            <span class="blog__article-item-sep"></span>
                            {{ $post->readingTime() }} دقیقه
                        </span>
                        <div class="blog__article-item-overlay">
                            <h3>{{ $post->title }}</h3>
                        </div>
                    </a>
                @endforeach
            </div>
            @if($latestPosts->hasPages())
                <div class="blog__pagination">
                    {{ $latestPosts->links() }}
                </div>
            @endif
        </div>
    </div>
    @endif

</section>
@endsection
