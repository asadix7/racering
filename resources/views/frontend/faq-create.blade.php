@extends('frontend.layouts.master')
@section('title','سوالات من')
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
                            <li><a href="{{route('home')}}" title="{{config('app.name')}}">آتوریت</a></li>
                            <li><a href="{{route('faq')}}">مرکز راهنمایی</a></li>
                            <li class="breadcrumb__last">پرسش های من</li>
                        </ul>
                    </div>
                    <!--		end-breadcrumb-->
                    <div class="faq-creat-left">
                        <div class="faq-creat-left__mains">
                            <div class="faq-creat-left__main">
                                <form method="POST" action="{{route('faq.store')}}">
                                    @CSRF
                                    <h1>ایجاد پرسش جدید</h1>
                                    <p>پیش از ایجاد اطمینان داشته باشید پرسش شما وجود نداشته باشد ،  به همین منظور از جستجو کناری استفاده نمایید</p>
                                        <textarea rows="5" class="form-control question-box"  name="question" autocomplete="off" placeholder="پرسش خود را وارد نمایید و بر روی ثبت کلیک نمایید"></textarea>
                                        <div class="faq-creat-left__result"></div>
                                    <button class="bg-success">
                                        <span>ثبت پرسش</span>
                                    </button>
                                </form>
                            </div>

                        </div>
                        @foreach($list as $faq)
                        <div class="faq-list-left-items {{$faq->status == 2?'faq-list-left-items--m':'faq-list-chek'}}">
                            <a {{$faq->status == 2?'href='.route('faq.single',$faq->slug):''}}><h2>{{$faq->question}}</h2></a>
                            <div>
                                <p>{{$faq->status == 2?$faq->excerpt():'پاسخ داده نشده'}}</p>
                                <a {{$faq->status == 2?'href='.route('faq.single',$faq->slug):''}} class="{{$faq->status == 2?'faq-list-left-items__ok':'faq-list-left-items__dif'}}">
                                    @if($faq->status == 2)
                                        مشاهده پاسخ
                                    @elseif($faq->status == 1)
                                        در حال بررسی
                                    @else
                                        رد شده
                                    @endif
                                </a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        @isset($message)
        Toast.fire({
            'icon': `{{$message['ok']?'success':'error'}}`,
            'title': `{{$message['text']}}`
        });
        @endisset
        let typingTimer;
        let doneTypingInterval = 500;
        let questionInput = 'input[name=question]';

        $(questionInput).on('keyup', function (){
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function(){
                const value = $(questionInput).val();
                if(!value)
                    return false;
                let data = {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    page: 1,
                    limit:3,
                    search: value
                };
                $.ajax({
                    url: `{{route('faq.ajax')}}`,
                    type: "POST",
                    data: data,
                    success: function(response){
                        if (response.items.length){
                            let html = `<span>آیا سوال شما بین موارد زیر نیست ؟</span>`;
                            response.items.map(function(item){
                                html += `<a href="${item.url}">${item.question}<a>`;
                            });
                            $('.faq-creat-left__result').html(html);
                        }else if($(`.faq-creat-left__result`).length){
                            $(`.faq-creat-left__result`).html('');
                        }
                    }
                });
            }, doneTypingInterval);
        }).on('keydown', function (){
            clearTimeout(typingTimer);
        });
    </script>
@endsection
