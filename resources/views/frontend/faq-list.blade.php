@extends('frontend.layouts.master')
@section('title','راهنمای کاربران')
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
                                <span style="font-size:15px">آیا پرسشی دارید که به آن پاسخ نداده‌ایم؟</span>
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

                <div class="col-xl-6 col-lg-7 col-24">
                    <div class="faq-list-right">
                        <div class="faq-hamburger-menu">

								<span class="faq-list-right__title">
									دسترسی سریع و دسته بندی ها
								</span>
                            <button class="faq-hamburger-toggle" aria-label="Toggle FAQ Menu">
                                <span></span>
                                <span></span>
                                <span></span>
                            </button>
                        <div class="faq-list-right__content">
                            <button class="d-block d-lg-none mt-3 faq-hamburger-toggle is-active position-relative bg-transparent" aria-label="Toggle FAQ Menu">
                                <span></span>
                                <span></span>
                                <span></span>
                            </button>
                            <form {{isset($category)?"data-category={$category->id}":""}} onsubmit="searchFAQ(this)">
                                <input name="query" type="search" maxlength="255" placeholder="جستجو از بین پرسش ها">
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
                </div>
                <div class="col-xl-18 col-lg-17  col-24">
                    <!--		breadcrumb-->
                    <div class="breadcrumb @@breadcrumb_modifier">
                        <i class="icon-home2"></i>
                        <ul>
                            <li><a href="{{route('home')}}" title="{{config('app.name')}}">آتوریت</a></li>
                                @isset($category)
                                <li><a href="{{route('faq')}}">مرکز راهنمایی</a></li>
                                @else
                                <li class="breadcrumb__last">مرکز راهنمایی</li>
                                @endisset
                            @isset($category)
                            <li class="breadcrumb__last">{{$category->name}}</li>
                            @endisset
                        </ul>
                    </div>
                    <!-- end-breadcrumb-->
                    <div class="faq-list-left">
                        <div class="faq-list-left__breadcrumb"></div>
                        <div class="faq-list-left__items">
                            @isset($search)
                            <div class="faq-list-left-items">
                                <div><p>{{count($list) > 0?"نتیجه های یافت شده برای \"{$search}\" : ":"نتیجه ای برای \"{$search}\" یافت نشد"}}</p></div>
                            </div>
                            @endisset
                            @if(count($list) > 0)
                                @foreach($list as $faq)
                                <div class="faq-list-left-items">
                                    <a href="{{route('faq.single',$faq->slug)}}"><h2>{{$faq->question}}</h2></a>
                                    <div>
                                        <p>{{$faq->excerpt()}}</p>
                                        <a href="{{route('faq.single',$faq->slug)}}">مشاهده پاسخ</a>
                                    </div>
                                </div>
                                @endforeach
                            @elseif(!isset($search))
                                <div class="faq-list-left__show-items">
                                    <div>
                                    <span>پرسشی وجود ندارد</span>
                                    </div>
                                </div>
                            @endif
                            @if($countAll > ($page * $limit))
                                <div class="faq-list-left__show-items">
                                    <a {{isset($category)?"data-category={$category->id}":""}} {{isset($search)?"data-search=".urlencode($search):""}} onclick="showMore(this)">مشاهده بیشتر</a>
                                    <div>
                                        <span class="countRemain">{{$countAll - ($page * $limit)}}</span>
                                        <span>پرسش دیگر</span>
                                    </div>
                                </div>
                            @endif

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        $(document).ready(function() {
            var $faqToggle = $('.faq-hamburger-toggle');
            var $faqContent = $('.faq-list-right__content');
            var $faqWrapper = $('.faq-hamburger-menu');


            $faqToggle.on('click.faq', function() {
                $faqContent.toggleClass('is-open');
                // $faqToggle.toggleClass('is-active');
                $faqWrapper.toggleClass('is-open');
                $('body').css('overflow', $faqContent.hasClass('is-open') ? 'hidden' : '');
            });

            $faqWrapper.on('click.faq', function(event) {
                if ($(event.target).is($faqWrapper)) {
                    $faqContent.removeClass('is-open');
                    $faqToggle.removeClass('is-active');
                    $faqWrapper.removeClass('is-open');
                    $('body').css('overflow', '');
                }
            });
        });
        let page = {{$page+1}};
        let limit = {{$limit}};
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
                        html += `<div class="faq-list-left-items">
                                    <a href="${item.url}"><h2>${item.question}</h2></a>
                                    <div>
                                        <p>${item.excerpt}</p>
                                        <a href="${item.url}">مشاهده پاسخ</a>
                                    </div>
                                </div>`;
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
                    Toast.fire({
                        'title': 'مشکلی در دریافت اطلاعات پیش آمد',
                        'icon': 'error'
                    });
                }
            });
        }
        function searchFAQ(form){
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
                    html += `<div class="faq-list-left-items">
                                <div><p>${response.items.length === 0?`نتیجه ای برای "${$(form).children('[name=query]').val()}" یافت نشد`:`نتیجه های یافت شده برای "${$(form).children('[name=query]').val()}" :`}</p></div>
                            </div>`;
                    response.items.map(function(item){
                        html += `<div class="faq-list-left-items">
                                    <a href="${item.url}"><h2>${item.question}</h2></a>
                                    <div>
                                        <p>${item.excerpt}</p>
                                        <a href="${item.url}">مشاهده پاسخ</a>
                                    </div>
                                </div>`;
                    });
                    const countRemain = response.countAll - (limit * page);
                    if(countRemain > 0){
                        html += `<div class="faq-list-left__show-items">
                                    <a data-search="${encodeURIComponent($(form).children('[name=query]').val())}" ${$(form).data('category')?`data-category='${$(form).data('category')}'`:''} onclick="showMore(this)">مشاهده بیشتر</a>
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
                    Toast.fire({
                        'title': 'مشکلی در دریافت اطلاعات پیش آمد',
                        'icon': 'error'
                    });
                }
            });
        }
    </script>
@endsection
