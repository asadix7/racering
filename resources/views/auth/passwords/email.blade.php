@extends('auth.layouts.master')
@section('title','بازیابی رمز عبور')
@section('content')

    <div class="login">
        <figure class="bg-login">
            <img src="{{asset('assets/img/bg1.png')}}">
        </figure>
        <div class="login__content-right">
            <div class="login__content-right-header">
	   <span>
	    	<i class="icon-user"></i>
		    درخواست بازیابی رمز عبور
	      </span>
                <a href="{{route('home')}}" title="برگشت به سايت">
                    بازگشت به سایت
                    <i class="icon-arr-left-bold"></i>
                </a>

            </div>
            <form action="{{route('password.email')}}" method="POST" class="form-login">
                @csrf
						<span class="title-forget-pass">
							<input name="email_phone" type="text" placeholder="شماره همراه و یا ایمیل خود را وارد نمایید">
						</span>
                <div class="login__btn-buttom-login">
                    <a href="{{route('login')}}" title="ورود به حساب کاربری">
                        <em>
                            حساب کاربری دارم
                        </em>
                        ورود به حساب کاربری
                    </a>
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
    @if(session('error'))
        <script>
            Toast.fire({
                position:'top-end',
                icon: 'success',
                title: '{{session('error')}}',
                timer: 5000
            })
        </script>
    @elseif($errors->count() > 0)
        <script>
            Toast.fire({
                position:'top-end',
                icon: 'error',
                title: '{{$errors->first()}}',
                timer: 5000
            })
        </script>
    @endif
@endsection
