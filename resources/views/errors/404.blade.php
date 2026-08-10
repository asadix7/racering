@extends('frontend.layouts.master')
@section('content')
    <div class="wrapper">
    <div class="not-found-con">
        <div class="container container--1500">
            <div class="row">
                <div class="col-24 width-header-snake">
                    <div class="not-found-header">
                        <img class="dark-image" src="{{ asset('assets/img/404.svg') }}" alt="">
                        <img class="light-image" src="{{ asset('assets/img/404-light.svg') }}" alt="">
                        <div class="not-found-header__mid mt-3">
                            <span>صفحه مورد نظر پیدا نشد</span>
                            <span>حالا قبل از رفتن به صفحه اصلی یک دست بازی بزن</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-24 width-main-snake">
                    <div class="not-found-main bg-white">
                        <div class="not-found-main__action">
                            <div>
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                    <g>
                                        <g>
                                            <path fill="#dd293f" d="M0 0h24v24H0z"/>
                                        </g>
                                    </g>
                                </svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="124" height="24" viewBox="0 0 124 24">
                                    <g>
                                        <g>
                                            <path fill="#c5cfda" d="M0 0h24v24H0z"/>
                                        </g>
                                        <g>
                                            <path fill="#c5cfda" d="M25 0h24v24H25z"/>
                                        </g>
                                        <g>
                                            <path fill="#c5cfda" d="M50 0h24v24H50z"/>
                                        </g>
                                        <g>
                                            <path fill="#c5cfda" d="M75 0h24v24H75z"/>
                                        </g>
                                        <g>
                                            <path fill="#c5cfda" d="M100 0h24v24h-24z"/>
                                        </g>
                                    </g>
                                </svg>
                            </div>
                            <a onclick="init()">Press Any Key To Start</a>
                        </div>
                        <canvas id="myCanvas">
                        </canvas>
                    </div>
                </div>
            </div>
{{--            <div class="row">--}}
{{--                <div class="col-24 width-footer-snake">--}}
{{--                    <div class="not-found-footer">--}}
{{--                        <div class="not-found-footer__right">--}}
{{--                            <img src="{{config('app.logo')}}" alt="{{config('app.name')}}">--}}
{{--                            <div>--}}
{{--                                <span>در آتوریت می توانیم :</span>--}}
{{--                                <span>{{config('app.theme.weCan.0')}}</span>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                        <div class="not-found-footer__left">--}}
{{--                            <span>Design with creativity and </span>--}}
{{--                            <span><a href="https://deeara.ir">Atorit</a></span>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--            </div>--}}
        </div>
    </div>

    <script src="{{asset('assets/js/script-404.js')}}"></script>
</div>
@endsection
