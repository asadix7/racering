@extends('frontend.layouts.master')
@section('title',"بلاگ | {$slug}")
@section('content')
    <section class="blog">

        <div class="container">
            <div class="blog__head-out">
                <div class="blog__head-right">
                    <div class="blog__head-right-t">
                        <h1>
                            <i class="icon-alighn-right"></i>
                            {{$slug}}
                        </h1>
                        <nav>
                            <ul>
                                <li>
                                    <a href="{{route('blog')}}" title="{{config('app.name')}}">مقالات</a>
                                </li>

                            </ul>
                        </nav>
                    </div>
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
@endsection
