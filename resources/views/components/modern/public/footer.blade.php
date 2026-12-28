<footer class="ui-public-footer">
    <div class="ui-public-container">
        <div class="ui-public-footer-grid">
            <section class="ui-public-footer-brand">
                <a class="ui-public-footer-logo" href="{{ route('home') }}"><img class="ui-public-logo-dark" src="{{ asset('assets/img/logo-dark.svg') }}" alt="آتوریت" width="150" height="54"><img class="ui-public-logo-light" src="{{ asset('assets/img/logo-light.svg') }}" alt="آتوریت" width="150" height="54"></a>
                <address class="ui-public-footer-contact">
                    <div><x-modern.ui.icon name="map-pin" /><span>خیابان ولی‌عصر، روبه‌روی اداره پست، مجتمع تجاری فرهنگیان، واحد F60</span></div>
                    <div><x-modern.ui.icon name="phone" /><a href="tel:09100149100"><bdi dir="ltr">09100149100</bdi></a></div>
                    <div><x-modern.ui.icon name="mail" /><a href="mailto:support@Atorit.com"><bdi dir="ltr">support@Atorit.com</bdi></a></div>
                </address>
            </section>
            @foreach (['quick-access' => 'دسترسی سریع', 'user-access' => 'بخش‌های کاربری'] as $key => $label)
                <section class="ui-public-footer-links"><h2>{{ $label }}</h2><ul>
                    @foreach (config('app.nav-menu.'.$key, []) as $link)
                        <li><a href="{{ $link['url'] }}">{{ $link['title'] }}</a></li>
                    @endforeach
                </ul></section>
            @endforeach
            <section class="ui-public-trust" aria-label="نمادهای اعتماد">
                <a href="{{ url('/blog/namad') }}"><img src="{{ asset('uploads/assets/enamad.jpg') }}" alt="نماد اعتماد الکترونیکی" width="130" height="130" loading="lazy"></a>
                <a href="https://logo.samandehi.ir/Verify.aspx?id=289641&amp;p=uiwkmcsipfvlgvkaaodsrfth" target="_blank" rel="noopener noreferrer"><img src="{{ asset('uploads/assets/saman.webp') }}" alt="نشان ساماندهی" width="130" height="130" loading="lazy"></a>
            </section>
        </div>
        <p class="ui-public-copyright">کلیه حقوق مادی و معنوی این وب‌سایت متعلق به <span class="ui-public-copyright-brand">آتوریت</span> بوده و دارای مجوز رسمی از وزارت فرهنگ و ارشاد اسلامی به شماره 50/17926 با شناسه 13322 می‌باشد.</p>
    </div>
</footer>
