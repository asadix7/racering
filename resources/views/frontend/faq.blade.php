@extends('frontend.layouts.master')
@section('title',$faq->question)
@section('content')
    <div class="faq-list-menu-container">
            <div class="container container--1500">
                <div class="row">
                    <div class="col-24">
                        <div class="faq-list-menu">
                            <div class="faq-list-menu__right">
                                <span>مرکز راهنمایی</span>
                                <ul>
                                    <li><a href="{{route('faq')}}">کل پرسش ها</a></li>
                                    <li><a href="{{route('faq.create')}}">پرسش های من</a></li>
                                </ul>
                            </div>
                            <div class="faq-list-menu__left">
                                <div>
                                    <span>پرسش دارید که پاسخ ندادیم  ،</span>
                                    <a href="{{route('faq.create')}}">ارسال پرسش</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <div class="faq-list">
            <div class="container container--1500">
                <div class="row p30">
                    <div class="col-xl-6 col-lg-7 col-md-8 col-24">
                        <div class="faq-list-right">
                                    <span class="faq-list-right__title">
                                        دسترسی سریع و دسته بندی ها
                                    </span>
                            <div class="faq-list-right__content">
                                <form method="GET" action="{{route('faq')}}">
                                    <input name="s" type="search" maxlength="255" placeholder="جستجو از بین پرسش ها">
                                    <button><i class="icon-search"></i></button>
                                </form>
                                <ul>
                                    <li><a class="faq-list-right__star" href="{{route('faq')}}">پرتکرارترین پرسش ها</a></li>
                                    @foreach($categories as $cat)
                                        <li><a {{isset($category) && $category->id == $cat->id?'class=active':''}} href="{{route('faq.category',$cat->slug)}}">{{$cat->name}}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-18 col-lg-17 col-md-16 col-24">
                        <!--		breadcrumb-->
                        <div class="breadcrumb @@breadcrumb_modifier">
                            <i class="icon-home2"></i>
                            <ul>
                                <li><a href="{{route('home')}}" title="{{config('app.name')}}">{{config('app.name')}}</a></li>
                                <li><a href="{{route('faq')}}">مرکز راهنمایی</a></li>
                                <li class="breadcrumb__last">{{\Illuminate\Support\Str::limit($faq->question,\App\Models\FAQ::EXCERPT_LENGTH)}}</li>
                            </ul>
                        </div>
                        <!-- end-breadcrumb-->
                        <div class="faq-left">
                            <div class="faq-left__main">
                                <div class="faq-left__main__title">
                                    <h1><a href="{{$faq->url()}}">{{$faq->question}}</a></h1>
                                    @if(count($categories = $faq->categories()->get()) > 0)
                                        <div>
                                            @foreach($categories as $category)
                                                <a href="{{route('faq.category',$category->slug)}}">{{$category->name}}</a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                                <div class="faq-left__main__content">
                                    {!! $faq->answer !!}
                                    @if (\Illuminate\Support\Facades\Auth::check())
                                    <div class="faq-left__main__survey {{is_null($faq->likes()->firstWhere(['user_id'=>auth()->id(),'action'=>'vote']))?'':'disabled-vote'}}">
                                        <span>این پرسش و پاسخ برای شما مفید بود </span>
                                        <div>
                                            <a data-type="{{$faq->getMorphClass()}}" data-id="{{$faq->id}}" data-value="1" data-disable=".faq-left__main__survey" class="voteEvent">بله ، مفید بود</a>
                                            <a data-type="{{$faq->getMorphClass()}}" data-id="{{$faq->id}}" data-value="-1" data-disable=".faq-left__main__survey" class="voteEvent">خیــــر </a>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
@endsection
