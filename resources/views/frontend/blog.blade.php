@extends('frontend.layouts.master')
@section('title',"مقالات بلاگ")
@section('content')
<section class="blog">
    <div class="container">
        <h1 class="heading">
            <i class="icon-alighn-right"></i>
            رسانه خبری
        </h1>
        <div class="blog__head-out">
            <div class="blog__head-right">
                <div class="blog__head-right-t">
                    <nav>
                        <ul>
                            <li>
                                <a class="active" href="{{route('blog')}}" title="{{config('app.name')}}">مقالات</a>
                            </li>
                            @foreach($selectedCategories as $category)
                                <li><a href="{{route('blog.category',$category->slug)}}" title="{{$category->name}}">{{$category->name}}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                </div>
                <span>{{config('app.theme.blog.headerSlogan')}}</span>
            </div>
            <div class="blog__head-left">
                <form action="{{route('blog')}}" id="search_form" method="GET">
                    <div class="blog__head">
                        <div class="blog__head-select">
                            <div class="select">
                                <select name="sort">
                                    <option value="">ترتیب</option>
                                    @foreach($searchSorts as $sort_id => $sort)
                                        <option value="{{$sort_id}}" {{request()->get('sort') == $sort_id?'selected':''}}>{{$sort}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="select">
                                <select name="category_id">
                                    <option value="">دسته بندی</option>
                                    @foreach($categories as $category)
                                        <option value="{{$category->id}}" {{request()->get('category_id') == $category->id?'selected':''}}>{{$category->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="select">
                                <input class="font-weight-bold" id="BtnSearch" type="text" name="s" placeholder="جستجو کنید ..." value="{{request()->s}}"
                                       autocomplete="off" style="
                                         margin-left: 5px; border: 0; font-family: inherit;
                                        font-size: inherit;
                                        line-height: 23px;left: 70px;padding: 14px 21px;
                                        border-radius: 50px;  border: 1px solid #e6ebf1;outline: none; color: #86919d;font-size: 15px;">
                            </div>


                        </div>
                        <div class="search-archive"  style="position: relative">
                            <i class="icon-search"></i>
                        </div>
                        <input type="submit" style="display: none;"/>
                    </div>
                </form>
            </div>
        </div>
    </div>


    @if($isSliderActive)
           <div class="blog__slider">
        <div class="blog__main-slider">
            <div class="container">
                <div class="swiper-container">
                    <div class="blog__main-slider-navigation">
                        <div class="swiper-next">
                            <i class="icon-arr-right-bold"></i>
                        </div>
                        <div class="swiper-prev">
                            <i class="icon-arr-left-bold"></i>
                        </div>
                    </div>
                    <div class="swiper-wrapper">
                        @foreach($blogSliders as $slide)
                        <div class="swiper-slide">
                            <div class="blog__slider-image">
                                <a href="{{$slide['url']}}" title="{{$slide['title']}}">
                                    <img src="{{$slide['picture']}}" alt="{{$slide['title']}}" title="{{$slide['title']}}">
                                </a>
                                <div class="blog__slider-image-blur">
                                    <img src="{{$slide['picture']}}" alt="{{$slide['title']}}" title="{{$slide['title']}}">
                                </div>
                                @isset($slide['sponsors'])
                                <div class="blog__slider-sponsor">
                                    @foreach($slide['sponsors'] as $sponsor)
                                    <img src="{{$sponsor['picture']}}" alt="{{$sponsor['name']}}" title="{{$sponsor['name']}}">
                                    @endforeach
                                </div>
                                @endisset
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="container">
            <div class="blog__thumb-slider">
                <div class="swiper-container">
                    <div class="swiper-wrapper">
                        @foreach(config('app.theme.sliders.blog') as $slide)
                        <div class="swiper-slide">
                            <div class="blog__thumb-slider-item">
                                {{--<a href="#" title="{{$slide['title']}}">--}}
                                <div>

                                    <span>{{$slide['title']}}</span>
                                </div>
                                {{--</a>--}}
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif



    <div class="container">
        <div class="blog__latest">
            <div class="blog__latest-title">
                <h2>
                    <i class="icon-windows"></i>
                    جدیدترین عناوین
                </h2>
                <div class="blog__latest-menus">
                    <ul>
                        <li class="active"><a href="{{$latestPosts->url($latestPosts->currentPage())}}">همه پست ها</a></li>
                        @foreach($categories->take(4) as $category)
                            <li><a href="{{route('blog.category',$category->slug)}}">{{$category->name}}</a></li>
                        @endforeach
                    </ul>
                </div>
                <a href="{{$latestPosts->nextPageUrl()}}" title="مشاهده بیشتر" class="blog__latest-more">
                    مشاهده بیشتر
                    <i class="icon-arr-left-bold"></i>
                </a>
            </div>
            <div class="blog__latest-content">
                <div class="row p40">

                    <x-blog.item-list :posts="$latestPosts" />



                </div>
            </div>
        </div>
            <div class="blog__baner">
                {!! getBanner('blog.first') !!}
            </div>
        <div class="blog__latest blog__latest--trend">
            <div class="blog__latest-title">
                <h2>
                    <i class="icon-windows"></i>
                    داغ ترین ها
                </h2>
                <div class="blog__latest-menus">
                    <ul>
                        <li class="active"><a href="{{route('blog',['sort'=>'popular'])}}">همه پست ها</a></li>
                        @foreach($categories->take(4) as $category)
                            <li><a href="{{route('blog.category',['slug'=>$category->slug,'sort'=>'popular'])}}">{{$category->name}}</a></li>
                        @endforeach
                    </ul>
                </div>
                <a href="{{route('blog',['sort'=>'popular'])}}" title="مشاهده بیشتر" class="blog__latest-more">
                    مشاهده بیشتر
                    <i class="icon-arr-left-bold"></i>
                </a>
            </div>
            <div class="blog__latest-content">
                <div class="row p40">
                    @foreach($popularPosts as $post)
                        <?php

                            $blog_image = str_contains($post->thumbnail()->url('sm-thumb'), "default-thumbnail") ?
                                getImage($post['postPictures'], 0, $type = 'sm-thumb') :
                                $post->thumbnail()->url('sm-thumb');
                                    ?>

                        <div class="col-xl-6">
                            <article class="post post--@@post-modifier">
                                <figure>
                                    <a href="{{route('blog.single',$post->slug)}}" title="{{$post->title}}">
                                        <img src="{{$blog_image}}" alt="{{$post->title}}" title="{{$post->title}}">
                                    </a>
                                </figure>
                                <h2>
                                    <a href="{{route('blog.single',$post->slug)}}" title="{{$post->title}}">
                                        {{$post->title}}
                                    </a>
                                </h2>
                                <p>{{$post->excerpt()}}</p>
                                <div class="post__footer">
                                    <div class="post__footer-time">
                                        <span>{{$post->readingTime()}}</span>
                                        <em>دقیقه</em>
                                    </div>
                                    <div class="post__footer-date">
                                        {{verta($post->created_at)->format('j . n . Y')}}
                                    </div>
                                    @if(!is_null($category = $post->categories()->first()))
                                        <a class="post-category" href="{{route('blog.category',$category->slug)}}" title="{{$category->name}}">
                                            {{$category->name}}
                                        </a>
                                    @else
                                        <span class="post-category">بدون دسته بندی</span>
                                    @endif
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
            <div class="blog__baner">
                {!! getBanner('blog.second') !!}
            </div>
        <!-- latest-part-->
        <div class="blog__latest-part">
            <div class="row p90">
                @foreach($showPostsFrom->take(3) as $category)
                    <div class="col-xl-8">
                    <div class="blog__latest-conferences">
                        <div class="blog__latest-conferences-ttl">
                            <h2>آخرین {{$category->name}}</h2>
                            <a href="{{route('blog.category',$category->slug)}}" title="{{$category->name}}">
                                مشاهده بیشتر
                                <i class="icon-arr-left-bold"></i>
                            </a>
                        </div>
                        <div class="blog__latest-conferences-content">
                            @if(count($posts = $category->blogPosts()->orderBy('id','DESC')->take(4)->get()) > 0)
                                @foreach($posts as $post)
                                        <?php
                                                    $blog_image = str_contains($post->thumbnail()->url('sm-thumb'), "default-thumbnail") ?
                                                    getImage($post['postPictures'], 0, $type = 'sm-thumb') :
                                                    $post->thumbnail()->url('sm-thumb');
                                    ?>

                                    <article class="tiny-post">
                                <figure>
                                    <a href="{{route('blog.single',$post->slug)}}" title="{{$post->title}}">
                                        <img src="{{$blog_image}}" alt="{{$post->title}}" title="{{$post->title}}">
                                    </a>
                                </figure>
                                <div class="tiny-post__caption">
                                    <h2>
                                        <a href="{{route('blog.single',$post->slug)}}" title="{{$post->title}}">{{$post->title}}</a>
                                    </h2>
                                    <div class="tiny-post__caption-foot">
                                        <div class="tiny-post__caption-foot-time">
                                            <em>{{$post->readingTime()}}</em>
                                            <span>دقیقه</span>
                                        </div>
                                        <span>{{verta($post->created_at)->format('j . n . Y')}}</span>
                                        <a class="post-category" href="{{route('blog.category',$category->slug)}}" title="{{$category->name}}">
                                            {{$category->name}}
                                        </a>
                                    </div>
                                </div>
                            </article>
                                @endforeach
                            @else
                                <div class="post-not-found">
                                    <span>مقاله ای یافت نشد</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @if(count($showPostsFrom) > 0)
            <div class="blog__baner">
                {!! getBanner('blog.third') !!}
            </div>
        @endif
    </div>
</section>
@endsection