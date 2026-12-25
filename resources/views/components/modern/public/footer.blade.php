<footer class="ui-public-footer">
    <div class="ui-public-container">
        <div class="ui-public-footer-grid">
            <section>
                <a href="{{ route('home') }}"><img class="ui-public-logo-dark" src="{{ asset('assets/img/logo-dark.svg') }}" alt="آتوریت" width="150" height="54"><img class="ui-public-logo-light" src="{{ asset('assets/img/logo-light.svg') }}" alt="آتوریت" width="150" height="54"></a>
                <address>خیابان ولی‌عصر، روبه‌روی اداره پست، مجتمع تجاری فرهنگیان، واحد F60<br><a href="tel:09100149100" dir="ltr">09100149100</a><br><a href="mailto:support@Atorit.com">support@Atorit.com</a></address>
            </section>
            @foreach (['quick-access' => 'دسترسی سریع', 'user-access' => 'بخش‌های کاربری'] as $key => $label)
                <section><h2>{{ $label }}</h2><ul>
                    @foreach (config('app.nav-menu.'.$key, []) as $link)
                        <li><a href="{{ $link['url'] }}">{{ $link['title'] }}</a></li>
                    @endforeach
                </ul></section>
            @endforeach
            <section class="ui-public-trust" aria-label="نمادهای اعتماد">
                <a href="{{ url('/blog/namad') }}"><img src="{{ asset('uploads/assets/enamad.jpg') }}" alt="نماد اعتماد الکترونیکی" width="84" height="62" loading="lazy"></a>
                <a href="https://logo.samandehi.ir/Verify.aspx?id=289641&amp;p=uiwkmcsipfvlgvkaaodsrfth" target="_blank" rel="noopener noreferrer"><img src="{{ asset('uploads/assets/saman.webp') }}" alt="نشان ساماندهی" width="84" height="62" loading="lazy"></a>
            </section>
        </div>
        <p class="ui-public-copyright">کلیه حقوق مادی و معنوی این وب‌سایت متعلق به آتوریت بوده و دارای مجوز رسمی از وزارت فرهنگ و ارشاد اسلامی به شماره 50/17926 با شناسه 13322 می‌باشد.</p>
    </div>
</footer>
