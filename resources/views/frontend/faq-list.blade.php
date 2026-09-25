@extends('frontend.layouts.master')
@section('title','راهنمای کاربران')

@php
    $activeCategoryName = isset($category) ? $category->name : 'راهنما';
@endphp

@include('frontend.partials.faq-directory-styles')

@section('content')
    <div class="faq-directory" style="margin-top: 7rem;" data-faq-directory data-category-label="{{$activeCategoryName}}">
        <div class="container container--1500 faq-directory__desktop">
            <div class="row">
                <div class="col-24">
                    <div class="breadcrumb faq-directory__breadcrumb @@breadcrumb_modifier">
                        <i class="icon-home2"></i>
                        <ul>
                            <li><a href="{{route('home')}}" title="{{config('app.name')}}">آتوریت</a></li>
                            @isset($category)
                                <li><a href="{{route('faq')}}">مرکز راهنمایی</a></li>
                                <li class="breadcrumb__last">{{$category->name}}</li>
                            @else
                                <li class="breadcrumb__last">مرکز راهنمایی</li>
                            @endisset
                        </ul>
                    </div>
                    <div class="faq-directory__hero">
                        <h1 class="faq-directory__title">مرکز راهنمایی و سوالات متداول</h1>
                        <div class="faq-directory__ask">
                            <span>پاسخ خود را پیدا نکردید؟</span>
                            <button type="button" class="faq-directory__ask-link" data-faq-open>
                                <span>پرسیدن سوال</span>
                                <i class="icon-question-mark-border"></i>
                            </button>
                        </div>
                    </div>
                    <div class="faq-directory__layout">                        <div class="faq-directory__main">
                            <div class="faq-directory__items faq-list-left__items">
                                @isset($search)
                                    <div class="faq-directory__status">
                                        {{count($list) > 0?"نتیجه های یافت شده برای \"{$search}\" : ":"نتیجه ای برای \"{$search}\" یافت نشد"}}
                                    </div>
                                @endisset
                                @if(count($list) > 0)
                                    @foreach($list as $faq)
                                        <article class="faq-directory__card faq-list-left-items" data-faq-card>
                                            <button type="button" class="faq-directory__card-head" data-faq-toggle aria-expanded="false" aria-label="نمایش پاسخ">
                                                                                                <span class="faq-directory__card-toggle" aria-hidden="true">
                                                    <img src="{{asset('assets/img/faq-arrow-left-circle.svg')}}" alt="">
                                                </span>
                                                <h2 class="faq-directory__card-title">{{$faq->question}}</h2>
                                                <span class="faq-directory__tag">{{$activeCategoryName}}</span>

                                            </button>
                                            <div class="faq-directory__card-body">
                                                <div class="faq-directory__card-body-inner">
                                                    <div class="faq-directory__divider"></div>
                                                    <p class="faq-directory__excerpt">{{$faq->excerpt()}}</p>
                                                    <div class="faq-directory__answer">{!! $faq->answer !!}</div>
{{--                                                    <div class="faq-directory__card-foot">--}}
{{--                                                        <span class="faq-directory__action">برای بستن پاسخ دوباره روی این بخش بزنید</span>--}}
{{--                                                        <span class="faq-directory__meta">پرسش راهنما</span>--}}
{{--                                                    </div>--}}
                                                </div>
                                            </div>
                                        </article>
                                    @endforeach
                                @elseif(!isset($search))
                                    <div class="faq-directory__status">پرسشی وجود ندارد</div>
                                @endif
                                @if($countAll > ($page * $limit))
                                    <div class="faq-directory__show-more faq-list-left__show-items">
                                        <a {{isset($category)?"data-category={$category->id}":""}} {{isset($search)?"data-search=".urlencode($search):""}} onclick="showMore(this)">مشاهده بیشتر</a>
                                        <div>
                                            <span class="countRemain">{{$countAll - ($page * $limit)}}</span>
                                            <span>پرسش دیگر</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="faq-directory__sidebar">
                            <div class="faq-directory__surface">
                                <form class="faq-directory__search" {{isset($category)?"data-category={$category->id}":""}} onsubmit="searchFAQ(event,this)">
                                    <button type="submit" aria-label="جستجو"><i class="icon-search"></i></button>
                                    <input name="query" type="search" maxlength="255" placeholder="جستجو از بین پرسش ها">
                                </form>
                                <div class="faq-directory__sidebar-list">
                                    <a class="{{!isset($category) ? 'faq-directory__sidebar-link--active' : ''}}" href="{{route('faq')}}"><span>پرتکرارترین پرسش ها</span></a>
                                    @foreach($categories as $cat)
                                        <a {{isset($category) && $category->id == $cat->id?'class=faq-directory__sidebar-link--active':''}} href="{{route('faq.category',$cat->slug)}}"><span>{{$cat->name}}</span></a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="faq-directory__mobile">
            <h1 class="faq-directory__mobile-title">مرکز راهنمایی و سوالات متداول</h1>
            <form class="faq-directory__search" {{isset($category)?"data-category={$category->id}":""}} onsubmit="searchFAQ(event,this)">
                <input name="query" type="search" maxlength="255" placeholder="جستجو از بین پرسش ها">
                <button type="submit" aria-label="جستجو"><i class="icon-search"></i></button>
            </form>
            <button type="button" class="faq-directory__mobile-toggle" data-faq-mobile-toggle>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span>{{isset($category) ? $category->name : 'پرتکرارترین پرسش ها'}}</span>
            </button>
            <div class="faq-directory__mobile-sidebar" data-faq-mobile-sidebar>
                <div class="faq-directory__surface">
                    <div class="faq-directory__sidebar-list">
                        <a class="{{!isset($category) ? 'faq-directory__sidebar-link--active' : ''}}" href="{{route('faq')}}"><span>پرتکرارترین پرسش ها</span></a>
                        @foreach($categories as $cat)
                            <a {{isset($category) && $category->id == $cat->id?'class=faq-directory__sidebar-link--active':''}} href="{{route('faq.category',$cat->slug)}}"><span>{{$cat->name}}</span></a>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="faq-directory__items faq-list-left__items">
                @isset($search)
                    <div class="faq-directory__status">
                        {{count($list) > 0?"نتیجه های یافت شده برای \"{$search}\" : ":"نتیجه ای برای \"{$search}\" یافت نشد"}}
                    </div>
                @endisset
                @if(count($list) > 0)
                    @foreach($list as $faq)
                        <article class="faq-directory__card faq-list-left-items" data-faq-card>
                            <button type="button" class="faq-directory__card-head" data-faq-toggle aria-expanded="false" aria-label="نمایش پاسخ">
                                                           <span class="faq-directory__card-toggle" aria-hidden="true">
                                    <img src="{{asset('assets/img/faq-arrow-left-circle.svg')}}" alt="">
                                </span>
                                <h2 class="faq-directory__card-title">{{$faq->question}}</h2>
                                <span class="faq-directory__tag">{{$activeCategoryName}}</span>

                            </button>
                            <div class="faq-directory__card-body">
                                <div class="faq-directory__card-body-inner">
                                    <div class="faq-directory__divider"></div>
                                    <p class="faq-directory__excerpt">{{$faq->excerpt()}}</p>
                                    <div class="faq-directory__answer">{!! $faq->answer !!}</div>
{{--                                    <div class="faq-directory__card-foot">--}}
{{--                                        <span class="faq-directory__action">برای بستن پاسخ دوباره روی این بخش بزنید</span>--}}
{{--                                        <span class="faq-directory__meta">پرسش راهنما</span>--}}
{{--                                    </div>--}}
                                </div>
                            </div>
                        </article>
                    @endforeach
                @elseif(!isset($search))
                    <div class="faq-directory__status">پرسشی وجود ندارد</div>
                @endif
                @if($countAll > ($page * $limit))
                    <div class="faq-directory__show-more faq-list-left__show-items">
                        <a {{isset($category)?"data-category={$category->id}":""}} {{isset($search)?"data-search=".urlencode($search):""}} onclick="showMore(this)">مشاهده بیشتر</a>
                        <div>
                            <span class="countRemain">{{$countAll - ($page * $limit)}}</span>
                            <span>پرسش دیگر</span>
                        </div>
                    </div>
                @endif
            </div>
            <div class="faq-directory__ask">
                <span>پاسخ خود را پیدا نکردید؟</span>
                <button type="button" class="faq-directory__ask-link" data-faq-open>
                    <span>پرسیدن سوال</span>
                    <i class="icon-question-mark-border"></i>
                </button>
            </div>
        </div>
        <div class="faq-directory__modal-overlay{{ $errors->any() ? ' is-open' : '' }}" data-faq-modal>
            <div class="faq-directory__modal" role="dialog" aria-modal="true" aria-labelledby="faq-directory-modal-title">
                <div class="faq-directory__modal-header">
                    <h2 id="faq-directory-modal-title" class="faq-directory__modal-title">ایجاد پرسش جدید</h2>

                    <button type="button" class="faq-directory__modal-close" aria-label="بستن" data-faq-close>
                        <i class="icon-close"></i>
                    </button>
                </div>
                <form method="POST" action="{{route('faq.store')}}" class="faq-directory__modal-body">
                    @csrf
                    <p class="faq-directory__modal-intro">ابتدا در سوالات متداول جستجو کنید؛ اگر پاسخ موردنظرتان را پیدا نکردید، سؤال خود را ثبت کنید.</p>
                    @if($errors->any())
                        <ul class="faq-directory__modal-errors">
                            @foreach($errors->all() as $error)
                                <li>{{$error}}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="faq-directory__modal-field">
                        <textarea rows="5" name="question" autocomplete="off" placeholder="سؤال خود را اینجا وارد کنید...">{{old('question')}}</textarea>
                    </div>
                    <div class="faq-directory__modal-suggestions" data-faq-suggestions></div>
                    <div class="faq-directory__modal-hint">
                        <i class="icon-info"></i>
                        <span>پس از بررسی و تأیید توسط تیم پشتیبانی، در بخش سوالات متداول منتشر خواهد شد.</span>
                    </div>
                    <button class="faq-directory__modal-submit" type="submit">ثبت سوال</button>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        @if(session('faq_message'))
        showDashToast(`{{session('faq_message')['ok'] ? 'success' : 'error'}}`, `{{session('faq_message')['text']}}`);
        @endif

        $(document).on('click', '[data-faq-mobile-toggle]', function() {
            const $toggle = $(this);
            const $sidebar = $('[data-faq-mobile-sidebar]');
            $toggle.toggleClass('is-open');
            $sidebar.toggleClass('is-open');
        });

        function setFaqModalState(isOpen) {
            const $modal = $('[data-faq-modal]');
            $modal.toggleClass('is-open', isOpen);
            $('body').toggleClass('faq-directory-modal-open', isOpen);
        }

        $(document).on('click', '[data-faq-open]', function() {
            setFaqModalState(true);
        });

        $(document).on('click', '[data-faq-close]', function() {
            setFaqModalState(false);
        });

        $(document).on('click', '[data-faq-modal]', function(event) {
            if ($(event.target).is('[data-faq-modal]')) {
                setFaqModalState(false);
            }
        });

        $(document).on('keydown', function(event) {
            if (event.key === 'Escape' && $('[data-faq-modal]').hasClass('is-open')) {
                setFaqModalState(false);
            }
        });

        @if($errors->any())
        $('body').addClass('faq-directory-modal-open');
        @endif

        function closeFaqCard($card) {
            const $body = $card.find('.faq-directory__card-body');
            const $toggle = $card.find('[data-faq-toggle]');
            $card.removeClass('is-open');
            $toggle.attr('aria-expanded', 'false');
            $body.css('height', `${$body[0].scrollHeight}px`);
            requestAnimationFrame(function() {
                $body.css('height', '0px');
            });
        }

        function openFaqCard($card) {
            const $body = $card.find('.faq-directory__card-body');
            const $toggle = $card.find('[data-faq-toggle]');
            $card.addClass('is-open');
            $toggle.attr('aria-expanded', 'true');
            $body.css('height', `${$body[0].scrollHeight}px`);
        }

        function resetFaqBodyHeight() {
            $('[data-faq-card].is-open .faq-directory__card-body').css('height', 'auto');
        }

        $(document).on('transitionend', '.faq-directory__card-body', function(event) {
            if (event.originalEvent.propertyName === 'height' && $(this).closest('[data-faq-card]').hasClass('is-open')) {
                $(this).css('height', 'auto');
            }
        });

        $(window).on('resize', function() {
            resetFaqBodyHeight();
        });

        $(document).on('click', '[data-faq-toggle]', function() {
            const $card = $(this).closest('[data-faq-card]');
            const isOpen = $card.hasClass('is-open');
            $('[data-faq-card]').not($card).each(function() {
                closeFaqCard($(this));
            });
            if (isOpen) {
                closeFaqCard($card);
                return;
            }
            openFaqCard($card);
        });

        let page = {{$page+1}};
        let limit = {{$limit}};
        let faqTypingTimer;
        let faqDoneTypingInterval = 500;

        function faqCategoryLabel() {
            return $('[data-faq-directory]').data('category-label') || 'راهنما';
        }

        function renderFaqCard(item) {
            return `<article class="faq-directory__card faq-list-left-items" data-faq-card>
                        <button type="button" class="faq-directory__card-head" data-faq-toggle aria-expanded="false" aria-label="نمایش پاسخ">
                            <span class="faq-directory__card-toggle" aria-hidden="true">
                                <img src="{{asset('assets/img/faq-arrow-left-circle.svg')}}" alt="">
                            </span>
<h2 class="faq-directory__card-title">${item.question}</h2>
                            <span class="faq-directory__tag">${faqCategoryLabel()}</span>

                        </button>
                        <div class="faq-directory__card-body">
                            <div class="faq-directory__card-body-inner">
                                <div class="faq-directory__divider"></div>
                                <p class="faq-directory__excerpt">${item.excerpt}</p>
                                <div class="faq-directory__answer">${item.answer}</div>
                                // <div class="faq-directory__card-foot">
                                //     <span class="faq-directory__action">برای باز کردن پاسخ روی این بخش بزنید</span>
                                //     <span class="faq-directory__meta">پرسش راهنما</span>
                                // </div>
                            </div>
                        </div>
                    </article>`;
        }

        $(document).on('keyup', 'textarea[name=question]', function (){
            clearTimeout(faqTypingTimer);
            faqTypingTimer = setTimeout(function(){
                const value = $('textarea[name=question]').val();
                if(!value) {
                    $('[data-faq-suggestions]').html('');
                    return false;
                }
                $.ajax({
                    url: `{{route('faq.ajax')}}`,
                    type: "POST",
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        page: 1,
                        limit: 3,
                        search: value
                    },
                    success: function(response){
                        if (response.items.length){
                            let html = `<span>آیا سوال شما بین موارد زیر نیست ؟</span>`;
                            response.items.map(function(item){
                                html += `<a href="${item.url}">${item.question}</a>`;
                            });
                            $('[data-faq-suggestions]').html(html);
                        }else {
                            $('[data-faq-suggestions]').html('');
                        }
                    }
                });
            }, faqDoneTypingInterval);
        }).on('keydown', 'textarea[name=question]', function (){
            clearTimeout(faqTypingTimer);
        });

        function showMore(element){
            $(element).addClass('active');
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                page: page
            };
            if($(element).data('search')){
                data.search = decodeURIComponent($(element).data('search'));
            }
            if($(element).data('category')){
                data.category_id = $(element).data('category');
            }

            $.ajax({
                url: `{{route('faq.ajax')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    let html = ``;
                    response.items.map(function(item){
                        html += renderFaqCard(item);
                    });
                    $(html).insertBefore($(element).parent());
                    const countRemain = response.countAll - (limit * page);
                    if(countRemain > 0){
                        $('.countRemain').text(countRemain);
                    }else {
                        $(element).parent().remove();
                    }
                    $(element).removeClass('active');
                    page++;
                },
                error: function(){
                    showDashToast('error', 'مشکلی در دریافت اطلاعات پیش آمد');
                }
            });
        }

        function searchFAQ(event, form){
            event.preventDefault();
            page = 1;
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                page: page,
                search: $(form).children('[name=query]').val()
            };
            if($(form).data('category')){
                data.category_id = $(form).data('category');
            }
            $.ajax({
                url: `{{route('faq.ajax')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    let html = ``;
                    html += `<div class="faq-directory__status">${response.items.length === 0 ? `نتیجه ای برای "${$(form).children('[name=query]').val()}" یافت نشد` : `نتیجه های یافت شده برای "${$(form).children('[name=query]').val()}" :`}</div>`;
                    response.items.map(function(item){
                        html += renderFaqCard(item);
                    });
                    const countRemain = response.countAll - (limit * page);
                    if(countRemain > 0){
                        html += `<div class="faq-directory__show-more faq-list-left__show-items">
                                    <a data-search="${encodeURIComponent($(form).children('[name=query]').val())}" ${$(form).data('category') ? `data-category='${$(form).data('category')}'` : ''} onclick="showMore(this)">مشاهده بیشتر</a>
                                    <div>
                                        <span class="countRemain">${countRemain}</span>
                                        <span>پرسش دیگر</span>
                                    </div>
                                </div>`;
                    }
                    $('.faq-list-left__items').html(html);
                    page++;
                },
                error: function(){
                    showDashToast('error', 'مشکلی در دریافت اطلاعات پیش آمد');
                }
            });
        }
    </script>
@endsection
