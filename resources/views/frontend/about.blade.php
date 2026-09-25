@extends('frontend.layouts.master')

@section('title', 'درباره ما - آتوریت')

@push('styles')
@endpush

@section('content')
    <div class="container my-5 px-4 px-md-5 d-block d-lg-none">

        <div class="row">
            <div class="col-12 d-flex justify-content-start">
                <div class="top-nav-path">
                    <a href="{{ route('home') }}">
                        <i class="fa-solid fa-house-chimney text-danger"></i>
                    </a>
                    <i class="fa-solid fa-chevron-left mx-1" style="font-size: 10px;"></i>
                    <a href="#">درباره ما</a>
                </div>
            </div>
        </div>
    </div>
    <div class="hero-banner-container d-block d-lg-none">
        <img src="{{ asset('assets/img/about-mobile.svg') }}" alt="آتوریت بنر" class="hero-banner-img">
    </div>
    <div class="container my-5 px-4 px-md-5">
        <div class="row d-none d-lg-block">
            <div class="col-12 d-flex justify-content-start">
                <div class="top-nav-path">
                    <a href="{{ route('home') }}">
                        <i class="fa-solid fa-house-chimney text-danger"></i>
                    </a>
                    <i class="fa-solid fa-chevron-left mx-1" style="font-size: 10px;"></i>
                    <a href="#">درباره ما</a>
                </div>
            </div>
        </div>

        <div class="hero-banner-container d-none d-lg-block">
            <img
                src="{{ asset('assets/img/about/about-hero-dark.png') }}"
                alt="آتوریت بنر"
                class="hero-banner-img theme-dependent-img"
                data-src-dark="{{ asset('assets/img/about/about-hero-dark.png') }}"
                data-src-light="{{ asset('assets/img/about/about-hero-light.png') }}"
            >
        </div>

        <div class="row mb-5">
            <div class="col-12">
                <h2 class="section-title">درباره آتوریت</h2>
                <p class="section-desc">
                    آتوریت یک پلتفرم جامع و نوآورانه در حوزه برگزاری، مدیریت و مشارکت در انواع مسابقات آنلاین و حضوری است که با هدف ارتقاء سطح رقابت‌پذیری، ایجاد عدالت رقابتی، و تسهیل فرآیند برگزاری مسابقات طراحی و توسعه یافته است.
                    <br>
                    این پلتفرم با بهره‌گیری از فناوری‌های روز، تجربه کاربری روان، و زیرساخت فنی قدرتمند، امکان برگزاری مسابقات متنوع در حوزه‌های گیمینگ، مهارتی، علمی، ورزشی، هنری و سایر زمینه‌ها را برای کاربران، برگزارکنندگان و سازمان‌ها فراهم می‌سازد.
                </p>
            </div>
        </div>
        <div class="bg-blob-left" style="top: unset">
            <svg width="100%" height="100%" viewBox="0 0 625 611" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M625 373.5C539.5 486.5 90 572 -60 611C-338.846 611 -441 302.935 -441 152.281C-441 1.62599 2.15417 0 281 0C559.846 0 465 255.251 625 373.5Z" fill="#00B442" fill-opacity="1"/>
            </svg>
        </div>

        <div class="bg-blob-right" style="bottom: unset">
            <svg width="100%" height="100%" viewBox="0 0 541 654" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M1009 283.03C1009 433.685 669.962 654 391.116 654C112.27 654 0 315.435 0 164.781C0 14.1259 440.965 0 719.811 0C998.657 0 1009 132.375 1009 283.03Z" fill="#FDD8E1" fill-opacity="1"/>
            </svg>
        </div>
        <div class="row justify-content-start asymmetric-section">
            <h2 class="section-title">مأموریت آتوریت</h2>
            <div class="col-lg-7 col-md-9 border-accent-right" style="height: auto">
                <p class="section-desc">
                    آتوریت با تکیه بر نوآوری، شفافیت و عدالت، درصدد ایجاد بستری حرفه‌ای، در دسترس و قابل اعتماد برای تمامی علاقه‌مندان به رقابت است؛ بستری که در آن هر فرد یا مجموعه‌ای بتواند مسابقه‌ای برگزار کند، در آن شرکت نماید، یا نقش داور، ناظر، حامی و تحلیل‌گر را ایفا کند.
                </p>
            </div>
        </div>

        <div class="row justify-content-end asymmetric-section mt-4">
            <h2 class="section-title" style="text-align: center;">چشم‌انداز</h2>
            <div class="col-lg-7 col-md-9 border-accent-right" style="height: auto">
                <p class="section-desc">
                    آتوریت یک پلتفرم جامع و نوآورانه در حوزه برگزاری، مدیریت و مشارکت در انواع مسابقات آنلاین و حضوری است که با هدف ارتقاء سطح رقابت‌پذیری، ایجاد عدالت رقابتی، و تسهیل فرآیند برگزاری مسابقات طراحی و توسعه یافته است.
                    <br>
                    این پلتفرم با بهره‌گیری از فناوری‌های روز، تجربه کاربری روان، و زیرساخت فنی قدرتمند، امکان برگزاری مسابقات متنوع در حوزه‌های گیمینگ، مهارتی، علمی، ورزشی، هنری و سایر زمینه‌ها را برای کاربران، برگزارکنندگان و سازمان‌ها فراهم می‌سازد.
                </p>
            </div>
        </div>

        <h2 class="grid-section-title">خدمات اصلی آتوریت</h2>

        <div class="row row-cols-1 row-cols-md-3 g-4">
            <div class="col">
                <div class="feature-card">
                    <div class="feature-img-wrapper">
                        <img src="{{ asset('assets/img/about/Kirby-1.svg') }}" alt="امکان برگزاری مسابقات" class="feature-img">
                    </div>
                    <p class="card-desc">امکان برگزاری مسابقات ساختارمند با تعریف قوانین، زمان‌بندی، جوایز، داوری و امتیازدهی</p>
                </div>
            </div>

            <div class="col">
                <div class="feature-card">
                    <div class="feature-img-wrapper">
                        <img src="{{ asset('assets/img/about/Kirby.svg') }}" alt="پنل حرفه‌ای برگزارکننده" class="feature-img">
                    </div>
                    <p class="card-desc">پنل حرفه‌ای برگزارکننده برای مدیریت، گزارش‌گیری و تعامل با شرکت‌کنندگان</p>
                </div>
            </div>

            <div class="col">
                <div class="feature-card">
                    <div class="feature-img-wrapper">
                        <img src="{{ asset('assets/img/about/Kirby5.svg') }}" alt="پروفایل رقابتی کاربران" class="feature-img">
                    </div>
                    <p class="card-desc">پروفایل رقابتی کاربران همراه با آرشیو مسابقات، دستاوردها، نمودارهای عملکرد و رتبه‌بندی</p>
                </div>
            </div>

            <div class="col">
                <div class="feature-card">
                    <div class="feature-img-wrapper">
                        <img src="{{ asset('assets/img/about/Kirby-4.svg') }}" alt="شبکه اجتماعی داخلی" class="feature-img">
                    </div>
                    <p class="card-desc">شبکه اجتماعی داخلی برای تعامل، گفت‌وگو، تحلیل و ارتقاء مشارکت کاربران</p>
                </div>
            </div>

            <div class="col">
                <div class="feature-card">
                    <div class="feature-img-wrapper">
                        <img src="{{ asset('assets/img/about/Kirby-3.svg') }}" alt="سیستم مالی و پرداخت" class="feature-img">
                    </div>
                    <p class="card-desc">سیستم مالی و پرداخت شفاف، با قابلیت تعیین جوایز، دریافت ورودی، پرداخت اتوماتیک و تسویه‌حساب دقیق</p>
                </div>
            </div>

            <div class="col">
                <div class="feature-card">
                    <div class="feature-img-wrapper">
                        <img src="{{ asset('assets/img/about/Kirby-2.svg') }}" alt="امکانات تبلیغاتی و رسانه‌ای" class="feature-img">
                    </div>
                    <p class="card-desc">امکانات تبلیغاتی و رسانه‌ای برای گسترش مسابقات از طریق آتوریت و شبکه‌های اجتماعی</p>
                </div>
            </div>
        </div>

    </div>

    <script>
        (function () {
            function syncThemeDependentImages(isLight) {
                document.querySelectorAll('.theme-dependent-img').forEach(function (img) {
                    var nextSrc = isLight ? img.dataset.srcLight : img.dataset.srcDark;
                    if (nextSrc && img.getAttribute('src') !== nextSrc) {
                        img.setAttribute('src', nextSrc);
                    }
                });
            }

            syncThemeDependentImages(document.body.classList.contains('light-mode'));

            new MutationObserver(function (mutations) {
                mutations.forEach(function (mutation) {
                    if (mutation.attributeName === 'class') {
                        syncThemeDependentImages(document.body.classList.contains('light-mode'));
                    }
                });
            }).observe(document.body, { attributes: true });
        })();
    </script>

@endsection
