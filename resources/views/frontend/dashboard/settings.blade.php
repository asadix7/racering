@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','تنظیمات حساب کاربری')
@section('content')
    <style>
        .flex-container-game  >form {
            lign-items: center;
            display: flex;
            flex-wrap: wrap;
            flex-direction: row;
            justify-content: space-between;
            margin-top: 32px;
        }
        .flex-container > label {
            background-color: #fdf5e6;
            margin: 10px;
            padding: 20px;
            font-size: 30px;
        }

        .flex{
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-top: 32px;
            flex-direction: row;
        }
        .alert {
            position: relative;
            padding: 0.75rem 1.25rem;
            margin-bottom: 1rem;
            border: 1px solid transparent;
            border-radius: 0.25rem;
        }

        .alert-primary {
            color: #004085;
            background-color: #cce5ff;
            border-color: #b8daff;
        }
        .disabled-tab{
            opacity: 0.7;
            pointer-events: none;
        }
        .settings-progress-container {
            display: flex;
            justify-content: center;
            margin: 20px 0;
        }
        .settings-progress-bar {
            width: 100%;
            background: #f3f3f3;
            border-radius: 5px;
            overflow: hidden;
        }
        .settings-progress {
            height: 20px;
            background: #28a745;
            /*width: 0;*/
            transition: width 0.3s ease;
        }
        .step-container {
            width: 100%;
            display: none;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .step-container.active {
            display: flex;
        }
        .step-buttons {
            width: 100%;
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
        }
        .step-buttons button {
            padding: 10px 20px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 700;
        }
        .step-buttons button:disabled {
            background: #cccccc;
            cursor: not-allowed;
        }
    </style>

    <div class="account-setting-body" data-tabindex="settings">
        <div class="account-setting-body__header tab-title">
            <div class="tickets-body__header-title">تنظیمات حساب
                کاربری</div>
            <!-- Progress Bar -->
            <div class="settings-progress-container">
                <div class="settings-progress-bar">
                    <div class="settings-progress" style="width: {{$completion}}%"></div>
                </div>
            </div>
            <div class="titles">
                <div data-tab="deactivate" data-parent="settings" class="account-setting-body__header-title">غیرفعال یا حذف اکانت</div>
                <div  data-tab="user" data-parent="settings" class="account-setting-body__header-title {{$currentTab=='user' ? 'active' : ''}}"> حساب کاربری</div>
                <div  data-tab="password" data-parent="settings" class="account-setting-body__header-title {{$currentTab=='password' ? 'active' : ''}} {{in_array('password',$activeTabs) ? '' : 'disabled-tab'}}">پسورد</div>
                <div  data-tab="games-id" data-parent="settings" class="account-setting-body__header-title {{$currentTab=='games-id' ? 'active' : ''}} {{in_array('games-id',$activeTabs) ? '' : 'disabled-tab'}}">اکانت های من در بازی ها</div>
                <div  data-tab="authentication" data-parent="settings" class="account-setting-body__header-title {{$currentTab=='authentication' ? 'active' : ''}} {{in_array('authentication',$activeTabs) ? '' : 'disabled-tab'}}">احراز هویت کاربران</div>
                <div data-tab="phone-verify" data-parent="settings" class="account-setting-body__header-title  {{$currentTab=='phone-verify' ? 'active' : ''}} {{in_array('phone-verify',$activeTabs) ? '' : 'disabled-tab'}}">تایید شماره همراه و ایمیل</div>

            </div>

        </div>
        <div class="account-setting-body__form tab-content">

            {{--<form data-tabc="user" data-parent="settings" method="POST" action="{{route('dashboard.settings.account.update')}}" class="basic-information-form" enctype="multipart/form-data">--}}
                {{--@CSRF--}}

                {{--<label for="input-username">نام کاربری--}}
                    {{--@if($user->allow_change_user_name()==1)--}}
                        {{--<input id="input-username"  name="username"--}}
                               {{--type="text" placeholder="نام کاربری" value="{{$user->username}}">--}}
                    {{--@else--}}
                        {{--<input id="input-username" disabled--}}
                               {{--type="text" placeholder="نام کاربری" value="{{$user->username}}">--}}
                    {{--@endif--}}
                    {{--<span class="icon-checkd2"></span>--}}
                {{--</label>--}}

                {{--<label for="input-phone">شماره همراه--}}
                    {{--@if(is_null($user->phone_verified_at))--}}
                        {{--<input id="input-phone" name="phone" type="text" placeholder="شماره همراه را وارد نمائید" maxlength="11" value="{{$user->phone}}">--}}
                    {{--@else--}}
                        {{--<input id="input-phone" disabled name="phone" type="text" placeholder="شماره همراه را وارد نمائید" value="{{$user->phone}}" maxlength="11">--}}
                        {{--<span class="icon-checkd2 d-flex"></span>--}}
                    {{--@endif--}}
                {{--</label>--}}
                {{--<label for="input-email">ایمیل--}}
                    {{--@if(is_null($user->email_verified_at))--}}
                        {{--<input id="input-email" type="email" name="email" placeholder="ایمیل را وارد کنید" value="{{$user->email}}">--}}
                    {{--@else--}}
                        {{--<input id="input-email" disabled type="email" name="email" placeholder="ایمیل را وارد کنید" value="{{$user->email}}">--}}
                        {{--<span class="icon-checkd2"></span>--}}
                    {{--@endif--}}
                {{--</label>--}}
                {{--<label for="input-name">نام نمایشی--}}
                    {{--<input id="input-name" name="displayName" type="text" placeholder="نام نمایشی خود را وارد نمایید" value="{{$user->displayName(false)}}">--}}
                {{--</label>--}}
                {{--<label for="input-province">استان--}}
                    {{--<select id="input-province"--}}

                                {{--onchange="getCities()"--}}
                            {{--name="province"--}}

                            {{--@if($user->change_state)--}}
                                {{--disabled--}}
                                 {{--readonly--}}
                            {{--@else--}}
                            {{--@endif--}}
                           {{-->--}}
                        {{--<option value="">انتخاب کنید</option>--}}
                        {{--@foreach($provinces as $province)--}}
                            {{--<option value="{{$province->id}}" {{(int) $user->province_id === $province->id ?'selected':''}}>{{$province->name}}</option>--}}
                        {{--@endforeach--}}
                    {{--</select>--}}
                {{--</label>--}}
                {{--<label for="input-city">شهر--}}
                    {{--<select id="input-city"--}}
                            {{--@if($user->change_city)--}}
                                  {{--disabled--}}
                            {{--@endif--}}
                            {{--name="city"--}}
                            {{--{{!is_null($user->city()->first())?'data-id='.$user->city()->first()->id:''}}--}}
                           {{-->--}}
                        {{--<option value="">انتخاب کنید</option>--}}
                    {{--</select>--}}
                {{--</label>--}}
                {{--<label for="input-gender">جنسیت--}}
                    {{--<select id="input-gender"--}}
                            {{--@if($user->change_gender)--}}
                             {{--disabled--}}
                            {{--@endif--}}
                            {{--name="gender"--}}
                        {{-->--}}
                        {{--@foreach (config('app.genders') as $gender_id => $gender)--}}
                            {{--<option value="{{$gender_id}}" {{ (int) $user->gender === $gender_id ?'selected':''}}>{{@$gender['name']}}</option>--}}
                        {{--@endforeach--}}
                    {{--</select>--}}
                {{--</label>--}}

                {{--<?php--}}


                    {{--$birthdate = str_contains($user->birthday, "14") ? '' : $user->birthday;--}}

                {{--?>--}}
                {{--<label for="form-game__time-input">تاریخ تولد--}}
                    {{--<div class="form-game__time">--}}
                        {{--<input--}}
                                {{--@if($user->change_age)--}}
                                    {{--disabled--}}
                                {{--@endif--}}
                                {{--id="form-game__time-input" value="{{$birthdate ?? ''}}"--}}
                                {{--type="text" placeholder="یک زمان  انتخاب کنید.">--}}
                        {{--<input--}}
                                {{--@if($user->change_age)--}}
                                 {{--readonly--}}
                                {{--@endif--}}
                                {{--name="birthday"--}}
                                {{--type="hidden" class="startAtAlt" >--}}
                        {{--<span id="span1"></span>--}}
                        {{--<span id="form-game__time-icon" class="icon-calendar"></span>--}}
                    {{--</div>--}}
                {{--</label>--}}

                {{--<label for="input-profile_visibility">نمایش پروفایل--}}
                    {{--<select id="input-profile_visibility" name="visibility">--}}
                        {{--@foreach (config('app.profile_visibility') as $gender_id => $gender)--}}
                            {{--<option value="{{$gender_id}}" {{$user->profile_visibility === $gender_id? 'selected':''}}>{{@$gender['name']}}</option>--}}
                        {{--@endforeach--}}
                    {{--</select>--}}
                {{--</label>--}}




                {{--<label id="social-title">شبکه های اجتماعی</label>--}}
                {{--@foreach($socials as $social)--}}
                    {{--<div class="input-social">--}}
                        {{--<span class="input-social__domain">{{$social['domain']}}</span><span class="input-social__seprator">/</span>--}}
                        {{--<input type="text" name="socials[{{$social['on']}}]" placeholder="آیدی {{$social['name']}}" value="{{@$social['username']}}">--}}
                    {{--</div>--}}
                {{--@endforeach--}}






                {{--<div class="image-profile-section">--}}
                    {{--<div class="image-profile-section__right"><img id="prev-img" src="{{$user->avatar('xs')}}" alt="{{$user->displayName(false)}}" onerror="this.src='/assets/img/default.jpg'"></div>--}}
                    {{--<div class="image-profile-section__center">--}}
                        {{--<div class="image-profile-section__center-title"><span>تصویر پروفایل</span></div>--}}
                        {{--<div class="image-profile-section__center-desc">--}}
                            {{--<span>اگر تصویری انتخاب نشود ، تصویر از <em>Gravatar</em> و ایمیل شما انتخاب می شود</span>--}}
                            {{--<span>حداکثر حجم فایل 2 مگابایت </span>--}}
                        {{--</div>--}}
                    {{--</div>--}}
                    {{--<div class="image-profile-section__left">--}}
                        {{--<span class="icon icon-folder"></span>--}}
                        {{--<span>انتخاب تصویر</span>--}}
                    {{--</div>--}}
                    {{--<input type="file" name="avatar" id="filechooser" accept=".png,.jpg,.jpeg,.gif,.webp">--}}
                {{--</div>--}}
                {{--<div class="bio-textarea">--}}
                    {{--<textarea name="biography" id="bio-textarea" rows="4" placeholder="بیوگرافی خود را وارد نمایید ...">{{$user->biography()}}</textarea>--}}
                {{--</div>--}}
                {{--<div class="subscribe-section">--}}
                    {{--<span id="subscribe-section__title">تنظیمان اعلانات</span>--}}
                    {{--<div>--}}
                        {{--<input name="receive_sms" {{$user->receiveSms() ?'checked':''}} id="c4" type="checkbox">--}}
                        {{--<label for="c4">مایل دریافت پیامک می باشم</label>--}}
                    {{--</div>--}}
                    {{--<div>--}}
                        {{--<input name="email_notifications" {{$user->emailNotifications()?'checked':''}} id="c2" type="checkbox">--}}
                        {{--<label for="c2">اعلان های سیستم را ایمیل کنید</label>--}}
                    {{--</div>--}}

                {{--</div>--}}
                {{--<div class="subscribe-section">--}}
                    {{--<span id="subscribe-section__title">تنظیمات اشتراک در خبرها</span>--}}
                    {{--<div>--}}
                        {{--<input name="email_chats" {{$user->emailChats()?'checked':''}} id="c1" type="checkbox">--}}
                        {{--<label for="c1">پیام های خصوصی جدید را ایمیل کنید</label>--}}
                    {{--</div>--}}

                    {{--<div>--}}
                        {{--<input name="feed_subscription" {{$user->feedSubscription()?'checked':''}} id="c3"--}}
                               {{--type="checkbox">--}}
                        {{--<label for="c3">عضویت در خبرنامه</label>--}}
                    {{--</div>--}}
                {{--</div>--}}
                {{--<button class="btn__submit"--}}
                        {{--type="submit">ذخیره تغییرات--}}
                {{--</button>--}}
            {{--</form>--}}
            <!-- Step-by-Step User Form -->
                <form  data-tabc="user" data-parent="settings" method="POST" action="{{route('dashboard.settings.account.update')}}" class="confirmable-form basic-information-form" enctype="multipart/form-data" id="userForm">
                    @CSRF
                    <input type="hidden" name="step" id="currentStep" value="{{ old('step', 1) }}">

                    <!-- Step 1: Personal Information -->
                    <div class="step-container {{ old('step', 1) == 1 ? 'active' : '' }}" data-step="1">
                        <label for="input-username">نام کاربری
                            @if($user->allow_change_user_name()==1 or is_null($user->allow_change_user_name()))
                                <input id="input-username" name="username" type="text" placeholder="نام کاربری" value="{{ old('username', $user->username) }}">
                            @else
                                <input id="input-username" disabled type="text" placeholder="نام کاربری" value="{{ old('username', $user->username) }}">
                                <span class="icon-checkd2"></span>
                            @endif
                        </label>
                        <label for="input-name">نام نمایشی
                            <input id="input-name" name="displayName" type="text" placeholder="نام نمایشی خود را وارد نمایید" value="{{ old('displayName', $user->displayName(false)) }}">
                        </label>
                        <label for="input-phone">شماره همراه
                            @if(is_null($user->phone_verified_at))
                                <input id="input-phone" name="phone" type="text" placeholder="شماره همراه را وارد نمائید" maxlength="11" value="{{ old('phone', $user->phone) }}">
                            @else
                                <input id="input-phone" disabled name="phone" type="text" placeholder="شماره همراه را وارد نمائید" value="{{ old('phone', $user->phone) }}" maxlength="11">
                                <span class="icon-checkd2 d-flex"></span>
                            @endif
                        </label>
                        {{--<label for="input-email">ایمیل--}}
                            {{--@if(is_null($user->email_verified_at))--}}
                                {{--<input id="input-email" type="email" name="email" placeholder="ایمیل را وارد کنید" value="{{ old('email', $user->email) }}">--}}
                            {{--@else--}}
                                {{--<input id="input-email" disabled type="email" name="email" placeholder="ایمیل را وارد کنید" value="{{ old('email', $user->email) }}">--}}
                                {{--<span class="icon-checkd2"></span>--}}
                            {{--@endif--}}
                        {{--</label>--}}
                        <div class="image-profile-section w-100">
                            <div class="image-profile-section__right"><img id="prev-img" src="{{ $user->avatar('xs') }}" alt="{{ $user->displayName(false) }}" onerror="this.src='/assets/img/default.jpg'"></div>
                            <div class="image-profile-section__center">
                                <div class="image-profile-section__center-title"><span>تصویر پروفایل</span></div>
                                <div class="image-profile-section__center-desc">
                                    <span>اگر تصویری انتخاب نشود، تصویر از <em>Gravatar</em> و ایمیل شما انتخاب می شود</span>
                                    <span>حداکثر حجم فایل 2 مگابایت</span>
                                </div>
                            </div>
                            <div class="image-profile-section__left">
                                <span class="icon icon-folder"></span>
                                <span>انتخاب تصویر</span>
                            </div>
                            <input type="file" name="avatar" id="filechooser" accept=".png,.jpg,.jpeg,.gif,.webp">
                        </div>

                        <div class="step-buttons">
                            <button type="button" id="nextStep1" onclick="nextStep(2)">بعدی</button>
                        </div>
                    </div>

                    <!-- Step 2: Contact Information -->
                    <div class="step-container {{ old('step', 1) == 2 ? 'active' : '' }}" data-step="2">
                        <label for="input-gender">جنسیت
                            <select id="input-gender" name="gender">
                                @foreach (config('app.genders') as $gender_id => $gender)
                                    <option value="{{ $gender_id }}" {{ (int) old('gender', $user->gender) === $gender_id ? 'selected' : '' }}>{{ @$gender['name'] }}</option>
                                @endforeach
                            </select>
                        </label>
                        <?php $birthdate = str_contains(old('birthday', $user->birthday), "14") ? '' : old('birthday', $user->birthday); ?>
                        <label for="form-game__time-input">تاریخ تولد
                            <div class="form-game__time">
                                <input @if($user->change_age) disabled @endif id="form-game__time-input" value="{{ $birthdate ?? '' }}" type="text" placeholder="یک زمان انتخاب کنید.">
                                <input @if($user->change_age) readonly @endif name="birthday" type="hidden" class="startAtAlt" value="{{ Carbon\Carbon::parse($birthdate)->timestamp }}">
                                <span id="span1"></span>
                                <span id="form-game__time-icon" class="icon-calendar"></span>
                            </div>
                        </label>
                        <label for="input-province">استان
                            <select id="input-province" onchange="getCities()" name="province" @if($user->change_state) disabled readonly @endif>
                                <option value="">انتخاب کنید</option>
                                @foreach($provinces as $province)
                                    <option value="{{ $province->id }}" {{ (int) old('province', $user->province_id) === $province->id ? 'selected' : '' }}>{{ $province->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label for="input-city">شهر
                            <select id="input-city" @if($user->change_city) disabled @endif name="city" {{ !is_null($user->city()->first()) ? 'data-id=' . $user->city()->first()->id : '' }}>
                                <option value="">انتخاب کنید</option>
                            </select>
                        </label>
                        <div class="step-buttons">
                            <button type="button" id="nextStep2" onclick="nextStep(3)">بعدی</button>
                            <button class="bg-danger" type="button" id="prevStep2" onclick="prevStep(1)">قبلی</button>
                        </div>
                    </div>

                    <!-- Step 3: Profile Settings -->
                    <div class="step-container {{ old('step', 1) == 3 ? 'active' : '' }}" data-step="3">
                        <label style="max-width: unset;" for="input-profile_visibility">نمایش پروفایل
                            <select id="input-profile_visibility" name="visibility">
                                @foreach (config('app.profile_visibility') as $gender_id => $gender)
                                    <option value="{{ $gender_id }}" {{ old('visibility', $user->profile_visibility) === $gender_id ? 'selected' : '' }}>{{ @$gender['name'] }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label id="social-title">شبکه های اجتماعی</label>
                        @foreach($socials as $social)
                            <div class="input-social">
                                <span class="input-social__domain">{{ $social['domain'] }}</span><span class="input-social__seprator">/</span>
                                <input type="text" name="socials[{{ $social['on'] }}]" placeholder="آیدی {{ $social['name'] }}" value="{{ old('socials.' . $social['on'], @$social['username']) }}">
                            </div>
                        @endforeach

                        <div class="bio-textarea">
                            <textarea name="biography" id="bio-textarea" rows="4" placeholder="بیوگرافی خود را وارد نمایید ...">{{ old('biography', $user->biography()) }}</textarea>
                        </div>
                        <div class="step-buttons">
                            <button type="button" id="nextStep2" onclick="nextStep(4)">بعدی</button>
                            <button class="bg-danger" type="button" id="prevStep2" onclick="prevStep(2)">قبلی</button>
                        </div>
                    </div>

                    <!-- Step 4: Notifications and Subscription -->
                    <div class="step-container {{ old('step', 1) == 4 ? 'active' : '' }}" data-step="4">
                        <div class="subscribe-section">
                            <span id="subscribe-section__title">تنظیمات اعلانات</span>
                            <div>
                                <input name="receive_sms" {{ old('receive_sms', $user->receiveSms()) ? 'checked' : '' }} id="c4" type="checkbox">
                                <label for="c4">مایل دریافت پیامک می باشم</label>
                            </div>
                            <div>
                                <input name="email_notifications" {{ old('email_notifications', $user->emailNotifications()) ? 'checked' : '' }} id="c2" type="checkbox">
                                <label for="c2">اعلان های سیستم را ایمیل کنید</label>
                            </div>
                        </div>
                        <div class="subscribe-section">
                            <span id="subscribe-section__title">تنظیمات اشتراک در خبرها</span>
                            <div>
                                <input name="email_chats" {{ old('email_chats', $user->emailChats()) ? 'checked' : '' }} id="c1" type="checkbox">
                                <label for="c1">پیام های خصوصی جدید را ایمیل کنید</label>
                            </div>
                            <div>
                                <input name="feed_subscription" {{ old('feed_subscription', $user->feedSubscription()) ? 'checked' : '' }} id="c3" type="checkbox">
                                <label for="c3">عضویت در خبرنامه</label>
                            </div>
                        </div>
                        <div class="step-buttons">
                            <button class="bg-success confirmable" type="submit" id="submitStep3">ذخیره تغییرات</button>
                            <button class="bg-danger" type="button" id="prevStep3" onclick="prevStep(2)">قبلی</button>
                        </div>
                    </div>
                </form>
        @if(in_array('password',$activeTabs))
            <!-- reset-password-form -->
            <div class="reset-password mt-0" data-tabc="password" data-parent="settings">
                <form method="POST" action="{{route('dashboard.settings.password.update')}}" class="reset-password__form mt-0">
                    @CSRF

                    @if(!$user->allow_change_pass())
                        <label for="input-curent-pass">پسورد فعلی
                            <div class="input-parent">

                            <input id="input-curent-pass" name="currentPassword" type="password" placeholder="پسورد فعلی را وارد نمائید" class="pass-user">
                            <span class="icon-eye-off show-pass" style="cursor: pointer"></span>
                            </div>
                        </label>
                    @endif
                    <label for="new-pass">پسورد جدید
                        <div class="input-parent">
                            <input id="new-pass" type="password" name="password" placeholder="پسورد جدید را وارد نمائید" minlength="8" class="pass-user">
                            <span class="icon-eye-off show-pass" style="cursor: pointer"></span>
                        </div>
                    </label>
                    <label for="renew-pass">تکرار پسورد جدید
                        <div class="input-parent">
                            <input id="renew-pass" type="password" name="password_confirmation" placeholder="تکرار پسورد جدید را وارد نمائید" minlength="8" class="pass-user">
                            <span class="icon-eye-off show-pass" style="cursor: pointer"></span>
                        </div>
                    </label>
                    <button class="btn__submit" type="submit">ذخیره تغییرات</button>
                </form>
            </div>

            @endif


            <div class="reset-password mt-0" data-tabc="deactivate" data-parent="settings">

                <form style="align-items: flex-start;" method="POST" action="{{route('dashboard.settings.deactivateAccount')}}"
                      class="reset-password__form mt-0" id="">
                    @CSRF

                    <label for="input-deactivateAccount">غیرفعال یا حذف اکانت
                        <select id="input-deactivateAccount"
                                name="deactivateAccount"
                        >
                            <option value="">انتخاب کنید</option>

                        @foreach (config('app.account_visibility') as $itemID => $itemValue)
                                <option value="{{$itemID}}" >{{@$itemValue['name']}}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="btn__submit"
                            onclick="return confirm('آیا ازانجام این درخواست اطمینان دارید ؟')"
                        type="submit">ذخیره تغییرات</button>

                </form>
            </div>


        @if(in_array('phone-verify', $activeTabs))

            <!-- ACTIVE PHONE NUMBER -->
<div data-tabc="phone-verify" data-parent="settings" >
            <div class="reset-password mt-0">

                <form method="POST" action="{{route('dashboard.settings.verify.data')}}" class="reset-password__form mt-0">
                    @CSRF
                    @if(is_phone_active())
                        <div class="blue-tick-verify">
                            <span><em><i class="icon-blue-tick"></i></em> شماره همراه <em>تایید</em> شده است</span>
                        </div>
                    @else
                        <label for="renew-pass">
                            <div class="input-parent">
                                <input id="renew-pass" value="" name="user_device"
                                       placeholder="شماره همراه"
                                       type="text"
                                       minlength="8" class="pass-user">
                            </div>
                        </label>
                        <button class="btn__submit" type="submit">درخواست تایید</button>
                    @endif
                </form>
            </div>

            <!-- ACTIVE Email -->




            <div class="reset-password mt-0">

                <form method="POST" action="{{route('dashboard.settings.verify.data')}}" class="reset-password__form">
                    @CSRF
                    @if(is_email_active())
                        <div class="blue-tick-verify">
                            <span><em><i class="icon-blue-tick"></i></em> ایمیل شما <em>تایید</em> شده است</span>
                        </div>
                    @else
                        <label for="renew-pass">
                            <div class="input-parent">
                                <input id="renew-pass" value="" name="user_device"
                                       placeholder="آدرس ایمیل"
                                       type="email"
                                       minlength="8" class="pass-user">
                            </div>
                        </label>
                        <button class="btn__submit" type="submit">درخواست تایید</button>
                    @endif
                </form>
            </div>
</div>
    @endif

        @if(in_array('games-id', $activeTabs))

            <!--  GAmes ID -->

            <div class="flex-container-game mt-0" data-tabc="games-id" data-parent="settings" >

                <form method="POST" action="{{route('dashboard.settings.account.updateUsernameGames')}}" class="reset-password__form mt-0">
                    @CSRF




                    @if($profileGames->count() >0)

                        @foreach($profileGames as $profileGame)

                            <label class="game-id">پلتفرم
                                <select name="gameid[]">
                                    <option value="">انتخاب کنید</option>
                                    @foreach($consoles as $game)
                                        <option value="{{$game->id}}" {{$profileGame->console_id == $game->id?'selected':''}}>{{$game->name}}</option>
                                    @endforeach
                                </select>
                            </label>

                            <label class="usergameid">آی دی بازی
                                <input id=""  name="gameUsername[]"
                                       type="text" placeholder="نام کاربری" value="{{$profileGame->account_name}}">
                            </label>
                        @endforeach

                    @else
                        <label class="game-id">پلتفرم
                            <select name="gameid[]">
                                <option value="">انتخاب کنید</option>
                                @foreach($consoles as $game)
                                    <option value="{{$game->id}}">{{$game->name}}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="usergameid">آی دی بازی
                            <input id=""  name="gameUsername[]"
                                   type="text" placeholder="نام کاربری" value="">
                        </label>

                    @endif





                    <div class="col-xl-4">
                        <a  id="cloneButton" data-last="3" class="btn__submit font-weight-bold" style="background-color: #ffff;border: 1px solid;color: #3eb151; padding: 5px; margin-top: 25px; "
                           href="#" >افزودن جدید
                            <i class="icon-plus"></i>
                        </a>
                    </div>

                    <div class="w-100">
                        <div id="add_game_ids" class="flex">

                        </div>
                    </div>


                    <button class="btn__submit" type="submit"> ثبت</button>

                </form>
            </div>
        @endif

            {{--@if(in_array('authentication', $activeTabs))--}}

            {{--<!-- user-authentication-form -->--}}
                {{--<div data-tabc="authentication" data-parent="settings" class="user-authentication mt-0">--}}
                    {{--<form method="POST" action="{{route('dashboard.settings.identify')}}" class="user-authentication__form confirmable-form mt-0"  enctype="multipart/form-data">--}}
                        {{--@CSRF--}}
                        {{--<label for="input-name">نام--}}
                            {{--<input id="input-name" {{$user->identified()?'disabled':''}} name="first_name" type="text" placeholder="نام را وارد نمایید" value="{{$user->fname}}">--}}
                            {{--@if($user->identified())--}}
                                {{--<span class="icon-checkd2"></span>--}}
                            {{--@endif--}}
                        {{--</label>--}}
                        {{--<label for="input-family">نام خانوادگی--}}
                            {{--<input id="input-family" {{$user->identified()?'disabled':''}} name="last_name" type="text" placeholder="نام خانوادگی را وارد کنید" value="{{$user->lname}}">--}}
                            {{--@if($user->identified())--}}
                                {{--<span class="icon-checkd2"></span>--}}
                            {{--@endif--}}
                        {{--</label>--}}
                        {{--<label for="input-codeMelli">--}}
                            {{--کدملی--}}
                            {{--@if($require_meli_authentication)--}}
                                {{--(اجباری)--}}
                            {{--@else--}}
                                 {{--(اختیاری)--}}
                            {{--@endif--}}
                            {{--<input id="input-codeMelli" {{$user->identified() ? 'disabled': ''}}--}}
                            {{--name="code_melli" type="text" placeholder="کدملی را وارد کنید" value="{{old('game_id') ?? $user->code_melli}}">--}}
                            {{--@if($user->identified())--}}
                                {{--<span class="icon-checkd2"></span>--}}
                            {{--@endif--}}
                        {{--</label>--}}

                        {{--<label for="input-cart-number">شماره کارت بانکی--}}
                            {{--@if($require_bankCart_authentication)--}}
                                {{--(اجباری)--}}
                            {{--@else--}}
                                 {{--(اختیاری)--}}
                            {{--@endif--}}

                            {{--<input id="input-cart-number"  {{$user->identified() ? 'disabled': ''}} name="cart_number" type="text" placeholder="شماره کارت بانکی را وارد کنید" value="{{$user->cart_number}}">--}}
                            {{--@if($user->identified())--}}
                                {{--<span class="icon-checkd2"></span>--}}
                            {{--@endif--}}
                        {{--</label>--}}


                        {{--<label for="input-shomareh-hessab">--}}
                            {{--شماره حساب بانک--}}
                            {{--@if($require_bankAccountNumber_authentication)--}}
                                {{--(اجباری)--}}
                            {{--@else--}}
                                 {{--(اختیاری)--}}
                            {{--@endif--}}
                            {{--<input id="input-shomareh-hessab" {{!is_null($bankAccount) && $bankAccount->status == 1?'disabled':''}} name="bank_account" value="{{!is_null($bankAccount)?$bankAccount->account_number:''}}" type="text" placeholder="وارد نمایید" maxlength="32">--}}
                            {{--@if(!is_null($bankAccount) && $bankAccount->status == 1)--}}
                                {{--<span class="icon-checkd2"></span>--}}
                            {{--@endif--}}
                            {{--@if(!is_null($bankAccount) && $bankAccount->status == 2)--}}
                                {{--<span class="identify-alert failed">--}}
                                            {{--<span class="alert-icon icon-alert-tiangle"></span>--}}
                                            {{--{{config("app.identifyStatuses.{$bankAccount->status}")}}--}}
                                        {{--</span>--}}
                            {{--@endif--}}
                        {{--</label>--}}
                        {{--<label for="bank-name">--}}
                            {{--نام بانک--}}
                            {{--@if($require_bankName_authentication)--}}
                                {{--(اجباری)--}}
                            {{--@else--}}
                                 {{--(اختیاری)--}}
                            {{--@endif--}}

                            {{--<input id="bank-name" name="bank_name" {{!is_null($bankAccount) && $bankAccount->status == 1?'disabled':''}} type="text" value="{{!is_null($bankAccount)?$bankAccount->name:''}}" placeholder="نام بانک" maxlength="32">--}}
                            {{--@if(!is_null($bankAccount) && $bankAccount->status == 1)--}}
                                {{--<span class="icon-checkd2"></span>--}}
                            {{--@endif--}}
                            {{--@if(!is_null($bankAccount) && $bankAccount->status == 2)--}}
                                {{--<span class="identify-alert failed">--}}
                                                {{--<span class="alert-icon icon-alert-tiangle"></span>--}}
                                                {{--{{config("app.identifyStatuses.{$bankAccount->status}")}}--}}
                                            {{--</span>--}}
                            {{--@endif--}}
                        {{--</label>--}}
                        {{--<label class="" for="input-sheba">--}}
                            {{--شماره شبا--}}
                            {{--@if($require_bankSheba_authentication)--}}
                                {{--(اجباری)--}}
                            {{--@else--}}
                                 {{--(اختیاری)--}}
                            {{--@endif--}}
                            {{--<input id="input-sheba" name="bank_iban" {{!is_null($bankAccount) && $bankAccount->status == 1?'disabled':''}} value="{{!is_null($bankAccount)?str_replace('IR','',$bankAccount->iban):''}}" type="text" placeholder="انتخاب نمایید" maxlength="26">--}}
                            {{--@if(!is_null($bankAccount) && $bankAccount->status == 1)--}}
                                {{--<span class="icon-checkd2"></span>--}}
                            {{--@else--}}
                                {{--<span class="prev">IR</span>--}}
                            {{--@endif--}}
                            {{--@if(!is_null($bankAccount) && $bankAccount->status == 2)--}}
                                {{--<span class="identify-alert failed">--}}
                                                {{--<span class="alert-icon icon-alert-tiangle"></span>--}}
                                                {{--{{config("app.identifyStatuses.{$bankAccount->status}")}}--}}
                                            {{--</span>--}}
                            {{--@endif--}}
                        {{--</label>--}}
                        {{--<label for="input-meli-pic">تصویر کارت ملی--}}
                            {{--@if($require_meliPic_authentication)--}}
                                {{--(اجباری)--}}
                            {{--@else--}}
                                 {{--(اختیاری)--}}
                            {{--@endif--}}
                            {{--<div id="meli-pic">--}}
                                {{--@if(!is_null($nationalCard))--}}
                                    {{--<img class="prev-pic" src="{{ asset('uploads/' . $nationalCard->mediaUrl('thumb')) }}" alt="تصویر کارت ملی">--}}
                                    {{--<span class="placeholder-text">{{config("app.identifyStatuses.{$nationalCard->status}")}}</span>--}}
                                {{--@endif--}}
                                {{--@if($user->identified())--}}
                                    {{--<span class="icon-checkd2"></span>--}}
                                {{--@else--}}
                                    {{--<span class="btn-select">انتخاب</span>--}}
                                {{--@endif--}}
                            {{--</div>--}}
                            {{--<input id="input-meli-pic" {{$user->identified()?'disabled':''}} name="nationalCard" type="file" placeholder="تصویر کارت ملی">--}}
                        {{--</label>--}}
                        {{--<label for="input-selfie">تصویر سلفی با تعهد نامه و کارت ملی--}}
                            {{--@if($require_selfiPic_authentication)--}}
                                {{--(اجباری)--}}
                            {{--@else--}}
                                 {{--(اختیاری)--}}
                            {{--@endif--}}
                            {{--<div id="selfie">--}}
                                {{--@if(!is_null($selfiePicture))--}}
                                    {{----}}
                                                                    {{--<img class="prev-pic"  src="{{ url('/private-file/' . ltrim($selfiePicture->mediaUrl('thumb'), '/')) }}" alt="تصویر سلفی با تعهد نامه و کارت ملی">--}}
                                    {{----}}
                                    {{--<img class="prev-pic" src="{{ asset('uploads/' . $selfiePicture->mediaUrl('thumb')) }}" alt="تصویر سلفی">--}}
                                    {{--<span class="placeholder-text">{{config("app.identifyStatuses.{$selfiePicture->status}")}}</span>--}}
                                {{--@endif--}}
                                {{--@if($user->identified())--}}
                                    {{--<span class="icon-checkd2"></span>--}}
                                {{--@else--}}
                                    {{--<span class="btn-select">انتخاب</span>--}}
                                {{--@endif--}}
                            {{--</div>--}}
                            {{--<input id="input-selfie" {{$user->identified()?'disabled':''}} name="selfiePicture" type="file" placeholder="تصویر سلفی">--}}
                        {{--</label>--}}
                        {{--<div class="alert alert-primary" role="alert">--}}
                            {{--پر کردن تمام فیلدهای مربوط به حساب بانکی الزامی است. لطفا تمام فیلدهای مربوط به شماره حساب، شماره کارت و شماره شبا و نام بانک را به شکل کامل پر کنید.--}}
                        {{--</div>--}}

                        {{--@if(!$user->identified())--}}
                            {{--<div class="blue-tick-verify">--}}
                                {{--<span class="alert-icon icon-alert-tiangle"></span>--}}
                                {{--<span>جهت دریافت<em><i class="icon-blue-tick"></i>تیک آبی</em> فیلد های بالا باید تایید شود.</span>--}}
                            {{--</div>--}}
                        {{--@else--}}
                            {{--<div class="blue-tick-verify">--}}
                                {{--<span><em><i class="icon-blue-tick"></i></em> شما <em>احراز هویت</em> شده اید</span>--}}
                            {{--</div>--}}
                        {{--@endif--}}
                        {{--<hr>--}}
                        {{--<label for="input-club-pic">تصویر باشگاه--}}
                            {{--<div id="club-pic">--}}
                                {{--@if(!is_null($clubPicture))--}}
                                    {{--<img class="prev-pic" src="{{ asset('uploads/' . $clubPicture->mediaUrl('thumb')) }}" alt="تصویر باشگاه ">--}}
                                    {{--<span class="placeholder-text">{{config("app.identifyStatuses.{$clubPicture->status}")}}</span>--}}
                                {{--@endif--}}
                                {{--@if($user->hasVerifiedClub())--}}
                                    {{--<span class="icon-checkd2"></span>--}}
                                {{--@else--}}
                                    {{--<span class="btn-select">انتخاب</span>--}}
                                {{--@endif--}}
                            {{--</div>--}}
                            {{--<input id="input-club-pic" name="clubPicture" {{$user->hasVerifiedClub()?'disabled':''}} type="file" placeholder="تصویر باشگاه">--}}
                        {{--</label>--}}
                        {{--<label for="input-post-pic">تاییدیه کد پستی--}}
                            {{--<div id="post-pic">--}}
                                {{--@if(!is_null($clubZipcode))--}}
                                    {{--<img class="prev-pic" src="{{ asset('uploads/' . $clubZipcode->mediaUrl('thumb')) }}" alt="تصویر  تاییدیه کد پستی ">--}}

                                    {{--<span class="placeholder-text">{{config("app.identifyStatuses.{$clubZipcode->status}")}}</span>--}}
                                {{--@endif--}}
                                {{--@if($user->hasVerifiedClub())--}}
                                    {{--<span class="icon-checkd2"></span>--}}
                                {{--@else--}}
                                    {{--<span class="btn-select">انتخاب</span>--}}
                                {{--@endif--}}
                            {{--</div>--}}
                            {{--<input id="input-post-pic" name="clubZipcode" {{$user->hasVerifiedClub()?'disabled':''}} type="file" placeholder="تاییدیه کد پستی">--}}
                        {{--</label>--}}
                        {{--<label for="input-permission-pic">--}}
                            {{--مجوز یا پروانه فعالیت--}}
                            {{--<div id="permission-pic">--}}
                                {{--@if(!is_null($clubPermit))--}}
                                    {{--<img class="prev-pic" src="{{ asset('uploads/' . $clubPermit->mediaUrl('thumb')) }}" alt="تصویر سلفی با تعهد نامه و کارت ملی">--}}
                                    {{--<span class="placeholder-text">{{config("app.identifyStatuses.{$clubPermit->status}")}}</span>--}}
                                {{--@endif--}}
                                {{--@if($user->hasVerifiedClub())--}}
                                    {{--<span class="icon-checkd2"></span>--}}
                                {{--@else--}}
                                    {{--<span class="btn-select">انتخاب</span>--}}
                                {{--@endif--}}
                            {{--</div>--}}
                            {{--<input id="input-permission-pic" name="clubPermit" {{$user->hasVerifiedClub()?'disabled':''}} type="file" placeholder="پروانه فعالیت">--}}
                        {{--</label>--}}
                        {{--<button class="btn__submit"{{$user->identified()?' disabled':''}} type="submit">ذخیره تغییرات</button>--}}
                    {{--</form>--}}
                {{--</div>--}}
            {{--@endif--}}
                @if(in_array('authentication', $activeTabs))
                <!-- user-authentication-form -->
                    <div data-tabc="authentication" data-parent="settings" class="user-authentication mt-0">
                        <form method="POST" action="{{route('dashboard.settings.identify')}}" class="user-authentication__form confirmable-form mt-0" enctype="multipart/form-data" id="authForm">
                            @CSRF
                            <input type="hidden" name="step" id="authCurrentStep" value="{{ old('step', 1) }}">

                            <!-- Step 1: Personal Information -->
                            <div class="step-container {{ old('step', 1) == 1 ? 'active' : '' }}" data-step="1">
                                <label for="input-name">نام
                                    <input id="input-name" {{ $user->identified() ? 'disabled' : '' }} name="first_name" type="text" placeholder="نام را وارد نمایید" value="{{ old('first_name', $user->fname) }}">
                                    @if($user->identified())
                                        <span class="icon-checkd2"></span>
                                    @endif
                                </label>
                                <label for="input-family">نام خانوادگی
                                    <input id="input-family" {{ $user->identified() ? 'disabled' : '' }} name="last_name" type="text" placeholder="نام خانوادگی را وارد کنید" value="{{ old('last_name', $user->lname) }}">
                                    @if($user->identified())
                                        <span class="icon-checkd2"></span>
                                    @endif
                                </label>
                                <label for="input-codeMelli">
                                    کدملی
                                    @if($require_meli_authentication)
                                        (اجباری)
                                    @else
                                        (اختیاری)
                                    @endif
                                    <input id="input-codeMelli" {{ $user->identified() ? 'disabled' : '' }} name="code_melli" type="text" placeholder="کدملی را وارد کنید" value="{{ old('code_melli', old('game_id') ?? $user->code_melli) }}">
                                    @if($user->identified())
                                        <span class="icon-checkd2"></span>
                                    @endif
                                </label>
                                <div class="step-buttons">
                                    <button type="button" id="authNextStep1" onclick="nextAuthStep(2)">بعدی</button>
                                </div>
                            </div>

                            <!-- Step 2: Bank Information -->
                            <div class="step-container {{ old('step', 1) == 2 ? 'active' : '' }}" data-step="2">
                                <label for="input-cart-number">شماره کارت بانکی
                                    @if($require_bankCart_authentication)
                                        (اجباری)
                                    @else
                                        (اختیاری)
                                    @endif
                                    <input id="input-cart-number" {{ $user->identified() ? 'disabled' : '' }} name="cart_number" type="text" placeholder="شماره کارت بانکی را وارد کنید" value="{{ old('cart_number', $user->cart_number) }}">
                                    @if($user->identified())
                                        <span class="icon-checkd2"></span>
                                    @endif
                                </label>
                                <label for="input-shomareh-hessab">
                                    شماره حساب بانک
                                    @if($require_bankAccountNumber_authentication)
                                        (اجباری)
                                    @else
                                        (اختیاری)
                                    @endif
                                    <input id="input-shomareh-hessab" {{ !is_null($bankAccount) && $bankAccount->status == 1 ? 'disabled' : '' }} name="bank_account" value="{{ old('bank_account', !is_null($bankAccount) ? $bankAccount->account_number : '') }}" type="text" placeholder="وارد نمایید" maxlength="32">
                                    @if(!is_null($bankAccount) && $bankAccount->status == 1)
                                        <span class="icon-checkd2"></span>
                                    @endif
                                    @if(!is_null($bankAccount) && $bankAccount->status == 2)
                                        <span class="identify-alert failed">
                            <span class="alert-icon icon-alert-tiangle"></span>
                            {{ config("app.identifyStatuses.{$bankAccount->status}") }}
                        </span>
                                    @endif
                                </label>
                                <label for="bank-name">
                                    نام بانک
                                    @if($require_bankName_authentication)
                                        (اجباری)
                                    @else
                                        (اختیاری)
                                    @endif
                                    <input id="bank-name" name="bank_name" {{ !is_null($bankAccount) && $bankAccount->status == 1 ? 'disabled' : '' }} type="text" value="{{ old('bank_name', !is_null($bankAccount) ? $bankAccount->name : '') }}" placeholder="نام بانک" maxlength="32">
                                    @if(!is_null($bankAccount) && $bankAccount->status == 1)
                                        <span class="icon-checkd2"></span>
                                    @endif
                                    @if(!is_null($bankAccount) && $bankAccount->status == 2)
                                        <span class="identify-alert failed">
                            <span class="alert-icon icon-alert-tiangle"></span>
                            {{ config("app.identifyStatuses.{$bankAccount->status}") }}
                        </span>
                                    @endif
                                </label>
                                <label class="" for="input-sheba">
                                    شماره شبا
                                    @if($require_bankSheba_authentication)
                                        (اجباری)
                                    @else
                                        (اختیاری)
                                    @endif
                                    <input id="input-sheba" name="bank_iban" {{ !is_null($bankAccount) && $bankAccount->status == 1 ? 'disabled' : '' }} value="{{ old('bank_iban', !is_null($bankAccount) ? str_replace('IR', '', $bankAccount->iban) : '') }}" type="text" placeholder="انتخاب نمایید" maxlength="26">
                                    @if(!is_null($bankAccount) && $bankAccount->status == 1)
                                        <span class="icon-checkd2"></span>
                                    @else
                                        <span class="prev">IR</span>
                                    @endif
                                    @if(!is_null($bankAccount) && $bankAccount->status == 2)
                                        <span class="identify-alert failed">
                            <span class="alert-icon icon-alert-tiangle"></span>
                            {{ config("app.identifyStatuses.{$bankAccount->status}") }}
                        </span>
                                    @endif
                                </label>
                                <div class="step-buttons">
                                    <button type="button" id="authNextStep2" onclick="nextAuthStep(3)">بعدی</button>
                                    <button type="button" id="authPrevStep2" class="bg-danger" onclick="prevAuthStep(1)">قبلی</button>
                                </div>
                            </div>

                            <!-- Step 3: Identification Documents -->
                            <div class="step-container {{ old('step', 1) == 3 ? 'active' : '' }}" data-step="3">
                                <label for="input-meli-pic">تصویر کارت ملی
                                    @if($require_meliPic_authentication)
                                        (اجباری)
                                    @else
                                        (اختیاری)
                                    @endif
                                    <div id="meli-pic">
                                        @if(!is_null($nationalCard))
                                            <img class="prev-pic" src="{{ asset('uploads/' . $nationalCard->mediaUrl('thumb')) }}" alt="تصویر کارت ملی">
                                            <span class="placeholder-text">{{ config("app.identifyStatuses.{$nationalCard->status}") }}</span>
                                        @endif
                                        @if($user->identified())
                                            <span class="icon-checkd2"></span>
                                        @else
                                            <span class="btn-select">انتخاب</span>
                                        @endif
                                    </div>
                                    <input id="input-meli-pic" {{ $user->identified() ? 'disabled' : '' }} name="nationalCard" type="file" placeholder="تصویر کارت ملی">
                                </label>
                                <label for="input-selfie">تصویر سلفی با تعهد نامه و کارت ملی
                                    @if($require_selfiPic_authentication)
                                        (اجباری)
                                    @else
                                        (اختیاری)
                                    @endif
                                    <div id="selfie">
                                        @if(!is_null($selfiePicture))
                                            <img class="prev-pic" src="{{ asset('uploads/' . $selfiePicture->mediaUrl('thumb')) }}" alt="تصویر سلفی">
                                            <span class="placeholder-text">{{ config("app.identifyStatuses.{$selfiePicture->status}") }}</span>
                                        @endif
                                        @if($user->identified())
                                            <span class="icon-checkd2"></span>
                                        @else
                                            <span class="btn-select">انتخاب</span>
                                        @endif
                                    </div>
                                    <input id="input-selfie" {{ $user->identified() ? 'disabled' : '' }} name="selfiePicture" type="file" placeholder="تصویر سلفی">
                                </label>
                                <label for="input-club-pic">تصویر باشگاه
                                    <div id="club-pic">
                                        @if(!is_null($clubPicture))
                                            <img class="prev-pic" src="{{ asset('uploads/' . $clubPicture->mediaUrl('thumb')) }}" alt="تصویر باشگاه ">
                                            <span class="placeholder-text">{{ config("app.identifyStatuses.{$clubPicture->status}") }}</span>
                                        @endif
                                        @if($user->hasVerifiedClub())
                                            <span class="icon-checkd2"></span>
                                        @else
                                            <span class="btn-select">انتخاب</span>
                                        @endif
                                    </div>
                                    <input id="input-club-pic" name="clubPicture" {{ $user->hasVerifiedClub() ? 'disabled' : '' }} type="file" placeholder="تصویر باشگاه">
                                </label>
                                <label for="input-post-pic">تاییدیه کد پستی
                                    <div id="post-pic">
                                        @if(!is_null($clubZipcode))
                                            <img class="prev-pic" src="{{ asset('uploads/' . $clubZipcode->mediaUrl('thumb')) }}" alt="تصویر  تاییدیه کد پستی ">
                                            <span class="placeholder-text">{{ config("app.identifyStatuses.{$clubZipcode->status}") }}</span>
                                        @endif
                                        @if($user->hasVerifiedClub())
                                            <span class="icon-checkd2"></span>
                                        @else
                                            <span class="btn-select">انتخاب</span>
                                        @endif
                                    </div>
                                    <input id="input-post-pic" name="clubZipcode" {{ $user->hasVerifiedClub() ? 'disabled' : '' }} type="file" placeholder="تاییدیه کد پستی">
                                </label>
                                <label for="input-permission-pic">
                                    مجوز یا پروانه فعالیت
                                    <div id="permission-pic">
                                        @if(!is_null($clubPermit))
                                            <img class="prev-pic" src="{{ asset('uploads/' . $clubPermit->mediaUrl('thumb')) }}" alt="تصویر سلفی با تعهد نامه و کارت ملی">
                                            <span class="placeholder-text">{{ config("app.identifyStatuses.{$clubPermit->status}") }}</span>
                                        @endif
                                        @if($user->hasVerifiedClub())
                                            <span class="icon-checkd2"></span>
                                        @else
                                            <span class="btn-select">انتخاب</span>
                                        @endif
                                    </div>
                                    <input id="input-permission-pic" name="clubPermit" {{ $user->hasVerifiedClub() ? 'disabled' : '' }} type="file" placeholder="پروانه فعالیت">
                                </label>
                                <div class="alert alert-primary" role="alert">
                                    پر کردن تمام فیلدهای مربوط به حساب بانکی الزامی است. لطفا تمام فیلدهای مربوط به شماره حساب، شماره کارت و شماره شبا و نام بانک را به شکل کامل پر کنید.
                                </div>
                                @if(!$user->identified())
                                    <div class="blue-tick-verify">
                                        <span class="alert-icon icon-alert-tiangle"></span>
                                        <span>جهت دریافت<em><i class="icon-blue-tick"></i>تیک آبی</em> فیلد های بالا باید تایید شود.</span>
                                    </div>
                                @else
                                    <div class="blue-tick-verify">
                                        <span><em><i class="icon-blue-tick"></i></em> شما <em>احراز هویت</em> شده اید</span>
                                    </div>
                                @endif
                                <div class="step-buttons">
                                    <button class="bg-success confirmable" {{ $user->identified() ? 'disabled' : '' }} type="submit">ذخیره تغییرات</button>
                                    <button type="button" id="authPrevStep3" class="bg-danger" onclick="prevAuthStep(2)">قبلی</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <!-- Deactive Account -->
                @endif


        </div>

            <div class="overlay {{request()->has('register') ? 'd-block' : 'd-none'}}">
                <div class="popup">
                    <div class="content box-div ">
                        <form method="POST" action="{{route('dashboard.settings.account.update')}}">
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
                            <input type="hidden" name="redirect" value="{{request()->redirect}}">

                            <div class="box-div__final-amount mx-auto" style="width: 250px;">

                                        <input class="off-coupon" style="border: 1px solid;"
                                               name="displayName" required placeholder="نام نمایشی">
                                <input type="hidden" name="register" value="1">
                                        <button type="submit" style="width:100px;padding: 10px 0 10px 0;font-size:16px">


                                            ذخیره
</button>
                            </div>
                        </form>
                    </div>
        </div>
    </div>
@endsection

@section('script')

    <script>
        let provinceElement = $('select[name=province]');
        let cityElement = $('select[name=city]');


        $(document).ready(function(){

            $(document).on("click", '.confirmable', function (e) {
                e.preventDefault();
                const $form = $(this).parents('form');
                showDashConfirm({
                    title: 'آیا از ذخیره فرم اطمینان دارید؟ در صورت تایید، بعضی از موارد قابل ویرایش نیستند.',
                    confirmText: 'تأیید',
                    cancelText: 'ویرایش',
                    danger: false,
                }).then((confirmed) => {
                    if (confirmed) {
                        $form.submit();
                    }
                });
            });
            var $selectProvince = $('#input-province').selectize();
            @if($user->change_state)
                // Disable selectize
                $selectProvince[0].selectize.disable();
            @endif

            if($('#input-province').val() !== ""){
                getCities(true);
            }


            $("#cloneButton").click(function(e) {
                    e.preventDefault();
                $.ajax({
                    url: `{{route('dashboard.usergames')}}`,
                    type: "GET",
                    data: {
                        'province_id': 0
                    },
                    success: function(response){
                        $("#add_game_ids").append(response.success);
                        $("select").selectize();
                    },
                    error: function (xhr){
                        showError(xhr.status);
                    }
                });

            });

            const picker = $(".form-game__time #form-game__time-input").pDatepicker({
                "format": "YYYY/MM/DD",
                formatter: function(unix){
                    // $('.form-game__time input.startAtAlt').val(parseInt(parseInt(unix) / 1000));
                    let self = this;
                    let pdate = new persianDate(unix);
                    pdate.formatPersian = this.persianDigit;
                    return pdate.format(self.format);
                },
                onSelect: function (unix) {
                    // Update the hidden input with the selected Unix timestamp (in seconds)
                    $('.form-game__time input.startAtAlt').val(Math.floor(unix / 1000));
                },
                calendarType: 'gregorian',
                toolbox: {
                    calendarSwitch: {
                        enabled: true
                    }
                },
                navigator:{
                    scroll:{
                        enabled: false
                    }
                },
                maxDate: new persianDate().add('month', 3).valueOf(),
            });
            $('.pwt-btn-calendar').click();
            picker.setDate(parseInt($('.form-game__time input.startAtAlt').val()) * 1000 );




        });

        function getCities(init = false){
            $.ajax({
                url: `{{route('api.cities')}}`,
                type: "GET",
                data: {
                    'province_id': provinceElement.val()
                },
                success: function(response){
                    cityElement[0].selectize.setValue("");
                    cityElement[0].selectize.clearOptions();
                    if(response.ok) {
                        response.cities.forEach(function(city){
                            cityElement[0].selectize.addOption({value:city.id,text:city.name});
                        });
                    }
                    if(init){
                        cityElement[0].selectize.setValue(cityElement.data('id'));
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                }
            });
        }
        // Step navigation
        function nextStep(step) {
            $('#currentStep').val(step);
            $('.step-container').removeClass('active');
            $(`[data-step="${step}"]`).addClass('active');
        }

        function prevStep(step) {
            $('#currentStep').val(step);
            $('.step-container').removeClass('active');
            $(`[data-step="${step}"]`).addClass('active');
        }
        // Authentication step navigation
        function nextAuthStep(step) {
            $('#authCurrentStep').val(step);
            $('.step-container').removeClass('active');
            $(`[data-step="${step}"]`).addClass('active');
        }

        function prevAuthStep(step) {
            $('#authCurrentStep').val(step);
            $('.step-container').removeClass('active');
            $(`[data-step="${step}"]`).addClass('active');
        }
    </script>
    @include('frontend.layouts.alerts')

@endsection
