@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','تنظیمات حساب کاربری')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php
        // identity + phone/email verification share one tab in the redesign
        $activeTab = $currentTab === 'phone-verify' ? 'authentication' : $currentTab;
        $tabs = [
            'user'           => ['label' => 'حساب کاربری', 'open' => true],
            'password'       => ['label' => 'پسورد', 'open' => in_array('password', $activeTabs)],
            'games-id'       => ['label' => 'اکانت های من در بازی ها', 'open' => in_array('games-id', $activeTabs)],
            'authentication' => ['label' => 'احراز هویت', 'open' => in_array('authentication', $activeTabs)],
            'notifications'  => ['label' => 'اعلانات', 'open' => true],
            'deactivate'     => ['label' => 'غیرفعال یا حذف اکانت', 'open' => true],
        ];
        $lockMessages = [];
        if (!$tabs['authentication']['open'] && $user->allow_change_pass()) {
            $lockMessages['authentication'] = 'برای احراز هویت ابتدا رمز حساب کاربری را انتخاب کنید.';
        }
        $requiredLabel = fn ($required) => $required ? '(اجباری)' : '(اختیاری)';
        $bankLocked = $user->identified() || (!is_null($bankAccount) && $bankAccount->status == 1);
        // the card number is reviewed together with the bank account; an empty one can still be filled in
        $cardLocked = $user->identified() || ($bankLocked && filled($user->cart_number));
        // birthdays are stored in both calendars: a year below 1700 is already Jalali
        $birthdate = old('birthday', $user->getRawOriginal('birthday'));
        $birthdateText = '';
        $birthdateTimestamp = '';
        if ($birthdate) {
            if (is_numeric($birthdate)) {
                $birthdateTimestamp = (int) $birthdate;
                $birthdateText = convert2persian(\Morilog\Jalali\Jalalian::fromCarbon(\Carbon\Carbon::createFromTimestamp($birthdateTimestamp))->format('Y/m/d'));
            } else {
                $birthdateParts = array_map('intval', explode('-', convert2english(substr((string) $birthdate, 0, 10))));
                if (count($birthdateParts) === 3 && $birthdateParts[0] > 0) {
                    $jalali = $birthdateParts[0] < 1700
                        ? new \Morilog\Jalali\Jalalian($birthdateParts[0], $birthdateParts[1], $birthdateParts[2])
                        : \Morilog\Jalali\Jalalian::fromCarbon(\Carbon\Carbon::parse($birthdate));
                    $birthdateTimestamp = $jalali->toCarbon()->timestamp;
                    $birthdateText = convert2persian($jalali->format('Y/m/d'));
                }
            }
        }
    @endphp

    <div class="acs-card" id="acs-card" data-active-tab="{{ $activeTab }}">
        <div class="acs-card__head">
            <div class="acs-card__title-wrap">
                <span class="acs-card__title-icon" aria-hidden="true"></span>
                <h1 class="acs-card__title">تنظیمات حساب کاربری</h1>
            </div>
        </div>

        <div class="acs-switch" role="tablist">
            @foreach($tabs as $key => $tab)
                <button type="button" role="tab" data-tab="{{ $key }}"
                        class="acs-switch__item {{ $key === $activeTab ? 'is-active' : '' }} {{ $tab['open'] ? '' : 'is-locked' }}"
                        @unless($tab['open']) aria-disabled="true" @endunless
                        @if(!$tab['open'] && isset($lockMessages[$key])) data-lock-message="{{ $lockMessages[$key] }}" title="{{ $lockMessages[$key] }}" @endif>{{ $tab['label'] }}</button>
            @endforeach
        </div>
        <p class="acs-field__note acs-field__note--error acs-lock-note" id="acs-lock-note" role="alert" hidden></p>

        {{-- Account --}}
        <form class="acs-pane confirmable-form {{ $activeTab === 'user' ? 'is-active' : '' }}" data-pane="user" method="POST"
              action="{{ route('dashboard.settings.account.update') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="section" value="account">
            <div class="acs-body">
                <section class="acs-section acs-section--dense">
                    <h2 class="acs-section__title">حساب کاربری</h2>
                    <div class="acs-row">
                        <label class="acs-field">
                            <span class="acs-field__label">نام کاربری</span>
                            @if($user->allow_change_user_name())
                                <span class="acs-input acs-input--lg">
                                    <input class="acs-input__control" name="username" type="text" placeholder="نام کاربری" value="{{ old('username', $user->username) }}">
                                </span>
                            @else
                                <span class="acs-input acs-input--lg acs-input--locked">
                                    <input class="acs-input__control" type="text" disabled value="{{ $user->username }}">
                                    <span class="acs-input__tick" aria-hidden="true"></span>
                                </span>
                            @endif
                        </label>
                        <label class="acs-field">
                            <span class="acs-field__label">نام نمایشی</span>
                            <span class="acs-input acs-input--lg">
                                <input class="acs-input__control" name="displayName" type="text" placeholder="نام نمایشی خود را وارد نمایید" value="{{ old('displayName', $user->displayName(false)) }}">
                            </span>
                        </label>
                    </div>
                    @php
                        $phoneIsEmail = filter_var($user->phone, FILTER_VALIDATE_EMAIL);
                        $accountEmail = $user->email ?: ($phoneIsEmail ? $user->phone : '');
                    @endphp
                    <div class="acs-row">
                        <label class="acs-field">
                            <span class="acs-field__label">شماره همراه</span>
                            @if($user->hasVerifiedPhone())
                                <span class="acs-input acs-input--lg acs-input--locked">
                                    <input class="acs-input__control" type="text" disabled value="{{ $user->phone }}">
                                    <span class="acs-input__tick" aria-hidden="true"></span>
                                </span>
                            @else
                                <span class="acs-input acs-input--lg">
                                    <input class="acs-input__control" name="phone" type="text" inputmode="numeric" maxlength="11" placeholder="شماره همراه را وارد نمائید" value="{{ old('phone', $phoneIsEmail ? '' : $user->phone) }}">
                                </span>
                            @endif
                        </label>
                        <label class="acs-field">
                            <span class="acs-field__label">ایمیل</span>
                            @if($user->hasVerifiedEmail())
                                <span class="acs-input acs-input--lg acs-input--locked">
                                    <input class="acs-input__control acs-input__control--ltr" type="email" disabled value="{{ $user->email }}">
                                    <span class="acs-input__tick" aria-hidden="true"></span>
                                </span>
                            @else
                                <span class="acs-input acs-input--lg">
                                    <input class="acs-input__control acs-input__control--ltr" name="email" type="email" placeholder="ایمیل را وارد نمائید" value="{{ old('email', $accountEmail) }}">
                                </span>
                            @endif
                        </label>
                    </div>
                    <label class="acs-field">
                        <span class="acs-field__label">بیوگرافی</span>
                        <span class="acs-input acs-input--area">
                            <textarea class="acs-input__control" name="biography" maxlength="255" placeholder="یک معرفی کوتاه از خودتان داشته باشید">{{ old('biography', $user->biography()) }}</textarea>
                        </span>
                    </label>
                    @include('frontend.dashboard.partials.acs-upload', [
                        'label' => 'تصویر پروفایل',
                        'name' => 'avatar',
                        'accept' => '.png,.jpg,.jpeg,.gif,.webp',
                        'hint' => 'اگر تصویری انتخاب نشود، تصویر از Gravatar و ایمیل شما انتخاب می شود',
                    ])
                </section>

                <section class="acs-section acs-section--dense">
                    <h2 class="acs-section__title acs-section__title--sm">اطلاعات هویتی</h2>
                    <div class="acs-row">
                        <div class="acs-field acs-field--wide">
                            <span class="acs-field__label">جنسیت</span>
                            <div class="acs-select">
                                <select class="acs-select__native" name="gender" @if($user->change_gender) disabled @endif>
                                    @foreach (config('app.genders') as $genderId => $gender)
                                        <option value="{{ $genderId }}" {{ (int) old('gender', $user->gender) === $genderId ? 'selected' : '' }}>{{ $gender['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="acs-field acs-field--wide">
                            <label class="acs-field__label" for="acs-birthday">تاریخ تولد</label>
                            <div class="acs-select">
                                <input class="acs-select__btn" id="acs-birthday" type="text" readonly placeholder="انتخاب کنید" value="{{ $user->change_age ? $birthdateText : '' }}" @if($user->change_age) disabled @endif>
                                <input type="hidden" id="acs-birthday-alt" name="birthday" value="{{ $birthdateTimestamp }}" @if($user->change_age) disabled @endif>
                                <span class="acs-select__arrow" aria-hidden="true"></span>
                            </div>
                        </div>
                    </div>
                    <div class="acs-row">
                        <div class="acs-field acs-field--wide">
                            <span class="acs-field__label">استان</span>
                            <div class="acs-select">
                                <select class="acs-select__native" id="input-province" name="province" @if($user->change_state) disabled @endif>
                                    <option value="">انتخاب کنید</option>
                                    @foreach($provinces as $province)
                                        <option value="{{ $province->id }}" {{ (int) old('province', $user->province_id) === $province->id ? 'selected' : '' }}>{{ $province->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="acs-field acs-field--wide">
                            <span class="acs-field__label">شهر</span>
                            <div class="acs-select">
                                <select class="acs-select__native" id="input-city" name="city" data-id="{{ optional($user->city()->first())->id }}" @if($user->change_city) disabled @endif>
                                    <option value="">انتخاب کنید</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="acs-section acs-section--dense">
                    <h2 class="acs-section__title acs-section__title--sm">شبکه‌های اجتماعی</h2>
                    <div class="acs-field">
                        <span class="acs-field__label">نمایش پروفایل</span>
                        <div class="acs-select">
                            <select class="acs-select__native" name="visibility">
                                @foreach (config('app.profile_visibility') as $visibilityId => $visibility)
                                    <option value="{{ $visibilityId }}" {{ old('visibility', $user->profile_visibility) === $visibilityId ? 'selected' : '' }}>{{ $visibility['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @foreach($socials as $social)
                        <label class="acs-field">
                            <span class="acs-field__label">{{ $social['name'] }}</span>
                            <span class="acs-input acs-input--lg">
                                <input class="acs-input__control acs-input__control--ltr acs-input__control--handle" type="text" name="socials[{{ $social['on'] }}]" placeholder="@" value="{{ old('socials.' . $social['on'], @$social['username']) }}">
                            </span>
                        </label>
                    @endforeach
                </section>
            </div>
            <div class="acs-footer">
                <button class="acs-submit confirmable" type="submit">ذخیره تغییرات</button>
            </div>
        </form>

        {{-- Password --}}
        @if(in_array('password', $activeTabs))
            <form class="acs-pane {{ $activeTab === 'password' ? 'is-active' : '' }}" data-pane="password" method="POST" action="{{ route('dashboard.settings.password.update') }}">
                @csrf
                <div class="acs-body">
                    <section class="acs-section">
                        <h2 class="acs-section__title">پسورد</h2>
                        @if(!$user->allow_change_pass())
                            <label class="acs-field">
                                <span class="acs-field__label">پسورد فعلی</span>
                                <span class="acs-input acs-input--lg acs-input--muted">
                                    <input class="acs-input__control" name="currentPassword" type="password" placeholder="*********" autocomplete="current-password">
                                    <button type="button" class="acs-input__eye" aria-label="نمایش پسورد"></button>
                                </span>
                            </label>
                        @endif
                        <label class="acs-field">
                            <span class="acs-field__label">پسورد جدید</span>
                            <span class="acs-input">
                                <input class="acs-input__control" name="password" type="password" minlength="8" autocomplete="new-password">
                            </span>
                        </label>
                        <label class="acs-field">
                            <span class="acs-field__label">تکرار پسورد جدید</span>
                            <span class="acs-input">
                                <input class="acs-input__control" name="password_confirmation" type="password" minlength="8" autocomplete="new-password">
                            </span>
                        </label>
                    </section>
                </div>
                <div class="acs-footer">
                    <button class="acs-submit" type="submit">ذخیره تغییرات</button>
                </div>
            </form>
        @endif

        {{-- Game accounts --}}
        @if(in_array('games-id', $activeTabs))
            <form class="acs-pane {{ $activeTab === 'games-id' ? 'is-active' : '' }}" data-pane="games-id" method="POST" action="{{ route('dashboard.settings.account.updateUsernameGames') }}">
                @csrf
                <div class="acs-body">
                    <section class="acs-section">
                        <h2 class="acs-section__title">اکانت های من در بازی ها</h2>
                        <div class="acs-games" id="acs-games">
                            @forelse($profileGames as $profileGame)
                                @include('frontend.dashboard.partials.acs-game-row', ['selected' => $profileGame->console_id, 'account' => $profileGame->account_name])
                            @empty
                                @include('frontend.dashboard.partials.acs-game-row', ['selected' => null, 'account' => ''])
                            @endforelse
                        </div>
                        <button type="button" class="acs-add" id="acs-add-game">افزودن</button>
                    </section>
                </div>
                <div class="acs-footer">
                    <button class="acs-submit" type="submit">ذخیره تغییرات</button>
                </div>
            </form>
            <template id="acs-game-template">
                @include('frontend.dashboard.partials.acs-game-row', ['selected' => null, 'account' => ''])
            </template>
        @endif

        {{-- Identity --}}
        @if(in_array('authentication', $activeTabs))
            <form class="acs-pane confirmable-form {{ $activeTab === 'authentication' ? 'is-active' : '' }}" data-pane="authentication" method="POST"
                  action="{{ route('dashboard.settings.identify') }}" enctype="multipart/form-data">
                @csrf
                <div class="acs-body">
                    <section class="acs-section acs-section--dense">
                        <h2 class="acs-section__title">احراز هویت</h2>
                        @error('phone')
                            <p class="acs-field__note acs-field__note--error">{{ $message }}</p>
                        @enderror
                        <div class="acs-row">
                            @include('frontend.dashboard.partials.acs-text-field', ['label' => 'نام', 'name' => 'first_name', 'value' => old('first_name', $user->fname), 'locked' => $user->identified(), 'lg' => true])
                            @include('frontend.dashboard.partials.acs-text-field', ['label' => 'نام خانوادگی', 'name' => 'last_name', 'value' => old('last_name', $user->lname), 'locked' => $user->identified(), 'lg' => true])
                        </div>
                        @include('frontend.dashboard.partials.acs-text-field', ['label' => 'کد ملی', 'name' => 'code_melli', 'value' => old('code_melli', $user->code_melli), 'locked' => $user->identified(), 'lg' => true, 'numeric' => true, 'maxlength' => 10])

                        <span class="acs-section__divider"></span>
                        <h3 class="acs-section__subtitle">تایید شماره همراه و ایمیل</h3>
                        @if(is_email_active())
                            <div class="acs-row acs-row--end acs-row--note">
                                @include('frontend.dashboard.partials.acs-text-field', ['label' => 'ایمیل', 'name' => null, 'value' => $user->email, 'locked' => true, 'lg' => true, 'ltr' => true])
                                <p class="acs-field__note">ایمیل شما تایید شده است</p>
                            </div>
                        @else
                            <div class="acs-row acs-row--end acs-row--inline">
                                <label class="acs-field">
                                    <span class="acs-field__label">ایمیل</span>
                                    <span class="acs-input">
                                        <input class="acs-input__control acs-input__control--ltr" form="acs-verify-email" name="user_device" type="email" required
                                               value="{{ old('verification_email', $user->email) }}"
                                               @error('verification_email') aria-invalid="true" aria-describedby="acs-email-error" @enderror>
                                    </span>
                                </label>
                                <button type="submit" class="acs-verify" form="acs-verify-email">دریافت تاییدیه</button>
                            </div>
                            @error('verification_email')
                                <p id="acs-email-error" class="acs-field__note acs-field__note--error" role="alert">{{ $message }}</p>
                            @enderror
                        @endif

                        @if(is_phone_active())
                            <div class="acs-row acs-row--end acs-row--note">
                                @include('frontend.dashboard.partials.acs-text-field', ['label' => 'شماره همراه', 'name' => null, 'value' => filter_var($user->phone, FILTER_VALIDATE_EMAIL) ? '' : $user->phone, 'locked' => true, 'lg' => true])
                                <p class="acs-field__note">شماره همراه شما تایید شده است</p>
                            </div>
                        @else
                            <div class="acs-row acs-row--end acs-row--inline">
                                <label class="acs-field">
                                    <span class="acs-field__label">شماره همراه</span>
                                    <span class="acs-input">
                                        <input class="acs-input__control" form="acs-verify-phone" name="user_device" type="tel" pattern="09[0-9]{9}" inputmode="numeric" maxlength="11" value="{{ $user->phone }}">
                                    </span>
                                </label>
                                <button type="submit" class="acs-verify" form="acs-verify-phone">دریافت تاییدیه</button>
                            </div>
                        @endif

                        <span class="acs-section__divider"></span>
                        <h3 class="acs-section__subtitle">اطلاعات بانکی</h3>
                        <div class="acs-row">
                            @include('frontend.dashboard.partials.acs-text-field', ['label' => 'شماره کارت بانکی ' . $requiredLabel($require_bankCart_authentication), 'name' => 'cart_number', 'value' => $cardLocked ? $user->cart_number : old('cart_number', $user->cart_number), 'locked' => $cardLocked, 'numeric' => true, 'ltr' => true])
                            @include('frontend.dashboard.partials.acs-text-field', ['label' => 'شماره حساب بانکی ' . $requiredLabel($require_bankAccountNumber_authentication), 'name' => 'bank_account', 'value' => old('bank_account', optional($bankAccount)->account_number), 'locked' => $bankLocked, 'numeric' => true, 'ltr' => true, 'maxlength' => 32])
                        </div>
                        <div class="acs-row">
                            @include('frontend.dashboard.partials.acs-text-field', ['label' => 'نام بانک ' . $requiredLabel($require_bankName_authentication), 'name' => 'bank_name', 'value' => old('bank_name', optional($bankAccount)->name), 'locked' => $bankLocked, 'maxlength' => 32])
                            @include('frontend.dashboard.partials.acs-text-field', ['label' => 'شماره شبا ' . $requiredLabel($require_bankSheba_authentication), 'name' => 'bank_iban', 'value' => old('bank_iban', $bankAccount ? str_replace('IR', '', $bankAccount->iban) : ''), 'locked' => $bankLocked, 'numeric' => true, 'ltr' => true, 'maxlength' => 26, 'prefix' => 'IR-'])
                        </div>
                        @if(!is_null($bankAccount) && $bankAccount->status == 2)
                            <p class="acs-field__note acs-field__note--error">{{ config("app.identifyStatuses.{$bankAccount->status}") }}</p>
                        @endif

                        <span class="acs-section__divider"></span>
                        <h3 class="acs-section__subtitle">مدارک</h3>
                        @include('frontend.dashboard.partials.acs-upload', [
                            'label' => 'تصویر کارت ملی ' . $requiredLabel($require_meliPic_authentication),
                            'name' => 'nationalCard', 'document' => $nationalCard, 'locked' => $user->identified() || optional($nationalCard)->status == 1,
                        ])
                        <div class="acs-row acs-row--end acs-row--guide">
                            @include('frontend.dashboard.partials.acs-upload', [
                                'label' => 'تصویر سلفی با تعهدنامه و کارت ملی',
                                'name' => 'selfiePicture', 'document' => $selfiePicture, 'locked' => $user->identified() || optional($selfiePicture)->status == 1,
                            ])
                            <div class="acs-guide">
                                <p>یک تصویر سلفی واضح بارگذاری کنید که در آن چهره شما، کارت ملی و تعهدنامه امضاشده در دستتان دیده شود. اطلاعات کارت ملی و متن تعهدنامه باید کاملاً خوانا باشند و تصویر بدون ویرایش، فیلتر یا بُرش باشد.</p>
                                <button type="button" class="acs-guide__help" id="acs-pledge-open">راهنما و نمونه تعهدنامه</button>
                            </div>
                        </div>
                    </section>
                </div>
                <div class="acs-footer">
                    <button class="acs-submit confirmable" type="submit" @if($user->identified()) disabled @endif>ذخیره تغییرات</button>
                </div>
            </form>
            {{-- phone / email verification post on their own; their fields live in the identity pane via form="" --}}
            <form id="acs-verify-phone" method="POST" action="{{ route('dashboard.settings.verify.data') }}" hidden>@csrf<input type="hidden" name="device_type" value="phone"></form>
            <form id="acs-verify-email" method="POST" action="{{ route('dashboard.settings.verify.data') }}" hidden>@csrf<input type="hidden" name="device_type" value="email"></form>
        @endif

        {{-- Notifications --}}
        <form class="acs-pane {{ $activeTab === 'notifications' ? 'is-active' : '' }}" data-pane="notifications" method="POST" action="{{ route('dashboard.settings.account.update') }}">
            @csrf
            <input type="hidden" name="section" value="notifications">
            <div class="acs-body">
                <section class="acs-section">
                    <h2 class="acs-section__title">پیامک</h2>
                    <label class="acs-check">
                        <input class="acs-check__input" type="checkbox" name="receive_sms" {{ $user->receiveSms() ? 'checked' : '' }}>
                        مایل به دریافت پیامک هستم
                    </label>
                    <h2 class="acs-section__title acs-section__title--lg">ایمیل</h2>
                    <div class="acs-checks">
                        <label class="acs-check">
                            <input class="acs-check__input" type="checkbox" name="email_notifications" {{ $user->emailNotifications() ? 'checked' : '' }}>
                            اعلان های سیستم
                        </label>
                        <label class="acs-check">
                            <input class="acs-check__input" type="checkbox" name="email_chats" {{ $user->emailChats() ? 'checked' : '' }}>
                            پیام‌های خصوصی
                        </label>
                        <label class="acs-check">
                            <input class="acs-check__input" type="checkbox" name="feed_subscription" {{ $user->feedSubscription() ? 'checked' : '' }}>
                            عضویت در خبرنامه
                        </label>
                    </div>
                </section>
            </div>
            <div class="acs-footer">
                <button class="acs-submit" type="submit">ذخیره تغییرات</button>
            </div>
        </form>

        {{-- Deactivate / delete --}}
        <form class="acs-pane {{ $activeTab === 'deactivate' ? 'is-active' : '' }}" data-pane="deactivate" method="POST" action="{{ route('dashboard.settings.deactivateAccount') }}" id="acs-deactivate">
            @csrf
            <div class="acs-body">
                <section class="acs-section">
                    <h2 class="acs-section__title">غیرفعال‌سازی یا حذف حساب</h2>
                    <div class="acs-field acs-field--half">
                        <span class="acs-field__label">عملیات موردنظر را انتخاب کنید</span>
                        <div class="acs-select">
                            <select class="acs-select__native" name="deactivateAccount">
                                <option value="1">غیرفعال‌سازی حساب</option>
                                <option value="0">حذف حساب</option>
                            </select>
                        </div>
                    </div>
                    <div class="acs-field acs-field--half">
                        <span class="acs-field__label">دلیل غیرفعال‌سازی حساب را انتخاب کنید</span>
                        <div class="acs-select">
                            <select class="acs-select__native" name="deactivate_reason">
                                <option value="personal">دلایل شخصی</option>
                                <option value="not_using">دیگر از آتوریت استفاده نمی‌کنم</option>
                                <option value="privacy">نگرانی درباره حریم خصوصی</option>
                                <option value="other">سایر دلایل</option>
                            </select>
                        </div>
                    </div>
                </section>
            </div>
            <div class="acs-footer">
                <button class="acs-submit" type="submit">ذخیره تغییرات</button>
            </div>
        </form>
    </div>

    <div class="acs-modal" id="acs-pledge" role="dialog" aria-modal="true" aria-labelledby="acs-pledge-title" hidden>
        <div class="acs-modal__box">
            <button type="button" class="acs-modal__close" id="acs-pledge-close" aria-label="بستن">&times;</button>
            <h2 class="acs-modal__title" id="acs-pledge-title">تعهدنامه احراز هویت آتوریت</h2>
            <div class="acs-modal__text">
                <p>اینجانب: .................... با کد ملی: ....................</p>
                <p>متعهد می‌شوم قوانین اتوریت را پذیرفته و حساب کاربری خود را در اختیار شخص دیگری قرار ندهم.</p>
                <p>همچنین مسئولیت کلیه فعالیت‌ها و تراکنش‌های انجام‌شده در حساب کاربری خود را می‌پذیرم.</p>
                <p>تاریخ:........................</p>
                <p>امضا: ....................</p>
            </div>
            <img class="acs-modal__img" src="{{ asset('assets/img/selfie-pledge-guide.webp') }}" alt="نمونه تعهدنامه احراز هویت اتوریت">
        </div>
    </div>

    {{-- shown while the identity documents upload; outside the card for the same reason as the pledge popup --}}
    <div class="acs-loading" id="acs-loading" role="status" tabindex="-1" hidden>
        <div class="acs-loading__box">
            <span class="acs-loading__spinner" aria-hidden="true"></span>
            <p class="acs-loading__title">در حال ارسال و ذخیره اطلاعات…</p>
            <p class="acs-loading__text">بارگذاری تصاویر ممکن است کمی طول بکشد. لطفاً تا پایان عملیات صفحه را نبندید.</p>
        </div>
    </div>

    <div class="overlay {{ request()->has('register') ? 'd-block' : 'd-none' }}">
        <div class="popup">
            <div class="content box-div ">
                <form method="POST" action="{{ route('dashboard.settings.account.update') }}">
                    @csrf
                    <div class="box-div__header">
                        <h2>تعیین نام نمایشی</h2>
                        <i class="icon-close"></i>
                    </div>
                    <div class="box-div__alert-text">
                        <em>
                            <i class="icon-alert"></i>
                            لطفا نام نمایشی خود را تعیین نمایید
                        </em>
                    </div>
                    <input type="hidden" name="redirect" value="{{ request()->redirect }}">
                    <div class="box-div__final-amount mx-auto" style="width: 250px;">
                        <input class="off-coupon" style="border: 1px solid;" name="displayName" required placeholder="نام نمایشی">
                        <input type="hidden" name="register" value="1">
                        <button type="submit" style="width:100px;padding: 10px 0 10px 0;font-size:16px">ذخیره</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(function () {
            var $card = $('#acs-card');
            var TAB_KEY = 'acs-settings-tab';

            // ── Tabs ──
            function showTab(tab) {
                var $item = $card.find('.acs-switch__item[data-tab="' + tab + '"]');
                if (!$item.length || $item.hasClass('is-locked')) return;
                $item.addClass('is-active').siblings().removeClass('is-active');
                $card.find('.acs-pane').removeClass('is-active').filter('[data-pane="' + tab + '"]').addClass('is-active');
                centerTab($item[0]);
            }

            // Mobile: the switch scrolls horizontally; keep the active tab in view and fade the clipped edges
            var $switch = $card.find('.acs-switch');
            function updateFade() {
                var el = $switch[0];
                var max = el.scrollWidth - el.clientWidth;
                var fromStart = Math.abs(el.scrollLeft);
                $switch.toggleClass('has-more-start', max - fromStart > 2)
                       .toggleClass('has-more-end', fromStart > 2);
            }
            function centerTab(item) {
                var el = $switch[0];
                if (!item || el.scrollWidth <= el.clientWidth) return;
                // scroll only the switch, never the page
                var box = el.getBoundingClientRect(), r = item.getBoundingClientRect();
                el.scrollLeft += (r.left + r.width / 2) - (box.left + box.width / 2);
                updateFade();
            }
            $switch.on('scroll', updateFade);
            $(window).on('resize', updateFade);
            centerTab($switch.find('.is-active')[0]);
            updateFade();

            // Hint that the row scrolls: nudge it toward the hidden tabs and back (once per session)
            (function peek() {
                var el = $switch[0], HINT_KEY = 'acs-switch-hinted';
                if (el.scrollWidth <= el.clientWidth) return;
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                try { if (sessionStorage.getItem(HINT_KEY)) return; sessionStorage.setItem(HINT_KEY, '1'); } catch (e) {}
                var start = el.scrollLeft;
                var dir = $switch.hasClass('has-more-start') ? -1 : 1; // RTL: negative scrollLeft = toward the left
                setTimeout(function () {
                    el.scrollTo({ left: start + dir * 56, behavior: 'smooth' });
                    setTimeout(function () { el.scrollTo({ left: start, behavior: 'smooth' }); }, 600);
                }, 700);
            })();

            $card.on('click', '.acs-switch__item', function () {
                var msg = $(this).hasClass('is-locked') ? $(this).attr('data-lock-message') : '';
                $('#acs-lock-note').text(msg || '').prop('hidden', !msg);
                showTab($(this).data('tab'));
            });


            // come back to the tab that was submitted
            $card.on('submit', '.acs-pane', function (e) {
                // a submit held back for a confirm dialog is not a real submit yet
                if (e.isDefaultPrevented()) return;
                // block double submits (the second request would be validated against already-changed state)
                if (this.dataset.submitting) { e.preventDefault(); return false; }
                var pane = this;
                pane.dataset.submitting = '1';
                if ($(pane).data('pane') === 'authentication') {
                    // uploads can take long: block the page until the response replaces it
                    $('#acs-loading').prop('hidden', false).trigger('focus');
                } else {
                    setTimeout(function () { delete pane.dataset.submitting; }, 5000);
                }
                try { sessionStorage.setItem(TAB_KEY, $(this).data('pane')); } catch (e) {}
            });
            // the back button can restore this page from cache with the loader still open
            $(window).on('pageshow', function (e) {
                if (!e.originalEvent.persisted) return;
                $('#acs-loading').prop('hidden', true);
                $card.find('.acs-pane').removeAttr('data-submitting');
            });
            try {
                var savedTab = sessionStorage.getItem(TAB_KEY);
                if (savedTab) {
                    sessionStorage.removeItem(TAB_KEY);
                    showTab(savedTab);
                }
            } catch (e) {}

            // ── Identity draft ──
            // requesting a phone/email code leaves the page; keep what was typed in the identity form
            var DRAFT_KEY = 'acs-identity-draft-{{ $user->id }}';
            var $draftFields = $card.find('.acs-pane[data-pane="authentication"] .acs-input__control[name]:not([name="user_device"])');
            $('#acs-verify-phone, #acs-verify-email').on('submit', function () {
                var draft = {};
                $draftFields.each(function () { draft[this.name] = this.value; });
                try { sessionStorage.setItem(DRAFT_KEY, JSON.stringify(draft)); } catch (e) {}
            });
            try {
                var draft = JSON.parse(sessionStorage.getItem(DRAFT_KEY));
                if (draft) {
                    sessionStorage.removeItem(DRAFT_KEY);
                    $draftFields.each(function () {
                        if (draft[this.name]) this.value = draft[this.name];
                    });
                }
            } catch (e) {}

            // ── Glass dropdowns ──
            function syncSelect($wrap) {
                var $native = $wrap.find('.acs-select__native');
                var $btn = $wrap.find('.acs-select__btn');
                var $menu = $wrap.find('.acs-select__menu');
                if (!$btn.length) {
                    $btn = $('<button type="button" class="acs-select__btn" aria-haspopup="listbox" aria-expanded="false"></button>').appendTo($wrap);
                    $menu = $('<ul class="acs-select__menu" role="listbox"></ul>').appendTo($wrap);
                }
                $menu.empty();
                $native.find('option').each(function () {
                    $('<li class="acs-select__option" role="option">')
                        .attr('data-value', this.value)
                        .toggleClass('is-active', this.selected)
                        .text($(this).text())
                        .appendTo($menu);
                });
                $btn.text($native.find('option:selected').text()).prop('disabled', $native.prop('disabled'));
            }

            function closeSelects() {
                $('.acs-select.is-open').removeClass('is-open').find('.acs-select__btn').attr('aria-expanded', 'false');
            }

            $card.find('.acs-select').has('.acs-select__native').each(function () { syncSelect($(this)); });

            $card.on('click', '.acs-select__btn', function (e) {
                if (this.tagName === 'INPUT') return;
                e.stopPropagation();
                var $wrap = $(this).closest('.acs-select');
                var wasOpen = $wrap.hasClass('is-open');
                closeSelects();
                if (!wasOpen) {
                    $wrap.addClass('is-open');
                    $(this).attr('aria-expanded', 'true');
                }
            });

            $card.on('click', '.acs-select__option', function (e) {
                e.stopPropagation();
                var $wrap = $(this).closest('.acs-select');
                $wrap.find('.acs-select__native').val($(this).data('value')).trigger('change');
                syncSelect($wrap);
                closeSelects();
            });

            $(document).on('click', closeSelects);
            $(document).on('keydown', function (e) { if (e.key === 'Escape') closeSelects(); });

            // ── Province → cities ──
            var $province = $('#input-province');
            var $city = $('#input-city');

            function getCities(init) {
                $.ajax({
                    url: `{{ route('api.cities', [], false) }}`,
                    type: 'GET',
                    data: {'province_id': $province.val()},
                    success: function (response) {
                        $city.find('option:not([value=""])').remove();
                        if (response.ok) {
                            response.cities.forEach(function (city) {
                                $city.append($('<option>').val(city.id).text(city.name));
                            });
                        }
                        $city.val(init ? String($city.data('id') || '') : '');
                        syncSelect($city.closest('.acs-select'));
                    },
                    error: function (xhr) {
                        showError(xhr.status);
                    }
                });
            }

            $province.on('change', function () { getCities(false); });
            if ($province.val() !== '') getCities(true);

            // ── Birthday ──
            var $birthday = $('#acs-birthday');
            var $birthdayAlt = $('#acs-birthday-alt');
            if (!$birthday.prop('disabled')) {
                var picker = $birthday.pDatepicker({
                    format: 'YYYY/MM/DD',
                    initialValue: false,
                    autoClose: true,
                    calendarType: 'persian',
                    persianDigit: true,
                    toolbox: {calendarSwitch: {enabled: false}},
                    navigator: {scroll: {enabled: false}},
                    maxDate: new persianDate().valueOf(),
                    onSelect: function (unix) {
                        $birthdayAlt.val(Math.floor(unix / 1000));
                    },
                });
                if ($birthdayAlt.val() !== '') picker.setDate(parseInt($birthdayAlt.val(), 10) * 1000);
            }

            // ── Password visibility ──
            $card.on('click', '.acs-input__eye', function () {
                var $input = $(this).siblings('.acs-input__control');
                var show = $input.attr('type') === 'password';
                $input.attr('type', show ? 'text' : 'password');
                $(this).toggleClass('is-visible', show).attr('aria-label', show ? 'پنهان کردن پسورد' : 'نمایش پسورد');
            });

            // ── Image drop zones ──
            $card.on('change', '.acs-upload__input', function () {
                var file = this.files && this.files[0];
                var $box = $(this).closest('.acs-upload__box');
                if (file && file.size > 5 * 1024 * 1024) {
                    this.value = '';
                    $box.find('.acs-upload__btn').text('انتخاب تصویر');
                    $box.find('.acs-upload__preview').remove();
                    showDashToast('error', 'حجم تصویر نباید بیشتر از ۵ مگابایت باشد');
                    return;
                }
                $box.find('.acs-upload__btn').text(file ? file.name : 'انتخاب تصویر');
                $box.find('.acs-upload__preview').remove();
                if (file && /^image\//.test(file.type)) {
                    $('<img class="acs-upload__preview" alt="">').attr('src', URL.createObjectURL(file)).prependTo($box);
                }
            });

            // ── Game accounts ──
            $('#acs-add-game').on('click', function () {
                var $row = $($('#acs-game-template').html()).appendTo('#acs-games');
                $row.find('.acs-select').each(function () { syncSelect($(this)); });
            });

            // ── Pledge guide popup ──
            var $pledge = $('#acs-pledge');
            $('#acs-pledge-open').on('click', function () { $pledge.prop('hidden', false); });
            $pledge.on('click', function (e) { if (e.target === this) $pledge.prop('hidden', true); });
            $('#acs-pledge-close').on('click', function () { $pledge.prop('hidden', true); });
            $(document).on('keydown', function (e) { if (e.key === 'Escape') $pledge.prop('hidden', true); });

            // ── Confirmations ──
            $card.on('click', '.confirmable', function (e) {
                e.preventDefault();
                var form = this.form;
                showDashConfirm({
                    title: 'آیا از ذخیره فرم اطمینان دارید؟ در صورت تایید، بعضی از موارد قابل ویرایش نیستند.',
                    confirmText: 'تأیید',
                    cancelText: 'ویرایش',
                    danger: false,
                }).then(function (confirmed) {
                    if (confirmed) $(form).trigger('submit');
                });
            });

            $('#acs-deactivate').on('submit', function (e) {
                var form = this;
                if (form.dataset.confirmed) return;
                e.preventDefault();
                showDashConfirm({
                    title: 'آیا ازانجام این درخواست اطمینان دارید ؟',
                    confirmText: 'تأیید',
                    cancelText: 'انصراف',
                    danger: true,
                }).then(function (confirmed) {
                    if (confirmed) {
                        form.dataset.confirmed = '1';
                        $(form).trigger('submit');
                    }
                });
            });
        });
    </script>
    @include('frontend.layouts.alerts')
@endsection
