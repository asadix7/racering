<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>چرا آتوریت؟ - استایل اختصاصی</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">

    <style>
        /* ایمپورت فونت رسمی پروژه بر اساس فایگما */
        @import url('https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css');

        :root {
            /* تنظیم مستقیم فونت درخواستی شما برای تمامی کامپوننت‌های دیسپلی */
            --Font-family-font-family-display: "Yekan Bakh FaNum VF", "Vazirmatn", sans-serif;
        }

        body {
            font-family: var(--Font-family-font-family-display);
            min-height: 100vh;
            overflow-x: hidden;
            transition: background-color 0.4s ease, color 0.4s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* استایل پس‌زمینه و توکن‌های متنی بر اساس قوانین فایگما */
        body.dark-mode {
            background-color: #0A0B0D; /* main-bg: #0A0B0D */
            color: #FFFFFF;
            --inverse: #FFFFFF;
            --token-color-text: #F7F7F7; /* titles dark color */
            --text-desc: rgba(255, 255, 255, 0.45);
            --chat-border: rgba(233, 234, 235, 0.08);
            --chat-3d-shadow: 0 4px 20px rgba(0, 0, 0, 0.35);
        }
        body.light-mode {
            background-color: #FFFFFF;
            color: #333333;
            --inverse: #0A0B0D;
            --token-color-text: #181D27; /* titles light color */
            --text-desc: rgba(24, 29, 39, 0.65);
            --chat-border: rgba(0, 0, 0, 0.08);
            --chat-3d-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
        }

        .features-section {
            width: 100%;
            padding-top: 60px;
            padding-bottom: 60px;
        }

        /* استایل عنوان اصلی کاملاً مطابق مشخصات داده شده */
        .section-header-title {
            text-align: center;
            font-size: 64px;
            font-weight: 900;
            letter-spacing: -1.5px;
            margin-bottom: 70px;

            /* حالت Dark مود برای عنوان اصلی */
            background: var(--title-dark, linear-gradient(90deg, #FFF 0%, #868686 100%));
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* حالت Light مود برای عنوان اصلی */
        body.light-mode .section-header-title {
            background: var(--title-light, linear-gradient(90deg, rgba(98, 98, 98, 0.75) 0%, #2B2B2B 100%));
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .feature-card {
            position: relative;
            border-radius: 24px;
            padding: 40px 32px;
            height: 480px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-items: flex-start;
            border: 1px solid var(--chat-border, rgba(255, 255, 255, 0.05));
            box-shadow: var(--chat-3d-shadow, none);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .feature-card:hover {
            transform: translateY(-6px);
        }

        /* اعمال گرادینت‌های اختصاصی منطبق بر اسکرین‌شات‌ها */
        body.dark-mode .feat-1 {
        background:

                linear-gradient(-30deg, rgba(163, 107, 33, 0.12) 0%, rgba(10, 11, 13, 0) 60%);        }
        body.dark-mode .feat-2 {
            background: linear-gradient(-30deg, #5859C899 0%, rgba(10, 11, 13, 0) 50%);        }

        body.dark-mode .feat-3 {
            background: linear-gradient(-30deg, #00BF6D99 0%, rgba(10, 11, 13, 0) 50%);        }

        body.dark-mode .feat-4 {
            background: linear-gradient(-30deg, #FFFFFF99 0%, rgba(10, 11, 13, 0) 50%);        }

        body.light-mode .feat-1 { background: linear-gradient(180deg, rgba(163, 107, 33, 0.06) 0%, #FFF 100%); border-color: rgba(0,0,0,0.06); }
        body.light-mode .feat-2 { background: linear-gradient(180deg, rgba(58, 69, 130, 0.07) 0%, #FFF 100%); border-color: rgba(0,0,0,0.06); }
        body.light-mode .feat-3 { background: linear-gradient(180deg, rgba(0, 180, 66, 0.05) 0%, #FFF 100%); border-color: rgba(0,0,0,0.06); }
        body.light-mode .feat-4 { background: linear-gradient(180deg, rgba(166, 53, 53, 0.05) 0%, #FFF 100%); border-color: rgba(0,0,0,0.06); }

        /* استایل داده شده برای عناوین روی باکس‌ها (titles) */
        .feature-title {
            color: var(--token-color-text);
            text-align: right;
            font-family: var(--Font-family-font-family-display);
            font-size: 36px;
            font-style: normal;
            font-weight: 450;
            line-height: 44px; /* 122.222% */
            letter-spacing: -0.72px;
            margin-bottom: 16px;
            z-index: 5;
        }

        .feature-desc {
            font-size: 15px;
            line-height: 26px;
            color: var(--text-desc);
            text-align: right;
            max-width: 95%;
            z-index: 5;
        }

        /* اعمال دقیق استایل داده شده برای متن استروک دار پایین و داخل باکس‌ها (titles below and inside each box) */
        .feature-bg-text {
            position: absolute;
            bottom: 30px;
            right: 15px;
            text-align: right;
            -webkit-text-stroke-width: 1px;
            -webkit-text-stroke-color: var(--inverse, #FFF);
            font-family: var(--Font-family-font-family-display);
            font-size: 130px;
            font-style: normal;
            font-weight: 875;
            line-height: 90px; /* 69.231% */
            letter-spacing: -2.6px;
            opacity: 0.1;
            user-select: none;
            pointer-events: none;
            z-index: 1;
            color: transparent;
            text-align: right;
            -webkit-text-stroke-width: 1px;
            -webkit-text-stroke-color: var(--inverse, #FFF);
            font-family: var(--Font-family-font-family-display, "Yekan Bakh FaNum VF");
            font-size: 130px;
            font-style: normal;
            font-weight: 875;
            line-height: 90px; /* 69.231% */
            letter-spacing: -2.6px;
            text-wrap: nowrap;
        }
        body.light-mode .feature-bg-text {
            opacity: 0.07;
        }

        /* المان‌های تصویر سه بعدی */
        .feature-illustration {
            position: absolute;
            bottom: 35px;
            left: 20px;
            /*height: 175px;*/
            object-fit: contain;
            z-index: 4;
            transition: transform 0.4s ease;
        }
        .feature-card:hover .feature-illustration {
            transform: translateY(-6px) scale(1.02);
        }

        /* ریسپانسیو اختصاصی موبایل */
        @media (max-width: 767.98px) {
            .section-header-title { font-size: 34px; margin-bottom: 40px; }
            .feature-card { height: 390px; padding: 28px 20px; }
            .feature-title { font-size: 26px; line-height: 34px; }
            .feature-bg-text { font-size: 85px; bottom: 0; right: 10px; }
            .feature-illustration { height: 135px; bottom: 20px; }
        }
    </style>
</head>
<body class="">
<script>(function(){var t=localStorage.getItem('site_theme')||'dark';if(t==='light')document.body.classList.add('light-mode');else document.body.classList.add('dark-mode');}());</script>

<!-- دکمه جابجایی تم لوکال -->
<div class="position-absolute top-0 start-0 p-3 z-50">
    <button id="theme-toggle" class="btn btn-light btn-sm rounded-pill fw-bold shadow-sm">
        Switch to Light Mode
    </button>
</div>

<!-- بخش ویژگی‌ها بر اساس تصاویر Screenshot from 2026-06-19 16-14-58.jpg و Screenshot from 2026-06-19 16-15-50.jpg -->
<section class="features-section container">
    <h2 class="section-header-title">چرا آتوریت؟</h2>

    <div class="row g-4 justify-content-center">

        <!-- کارت دوم -->
        <div class="col-12 col-md-6 col-xl-6">
            <div class="feature-card feat-2">
                <h3 class="feature-title">مدیریت یکپارچه مسابقات</h3>
                <p class="feature-desc">ایجاد ایونت، ثبت‌نام بازیکنان، زمان‌بندی، لیدربورد و پیگیری نتایج — همه در یک داشبورد متمرکز.</p>
                <div class="feature-bg-text">مدیریت یکپارچه</div>
                <img style="width: 200px;right: 0;
  bottom: 75px;" src="{{asset('assets/img/home/rocket.svg')}}" alt="Cup" class="feature-illustration">
                <img style="width: 200px" src="{{asset('assets/img/home/gun.svg')}}" alt="Cup" class="feature-illustration">
            </div>
        </div>
        <!-- کارت اول -->
        <div class="col-12 col-md-6 col-xl-6">
            <div class="feature-card feat-1">
                <h3 class="feature-title">برگزاری حرفه‌ای تورنومنت‌ها</h3>
                <p class="feature-desc">از ساخت مسابقه تا مدیریت شرکت‌کنندگان و اعلام نتایج، همه چیز در یک بستر ساده و ساختار‌مند انجام می‌شود.</p>
                <div class="feature-bg-text">برگزاری حرفه‌ای</div>
                <img style="width: 260px" src="{{asset('assets/img/home/cup.svg')}}" alt="Cup" class="feature-illustration">
            </div>
        </div>


        <!-- کارت چهارم -->
        <div class="col-12 col-md-6 col-xl-6">
            <div class="feature-card feat-4">
                <h3 class="feature-title">تحلیل و لیدربورد هوشمند</h3>
                <p class="feature-desc">با سیستم رتبه‌بندی دقیق، رقابت‌ها شفاف‌تر برگزار می‌شوند و کاربران جایگاه خود را لحظه‌ای مشاهده می‌کنند.</p>
                <div class="feature-bg-text">لیدربورد هوشمند</div>
                <img src="{{asset('assets/img/home/leaderboard.svg')}}" alt="Leaderboard" class="feature-illustration">
            </div>
        </div>
        <!-- کارت سوم -->
        <div class="col-12 col-md-6 col-xl-6">
            <div class="feature-card feat-3">
                <h3 class="feature-title">تجربه تعاملی برای گیمرها</h3>
                <p class="feature-desc">گفتگو، رقابت، رتبه‌بندی و دنبال کردن رویدادها در محیطی پویا که حس یک جامعه واقعی را ایجاد می‌کند.</p>
                <div class="feature-bg-text">تجربه تعاملی</div>
                <img src="{{asset('assets/img/home/joystick.svg')}}" alt="Gamepad" class="feature-illustration">
            </div>
        </div>

    </div>
</section>

<script>
    const bodyElement = document.body;
    const themeToggleBtn = document.getElementById('theme-toggle');

    function applyTheme(isDark) {
        if (isDark) {
            bodyElement.className = "dark-mode";
            themeToggleBtn.className = "btn btn-light btn-sm rounded-pill fw-bold shadow-sm";
            themeToggleBtn.innerText = "Switch to Light Mode";
        } else {
            bodyElement.className = "light-mode";
            themeToggleBtn.className = "btn btn-dark btn-sm rounded-pill fw-bold shadow-sm";
            themeToggleBtn.innerText = "Switch to Dark Mode";
        }
        localStorage.setItem('rankings_theme', isDark ? 'dark' : 'light');
    }

    const savedTheme = localStorage.getItem('rankings_theme') || 'dark';
    applyTheme(savedTheme === 'dark');

    themeToggleBtn.addEventListener('click', () => {
        applyTheme(bodyElement.classList.contains('light-mode'));
    });
</script>
</body>
</html>