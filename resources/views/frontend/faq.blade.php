@extends('frontend.layouts.master')
@section('title',$faq->question)

<style>
    .faq-breadcrumb {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 0;
        justify-content: flex-end;
        margin-bottom: 16px;
        padding: 0 16px;
    }

    .faq-breadcrumb__item {
        align-items: center;
        border-radius: 2px;
        color: #f7f7f7;
        display: inline-flex;
        font-family: var(--Font-family-font-family-body, "Yekan Bakh FaNum VF", var(--font-family));
        font-size: 14px;
        font-weight: 400;
        line-height: 20px;
        min-height: 28px;
        padding: 4px 10px;
    }

    .faq-breadcrumb__item,
    .faq-breadcrumb__item:hover,
    .faq-breadcrumb__item:focus {
        text-decoration: none;
    }

    .faq-breadcrumb__item--current {
        color: rgba(247, 247, 247, 0.6);
    }

    .faq-breadcrumb__icon-wrap {
        align-items: center;
        display: inline-flex;
        justify-content: center;
        min-height: 28px;
        padding: 6px 4px;
    }

    .faq-breadcrumb__home {
        display: block;
        height: 16px;
        width: 16px;
    }

    .faq-breadcrumb__chevron {
        display: block;
        height: 8.333px;
        width: 5px;
    }

    .faq-breadcrumb__chevron--light {
        display: none;
    }

    body.light-mode .faq-breadcrumb__item {
        color: #181d27;
    }

    body.light-mode .faq-breadcrumb__item--current {
        color: rgba(24, 29, 39, 0.6);
    }

    body.light-mode .faq-breadcrumb__chevron--dark {
        display: none;
    }

    body.light-mode .faq-breadcrumb__chevron--light {
        display: block;
    }

    body.light-mode .faq-list-menu,
    body.light-mode .faq-list-menu__right a,
    body.light-mode .faq-list-right__title,
    body.light-mode .faq-list-right__content a,
    body.light-mode .faq-left__main__title,
    body.light-mode .faq-left__main__title h1 a {
        color: #181d27;
    }

    body.light-mode .faq-list-right__content input {
        background: #f5f5f5;
        color: #181d27;
    }

    body.light-mode .faq-list-right__content input::placeholder,
    body.light-mode .faq-list-right__content button,
    body.light-mode .faq-left__main__content {
        color: #414651;
    }

    body.light-mode .faq-left__main__content :is(p, li, ul, ol, h1, h2, h3, h4, h5, h6) {
        color: inherit;
    }

    body.light-mode .faq-list-menu__left a,
    body.light-mode .faq-left__main__title div a,
    body.light-mode .faq-left__main__content a {
        color: #d60032;
    }
</style>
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
                        <nav class="faq-breadcrumb" aria-label="Breadcrumb">
                            <a class="faq-breadcrumb__icon-wrap" href="{{route('home')}}" title="{{config('app.name')}}">
                                <img class="faq-breadcrumb__home" src="{{asset('assets/img/faq-breadcrumb-home.svg')}}" alt="{{config('app.name')}}">
                            </a>
                            <span class="faq-breadcrumb__icon-wrap" aria-hidden="true">
                                <img class="faq-breadcrumb__chevron faq-breadcrumb__chevron--dark" src="{{asset('assets/img/faq-breadcrumb-chevron-dark.svg')}}" alt="">
                                <img class="faq-breadcrumb__chevron faq-breadcrumb__chevron--light" src="{{asset('assets/img/faq-breadcrumb-chevron-light.svg')}}" alt="">
                            </span>
                            <a class="faq-breadcrumb__item" href="{{route('faq')}}">مرکز راهنمایی</a>
                            <span class="faq-breadcrumb__icon-wrap" aria-hidden="true">
                                <img class="faq-breadcrumb__chevron faq-breadcrumb__chevron--dark" src="{{asset('assets/img/faq-breadcrumb-chevron-dark.svg')}}" alt="">
                                <img class="faq-breadcrumb__chevron faq-breadcrumb__chevron--light" src="{{asset('assets/img/faq-breadcrumb-chevron-light.svg')}}" alt="">
                            </span>
                            <span class="faq-breadcrumb__item faq-breadcrumb__item--current">{{\Illuminate\Support\Str::limit($faq->question,\App\Models\FAQ::EXCERPT_LENGTH)}}</span>
                        </nav>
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
