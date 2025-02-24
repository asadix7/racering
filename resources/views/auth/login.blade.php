@extends('auth.layouts.master')
@include('frontend.layouts.header')

@section('title','ورود به حساب کاربری')
@section('content')
    <div class="login">
        <figure class="bg-login">
            <img src="{{asset('assets/img/bg1.png')}}">
        </figure>
        <div class="login__content">
            <div class="row">
                <div class="col-xl-12 col-lg-12  col-24 order-xl-0 order-lg-0 order-1">
                    <div class="login__content-right login__content-right--voreod">
                        <div class="login__content-right-header">
	   <span>
	    	<i class="icon-user"></i>
		  ورود
	      </span>
                            <a href="{{route('home')}}" title="برگشت به سايت">
                                بازگشت به سایت
                                <i class="icon-arr-left-bold"></i>
                            </a>
                        </div>
                        <form action="{{route('login')}}" method="POST" class="form-login">
                            @CSRF
                            <span>
							<input name="username" value="{{old('username')}}" type="text"
                                   placeholder="نام کاربری ، ایمیل و یا شماره تلفن">
						</span>
                            <ul class="forget-the-password">
                                <li>
                                    <input name="remember" id="c1" type="checkbox">
                                    <label for="c1">مرا به خاطر بسپار</label>
                                </li>
                                <li><a href="{{route('password.request')}}" title="رمز عبور را فراموش کرده ام">رمز
                                        عبور فراموش کردم</a></li>
                            </ul>
                            <div class="login__btn-buttom-login login__btn-buttom-login--btn-rejister">
                                <a href="{{route('register')}}" title="ثبت نام">
                                    <em>
                                        حساب کاربری ندارم
                                    </em>
                                    ثبت نام
                                </a>
                                <button type="submit">
                                    ورود
                                    <i class="icon-arr-left-bold"></i>
                                </button>
                            </div>
                            <div class="login__content-right-footer">
                                <h2> ورود از طریق</h2>
                                <div class="login__content-right-footer-btn">
                                    @if(\App\Models\Options::where('key','loginWithGoogle')->first()->value == 1)
                                        <a href="{{route('login.google')}}" title="ورود از طریق گوگل">
                                            گوگل
                                            <img src="{{asset("assets/img/Google_'G'_Logo.png")}}">
                                        </a>
                                    @endif
                                    @if(\App\Models\Options::where('key','loginWithFacebook')->first()->value == 1)
                                        <a href="{{route('login.facebook')}}" title="ورود از طریق فیس بوک">
                                            فیس بوک
                                            <img src="{{asset("assets/img/facebook-logo.png")}}">
                                        </a>
                                    @endif
                                    @if(\App\Models\Options::where('key','loginWithDiscord')->first()->value == 1)
                                        <a href="{{route('login.discord')}}" title="ورود از طریق دیسکورد">
                                            دیسکورد
                                            <img src="{{asset('assets/img/discord-logo.png')}}">
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-xl-12 col-lg-12 col-24 order-xl-1 order-lg-1 order-0">
                    <div class="login__content-left">
                        <figure>
                            <img src="{{asset('assets/img/game-pic-login.png')}}">
                        </figure>
                        <div class="login__content-left-header">
                            <h2>ایجاد مسابقه</h2>
                            <span>با داشتن حساب کاربری امکانات زیادی خواهید داشت</span>
                        </div>
                        <div class="login__content-left-tab-content">
                            <div data-tabindex="popular">
                                <ul class="tab-title tab-title-login ">
                                    <li data-tab="apps" class="active" data-parent="popular">
                                        <i class="icon-cup active"></i>
                                    </li>
                                    <li data-tab="apps1" data-parent="popular">
                                        <i class="icon-setting"></i>
                                    </li>
                                    <li data-tab="apps2" data-parent="popular">
                                        <i class=" icon-help"></i>
                                    </li>
                                    <li data-tab="apps3" data-parent="popular">
                                        <i class=" icon-user1"></i>
                                    </li>
                                    <li data-tab="apps4" data-parent="popular">
                                        <i class=" icon-heart1"></i>
                                    </li>
                                    <li data-tab="apps5" data-parent="popular">
                                        <i class=" icon-star"></i>
                                    </li>
                                    <li data-tab="apps6" data-parent="popular">
                                        <i class="icon-back-to-prev-head"></i>
                                    </li>
                                    <li data-tab="apps7" data-parent="popular">
                                        <i class="icon-chart"></i>
                                    </li>
                                    <li data-tab="apps8" data-parent="popular">
                                        <i class="icon-message2"></i>
                                    </li>
                                    <li data-tab="apps9" data-parent="popular">
                                        <i class="icon-windows"></i>
                                    </li>
                                </ul>
                                <div class="tab-content tab-content-login">
                                    <div data-tabc="apps" data-parent="popular">
                                        <p>
                                            با ثبت نام در سایت، همه
                                            <a target="_blank" href="{{route('rules')}}" >قوانین و شرایط</a>
                                            آتوریت را می‌پذیرم.
                                            نمایش داده شود.

                                        </p>
                                    </div>
                                    <div data-tabc="apps1" data-parent="popular">
                                        <p>
                                            با ثبت نام در سایت، همه
                                            <a target="_blank" href="{{route('rules')}}" >قوانین و شرایط</a>
                                            آتوریت را می‌پذیرم.
                                            نمایش داده شود.

                                        </p>
                                    </div>
                                    <div data-tabc="apps2" data-parent="popular">
                                        <p>
                                            با ثبت نام در سایت، همه
                                            <a target="_blank" href="{{route('rules')}}" >قوانین و شرایط</a>
                                            آتوریت را می‌پذیرم.
                                            نمایش داده شود.

                                        </p>
                                    </div>
                                    <div data-tabc="apps3" data-parent="popular">
                                        <p>
                                            با ثبت نام در سایت، همه
                                            <a target="_blank" href="{{route('rules')}}" >قوانین و شرایط</a>
                                            آتوریت را می‌پذیرم.
                                            نمایش داده شود.

                                        </p>
                                    </div>
                                    <div data-tabc="apps4" data-parent="popular">
                                        <p>
                                            با ثبت نام در سایت، همه
                                            <a target="_blank" href="{{route('rules')}}" >قوانین و شرایط</a>
                                            آتوریت را می‌پذیرم.
                                            نمایش داده شود.

                                        </p>
                                    </div>
                                    <div data-tabc="apps5" data-parent="popular">
                                        <p>
                                            با ثبت نام در سایت، همه
                                            <a target="_blank" href="{{route('rules')}}" >قوانین و شرایط</a>
                                            آتوریت را می‌پذیرم.
                                            نمایش داده شود.

                                        </p>
                                    </div>
                                    <div data-tabc="apps6" data-parent="popular">
                                        <p>
                                            با ثبت نام در سایت، همه
                                            <a target="_blank" href="{{route('rules')}}" >قوانین و شرایط</a>
                                            آتوریت را می‌پذیرم.
                                            نمایش داده شود.

                                        </p>
                                    </div>
                                    <div data-tabc="apps7" data-parent="popular">
                                        <p>
                                            با ثبت نام در سایت، همه
                                            <a target="_blank" href="{{route('rules')}}" >قوانین و شرایط</a>
                                            آتوریت را می‌پذیرم.
                                            نمایش داده شود.

                                        </p>
                                    </div>
                                    <div data-tabc="apps8" data-parent="popular">
                                        <p>
                                            با ثبت نام در سایت، همه
                                            <a target="_blank" href="{{route('rules')}}" >قوانین و شرایط</a>
                                            آتوریت را می‌پذیرم.
                                            نمایش داده شود.

                                        </p>
                                    </div>
                                    <div data-tabc="apps9" data-parent="popular">
                                        <p>
                                            با ثبت نام در سایت، همه
                                            <a target="_blank" href="{{route('rules')}}" >قوانین و شرایط</a>
                                            آتوریت را می‌پذیرم.
                                            نمایش داده شود.

                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
@section('script')
    @if(session('error'))
        <script>
            Toast.fire({
                position: 'top-end',
                icon: 'warning',
                title: '{{session('error')}}',
                timer: 5000
            })
        </script>
    @elseif($errors->any())
        <script>
            Toast.fire({
                position: 'top-end',
                icon: 'error',
                title: '{{$errors->first()}}',
                timer: 5000
            })
        </script>
    @endif
@endsection
