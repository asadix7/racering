@extends('frontend.layouts.master')
@section('title',$rulePost->title)
@section('content')
    <div class="faq-list-menu-container">
        <div class="container container--1500">
            <div class="row">
                <div class="col-24">
                    <div class="faq-list-menu">
                        <div class="faq-list-menu__right">
                            <span style="margin-bottom: 34px;margin-top: 14px;">شرایط و قوانین استفاده از سرویس‌ها و خدمات آتوریت</span>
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
                        <div class="faq-list-right__content">
                            <form method="GET" action="{{route('rules')}}">
                                <input name="s" type="search" maxlength="255" placeholder="جستجو در قوانین">
                                <button><i class="icon-search"></i></button>
                            </form>
                            <ul>
                                @foreach($allRules as $rule)
                                    <li {{$rule->id === $rulePost->id?'class=active':''}}><a href="{{$rule->url()}}">{{$rule->title}}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-xl-18 col-lg-17 col-md-16 col-24">
                    <div class="faq-left">
                        <div id="rules" class="faq-left__main  faq-left__main--rulse">
                            <div class="faq-left__main__title-rulse">
                                <span>قوانین</span>
                                <h1>{{$rulePost->title}}</h1>
                            </div>
                            <div class="faq-left__main__content faq-left__main__content--rules">
                                {!! $rulePost->content !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        window.onload = function() {
            // Check if the viewport width is less than or equal to 768px (mobile threshold)
            if (window.innerWidth <= 768) {
                const rulesSection = document.getElementById('rules');
                if (rulesSection) {
                    rulesSection.scrollIntoView({ behavior: 'smooth' });
                }
            }
        };
    </script>
    @endsection
