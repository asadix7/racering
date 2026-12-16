<footer class="footer-main">
    <div class="container container--1500">

        <div class="footer-two row">
            <section class="col-lg-3 footer-two__sec-one">
                <img class="mb-3" style="width: 185px;" src="{{asset('assets/img/logo.svg')}}" alt="{{config('app.name')}}">

                <ul class="footer-one__left flex-column px-0">
                    <li>
                        <i class="icon-map-mark"></i>
                        <a href=""> خیابان ولی‌عصر , روبه‌روی اداره پست, مجتمع تجاری فرهنگیان , واحد F60</a>
                    </li>
                    <li>
                        <i class="icon-phone"></i>
                        <a href="">09100149100</a>
                    </li>
                    <li>
                        <i class=" icon-email "></i>
                        <a href="">support@Atorit.com</a>
                    </li>
                    {{--                <li>--}}
                    {{--                    <a href="">فیلم آموزش کار با سایت</a>--}}
                    {{--                    <i class="icon-video-pl"></i>--}}
                    {{--                </li>--}}
                </ul>
            </section>
            <section class="col-lg-3 footer-two__sec-access">
                <span>
                    <span>دسترسی سریع</span>
                </span>
                <ul>
                    @foreach(config('app.nav-menu.quick-access', []) as $link)
                        <li><a href="{{$link['url']}}">{{$link['title']}}</a></li>

                        {{--<li><a href="/tournaments">مسابقات </a></li>--}}
                        {{--<li><a href="/rankings">رنکینگ</a></li>--}}
                        {{--<li><a href="/moderators">مجریان مسابقه</a></li>--}}
                        {{--<li><a href="/dashboard/tickets/create">تماس با ما</a></li>--}}
                        {{--<li><a href="/rules">قوانین و شرایط</a></li>--}}
                    @endforeach
                </ul>
            </section>
            <section class="col-lg-3 footer-two__sec-access">
                <span>
                    <span>بخش های کاربری</span>
                </span>
                <ul>
                    @foreach(config('app.nav-menu.user-access', []) as $link)
                        {{--<li><a href="/dashboard">پیشخوان </a></li>--}}
                        {{--<li><a href="/dashboard/wallet">کیف پول</a></li>--}}
                        {{--<li><a href="/dashboard/settings">تنظیمات حساب</a></li>--}}
                        {{--<li><a href="/dashboard/tournaments">مسابقات ایجاد شده</a></li>--}}
                        {{--<li><a href="/dashboard/matches">برنامه بازی‌های من</a></li>--}}
                        <li><a href="{{$link['url']}}">{{$link['title']}}</a></li>

                    @endforeach
                </ul>
            </section>



            <section class="col-lg-3 footer-two__sec-enemad">
                <div class="footer-badges-row">
                    <div class="footer-badge-card">
                        <a referrerpolicy='origin' target='_blank' href='https://trustseal.enamad.ir/?id=627727&Code=ZaI7eFclY1Xi0FJf71nsoAKWuRlxNA4E'>
                            <img referrerpolicy='origin' src='https://trustseal.enamad.ir/logo.aspx?id=627727&Code=ZaI7eFclY1Xi0FJf71nsoAKWuRlxNA4E' alt='نماد اعتماد' style='cursor:pointer' code='ZaI7eFclY1Xi0FJf71nsoAKWuRlxNA4E'>
                        </a>
                    </div>
                    <div class="footer-badge-card">
                        <a href="#" onclick='window.open("https://logo.samandehi.ir/Verify.aspx?id=289641&p=uiwkmcsipfvlgvkaaodsrfth","Popup","toolbar=no,scrollbars=no,location=no,statusbar=no,menubar=no,resizable=0,width=450,height=630,top=30");return false;'>
                            <img referrerpolicy='origin' id = 'rgvjwlaowlaosizpoeukfukz' style = 'cursor:pointer' onclick = 'window.open("https://logo.samandehi.ir/logo.aspx?id=289641&amp;p=odrfaqgwbsiywlbqshwlnbpd", "Popup","toolbar=no, scrollbars=no, location=no, statusbar=no, menubar=no, resizable=0, width=450, height=630, top=30")' alt = 'logo-samandehi' src = 'https://cassit.ir/wp-content/uploads/2024/05/logo-s.png' />                        </a>
                    </div>
                </div>
            </section>


            {{--            <section class="best-game">--}}
            {{--                <div class="best-game__header">--}}
            {{--                    <span>--}}
            {{--                        <i class="icon-ball"></i>--}}
            {{--                        برترین بازی ها--}}
            {{--                    </span>--}}
            {{--                    <em>--}}

            {{--                        <div class="arrow-pre-slider-footer"><i class="icon-arr-l-no-d"></i></div>--}}
            {{--                        <div class="arrow-next-slider-footer"><i class="icon-arr-no-l-up"></i></div>--}}
            {{--                    </em>--}}
            {{--                </div>--}}
            {{--                <div class="swiper best-game-swiper">--}}
            {{--                    <div class="swiper-wrapper ">--}}
            {{--                        <div class="swiper-slide best-game-slide-item">--}}
            {{--                            <em>اف‌سی</em>--}}
            {{--                            <span>EA Sports FC</span>--}}
            {{--                        </div>--}}
            {{--                        <div class="swiper-slide best-game-slide-item">--}}
            {{--                            <em>ای‌فوتبال</em>--}}
            {{--                            <span>EFOOTBALL</span>--}}
            {{--                        </div>--}}
            {{--                        <div class="swiper-slide best-game-slide-item">--}}
            {{--                            <em>تیکن</em>--}}
            {{--                            <span>TEKKEN</span>--}}
            {{--                        </div>--}}
            {{--                        <div class="swiper-slide best-game-slide-item">--}}
            {{--                            <em>کانتر استرایک</em>--}}
            {{--                            <span>Counter Strike</span>--}}
            {{--                        </div>--}}
            {{--                        <div class="swiper-slide best-game-slide-item">--}}
            {{--                            <em>دوتا</em>--}}
            {{--                            <span>DOTA</span>--}}
            {{--                        </div>--}}
            {{--                        <div class="swiper-slide best-game-slide-item">--}}
            {{--                            <em>بازی‌های رو میزی</em>--}}
            {{--                            <span>Board Games</span>--}}
            {{--                        </div>--}}
            {{--                        <div class="swiper-slide best-game-slide-item">--}}
            {{--                            <em>اسنوکر</em>--}}
            {{--                            <span>Snooker</span>--}}
            {{--                        </div>--}}
            {{--                        <div class="swiper-slide best-game-slide-item">--}}
            {{--                            <em>بیلیارد</em>--}}
            {{--                            <span>Biliard</span>--}}
            {{--                        </div>--}}
            {{--                        <div class="swiper-slide best-game-slide-item">--}}
            {{--                            <em>لیگ افسانه‌ها</em>--}}
            {{--                            <span>League of Legends</span>--}}
            {{--                        </div>--}}
            {{--                    </div>--}}
            {{--                </div>--}}
            {{--            </section>--}}
        </div>
        {{--    <div id="Atorit-logo">
                <a target="_blank" href="https://atorit.com">
        --}}{{--
                    <img src="../../assets/img/Atorit.png" alt="">
        --}}{{--
                </a>
            </div>--}}
        <div class="copy-right-text">
            <p>
                کلیه حقوق مادی و معنوی این وب‌سایت متعلق به
                <span class="red">آتوریت</span>
                بوده و دارای مجوز رسمی از وزارت فرهنگ و ارشاد اسلامی به شماره 50/17926 با شناسه 13322 می‌باشد.

            </p>
        </div>
        {{--        <div class="footer-icons">--}}
        {{--            <ul>--}}
        {{--                <li class="icon-facebook"></li>--}}
        {{--                <li class="icon-linkedin"></li>--}}
        {{--                <li class="icon-instagram"></li>--}}
        {{--                <li class="icon-twitter"></li>--}}
        {{--                <li class="icon-whatsapp"></li>--}}
        {{--                <li class="icon-telegram"></li>--}}
        {{--                <li class="icon-download-under-border"></li>--}}
        {{--                <li class="icon-heart1"></li>--}}
        {{--            </ul>--}}
        {{--        </div>--}}
    </div>
</footer>
