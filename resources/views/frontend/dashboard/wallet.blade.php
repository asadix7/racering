@extends('frontend.dashboard.layouts.master')
@section('title','کیف پول')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php
        $giftConfirm = !empty($requestGiftWithdrawSessionData);
        $giftSeconds = $giftConfirm ? max(0, now()->diffInSeconds(\Illuminate\Support\Carbon::parse($requestGiftWithdrawSessionData['exp_time']), false)) : 0;
        $openTab = request('tab') === 'withdraw' ? 'withdraw' : 'charge';
        $defaultAmount = !empty($amount) ? (int) $amount : 100000;
    @endphp

    <div class="ntf-card fin-card wlt" id="wlt">
        <div class="ntf-card__head">
            <h1 class="ntf-card__title">کیف پول</h1>
            <div class="fin-card__tools">
                <a class="fin-btn" href="{{ route('dashboard.checkouts') }}"><span>لیست تسویه ها</span></a>
                <a class="fin-btn fin-btn--wallet fin-btn--mobile" href="{{ route('dashboard.WalletTransactions') }}"><span>تراکنش‌های کیف پول</span></a>
                <button type="button" class="fin-btn fin-btn--filled fin-btn--settle" data-fin-modal="#wlt-withdraw-modal"><span>درخواست تسویه جدید</span></button>
                <a class="fin-btn fin-btn--filled fin-btn--add" href="{{ route('dashboard.wallet', ['tab' => 'charge']) }}"><span>افزایش کیف پول</span></a>
                <button type="button" class="fin-btn fin-btn--filled fin-btn--gift fin-btn--mobile" data-fin-modal="#wlt-gift-modal"><span>شارژ هدیه</span></button>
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

                    {{-- Withdraw only: destination card --}}
                    <div class="wlt-cardno" id="wlt-cardno">
                        <label class="wlt-cardno__label" for="wlt-card-number">انتخاب یا وارد کردن شماره کارت</label>
                        <div class="wlt-cardno__field">
                            <input type="text" inputmode="numeric" name="cardNumber" id="wlt-card-number" class="wlt-cardno__input"
                                   list="wlt-card-list" maxlength="19" autocomplete="off" placeholder="0000-0000-0000-0000"
                                   value="{{ old('cardNumber', $savedCards->first()) }}">
                        </div>
                        <datalist id="wlt-card-list">
                            @foreach($savedCards as $card)
                                <option value="{{ implode('-', str_split($card, 4)) }}"></option>
                            @endforeach
                        </datalist>
                    </div>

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
                    <span class="wlt-card__rings" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                    <span class="wlt-card__texture" aria-hidden="true"></span>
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

    @include('frontend.dashboard.partials.fin-withdraw-modals', ['withdrawForm' => true])

    {{-- Gift charge: form, then confirm + code. Figma 3979:106262 --}}
    <div class="support-modal-overlay wlt-modal" id="wlt-gift-modal" aria-hidden="true">
        <div class="support-modal" role="dialog" aria-modal="true">
            <span class="support-modal__handle" aria-hidden="true"></span>
            <div class="support-modal__header">
                <h2 class="support-modal__title">ارسال شارژ هدیه</h2>
                <button type="button" class="support-modal__close" data-close aria-label="بستن"></button>
            </div>
            <form class="support-modal__body wlt-modal__body--gift" method="POST" action="{{ $sendGiftModalRoute }}" @unless($giftConfirm) data-amount-form @endunless>
                @csrf
                @if($giftConfirm)
                    @php($giftReceiver = $requestGiftWithdrawSessionData['receiver'])
                    <p class="wlt-modal__subtitle">اطلاعات زیر را تایید کنید.</p>
                    <input type="hidden" name="receiverID" value="{{ $giftReceiver->id }}">
                    <dl class="wlt-summary">
                        <div><dt>نام کاربری</dt><dd dir="ltr">{{ '@' . ($giftReceiver->username ?? '') }}</dd></div>
                        <div><dt>مبلغ مورد نظر</dt><dd>{{ number_format((int) ($requestGiftWithdrawSessionData['withdraw_value'] ?? 0)) }}</dd></div>
                        <div><dt>مبلغ قابل برداشت</dt><dd>{{ number_format((int) $user->wallet) }}</dd></div>
                        <div><dt>نام نمایشی</dt><dd>{{ $giftReceiver->displayName }}</dd></div>
                    </dl>
                    <p class="wlt-modal__code">کد تایید برای شماره {{ $user->phone }} پیامک شد</p>
                    @include('frontend.dashboard.partials.fin-otp', ['seconds' => $giftSeconds])
                    <button type="submit" class="support-form__submit wlt-modal__submit">تایید و ارسال هدیه</button>
                @else
                    <p class="wlt-modal__subtitle">نام کاربری گیرنده و مبلغ موردنظر را وارد کنید.</p>
                    <div class="wlt-infobox">
                        <p class="wlt-infobox__label">مبلغ قابل برداشت</p>
                        <p class="wlt-infobox__value"><strong>{{ number_format((int) $user->wallet) }}</strong><em>تومان</em></p>
                    </div>
                    <div class="wlt-modal__group">
                        <div class="wlt-fields">
                            <label class="wlt-field">
                                <span class="wlt-field__label">نام کاربری را وارد کنید</span>
                                <input type="text" name="userInfo" class="wlt-input" value="{{ old('userInfo') }}" autocomplete="off" required>
                            </label>
                            <label class="wlt-field wlt-field--amount">
                                <span class="wlt-field__label">مبلغ مورد نظر (تومان)</span>
                                <input type="text" inputmode="numeric" name="requestAmount" class="wlt-input" value="{{ old('requestAmount') }}" autocomplete="off" required>
                            </label>
                        </div>
                        @if($errors->any())
                            <p class="wlt-modal__note wlt-modal__note--error">{{ $errors->first() }}</p>
                        @endif
                    </div>
                    <button type="submit" class="support-form__submit wlt-modal__submit">ادامه</button>
                @endif
            </form>
        </div>
    </div>
@endsection
@section('script')
    @include('frontend.dashboard.partials.fin-withdraw-scripts')
    <script>
        $(function () {
            var $form = $('#wlt-form');
            var $amount = $('#wlt-amount');
            var $request = $('#wlt-request-amount');
            var $submit = $('#wlt-submit');
            var $card = $('#wlt-card-number');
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
                $('#wlt-cardno').toggle(mode === 'withdraw');
                $card.prop('required', mode === 'withdraw');
                $form.attr('action', mode === 'charge' ? '#' : `{{ route('dashboard.payments.check') }}`);
                setAmount(digits($amount.val()));
            }

            $('.wlt-switch').on('click', '.ntf-switch__item', function () {
                setMode($(this).data('mode'));
            });

            $('#wlt-presets').on('click', '.wlt-chip', function () {
                setAmount(parseInt($(this).data('amount'), 10));
            });

            // card number: "6037691511112222" → "6037-6915-1111-2222"
            function formatCard(value) {
                return String(value).replace(/[۰-۹]/g, function (d) { return d.charCodeAt(0) - 1776; })
                    .replace(/\D/g, '').slice(0, 16).replace(/(\d{4})(?=\d)/g, '$1-');
            }
            $card.val(formatCard($card.val()));
            $card.on('input', function () {
                this.value = formatCard(this.value);
            });
            $('.wlt-cardno__field').on('click', function (e) {
                if (e.target === this && $card[0].showPicker) {
                    try { $card[0].showPicker(); } catch (err) {}
                }
                $card.trigger('focus');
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
                    var card = String($card.val()).replace(/\D/g, '');
                    if (digits($amount.val()) <= 0) {
                        e.preventDefault();
                        showDashToast('error', 'مبلغ را وارد کنید');
                    } else if (card.length !== 16) {
                        e.preventDefault();
                        showDashToast('error', 'شماره کارت باید ۱۶ رقم باشد');
                    } else {
                        $card.val(card);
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

            setMode($form.attr('data-mode'));
            setAmount(digits($amount.val()));

            // gift / withdraw flows redirect back here: reopen the step they stopped at
            @if($giftConfirm || ($errors->any() && old('userInfo') !== null))
                FinModal.open($('#wlt-gift-modal'));
            @else
                if ($('#wlt-sms-modal').data('open')) FinModal.open($('#wlt-sms-modal'));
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
