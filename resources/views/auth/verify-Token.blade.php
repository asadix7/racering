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
           @if(session('requiresCaptcha') || \Illuminate\Support\Facades\RateLimiter::attempts('login.attempts.' . request()->ip()) >= 3)
               <div class="mt-4">
            <label>لطفا کپچا را وارد کنید</label>
            <img src="{{ captcha_src() }}" alt="captcha">
            <input type="text" name="captcha" required>

            @error('captcha')
                <span class="text-red-500">{{ $message }}</span>
            @enderror
        </div>
           @endif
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
                    <div class="number-login-code__right">
                        <em>
                            @if($device == 'phone')
                                کد تایید برای شماره موبایل
                                <ins style="direction: ltr;display: inline-flex;">{{censorText($receiver)}}</ins>
                            @else
                                کد تایید برای ایمیل
                                <ins style="direction: ltr;display: inline-flex;">{{censorText($receiver)}}</ins>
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
                        <br>

                        <a id="resend-code" style="display: none" href="{{url('WithToken?username='.$receiver)}}">ارسال مجدد</a>
                    </div>
                </div>
                <div class="long-code">
                <span>
                    <input class="sms-code-input" type="text" name="otp[3]" placeholder="-" oninput="this.value = this.value.replace(/[^0-9]/g, '');" maxlength="1" tabindex="4" autocomplete="one-time-code" required>
                </span>
                    <span>
                    <input class="sms-code-input" type="text" name="otp[2]" placeholder="-" oninput="this.value = this.value.replace(/[^0-9]/g, '');" maxlength="1" tabindex="3" autocomplete="one-time-code" required>
                </span>
                    <span>
                    <input class="sms-code-input" type="text" name="otp[1]" placeholder="-" oninput="this.value = this.value.replace(/[^0-9]/g, '');" maxlength="1" tabindex="2" autocomplete="one-time-code" required>
                </span>
                    <span>
                    <input class="sms-code-input" type="text" name="otp[0]" placeholder="-" oninput="this.value = this.value.replace(/[^0-9]/g, '');" maxlength="1" tabindex="1" autocomplete="one-time-code" required>
                </span>
                    <input type="hidden" value="{{ $request_for }}" name="request_for">
                </div>
                <input type="hidden" name="redirect" value="{{request()->redirect}}">
                <div class="login__btn-buttom-login login__btn-buttom-login--btn-login-code">


                    <a href="{{route('register')}}"
                       title="تغییر شماره همراه"><em>تغییر اطلاعات</em>بازگشت</a>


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
        Toast.fire({
            position:'top-end',
            icon: 'success',
            title: '{{__('auth.otp_sent')}}',
            timer: 5000
        })
        @if($errors[0]!=null)
        Toast.fire({
            position:'top-end',
            icon: 'error',
            title: '{{$errors[0]}}',
            timer: 5000
        })
        @endif
        $(document).ready(function () {
            const $inputs = $('.sms-code-input');

            // Handle backspace
            $inputs.on('keydown', function (e) {
                const $this = $(this);
                const index = $inputs.index($this);
                if ($this.val().length === 1 && index < $inputs.length - 1) {
                    $inputs.eq(index - 1).focus();
                }
                if (e.key === 'Backspace' && !$this.val() && index > 0) {
                    $inputs.eq(index + 1).focus();
                }
            });


            // // Handle paste
            // $inputs.on('paste', function (e) {
            //     e.preventDefault();
            //     const index = $inputs.index($(this));
            //     const pasteData = (e.originalEvent.clipboardData.getData('text') || '').replace(/\D/g, '');
            //     if (pasteData.length) {
            //         // Fill inputs in reverse order to match otp[0] to otp[3]
            //         for (let i = 0; i < pasteData.length && index + i < $inputs.length; i++) {
            //             $inputs.eq(index - i).val(pasteData[pasteData.length - 1 - i]);
            //             if (index - i < $inputs.length - 1) {
            //                 $inputs.eq(index - i + 1).focus();
            //             }
            //         }
            //     }
            // });

            // Web OTP API for auto-import from SMS
            if ('OTPCredential' in window) {
                console.log('Web OTP API is supported');
                const ac = new AbortController();
                navigator.credentials.get({
                    otp: { transport: ['sms'] },
                    signal: ac.signal
                }).then(otp => {
                    console.log('Web OTP Success: Code =', otp.code);
                    const code = otp.code;
                    if (code) {
                        // Fill inputs in reverse order to match otp[0] to otp[3]
                        const codeArray = code.split('').reverse();
                        codeArray.forEach((char, i) => {
                            if (i < $inputs.length) {
                                $inputs.eq(i).val(char);
                            }
                        });
                        ac.abort();
                        // Optionally auto-submit the form
                        // $('.form-login').submit();
                    }
                }).catch(err => {
                    console.error('Web OTP Error:', err.message);
                    ac.abort();
                });
            
                // Abort after 3 minutes
                setTimeout(() => {
                    console.log('Web OTP listener timed out');
                    ac.abort();
                }, 3 * 60 * 1000);
            } else {
                console.log('Web OTP API is not supported in this browser');
            }
        });
    </script>
@endsection
