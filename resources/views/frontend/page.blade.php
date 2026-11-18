@extends('frontend.layouts.master')
@section('title', $page->title)

@section('content')
    @include('frontend.partials.faq-directory-styles')
    @include('frontend.partials.rules-directory-styles')
    <section class="faq-directory rules-directory">
        <div class="container container--1500">
            <nav class="breadcrumb faq-directory__breadcrumb" aria-label="مسیر صفحه">
                <i class="icon-home2" aria-hidden="true"></i>
                <ul>
                    <li><a href="{{route('home')}}">آتوریت</a></li>
                    <li class="breadcrumb__last" aria-current="page">{{$page->title}}</li>
                </ul>
            </nav>
            <div class="faq-directory__hero">
                <h1 class="faq-directory__title">{{$page->title}}</h1>
            </div>
            <div class="faq-directory__layout">
                <main class="faq-directory__main">
                    <div class="faq-directory__items">
                        @foreach($sections as $section)
                            <details class="faq-directory__card" open>
                                <summary class="faq-directory__card-head">
                                    <span class="faq-directory__card-toggle" aria-hidden="true"><img src="{{asset('assets/img/faq-arrow-left-circle.svg')}}" alt=""></span>
                                    <h2 class="faq-directory__card-title">{{$section['title']}}</h2>
                                </summary>
                                <div class="faq-directory__card-body-inner">
                                    <div class="faq-directory__divider"></div>
                                    <div class="faq-directory__answer">{!! doShortCodes($section['content']) !!}</div>
                                </div>
                            </details>
                        @endforeach
                    </div>
                </main>
                @if($importantPages->count() > 0)
                    <aside class="faq-directory__sidebar" aria-label="دیگر صفحات مهم">
                        <div class="faq-directory__surface">
                            <button type="button" class="faq-directory__mobile-toggle" aria-expanded="false" aria-controls="important-page-links">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <span>دیگر صفحات مهم</span>
                            </button>
                            <div class="faq-directory__sidebar-list" id="important-page-links">
                                @foreach($importantPages as $importantPage)
                                    <a href="{{$importantPage->url()}}"><span>{{$importantPage->title}}</span></a>
                                @endforeach
                            </div>
                        </div>
                    </aside>
                @endif
            </div>
        </div>
    </section>
@endsection

@section('script')
    <script>
        $('.rules-directory .faq-directory__mobile-toggle').on('click', function () {
            const open = $(this).attr('aria-expanded') !== 'true';
            $(this).attr('aria-expanded', String(open)).toggleClass('is-open', open);
            $('#important-page-links').toggleClass('is-open', open);
        });
    </script>
@endsection
