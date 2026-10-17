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
                <button type="submit" class="blog__filter-search-btn" aria-label="جستجو">
                    <img src="{{ asset('assets/img/icons/blog-search.svg') }}" alt="">
                </button>
                <input type="text" name="s" placeholder="جستجو ..." value="{{ request()->s }}" autocomplete="off">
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
    @include('frontend.partials.blog-featured')


    {{-- ═══════════════════════════════════════════════
         3. Latest posts carousel (تازه‌ترین‌ها)
    ═══════════════════════════════════════════════ --}}
    @include('frontend.partials.blog-carousel')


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
                        ->notVideos()
                        ->orderBy('id', 'DESC')
                        ->take(7)
                        ->get();
                @endphp
                <div class="blog__cat-column">
                    {{-- Column header --}}
                    <div class="blog__cat-column-header">
                        <h2 class="blog__cat-column-name">{{ $category->name }}</h2>
                        <a href="{{ route('blog.category', $category->slug) }}"
                           class="blog__cat-column-more"
                           title="{{ $category->name }}">
                            <img src="{{ asset('assets/img/icons/blog-section-arrow.svg') }}" alt="">
                        </a>
                    </div>

                    @if($catPosts->isNotEmpty())
                        {{-- Big card: first post --}}
                        @php $firstPost = $catPosts->first(); @endphp
                        <a href="{{ route('blog.single', $firstPost->slug) }}"
                           class="blog__cat-big-card"
                           title="{{ $firstPost->title }}"
                           style="background-image: url('{{ $firstPost->getImage('lg-thumb') }}')">
                            <x-blog.video-badge :post="$firstPost" />
                            <div class="blog__cat-big-card-meta">
                                <span>{{ verta($firstPost->created_at)->formatDifference() }}</span>
                                <i class="blog__cat-big-card-sep"></i>
                                <span>{{ $firstPost->readingTime() }} دقیقه</span>
                            </div>
                            <h3><span>{{ $firstPost->title }}</span></h3>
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
         4b. Latest videos (آخرین ویدئوها)
    ═══════════════════════════════════════════════ --}}
    @if($videoPosts->count() > 0)
    <div class="blog__videos">
        <div class="container">
            <div class="blog__videos-header">
                <h2 class="blog__videos-title">آخرین ویدئوها</h2>
                @if($videoCategory)
                    <a href="{{ route('blog.category', $videoCategory->slug) }}"
                       class="blog__videos-more"
                       title="{{ $videoCategory->name }}"
                       aria-label="مشاهده همه ویدئوها">
                        <img src="{{ asset('assets/img/icons/blog-videos-arrow.svg') }}" alt="">
                    </a>
                @endif
            </div>
            <div class="blog__videos-grid">
                @foreach($videoPosts as $post)
                    <a href="{{ route('blog.single', $post->slug) }}"
                       class="blog__video-card{{ $loop->first ? ' blog__video-card--big' : '' }}"
                       title="{{ $post->title }}"
                       style="background-image: url('{{ $post->getImage($loop->first ? 'lg-thumb' : 'md-thumb') }}')">
                        <img class="blog__video-card-play"
                             src="{{ asset($loop->first ? 'assets/img/icons/blog-video-play.svg' : 'assets/img/icons/blog-video-play-sm.svg') }}"
                             alt="">
                        <h3 class="blog__video-card-title">{{ $post->title }}</h3>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif


    {{-- ═══════════════════════════════════════════════
         5. Suggested competitions carousel (مسابقات پیشنهادی)
    ═══════════════════════════════════════════════ --}}
    @include('frontend.partials.blog-suggested')


    {{-- ═══════════════════════════════════════════════
         6. Latest articles grid (آخرین مطالب)
    ═══════════════════════════════════════════════ --}}
    @include('frontend.partials.blog-latest-grid')

</section>
@endsection
