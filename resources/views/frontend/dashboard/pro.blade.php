@extends('frontend.dashboard.layouts.master')

@section('title', $isUserPro ? 'لایسنس حساب کاربری پرو' : 'ارتقا حساب کاربری به پیشرفته')

    <style>
        /* ── Theme Variables ──────────────────────────────────── */
        :root {
            --primary: #f10039;
            --primary-dark: #8b0021;
            --secondary: #00b442;
            --transition: 0.25s ease;
        }

        body {
            --bg-card: rgba(255,255,255,0.04);
            --bg-glass: rgba(65,70,81,0.15);
            --bg-feature-icon: rgba(255,255,255,0.1);
            --text-primary: #f2f2f2;
            --text-subtle: #a8abb3;
            --text-tertiary: #6b6e78;
            --text-quaternary: #717680;
            --border-color: rgba(255,255,255,0.07);
            --price-color: #f0dc7a;
            --title-gradient: linear-gradient(90deg, #fff 0%, #868686 100%);
            --annual-bg: rgba(0,0,0,0);
            --monthly-bg: rgba(31,142,57,0.2);
            --monthly-text: #f2f2f2;
            --monthly-border: var(--secondary);
            --benefit-bg: rgba(255,255,255,0.03);
            --benefit-list-bg: rgba(255,255,255,0.03);
            --benefit-header-text: var(--text-subtle);
        }

        body.light-mode {
            --bg-card: rgba(245,245,245,0.9);
            --bg-glass: rgba(65,70,81,0.07);
            --bg-feature-icon: #f5f5f5;
            --text-primary: #181d27;
            --text-subtle: #414651;
            --text-tertiary: #535862;
            --text-quaternary: #717680;
            --border-color: #e9eaeb;
            --price-color: #bfab45;
            --title-gradient: linear-gradient(90deg, rgba(98,98,98,0.75) 0%, #2b2b2b 100%);
            --annual-bg: rgba(0,0,0,0);
            --monthly-bg: var(--secondary);
            --monthly-text: #ffffff;
            --monthly-border: var(--secondary);
            --benefit-bg: #fafafa;
            --benefit-list-bg: #fafafa;
            --benefit-header-text: var(--text-tertiary);
        }

        .content-card-pro {
            background: var(--bg-card);
            backdrop-filter: blur(80px);
            -webkit-backdrop-filter: blur(80px);
            border-radius: 28px;
            padding: 24px 32px 32px;
            border: 0.5px solid var(--border-color);
            color: var(--text-primary);
        }

        /* ── Header Row ─────────────────────────────────────────── */
        .card-header-row {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 24px;
        }

        .page-title-row {
            display: flex;
            align-items: center;
            gap: 16px;
            justify-content: flex-start;
            margin-bottom: 12px;
        }

        .page-title {
            font-size: 24px;
            font-weight: 700;
            background: var(--title-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
            white-space: nowrap;
        }

        .pro-badge {
            width: 50px;
            height: 44px;
            object-fit: contain;
        }

        .page-subtitle {
            font-size: 16px;
            font-weight: 400;
            color: var(--text-subtle);
            margin: 0 0 24px 0;
            text-align: right;
            line-height: 1.7;
        }

        /* ── Feature Cards (Active Pro State) ─────────────────────── */
        .feature-cards-row {
            display: flex;
            gap: 24px;
            margin-top: 10px;
        }

        .feature-card {
            flex: 1;
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: start !important;
            gap: 16px;
            background: var(--benefit-bg);
        }

        .feature-icon-wrap {
            width: 48px;
            height: 48px;
            background: var(--bg-feature-icon);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .feature-icon-wrap img { width: 24px; height: 24px; }
        .icon-lm { display: none; }
        body.light-mode .icon-dm { display: none; }
        body.light-mode .icon-lm { display: block; }

        .feature-info { width: 100%; display: flex; flex-direction: column; gap: 6px; align-items: start; }
        .feature-label { font-size: 14px; font-weight: 700; color: var(--text-primary); text-align: right; }
        .feature-value { font-size: 20px; font-weight: 325; color: var(--price-color); text-align: right; }
        body.light-mode .feature-value { color: var(--text-subtle); }

        /* ── Benefits Layout (Upgrade HTML Content) ──────────────── */
        .benefits-layout {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 32px;
        }

        .pro-image-wrap {
            width: 385px;
            flex-shrink: 0;
        }
        .pro-image-wrap img {
            width: 100%;
            height: 441px;
            object-fit: cover;
            border-radius: 16px;
        }

        .benefits-card {
            flex: 1;
            background: var(--benefit-list-bg);
            border: 0.5px solid var(--border-color);
            border-radius: 28px;
            padding: 8px;
            min-width: 0;
        }

        .benefits-inner {
            background: var(--benefit-bg);
            border-radius: 20px;
            padding: 8px;
            display: flex;
            flex-direction: column;
        }

        .benefits-header {
            text-align: center;
            font-size: 16px;
            font-weight: 400;
            color: var(--benefit-header-text);
            padding: 16px 0 20px;
            margin: 0;
        }

        .benefit-row {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 10px 12px;
        }

        .benefit-text {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            text-align: right;
        }

        .benefit-icon {
            width: 32px;
            height: 32px;
            flex-shrink: 0;
        }

        .benefit-divider {
            height: 1px;
            background: var(--border-color);
            margin: 0 12px;
        }

        .benefit-icon-row {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .benefit-inline-badge {
            width: 28px;
            height: 25px;
            object-fit: contain;
        }

        .note-text {
            font-size: 12px;
            font-weight: 400;
            color: var(--text-tertiary);
            text-align: center;
            margin-bottom: 24px;
            line-height: 1.8;
        }

        /* ── Dynamic Pricing Row ─────────────────────────────────── */
        .pricing-row {
            display: flex;
            gap: 24px;
            justify-content: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .pricing-card {
            flex: 1;
            min-width: 200px;
            max-width: 420px;
            height: 168px;
            border-radius: 18px;
            padding: 32px;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: space-between;
            position: relative;
            cursor: pointer;
            transition: all var(--transition);
            border: 1px solid var(--border-color);
            background: var(--annual-bg);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            border: 1px solid var(--chat-border);
            box-shadow: var(--chat-3d-shadow);
        }

        .pricing-card:hover {
            transform: translateY(-2px);
        }

        .pricing-card.active {
            background: var(--monthly-bg);
            border: 1.5px solid var(--monthly-border);
        }

        .pricing-card .popular-badge {
            position: absolute;
            top: 32px;
            left: 24px;
            background: rgba(241,0,57,0.15);
            color: var(--primary);
            font-size: 14px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 4px;
        }

        .pricing-plan-name {
            font-size: 30px;
            font-weight: 700;
            color: var(--text-primary);
            text-align: right;
            width: 100%;
        }

        .pricing-card.active .pricing-plan-name {
            color: var(--monthly-text);
        }

        .pricing-amount {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
        }

        .price-main-row {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .price-unit {
            font-size: 12px;
            font-weight: 400;
            color: var(--text-subtle);
        }

        .pricing-card.active .price-unit {
            color: rgba(255,255,255,0.7);
        }

        .price-value {
            font-size: 30px;
            font-weight: 700;
            color: var(--price-color);
        }

        .pricing-card.active .price-value {
            color: var(--monthly-text);
        }

        /* ── Checkout Actions ────────────────────────────────────── */
        .cta-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
        }

        .btn-discount {
            display: flex;
            align-items: center;
            gap: 8px;
            height: 44px;
            padding: 0 24px 0 16px;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            background: transparent;
            color: var(--text-primary);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background var(--transition);
        }
        .btn-discount:hover { background: var(--bg-glass); }
        .btn-discount img { width: 20px; height: 20px; }

        .discount-input-wrap {
            display: none;
            flex-direction: row;
            align-items: center;
            gap: 12px;
            width: 100%;
            max-width: 400px;
        }
        .discount-input-wrap.show { display: flex; }

        .discount-input {
            font-family: inherit;
            flex: 1;
            height: 44px;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            background: var(--bg-glass);
            padding: 0 16px;
            font-size: 14px;
            color: var(--text-primary);
            outline: none;
            text-align: right;
        }

        .total-row {
            display: flex;
            align-items: center;
            gap: 16px;
            justify-content: center;
        }
        .total-label {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-subtle);
        }
        .total-value {
            font-size: 30px;
            font-weight: 700;
            color: var(--price-color);
        }
        .total-unit {
            font-size: 12px;
            font-weight: 400;
            color: var(--text-subtle);
        }

        .btn-upgrade {
            display: flex;
            align-items: center;
            gap: 8px;
            height: 44px;
            width: 348px;
            padding: 0 20px 0 16px;
            border-radius: 12px;
            background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%);
            border: 2px solid #b86e9f;
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            justify-content: center;
            box-shadow: 0 1px 1px rgba(0,0,0,0.16), 0 0 1px #b7b7b7, 0 4px 12px rgba(116,116,116,0.24);
            transition: opacity var(--transition);
        }
        .btn-upgrade:hover { opacity: 0.92; }
        .btn-upgrade img { width: 20px; height: 20px; }

        .rules-checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--text-tertiary);
            margin-top: 4px;
        }
        .rules-checkbox a {
            color: var(--primary);
            text-decoration: underline;
        }
        .rules-checkbox.has-error label { color: #e5484d; }
        .rules-checkbox.has-error input { outline: 1px solid #e5484d; outline-offset: 2px; }

        @media (max-width: 1200px) {
            .pro-image-wrap {
                order: 1; }
            .benefits-card{
                order:2;
            }
            .benefits-layout { flex-direction: column; }
            .benefits-card { width: 100%; }
        }
        @media (max-width: 768px) {
            .content-card-pro { padding: 16px; border-radius: 20px; }
            .page-title { font-size: 18px; }
            .pricing-row { flex-direction: column; }
            .pricing-card { max-width: 100%; height: auto; min-height: 140px; }
            .btn-upgrade { width: 100%; }
            .feature-cards-row { flex-direction: column; }
        }

        /* Hide left sidebar on this page */
        .dashboard-sidebar-left { display: none !important; }
    </style>
@section('content')
    <div class="content-card-pro">
        @if(!$isUserPro)
            <!-- Title[cite: 2] -->
            <div class="page-title-row">
                <img  class="pro-badge" id="proBadgeMain" src="{{asset('assets/img/dashboard/pro.svg')}}" alt="">

                <h1 class="page-title">ارتقا حساب کاربری به پیشرفته</h1>
            </div>
            <p class="page-subtitle">
                کاربران عادی می‌توانند بدون پرداخت هزینه از امکانات پایه استفاده کنند، اما امکانات ویژه و قابلیت‌های پیشرفته نیازمند اشتراک کاربر ویژه است.
            </p>

            <!-- Benefits Layout[cite: 2] -->
            <div class="benefits-layout">

                <!-- Right: Benefits list[cite: 2] -->
                <div class="benefits-card">
                    <div class="benefits-inner">
                        <p class="benefits-header">مزایای اشتراک کاربر ویژه:</p>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">بدون تبلیغات</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">افزایش حداکثر تعداد شرکت کنندگان</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">انواع مسابقات حذفی، گروهی و لیگ</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">استفاده از سقف هزینه ورودی</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">سقف بالاتر مجموع جوایز مسابقه</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">برگزاری مسابقات بیشتر در هر ماه</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">کمیسیون کمتر در مسابقات پولی</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">افزودن ادمین به مسابقه (تا ۳ ادمین)</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">دریافت پیامک شکایت‌ها و رسیدگی به آن‌ها</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">آپلود فایل‌های صوتی، تصویری و عکس با حجم بیشتر در توییت‌ها</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">پشتیبانی سریعتر</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">ارسال پیامک اطلاع رسانی به شرکت کنندگان</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">استفاده از کد تخفیف برای مسابقات</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <div class="benefit-icon-row">
                                <span class="benefit-text">قرار گرفتن آیکون</span>
                                <img class="benefit-inline-badge"
                                     src="{{asset('assets/img/dashboard/pro.svg')}}"
                                     alt="pro-icon" />
                                <span class="benefit-text">در کنار اسم شما</span>
                            </div>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">تسویه حساب سریعتر</span>
                        </div>
                        <div class="benefit-divider"></div>

                        <div class="benefit-row">
                            <img class="benefit-icon"
                                 src="{{asset('assets/img/dashboard/pro-check.svg')}}"
                                 alt="✓" />
                            <span class="benefit-text">و ویژگی های بسیار دیگر</span>
                        </div>
                    </div>
                </div>

                <!-- Left: PRO image[cite: 2] -->
                <div class="pro-image-wrap">
                    <img id="proImg"
                         src="{{asset('assets/img/dashboard/pro-upgrade.png')}}"
                         alt="Pro" />
                </div>

            </div>

            <!-- Note[cite: 2] -->
            <p class="note-text">
                نکته: مبلغ و دوره اشتراک کاربر ویژه به‌صورت ماهانه یا سالانه قابل انتخاب است و تمام پرداخت‌ها از طریق درگاه امن آنلاین انجام می‌شود.
            </p>

            @php
                $plans = \App\Models\Plan::all();
                $defaultPlan = $plans->where('days', 365)->first() ?? $plans->first();
            @endphp

                    <!-- Dynamic Pricing Tariffs[cite: 2] -->
            <div class="pricing-row">
                @foreach($plans as $tariff)
                    <div class="pricing-card {{ ($defaultPlan && $defaultPlan->id == $tariff->id) ? 'active' : '' }}"
                         onclick="selectTariff('{{ $tariff->id }}', {{ (int) $tariff->amount }}, this)">
                        @if($tariff->days >= 365)
                            <span class="popular-badge">پرطرفدار</span>
                        @endif
                        <div class="pricing-plan-name">{{ $tariff->name }}</div>
                        <div class="pricing-amount">
                            <div class="price-main-row">
                                <span class="price-unit">تومان</span>
                                <span class="price-value">{{ number_format($tariff->amount) }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Checkout Form / Actions[cite: 2] -->
            <form onsubmit="gatewayRedirect(event)">
                <div class="cta-section">
                    <!-- Discount toggle[cite: 2] -->
                    <button type="button" class="btn-discount" id="discountBtn">
                        <span>کد تخفیف دارم</span>
                        <img src="{{asset('assets/img/dashboard/pro-discount.svg')}}" alt="discount" />
                    </button>

                    <!-- Discount input[cite: 2] -->
                    <div class="discount-input-wrap" id="discountInputWrap">
                        <input type="text" class="discount-input" id="coupon" name="coupon" placeholder="کد تخفیف را وارد کنید" />
                    </div>

                    <!-- Hidden form inputs -->
                    <input type="hidden" id="amount" name="amount" value="0">
                    <input type="hidden" id="tariffId" name="tariffId" value="{{ $defaultPlan ? $defaultPlan->id : '2' }}">
                    <input type="hidden" id="orderable_type" name="orderable_type" value="User">
                    <input type="hidden" id="isPro" name="isPro" value="1">
                    <input type="hidden" id="orderable_id" name="orderable_id" value="{{ auth()->check() ? auth()->id() : '0' }}">

                    <!-- Total Row[cite: 2] -->
                    <div class="total-row">
                        <span class="total-label">مبلغ قابل پرداخت:</span>
                        <span class="total-value" id="totalValue">{{ $defaultPlan ? number_format($defaultPlan->amount) : '0' }}</span>
                        <span class="total-unit">تومان</span>
                    </div>

                    <!-- Upgrade Button[cite: 2] -->
                    <button type="submit" class="btn-upgrade">
                        <img src="{{asset('assets/img/dashboard/pro-arrow.svg')}}" alt="→" />
                        <span>ارتقا حساب کاربری</span>
                    </button>

                    <!-- Rules Checkbox -->
                    <div class="rules-checkbox">
                        <input id="rulesConsent" type="checkbox">
                        <label for="rulesConsent"><a href="#">قوانین</a> آتوریت را خواندم و میخواهم حساب کاربری خود را ارتقا دهم.</label>
                    </div>
                </div>
            </form>

        @else
            <!-- Pro Active License State[cite: 1] -->
            <div class="card-header-row">
                <div class="page-title-row">
                    <img  class="pro-badge" id="proBadgeMain" src="{{asset('assets/img/dashboard/pro.svg')}}" alt="">
                    <h1 class="page-title">لایسنس حساب کاربری پرو</h1>

                </div>
                <p class="page-subtitle">شما دارای حساب کاربری پرو هستید.</p>
            </div>

            <div class="feature-cards-row">

                <!-- Last Update[cite: 1] -->
                <div class="feature-card">
                    <div class="feature-icon-wrap">
                        <img class="icon-dm" src="{{asset('assets/img/dashboard/pro-clock.svg')}}" alt="clock" />
                        <img class="icon-lm" src="{{asset('assets/img/dashboard/pro-clock-lm.svg')}}" alt="clock" />
                    </div>
                    <div class="feature-info">
                        <span class="feature-label">آخرین آپدیت</span>
                        <span class="feature-value">{{ $subscription_date }}</span>
                    </div>
                </div>
                <!-- Remaining Time[cite: 1] -->
                <div class="feature-card">
                    <div class="feature-icon-wrap">
                        <img class="icon-dm" src="{{asset('assets/img/dashboard/pro-timer.svg')}}" alt="timer" />
                        <img class="icon-lm" src="{{asset('assets/img/dashboard/pro-timer-lm.svg')}}" alt="timer" />
                    </div>
                    <div class="feature-info">
                        <span class="feature-label">مدت زمان باقیمانده از حساب</span>
                        <span class="feature-value">{{ $expired_at }} روز</span>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@section('script')
    <script>
        var planAmount = {{ isset($defaultPlan) ? (int) $defaultPlan->amount : 0 }};
        var couponOff = 0;

        function renderTotal() {
            document.getElementById('totalValue').innerText = Math.max(planAmount - couponOff, 0).toLocaleString('en-US');
        }

        function selectTariff(tariffId, amount, element) {
            document.getElementById('tariffId').value = tariffId;
            planAmount = amount;
            $('.pricing-card').removeClass('active');
            $(element).addClass('active');
            checkCoupon(true);
        }

        function couponValue() {
            return $('#coupon').val().trim().replace(/[۰-۹]/g, function (d) { return d.charCodeAt(0) - 1776; });
        }

        // Preview the discount on the total; the server re-validates it on payment
        function checkCoupon(silent) {
            var code = couponValue();
            couponOff = 0;
            if (!code) { renderTotal(); return; }
            $.get(`{{ route('dashboard.checkoff') }}`, {name: code, amount: planAmount}, function (response) {
                if (response.ok) {
                    couponOff = parseInt((response.value !== undefined ? response.value : 0), 10) || 0;
                    if (!silent) showDashToast('success', response.msg);
                } else if (!silent) {
                    showDashToast('error', response.msg);
                }
                renderTotal();
            }).fail(function () { renderTotal(); });
        }

        $('#coupon').on('change', function () { checkCoupon(false); });

        // Toggle Discount Input[cite: 2]
        var discountOpen = false;
        $('#discountBtn').on('click', function () {
            discountOpen = !discountOpen;
            if (discountOpen) {
                $('#discountInputWrap').addClass('show');
                $(this).find('span').text('بستن کد تخفیف');
            } else {
                $('#discountInputWrap').removeClass('show');
                $(this).find('span').text('کد تخفیف دارم');
                $('#coupon').val('');
                checkCoupon(true);
            }
        });

        $('#rulesConsent').on('change', function () { $('.rules-checkbox').removeClass('has-error'); });

        function gatewayRedirect(event) {
            event.preventDefault();

            if (!document.getElementById('rulesConsent').checked) {
                $('.rules-checkbox').addClass('has-error');
                showDashToast('error', 'لطفاً قوانین آتوریت را بپذیرید.');
                return;
            }

            var tariffId = document.getElementById('tariffId').value;
            if (!tariffId) {
                showDashToast('error', 'لطفاً یک پلن را انتخاب نمایید.');
                return;
            }

            $.ajax({
                url: `{{ route('api.pay') }}`,
                type: "POST",
                headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
                data: {
                    amount: '0',
                    orderable_type: document.getElementById('orderable_type').value,
                    orderable_id: document.getElementById('orderable_id').value,
                    coupon: couponValue(),
                    tariffId: tariffId,
                    isPro: true,
                    redirect_route: `{{ route('dashboard.pro') }}`
                },
                beforeSend: function () {
                    showDashToast('info', 'انتقال به درگاه پرداخت ...');
                },
                success: function (response) {
                    if (response.ok) {
                        showDashToast('success', 'در حال انتقال ...');
                        window.location.href = response.result.action;
                    } else {
                        showDashToast('error', response.hasOwnProperty('error') ? response.error : response.msg);
                    }
                },
                error: function () {
                    showDashToast('error', 'مشکلی در انتقال به درگاه رخ داد');
                }
            });
        }
    </script>
@endsection