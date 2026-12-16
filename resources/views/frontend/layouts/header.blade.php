<header class="site-header">
    <div class="container container--1500">
        <div class="header-top">
            <!--mega-menu-responsive-->
            <div class="mega-menu-responsive">
                <i class="icon-alighn-right"></i>
            </div>
            <!--mega-menu-responsive-->
            <div class="header-top__right">
                <div class="header-top__right-color-btn">
                    <i class="icon-sun"></i>
                    <i class="circle-btn"></i>
                </div>
                <nav>
                    <ul class="header-top__right-menus">
                        <li><a href="{{route('home')}}">صفحه اصلی</a></li>
                        @foreach(config('app.nav-menu.main-menu', []) as $link)
                            <li class="{{ $loop->last ? "header-top__new-menu" : "" }}"><a href="{{ $link['url'] }}">
                                    <i></i>
                                    {{$link['title']}}
                                </a></li>
                            @endforeach
                        {{--@foreach(\App\Models\Page::where('publish',1)->get() as $page)--}}
                            {{--<li class="{{ $loop->last ? "header-top__new-menu" : "" }}"><a href="/{{ $page->slug }}">--}}
                                    {{--<i></i>--}}
                                    {{--{{ $page->title }}--}}
                                {{--</a></li>--}}
                            {{--<li>--}}


                        {{--@endforeach--}}
                                <form action="/search/"  onsubmit="event.preventDefault(); window.location.href = '/search/' + this.querySelector('input[name=search]').value;">

                                <div class="cat-tournament__header-bottom-search header-search">

                                    <input id="search1" name="search" type="text"  placeholder="جستجو" style="right: 80px;">
                                    <button type="button"><i class="icon-search"></i></button>
                                </div>
                                </form>
                    </ul>
                </nav>
            </div>
            <div class="header-top__left">
                <span class="header-top__tel-text">پشتیبانی و مشاوره</span>
                <a href="tel:02167618000" class="header-top__tel-number"><em>021</em>67618000</a>
            </div>
        </div>
        <div class="header-bottom">
            <div class="header-bottom__right">
                <h1 class="header-bottom__site-title">
                    <a href="{{route('home')}}">
                        <figure class="header-bottom__site-logo">
                            <img src="{{config('app.logo')}}" alt="site logo">
                        </figure>
                    </a>
                </h1>
                <div class="header-bottom__slider-feature">
                    <span class="header-bottom__slider-feature-text">در {{config('app.name')}} می توانیم :</span>
                    <div class="swiper header-bottom__slider-feature-main">
                        <div class="swiper-wrapper">
                            @foreach((array)config('app.theme.weCan') as $text)
                                <div class="swiper-slide">{{$text}}</div>
                            @endforeach
                        </div>
                        <div class="swiper-pagination"></div>
                    </div>
                </div>
            </div>
            <div class="header-bottom__left text-left">
                <nav class="header-bottom__left-menu">
                    <ul>
                        <li><a href="{{ route('moderators') }}" >
                                <i class="icon-Building"></i>
                                مجریان مسابقات
                            </a></li>
                        @if(config('events_enabled'))
                            <li>
                                <a href="#">
                                    <i class="icon-map-mark"></i>
                                    ایونت ها
                                </a>
                            </li>
                        @endif
                        <li><a href="{{route('competitions')}}">
                                <i class="icon-cup"></i>
                                مسابقات
                            </a></li>
                    </ul>
                </nav>


                @if(Auth::check())
                    @include('frontend.dashboard.layouts.user_profile_drop_down')
                @else
                    <a class="header-bottom__left-account" href="{{route('login')}}">
                        ورود | ثبت نام
                        <i class="icon-user"></i>
                    </a>
                @endif


            </div>
        </div>
    </div>
</header>

<!-- menu-responsive-->
<div class="mega-menu-site-responsive">
    <div class="mega-menu-site-responsive__head">
        <div class="mega-menu-site-responsive__header">
            <i class="icon-close close"></i>
            <img src="/uploads/assets/logo.png" alt="">

        </div>

        <form action="/search/" class="search-header" onsubmit="event.preventDefault(); window.location.href = '/search/' + this.querySelector('input[name=s]').value;">
            <i class="icon-search"></i>
            <input type="text" name="s" placeholder="جستجو کنید ... " autocomplete="off">

        </form>
    </div>
    <div class="mega-menu-site-responsive__body" id="res-menu-body">
        <ul>
            @foreach(config('app.nav-menu.main-menu', []) as $link)
                <li>
                    <a href="{{$link['url']}}" title="">
                        {{$link['title']}}

                    </a>
                </li>
                @endforeach

            <nav class="header-bottom__left-menu">
                <ul>
                    <li><a href="#">
                            <i class="icon-Building"></i>
                            //
                        </a></li>
                    <li><a href="#">
                            <i class="icon-map-mark"></i>
                            ایونت ها
                        </a></li>
                    <li><a href="{{route('competitions')}}">
                            <i class="icon-cup"></i>
                            مسابقات
                        </a></li>
                </ul>
            </nav>
        </ul>


        <ul class="footer-one__left">
            <li>
                <a href="">تهران , میدان ولی عصر , خیابان شقایق , پلاک 17 , واحد 8</a>
                <i class="icon-map-mark"></i>
            </li>
            <li>
                <a href="">021 67618000</a>
                <i class="icon-mobile"></i>
            </li>
            <li>
                <a href="">support@wwwar.com</a>
                <i class=" icon-email "></i>
            </li>
            <li>
                <a href="">فیلم آموزش کار با سایت</a>
                <i class="icon-video-pl"></i>
            </li>
        </ul>
    </div>
</div>

<!--//menu-responsive-->


{{--<div class="overlay" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">--}}
{{--    <div class="popup">--}}
{{--    <div class="modal-dialog" role="document">--}}
{{--        <div class="modal-content">--}}
{{--            <div class="modal-header">--}}
{{--                <h6 class="modal-title" id="exampleModalLabel" data-toggle="modal" data-target="#exampleModal">مجریان مسابقات</h6>--}}
{{--                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="position: absolute;left: 0">--}}
{{--                    <span aria-hidden="true">&times;</span>--}}
{{--                </button>--}}
{{--            </div>--}}
{{--            <div class="modal-body">--}}
{{--                @php--}}
{{--                    $users = \App\Models\User::whereHas('competitions')->get();--}}
{{--                @endphp--}}
{{--                <table class="table table-striped table-bordered t-table-color">--}}
{{--                    <thead>--}}
{{--                    <tr>--}}
{{--                        <th scope="col">#</th>--}}
{{--                        <th scope="col">نام</th>--}}
{{--                        <th scope="col">نام کاربری</th>--}}
{{--                    </tr>--}}
{{--                    </thead>--}}
{{--                    <tbody>--}}
{{--                    @foreach($users as $user)--}}
{{--                        <tr>--}}
{{--                            <td>{{ $loop->index +1 }}</td>--}}
{{--                            <td>{{ $user->displayname() }}</td>--}}
{{--                            <td style="direction: ltr;">{{ $user->username() }}</td>--}}
{{--                        </tr>--}}

{{--                    @endforeach--}}
{{--                    </tbody>--}}
{{--                </table>--}}


{{--            </div>--}}
{{--        </div>--}}
{{--    </div>--}}
{{--    </div>--}}
{{--</div>--}}




