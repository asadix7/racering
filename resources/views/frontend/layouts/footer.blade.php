<footer class="footer-main">
    <div class="container container--1500">
        <div class="footer-one">
            <div class="footer-one__right">
                <img src="{{config('app.logo')}}" alt="{{config('app.name')}}">
                <div>
                    <span>در آتوریت می توانیم :</span>
                    <span>پلتفرم براکت ایجاد کنیم</span>
                </div>
            </div>
            <ul class="footer-one__left">
                <li>
                    <a href=""> خیابان ولی‌عصر , روبه‌روی اداره پست, مجتمع تجاری فرهنگیان , واحد F60</a>
                    <i class="icon-map-mark"></i>
                </li>
                <li>
                    <a href="">09100149100</a>
                    <i class="icon-mobile"></i>
                </li>
                <li>
                    <a href="">support@Atorit.com</a>
                    <i class=" icon-email "></i>
                </li>
                <li>
                    <a href="">فیلم آموزش کار با سایت</a>
                    <i class="icon-video-pl"></i>
                </li>
            </ul>
        </div>
        <div class="footer-two">
            <section class="footer-two__sec-one">
                <p>آتوریت یک پلتفرم هوشمند و منعطف برای ساخت، مدیریت و برگزاری مسابقات آنلاین و حضوری است. از رقابت‌های گیمینگ، ای‌اسپورت و بازی‌های رومیزی تا رویدادهای فرهنگی و آموزشی، همه در آتوریت قابل اجراست. برگزارکنندگان می‌توانند به‌سادگی تورنمنت طراحی کنند، ظرفیت و جوایز تعیین کنند و گزارش‌های دقیق دریافت کنند. در آتوریت، همه چیز برای یک رقابت منظم، منصفانه و حرفه‌ای فراهم است.</p>
            </section>
            <section class="footer-two__sec-access">
                <span>
                    <i class="icon-mouse"></i>
                    <span>دسترسی سریع</span>
                </span>
                <ul>
                    @foreach(config('app.nav-menu')['quick-access'] as $link)
                        <li><a href="{{$link['url']}}">{{$link['title']}}</a></li>

                    {{--<li><a href="/tournaments">مسابقات </a></li>--}}
                    {{--<li><a href="/rankings">رنکینگ</a></li>--}}
                    {{--<li><a href="/moderators">مجریان مسابقه</a></li>--}}
                    {{--<li><a href="/dashboard/tickets/create">تماس با ما</a></li>--}}
                    {{--<li><a href="/rules">قوانین و شرایط</a></li>--}}
                        @endforeach
                </ul>
            </section>
            <section class="footer-two__sec-access">
                <span>
                    <i class="icon-user"></i>
                    <span>بخش های کاربری</span>
                </span>
                <ul>
                    @foreach(config('app.nav-menu')['user-access'] as $link)
                    {{--<li><a href="/dashboard">پیشخوان </a></li>--}}
                    {{--<li><a href="/dashboard/wallet">کیف پول</a></li>--}}
                    {{--<li><a href="/dashboard/settings">تنظیمات حساب</a></li>--}}
                    {{--<li><a href="/dashboard/tournaments">مسابقات ایجاد شده</a></li>--}}
                    {{--<li><a href="/dashboard/matches">برنامه بازی‌های من</a></li>--}}
                    <li><a href="{{$link['url']}}">{{$link['title']}}</a></li>

                        @endforeach
                </ul>
            </section>



            <section class="footer-two__sec-enemad">

                <div class="swiper sec-nemad-slider">

                    <div class="swiper-wrapper">
                        <div class="swiper-slide two">
                            <a referrerpolicy='origin' target='_blank' href='https://trustseal.enamad.ir/?id=627727&Code=ZaI7eFclY1Xi0FJf71nsoAKWuRlxNA4E'><img referrerpolicy='origin' src='https://trustseal.enamad.ir/logo.aspx?id=627727&Code=ZaI7eFclY1Xi0FJf71nsoAKWuRlxNA4E' alt='' style='cursor:pointer' code='ZaI7eFclY1Xi0FJf71nsoAKWuRlxNA4E'></a>
                            <span>نماد اعتماد الکترونیکی</span>
                        </div>
                        <div class="swiper-slide two">
                            <a href="">
                                <img referrerpolicy='origin' id = 'nbqeoeuksizpfukzwlaojxlz' style = 'cursor:pointer' onclick = 'window.open("https://logo.samandehi.ir/Verify.aspx?id=289641&p=uiwkmcsipfvlgvkaaodsrfth", "Popup","toolbar=no, scrollbars=no, location=no, statusbar=no, menubar=no, resizable=0, width=450, height=630, top=30")' alt = 'logo-samandehi' src = 'https://logo.samandehi.ir/logo.aspx?id=289641&p=odrfaqgwbsiywlbqshwlnbpd' />                            </a>
                            <span>نماد ساماندهی</span>
                        </div>
                    </div>

                </div>

                <div class="sec-enemad-border"></div>
            </section>


            <section class="best-game">
                <div class="best-game__header">
                    <span>
                        <i class="icon-ball"></i>
                        برترین بازی ها
                    </span>
                    <em>

                        <div class="arrow-pre-slider-footer"><i class="icon-arr-l-no-d"></i></div>
                        <div class="arrow-next-slider-footer"><i class="icon-arr-no-l-up"></i></div>
                    </em>
                </div>
                <div class="swiper best-game-swiper">
                    <div class="swiper-wrapper ">
                        <div class="swiper-slide best-game-slide-item">
                            <em>اف‌سی</em>
                            <span>EA Sports FC</span>
                        </div>
                        <div class="swiper-slide best-game-slide-item">
                            <em>ای‌فوتبال</em>
                            <span>EFOOTBALL</span>
                        </div>
                        <div class="swiper-slide best-game-slide-item">
                            <em>تیکن</em>
                            <span>TEKKEN</span>
                        </div>
                        <div class="swiper-slide best-game-slide-item">
                            <em>کانتر استرایک</em>
                            <span>Counter Strike</span>
                        </div>
                        <div class="swiper-slide best-game-slide-item">
                            <em>دوتا</em>
                            <span>DOTA</span>
                        </div>
                        <div class="swiper-slide best-game-slide-item">
                            <em>بازی‌های رو میزی</em>
                            <span>Board Games</span>
                        </div>
                        <div class="swiper-slide best-game-slide-item">
                            <em>اسنوکر</em>
                            <span>Snooker</span>
                        </div>
                        <div class="swiper-slide best-game-slide-item">
                            <em>بیلیارد</em>
                            <span>Biliard</span>
                        </div>
                        <div class="swiper-slide best-game-slide-item">
                            <em>لیگ افسانه‌ها</em>
                            <span>League of Legends</span>
                        </div>
                    </div>
                </div>
            </section>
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
                این وبسایت متعلق به
                <span class="red">آتوریت</span>
                است و تمامی حقوق آن محفوظ خواهد‌ بود .
                <br>
                طراحی سایت توسط Atorit.com
            </p>
        </div>
        <div class="footer-icons">
            <ul>
                <li class="icon-facebook"></li>
                <li class="icon-linkedin"></li>
                <li class="icon-instagram"></li>
                <li class="icon-twitter"></li>
                <li class="icon-whatsapp"></li>
                <li class="icon-telegram"></li>
                <li class="icon-download-under-border"></li>
                <li class="icon-heart1"></li>
            </ul>
        </div>
    </div>
</footer>
