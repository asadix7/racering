@extends('frontend.layouts.master')
@section('title','وبلاگ')
@section('content')
    <section class="blog">
        <div class="container">
            <div class="blog__head-out">
                <div class="blog__head-right">
                    <div class="blog__head-right-t">
                        <h1>
                            <i class="icon-alighn-right"></i>
                            رسانه خبری
                        </h1>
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
                    <span>{{isset($category)?$category->description:config('app.theme.blog.headerSlogan')}}</span>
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
                                    <input id="BtnSearch" type="text" name="s" placeholder="جستجو کنید ..." value="{{request()->s}}"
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
                    </div>
                </div>
            </div>
        </div>
        <div class="container">
            <div class="blog__latest">
                <div class="blog__latest-content">
                    <div class="row p40">

                        <x-blog.item-list :posts="$posts" />




                    </div>
                </div>
            </div>
            <!-- latest-part-->
        </div>
    </section>

    <script>

        $('.search-archive').on('click', function (e) {
            $('#search_form').submit();
        });

    </script>
@endsection
