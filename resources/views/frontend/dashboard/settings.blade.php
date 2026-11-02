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
        $requiredLabel = fn ($required) => $required ? '(اجباری)' : '(اختیاری)';
        $bankLocked = !is_null($bankAccount) && $bankAccount->status == 1;
        $birthdate = str_contains(old('birthday', $user->birthday), "14") ? '' : old('birthday', $user->birthday);
    @endphp

    <div class="acs-card" id="acs-card" data-active-tab="{{ $activeTab }}">
        <div class="acs-card__head">
            <div class="acs-card__title-wrap">
                <span class="acs-card__title-icon" aria-hidden="true"></span>
                <button type="button" class="acs-card__menu" aria-label="بخش‌های تنظیمات" aria-expanded="false">
                    <span class="acs-card__menu-icon"></span>
                </button>
                <h1 class="acs-card__title">تنظیمات حساب کاربری</h1>
            </div>
        </div>

        <div class="acs-switch" role="tablist">
            @foreach($tabs as $key => $tab)
                <button type="button" role="tab" data-tab="{{ $key }}"
                        class="acs-switch__item {{ $key === $activeTab ? 'is-active' : '' }} {{ $tab['open'] ? '' : 'is-locked' }}"
                        @unless($tab['open']) aria-disabled="true" @endunless>{{ $tab['label'] }}</button>
            @endforeach
        </div>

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
                            @if($user->allow_change_user_name() == 1 or is_null($user->allow_change_user_name()))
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
                    <label class="acs-field">
                        <span class="acs-field__label">شماره همراه</span>
                        @if(is_null($user->phone_verified_at))
                            <span class="acs-input acs-input--lg">
                                <input class="acs-input__control" name="phone" type="text" inputmode="numeric" maxlength="11" placeholder="شماره همراه را وارد نمائید" value="{{ old('phone', $user->phone) }}">
                            </span>
                        @else
                            <span class="acs-input acs-input--lg acs-input--locked">
                                <input class="acs-input__control" type="text" disabled value="{{ $user->phone }}">
                                <span class="acs-input__tick" aria-hidden="true"></span>
                            </span>
                        @endif
                    </label>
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
                                <input class="acs-select__btn" id="acs-birthday" type="text" readonly placeholder="انتخاب کنید" value="{{ $birthdate ?? '' }}" @if($user->change_age) disabled @endif>
                                <input type="hidden" id="acs-birthday-alt" name="birthday" value="{{ Carbon\Carbon::parse($birthdate)->timestamp }}" @if($user->change_age) disabled @endif>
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
                        <div class="acs-row">
                            @include('frontend.dashboard.partials.acs-text-field', ['label' => 'نام', 'name' => 'first_name', 'value' => old('first_name', $user->fname), 'locked' => $user->identified(), 'lg' => true])
                            @include('frontend.dashboard.partials.acs-text-field', ['label' => 'نام خانوادگی', 'name' => 'last_name', 'value' => old('last_name', $user->lname), 'locked' => $user->identified(), 'lg' => true])
                        </div>
                        @include('frontend.dashboard.partials.acs-text-field', ['label' => 'کد ملی', 'name' => 'code_melli', 'value' => old('code_melli', $user->code_melli), 'locked' => $user->identified(), 'lg' => true, 'numeric' => true, 'maxlength' => 10])

                        <span class="acs-section__divider"></span>
                        <h3 class="acs-section__subtitle">تایید شماره همراه و ایمیل</h3>
                        @if(is_phone_active())
                            <div class="acs-row acs-row--end acs-row--note">
                                @include('frontend.dashboard.partials.acs-text-field', ['label' => 'شماره همراه', 'name' => null, 'value' => $user->phone, 'locked' => true, 'lg' => true])
                                <p class="acs-field__note">شماره همراه شما تایید شده است</p>
                            </div>
                        @else
                            <div class="acs-row acs-row--end acs-row--inline">
                                <label class="acs-field">
                                    <span class="acs-field__label">شماره همراه</span>
                                    <span class="acs-input">
                                        <input class="acs-input__control" form="acs-verify-phone" name="user_device" type="text" inputmode="numeric" maxlength="11" value="{{ $user->phone }}">
                                    </span>
                                </label>
                                <button type="submit" class="acs-verify" form="acs-verify-phone">دریافت تاییدیه</button>
                            </div>
                        @endif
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
                                        <input class="acs-input__control acs-input__control--ltr" form="acs-verify-email" name="user_device" type="email" value="{{ $user->email }}">
                                    </span>
                                </label>
                                <button type="submit" class="acs-verify" form="acs-verify-email">دریافت تاییدیه</button>
                            </div>
                        @endif

                        <span class="acs-section__divider"></span>
                        <h3 class="acs-section__subtitle">اطلاعات بانکی</h3>
                        <div class="acs-row">
                            @include('frontend.dashboard.partials.acs-text-field', ['label' => 'شماره کارت بانکی ' . $requiredLabel($require_bankCart_authentication), 'name' => 'cart_number', 'value' => old('cart_number', $user->cart_number), 'locked' => $user->identified(), 'numeric' => true, 'ltr' => true])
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
                            'name' => 'nationalCard', 'document' => $nationalCard, 'locked' => $user->identified(),
                        ])
                        <div class="acs-row acs-row--end acs-row--guide">
                            @include('frontend.dashboard.partials.acs-upload', [
                                'label' => 'تصویر سلفی با تعهدنامه و کارت ملی',
                                'name' => 'selfiePicture', 'document' => $selfiePicture, 'locked' => $user->identified(),
                            ])
                            <div class="acs-guide">
                                <p>یک تصویر سلفی واضح بارگذاری کنید که در آن چهره شما، کارت ملی و تعهدنامه امضاشده در دستتان دیده شود. اطلاعات کارت ملی و متن تعهدنامه باید کاملاً خوانا باشند و تصویر بدون ویرایش، فیلتر یا بُرش باشد.</p>
                            </div>
                        </div>
                        @include('frontend.dashboard.partials.acs-upload', [
                            'label' => 'تصویر باشگاه', 'name' => 'clubPicture', 'document' => $clubPicture, 'locked' => $user->hasVerifiedClub(),
                        ])
                        @include('frontend.dashboard.partials.acs-upload', [
                            'label' => 'تصویر تاییدیه کد پستی', 'name' => 'clubZipcode', 'document' => $clubZipcode, 'locked' => $user->hasVerifiedClub(),
                        ])
                        @include('frontend.dashboard.partials.acs-upload', [
                            'label' => 'تصویر مجوز یا پروانه فعالیت', 'name' => 'clubPermit', 'document' => $clubPermit, 'locked' => $user->hasVerifiedClub(),
                        ])
                    </section>
                </div>
                <div class="acs-footer">
                    <button class="acs-submit confirmable" type="submit" @if($user->identified()) disabled @endif>ذخیره تغییرات</button>
                </div>
            </form>
            {{-- phone / email verification post on their own; their fields live in the identity pane via form="" --}}
            <form id="acs-verify-phone" method="POST" action="{{ route('dashboard.settings.verify.data') }}" hidden>@csrf</form>
            <form id="acs-verify-email" method="POST" action="{{ route('dashboard.settings.verify.data') }}" hidden>@csrf</form>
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
            }

            $card.on('click', '.acs-switch__item', function () {
                showTab($(this).data('tab'));
                if (window.matchMedia('(max-width: 767px)').matches) {
                    $card.find('.acs-switch').removeClass('is-open');
                    $card.find('.acs-card__menu').attr('aria-expanded', 'false');
                }
            });

            $card.on('click', '.acs-card__menu', function () {
                var isOpen = $card.find('.acs-switch').toggleClass('is-open').hasClass('is-open');
                $(this).attr('aria-expanded', isOpen ? 'true' : 'false');
            });

            // come back to the tab that was submitted
            $card.on('submit', '.acs-pane', function () {
                try { sessionStorage.setItem(TAB_KEY, $(this).data('pane')); } catch (e) {}
            });
            try {
                var savedTab = sessionStorage.getItem(TAB_KEY);
                if (savedTab) {
                    sessionStorage.removeItem(TAB_KEY);
                    showTab(savedTab);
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
                    url: `{{ route('api.cities') }}`,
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
                    formatter: function (unix) {
                        var pdate = new persianDate(unix);
                        pdate.formatPersian = this.persianDigit;
                        return pdate.format(this.format);
                    },
                    onSelect: function (unix) {
                        $birthdayAlt.val(Math.floor(unix / 1000));
                    },
                    calendarType: 'gregorian',
                    toolbox: {calendarSwitch: {enabled: true}},
                    navigator: {scroll: {enabled: false}},
                    maxDate: new persianDate().add('month', 3).valueOf(),
                });
                $('.pwt-btn-calendar').click();
                if ($birthday.val() !== '') picker.setDate(parseInt($birthdayAlt.val()) * 1000);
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
