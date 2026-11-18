@extends('frontend.layouts.master')
@section('title', $faq->question)

@section('content')
    @include('frontend.partials.faq-directory-styles')
    @include('frontend.partials.rules-directory-styles')
    <section class="faq-directory rules-directory">
        <div class="container container--1500">
            <nav class="breadcrumb faq-directory__breadcrumb" aria-label="مسیر صفحه">
                <i class="icon-home2" aria-hidden="true"></i>
                <ul>
                    <li><a href="{{route('home')}}">آتوریت</a></li>
                    <li><a href="{{route('faq')}}">مرکز راهنمایی</a></li>
                    <li class="breadcrumb__last" aria-current="page">{{\Illuminate\Support\Str::limit($faq->question, \App\Models\FAQ::EXCERPT_LENGTH)}}</li>
                </ul>
            </nav>
            <div class="faq-directory__hero">
                <h1 class="faq-directory__title">مرکز راهنمایی آتوریت</h1>
                <div class="faq-directory__ask">
                    <span>پاسخ خود را پیدا نکردید؟</span>
                    <a class="faq-directory__ask-link" href="{{route('faq.create')}}">پرسیدن سوال <i class="icon-question-mark-border"></i></a>
                </div>
            </div>
            <div class="faq-directory__layout">
                <main class="faq-directory__main">
                    <div class="faq-directory__items">
                        <details class="faq-directory__card" open>
                            <summary class="faq-directory__card-head">
                                <span class="faq-directory__card-toggle" aria-hidden="true"><img src="{{asset('assets/img/faq-arrow-left-circle.svg')}}" alt=""></span>
                                <h2 class="faq-directory__card-title">{{$faq->question}}</h2>
                                <span class="faq-directory__tag">پرسش متداول</span>
                            </summary>
                            <div class="faq-directory__card-body-inner">
                                <div class="faq-directory__divider"></div>
                                <div class="faq-directory__answer">
                                    {!! $faq->answer !!}
                                    @if (\Illuminate\Support\Facades\Auth::check())
                                        <div class="faq-left__main__survey {{is_null($faq->likes()->firstWhere(['user_id' => auth()->id(), 'action' => 'vote'])) ? '' : 'disabled-vote'}}">
                                            <span>این پرسش و پاسخ برای شما مفید بود</span>
                                            <div>
                                                <a data-type="{{$faq->getMorphClass()}}" data-id="{{$faq->id}}" data-value="1" data-disable=".faq-left__main__survey" class="voteEvent">بله، مفید بود</a>
                                                <a data-type="{{$faq->getMorphClass()}}" data-id="{{$faq->id}}" data-value="-1" data-disable=".faq-left__main__survey" class="voteEvent">خیر</a>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </details>
                    </div>
                </main>
                <aside class="faq-directory__sidebar" aria-label="دسته‌بندی پرسش‌ها">
                    <div class="faq-directory__surface">
                        <form class="faq-directory__search" method="GET" action="{{route('faq')}}">
                            <button type="submit" aria-label="جستجو"><i class="icon-search"></i></button>
                            <input name="s" type="search" maxlength="255" placeholder="جستجو در پرسش‌ها" aria-label="جستجو در پرسش‌ها">
                        </form>
                        <button type="button" class="faq-directory__mobile-toggle" aria-expanded="false" aria-controls="faq-category-links">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span>دسته‌بندی پرسش‌ها</span>
                        </button>
                        <div class="faq-directory__sidebar-list" id="faq-category-links">
                            <a href="{{route('faq')}}"><span>پرتکرارترین پرسش‌ها</span></a>
                            @foreach($categories as $category)
                                <a href="{{route('faq.category', $category->slug)}}"><span>{{$category->name}}</span></a>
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
            $('#faq-category-links').toggleClass('is-open', open);
        });
    </script>
@endsection
