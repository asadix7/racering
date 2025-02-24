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
		             کد را برای شماره  زیر ارسال کنید
	      </span>
                <a href="{{route('home')}}" title="برگشت به سايت">
                    بازگشت به سایت
                    <i class="icon-arr-left-bold"></i>
                </a>
            </div>

            <form method="post" class="form-login"

                  @if(isset($form_address))
                  action="{{ $form_address }}"
                  @else
                  action="{{route("register.confirm.token")}}"
                    @endif

            >


                @csrf

                <div class="number-login-code">
                    <div style="direction: ltr" class="number-login-code__right">
                        <strong >
                            +98 {{$sender_number}}
                        </strong>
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
                <div class="long-code" style="direction: ltr;">
                    <span>
                        <input type="text" name="otp[3]" placeholder="-" readonly value="@php echo substr($token,0,1);   @endphp" maxlength="1" tabindex="4">
                    </span>
                    <span>
                        <input type="text" name="otp[2]" placeholder="-" readonly value="@php echo substr($token,1,1);   @endphp" maxlength="1" tabindex="3">
                    </span>
                    <span>
                         <input type="text" name="otp[1]" placeholder="-" readonly value="@php echo substr($token,2,1);   @endphp" maxlength="1" tabindex="2">
                    </span>
                    <span>
                        <input type="text" name="otp[0]" placeholder="-" readonly value="@php echo substr($token,3,1);   @endphp" maxlength="1" tabindex="1">
                    </span>
                    <input type="hidden" value="{{$request_for}}" name="request_for" >


                </div>

                <div class="login__btn-buttom-login login__btn-buttom-login--btn-login-code">


                    <a href="{{route('register')}}"
                       title="تغییر شماره همراه"><em>تغییر اطلاعات</em>بازگشت</a>

                    <button id="submit_btn" type="submit">
                        ارسال شد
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
        Toast.fire({
            position:'top-end',
            icon: 'success',
            title: 'کد را برای ما ارسال کنید',
            timer: 5000
        })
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
