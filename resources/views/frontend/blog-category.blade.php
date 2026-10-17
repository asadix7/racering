@extends('frontend.layouts.master')
@section('title',"بلاگ | {$currentCategory->name}")
@section('content')
<section class="blog blog--category">

    <div class="container">
        <nav class="blog__breadcrumb" aria-label="breadcrumb">
            <a href="{{ route('blog') }}" class="blog__breadcrumb-item" title="{{ config('app.name') }}" aria-label="{{ config('app.name') }}">
                <img src="{{ asset('assets/img/icons/blog-breadcrumb-home.svg') }}" alt="">
            </a>
            <img class="blog__breadcrumb-sep" src="{{ asset('assets/img/icons/blog-breadcrumb-chevron.svg') }}" alt="">
            <a href="{{ route('blog') }}" class="blog__breadcrumb-item" title="وبلاگ">وبلاگ</a>
            <img class="blog__breadcrumb-sep" src="{{ asset('assets/img/icons/blog-breadcrumb-chevron.svg') }}" alt="">
            <span class="blog__breadcrumb-item blog__breadcrumb-item--current">{{ $currentCategory->name }}</span>
        </nav>

        <header class="blog__cat-head">
            <span class="blog__cat-head-label">دسته بندی</span>
            <h1 class="blog__cat-head-title">{{ $currentCategory->name }}</h1>
            @if(!empty($currentCategory->description))
                <p class="blog__cat-head-desc">{{ $currentCategory->description }}</p>
            @endif
            <i class="blog__cat-head-line"></i>
        </header>

        <div class="blog__filters blog__filters--category">
            <div class="blog__filter-tabs">
                <nav>
                    <ul>
                        <li>
                            <a href="{{ route('blog') }}" title="{{ config('app.name') }}">همه پست ها</a>
                        </li>
                        <li>
                            <a href="{{ route('blog', ['sort' => 'latest']) }}">تازه‌ترین ها</a>
                        </li>
                        @foreach($selectedCategories as $category)
                            <li class="{{ $currentCategory->id == $category->id ? 'active' : '' }}">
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
            </form>
        </div>
    </div>

    @php
        $latestPosts   = $posts;
        $featuredPosts = $posts->take(5);
    @endphp

    @include('frontend.partials.blog-featured')

    <div class="blog__glow-zone">
        @include('frontend.partials.blog-carousel')

        <div class="container">
            <div class="blog__baner">
                {!! getBanner('blog.third') !!}
            </div>
        </div>

        @include('frontend.partials.blog-latest-grid')
    </div>
    @include('frontend.partials.blog-suggested')

</section>
@endsection
