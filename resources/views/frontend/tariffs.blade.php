@extends('frontend.layouts.master')

@section('content')
    <main class="container my-5 py-3">
        <!-- Breadcrumbs -->
        <div class="d-flex justify-content-start align-items-center gap-2">
            <a href="{{ route('home') }}">
                <img src="{{asset('assets/img/home.svg')}}" alt="">
            </a>
            <i class="fa-solid fa-chevron-left mx-1" style="font-size: 10px;color:var(--text-primary)"></i>
            <a href="#" style="color:var(--text-primary);">تعرفه ها</a>
            {{--            </div>--}}
        </div>

        <!-- Header Titles -->
        <div class=" my-4">
            <h1 class="fw-bold mb-3 tariff-title" style="font-size: 2rem;">تعرفه کاربر ویژه (VIP / Pro)</h1>
            <p class="mx-auto" style="color:var(--text-subtle);font-size: 1rem; line-height: 1.8;">
                کاربران عادی می‌توانند بدون پرداخت هزینه از امکانات پایه استفاده کنند، اما امکانات ویژه و قابلیت‌های پیشرفته نیازمند اشتراک کاربر ویژه است.
            </p>
        </div>

        <!-- Upper Showcase Section -->
        <div class="row align-items-center justify-content-between g-5 py-4 tariff-showcase">

            <div class="col-lg-4 vip-benefits-card-wrapper">
                <div class="vip-benefits-card p-4 p-lg-5 text-center">
                    <!-- Main Heading -->
                    <h3 class="h5 mb-4 fw-normal">مزایای اشتراک کاربر ویژه:</h3>

                    <!-- Benefits List Container -->
                    <div class="d-flex flex-column mb-4 benefit-list-group">

                        <!-- Item 1 -->
                        <div class="benefit-item py-3 d-flex align-items-center justify-content-end flex-row-reverse">
                            <span class="fw-bold ">دسترسی به مسابقات خصوصی و سطح بالا</span>
                            <div class="check-icon-wrapper">
                                <img src="{{asset('assets/img/check.svg')}}" alt="">
                            </div>
                        </div>

                        <!-- Item 2 -->
                        <div class="benefit-item py-3 d-flex align-items-center justify-content-end flex-row-reverse">
                            <span class="fw-bold ">امکان شرکت در تورنومنت‌های با جوایز بالاتر</span>
                            <div class="check-icon-wrapper">
                                <img src="{{asset('assets/img/check.svg')}}" alt="">
                            </div>
                        </div>

                        <!-- Item 3 -->
                        <div class="benefit-item py-3 d-flex align-items-center justify-content-end flex-row-reverse">
                            <span class="fw-bold ">دریافت گزارش‌ها و آمار پیشرفته از مسابقات</span>
                            <div class="check-icon-wrapper">
                                <img src="{{asset('assets/img/check.svg')}}" alt="">
                            </div>
                        </div>

                        <!-- Item 4 -->
                        <div class="benefit-item py-3 d-flex align-items-center justify-content-end flex-row-reverse">
                            <span class="fw-bold ">دریافت نشان و رتبه ویژه در پروفایل کاربر</span>
                            <div class="check-icon-wrapper">
                                <img src="{{asset('assets/img/check.svg')}}" alt="">
                            </div>
                        </div>

                    </div>

                    <!-- Footer Note -->
                    <p class="small mb-0 mx-auto" style="line-height: 1.8; max-width: 480px;">
                        نکته: مبلغ و دوره اشتراک کاربر ویژه به صورت ماهیانه یا سالانه قابل انتخاب است و تمام پرداخت‌ها از طریق درگاه امن آنلاین انجام می‌شود.
                    </p>
                </div>
            </div>
          <div class="col-lg-5 text-center order-1">
                <!-- Interactive Shield Emblem SVG -->
                <img class="w-100" src="{{asset('assets/img/tariff.svg')}}" alt="">
                {{--            <svg class="vip-badge-img" viewBox="0 0 500 500" fill="none" xmlns="http://www.w3.org/2000/svg">--}}
                {{--                <defs>--}}
                {{--                    <linearGradient id="purpleGrad" x1="0%" y1="0%" x2="100%" y2="100%">--}}
                {{--                        <stop offset="0%" stop-color="#8a2387" />--}}
                {{--                        <stop offset="50%" stop-color="#e94057" />--}}
                {{--                        <stop offset="100%" stop-color="#f27121" />--}}
                {{--                    </linearGradient>--}}
                {{--                    <filter id="glow">--}}
                {{--                        <feGaussianBlur stdDeviation="15" result="coloredBlur"/>--}}
                {{--                        <feMerge>--}}
                {{--                            <feMergeNode in="coloredBlur"/>--}}
                {{--                            <feMergeNode in="SourceGraphic"/>--}}
                {{--                        </feMerge>--}}
                {{--                    </filter>--}}
                {{--                </defs>--}}
                {{--                <ellipse cx="250" cy="420" rx="180" ry="25" fill="#4d1b82" opacity="0.6" filter="url(#glow)"/>--}}
                {{--                <path d="M250,50 L380,100 L380,250 C380,350 250,420 250,420 C250,420 120,350 120,250 L120,100 Z" fill="url(#purpleGrad)" filter="url(#glow)"/>--}}
                {{--                <path d="M250,75 L350,115 L350,240 C350,320 250,380 250,380 C250,380 150,320 150,240 L150,115 Z" fill="#15052b" stroke="#ffd700" stroke-width="4"/>--}}
                {{--                <path d="M210,105 L230,135 L250,95 L270,135 L290,105 L280,150 L220,150 Z" fill="#ffd700"/>--}}
                {{--                <circle cx="250" cy="90" r="6" fill="#ffd700"/>--}}
                {{--                <text x="250" y="270" font-family="'Impact', sans-serif" font-size="110" fill="#ffffff" text-anchor="middle" font-weight="900" filter="url(#glow)">A</text>--}}
                {{--                <rect x="175" y="295" width="150" height="40" rx="10" fill="#ffd700"/>--}}
                {{--                <text x="250" y="325" font-family="Arial" font-size="24" fill="#15052b" text-anchor="middle" font-weight="bold">PRO</text>--}}
                {{--            </svg>--}}
            </div>

        </div>

        <div class="row g-4 mt-5 position-relative">
            <img class="tariff-showcase-glow" src="{{ asset('assets/img/tariff-green-vector.svg') }}" alt="" aria-hidden="true">

            <div class="col-lg-6">
                <div class="info-card">
                    <!-- Entire Header triggers collapse, including custom image-like toggle buttons -->
                    <div class="collapse-header-trigger"
                         data-bs-toggle="collapse"
                         data-bs-target="#costCollapse"
                         aria-expanded="true"
                         aria-controls="costCollapse">
                        <div class="d-flex align-items-center gap-3">
                            <!-- Toggle indicator styled like image -->
                            <div class="collapse-icon-btn">
                                <i class="fa fa-chevron-down"></i>
                            </div>
                            <h4 class="h5 mb-0 d-flex align-items-center gap-2">
                                هزینه و کارمزد شرکت در مسابقات
                            </h4>
                        </div>
                    </div>

                    <!-- Collapsible Content Area -->
                    <div id="costCollapse" class="collapse show">
                        <div class="collapse-body-content">
                            <div class="mb-4">
                                <h5 class="h6 fw-bold">هزینه ورود:</h5>
                                <p class="lh-lg">
                                    هر مسابقه دارای مبلغ مشخص برای ثبت‌نام است که پیش از ورود نمایش داده می‌شود. کارمزد ایجاد هر مسابقه از برگزارکننده کسر می‌شود و بر اساس میزان جوایز، تعداد شرکت‌کننده و مبلغ ورودی تعیین می‌گردد. تقسیم جوایز پس از پایان مسابقه، جوایز طبق جدول مشخص شده بین نفرات برتر تقسیم می‌شود. کل هزینه شرکت در مسابقه و سهم هر نفر از جایزه در سیستم ثبت شده و قابل مشاهده است.
                                </p>
                                <div class="p-3 bg-opacity-10 bg-danger rounded-3 border-start border-danger border-4 mt-2">
                                    <strong class="d-block text-danger mb-1">توجه:</strong>
                                    <span class="text-secondary-custom">این هزینه‌ها صرفاً برای پوشش سازماندهی مسابقه و جوایز است و هیچگونه فعالیت قمار یا شرط‌بندی محسوب نمی‌شود.</span>
                                </div>
                            </div>

                            <hr class="my-4" style="opacity: 0.1;">

                            <div class="mb-4">
                                <h5 class="h6 fw-bold">کارمزد برگزاری مسابقه:</h5>
                                <p class="lh-lg">
                                    کارمزد ایجاد هر مسابقه از برگزارکننده کسر می‌شود و بر اساس میزان جوایز، تعداد شرکت‌کننده و مبلغ ورودی تعیین می‌گردد.
                                </p>
                            </div>

                            <div class="mb-4">
                                <h5 class="h6 fw-bold">تقسیم جوایز:</h5>
                                <p class="lh-lg">
                                    پس از پایان مسابقه، جوایز طبق جدول مشخص شده بین نفرات برتر تقسیم می‌شود.
                                </p>
                            </div>

                            <div>
                                <h5 class="h6 fw-bold">شفافیت:</h5>
                                <p class="lh-lg mb-0">
                                    کل هزینه شرکت در مسابقه و سهم هر نفر از جایزه در سیستم ثبت شده و قابل مشاهده است.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Left Column: Taxes & Other Fees (Collapsible) -->
            <div class="col-lg-6 ">
                <div class="info-card">
                    <!-- Entire Header triggers collapse -->
                    <div class="collapse-header-trigger"
                         data-bs-toggle="collapse"
                         data-bs-target="#taxCollapse"
                         aria-expanded="true"
                         aria-controls="taxCollapse">
                        <div class="d-flex align-items-center gap-3">
                            <!-- Toggle indicator styled like image -->
                            <div class="collapse-icon-btn">
                                <i class="fa fa-chevron-down"></i>
                            </div>
                            <h4 class="h5  mb-0 d-flex align-items-center gap-2">
                                مالیات، کارمزد و سایر هزینه‌ها
                            </h4>
                        </div>
                    </div>

                    <!-- Collapsible Content Area -->
                    <div id="taxCollapse" class="collapse show">
                        <div class="collapse-body-content">
                            <p class="lh-lg mb-4">
                                تمامی پرداخت‌ها ممکن است شامل کارمزد، مالیات و سایر هزینه‌های قانونی باشند. مبلغ نوشته شده در درگاه بانکی شامل کلیه هزینه‌ها اعم از کارمزد، مالیات و سایر هزینه‌های قانونی است. و ممکن است با مبلغ نمایش داده شده در آتوریت متفاوت باشد. پلتفرم آتوریت تضمین می‌کند تمام مالیات‌ها و کارمزدها به صورت شفاف محاسبه و پرداخت شوند.
                            </p>

                            <h5 class="h6 fw-bold mb-3">نحوه مشاهده و پرداخت:</h5>
                            <ol class="lh-lg ps-3 mb-4">
                                <li class="mb-2">کاربر وارد صفحه مسابقه یا صفحه اشتراک ویژه می‌شود.</li>
                                <li class="mb-2">مبلغ و جزئیات هر هزینه به صورت واضح نمایش داده می‌شود.</li>
                                <li class="mb-2">کاربر از طریق درگاه امن پرداخت آنلاین، هزینه را پرداخت می‌کند.</li>
                                <li class="mb-2">پس از تایید پرداخت، امکانات ویژه یا حق شرکت در مسابقه فعال می‌شود.</li>
                            </ol>

                            <div class="p-3">
                                <h6 class="h6 fw-bold mb-2">نکات مهم:</h6>
                                <ul class=" lh-lg mb-0 ps-3">
                                    <li class="mb-1">تمامی تعرفه‌ها و قوانین مربوط به پرداخت، کارمزد و مالیات در صفحه تعرفه‌ها و قوانین پلتفرم شفاف ذکر شده‌اند.</li>
                                    <li class="mb-1">شرکت در مسابقات یا استفاده از امکانات ویژه به معنی پذیرش این تعرفه‌ها و قوانین است.</li>
                                    <li>آتوریت همواره به شفافیت و عدالت در محاسبه هزینه‌ها و جوایز پایبند است.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script>
        $(document).ready(function() {

// 1. When the collapse starts hiding, switch the card height to auto
            // so it shrinks naturally instead of staying locked at 100%
            $('.collapse').on('show.bs.collapse hide.bs.collapse', function () {
                $(this).closest('.info-card').css('height', 'auto');
            });

            // 2. Once the collapse is fully expanded, restore height to 100%
            // so it aligns perfectly with neighboring cards again
            $('.collapse').on('shown.bs.collapse', function () {
                $(this).closest('.info-card').css('height', '100%');

                // Your existing dynamic scroll code
                $('html, body').animate({
                    scrollTop: $(this).parent().offset().top - 100
                }, 400);
            });
        });
    </script>

@endsection
