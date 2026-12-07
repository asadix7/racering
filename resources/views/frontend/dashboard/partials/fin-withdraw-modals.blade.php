{{-- Withdraw (درخواست تسویه): amount step + SMS confirmation step. Figma 3875:100894 --}}
@php
    $finOtp = Session::get(\App\Services\OTPService::OTP_TOKEN_SESSION_NAME);
    $finOtpSeconds = $finOtp ? max(0, (int) now()->diffInSeconds(\Illuminate\Support\Carbon::parse($finOtp['exp_time']), false)) : 0;
    $finSmsAmount = $finOtpSeconds > 0 && ($finOtp['create_for'] ?? null) == \App\Services\OTPService::request_for_withdraw
        ? (int) ($finOtp['withdraw_value'] ?? 0) : 0;
@endphp

@if(!empty($withdrawForm))
    <div class="support-modal-overlay wlt-modal" id="wlt-withdraw-modal" aria-hidden="true">
        <div class="support-modal" role="dialog" aria-modal="true">
            <span class="support-modal__handle" aria-hidden="true"></span>
            <div class="support-modal__header">
                <h2 class="support-modal__title">درخواست تسویه جدید</h2>
                <button type="button" class="support-modal__close" data-close aria-label="بستن"></button>
            </div>
            <form class="support-modal__body" method="POST" action="{{ route('dashboard.payments.check') }}" data-amount-form>
                @csrf
                <div class="wlt-infobox">
                    <p class="wlt-infobox__label">مبلغ قابل برداشت</p>
                    <p class="wlt-infobox__value"><strong>{{ number_format((int) $user->wallet) }}</strong><em>تومان</em></p>
                </div>
                <p class="wlt-modal__subtitle">مبلغ درخواستی خود را وارد کنید</p>
                <div class="wlt-modal__group">
                    <label class="wlt-field">
                        <span class="wlt-field__label">مبلغ درخواستی (تومان)</span>
                        <input type="text" inputmode="numeric" name="requestAmount" class="wlt-input" value="{{ old('requestAmount') }}" autocomplete="off" required>
                    </label>
                    @if($errors->any())
                        <p class="wlt-modal__note wlt-modal__note--error">{{ $errors->first() }}</p>
                    @else
                        <p class="wlt-modal__note">مبلغ درخواستی باید کمتر از مبلغ قابل برداشت باشد</p>
                    @endif
                </div>
                <button type="submit" class="support-form__submit wlt-modal__submit">ادامه</button>
            </form>
        </div>
    </div>
@endif

<div class="support-modal-overlay wlt-modal" id="wlt-sms-modal" aria-hidden="true" data-open="{{ $finSmsAmount ? 1 : 0 }}">
    <div class="support-modal" role="dialog" aria-modal="true">
        <span class="support-modal__handle" aria-hidden="true"></span>
        <div class="support-modal__header">
            <h2 class="support-modal__title">ثبت پیامک دریافتی برای درخواست واریزی</h2>
            <button type="button" class="support-modal__close" data-close aria-label="بستن"></button>
        </div>
        <form class="support-modal__body" method="POST" action="{{ route('dashboard.payments.check.otp') }}">
            @csrf
            <div class="wlt-infobox">
                <p class="wlt-infobox__label">مبلغ وارد شده</p>
                <p class="wlt-infobox__value"><strong>{{ number_format($finSmsAmount) }}</strong><em>تومان</em></p>
            </div>
            <p class="wlt-modal__success">کد تایید برای شماره {{ $user->phone }} پیامک شد</p>
            @include('frontend.dashboard.partials.fin-otp', ['seconds' => $finOtpSeconds])
            <button type="submit" class="support-form__submit wlt-modal__submit">درخواست تسویه</button>
        </form>
    </div>
</div>
