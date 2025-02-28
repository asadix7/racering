<!DOCTYPE html>
<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<head>
    <style>
        canvas{
            display: block;
            margin: 0 auto;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="not-found-con">
        <div class="container container--1500">
            <div class="row">
                <div class="col-24 width-header-snake">
                    <div class="not-found-header">
                        <span>خطا صفحه 404</span>
                        <div class="not-found-header__mid">
                            <span>صفحه مورد نظر پیدا نشد</span>
                            <span>حالا قبل از رفتن به صفحه اصلی یک دست بازی بزن</span>
                        </div>
                        <a href="{{route('home')}}">صفحه اصلی</a>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-24 width-main-snake">
                    <div class="not-found-main">

                        <div>
                            <canvas style="max-width: 100%" id="snake" width="608" height="608"></canvas>

                        </div>
                            <div class="not-found-main__action">
                                <a>Press Any Key To Start</a>


                        </div>

                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-24 width-footer-snake">
                    <div class="not-found-footer">
                        <div class="not-found-footer__right">
                            <img src="{{config('app.logo')}}" alt="{{config('app.name')}}">
                            <div>
                                <span>در آتوریت می توانیم :</span>
                                <span>{{config('app.theme.weCan.0')}}</span>
                            </div>
                        </div>
                        <div class="not-found-footer__left">
                            <span>Design with creativity and </span>
                            <span><a href="https://atorit.com">atorit</a> , enjoy the difference</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{asset('assets/snake/snake.js')}}"></script>
</div>
</body>
</html>
