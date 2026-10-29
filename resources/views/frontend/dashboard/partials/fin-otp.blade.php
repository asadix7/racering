{{-- 4 OTP boxes → hidden `otp`, plus the resend countdown ("۰۱:۲۶ مانده تا دریافت مجدد کد") --}}
<div class="wlt-otp" data-otp>
    <input type="hidden" name="otp" value="">
    @for($i = 0; $i < 4; $i++)
        <input type="text" inputmode="numeric" maxlength="1" class="wlt-otp__box" autocomplete="one-time-code" aria-label="رقم {{ $i + 1 }}">
    @endfor
</div>
@error('otp')
    <p class="wlt-otp__error">{{ $message }}</p>
@enderror
<p class="wlt-modal__timer" data-countdown="{{ (int) $seconds }}">
    <span data-countdown-text></span>
    <a class="wlt-modal__resend" href="{{ route('dashboard.payments.cancelWithdraws') }}" hidden>دریافت مجدد کد</a>
</p>
