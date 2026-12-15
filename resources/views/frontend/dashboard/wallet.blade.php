@extends('frontend.dashboard.layouts.master')
@section('title','کیف پول')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php
        $giftConfirm = !empty($requestGiftWithdrawSessionData);
        $giftSeconds = $giftConfirm ? max(0, (int) now()->diffInSeconds(\Illuminate\Support\Carbon::parse($requestGiftWithdrawSessionData['exp_time']), false)) : 0;
        $openTab = request('tab') === 'withdraw' ? 'withdraw' : 'charge';
        $defaultAmount = !empty($amount) ? (int) $amount : 100000;
    @endphp

    <div class="ntf-card fin-card wlt" id="wlt">
        <div class="ntf-card__head">
            <h1 class="ntf-card__title">کیف پول</h1>
            @include('frontend.dashboard.partials.fin-toolbar', ['current' => 'wallet', 'gift' => true])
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

                    {{-- Withdraw only: destination card, picked from verified accounts (no typing) --}}
                    <div class="wlt-cardno" id="wlt-cardno">
                        <label class="wlt-cardno__label" for="wlt-card-btn">انتخاب شماره حساب تایید‌شده</label>
                        {{-- glass dropdown (same as the notifications filter); the hidden select keeps the value --}}
                        <div class="ntf-select wlt-cardno__select" id="wlt-card-select">
                            <select name="cardId" id="wlt-card-number" class="ntf-select__native" {{ $verifiedCards->isEmpty() ? 'disabled' : '' }}>
                                @forelse($verifiedCards as $card)
                                    <option value="{{ $card->id }}" {{ old('cardId') == $card->id ? 'selected' : '' }}>{{ $card->name }} - {{ $card->account_number }}</option>
                                @empty
                                    <option value="">شماره حساب تایید‌شده‌ای ثبت نشده است</option>
                                @endforelse
                            </select>
                            <button type="button" class="ntf-select__btn" id="wlt-card-btn" aria-haspopup="listbox" aria-expanded="false" {{ $verifiedCards->isEmpty() ? 'disabled' : '' }}></button>
                            <ul class="ntf-select__menu" role="listbox"></ul>
                        </div>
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
                    @if($errors->has('message'))
                        <p class="wlt-modal__note wlt-modal__note--error">{{ $errors->first('message') }}</p>
                    @endif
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
    @include('frontend.dashboard.partials.fin-table-scripts')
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
                $form.attr('action', mode === 'charge' ? '#' : `{{ route('dashboard.payments.check') }}`);
                setAmount(digits($amount.val()));
            }

            // destination account dropdown mirroring the hidden #wlt-card-number select
            var $cardDd = $('#wlt-card-select');
            var $cardBtn = $cardDd.find('.ntf-select__btn');
            var $cardMenu = $cardDd.find('.ntf-select__menu');

            $card.find('option').each(function () {
                $cardMenu.append($('<li class="ntf-select__option" role="option">').attr('data-value', this.value).text($(this).text()));
            });

            function syncCard() {
                $cardBtn.text($card.find('option:selected').text());
                $cardMenu.children().each(function () {
                    $(this).toggleClass('is-active', $(this).attr('data-value') === $card.val());
                });
            }
            syncCard();

            function toggleCard(open) {
                $cardDd.toggleClass('is-open', open);
                $cardBtn.attr('aria-expanded', open);
            }

            $cardBtn.on('click', function () { toggleCard(!$cardDd.hasClass('is-open')); });
            $cardMenu.on('click', '.ntf-select__option', function () {
                $card.val($(this).attr('data-value'));
                syncCard();
                toggleCard(false);
            });
            $(document).on('click', function (e) {
                if (!$(e.target).closest($cardDd).length) toggleCard(false);
            }).on('keydown', function (e) {
                if (e.key === 'Escape') toggleCard(false);
            });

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
                    } else if (!$card.val()) {
                        e.preventDefault();
                        showDashToast('error', 'شماره حساب تایید‌شده‌ای برای برداشت ندارید');
                    }
                    return;
                }
                e.preventDefault();
                if (digits($amount.val()) <= 0) {
                    showDashToast('error', 'مبلغ شارژ باید بیشتر از صفر باشد');
                    return;
                }
                $.ajax({
                    url: `{{ route('api.pay') }}`,
                    type: 'POST',
                    headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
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
