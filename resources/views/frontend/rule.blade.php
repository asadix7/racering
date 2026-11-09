@extends('frontend.layouts.master')
@section('title',$rulePost->title)
@section('content')
    @include('frontend.partials.faq-directory-styles')
    @include('frontend.partials.rules-directory-styles')
    <section class="faq-directory rules-directory">
        <div class="container container--1500">
            <nav class="breadcrumb faq-directory__breadcrumb" aria-label="مسیر صفحه">
                <i class="icon-home2" aria-hidden="true"></i>
                <ul>
                    <li><a href="{{route('home')}}">آتوریت</a></li>
                    <li><a href="{{route('rules')}}">قوانین و مقررات</a></li>
                    <li class="breadcrumb__last" aria-current="page">{{$rulePost->title}}</li>
                </ul>
            </nav>
            <div class="faq-directory__hero">
                <h1 class="faq-directory__title">شرایط و قوانین استفاده از خدمات آتوریت</h1>
                <div class="faq-directory__ask">
                    <span>درباره قوانین پرسش دارید؟</span>
                    <a class="faq-directory__ask-link" href="{{route('faq.create')}}">پرسیدن سوال <i class="icon-question-mark-border"></i></a>
                </div>
            </div>
            <div class="faq-directory__layout">
                <main class="faq-directory__main" id="rules">
                    <div class="faq-directory__items">
                        <details class="faq-directory__card" open>
                            <summary class="faq-directory__card-head">
                                <span class="faq-directory__card-toggle" aria-hidden="true"><img src="{{asset('assets/img/faq-arrow-left-circle.svg')}}" alt=""></span>
                                <h2 class="faq-directory__card-title">{{$rulePost->title}}</h2>
                                <span class="faq-directory__tag">قوانین</span>
                            </summary>
                            <div class="faq-directory__card-body-inner">
                                <div class="faq-directory__divider"></div>
                                <div class="faq-directory__answer">{!! $rulePost->content !!}</div>
                            </div>
                        </details>
                    </div>
                </main>
                <aside class="faq-directory__sidebar" aria-label="دسترسی سریع به قوانین">
                    <div class="faq-directory__surface">
                        <form class="faq-directory__search" method="GET" action="{{route('rules')}}">
                            <button type="submit" aria-label="جستجو"><i class="icon-search"></i></button>
                            <input name="s" type="search" maxlength="255" placeholder="جستجو در قوانین" aria-label="جستجو در قوانین">
                        </form>
                        <button type="button" class="faq-directory__mobile-toggle" aria-expanded="false" aria-controls="rules-links">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>{{$rulePost->title}}</span>
                        </button>
                        <div class="faq-directory__sidebar-list" id="rules-links">
                            @foreach($allRules as $rule)
                                <a @if($rule->id === $rulePost->id) class="faq-directory__sidebar-link--active" @endif href="{{$rule->url()}}"><span>{{$rule->title}}</span></a>
                            @endforeach
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection

@section('script')
    <script>
        $('.rules-directory .faq-directory__mobile-toggle').on('click', function () {
            const open = $(this).attr('aria-expanded') !== 'true';
            $(this).attr('aria-expanded', String(open)).toggleClass('is-open', open);
            $('#rules-links').toggleClass('is-open', open);
        });
    </script>
@endsection
