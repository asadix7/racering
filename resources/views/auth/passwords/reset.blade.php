@extends('auth.layouts.master')
@section('title','تغییر رمز عبور')

@section('content')
    @php
        $receiverLabel = null;
        $showSuccessModal = !empty($showSuccessModal);
        if (!empty($receiver)) {
            $receiverLabel = $receiver;
        }
    @endphp

    <style>
        .auth-password-reset {
            display: grid !important;
            min-height: calc(100vh - 80px) !important;
            padding: 0 !important;
            place-items: center !important;
            width: 100%;
        }

        .auth-password-reset .auth-bg-glow {
            z-index: 0;
        }

        .auth-password-reset .auth-stage__layout {
            align-items: center;
            display: flex;
            justify-content: center;
            min-height: 100%;
            padding: 0 24px;
            width: 100%;
        }

        .auth-password-reset .auth-stage__panel {
            align-items: center;
            display: flex;
            justify-content: center;
            left: auto !important;
            margin: 0 auto;
            max-width: 595px;
            min-height: auto !important;
            padding: 0;
            position: static !important;
            right: auto !important;
            top: auto !important;
            transform: none !important;
            width: 100%;
        }

        .auth-password-reset__stack {
            gap: 24px;
            width: 100%;
        }

        .auth-password-reset__back {
            justify-content: center;
            margin: 0 auto;
            max-width: max-content;
            width: auto;
        }

        .auth-password-reset__frame {
            display: flex;
            flex-direction: column;
            gap: 24px;
            margin: 0 auto;
            max-width: 595px;
            padding: 32px 86px;
            width: 100%;
        }

        .auth-password-reset__title {
            color: var(--text);
            font-size: 30px;
            font-weight: 600;
            line-height: 46px;
            margin: 0;
            text-align: center;
        }

        .auth-password-reset__meta {
            color: var(--muted);
            display: none;
            font-size: 14px;
            line-height: 20px;
            margin: 0;
            text-align: center;
        }

        .auth-password-reset__field .auth-stage__input {
            height: 44px;
            text-align: right;
        }

        .auth-password-reset__submit {
            gap: 8px;
        }

        .auth-password-reset__submit.is-static {
            pointer-events: none;
        }

        .auth-password-reset__mobile-title {
            display: none;
        }

        @media (max-width: 767px) {
            .auth-password-reset {
                display: block !important;
                min-height: calc(100vh - 56px) !important;
            }

            .auth-password-reset .auth-stage__layout {
                align-items: stretch;
                display: block;
                min-height: calc(100vh - 56px);
                padding: 0 24px;
            }

            .auth-password-reset .auth-stage__panel {
                display: block;
                max-width: 100%;
                width: 100%;
            }

            .auth-password-reset__stack {
                align-items: stretch;
                gap: 0;
                min-height: calc(100vh - 56px);
                padding-top: 8px;
                position: relative;
            }

            .auth-password-reset__back {
                align-self: flex-end;
                justify-content: flex-end;
                margin: 0;
                width: auto;
            }

            .auth-password-reset__mobile-title {
                color: var(--text);
                display: block;
                font-size: 24px;
                font-weight: 600;
                line-height: 32px;
                margin: 46px 0 0;
                text-align: center;
            }

            .auth-password-reset__frame {
                gap: 24px;
                justify-content: center;
                margin: 0;
                max-width: none;
                min-height: auto;
                padding: 0;
                width: 100%;
            }

            .auth-password-reset__frame .auth-password-reset__title {
                display: none;
            }

            .auth-password-reset__meta {
                display: block;
                margin: 0 auto;
                max-width: 341px;
            }
        }
    </style>

    <main class="auth-stage login-page auth-password-reset min-vh-100 position-relative overflow-hidden">
        <div class="auth-bg-glow" aria-hidden="true"></div>

        <div class="auth-stage__layout">
            <section class="auth-stage__panel auth-panel mx-auto">
                <div class="auth-stage__stack auth-password-reset__stack">
                    <a class="auth-stage__back auth-password-reset__back" href="{{ route('login') }}">
                        <img class="dark-asset" src="{{ asset('assets/img/arrow-right.svg') }}" alt="">
                        <img class="light-asset" src="{{ asset('assets/img/arrow-right-light.svg') }}" alt="">
                        <span>بازگشت به صفحه ورود</span>
                    </a>

                    <h1 class="auth-password-reset__mobile-title">رمز عبور جدید را وارد نمایید</h1>

                    <div class="auth-password-reset__frame">
                        <h1 class="auth-password-reset__title">رمز عبور جدید را وارد نمایید</h1>

                        @if($receiverLabel)
                            <p class="auth-password-reset__meta">کد تایید برای {{ $receiverLabel }} پیامک شد</p>
                        @endif

                        <form action="{{ $showSuccessModal ? '#' : route('password.update') }}" method="POST" class="auth-stage__form">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token ?? '' }}">
                            <input type="hidden" name="user_id" value="{{ $user_id ?? '' }}">
                            <input type="hidden" name="password_confirmation" id="password_confirmation" value="{{ $showSuccessModal ? '********' : '' }}">

                            <div class="auth-stage__field auth-stage__password-wrap auth-password-reset__field">
                                <input class="auth-stage__input @error('password') is-invalid @enderror"
                                       name="password"
                                       type="password"
                                       placeholder="رمز عبور جدید"
                                       autocomplete="new-password"
                                       data-password-field
                                       @if($showSuccessModal) value="********" readonly tabindex="-1" @endif>
                                <button class="auth-stage__password-toggle" type="button" data-password-toggle aria-label="نمایش رمز عبور" @if($showSuccessModal) disabled @endif>
                                    <i class="icon-eye-off"></i>
                                </button>
                                @error('password')
                                    <span class="auth-stage__feedback">{{ $message }}</span>
                                @enderror
                            </div>

                            <button class="auth-stage__submit auth-password-reset__submit{{ $showSuccessModal ? ' is-static' : '' }}" type="submit" @if($showSuccessModal) disabled @endif>
                                <img class="dark-asset" src="{{ asset('assets/img/arrow-right.svg') }}" alt="">
                                <img class="light-asset" src="{{ asset('assets/img/arrow-right-light.svg') }}" alt="">
                                <span>تایید</span>
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        </div>

        @if($showSuccessModal)
            @include('auth.layouts._success_modal', [
                'isOpen' => true,
                'title' => $successModalTitle ?? 'رمز عبور با موفقیت تغییر کرد',
                'message' => $successModalText ?? 'بعد از بازگشت به صفحه ورود، می‌توانید با وارد کردن رمز عبور جدید وارد حساب کاربری خود شوید.',
                'actionText' => 'رفتن به صفحه ورود',
                'actionHref' => route('login'),
            ])
        @endif
    </main>
@endsection

@section('script')
    @if(session('status') && !$showSuccessModal)
        <script>
            Toast.fire({ position:'top-end', icon:'success', title:'{{ session('status') }}', timer:5000 });
        </script>
    @elseif($errors->any())
        <script>
            Toast.fire({ position:'top-end', icon:'error', title:'{{ $errors->first() }}', timer:5000 });
        </script>
    @endif
    <script>
        $(function () {
            if ($('.auth-stage__modal-overlay.is-open').length) {
                $(document).on('click', '[data-auth-modal-close]', function () {
                    window.location.href = '{{ route('login') }}';
                });
            }

            $(document).on('click', '[data-password-toggle]', function () {
                const $button = $(this);
                const $field = $button.siblings('[data-password-field]');
                const isPassword = $field.attr('type') === 'password';
                $field.attr('type', isPassword ? 'text' : 'password');
                $button.toggleClass('is-active', isPassword);
            });

            $(document).on('input', '[data-password-field]', function () {
                $('#password_confirmation').val(this.value);
            });
        });
    </script>
@endsection
