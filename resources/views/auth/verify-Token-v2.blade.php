@extends('auth.layouts.master')
@section('title','کد تایید')

@section('content')
    <style>
        .auth-verify-token-v2 {
            display: grid !important;
            place-items: center !important;
            min-height: calc(100vh - 80px) !important;
            padding: 0 !important;
            width: 100%;
        }

        .auth-verify-token-v2 .auth-bg-glow {
            background: radial-gradient(
                circle,
                rgba(255, 255, 255, 0.60) 0%,
                rgba(255, 255, 255, 0.30) 28%,
                rgba(255, 255, 255, 0.10) 55%,
                rgba(255, 255, 255, 0) 70%
            );
        }

        .auth-verify-token-v2 .auth-stage__layout {
            align-items: center;
            display: flex;
            justify-content: center;
            min-height: 100%;
            padding: 0 24px;
            width: 100%;
        }

        .auth-verify-token-v2 .auth-stage__panel {
            align-items: center;
            display: flex;
            justify-content: center;
            margin: 0 auto;
            max-width: 595px;
            min-height: auto !important;
            padding: 0;
            position: static !important;
            top: auto !important;
            left: auto !important;
            right: auto !important;
            transform: none !important;
            width: 100%;
        }

        .auth-verify-token-v2__stack {
            gap: 24px;
            width: 100%;
        }

        .auth-verify-token-v2__back {
            justify-content: center;
            margin: 0 auto;
            max-width: max-content;
            width: auto;
        }

        .auth-verify-token-v2__frame {
            display: flex;
            flex-direction: column;
            gap: 24px;
            margin: 0 auto;
            max-width: 595px;
            padding: 32px 86px;
            width: 100%;
        }

        .auth-verify-token-v2__title {
            font-size: 30px;
            font-weight: 600;
            line-height: 46px;
            margin: 0;
            text-align: center;
        }

        .auth-verify-token-v2__subtitle {
            color: var(--muted, #535862);
            font-size: 14px;
            line-height: 20px;
            margin: 0 auto;
            max-width: 392px;
            text-align: center;
        }

        .auth-verify-token-v2__otp-row {
            direction: ltr;
            display: grid;
            gap: 16px;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            width: 100%;
        }

        .auth-verify-token-v2__otp-box {
            align-items: center;
            background: var(--field-bg, #21242f);
            border: 1px solid var(--field-border, rgba(255, 255, 255, 0.1));
            border-radius: 12px;
            display: flex;
            height: 56px;
            justify-content: center;
            transition: border-color .2s ease, background-color .2s ease;
        }

        .auth-verify-token-v2__otp-box.is-filled {
            background: var(--tab-bg, #2a2f3b);
            border-color: var(--field-border, #d5d7da);
        }

        body.light-mode .auth-verify-token-v2__otp-box {
            background: #f5f5f5;
            border-color: #d5d7da;
        }

        body.light-mode .auth-verify-token-v2__otp-box.is-filled {
            background: #e9eaeb;
            border-width: 1.5px;
        }

        .auth-verify-token-v2__otp-digit {
            background: transparent;
            border: 0;
            color: inherit;
            font-family: inherit;
            font-size: 24px;
            font-weight: 700;
            line-height: 32px;
            outline: none;
            padding: 0;
            text-align: center;
            width: 100%;
        }

        .auth-verify-token-v2__submit {
            gap: 8px;
        }

        .auth-verify-token-v2__timer {
            color: var(--muted, #535862);
            font-size: 14px;
            line-height: 20px;
            text-align: center;
        }

        .auth-verify-token-v2__timer .time {
            color: var(--auth-primary, #f10039);
            direction: ltr;
            display: inline-flex;
            font-style: normal;
        }

        .auth-verify-token-v2__resend {
            color: var(--auth-primary, #f10039);
            display: none;
            text-decoration: none;
        }

        @media (max-width: 767px) {
            .auth-verify-token-v2 {
                min-height: calc(100vh - 56px) !important;
            }

            .auth-verify-token-v2 .auth-stage__layout {
                align-items: stretch;
                display: block;
                min-height: calc(100vh - 56px);
                padding: 0 24px;
            }

            .auth-verify-token-v2 .auth-stage__panel {
                display: block;
                max-width: 100%;
                width: 100%;
            }

            .auth-verify-token-v2__stack {
                align-items: stretch;
                gap: 18px;
                min-height: calc(100vh - 56px);
                padding-top: 8px;
                position: relative;
            }

            .auth-verify-token-v2__back {
                align-self: flex-end;
                justify-content: flex-end;
                margin: 0;
                width: auto;
            }

            .auth-verify-token-v2__frame {
                gap: 18px;
                justify-content: center;
                max-width: none;
                min-height: auto;
                padding: 0;
            }

            .auth-verify-token-v2__title {
                font-size: 24px;
                line-height: 32px;
            }

            .auth-verify-token-v2__subtitle {
                max-width: 341px;
            }

            .auth-verify-token-v2__otp-row {
                gap: 12px;
            }
        }
    </style>

    <main class="auth-stage login-page auth-verify-token-v2 min-vh-100 position-relative overflow-hidden">
        <div class="auth-bg-glow" aria-hidden="true"></div>

        <div class="auth-stage__layout">
            <section class="auth-stage__panel auth-panel mx-auto" style="margin-top: 5rem">
                <div class="auth-stage__stack auth-verify-token-v2__stack">
                    <a class="auth-stage__back auth-verify-token-v2__back" href="{{ route('login', ['tab' => 'register']) }}">
                        <img class="dark-asset" src="{{ asset('assets/img/arrow-right.svg') }}" alt="">
                        <img class="light-asset" src="{{ asset('assets/img/arrow-right-light.svg') }}" alt="">
                        <span>بازگشت به صفحه ورود</span>
                    </a>

                    <div class="auth-verify-token-v2__frame">
                        <h1 class="auth-verify-token-v2__title">Fکد تایید را وارد کنید</h1>
                        <p class="auth-verify-token-v2__subtitle">
                            @if($device == 'phone')
                                کد تایید برای شماره {{ censorText($receiver) }} پیامک شد
                            @else
                                کد تایید برای ایمیل {{ censorText($receiver) }} ارسال شد
                            @endif
                        </p>

                        <form method="post" class="d-flex flex-column gap-4"
                              action="{{ isset($form_address) ? $form_address : route('register.confirm.token') }}">
                            @csrf
                            <input type="hidden" value="{{ $request_for }}" name="request_for">
                            <input type="hidden" name="redirect" value="{{ request()->redirect }}">

                            <div class="auth-verify-token-v2__otp-row">
                                <label class="auth-verify-token-v2__otp-box">
                                    <input class="auth-verify-token-v2__otp-digit sms-code-input" type="text" inputmode="numeric" name="otp[0]" maxlength="1" tabindex="1" autocomplete="one-time-code" required>
                                </label>
                                <label class="auth-verify-token-v2__otp-box">
                                    <input class="auth-verify-token-v2__otp-digit sms-code-input" type="text" inputmode="numeric" name="otp[1]" maxlength="1" tabindex="2" autocomplete="one-time-code" required>
                                </label>
                                <label class="auth-verify-token-v2__otp-box">
                                    <input class="auth-verify-token-v2__otp-digit sms-code-input" type="text" inputmode="numeric" name="otp[2]" maxlength="1" tabindex="3" autocomplete="one-time-code" required>
                                </label>
                                <label class="auth-verify-token-v2__otp-box">
                                    <input class="auth-verify-token-v2__otp-digit sms-code-input" type="text" inputmode="numeric" name="otp[3]" maxlength="1" tabindex="4" autocomplete="one-time-code" required>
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

                            <div class="auth-verify-token-v2__timer" id="otp-timer-wrapper">
                                <span id="otp-timer-text">
                                    <em class="time" countdown="{{ $countdown }}">{{ gmdate('i:s', $countdown) }}</em>
                                    <span> مانده تا دریافت مجدد کد</span>
                                </span>
                                <a class="auth-verify-token-v2__resend" id="resend-code" href="{{ url('WithToken?username=' . $receiver) }}">ارسال مجدد</a>
                            </div>

                            <button class="auth-stage__submit auth-verify-token-v2__submit" type="submit">
                                <img class="dark-asset" src="{{ asset('assets/img/arrow-right.svg') }}" alt="">
                                <img class="light-asset" src="{{ asset('assets/img/arrow-right-light.svg') }}" alt="">
                                <span>ارسال درخواست</span>
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </main>
@endsection

@section('script')
    <script>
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

            const trySubmit = () => {
                if ($inputs.toArray().every(el => el.value.length === 1)) {
                    $inputs.closest('form').submit();
                }
            };

            const distributeCode = (code, startIndex) => {
                const digits = code.replace(/[^0-9]/g, '').slice(0, $inputs.length - startIndex);
                digits.split('').forEach((d, i) => {
                    const input = $inputs.get(startIndex + i);
                    input.value = d;
                    $(input).closest('.auth-verify-token-v2__otp-box').addClass('is-filled');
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
                $(this).closest('.auth-verify-token-v2__otp-box').toggleClass('is-filled', digits.length > 0);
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
