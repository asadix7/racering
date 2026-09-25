{{--
    "Why Atorit?" Features Section
    Extracted from rankings.blade.php to be used as a partial.
--}}
<section class="features-section container" style="position:relative;z-index:2;margin-bottom:60px;">
    <h2 class="section-header-title">چرا آتوریت؟</h2>

    <div class="row g-4 justify-content-center">

        <!-- کارت دوم — mobile order: 2 -->
        <div class="col-12 col-md-6 col-xl-6 feat-col-2">
            <div class="feature-card feat-2">
                <h3 class="feature-title">مدیریت یکپارچه مسابقات</h3>
                <p class="feature-desc">ایجاد ایونت، ثبت‌نام بازیکنان، زمان‌بندی، لیدربورد و پیگیری نتایج — همه در یک داشبورد متمرکز.</p>
                <div class="feature-bg-text">مدیریت یکپارچه</div>
                <img src="{{asset('assets/img/home/rocket.svg')}}" alt="rocket" class="feature-illustration feat2-rocket">
                <img src="{{asset('assets/img/home/gun.svg')}}" alt="gun" class="feature-illustration feat2-gun">
            </div>
        </div>
        <!-- کارت اول — mobile order: 1 -->
        <div class="col-12 col-md-6 col-xl-6 feat-col-1">
            <div class="feature-card feat-1">
                <h3 class="feature-title">برگزاری حرفه‌ای تورنومنت‌ها</h3>
                <p class="feature-desc">از ساخت مسابقه تا مدیریت شرکت‌کنندگان و اعلام نتایج، همه چیز در یک بستر ساده و ساختار‌مند انجام می‌شود.</p>
                <div class="feature-bg-text">برگزاری حرفه‌ای</div>
                <img src="{{asset('assets/img/home/cup.svg')}}" alt="Cup" class="feature-illustration feat1-cup">
            </div>
        </div>

        <!-- کارت چهارم — mobile order: 4 -->
        <div class="col-12 col-md-6 col-xl-6 feat-col-4">
            <div class="feature-card feat-4">
                <h3 class="feature-title">تحلیل و لیدربورد هوشمند</h3>
                <p class="feature-desc">با سیستم رتبه‌بندی دقیق، رقابت‌ها شفاف‌تر برگزار می‌شوند و کاربران جایگاه خود را لحظه‌ای مشاهده می‌کنند.</p>
                <div class="feature-bg-text">لیدربورد هوشمند</div>
                <img src="{{asset('assets/img/home/leaderboard.svg')}}" alt="Leaderboard" class="feature-illustration feat4-lb">
            </div>
        </div>
        <!-- کارت سوم — mobile order: 3 -->
        <div class="col-12 col-md-6 col-xl-6 feat-col-3">
            <div class="feature-card feat-3">
                <h3 class="feature-title">تجربه تعاملی برای گیمرها</h3>
                <p class="feature-desc">گفتگو، رقابت، رتبه‌بندی و دنبال کردن رویدادها در محیطی پویا که حس یک جامعه واقعی را ایجاد می‌کند.</p>
                <div class="feature-bg-text">تجربه تعاملی</div>
                <img src="{{asset('assets/img/home/joystick.svg')}}" alt="Gamepad" class="feature-illustration feat3-joystick">
            </div>
        </div>

    </div>
</section>

@push('styles')
@endpush