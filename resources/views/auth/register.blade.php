@extends('auth.layouts.master')
@include('frontend.layouts.header')

@section('title','ثبت نام')
@section('content')

    <div class="login">
        <figure class="bg-login">
            <img src="{{asset('assets/img/bg1.png')}}">
        </figure>
        <div class="login__content-right">
            <div class="login__content-right-header">
	   <span>
	    	<i class="icon-user"></i>
		     ثبت نام با شماره موبایل
	      </span>
                <a href="{{route('home')}}" title="برگشت به سايت">
                    بازگشت به سایت
                    <i class="icon-arr-left-bold"></i>
                </a>

            </div>
            <form action="{{route('register.with.token')}}" method="POST" class="form-login">
                @csrf
                <span class="title-forget-pass">
							<input name="username" type="text" placeholder="شماره همراه و یا ایمیل خود را وارد نمایید">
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
@endsection
@section('script')
    @if(session('error'))
        <script>
            Toast.fire({
                position:'top-end',
                icon: 'warning',
                title: '{{session('error')}}',
                timer: 5000
            })
        </script>
    @elseif($errors->any())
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
