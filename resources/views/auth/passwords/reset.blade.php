@extends('auth.layouts.master')
@section('title','تغییر رمز عبور')

@section('content')
    <div class="login">
        <figure class="bg-login">
            <img src="{{asset('assets/img/bg1.png')}}">
        </figure>
        <div class="login__content-right">
            <div class="login__content-right-header">
	   <span>
	    	<i class="icon-user"></i>
		    تغییر رمز عبور
	      </span>
                <a href="{{route('home')}}" title="برگشت به سايت">
                    بازگشت به سایت
                    <i class="icon-arr-left-bold"></i>
                </a>

            </div>
            <form action="{{route('password.update')}}" method="POST" class="form-login">
                @csrf
                <input type="hidden" name="token" value="{{$token}}">
                <input type="hidden" name="user_id" value="{{$user_id}}">
                <span>
                    <input name="password" type="password" placeholder="پسورد" class="pass-user">
                    <i class="icon-eye-off show-pass"></i>
                </span>
                <span>
                    <input name="password_confirmation" type="password" placeholder="تکرار پسورد">
                </span>
                <div class="login__btn-buttom-login">
                    <a href="{{route('login')}}" title="ورود به حساب کاربری">
                        <em>
                            حساب کاربری دارم
                        </em>
                        ورود به حساب کاربری
                    </a>
                    <button type="submit">
                        تغییر رمز عبور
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
    @if(session('status'))
        <script>
            Toast.fire({
                position: 'top-end',
                icon: 'success',
                title: '{{session('status')}}',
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
