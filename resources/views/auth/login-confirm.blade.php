@extends('auth.layouts.master')
@section('title','کد تایید')

@section('content')
    @php
        $isPasswordMode = request()->get('confirmWith') == 'password';
    @endphp

    <main class="login-page login-page--confirm min-vh-100 position-relative overflow-hidden">
        <div class="auth-bg-glow d-nonee d-xl-block" aria-hidden="true"></div>
        <div class="artwork d-none d-xl-block" aria-hidden="true">
            <img class="artwork-background dark-asset" src="{{ asset('assets/img/background.png') }}" alt="">
            <img class="artwork-background light-asset" src="{{ asset('assets/img/background-light.png') }}" alt="">
            <img class="artwork-banner" src="{{ asset('assets/img/banner.png') }}" alt="">
        </div>

        {{-- Mobile-only: back button and title above the card --}}
        <a class="auth-stage__back auth-mobile-header-back d-sm-none" href="{{ route('login') }}">
            <span>بازگشت</span>
            <img class="dark-asset" src="{{ asset('assets/img/icons/vuesax-arrow-right.svg') }}" width="24" height="24" alt="">
            <img class="light-asset" src="{{ asset('assets/img/icons/vuesax-arrow-right-light.svg') }}" width="24" height="24" alt="">
        </a>
        <h1 class="auth-title auth-mobile-header-title d-sm-none">
            @if($isPasswordMode) رمز عبور را وارد نمایید @else کد تایید را وارد نمایید @endif
        </h1>

        <section class="auth-panel mx-auto" style="margin-top: 5rem">

            <div class="auth-pane active" style="padding-top: 24px;">

                {{-- Desktop-only: back button and title inside the card --}}
                <a class="auth-stage__back mb-3 d-none d-sm-inline-flex" href="{{ route('login') }}">
                    <img class="dark-asset" src="{{ asset('assets/img/icons/vuesax-arrow-right.svg') }}" width="24" height="24" alt="">
                    <img class="light-asset" src="{{ asset('assets/img/icons/vuesax-arrow-right-light.svg') }}" width="24" height="24" alt="">
                    <span>بازگشت</span>
                </a>

                <h1 class="auth-title d-none d-sm-block">
                    @if($isPasswordMode)
                        رمز عبور را وارد نمایید
                    @else
                        کد تایید را وارد نمایید
                    @endif
                </h1>

                @if($isPasswordMode)
{{--                    <p class="auth-description">--}}
{{--                        @php $sessionCredentials = session('credentials'); @endphp--}}
{{--                        @if(isset($sessionCredentials['data']))--}}
{{--                            ادامه ورود برای {{ $sessionCredentials['data'] }}--}}
{{--                        @else--}}
{{--                            رمز عبور حساب کاربری خود را وارد کنید--}}
{{--                        @endif--}}
{{--                    </p>--}}
                @else
                    <p class="auth-description">
                        @if(request()->get('device') == 'phone')
                            کد تایید برای شماره {{ censorText($user->phone) }} پیامک شد
                        @else
                            کد تایید برای ایمیل {{ censorText($user->email) }} ارسال شد
                        @endif
                    </p>
                @endif

                <form method="post" class="d-flex flex-column gap-4">
                    @csrf
                    <input type="hidden" name="confirmWith" value="{{ request()->get('confirmWith') }}">
                    @if(request()->has('device'))
                        <input type="hidden" name="device" value="{{ request()->get('device') }}">
                    @endif
                    @if(request()->has('redirect'))
                        <input type="hidden" name="redirect" value="{{ request()->get('redirect') }}">
                    @endif

                    @if($isPasswordMode)
                        <div class="auth-stage__password-wrap">
                            <input name="password"
                                   type="password"
                                   placeholder="رمز عبور"
                                   class="auth-input form-control {{ $errors->any() ? 'is-invalid' : '' }}"
                                   data-password-field>
                            <button class="auth-stage__password-toggle" type="button" data-password-toggle aria-label="نمایش رمز عبور">
                                <i class="icon-eye-off"></i>
                            </button>
                            @if($errors->any())
                                <span class="auth-stage__feedback">{{ $errors->first() }}</span>
                            @endif
                        </div>

                        @if(session('requiresCaptcha') || \Illuminate\Support\Facades\RateLimiter::attempts('login.attempts.' . request()->ip()) >= 3)
                            <div class="auth-stage__captcha">
                                <p class="auth-stage__captcha-label">لطفا کد امنیتی را وارد کنید</p>
                                <div class="auth-stage__captcha-row">
                                    <div id="captcha-img" class="auth-stage__captcha-art">{!! captcha_img('flat') !!}</div>
                                    <button type="button" id="reload-captcha" class="auth-stage__captcha-reload">&#x21bb;</button>
                                </div>
                                <input type="text" name="captcha" required
                                       class="auth-input form-control @error('captcha') is-invalid @enderror"
                                       placeholder="کد امنیتی">
                                @error('captcha')
                                    <span class="auth-stage__feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        @endif

                        <div class="d-flex flex-column gap-2">
                            <button class="continue-btn btn w-100 d-flex align-items-center justify-content-center gap-2" type="submit">
                                <img class="dark-asset" src="{{ asset('assets/img/arrow-right.svg') }}" alt="">
                                <img class="light-asset" src="{{ asset('assets/img/arrow-right-light.svg') }}" alt="">
                                <span>تایید</span>
                            </button>
                            <a class="auth-stage__forgot text-decoration-none" href="{{ route('password.request') }}">رمز عبور رو فراموش کردم</a>
                        </div>

                        <a class="auth-stage__secondary text-decoration-none" href="{{ route('password.request') }}">ورود با کد تایید</a>

                    @else
                        <div class="d-flex align-items-start justify-content-between gap-3">
                            <div style="font-size:14px;line-height:20px;color:var(--muted);">
                                @if(request()->get('device') == 'phone')
                                    کد تایید برای شماره موبایل <span dir="ltr" style="display:inline-flex;">{{ censorText($user->phone) }}</span>
                                @else
                                    کد تایید برای ایمیل <span dir="ltr" style="display:inline-flex;">{{ censorText($user->email) }}</span>
                                @endif
                            </div>
                            <div class="d-flex flex-column gap-2 text-start" style="font-size:14px;line-height:20px;color:var(--muted);flex-shrink:0;">
                                @if(request()->get('device') == 'phone' && !is_null($user->email))
                                    <a href="{{ route('login.confirm',['confirmWith' => 'otp','device' => 'email']) }}" style="color:#98a2b3;text-decoration:none;" title="ارسال کد به ایمیل">ارسال کد به ایمیل</a>
                                @elseif(request()->get('device') == 'email' && !is_null($user->phone))
                                    <a href="{{ route('login.confirm',['confirmWith' => 'otp','device' => 'phone']) }}" style="color:#98a2b3;text-decoration:none;" title="ارسال کد به شماره موبایل">ارسال کد به شماره موبایل</a>
                                @endif
                                <em class="auth-stage__otp-time" countdown="{{ $countdown }}" style="color:var(--auth-primary,#f10039);direction:ltr;display:inline-flex;font-style:normal;">{{ gmdate('i:s', $countdown) }}</em>
                            </div>
                        </div>

                        {{-- OTP boxes --}}
                        <div class="auth-stage__otp-row">
                            <label class="auth-stage__otp-box">
                                <input class="auth-stage__otp-digit auth-login-otp" type="text" name="otp[3]" maxlength="1" tabindex="4" autocomplete="one-time-code">
                            </label>
                            <label class="auth-stage__otp-box">
                                <input class="auth-stage__otp-digit auth-login-otp" type="text" name="otp[2]" maxlength="1" tabindex="3" autocomplete="one-time-code">
                            </label>
                            <label class="auth-stage__otp-box">
                                <input class="auth-stage__otp-digit auth-login-otp" type="text" name="otp[1]" maxlength="1" tabindex="2" autocomplete="one-time-code">
                            </label>
                            <label class="auth-stage__otp-box">
                                <input class="auth-stage__otp-digit auth-login-otp" type="text" name="otp[0]" maxlength="1" tabindex="1" autocomplete="one-time-code">
                            </label>
                        </div>

                        <div class="d-flex flex-column gap-2">
                            <button class="continue-btn btn w-100 d-flex align-items-center justify-content-center gap-2" type="submit">
                                <span>ادامه</span>
                                <img class="dark-asset" src="{{ asset('assets/img/arrow-right.svg') }}" alt="">
                                <img class="light-asset" src="{{ asset('assets/img/arrow-right-light.svg') }}" alt="">
                            </button>
                            <a class="auth-stage__forgot text-decoration-none" href="{{ route('login.confirm', ['confirmWith' => 'password']) }}">پسورد خاطرم هست، ورود با رمز</a>
                        </div>

                        <a class="auth-stage__secondary text-decoration-none" href="{{ route('login.confirm', ['confirmWith' => 'otp']) }}">ورود با کد تایید</a>
                    @endif
                </form>

            </div>
        </section>
    </main>
@endsection

@section('script')
    <script>
        (function scaleArtwork() {
            var artwork = document.querySelector('.artwork');
            if (!artwork) return;
            var naturalH = 103 + 737 + 219;
            var scale = Math.min(1, window.innerHeight / naturalH);
            artwork.style.transform = 'scale(' + scale + ')';
            window.addEventListener('resize', scaleArtwork);
        })();

        $(function () {
            $(document).on('click', '[data-password-toggle]', function () {
                const $button = $(this);
                const $field = $button.siblings('[data-password-field]');
                const isPassword = $field.attr('type') === 'password';
                $field.attr('type', isPassword ? 'text' : 'password');
                $button.toggleClass('is-active', isPassword);
            });

            $('#reload-captcha').on('click', function() {
                $.ajax({
                    type: 'GET',
                    url: '/refresh-captcha',
                    success: function(data) {
                        $('#captcha-img').html('<img src="' + data.captcha + '" alt="captcha">');
                    }
                });
            });

            const $otpInputs = $('.auth-login-otp');
            $otpInputs.on('input', function () {
                this.value = this.value.replace(/[^0-9]/g, '');
                $(this).closest('.auth-stage__otp-box').toggleClass('is-filled', this.value.length > 0);
                const index = $otpInputs.index(this);
                if (this.value.length === 1 && index > 0) {
                    $otpInputs.eq(index - 1).focus();
                }
            });

            $otpInputs.on('keydown', function (e) {
                const index = $otpInputs.index(this);
                if (e.key === 'Backspace' && !this.value && index < $otpInputs.length - 1) {
                    $otpInputs.eq(index + 1).focus();
                }
            });
        });

    </script>
@endsection
