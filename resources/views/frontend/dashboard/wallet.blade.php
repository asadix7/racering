@extends('frontend.dashboard.layouts.master')
@section('title','کیف پول')
@section('content')
    @php
        $smsAmount = $withdrawRequestSessionData['withdraw_value'] ?? false;
        $giftConfirm = !empty($requestGiftWithdrawSessionData);
        $openTab = request('tab') === 'withdraw' ? 'withdraw' : 'charge';
        $defaultAmount = !empty($amount) ? (int) $amount : 100000;
    @endphp

    <div class="ntf-card fin-card wlt" id="wlt">
        <div class="ntf-card__head">
            <h1 class="ntf-card__title">کیف پول</h1>
            <div class="fin-card__tools">
                <a class="fin-btn fin-btn--wallet" href="{{ route('dashboard.WalletTransactions') }}"><span>تراکنش‌های کیف پول</span></a>
                <button type="button" class="fin-btn fin-btn--filled wlt-gift-btn" id="wlt-gift-open"><span>شارژ هدیه</span></button>
            </div>
        </div>

        <div class="wlt-stats">
            <div class="wlt-stat">
                <span class="wlt-stat__icon wlt-stat__icon--balance"></span>
                <div class="wlt-stat__body">
                    <p class="wlt-stat__title">موجودی کیف پول</p>
                    <p class="wlt-stat__value wlt-stat__value--success"><span>{{ number_format($user->wallet) }}</span><em>تومان</em></p>
                </div>
            </div>
            <div class="wlt-stat">
                <span class="wlt-stat__icon wlt-stat__icon--deposit"></span>
                <div class="wlt-stat__body">
                    <p class="wlt-stat__title">مجموع واریزها</p>
                    <p class="wlt-stat__value"><span>{{ number_format($totalDeposits) }}</span><em>تومان</em></p>
                </div>
            </div>
            <div class="wlt-stat">
                <span class="wlt-stat__icon wlt-stat__icon--withdraw"></span>
                <div class="wlt-stat__body">
                    <p class="wlt-stat__title">مجموع برداشت‌ها</p>
                    <p class="wlt-stat__value"><span>{{ number_format($totalWithdrawals) }}</span><em>تومان</em></p>
                </div>
            </div>
            <div class="wlt-stat">
                <span class="wlt-stat__icon wlt-stat__icon--gift"></span>
                <div class="wlt-stat__body">
                    <p class="wlt-stat__title">کیف پول هدیه</p>
                    <p class="wlt-stat__value"><span>{{ number_format($giftWallet) }}</span><em>تومان</em></p>
                </div>
            </div>
        </div>

        <div class="wlt-panel">
            <div class="wlt-ops">
                <div class="wlt-ops__head">
                    <h2 class="wlt-ops__title">عملیات کیف پول</h2>
                    <p class="wlt-ops__hint">یکی از عملیات زیر را انتخاب کنید.</p>
                </div>

                <div class="ntf-switch wlt-switch" role="tablist">
                    <button type="button" class="ntf-switch__item {{ $openTab === 'charge' ? 'is-active' : '' }}" data-mode="charge" role="tab">شارژ کیف پول</button>
                    <button type="button" class="ntf-switch__item {{ $openTab === 'withdraw' ? 'is-active' : '' }}" data-mode="withdraw" role="tab">برداشت از کیف پول</button>
                </div>

                <form class="wlt-form" id="wlt-form" method="POST" action="{{ route('dashboard.payments.check') }}" data-mode="{{ $openTab }}">
                    @csrf
                    <input type="hidden" name="requestAmount" id="wlt-request-amount" value="{{ $defaultAmount }}">

                    <div class="wlt-form__group">
                        <p class="wlt-form__label" id="wlt-presets-label">مبلغ شارژ را انتخاب کنید</p>
                        <div class="wlt-presets" id="wlt-presets">
                            <button type="button" class="wlt-chip is-active" data-amount="100000"><em>تومان</em><strong>100,000</strong></button>
                            <button type="button" class="wlt-chip" data-amount="200000"><em>تومان</em><strong>200,000</strong></button>
                            <button type="button" class="wlt-chip" data-amount="500000"><em>تومان</em><strong>500,000</strong></button>
                            <button type="button" class="wlt-chip wlt-chip--all" data-amount="{{ (int) $user->wallet }}"><strong>تمام موجودی</strong></button>
                        </div>
                    </div>

                    <div class="wlt-form__group">
                        <p class="wlt-form__label">یا مبلغ مورد نظر خود را وارد کنید</p>
                        <div class="wlt-stepper">
                            <button type="button" class="wlt-stepper__btn wlt-stepper__btn--plus" id="wlt-plus" aria-label="افزایش"></button>
                            <label class="wlt-stepper__value">
                                <input type="text" inputmode="numeric" class="wlt-stepper__input input-wallet" id="wlt-amount" value="{{ number_format($defaultAmount) }}" autocomplete="off">
                                <em>تومان</em>
                            </label>
                            <button type="button" class="wlt-stepper__btn wlt-stepper__btn--minus" id="wlt-minus" aria-label="کاهش"></button>
                        </div>
                    </div>

                    {{-- Discount code (charge only) --}}
                    <div class="wlt-discount" id="wlt-discount">
                        @if(!isset($off_code['name']))
                            <button type="button" class="fin-btn wlt-discount__toggle" id="wlt-discount-toggle"><span>کد تخفیف دارم</span></button>
                            <div class="wlt-discount__row" id="wlt-discount-row" hidden>
                                <input type="text" name="offcode" class="wlt-input" placeholder="کد تخفیف را وارد کنید" autocomplete="off">
                                <button type="button" class="wlt-discount__apply" id="codeoff">اعمال</button>
                            </div>
                        @else
                            <div class="wlt-discount__row">
                                <span class="wlt-discount__info">میزان تخفیف <strong>{{ number_format((int) $off_code['value']) }}</strong> تومان</span>
                                <input type="hidden" id="offCode" value="{{ $off_code['name'] }}">
                                <a href="{{ route('dashboard.checkoff.remove') }}" class="wlt-discount__remove">حذف</a>
                            </div>
                        @endif
                    </div>

                    <button type="submit" class="wlt-submit" id="wlt-submit"
                            data-charge-label="پرداخت" data-withdraw-label="برداشت"
                            data-should-pay="{{ (int) ($shouldPay ?? 0) }}">
                        <span class="wlt-submit__label">پرداخت {{ number_format($shouldPay ?: $defaultAmount) }}</span>
                    </button>

                    @if($cashBack)
                        <p class="wlt-cashback" id="wlt-cashback">
                            <span class="wlt-cashback__icon" aria-hidden="true"></span>
                            <span>با شارژ کیف پول، <strong>{{ $cashBack }}٪</strong> مبلغ شارژ به کیف پول شما بازمی‌گردد.</span>
                        </p>
                    @endif
                </form>
            </div>

            <div class="wlt-side">
                <div class="wlt-card">
                    <span class="wlt-card__brand">Atorit<small>Credit Card</small></span>
                    <span class="wlt-card__logo" aria-hidden="true"></span>
                    <span class="wlt-card__name">{{ $user->displayName() }}</span>
                    <span class="wlt-card__id"><small>User ID</small>{{ $user->id }}</span>
                    <span class="wlt-card__balance"><strong>{{ number_format($user->wallet) }}</strong><small>تومان</small></span>
                </div>
                <div class="wlt-giftcard">
                    <span class="wlt-giftcard__icon" aria-hidden="true"></span>
                    <div>
                        <p class="wlt-giftcard__title">کیف پول هدیه</p>
                        <p class="wlt-giftcard__value"><strong>{{ number_format($giftWallet) }}</strong><em>تومان</em></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Withdraw: SMS confirmation --}}
    <div class="support-modal-overlay wlt-modal" id="wlt-sms-modal" aria-hidden="true">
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
                    <p class="wlt-infobox__value"><strong>{{ number_format((int) ($smsAmount ?: 0)) }}</strong><em>تومان</em></p>
                </div>
                <p class="wlt-modal__success">کد تایید برای شماره {{ $user->phone }} پیامک شد</p>
                <div class="wlt-otp" data-otp>
                    <input type="hidden" name="otp" value="">
                    @for($i = 0; $i < 5; $i++)
                        <input type="text" inputmode="numeric" maxlength="1" class="wlt-otp__box" autocomplete="one-time-code" aria-label="رقم {{ $i + 1 }}">
                    @endfor
                </div>
                @if($minutesLeft > 0)
                    <p class="wlt-modal__timer">{{ $minutesLeft }} دقیقه مانده تا انقضای کد</p>
                @endif
                <button type="submit" class="support-form__submit wlt-modal__submit">درخواست تسویه</button>
            </form>
        </div>
    </div>

    {{-- Gift charge: form, then confirm + code --}}
    <div class="support-modal-overlay wlt-modal" id="wlt-gift-modal" aria-hidden="true">
        <div class="support-modal" role="dialog" aria-modal="true">
            <span class="support-modal__handle" aria-hidden="true"></span>
            <div class="support-modal__header">
                <h2 class="support-modal__title">{{ $giftConfirm ? 'تایید اطلاعات و کد تایید' : 'ارسال شارژ هدیه' }}</h2>
                <button type="button" class="support-modal__close" data-close aria-label="بستن"></button>
            </div>
            <form class="support-modal__body" method="POST" action="{{ $sendGiftModalRoute }}">
                @csrf
                <div class="wlt-infobox">
                    <p class="wlt-infobox__label">{{ $giftConfirm ? 'مبلغ وارد شده' : 'مبلغ قابل برداشت' }}</p>
                    <p class="wlt-infobox__value"><strong>{{ number_format($giftConfirm ? (int) ($requestGiftWithdrawSessionData['withdraw_value'] ?? 0) : (int) $user->wallet) }}</strong><em>تومان</em></p>
                </div>

                @if($errors->has('message'))
                    <p class="wlt-modal__error">{{ $errors->first('message') }}</p>
                @endif

                @if($giftConfirm)
                    <input type="hidden" name="receiverID" value="{{ $requestGiftWithdrawSessionData['receiver']->id }}">
                    <dl class="wlt-summary">
                        <div><dt>نام کاربری</dt><dd>{{ $requestGiftWithdrawSessionData['receiver']->username ?? '' }}</dd></div>
                        <div><dt>نام نمایشی</dt><dd>{{ $requestGiftWithdrawSessionData['receiver']->displayName }}</dd></div>
                        <div><dt>مبلغ هدیه</dt><dd>{{ number_format((int) ($requestGiftWithdrawSessionData['withdraw_value'] ?? 0)) }} تومان</dd></div>
                    </dl>
                    <p class="wlt-modal__success">کد تایید برای شماره {{ $user->phone }} پیامک شد</p>
                    <div class="wlt-otp" data-otp>
                        <input type="hidden" name="otp" value="">
                        @for($i = 0; $i < 5; $i++)
                            <input type="text" inputmode="numeric" maxlength="1" class="wlt-otp__box" autocomplete="one-time-code" aria-label="رقم {{ $i + 1 }}">
                        @endfor
                    </div>
                    @if($minutesLeft > 0)
                        <p class="wlt-modal__timer">{{ $minutesLeft }} دقیقه مانده تا انقضای کد</p>
                    @endif
                    <button type="submit" class="support-form__submit wlt-modal__submit">ارسال هدیه</button>
                    <a class="wlt-modal__cancel" href="{{ route('dashboard.payments.cancelWithdraws') }}">انصراف</a>
                @else
                    <label class="wlt-field">
                        <span class="wlt-field__label">نام کاربری گیرنده</span>
                        <input type="text" name="userInfo" class="wlt-input" placeholder="نام کاربری را وارد کنید" autocomplete="off" required>
                    </label>
                    <label class="wlt-field">
                        <span class="wlt-field__label">مبلغ هدیه (تومان)</span>
                        <input type="number" name="requestAmount" class="wlt-input" placeholder="برحسب تومان وارد کنید" min="1" required>
                    </label>
                    <button type="submit" class="support-form__submit wlt-modal__submit">ادامه</button>
                @endif
            </form>
        </div>
    </div>
@endsection
@section('script')
    <script>
        $(function () {
            var $form = $('#wlt-form');
            var $amount = $('#wlt-amount');
            var $request = $('#wlt-request-amount');
            var $submit = $('#wlt-submit');
            var balance = {{ (int) $user->wallet }};
            var step = 50000;

            function digits(value) {
                return parseInt(String(value).replace(/[^0-9۰-۹]/g, '').replace(/[۰-۹]/g, function (d) { return d.charCodeAt(0) - 1776; }), 10) || 0;
            }

            function setAmount(value) {
                value = Math.max(0, value);
                $amount.val(value.toLocaleString('en-US'));
                $request.val(value);
                var mode = $form.attr('data-mode');
                var shouldPay = parseInt($submit.data('should-pay'), 10);
                var shown = mode === 'charge' && shouldPay > 0 ? shouldPay : value;
                $submit.find('.wlt-submit__label').text($submit.data(mode + '-label') + ' ' + shown.toLocaleString('en-US'));
                $('#wlt-presets .wlt-chip').removeClass('is-active').filter(function () {
                    return parseInt($(this).data('amount'), 10) === value;
                }).addClass('is-active');
            }

            function setMode(mode) {
                $form.attr('data-mode', mode);
                $('.wlt-switch .ntf-switch__item').removeClass('is-active').filter('[data-mode=' + mode + ']').addClass('is-active');
                $('#wlt-presets-label').text(mode === 'charge' ? 'مبلغ شارژ را انتخاب کنید' : 'مبلغ را انتخاب کنید');
                $('.wlt-chip--all').toggle(mode === 'withdraw');
                $('#wlt-discount, #wlt-cashback').toggle(mode === 'charge');
                $form.attr('action', mode === 'charge' ? '#' : `{{ route('dashboard.payments.check') }}`);
                setAmount(digits($amount.val()));
            }

            $('.wlt-switch').on('click', '.ntf-switch__item', function () {
                setMode($(this).data('mode'));
            });

            $('#wlt-presets').on('click', '.wlt-chip', function () {
                setAmount(parseInt($(this).data('amount'), 10));
            });

            $('#wlt-plus').on('click', function () { setAmount(digits($amount.val()) + step); });
            $('#wlt-minus').on('click', function () { setAmount(digits($amount.val()) - step); });
            $amount.on('input', function () { setAmount(digits($amount.val())); });

            $('#wlt-discount-toggle').on('click', function () {
                $('#wlt-discount-row').prop('hidden', function (_, hidden) { return !hidden; }).find('input').trigger('focus');
            });

            // Charge goes to the payment gateway; withdraw posts the form (SMS confirmation modal follows)
            $form.on('submit', function (e) {
                if ($form.attr('data-mode') !== 'charge') {
                    if (digits($amount.val()) <= 0) {
                        e.preventDefault();
                        showDashToast('error', 'مبلغ را وارد کنید');
                    }
                    return;
                }
                e.preventDefault();
                $.ajax({
                    url: `{{ route('api.pay') }}`,
                    type: 'POST',
                    data: {
                        amount: digits($amount.val()),
                        coupon: $('#offCode').val()
                    },
                    beforeSend: function () {
                        showDashToast('info', 'انتقال به درگاه پرداخت ...');
                    },
                    success: function (response) {
                        if (response.ok) {
                            showDashToast('success', response.msg || 'در حال انتقال ...');
                            window.location.href = response.result.action;
                        } else {
                            showDashToast('error', response.hasOwnProperty('error') ? response.error : response.msg);
                        }
                    },
                    error: function () {
                        showDashToast('error', 'مشکلی در انتقال به درگاه رخ داد');
                    }
                });
            });

            // Discount code
            function applyCode(e) {
                e.preventDefault();
                var code = $('input[name="offcode"]').val();
                if (!code) return;
                $.ajax({
                    url: `{{ route('dashboard.checkoff') }}`,
                    type: 'GET',
                    data: {name: code, amount: digits($amount.val())},
                    success: function (response) {
                        if (response.ok) {
                            showDashToast('success', response.msg);
                            window.location.replace(window.location.pathname + '?code=' + encodeURIComponent(code));
                        } else {
                            showDashToast('error', response.msg);
                        }
                    },
                    error: function () {
                        showDashToast('error', 'خطا در ثبت درخواست');
                    }
                });
            }
            $('#codeoff').on('click', applyCode);
            $('input[name="offcode"]').on('keypress', function (e) {
                if (e.which === 13) applyCode(e);
            });

            // Modals
            function openModal($modal) {
                $modal.addClass('is-visible').attr('aria-hidden', 'false');
                $('body').addClass('support-modal-open');
                requestAnimationFrame(function () { $modal.addClass('show'); });
                $modal.find('.wlt-otp__box').first().trigger('focus');
            }

            function closeModal($modal) {
                $modal.removeClass('show').attr('aria-hidden', 'true');
                setTimeout(function () {
                    $modal.removeClass('is-visible');
                    $('body').removeClass('support-modal-open');
                }, 200);
            }

            $('#wlt-gift-open').on('click', function () { openModal($('#wlt-gift-modal')); });
            $('.wlt-modal').on('click', '[data-close]', function () { closeModal($(this).closest('.wlt-modal')); })
                .on('mousedown', function (e) { if (e.target === this) closeModal($(this)); });
            $(document).on('keydown', function (e) {
                if (e.key === 'Escape') closeModal($('.wlt-modal.is-visible'));
            });

            // OTP boxes → single `otp` value
            $('[data-otp]').each(function () {
                var $wrap = $(this);
                var $boxes = $wrap.find('.wlt-otp__box');
                var $hidden = $wrap.find('input[name=otp]');

                function sync() {
                    $hidden.val($boxes.map(function () { return this.value; }).get().join(''));
                }

                $boxes.on('input', function () {
                    this.value = this.value.replace(/\D/g, '').slice(-1);
                    sync();
                    if (this.value) $boxes.eq($boxes.index(this) + 1).trigger('focus');
                }).on('keydown', function (e) {
                    if (e.key === 'Backspace' && !this.value) $boxes.eq($boxes.index(this) - 1).trigger('focus');
                }).on('paste', function (e) {
                    var text = (e.originalEvent.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
                    if (!text) return;
                    e.preventDefault();
                    $boxes.each(function (i) { this.value = text[i] || ''; });
                    sync();
                });
            });

            setMode($form.attr('data-mode'));
            setAmount(digits($amount.val()));

            @if($giftConfirm)
                openModal($('#wlt-gift-modal'));
            @elseif($smsAmount)
                openModal($('#wlt-sms-modal'));
            @endif

            @if($errors->any())
                showDashToast('error', @json($errors->first()));
            @endif

            @if(Session::has('success'))
                showDashToast('success', @json(session('success')));
            @endif
            @if(Session::has('error'))
                showDashToast('error', @json(session('error')));
            @endif
        });
    </script>
@endsection
