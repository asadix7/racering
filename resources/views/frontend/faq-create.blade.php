@extends('frontend.layouts.master')
@section('title','سوالات من')
<style>
    .faq-create-figma {
        position: relative;
    }

    .faq-create-figma__cta {
        align-items: center;
        display: flex;
        gap: 10px;
        justify-content: space-between;
        margin-bottom: 24px;
    }

    .faq-create-figma__cta-copy {
        color: #535862;
        font-size: 14px;
        line-height: 20px;
        margin: 0;
    }

    .faq-create-figma__open,
    .faq-create-figma__menu-trigger {
        align-items: center;
        background: transparent;
        border: 0;
        color: #181d27;
        cursor: pointer;
        display: inline-flex;
        font-size: 12px;
        font-weight: 700;
        gap: 6px;
        line-height: 18px;
        padding: 0;
    }

    .faq-create-figma__open i,
    .faq-create-figma__menu-trigger i {
        color: #f10039;
        font-size: 16px;
    }

    .faq-create-figma__overlay {
        align-items: center;
        background: rgba(10, 11, 13, 0.7);
        backdrop-filter: blur(8px);
        display: flex;
        inset: 0;
        justify-content: center;
        opacity: 0;
        padding: 32px;
        pointer-events: none;
        position: fixed;
        transition: opacity 0.25s ease;
        z-index: 2000;
    }

    .faq-create-figma__overlay.is-open {
        opacity: 1;
        pointer-events: auto;
    }

    .faq-create-figma__dialog {
        background: rgba(11, 13, 16, 0.92);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 24px;
        box-shadow: 0 32px 80px rgba(0, 0, 0, 0.42);
        max-width: 714px;
        overflow: hidden;
        transform: translateY(22px) scale(0.98);
        transition: transform 0.25s ease;
        width: 100%;
    }

    .faq-create-figma__overlay.is-open .faq-create-figma__dialog {
        transform: translateY(0) scale(1);
    }

    .faq-create-figma__dialog-header {
        align-items: center;
        display: flex;
        gap: 8px;
        justify-content: space-between;
        padding: 8px 8px 0;
    }

    .faq-create-figma__dialog-title {
        color: #fff;
        font-size: 16px;
        font-weight: 700;
        line-height: 24px;
        margin: 0;
    }

    .faq-create-figma__close {
        align-items: center;
        background: transparent;
        border: 0;
        border-radius: 12px;
        color: rgba(255, 255, 255, 0.82);
        cursor: pointer;
        display: inline-flex;
        font-size: 18px;
        height: 44px;
        justify-content: center;
        width: 44px;
    }

    .faq-create-figma__close i {
        color: inherit;
    }

    .faq-create-figma__dialog-body {
        padding: 24px;
    }

    .faq-create-figma__intro {
        color: rgba(255, 255, 255, 0.9);
        font-size: 16px;
        font-weight: 600;
        line-height: 24px;
        margin: 0 0 24px;
        text-align: right;
    }

    .faq-create-figma__field {
        background: #252a34;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        margin-bottom: 16px;
        overflow: hidden;
        padding: 12px 20px;
    }

    .faq-create-figma__field textarea {
        background: transparent;
        border: 0;
        box-shadow: none;
        color: #fff;
        display: block;
        font-size: 14px;
        font-weight: 500;
        line-height: 20px;
        min-height: 122px;
        outline: none;
        padding: 0;
        resize: none;
        width: 100%;
    }

    .faq-create-figma__field textarea::placeholder {
        color: #8a909b;
    }

    .faq-create-figma__result {
        margin-bottom: 16px;
    }

    .faq-create-figma__result:empty {
        display: none;
    }

    .faq-create-figma__result span {
        color: rgba(255, 255, 255, 0.72);
        display: block;
        font-size: 13px;
        font-weight: 600;
        line-height: 20px;
        margin-bottom: 8px;
        text-align: right;
    }

    .faq-create-figma__result a {
        color: #ff4d76;
        display: block;
        font-size: 13px;
        font-weight: 600;
        line-height: 22px;
        text-align: right;
    }

    .faq-create-figma__hint {
        align-items: center;
        color: rgba(255, 255, 255, 0.85);
        display: flex;
        font-size: 14px;
        gap: 8px;
        justify-content: flex-end;
        line-height: 20px;
        margin-bottom: 20px;
        text-align: right;
    }

    .faq-create-figma__hint i {
        align-items: center;
        background: rgba(0, 168, 90, 0.22);
        border-radius: 50%;
        color: #00a85a;
        display: inline-flex;
        font-size: 11px;
        height: 18px;
        justify-content: center;
        width: 18px;
    }

    .faq-create-figma__submit {
        background: linear-gradient(180deg, #f10039 0%, #8b0021 100%);
        border: 2px solid rgba(184, 110, 159, 0.82);
        border-radius: 12px;
        box-shadow: 0 1px 1px rgba(0, 0, 0, 0.16), 0 0 1px #b7b7b7, 0 4px 12px rgba(116, 116, 116, 0.24);
        color: #fff;
        display: block;
        font-size: 16px;
        font-weight: 700;
        line-height: 24px;
        padding: 9px 24px;
        text-align: center;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        width: 100%;
    }

    .faq-create-figma__submit:hover {
        box-shadow: 0 10px 24px rgba(241, 0, 57, 0.25);
        transform: translateY(-1px);
    }

    .faq-create-figma__errors {
        background: rgba(241, 0, 57, 0.14);
        border: 1px solid rgba(241, 0, 57, 0.24);
        border-radius: 12px;
        color: #ffb0c1;
        font-size: 13px;
        line-height: 20px;
        list-style: none;
        margin: 0 0 16px;
        padding: 12px 16px;
        text-align: right;
    }

    .faq-create-figma__errors li + li {
        margin-top: 4px;
    }

    body.faq-create-modal-open {
        overflow: hidden;
    }

    body.light-mode .faq-create-figma__cta-copy,
    body.light-mode .faq-create-figma__open,
    body.light-mode .faq-create-figma__menu-trigger {
        color: #181d27;
    }

    body.light-mode .faq-create-figma__overlay {
        background: rgba(10, 11, 13, 0.65);
    }

    body.light-mode .faq-create-figma__dialog {
        background: rgba(255, 255, 255, 0.92);
        border-color: rgba(24, 29, 39, 0.08);
        box-shadow: 0 24px 70px rgba(16, 24, 40, 0.28);
    }

    body.light-mode .faq-create-figma__dialog-title,
    body.light-mode .faq-create-figma__intro,
    body.light-mode .faq-create-figma__hint {
        color: #181d27;
    }

    body.light-mode .faq-create-figma__close {
        color: #535862;
    }

    body.light-mode .faq-create-figma__field {
        background: #f5f5f5;
        border-color: #d5d7da;
    }

    body.light-mode .faq-create-figma__field textarea {
        color: #181d27;
    }

    body.light-mode .faq-create-figma__field textarea::placeholder {
        color: #717680;
    }

    body.light-mode .faq-create-figma__result span {
        color: #535862;
    }

    body.light-mode .faq-create-figma__result a {
        color: #d60032;
    }

    body.light-mode .faq-create-figma__errors {
        background: rgba(214, 0, 50, 0.08);
        border-color: rgba(214, 0, 50, 0.18);
        color: #b42318;
    }

    @media (max-width: 991px) {
        .faq-create-figma__cta {
            align-items: flex-start;
            flex-direction: column-reverse;
        }
    }

    @media (max-width: 767px) {
        .faq-create-figma__cta {
            gap: 8px;
            margin-bottom: 20px;
        }

        .faq-create-figma__open,
        .faq-create-figma__menu-trigger {
            font-size: 13px;
        }

        .faq-create-figma__overlay {
            align-items: flex-end;
            padding: 0;
        }

        .faq-create-figma__dialog {
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
            border-left: 0;
            border-right: 0;
            max-width: none;
            transform: translateY(100%);
        }

        .faq-create-figma__overlay.is-open .faq-create-figma__dialog {
            transform: translateY(0);
        }

        .faq-create-figma__dialog::before {
            background: rgba(255, 255, 255, 0.18);
            border-radius: 999px;
            content: "";
            display: block;
            height: 5px;
            margin: 10px auto 0;
            width: 52px;
        }

        body.light-mode .faq-create-figma__dialog::before {
            background: #23252a;
            opacity: 0.3;
        }

        .faq-create-figma__dialog-header {
            padding-top: 8px;
        }

        .faq-create-figma__dialog-body {
            padding: 16px 16px 24px;
        }

        .faq-create-figma__intro {
            font-size: 14px;
            font-weight: 500;
            line-height: 20px;
        }

        .faq-create-figma__field textarea {
            min-height: 123px;
        }

        .faq-create-figma__hint {
            font-size: 12px;
            line-height: 19px;
        }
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
{{--                            <ul>--}}
{{--                                <li><a href="{{route('faq')}}">کل پرسش ها</a></li>--}}
{{--                                <li><a href="{{route('faq.create')}}">پرسش های من</a></li>--}}
{{--                            </ul>--}}
                        </div>
                        <div class="faq-list-menu__left">
                            <div>
                                <span>پرسش دارید که پاسخ ندادیم  ،</span>
                                <a href="#" class="faq-create-figma__menu-trigger" data-faq-open>ارسال پرسش</a>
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
                    <div class="faq-creat-left faq-create-figma">
                        <div class="faq-create-figma__cta">
                            <p class="faq-create-figma__cta-copy">پاسخ خود را پیدا نکردید؟</p>
                            <button type="button" class="faq-create-figma__open" data-faq-open>
                                <span>پرسیدن سوال</span>
                                <i class="icon-question-mark-border"></i>
                            </button>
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
    <div class="faq-create-figma__overlay{{ $errors->any() ? ' is-open' : '' }}" data-faq-modal>
        <div class="faq-create-figma__dialog" role="dialog" aria-modal="true" aria-labelledby="faq-create-modal-title">
            <div class="faq-create-figma__dialog-header">
                <button type="button" class="faq-create-figma__close" aria-label="بستن" data-faq-close>
                    <i class="icon-close"></i>
                </button>
                <h2 id="faq-create-modal-title" class="faq-create-figma__dialog-title">ایجاد پرسش جدید</h2>
            </div>
            <div class="faq-create-figma__dialog-body">
                <p class="faq-create-figma__intro">ابتدا در سوالات متداول جستجو کنید؛ اگر پاسخ موردنظرتان را پیدا نکردید، سؤال خود را ثبت کنید.</p>
                @if($errors->any())
                    <ul class="faq-create-figma__errors">
                        @foreach($errors->all() as $error)
                            <li>{{$error}}</li>
                        @endforeach
                    </ul>
                @endif
                <form method="POST" action="{{route('faq.store')}}" data-faq-form>
                    @csrf
                    <div class="faq-create-figma__field">
                        <textarea rows="5" class="question-box" name="question" autocomplete="off" placeholder="سؤال خود را اینجا وارد کنید...">{{old('question')}}</textarea>
                    </div>
                    <div class="faq-create-figma__result" data-faq-result></div>
                    <div class="faq-create-figma__hint">
                        <span>پس از بررسی و تأیید توسط تیم پشتیبانی، در بخش سوالات متداول منتشر خواهد شد.</span>
                        <i class="icon-info"></i>
                    </div>
                    <button class="faq-create-figma__submit" type="submit">ثبت سوال</button>
                </form>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        @if(session('faq_message'))
        Toast.fire({
            'icon': `{{session('faq_message')['ok'] ? 'success' : 'error'}}`,
            'title': `{{session('faq_message')['text']}}`
        });
        @endif
        let typingTimer;
        let doneTypingInterval = 500;
        let questionInput = 'textarea[name=question]';

        function setFaqModalState(isOpen) {
            const $modal = $('[data-faq-modal]');
            $modal.toggleClass('is-open', isOpen);
            $('body').toggleClass('faq-create-modal-open', isOpen);
        }

        $(document).on('click', '[data-faq-open]', function (event) {
            event.preventDefault();
            setFaqModalState(true);
        });

        $(document).on('click', '[data-faq-close]', function () {
            setFaqModalState(false);
        });

        $(document).on('click', '[data-faq-modal]', function (event) {
            if ($(event.target).is('[data-faq-modal]')) {
                setFaqModalState(false);
            }
        });

        $(document).on('keydown', function (event) {
            if (event.key === 'Escape' && $('[data-faq-modal]').hasClass('is-open')) {
                setFaqModalState(false);
            }
        });

        @if($errors->any())
        $('body').addClass('faq-create-modal-open');
        @endif

        $(questionInput).on('keyup', function (){
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function(){
                const value = $(questionInput).val();
                if(!value) {
                    $('[data-faq-result]').html('');
                    return false;
                }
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
                                html += `<a href="${item.url}">${item.question}</a>`;
                            });
                            $('[data-faq-result]').html(html);
                        }else if($(`[data-faq-result]`).length){
                            $(`[data-faq-result]`).html('');
                        }
                    }
                });
            }, doneTypingInterval);
        }).on('keydown', function (){
            clearTimeout(typingTimer);
        });
    </script>
@endsection
