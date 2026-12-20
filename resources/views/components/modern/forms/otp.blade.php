@props(['id', 'label' => 'کد شش‌رقمی', 'error' => null])
<x-modern.forms.input name="code" :id="$id" :label="$label" :error="$error" required dir="ltr" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" class="ui-otp" hint="کد پیامکی را با ارقام انگلیسی وارد کنید." />
