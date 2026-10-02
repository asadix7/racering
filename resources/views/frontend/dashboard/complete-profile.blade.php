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

    </style>

    <div class="account-setting-body" data-tabindex="settings">
        <div class="account-setting-body__header tab-title">
            <div class="tickets-body__header-title">تنظیمات حساب
                کاربری</div>

            <div class="titles">
                <div active data-tab="user" data-parent="settings" class="account-setting-body__header-title active"> حساب کاربری</div>
                <div data-tab="password" data-parent="settings" class="account-setting-body__header-title">پسورد</div>
                <div data-tab="authentication" data-parent="settings" class="account-setting-body__header-title">احراز هویت کاربران</div>
                <div data-tab="deactivate" data-parent="settings" class="account-setting-body__header-title">غیرفعال یا حذف اکانت</div>
                <div data-tab="phone-verify" data-parent="settings" class="account-setting-body__header-title">تایید شماره همراه و ایمیل</div>
                <div data-tab="games-id" data-parent="settings" class="account-setting-body__header-title">اکانت های من در بازی ها</div>

            </div>

        </div>
        <div class="account-setting-body__form tab-content">

            <form data-tabc="user" data-parent="settings" method="POST" action="{{route('dashboard.settings.account.update')}}" class="basic-information-form" enctype="multipart/form-data">
                @CSRF

                <label for="input-username">نام کاربری
                    @if($user->allow_change_user_name()==1)
                        <input id="input-username"  name="username"
                               type="text" placeholder="نام کاربری" value="{{$user->username}}">
                    @else
                        <input id="input-username" disabled
                               type="text" placeholder="نام کاربری" value="{{$user->username}}">
                    @endif
                    <span class="icon-checkd2"></span>
                </label>

                <label for="input-phone">شماره همراه
                    @if(is_null($user->phone_verified_at))
                        <input id="input-phone" name="phone" type="text" placeholder="شماره همراه را وارد نمائید" maxlength="11" value="{{$user->phone}}">
                    @else
                        <input id="input-phone" disabled name="phone" type="text" placeholder="شماره همراه را وارد نمائید" value="{{$user->phone}}" maxlength="11">
                        <span class="icon-checkd2 d-flex"></span>
                    @endif
                </label>
                <label for="input-email">ایمیل
                    @if(is_null($user->email_verified_at))
                        <input id="input-email" type="email" name="email" placeholder="ایمیل را وارد کنید" value="{{$user->email}}">
                    @else
                        <input id="input-email" disabled type="email" name="email" placeholder="ایمیل را وارد کنید" value="{{$user->email}}">
                        <span class="icon-checkd2"></span>
                    @endif
                </label>
                <label for="input-name">نام نمایشی
                    <input id="input-name" name="displayName" type="text" placeholder="نام نمایشی خود را وارد نمایید" value="{{$user->displayName(false)}}">
                </label>
                <label for="input-province">استان
                    <select id="input-province"

                                onchange="getCities()"
                            name="province"

                            @if($user->change_state)
                                disabled
                                 readonly
                            @else
                            @endif
                           >
                        <option value="">انتخاب کنید</option>
                        @foreach($provinces as $province)
                            <option value="{{$province->id}}" {{(int) $user->province_id === $province->id ?'selected':''}}>{{$province->name}}</option>
                        @endforeach
                    </select>
                </label>
                <label for="input-city">شهر
                    <select id="input-city"
                            @if($user->change_city)
                                  disabled
                            @endif
                            name="city"
                            {{!is_null($user->city()->first())?'data-id='.$user->city()->first()->id:''}}
                           >
                        <option value="">انتخاب کنید</option>
                    </select>
                </label>
                <label for="input-gender">جنسیت
                    <select id="input-gender"
                            @if($user->change_gender)
                             disabled
                            @endif
                            name="gender"
                        >
                        @foreach (config('app.genders') as $gender_id => $gender)
                            <option value="{{$gender_id}}" {{ (int) $user->gender === $gender_id ?'selected':''}}>{{@$gender['name']}}</option>
                        @endforeach
                    </select>
                </label>

                <?php


                    $birthdate = str_contains($user->birthday, "14") ? '' : $user->birthday;

                ?>
                <label for="form-game__time-input">تاریخ تولد
                    <div class="form-game__time">
                        <input
                                @if($user->change_age)
                                    disabled
                                @endif
                                id="form-game__time-input" value="{{$birthdate ?? ''}}"
                                type="text" placeholder="یک زمان  انتخاب کنید.">
                        <input
                                @if($user->change_age)
                                 readonly
                                @endif
                                name="birthday"
                                type="hidden" class="startAtAlt" >
                        <span id="span1"></span>
                        <span id="form-game__time-icon" class="icon-calendar"></span>
                    </div>
                </label>

                <label for="input-profile_visibility">نمایش پروفایل
                    <select id="input-profile_visibility" name="visibility">
                        @foreach (config('app.profile_visibility') as $gender_id => $gender)
                            <option value="{{$gender_id}}" {{$user->profile_visibility === $gender_id? 'selected':''}}>{{@$gender['name']}}</option>
                        @endforeach
                    </select>
                </label>




                <label id="social-title">شبکه های اجتماعی</label>
                @foreach($socials as $social)
                    <div class="input-social">
                        <span class="input-social__domain">{{$social['domain']}}</span><span class="input-social__seprator">/</span>
                        <input type="text" name="socials[{{$social['on']}}]" placeholder="آیدی {{$social['name']}}" value="{{@$social['username']}}">
                    </div>
                @endforeach






                <div class="image-profile-section">
                    <div class="image-profile-section__right"><img id="prev-img" src="{{$user->avatar('xs')}}" alt="{{$user->displayName(false)}}" onerror="this.src='/assets/img/default.jpg'"></div>
                    <div class="image-profile-section__center">
                        <div class="image-profile-section__center-title"><span>تصویر پروفایل</span></div>
                        <div class="image-profile-section__center-desc">
                            <span>اگر تصویری انتخاب نشود ، تصویر از <em>Gravatar</em> و ایمیل شما انتخاب می شود</span>
                            <span>حداکثر حجم فایل 2 مگابایت </span>
                        </div>
                    </div>
                    <div class="image-profile-section__left">
                        <span class="icon icon-folder"></span>
                        <span>انتخاب تصویر</span>
                    </div>
                    <input type="file" name="avatar" id="filechooser" accept=".png,.jpg,.jpeg,.gif,.webp">
                </div>
                <div class="bio-textarea">
                    <textarea name="biography" id="bio-textarea" rows="4" placeholder="بیوگرافی خود را وارد نمایید ...">{{$user->biography()}}</textarea>
                </div>
                <div class="subscribe-section">
                    <span id="subscribe-section__title">تنظیمان اعلانات</span>
                    <div>
                        <input name="receive_sms" {{$user->receiveSms() ?'checked':''}} id="c4" type="checkbox">
                        <label for="c4">مایل دریافت پیامک می باشم</label>
                    </div>
                    <div>
                        <input name="email_notifications" {{$user->emailNotifications()?'checked':''}} id="c2" type="checkbox">
                        <label for="c2">اعلان های سیستم را ایمیل کنید</label>
                    </div>

                </div>
                <div class="subscribe-section">
                    <span id="subscribe-section__title">تنظیمات اشتراک در خبرها</span>
                    <div>
                        <input name="email_chats" {{$user->emailChats()?'checked':''}} id="c1" type="checkbox">
                        <label for="c1">پیام های خصوصی جدید را ایمیل کنید</label>
                    </div>

                    <div>
                        <input name="feed_subscription" {{$user->feedSubscription()?'checked':''}} id="c3"
                               type="checkbox">
                        <label for="c3">عضویت در خبرنامه</label>
                    </div>
                </div>
                <button class="btn__submit"
                        type="submit">ذخیره تغییرات
                </button>
            </form>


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



            <!-- user-authentication-form -->
            <div data-tabc="authentication" data-parent="settings" class="user-authentication mt-0">
                <form method="POST" action="{{route('dashboard.settings.identify')}}" class="user-authentication__form mt-0"  enctype="multipart/form-data">
                    @CSRF
                    <label for="input-name">نام
                        <input id="input-name" {{$user->identified()?'disabled':''}} name="first_name" type="text" placeholder="نام را وارد نمایید" value="{{$user->fname}}">
                        @if($user->identified())
                            <span class="icon-checkd2"></span>
                        @endif
                    </label>
                    <label for="input-family">نام خانوادگی
                        <input id="input-family" {{$user->identified()?'disabled':''}} name="last_name" type="text" placeholder="نام خانوادگی را وارد کنید" value="{{$user->lname}}">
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
                        <input id="input-codeMelli" {{$user->identified() ? 'disabled': ''}}
                        name="code_melli" type="text" placeholder="کدملی را وارد کنید" value="{{old('game_id') ?? $user->code_melli}}">
                        @if($user->identified())
                            <span class="icon-checkd2"></span>
                        @endif
                    </label>

                    <label for="input-cart-number">شماره کارت بانکی
                        @if($require_bankCart_authentication)
                            (اجباری)
                        @else
                             (اختیاری)
                        @endif

                        <input id="input-cart-number"  {{$user->identified() ? 'disabled': ''}} name="cart_number" type="text" placeholder="شماره کارت بانکی را وارد کنید" value="{{$user->cart_number}}">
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
                        <input id="input-shomareh-hessab" {{!is_null($bankAccount) && $bankAccount->status == 1?'disabled':''}} name="bank_account" value="{{!is_null($bankAccount)?$bankAccount->account_number:''}}" type="text" placeholder="وارد نمایید" maxlength="32">
                        @if(!is_null($bankAccount) && $bankAccount->status == 1)
                            <span class="icon-checkd2"></span>
                        @endif
                        @if(!is_null($bankAccount) && $bankAccount->status == 2)
                            <span class="identify-alert failed">
                                            <span class="alert-icon icon-alert-tiangle"></span>
                                            {{config("app.identifyStatuses.{$bankAccount->status}")}}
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

                        <input id="bank-name" name="bank_name" {{!is_null($bankAccount) && $bankAccount->status == 1?'disabled':''}} type="text" value="{{!is_null($bankAccount)?$bankAccount->name:''}}" placeholder="نام بانک" maxlength="32">
                        @if(!is_null($bankAccount) && $bankAccount->status == 1)
                            <span class="icon-checkd2"></span>
                        @endif
                        @if(!is_null($bankAccount) && $bankAccount->status == 2)
                            <span class="identify-alert failed">
                                                <span class="alert-icon icon-alert-tiangle"></span>
                                                {{config("app.identifyStatuses.{$bankAccount->status}")}}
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
                        <input id="input-sheba" name="bank_iban" {{!is_null($bankAccount) && $bankAccount->status == 1?'disabled':''}} value="{{!is_null($bankAccount)?str_replace('IR','',$bankAccount->iban):''}}" type="text" placeholder="انتخاب نمایید" maxlength="26">
                        @if(!is_null($bankAccount) && $bankAccount->status == 1)
                            <span class="icon-checkd2"></span>
                        @else
                            <span class="prev">IR</span>
                        @endif
                        @if(!is_null($bankAccount) && $bankAccount->status == 2)
                            <span class="identify-alert failed">
                                                <span class="alert-icon icon-alert-tiangle"></span>
                                                {{config("app.identifyStatuses.{$bankAccount->status}")}}
                                            </span>
                        @endif
                    </label>
                    <label for="input-meli-pic">تصویر کارت ملی
                        @if($require_meliPic_authentication)
                            (اجباری)
                        @else
                             (اختیاری)
                        @endif
                        <div id="meli-pic">
                            @if(!is_null($nationalCard))
                                <img class="prev-pic" src="{{ asset('uploads/' . $nationalCard->mediaUrl('thumb')) }}" alt="تصویر کارت ملی">
                                <span class="placeholder-text">{{config("app.identifyStatuses.{$nationalCard->status}")}}</span>
                            @endif
                            @if($user->identified())
                                <span class="icon-checkd2"></span>
                            @else
                                <span class="btn-select">انتخاب</span>
                            @endif
                        </div>
                        <input id="input-meli-pic" {{$user->identified()?'disabled':''}} name="nationalCard" type="file" placeholder="تصویر کارت ملی">
                    </label>
                    <label for="input-selfie">تصویر سلفی با تعهد نامه و کارت ملی
                        @if($require_selfiPic_authentication)
                            (اجباری)
                        @else
                             (اختیاری)
                        @endif
                        <div id="selfie">
                            @if(!is_null($selfiePicture))
{{--
                                <img class="prev-pic"  src="{{ url('/private-file/' . ltrim($selfiePicture->mediaUrl('thumb'), '/')) }}" alt="تصویر سلفی با تعهد نامه و کارت ملی">
--}}
                                <img class="prev-pic" src="{{ asset('uploads/' . $selfiePicture->mediaUrl('thumb')) }}" alt="تصویر سلفی">
                                <span class="placeholder-text">{{config("app.identifyStatuses.{$selfiePicture->status}")}}</span>
                            @endif
                            @if($user->identified())
                                <span class="icon-checkd2"></span>
                            @else
                                <span class="btn-select">انتخاب</span>
                            @endif
                        </div>
                        <input id="input-selfie" {{$user->identified()?'disabled':''}} name="selfiePicture" type="file" placeholder="تصویر سلفی">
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
                    <hr>
                    <label for="input-club-pic">تصویر باشگاه
                        <div id="club-pic">
                            @if(!is_null($clubPicture))
                                <img class="prev-pic" src="{{ asset('uploads/' . $clubPicture->mediaUrl('thumb')) }}" alt="تصویر باشگاه ">
                                <span class="placeholder-text">{{config("app.identifyStatuses.{$clubPicture->status}")}}</span>
                            @endif
                            @if($user->hasVerifiedClub())
                                <span class="icon-checkd2"></span>
                            @else
                                <span class="btn-select">انتخاب</span>
                            @endif
                        </div>
                        <input id="input-club-pic" name="clubPicture" {{$user->hasVerifiedClub()?'disabled':''}} type="file" placeholder="تصویر باشگاه">
                    </label>
                    <label for="input-post-pic">تاییدیه کد پستی
                        <div id="post-pic">
                            @if(!is_null($clubZipcode))
                                <img class="prev-pic" src="{{ asset('uploads/' . $clubZipcode->mediaUrl('thumb')) }}" alt="تصویر  تاییدیه کد پستی ">

                                <span class="placeholder-text">{{config("app.identifyStatuses.{$clubZipcode->status}")}}</span>
                            @endif
                            @if($user->hasVerifiedClub())
                                <span class="icon-checkd2"></span>
                            @else
                                <span class="btn-select">انتخاب</span>
                            @endif
                        </div>
                        <input id="input-post-pic" name="clubZipcode" {{$user->hasVerifiedClub()?'disabled':''}} type="file" placeholder="تاییدیه کد پستی">
                    </label>
                    <label for="input-permission-pic">
                        مجوز یا پروانه فعالیت
                        <div id="permission-pic">
                            @if(!is_null($clubPermit))
                                <img class="prev-pic" src="{{ asset('uploads/' . $clubPermit->mediaUrl('thumb')) }}" alt="تصویر سلفی با تعهد نامه و کارت ملی">
                                <span class="placeholder-text">{{config("app.identifyStatuses.{$clubPermit->status}")}}</span>
                            @endif
                            @if($user->hasVerifiedClub())
                                <span class="icon-checkd2"></span>
                            @else
                                <span class="btn-select">انتخاب</span>
                            @endif
                        </div>
                        <input id="input-permission-pic" name="clubPermit" {{$user->hasVerifiedClub()?'disabled':''}} type="file" placeholder="پروانه فعالیت">
                    </label>
                    <button class="btn__submit"{{$user->identified()?' disabled':''}} type="submit">ذخیره تغییرات</button>
                </form>
            </div>
            <!-- Deactive Account  -->

            <div class="reset-password mt-0" data-tabc="deactivate" data-parent="settings">

                <form method="POST" action="{{route('dashboard.settings.deactivateAccount')}}"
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





        </div>
    </div>
@endsection

@section('script')

    <script>
        let provinceElement = $('select[name=province]');
        let cityElement = $('select[name=city]');


        $(document).ready(function(){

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

            $(".form-game__time #form-game__time-input").pDatepicker({
                "format": "YYYY/MM/DD",
                formatter: function(unix){
                    $('.form-game__time input.startAtAlt').val(parseInt(parseInt(unix) / 1000));
                    let self = this;
                    let pdate = new persianDate(unix);
                    pdate.formatPersian = this.persianDigit;
                    return pdate.format(self.format);
                },
                calendarType: 'persian',
                toolbox: {
                    calendarSwitch: {
                        enabled: false
                    }
                },
                navigator:{
                    scroll:{
                        enabled: false
                    }
                },
                maxDate: new persianDate().add('month', 3).valueOf(),
            });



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

    </script>
    @include('frontend.layouts.alerts')

@endsection
