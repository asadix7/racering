@extends('auth.layouts.master')
@section('title','کد تایید')

@section('content')
    <main class="login-page min-vh-100 position-relative overflow-hidden">
        <div class="auth-bg-glow" aria-hidden="true"></div>
        <div class="artwork d-none d-xl-block" aria-hidden="true">
            <img class="artwork-background dark-asset" src="{{ asset('assets/img/background.png') }}" alt="">
            <img class="artwork-background light-asset" src="{{ asset('assets/img/background-light.png') }}" alt="">
            <img class="artwork-banner" src="{{ asset('assets/img/banner.png') }}" alt="">
        </div>

        <section class="auth-panel mx-auto" style="margin-top: 5rem">
            <div class="auth-pane active" style="padding-top: 24px;">

                <a class="auth-stage__back mb-3"
                   href="{{ route('login', ['tab' => 'register']) }}">
                    <img class="dark-asset" src="{{ asset('assets/img/icons/vuesax-arrow-right.svg') }}" width="24" height="24" alt="">
                    <img class="light-asset" src="{{ asset('assets/img/icons/vuesax-arrow-right-light.svg') }}" width="24" height="24" alt="">
                    <span>بازگشت</span>
                </a>


                <h1 class="auth-title">کد تایید را وارد کنید</h1>
                <p class="auth-description">
                    @if($device == 'phone')
                        کد ارسال شده به شماره موبایل زیر را وارد کنید و سپس روی دکمه ادامه کلیک کنید.<br>
                       <span style="direction: ltr">
                        {{ censorText($receiver) }}
                       </span>
                           @else
                        کد تایید برای ایمیل {{ censorText($receiver) }} ارسال شد
                    @endif
                </p>

                <form method="post" class="d-flex flex-column gap-4"
                      action="{{ isset($form_address) ? $form_address : route('register.confirm.token') }}">
                    @csrf
                    <input type="hidden" value="{{ $request_for }}" name="request_for">
                    <input type="hidden" name="redirect" value="{{ request()->redirect }}">

                    <div class="auth-stage__otp-row">
                        <label class="auth-stage__otp-box">
                            <input class="auth-stage__otp-digit sms-code-input" type="text" inputmode="numeric" name="otp[0]" maxlength="1" tabindex="1" autocomplete="one-time-code" required>
                        </label>
                        <label class="auth-stage__otp-box">
                            <input class="auth-stage__otp-digit sms-code-input" type="text" inputmode="numeric" name="otp[1]" maxlength="1" tabindex="2" autocomplete="one-time-code" required>
                        </label>
                        <label class="auth-stage__otp-box">
                            <input class="auth-stage__otp-digit sms-code-input" type="text" inputmode="numeric" name="otp[2]" maxlength="1" tabindex="3" autocomplete="one-time-code" required>
                        </label>
                        <label class="auth-stage__otp-box">
                            <input class="auth-stage__otp-digit sms-code-input" type="text" inputmode="numeric" name="otp[3]" maxlength="1" tabindex="4" autocomplete="one-time-code" required>
                        </label>
                    </div>

                    @php
                        $hasErrors = $errors instanceof \Illuminate\Support\ViewErrorBag
                            ? $errors->any()
                            : (is_countable($errors ?? null) && count($errors) > 0);
                        $firstError = $errors instanceof \Illuminate\Support\ViewErrorBag
                            ? $errors->first()
                            : ($hasErrors ? reset($errors) : null);
                    @endphp

                    @if(session('error'))
                        <span class="auth-stage__feedback d-block text-center">{{ session('error') }}</span>
                    @elseif($hasErrors)
                        <span class="auth-stage__feedback d-block text-center">{{ $firstError }}</span>
                    @endif

                    <div class="text-center" id="otp-timer-wrapper" style="font-size:14px;line-height:20px;color:#535862;">
                        <span id="otp-timer-text">
                            <em class="time" countdown="{{ $countdown }}" style="color:var(--auth-primary,#f10039);direction:ltr;display:inline;font-style:normal;">{{ gmdate('i:s', $countdown) }}</em>
                            <span> مانده تا دریافت مجدد کد</span>
                        </span>
                        <a id="resend-code" style="display:none;color:#f10039;text-decoration:none;" href="{{ url('WithToken?username=' . $receiver) }}">ارسال مجدد</a>
                    </div>

                    <button class="continue-btn btn w-100 d-flex align-items-center justify-content-center gap-2" type="submit">
                        <img class="dark-asset" src="{{ asset('assets/img/arrow-right.svg') }}" alt="">
                        <img class="light-asset" src="{{ asset('assets/img/arrow-right-light.svg') }}" alt="">
                        <span>ادامه</span>
                    </button>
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
            const $inputs = $('.sms-code-input');
            const $timer = $('.time');
            const $timerText = $('#otp-timer-text');
            const $resendCode = $('#resend-code');

            const formatTime = (seconds) => {
                const minutes = Math.floor(seconds / 60);
                const remainingSeconds = seconds % 60;
                return `${String(minutes).padStart(2, '0')}:${String(remainingSeconds).padStart(2, '0')}`;
            };

            const startCountdown = () => {
                if (!$timer.length) {
                    return;
                }

                let remainingSeconds = parseInt($timer.attr('countdown'), 10);

                if (Number.isNaN(remainingSeconds) || remainingSeconds <= 0) {
                    $timerText.hide();
                    $resendCode.show();
                    return;
                }

                $timer.text(formatTime(remainingSeconds));

                const intervalId = window.setInterval(() => {
                    remainingSeconds -= 1;

                    if (remainingSeconds <= 0) {
                        $timer.text('00:00');
                        $timerText.hide();
                        $resendCode.show();
                        window.clearInterval(intervalId);
                        return;
                    }

                    $timer.text(formatTime(remainingSeconds));
                }, 1000);
            };

            // paste, autofill, WebOTP and the button can all fire: submit only once
            const $form = $inputs.closest('form');
            let submitted = false;
            $form.on('submit', function (e) {
                if (submitted) { e.preventDefault(); return; }
                submitted = true;
                $form.find('[type="submit"]').prop('disabled', true);
            });

            const trySubmit = () => {
                if (!submitted && $inputs.toArray().every(el => el.value.length === 1)) {
                    submitted = true;
                    $form.find('[type="submit"]').prop('disabled', true);
                    $form.get(0).submit();
                }
            };

            const distributeCode = (code, startIndex) => {
                const digits = code.replace(/[^0-9]/g, '').slice(0, $inputs.length - startIndex);
                digits.split('').forEach((d, i) => {
                    const input = $inputs.get(startIndex + i);
                    input.value = d;
                    $(input).closest('.auth-stage__otp-box').addClass('is-filled');
                });
                const focusIndex = Math.min(startIndex + digits.length, $inputs.length - 1);
                requestAnimationFrame(() => {
                    $inputs.get(focusIndex).focus();
                    trySubmit();
                });
            };

            $inputs.on('paste', function (e) {
                e.preventDefault();
                const text = (e.originalEvent.clipboardData || window.clipboardData).getData('text');
                distributeCode(text, 0);
            });

            $inputs.on('input', function () {
                const digits = this.value.replace(/[^0-9]/g, '');
                const index = $inputs.index(this);
                if (digits.length > 1) {
                    distributeCode(digits, index);
                    return;
                }
                this.value = digits;
                $(this).closest('.auth-stage__otp-box').toggleClass('is-filled', digits.length > 0);
                if (digits.length === 1 && index < $inputs.length - 1) {
                    requestAnimationFrame(() => $inputs.get(index + 1).focus());
                }
                trySubmit();
            });

            $inputs.on('keydown', function (e) {
                const index = $inputs.index(this);
                if (e.key === 'Backspace' && !this.value && index > 0) {
                    $inputs.eq(index - 1).focus();
                }
            });

            startCountdown();

            // iOS: focus first input so QuickType bar shows OTP suggestion
            requestAnimationFrame(() => $inputs.first().get(0).focus());

            // Android: WebOTP API
            if ('OTPCredential' in window) {
                const ac = new AbortController();
                navigator.credentials.get({ otp: { transport: ['sms'] }, signal: ac.signal })
                    .then(otp => distributeCode(otp.code, 0))
                    .catch(() => {});
                // abort when user submits manually
                $inputs.closest('form').one('submit', () => ac.abort());
            }
        });
    </script>
@endsection
