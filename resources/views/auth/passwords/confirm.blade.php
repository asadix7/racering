@extends('auth.layouts.master')
@section('title','تایید رمز عبور')

@section('content')
    <main class="auth-stage login-page min-vh-100 position-relative overflow-hidden">
        <div class="auth-stage__desktop-artwork d-none d-xl-block" aria-hidden="true">
            <img class="auth-stage__desktop-hero dark-asset" src="{{ asset('assets/img/background.png') }}" alt="">
            <img class="auth-stage__desktop-hero light-asset" src="{{ asset('assets/img/background-light.png') }}" alt="">
            <div class="auth-stage__desktop-glow"></div>
            <img class="auth-stage__desktop-banner" src="{{ asset('assets/img/banner.png') }}" alt="">
        </div>
        <div class="auth-stage__glow" style="bottom:-180px;right:-60px;width:570px;height:570px;"></div>
        <div class="auth-stage__layout">
            <section class="auth-stage__panel auth-panel mx-auto">
                <div class="auth-stage__stack auth-stage__stack--narrow">
                    <a class="auth-stage__back" href="{{ route('login') }}">
                        <i class="icon-arr-left-bold auth-stage__back-icon"></i>
                        <span>بازگشت به صفحه ورود</span>
                    </a>

                    <div class="auth-stage__card auth-stage__card--surface">
                        <h1 class="auth-stage__title">رمز عبور را تایید نمایید</h1>
                        <p class="auth-stage__subtitle">برای ادامه، رمز عبور حساب کاربری خود را وارد کنید</p>

                        <form method="POST" action="{{ route('password.confirm') }}" class="auth-stage__form">
                            @csrf

                            <div class="auth-stage__field auth-stage__password-wrap">
                                <input id="password"
                                       type="password"
                                       class="auth-stage__input @error('password') is-invalid @enderror"
                                       name="password"
                                       placeholder="رمز عبور"
                                       required
                                       autocomplete="current-password"
                                       data-password-field>
                                <button class="auth-stage__password-toggle" type="button" data-password-toggle aria-label="نمایش رمز عبور">
                                    <i class="icon-eye-off"></i>
                                </button>
                                @error('password')
                                    <span class="auth-stage__feedback">{{ $message }}</span>
                                @enderror
                            </div>

                            <button type="submit" class="auth-stage__submit">تایید</button>

                            @if (Route::has('password.request'))
                                <a class="auth-stage__forgot text-decoration-none" href="{{ route('password.request') }}">رمز عبور را فراموش کرده‌اید؟</a>
                            @endif
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </main>
@endsection

@section('script')
    @if($errors->any())
        <script>
            Toast.fire({ position:'top-end', icon:'error', title:'{{ $errors->first() }}', timer:5000 });
        </script>
    @endif
    <script>
        $(function () {
            $(document).on('click', '[data-password-toggle]', function () {
                const $button = $(this);
                const $field = $button.siblings('[data-password-field]');
                const isPassword = $field.attr('type') === 'password';
                $field.attr('type', isPassword ? 'text' : 'password');
                $button.toggleClass('is-active', isPassword);
            });
        });
    </script>
@endsection
