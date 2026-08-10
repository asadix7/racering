@extends('auth.layouts.master')

@section('title','ورود به حساب کاربری')

@section('css')
    <link rel="stylesheet" href="{{ asset('assets/css/auth-login.css') }}">
@endsection

@section('content')
    @php
        $authTab = request('tab') === 'register' ? 'register' : 'login';
        $showGoogle = optional(\App\Models\Options::where('key', 'loginWithGoogle')->first())->value == 1;
        $showFacebook = optional(\App\Models\Options::where('key', 'loginWithFacebook')->first())->value == 1;
        $showDiscord = optional(\App\Models\Options::where('key', 'loginWithDiscord')->first())->value == 1;
    @endphp

    <main class="login-page min-vh-100 position-relative overflow-hidden" data-node-id="1705:26147">
        <div class="artwork d-none d-lg-block" aria-hidden="true">
            <img class="artwork-background dark-asset" src="{{ asset('assets/img/background.png') }}" alt="">
            <img class="artwork-background light-asset" src="{{ asset('assets/img/background-light.png') }}" alt="">
            <img class="artwork-banner" src="{{ asset('assets/img/banner.png') }}" alt="">
        </div>

        <section class="auth-panel mx-auto" data-node-id="1716:5049">
            <div class="login__content-right-header d-flex align-items-center justify-content-between mb-3">
                <span>
                    <i class="icon-user"></i>
                    <span class="auth-mode-label">{{ $authTab === 'register' ? 'عضویت' : 'ورود' }}</span>
                </span>
                <a href="{{ route('home') }}" title="برگشت به سایت">
                    بازگشت به سایت
                    <i class="icon-arr-left-bold"></i>
                </a>
            </div>

            <div class="auth-tabs d-flex" role="tablist">
                <button class="auth-tab flex-fill {{ $authTab === 'register' ? 'active' : '' }}" type="button" role="tab" aria-selected="{{ $authTab === 'register' ? 'true' : 'false' }}" data-auth-tab-trigger="register">عضویت</button>
                <button class="auth-tab flex-fill {{ $authTab === 'login' ? 'active' : '' }}" type="button" role="tab" aria-selected="{{ $authTab === 'login' ? 'true' : 'false' }}" data-auth-tab-trigger="login">ورود</button>
            </div>

            <div class="auth-pane {{ $authTab === 'login' ? 'active' : '' }}" data-auth-tab-panel="login" @if($authTab !== 'login') hidden @endif>
                <h1 class="auth-title">ورود به آتوریت</h1>
                <p class="auth-description">نام کاربری و رمز عبور خود را وارد کنید</p>

                <form id="authLoginForm" action="{{ route('login', ['redirect' => request()->redirect]) }}" method="POST" novalidate>
                    @csrf

                    <div class="mb-4">
                        <label class="visually-hidden" for="login-identity">نام کاربری، ایمیل یا شماره تلفن</label>
                        <input class="form-control auth-input @error('username') is-invalid @enderror"
                               id="login-identity"
                               name="username"
                               type="text"
                               autocomplete="username"
                               value="{{ $authTab === 'login' ? old('username') : '' }}"
                               placeholder="نام کاربری، ایمیل یا شماره تلفن"
                               required>
                        <div class="invalid-feedback">
                            @error('username')
                            {{ $message }}
                            @else
                                لطفاً نام کاربری، ایمیل یا شماره تلفن را وارد کنید.
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div class="form-check d-flex align-items-center gap-2">
                            <input class="form-check-input m-0" id="remember" name="remember" type="checkbox" value="1">
                            <label class="form-check-label" for="remember">مرا به خاطر بسپار</label>
                        </div>
                    </div>

                    <button class="btn continue-btn w-100 d-flex align-items-center justify-content-center gap-2" type="submit">
                        <img class="dark-asset" src="{{ asset('assets/img/arrow-right.svg') }}" alt="">
                        <img class="light-asset" src="{{ asset('assets/img/arrow-right-light.svg') }}" alt="">
                        <span>ادامه</span>
                    </button>
                </form>
            </div>

            <div class="auth-pane {{ $authTab === 'register' ? 'active' : '' }}" data-auth-tab-panel="register" @if($authTab !== 'register') hidden @endif>
                <h1 class="auth-title">عضویت در آتوریت</h1>
                <p class="auth-description">لطفا شماره موبایل یا ایمیل خود را وارد کنید</p>

                <form id="authRegisterForm" action="{{ route('register.with.token') }}" method="POST" novalidate>
                    @csrf

                    <div class="mb-4">
                        <label class="visually-hidden" for="register-identity">شماره موبایل یا پست الکترونیک</label>
                        <input class="form-control auth-input @error('username') is-invalid @enderror"
                               id="register-identity"
                               name="username"
                               type="text"
                               autocomplete="username"
                               value="{{ $authTab === 'register' ? old('username') : '' }}"
                               placeholder="شماره موبایل یا پست الکترونیک"
                               required>
                        <div class="invalid-feedback">
                            @error('username')
                            {{ $message }}
                            @else
                                لطفاً شماره موبایل یا پست الکترونیک را وارد کنید.
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end mb-4">
                        <div class="form-check d-flex align-items-center gap-2">
                            <input class="form-check-input m-0" id="register-remember" type="checkbox">
                            <label class="form-check-label" for="register-remember">مرا به خاطر بسپار</label>
                        </div>
                    </div>

                    <button class="btn continue-btn w-100 d-flex align-items-center justify-content-center gap-2" type="submit">
                        <img class="dark-asset" src="{{ asset('assets/img/arrow-right.svg') }}" alt="">
                        <img class="light-asset" src="{{ asset('assets/img/arrow-right-light.svg') }}" alt="">
                        <span>ثبت نام</span>
                    </button>
                </form>
            </div>

            @if($showGoogle || $showFacebook || $showDiscord)
                <div class="soft-divider"></div>

                <div class="other-login text-center">
                    <button class="other-login-label btn p-0 d-inline-flex align-items-center gap-1" type="button" aria-expanded="true">
                        <span>ورود از طریق</span>
                        <img class="dark-asset" src="{{ asset('assets/img/arrow-down.svg') }}" alt="">
                        <img class="light-asset" src="{{ asset('assets/img/arrow-down-light.svg') }}" alt="">
                    </button>

                    <div class="social-login-list d-flex flex-wrap justify-content-center gap-2">
                        @if($showGoogle)
                            <a class="social-login-btn google-login d-flex align-items-center justify-content-center" href="{{ route('login.google') }}" title="ورود از طریق گوگل">
                                <img src="{{ asset("assets/img/Google_'G'_Logo.png") }}" alt="Google">
                                <span>گوگل</span>
                            </a>
                        @endif
                        @if($showFacebook)
                            <a class="social-login-btn facebook-login d-flex align-items-center justify-content-center" href="{{ route('login.facebook') }}" title="ورود از طریق فیس بوک">
                                <img src="{{ asset('assets/img/facebook-logo.png') }}" alt="Facebook">
                                <span>فیس بوک</span>
                            </a>
                        @endif
                        @if($showDiscord)
                            <a class="social-login-btn discord-login d-flex align-items-center justify-content-center" href="{{ route('login.discord') }}" title="ورود از طریق دیسکورد">
                                <img class="dark-asset" src="{{ asset('assets/img/discord.svg') }}" alt="Discord">
                                <img class="light-asset" src="{{ asset('assets/img/discord-light.svg') }}" alt="Discord">
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    </main>
@endsection

@section('script')
    @if(session('error'))
        <script>
            Toast.fire({
                position: 'top-end',
                icon: 'warning',
                title: '{{ session('error') }}',
                timer: 5000
            })
        </script>
    @elseif($errors->any())
        <script>
            Toast.fire({
                position: 'top-end',
                icon: 'error',
                title: '{{ $errors->first() }}',
                timer: 5000
            })
        </script>
    @endif

    <script>
        $(function () {
            const authTabTriggers = $("[data-auth-tab-trigger]");
            const authTabPanels = $("[data-auth-tab-panel]");
            const authModeLabel = $(".auth-mode-label");

            function setAuthTab(tab) {
                const isRegister = tab === "register";

                authTabTriggers.each(function () {
                    const trigger = $(this);
                    const isActive = trigger.data("auth-tab-trigger") === tab;
                    trigger.toggleClass("active", isActive).attr("aria-selected", isActive ? "true" : "false");
                });

                authTabPanels.each(function () {
                    const panel = $(this);
                    const isActive = panel.data("auth-tab-panel") === tab;
                    panel.toggleClass("active", isActive).prop("hidden", !isActive);
                });

                authModeLabel.text(isRegister ? "عضویت" : "ورود");

                const nextUrl = new URL(window.location.href);
                nextUrl.searchParams.set("tab", tab);
                window.history.replaceState({}, "", nextUrl.toString());
            }

            if (new URLSearchParams(window.location.search).get("theme") === "light") {
                $("body").addClass("theme-light");
                $(".sun").removeClass("active");
                $(".moon").addClass("active");
            }

            $(".theme-switch, .mobile-menu").on("click", function () {
                const light = $("body").toggleClass("theme-light").hasClass("theme-light");
                $(".sun").toggleClass("active", !light);
                $(".moon").toggleClass("active", light);
            });

            $(".other-login-label").on("click", function () {
                const button = $(this);
                $(".social-login-list").stop(true, true).slideToggle(180, function () {
                    const expanded = $(this).is(":visible");
                    button.toggleClass("collapsed", !expanded).attr("aria-expanded", expanded);
                });
            });

            authTabTriggers.on("click", function () {
                setAuthTab($(this).data("auth-tab-trigger"));
            });

            $("#authLoginForm, #authRegisterForm").on("submit", function (event) {
                const form = this;
                const submitButton = $(form).find(".continue-btn");
                form.classList.add("was-validated");

                if (!form.checkValidity()) {
                    event.preventDefault();
                    return;
                }

                submitButton.find("span").text(form.id === "authRegisterForm" ? "در حال ثبت نام..." : "در حال بررسی...");
                submitButton.prop("disabled", true);
            });
        });
    </script>
@endsection
