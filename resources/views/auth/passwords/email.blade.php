@extends('auth.layouts.master')
@section('title','بازیابی رمز عبور')

@section('content')
    <style>
        .auth-password-email {
            display: grid !important;
            place-items: center !important;
            width: 100%;
            /*height: calc(100vh - 80px) !important;*/
            /*min-height: calc(100vh - 80px) !important;*/
            padding: 0 !important;
        }

        .auth-password-email .auth-stage__layout {
            align-items: center;
            display: flex;
            justify-content: center;
            min-height: auto !important;
            width: 100%;
            padding: 0 24px;
        }

        .auth-password-email .auth-stage__panel {
            align-items: center;
            display: flex;
            justify-content: center;
            margin: 0 auto;
            max-width: 595px;
            padding: 0;
            position: static !important;
            top: auto !important;
            left: auto !important;
            right: auto !important;
            transform: none !important;
            min-height: auto !important;
            width: 100%;
        }

        .auth-password-email .auth-bg-glow {
            background: radial-gradient(
                circle,
                rgba(255, 255, 255, 0.60) 0%,
                rgba(255, 255, 255, 0.30) 28%,
                rgba(255, 255, 255, 0.10) 55%,
                rgba(255, 255, 255, 0) 70%
            );
        }

        .auth-password-email__stack {
            gap: 24px;
            width: 100%;
        }

        .auth-password-email__back {
            justify-content: center;
            margin: 0 auto;
            max-width: 169px;
            width: 100%;
        }

        .auth-password-email__frame {
            border-radius: 32px;
            display: flex;
            flex-direction: column;
            gap: 24px;
            margin: 0 auto;
            max-width: 595px;
            padding: 32px 86px;
            width: 100%;
        }

        .auth-password-email__submit {
            gap: 8px;
        }

        .auth-password-email__mobile-title {
            display: none;
        }

        @media (max-width: 767px) {
            .auth-password-email {
                display: block !important;
                min-height: calc(100vh - 56px) !important;
                padding: 0 !important;
            }

            .auth-password-email .auth-stage__layout {
                align-items: stretch;
                display: block;
                min-height: calc(100vh - 56px) !important;
                padding: 0 24px;
            }

            .auth-password-email .auth-stage__panel {
                display: block;
                max-width: 100%;
                padding: 0;
                width: 100%;
            }

            .auth-password-email__stack {
                align-items: stretch;
                gap: 0;
                min-height: calc(50vh - 56px);
                position: relative;
                width: 100%;
            }

            .auth-password-email__back {
                align-items: center;
                /*align-self: flex-end;*/
                display: inline-flex;
                justify-content: flex-end;
                margin: 0;
                max-width: max-content;
                padding-top: 8px;
                width: auto;
            }

            .auth-password-email__mobile-title {
                display: block;
                font-size: 24px;
                font-weight: 600;
                line-height: 32px;
                margin: 28px 0 0;
                text-align: center;
            }

            .auth-password-email__frame {
                display: flex;
                flex: 1 1 auto;
                flex-direction: column;
                gap: 18px;
                justify-content: center;
                margin: 12px 0 0;
                max-width: none;
                min-height: auto;
                padding: 0;
                width: 100%;
            }

            .auth-password-email__frame .auth-stage__title {
                display: none;
            }

            .auth-password-email__frame .auth-stage__subtitle {
                font-size: 14px;
                line-height: 20px;
                margin: 0 auto;
                max-width: 341px;
                padding: 0;
                text-align: center;
            }

            .auth-password-email__frame .auth-stage__form {
                gap: 16px;
            }

            .auth-password-email__frame .auth-stage__input,
            .auth-password-email__frame .auth-stage__submit {
                height: 44px;
            }

            .auth-password-email__frame .auth-stage__input {
                border-radius: 12px;
                padding: 12px 20px;
            }

            .auth-password-email__submit {
                padding-left: 20px;
                padding-right: 16px;
            }
        }
    </style>

    <main class="auth-stage login-page auth-password-email min-vh-100 position-relative overflow-hidden">
        <div class="auth-bg-glow" aria-hidden="true"></div>
        <div class="auth-stage__layout" style="margin-top: 5rem;">
            <section class="auth-stage__panel auth-panel mx-auto">
                <div class="auth-stage__stack auth-stage__stack--narrow auth-password-email__stack">
                    <a class="auth-stage__back auth-password-email__back" href="{{ route('login') }}">
                        <img class="dark-asset" src="{{ asset('assets/img/arrow-right.svg') }}" alt="">
                        <img class="light-asset" src="{{ asset('assets/img/arrow-right-light.svg') }}" alt="">
                        <span>بازگشت به صفحه ورود</span>
                    </a>

                    <h1 class="auth-password-email__mobile-title">درخواست بازیابی رمز عبور</h1>

                    <div class="auth-password-email__frame">
                        <h1 class="auth-stage__title">درخواست بازیابی رمز عبور</h1>
                        <p class="auth-stage__subtitle">لطفا شماره موبایل یا ایمیل خود را وارد کنید</p>

                        <form action="{{ route('password.email') }}" method="POST" class="auth-stage__form">
                            @csrf
                            <div class="auth-stage__field">
                                <input
                                    class="auth-stage__input @if($errors->any()) is-invalid @endif"
                                    name="email_phone"
                                    type="text"
                                    value="{{ old('email_phone') }}"
                                    placeholder="شماره موبایل یا پست الکترونیک"
                                    autocomplete="username"
                                >
                                @if($errors->any())
                                    <span class="auth-stage__feedback">{{ $errors->first() }}</span>
                                @endif
                            </div>

                            <button class="auth-stage__submit auth-password-email__submit" type="submit">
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
    @if(session('error'))
        <script>
            Toast.fire({ position:'top-end', icon:'error', title:'{{ session('error') }}', timer:5000 });
        </script>
    @elseif($errors->count() > 0)
        <script>
            Toast.fire({ position:'top-end', icon:'error', title:'{{ $errors->first() }}', timer:5000 });
        </script>
    @endif
@endsection
