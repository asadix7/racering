@extends('auth.layouts.master')
@section('title','کد تایید')
@section('content')
<div class="login">
    <figure class="bg-login">
        <img src="{{asset('assets/img/bg1.png')}}">
    </figure>
    <div class="login__content-right">
        <div class="login__content-right-header">
	   <span>
	    	<i class="icon-user"></i>
		    @if(request()->get('confirmWith') == 'password')
               رمز عبور را وارد نمایید
           @else
               کد تایید را وارد نمایید
           @endif
	      </span>
            <a href="{{route('home')}}" title="برگشت به سايت">
                بازگشت به سایت
                <i class="icon-arr-left-bold"></i>
            </a>
        </div>
        <form method="post" class="form-login">
            @csrf
            @if(request()->get('confirmWith') == 'password')
                <span>
                    <input name="password" type="password" placeholder="پسورد" class="pass-user">
                    <i style="padding-right: 15px" class="icon-eye-off show-pass"></i>
                </span>
            @else
                <div class="number-login-code">
                    <div class="number-login-code__right">
                        <em>
                            @if(request()->get('device') == 'phone')
                                کد تایید برای شماره موبایل
                                <ins style="direction: ltr;display: inline-flex;">{{censorText($user->phone)}}</ins>
                            @else
                                کد تایید برای ایمیل
                                <ins style="direction: ltr;display: inline-flex;">{{censorText($user->email)}}</ins>
                            @endif
                        </em>
                    </div>
                    <div class="number-login-code__left">
                        @if(request()->get('device') == 'phone' && !is_null($user->email))
                            <a href="{{route('login.confirm',['confirmWith' => 'otp','device' => 'email'])}}" title="ارسال کد به ایمیل">ارسال کد به ایمیل</a>
                        @elseif(request()->get('device') == 'email' && !is_null($user->phone))
                            <a href="{{route('login.confirm',['confirmWith' => 'otp','device' => 'phone'])}}" title="ارسال کد به شماره موبایل">ارسال کد به شماره موبایل</a>
                        @endif
                            <em class="time" countdown="{{$countdown}}">{{gmdate("i:s", $countdown)}}</em>
                    </div>
                </div>
                <div class="long-code">
                    <span>
                        <input type="text" name="otp[3]" placeholder="-" oninput="this.value = this.value.replace(/[^0-9]/g, '');" maxlength="1" tabindex="4">
                    </span>
                    <span>
                        <input type="text" name="otp[2]" placeholder="-" oninput="this.value = this.value.replace(/[^0-9]/g, '');" maxlength="1" tabindex="3">
                    </span>
                    <span>
                         <input type="text" name="otp[1]" placeholder="-" oninput="this.value = this.value.replace(/[^0-9]/g, '');" maxlength="1" tabindex="2">
                    </span>
                    <span>
                        <input type="text" name="otp[0]" placeholder="-" oninput="this.value = this.value.replace(/[^0-9]/g, '');" maxlength="1" tabindex="1">
                    </span>
                </div>
            @endif
            <div class="login__btn-buttom-login login__btn-buttom-login--btn-login-code">
                @if(request()->get('confirmWith') == 'password')
                    <a href="{{route('password.request')}}" title="ورود با کد یکبار مصرف"><em>پسورد خاطرم نیست</em>ورود با کد تایید</a>
                @else
                    <a href="{{route('login.confirm',['confirmWith' => 'password'])}}" title="ورود با رمز عبور"><em>پسورد خاطرم هست</em>ورود با رمز</a>
                @endif
                <button type="submit">
                    ادامه
                    <i class="icon-arr-left-bold"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="footer-login">
    <div class="header-bottom__slider-feature">
        <span class="header-bottom__slider-feature-text header-bottom__slider-feature-text--feature-text-login">در {{config('app.name')}} می توانیم :</span>
        <div class="swiper header-bottom__slider-feature-main header-bottom__slider-feature-main--feature-main-login">
            <div class="swiper-wrapper">
                @foreach(config('app.theme.weCan') as $text)
                    <div class="swiper-slide">{{$text}}</div>
                @endforeach
            </div>
            <div class="swiper-pagination"></div>
        </div>
    </div>
</div>
@endsection
@section('script')
        <script>
            @if(isset($otp_sent))
            Toast.fire({
                position:'top-end',
                icon: 'success',
                title: '{{__('auth.otp_sent')}}',
                timer: 5000
            })
            @endif
            @if($errors->any())
            Toast.fire({
                position:'top-end',
                icon: 'error',
                title: '{{$errors->first()}}',
                timer: 5000
            })
            @endif
        </script>

@endsection
