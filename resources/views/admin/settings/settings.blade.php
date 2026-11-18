@extends('admin.layouts.master')

@section('title','تنظیمات')
@section('head')
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/dropify/css/dropify.min.css')}}">
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/selectize/selectize.bootstrap4.min.css')}}">

    <!-- Internal Ion.rangeslider css-->
    <link href="{{asset('assets/admin/plugins/ion-rangeslider/css/ion.rangeSlider.css')}}" rel="stylesheet">
    <link href="{{asset('assets/admin/plugins/ion-rangeslider/css/ion.rangeSlider.skinFlat.css')}}" rel="stylesheet">
@endsection
@section('content')
    <!-- Main Content-->
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">تنظیمات</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">تنظیمات</li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                <!-- Row -->
                <div class="row row-sm">
                    <div class="col-lg-12 col-md-12">
                        <div class="card custom-card">
                            <div class="card-body">
                                <div class="p-3 bg-primary mb-3 rounded">
                                    <nav class="nav main-nav main-nav-line main-nav-colored-bg main-nav-dark flex-md-row"
                                         role="tablist">
                                        <a class="nav-link active" id="nav-site-tab" data-toggle="tab"
                                           href="#siteSettings" role="tab" aria-controls="nav-site"
                                           aria-selected="true">تنظیمات سایت</a>

                                        <a class="nav-link " id="nav-auth-tab" data-toggle="tab"
                                           href="#authentication" role="tab" aria-controls="nav-site"
                                           aria-selected="true">احراز هوبت</a>

                                        <a class="nav-link" id="nav-user-tab" data-toggle="tab" href="#loginSettings"
                                           role="tab" aria-controls="nav-user" aria-selected="false">ورود</a>
                                        <a class="nav-link" id="nav-billing-tab" data-toggle="tab" href="#userSettings"
                                           role="tab" aria-controls="nav-billing" aria-selected="false">کاربران</a>
                                        <a class="nav-link" id="nav-gateway-tab" data-toggle="tab"
                                           href="#gatewaySettings" role="tab" aria-controls="nav-gateway"
                                           aria-selected="false">درگاه</a>
                                        <a class="nav-link" id="nav-billing-tab" data-toggle="tab"
                                           href="#financialSettings" role="tab" aria-controls="nav-billing"
                                           aria-selected="false">مالی</a>
                                        <a class="nav-link" id="nav-thumb-tab" data-toggle="tab"
                                           href="#commentsSettings"
                                           role="tab" aria-controls="nav-thumb" aria-selected="false">کامنت ها</a>
                                        <a class="nav-link" id="nav-thumb-tab" data-toggle="tab"
                                           href="#CancelSettings"
                                           role="tab" aria-controls="nav-thumb" aria-selected="false">کنسلی مسابقات</a>
                                        <a class="nav-link" id="nav-thumb-tab" data-toggle="tab"
                                           href="#VipSettings"
                                           role="tab" aria-controls="nav-thumb" aria-selected="false"> VIP</a>

                                    </nav>
                                </div>
                                <form id="settingForm" onsubmit="submitForm()">
                                    @CSRF
                                    <div class="tab-content" id="nav-tabContent">

                                        <div class="tab-pane fade show active" id="siteSettings" role="tabpanel"
                                             aria-labelledby="nav-site-tab">
                                            <div class="form-group">
                                                <label for="app_name" class="form-label">نام سایت</label>
                                                <input type="text" name="appName" id="app_name" class="form-control"
                                                       value="{{$settings['app']['name']}}" required>
                                            </div>
                                            <div class="form-group">
                                                <label for="app_url" class="form-label">آدرس سایت</label>
                                                <input type="text" name="appUrl" id="app_url" class="form-control ltr"
                                                       value="{{$settings['app']['url']}}" required>
                                            </div>



                                            <div class="form-group">
                                                <label for="app_excerpt" class="form-label">توضیحات کوتاه</label>
                                                <input type="text" name="appExcerpt" id="app_excerpt"
                                                       class="form-control"
                                                       value="{{$settings['app']['excerpt']}}">
                                            </div>
                                            <div class="form-group">
                                                <label for="app_description" class="form-label">توضیحات سایت</label>
                                                <textarea id="app_description" name="appDescription"
                                                          class="form-control">{{$settings['app']['description']}}</textarea>
                                            </div>
                                            <div class="form-group">
                                                <label for="search_console_meta" class="form-label">کد متا سرچ کنسول</label>
                                                <textarea id="search_console_meta" name="search_console_meta"
                                                          class="form-control">{{$settings['app']['search_console_meta']}}</textarea>
                                            </div>
                                            <div class="form-group">
                                                <label for="analytics_meta" class="form-label">کد آنالیتیک گوگل </label>
                                                <textarea id="analytics_meta" name="analytics_meta"
                                                          class="form-control">{{$settings['app']['analytics_meta']}}</textarea>
                                            </div>
                                            <div class="form-group">
                                                <label for="app_tags" class="form-label">برچسب های سایت</label>
                                                <input type="text" name="appTags" id="app_tags"
                                                       class="form-control input-tags"
                                                       value="{{$settings['app']['tags']}}">
                                            </div>


                                             <div class="form-group">
                                                <label for="app_tags" class="form-label">بن کلی سیستم</label>
                                                <div class="row mg-t-10">
                                                    <div class="col-lg-3">
                                                        <label class="rdiobox">
                                                            <input name="deactivate_system" value="0"
                                                                   @if($settings['app']['deactivate_system']==0)
                                                                         checked
                                                                   @endif
                                                                   type="radio"> <span> غیرفعال</span>
                                                        </label>
                                                    </div>
                                                    <div class="col-lg-3 mg-t-20 mg-lg-t-0">
                                                        <label class="rdiobox">
                                                            <input  name="deactivate_system" value="1"
                                                                   @if($settings['app']['deactivate_system']?? 0==1)
                                                                      checked
                                                                   @endif
                                                                    type="radio"> <span>فعال </span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>





                                            <div class="form-group">
                                                <label for="app_tags" class="form-label">نحوه دریافت توکن OTP</label>
                                                <div class="row mg-t-10">
                                                    <div class="col-lg-3">
                                                        <label class="rdiobox">
                                                            <input name="OTPtype" value="0"
                                                                   @if($settings['app']['OTPtype']==0)
                                                                       checked
                                                                   @endif
                                                                   type="radio"> <span>ارسال پیامک</span>
                                                        </label>
                                                    </div>
                                                    <div class="col-lg-3 mg-t-20 mg-lg-t-0">
                                                        <label class="rdiobox">
                                                            <input  name="OTPtype" value="1"
                                                                    @if($settings['app']['OTPtype']==1)
                                                                        checked
                                                                    @endif
                                                                    type="radio"> <span>دریافت پیامک </span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>





                                            <div class="form-group">
                                                <label for="app_tags" class="form-label">SMTP تنظیمات</label>
                                            </div>
                                            <div class="row">

                                                <div class="form-group col-lg-3">
                                                    <label for="sss" class="form-label">SMTP سرور</label>
                                                    <input type="text" name="smtp_server" id=""
                                                           class="form-control"
                                                           value="{{$settings['app']['smtp_server']}}">

                                                </div>
                                                <div class="form-group col-lg-3">
                                                    <label for="vvv" class="form-label">SMTP نام کاربری</label>
                                                    <input type="text" name="smtp_user" id=""
                                                           class="form-control"
                                                           value="{{$settings['app']['smtp_user']}}">

                                                </div>
                                                <div class="form-group col-3">
                                                    <label for="aaa" class="form-label">SMTP پسورد</label>
                                                    <input type="text" name="smtp_pass" id=""
                                                           class="form-control"
                                                           value="{{$settings['app']['smtp_pass']}}">
                                                </div>
                                                <div class="form-group col-3">
                                                    <label for="aaa" class="form-label">SMTP پورت</label>
                                                    <input type="text" name="smtp_port" id=""
                                                           class="form-control"
                                                           value="{{$settings['app']['smtp_port']}}">
                                                </div>
                                            </div>




                                            <div class="row">
                                                <div class="form-group col-lg-4">
                                                    <label for="appLogo" class="form-label">لوگو</label>
                                                    <input type="file" id="appLogo" name="appLogo"
                                                           class="dropify mx-auto"
                                                           data-default-file="{{$settings['app']['logo']}}"
                                                           data-allowed-file-extensions="png">
                                                </div>
                                                <div class="form-group col-lg-4">
                                                    <label for="appSmLogo" class="form-label">لوگوی کوچک</label>
                                                    <input type="file" id="appSmLogo" name="appSmLogo"
                                                           class="dropify mx-auto"
                                                           data-default-file="{{$settings['app']['logo-sm']}}"
                                                           data-allowed-file-extensions="png">
                                                </div>
                                                <div class="form-group col-4">
                                                    <label for="appFavicon" class="form-label">فاوآیکن</label>
                                                    <input type="file" id="appFavicon" name="appFavicon"
                                                           class="dropify mx-auto"
                                                           data-default-file="{{$settings['app']['favicon']}}"
                                                           data-min-height="64" data-allowed-file-extensions="ico">
                                                </div>
                                            </div>


                                        </div>

                                        <div class="tab-pane fade show " id="authentication" role="tabpanel"
                                             aria-labelledby="nav-site-tab">

                                            <div class="form-group">
                                                <label for="app_tags" class="form-label">وضیعیت به احراز هویت</label>
                                                <div class="row mg-t-10">
                                                    <div class="col-lg-3">
                                                        <label class="rdiobox">
                                                            <input name="active_authentication" value="0"
                                                                   @if($settings['app']['active_authentication']==0)
                                                                       checked
                                                                   @endif
                                                                   type="radio"> <span>فعال </span>
                                                        </label>
                                                    </div>
                                                    <div class="col-lg-3 mg-t-20 mg-lg-t-0">
                                                        <label class="rdiobox">
                                                            <input  name="active_authentication" value="1"
                                                                    @if($settings['app']['active_authentication']?? 0==1)
                                                                        checked
                                                                    @endif
                                                                    type="radio"> <span>غیرفعال </span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>



                                            <div class="form-group">
                                                <label for="app_tags" class="form-label">کدملی</label>
                                                <div class="row mg-t-10">
                                                    <div class="col-lg-3">
                                                        <label class="rdiobox">
                                                            <input name="require_meli_authentication" value="0"
                                                                   @if(@$settings['app']['require_meli_authentication']==0)
                                                                       checked
                                                                   @endif
                                                                   type="radio">
                                                            <span>اختیاری </span>
                                                        </label>
                                                    </div>
                                                    <div class="col-lg-3 mg-t-20 mg-lg-t-0">
                                                        <label class="rdiobox">
                                                            <input  name="require_meli_authentication" value="1"
                                                                    @if(@$settings['app']['require_meli_authentication'] ?? 0==1)
                                                                        checked
                                                                    @endif
                                                                    type="radio">
                                                            <span>اجباری </span>
                                                        </label>
                                                    </div>

                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label for="app_tags" class="form-label">شماره کارت بانکی</label>
                                                <div class="row mg-t-10">
                                                    <div class="col-lg-3">
                                                        <label class="rdiobox">
                                                            <input name="require_bankCart_authentication" value="0"
                                                                   @if(@$settings['app']['require_bankCart_authentication']==0)
                                                                       checked
                                                                   @endif
                                                                   type="radio">
                                                            <span>اختیاری </span>

                                                        </label>
                                                    </div>
                                                    <div class="col-lg-3 mg-t-20 mg-lg-t-0">
                                                        <label class="rdiobox">
                                                            <input  name="require_bankCart_authentication" value="1"
                                                                    @if(@$settings['app']['require_bankCart_authentication'] ?? 0==1)
                                                                        checked
                                                                    @endif
                                                                    type="radio">
                                                            <span>اجباری </span>
                                                        </label>
                                                    </div>

                                                </div>
                                            </div>


                                            <div class="form-group">
                                                <label for="app_tags" class="form-label">شماره حساب بانک</label>
                                                <div class="row mg-t-10">
                                                    <div class="col-lg-3">
                                                        <label class="rdiobox">
                                                            <input name="require_bankAccountNumber_authentication" value="0"
                                                                   @if(@$settings['app']['require_bankAccountNumber_authentication']==0)
                                                                       checked
                                                                   @endif
                                                                   type="radio">
                                                            <span>اختیاری </span>

                                                        </label>
                                                    </div>
                                                    <div class="col-lg-3 mg-t-20 mg-lg-t-0">
                                                        <label class="rdiobox">
                                                            <input  name="require_bankAccountNumber_authentication" value="1"
                                                                    @if(@$settings['app']['require_bankAccountNumber_authentication'] ?? 0==1)
                                                                        checked
                                                                    @endif
                                                                    type="radio">
                                                            <span>اجباری </span>

                                                        </label>
                                                    </div>

                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label for="app_tags" class="form-label">نام بانک</label>
                                                <div class="row mg-t-10">
                                                    <div class="col-lg-3">
                                                        <label class="rdiobox">
                                                            <input name="require_bankName_authentication" value="0"
                                                                   @if(@$settings['app']['require_bankName_authentication']==0)
                                                                       checked
                                                                   @endif
                                                                   type="radio">
                                                            <span>اختیاری </span>
                                                        </label>
                                                    </div>
                                                    <div class="col-lg-3 mg-t-20 mg-lg-t-0">
                                                        <label class="rdiobox">
                                                            <input  name="require_bankName_authentication" value="1"
                                                                    @if(@$settings['app']['require_bankName_authentication'] ?? 0==1)
                                                                        checked
                                                                    @endif
                                                                    type="radio">
                                                            <span>اجباری </span>
                                                        </label>
                                                    </div>

                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label for="app_tags" class="form-label">شماره شبا</label>
                                                <div class="row mg-t-10">
                                                    <div class="col-lg-3">
                                                        <label class="rdiobox">
                                                            <input name="require_bankSheba_authentication" value="0"
                                                                   @if(@$settings['app']['require_bankSheba_authentication']==0)
                                                                       checked
                                                                   @endif
                                                                   type="radio">
                                                            <span>اختیاری </span>
                                                        </label>
                                                    </div>
                                                    <div class="col-lg-3 mg-t-20 mg-lg-t-0">
                                                        <label class="rdiobox">
                                                            <input  name="require_bankSheba_authentication" value="1"
                                                                    @if(@$settings['app']['require_bankSheba_authentication'] ?? 0==1)
                                                                        checked
                                                                    @endif
                                                                    type="radio">
                                                            <span>اجباری </span>
                                                        </label>
                                                    </div>

                                                </div>
                                            </div>


                                            <div class="form-group">
                                                <label for="app_tags" class="form-label">تصویر کارت ملی</label>
                                                <div class="row mg-t-10">
                                                    <div class="col-lg-3">
                                                        <label class="rdiobox">
                                                            <input name="require_meliPic_authentication" value="0"
                                                                   @if(@$settings['app']['require_meliPic_authentication']==0)
                                                                       checked
                                                                   @endif
                                                                   type="radio">
                                                            <span>اختیاری </span>
                                                        </label>
                                                    </div>
                                                    <div class="col-lg-3 mg-t-20 mg-lg-t-0">
                                                        <label class="rdiobox">
                                                            <input  name="require_meliPic_authentication" value="1"
                                                                    @if(@$settings['app']['require_meliPic_authentication'] ?? 0==1)
                                                                        checked
                                                                    @endif
                                                                    type="radio">
                                                            <span>اجباری </span>
                                                        </label>
                                                    </div>

                                                </div>
                                            </div>

                                            <div class="form-group">
                                                <label for="app_tags" class="form-label">تصویر سلفی با تعهد نامه و کارت ملی</label>
                                                <div class="row mg-t-10">
                                                    <div class="col-lg-3">
                                                        <label class="rdiobox">
                                                            <input name="require_selfiPic_authentication" value="0"
                                                                   @if(@$settings['app']['require_selfiPic_authentication']==0)
                                                                       checked
                                                                   @endif
                                                                   type="radio">
                                                            <span>اختیاری </span>
                                                        </label>
                                                    </div>
                                                    <div class="col-lg-3 mg-t-20 mg-lg-t-0">
                                                        <label class="rdiobox">
                                                            <input  name="require_selfiPic_authentication" value="1"
                                                                    @if(@$settings['app']['require_selfiPic_authentication'] ?? 0==1)
                                                                        checked
                                                                    @endif
                                                                    type="radio">
                                                            <span>اجباری </span>
                                                        </label>
                                                    </div>

                                                </div>
                                            </div>





                                        </div>


                                        <div class="tab-pane fade" id="userSettings" role="tabpanel"
                                             aria-labelledby="nav-gateway-tab">
                                            <small class="text-danger">(تغییرات در این قسمت ترجیحا در صورت هماهنگی با
                                                برنامه نویس انجام شود)</small>
                                            <div class="form-group">
                                                <label class="form-label">شبکه های اجتماعی</label>
                                                <div class="socials">
                                                    @foreach($settings['users']['socials'] as $index => $social)
                                                        <div class="row" data-id="social-{{$index}}">
                                                            <div class="col-xl-2 my-1">
                                                                <input name="socials[{{$index}}][id]"
                                                                       value="{{$social['id'] ?? ''}}" type="text"
                                                                       class="form-control ltr" placeholder="ID"
                                                                       required>
                                                                <small class="form-text text-muted">آیدی برای مثال
                                                                    (instagram)</small>
                                                            </div>
                                                            <div class="col-xl-2 my-1">
                                                                <input type="text" name="socials[{{$index}}][name]"
                                                                       value="{{$social['name'] ?? ''}}" class="form-control"
                                                                       placeholder="Name" required>
                                                                <small class="form-text text-muted">نام فارسی</small>
                                                            </div>
                                                            <div class="col-xl-2 my-1">
                                                                <select name="socials[{{$index}}][type]"
                                                                        class="form-control" required>
                                                                    <option value="social" {{($social['type'] ?? 'social') == "social"?'selected':''}}>
                                                                        شبکه اجتماعی
                                                                    </option>
                                                                    <option value="gamePlatform" {{($social['type'] ?? '') == "gamePlatform"?'selected':''}}>
                                                                        پلتفرم گیمینگ
                                                                    </option>
                                                                </select>
                                                                <small class="form-text text-muted">نوع را انتخاب
                                                                    کنید</small>
                                                            </div>
                                                            <div class="col-xl-2 my-1">
                                                                <input type="text" name="socials[{{$index}}][url]"
                                                                       value="{{$social['url'] ?? ''}}"
                                                                       class="form-control ltr" placeholder="URL"
                                                                       required>
                                                                <small class="form-text text-muted">دقت کنید که آدرسی که
                                                                    قبل از نام کاربری وارد میشود را درج کنید</small>
                                                            </div>
                                                            <div class="col-xl-3 my-1">
                                                                <input type="text" name="socials[{{$index}}][icon]"
                                                                       value="{{$social['icon'] ?? ''}}"
                                                                       class="form-control ltr selector-icon-input"
                                                                       placeholder="icon" required>
                                                                <small class="form-text text-muted">آیکن موردنظر را
                                                                    بصورت html وارد کنید</small>
                                                            </div>
                                                            <div class="col-xl-1 my-1">
                                                                <a class="btn btn-outline-danger"
                                                                   onclick="deleteSocial(`social-{{$index}}`)">حذف</a>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                            <a class="btn btn-sm btn-outline-primary text-white mb-2"
                                               onclick="newSocial()">افزودن شبکه اجتماعی جدید</a>
                                        </div>
                                        <div class="tab-pane fade" id="gatewaySettings" role="tabpanel"
                                             aria-labelledby="nav-gateway-tab">
                                            <div class="form-group">
                                                <label class="form-label">درگاه پیشفرض فعال</label>
                                                <div class="row mg-t-10">
                                                      @foreach((array)@$settings['gateway']['drivers'] as $key => $gateway)
                                                        <div class="col-lg-2 mg-t-20 mg-lg-t-0">
                                                            <label class="rdiobox"><input name="gateway[default]"
                                                                                          value="{{$key}}"
                                                                                          {{$settings['gateway']['default'] == $key ? 'checked':''}}
                                                                                          type="radio"><span>{{@$gateway['name']}}</span></label>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                            @foreach((array)@$settings['gateway']['drivers'] as $key => $gateway)
                                                <div class="form-group mb-4">
                                                    <label class="form-label">{{$gateway['name'] ?? 'درگاه'}}</label>
                                                    @foreach((array)@$gateway['config'] as $config_id => $config_value)
                                                        <input class="form-control ltr m-2" name="gateway[drivers][{{$key}}][config][{{$config_id}}]" placeholder="{{$config_id}}" value="{{$config_value}}" type="text">
                                                    @endforeach
                                                    <small class="form-text text-muted">{{@$gateway['description']}}</small>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="tab-pane fade" id="financialSettings" role="tabpanel"
                                             aria-labelledby="nav-billing-tab">

                                           <div class="form-group">
                                                <label for="SMSCommission" class="form-label">هزینه پیامک</label>
                                                <input type="text" name="SMSCommission" id="SMSCommission" class="form-control ltr"
                                                       value="{{$settings['VIP']['SMSCommission'] }}" required>
                                            </div>

                                            <div class="form-group">
                                                <label for="feePercent" class="form-label">درصد مالیات از هر
                                                    خرید</label>
                                                <input id="feePercent" class="feePercent" name="feePercent" type="text">
                                            </div>
                                            <div class="form-group">
                                                <label for="cashBack" class="form-label">درصد هدیه شارژ کیف پول</label>
                                                <input id="cashBack" class="cashBack" name="cashBack" type="text">
                                            </div>
                                            <div class="form-group">
                                                <label for="app_name" class="form-label">استفاده از کد تخفیف</label>
                                                <label class="custom-switch mt-2 mb-3">
                                                    <input type="checkbox" name="useCoupons"
                                                           {{$settings['financial']['useCoupons'] == '1' ? 'checked':''}} class="custom-switch-input">
                                                    <span class="custom-switch-indicator"></span>
                                                    <span class="custom-switch-description">فعالسازی</span>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="loginSettings" role="tabpanel"
                                             aria-labelledby="nav-user-tab">
                                            <div class="form-group">
                                                <label class="form-label">ورود از طریق دیسکورد</label>
                                                <label class="custom-switch mt-2 mb-3">
                                                    <input type="checkbox" name="loginWithDiscord"
                                                           {{$settings['login']['discordLogin'] == '1' ? 'checked':''}} class="custom-switch-input">
                                                    <span class="custom-switch-indicator"></span>
                                                    <span class="custom-switch-description">فعالسازی</span>
                                                </label>
                                                <div class="col-xl-12">
                                                    <div class="form-group">
                                                        <label class="form-label ltr" for="discordClientId">Discord
                                                            OAuth Client ID</label>
                                                        <input class="form-control" name="discordClientId"
                                                               id="discordClientId"
                                                               value="{{$settings['login']['discordClientId']}}"
                                                               type="text">
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="form-label ltr" for="discordClientSecret">Discord
                                                            OAuth Client Secret</label>
                                                        <input class="form-control" name="discordClientSecret"
                                                               id="discordClientSecret"
                                                               value="{{$settings['login']['discordClientSecret']}}"
                                                               type="text">
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="form-label ltr" for="discordClientRedirect">Discord
                                                            Callback URL</label>
                                                        <input class="form-control" name="discordClientRedirect"
                                                               id="discordClientRedirect"
                                                               value="{{$settings['login']['discordClientRedirect']}}"
                                                               type="url">
                                                        <small class="form-text text-muted">در حالت پیشفرض میبایست این
                                                            آدرس را در فیلد بالا و تنظیمات دیسکورد دولوپر وارد کنید
                                                            : {{route('login.discord.callback')}}</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label">ورود از طریق گوگل</label>
                                                <label class="custom-switch mt-2 mb-3">
                                                    <input type="checkbox" name="loginWithGoogle"
                                                           {{$settings['login']['googleLogin'] == '1' ? 'checked':''}}  class="custom-switch-input">
                                                    <span class="custom-switch-indicator"></span>
                                                    <span class="custom-switch-description">فعالسازی</span>
                                                </label>
                                                <div class="col-xl-12">
                                                    <div class="form-group">
                                                        <label class="form-label ltr" for="googleClientId">Google
                                                            OAuth Client ID</label>
                                                        <input class="form-control" name="googleClientId"
                                                               id="googleClientId"
                                                               value="{{$settings['login']['googleClientId']}}"
                                                               type="text">
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="form-label ltr" for="googleClientSecret">Google
                                                            OAuth Client Secret</label>
                                                        <input class="form-control" name="googleClientSecret"
                                                               id="googleClientSecret"
                                                               value="{{$settings['login']['googleClientSecret']}}"
                                                               type="text">
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="form-label ltr" for="googleClientRedirect">Google
                                                            Callback URL</label>
                                                        <input class="form-control" name="googleClientRedirect"
                                                               id="googleClientRedirect"
                                                               value="{{$settings['login']['googleClientRedirect']}}"
                                                               type="url">
                                                        <small class="form-text text-muted">در حالت پیشفرض میبایست این
                                                            آدرس را در فیلد بالا و تنظیمات گوگل دولوپر وارد کنید
                                                            : {{route('login.google.callback')}}</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label">ورود از طریق فیسبوک</label>
                                                <label class="custom-switch mt-2 mb-3">
                                                    <input type="checkbox" name="loginWithFacebook"
                                                           {{$settings['login']['facebookLogin'] == '1' ? 'checked':''}} class="custom-switch-input">
                                                    <span class="custom-switch-indicator"></span>
                                                    <span class="custom-switch-description">فعالسازی</span>
                                                </label>
                                                <div class="col-xl-12">
                                                    <div class="form-group">
                                                        <label class="form-label ltr" for="facebookClientId">Facebook
                                                            OAuth Client ID</label>
                                                        <input class="form-control" name="facebookClientId"
                                                               id="facebookClientId"
                                                               value="{{$settings['login']['facebookClientId']}}"
                                                               type="text">
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="form-label ltr" for="facebookClientSecret">Facebook
                                                            OAuth Client Secret</label>
                                                        <input class="form-control" name="facebookClientSecret"
                                                               id="facebookClientSecret"
                                                               value="{{$settings['login']['facebookClientSecret']}}"
                                                               type="text">
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="form-label ltr" for="facebookClientRedirect">Facebook
                                                            Callback URL</label>
                                                        <input class="form-control" name="facebookClientRedirect"
                                                               id="facebookClientRedirect"
                                                               value="{{$settings['login']['facebookClientRedirect']}}"
                                                               type="url">
                                                        <small class="form-text text-muted">در حالت پیشفرض میبایست این
                                                            آدرس را در فیلد بالا و تنظیمات فیسبوک دولوپر وارد کنید
                                                            : {{route('login.facebook.callback')}}</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="commentsSettings" role="tabpanel"
                                             aria-labelledby="nav-user-tab">
                                            <div class="form-group">
                                                <label class="form-label">تایید خودکار کامنت ها</label>
                                                <label class="custom-switch mt-2 mb-3">
                                                    <input type="checkbox" name="commentsAutoConfirm"
                                                           {{$settings['comments']['autoConfirm']? 'checked':''}} class="custom-switch-input">
                                                    <span class="custom-switch-indicator"></span>
                                                    <span class="custom-switch-description">فعالسازی</span>
                                                </label>
                                                <small class="form-text text-dark">در صورت فعالسازی کامنت ها بدون نیاز
                                                    به تایید قابل نمایش اند</small>
                                            </div>

                                            <div class="form-group">
                                                <label class="form-label">ثبت کامنت</label>
                                                <label class="custom-switch mt-2 mb-3">
                                                    <input type="checkbox" name="commentsActivate"
                                                           {{$settings['comments']['activate']? 'checked':''}} class="custom-switch-input">
                                                    <span class="custom-switch-indicator"></span>
                                                    <span class="custom-switch-description">غیر فعال سازی</span>
                                                </label>
                                                <small class="form-text text-dark">در صورت غیرفعال سازی، کاربران اجازه ثبت کامنت نخواهند داشت</small>
                                            </div>
                                            <hr>
                                            <h5>محدودیت ضداسپم</h5>
                                            <div class="row">
                                                <div class="col-md-6 form-group"><label>حد نظر در پنجره زمانی</label><input type="number" name="antiSpamCommentsMax" class="form-control" min="1" value="{{$settings['comments']['antiSpamCommentsMax']}}"></div>
                                                <div class="col-md-6 form-group"><label>پنجره نظر (ثانیه)</label><input type="number" name="antiSpamCommentsDecay" class="form-control" min="1" value="{{$settings['comments']['antiSpamCommentsDecay']}}"></div>
                                                <div class="col-md-6 form-group"><label>حد پست در پنجره زمانی</label><input type="number" name="antiSpamPostsMax" class="form-control" min="1" value="{{$settings['comments']['antiSpamPostsMax']}}"></div>
                                                <div class="col-md-6 form-group"><label>پنجره پست (ثانیه)</label><input type="number" name="antiSpamPostsDecay" class="form-control" min="1" value="{{$settings['comments']['antiSpamPostsDecay']}}"></div>
                                                <div class="col-md-6 form-group"><label>حد پیام در دقیقه</label><input type="number" name="antiSpamMessagesMinuteMax" class="form-control" min="1" value="{{$settings['comments']['antiSpamMessagesMinuteMax']}}"></div>
                                                <div class="col-md-6 form-group"><label>حد پیام در ساعت</label><input type="number" name="antiSpamMessagesHourMax" class="form-control" min="1" value="{{$settings['comments']['antiSpamMessagesHourMax']}}"></div>
                                                <div class="col-md-6 form-group"><label>حد فالو/آنفالو</label><input type="number" name="antiSpamFollowsMax" class="form-control" min="1" value="{{$settings['comments']['antiSpamFollowsMax']}}"></div>
                                                <div class="col-md-6 form-group"><label>پنجره فالو/آنفالو (ثانیه)</label><input type="number" name="antiSpamFollowsDecay" class="form-control" min="1" value="{{$settings['comments']['antiSpamFollowsDecay']}}"></div>
                                                <div class="col-md-6 form-group"><label>مدت مسدودی (دقیقه)</label><input type="number" name="antiSpamBlockMinutes" class="form-control" min="1" value="{{$settings['comments']['antiSpamBlockMinutes']}}"></div>
                                                @foreach(['Comments'=>'نظرات','Posts'=>'پست‌ها','Messages'=>'پیام‌ها','Follows'=>'فالو/آنفالو'] as $spamKey => $spamLabel)
                                                    <div class="col-md-6 form-group"><label>{{$spamLabel}}: جلوگیری از تکرار</label><label class="custom-switch d-block"><input type="checkbox" name="antiSpam{{$spamKey}}Duplicate" {{$settings['comments']['antiSpam'.$spamKey.'Duplicate'] ? 'checked' : ''}} class="custom-switch-input"><span class="custom-switch-indicator"></span></label></div>
                                                @endforeach
                                            </div>
                                        </div>

                                        <div class="tab-pane fade  " id="CancelSettings" role="tabpanel"
                                             aria-labelledby="nav-site-tab">

                                            <div class="form-group">
                                                <label for="site_porsant3" class="form-label">چند ساعت قبل از شروع (حضوری)</label>
                                                <input type="text" name="cansel_time_range_offline" id="site_porsant3" class="form-control ltr"
                                                       value="{{$settings['app']['cansel_time_range_offline'] ?? "" }}" required>
                                            </div>
                                            <div class="form-group">
                                                <label for="site_porsant2" class="form-label">چند ساعت قبل از شروع (آنلاین)</label>
                                                <input type="text" name="cansel_time_range_online" id="site_porsant2" class="form-control ltr"
                                                       value="{{$settings['app']['cansel_time_range_online'] ?? 0}}" required>
                                            </div>
                                            <div class="form-group">
                                                <label for="site_porsant4" class="form-label">درصدکسر وجه بخاطرکنسلی  </label>
                                                <input type="text" name="cansel_site_porsant" id="site_porsant4" class="form-control ltr"
                                                       value="{{$settings['app']['cansel_site_porsant'] ?? ""}}" required>
                                            </div>



                                        </div>

                                        @include('admin.settings.Vip')



                                    </div>
                                    <div class="form-group bt">
                                        <input type="submit" class="btn btn-primary" value="ذخیره تنظیمات">
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="request-loader">
                <div class="loader-screen">
                    <div class="loader-animation">
                        <div class="loader-circle"></div>

                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End Main Content-->

    <!--Dropify JS-->
    <script src="{{asset('assets/admin/plugins/dropify/js/dropify.min.js')}}"></script>

    <!--Selectize Js-->
    <script src="{{asset('assets/admin/plugins/selectize/selectize.js')}}"></script>

    <!-- Internal Ion-rangeslider js-->
    <script src="{{asset('assets/admin/plugins/ion-rangeslider/js/ion.rangeSlider.min.js')}}"></script>

    <!-- Custom Scripts-->
    <script>
        function showLoader(){
            $('.request-loader').fadeIn(300);
        }
        function closeLoader(){
            $('.request-loader').fadeOut(300);
        }
        $(".feePercent").ionRangeSlider({
            type: "single",
            min: 0,
            max: 100,
            from: {{$settings['financial']['feePercent']}},
            to: 0,
            grid: true,
        });

        $(".cashBack").ionRangeSlider({
            type: "single",
            min: 0,
            max: 100,
            from: {{$settings['financial']['cashBack']}},
            to: 0,
            grid: true,
        });

        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 1000,
            timerProgressBar: false,
            background: '#f3f4f8',
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        function deleteSocial(id) {
            $(`div[data-id=${id}]`).remove();
        }

        var newSizeCounter = 0;

        function deleteSize(id) {
            $(`div[data-id=${id}]`).remove();
        }

        var socialCounter = 0;

        function newSocial() {
            $('.socials').append(`<div class="row" data-id="social-n${socialCounter}">` +
                `<div class="col-xl-2 my-1">` +
                `<input name="socials[n${socialCounter}][id]" type="text" class="form-control ltr" placeholder="ID" required>` +
                `<small class="form-text text-muted">آیدی برای مثال (instagram)</small>` +
                `</div>` +
                `<div class="col-xl-2 my-1">` +
                `<input type="text" name="socials[n${socialCounter}][name]" class="form-control" placeholder="Name" required>` +
                `<small class="form-text text-muted">نام فارسی</small>` +
                `</div>` +
                `<div class="col-xl-2 my-1">` +
                `<select name="socials[n${socialCounter}][type]" class="form-control" required>` +
                `<option value="social" selected>شبکه اجتماعی</option>` +
                `<option value="gamePlatform">پلتفرم گیمینگ</option>` +
                `</select>` +
                `<small class="form-text text-muted">نوع را انتخاب کنید</small>` +
                `</div>` +
                `<div class="col-xl-2 my-1">` +
                `<input type="text" name="socials[n${socialCounter}][url]" class="form-control ltr" placeholder="URL" required>` +
                `<small class="form-text text-muted">دقت کنید که آدرسی که قبل از نام کاربری وارد میشود را درج کنید</small>` +
                `</div>` +
                `<div class="col-xl-3 my-1">` +
                `<input type="text" name="socials[n${socialCounter}][icon]" class="form-control selector-icon-input ltr" placeholder="icon" required>` +
                `<small class="form-text text-muted">آیکن موردنظر را بصورت html وارد کنید</small>` +
                `</div>` +
                `<div class="col-xl-1 my-1">` +
                `<a class="btn btn-outline-danger" onclick="deleteSocial('social-n${socialCounter}')">حذف</a>` +
                `</div></div>`);
            socialCounter++;
        }

        function submitForm() {
            event.preventDefault();
            const form = $('#settingForm');
            let formData = new FormData(form[0]);
            $.ajax({
                url: `{{route('admin.settings.update')}}`,
                type: `POST`,
                data: formData,
                contentType: false,
                processData: false,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    if (response.ok) {
                        Toast.fire({
                            title: 'تنظیمات با موفقیت آپدیت شد',
                            icon: 'success'
                        });
                    } else {
                        let errorMessage = response.err[Object.keys(response.err)[0]][0];
                        if (errorMessage === undefined) {
                            errorMessage = "مشکلی در ذخیره تغییرات رخ داد";
                        }
                        Toast.fire({
                            icon: 'error',
                            title: errorMessage,
                        });
                    }
                },
                complete: function () {
                    closeLoader();
                }
            });
        }

        $(".input-tags").selectize({
            delimiter: ",",
            persist: false,
            create: function (input) {
                return {
                    value: input,
                    text: input,
                };
            },
        });
        $('.dropify').dropify({
            messages: {
                'default': 'فایل را اینجا رها کنید و یا کلیک کنید',
                'replace': 'برای جایگزین کردن ، فایل را اینجا رها کنید و یا کلیک کنید',
                'remove': 'حذف',
                'error': 'خطایی رخ داد'
            },
            error: {
                'fileSize': 'حجم فایل بیشتر از مقدار مجاز است',
                'minWidth': 'طول تصویر کمتر از حد مجاز است',
                'maxWidth': 'طول تصویر بیشتر از حد مجاز است',
                'minHeight': 'عرض تصویر کمتر از حد مجاز است',
                'maxHeight': 'عرض تصویر بیشتر از حد مجاز است',
                'imageFormat': 'فرمت عکس آپلود شده مجاز نمیباشد'
            }
        });
    </script>
@endsection
