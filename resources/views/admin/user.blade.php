@inject('requestData', 'Illuminate\Http\Request')

@extends('admin.layouts.master')
@section('title','مشخصات کاربر '.$user->displayName(false))
@section('head')
    <link href="{{asset('assets/admin/plugins/filepond/filepond.min.css')}}" rel="stylesheet">
    <link href="{{asset('assets/admin/plugins/filepond/filepond-plugin-image-preview.min.css')}}" rel="stylesheet">
    <link href="{{asset('assets/admin/plugins/selectize/selectize.bootstrap4.min.css')}}" rel="stylesheet">
@endsection
@section('content')
<!-- Main Content-->
<div class="main-content side-content pt-0">
<div class="container-fluid">
<div class="inner-body">
<!-- Page Header -->
<div class="page-header">
<div>
<h2 class="main-content-title tx-24 mg-b-5">مشخصات کاربر</h2>
<ol class="breadcrumb">
<li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
<li class="breadcrumb-item active">کاربران</li>
<li class="breadcrumb-item" aria-current="page">مشخصات کاربر</li>
</ol>
</div>
</div>
<!-- End Page Header -->

<!-- Row -->
<div class="row square">
<div class="col-lg-12 col-md-12">
<div class="card custom-card">
<div class="c-card-body card-body">
    <div class="panel profile-cover">
        <div class="c-profile-cover__img profile-cover__img">
            <img src="{{$user->avatar()}}" alt="{{$user->displayName(false)}}"  onerror="this.src='/assets/img/default.jpg'">
            <h3 class="h3">{{$user->displayName()}}</h3>
        </div>
        <div class="btn-profile">
            <button class="btn btn-rounded toggleFollowEvent {{has_like($user)?'btn-outline-danger':'btn-danger'}}" data-type="{{morphName($user)}}" data-id="{{$user->id}}">
                <i class="fa fa-plus"></i>
                <span>{{has_like($user)?'دنبال نکن':'دنبال کردن'}}</span>
            </button>
            <button class="btn btn-rounded btn-success" data-target="#new-ticket" data-toggle="modal">
                <i class="fa fa-comment"></i>
                <span>ارسال تیکت</span>
            </button>
        </div>
        <div class="c-profile-cover__action profile-cover__action bg-img"></div>
        <div class="profile-cover__info">
            <ul class="nav">
                <li><strong>{{$user->countFollowers()}}</strong> دنبال کننده</li>
                <li><strong>{{$user->countFollowings()}}</strong> دنبال کردن</li>
                <li><strong>{{$user->rank}}</strong> امتیاز ها (برای رنک)</li>
            </ul>
        </div>
    </div>

    <div class="profile-tab tab-menu-heading">
        <nav class="nav main-nav-line p-3 tabs-menu profile-nav-line bg-gray-100">
            <a class="nav-link{{tabSelector(Session::get('status'),'about')}}" data-toggle="tab" href="#about">درباره</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'editProfile')}}" data-toggle="tab" href="#editProfile">پروفایل</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'settings')}}" data-toggle="tab" href="#settings">تنظیمات حساب</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'finance')}}" data-toggle="tab" href="#finance"> مالی</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'walletReport')}}" data-toggle="tab" href="#walletReport"> گزارشات کیف پول</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'checkouts')}}" data-toggle="tab" href="#checkouts"> تسویه حساب ها</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'financialManagement')}}" data-toggle="tab" href="#financialManagement"> سوابق مالی</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'documents')}}" data-toggle="tab" href="#documents">مدارک</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'cards')}}" data-toggle="tab" href="#cards">کارت های بانکی</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'ban')}}" data-toggle="tab" href="#ban">محدودیت ها</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'posts')}}" data-toggle="tab" href="#posts">پست ها</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'comments')}}" data-toggle="tab" href="#comments">دیدگاه  ها</a>
            <a class="nav-link{{tabSelector(Session::get('status'),'logs')}}" data-toggle="tab" href="#logs">تاریخچه </a>
            <a class="nav-link{{tabSelector(Session::get('status'),'logs')}}" data-toggle="tab" href="#deleted">حذفیات  </a>
        </nav>
    </div>
</div>
</div>
</div>
</div>

<!-- Row -->
<div class="row row-sm">
<div class="col-lg-12 col-md-12">
<div class="card custom-card main-content-body-profile">
<div class="tab-content">
    <div class="main-content-body tab-pane p-4 border-top-0{{tabSelector(Session::get('status'),'about')}}" id="about">
        <div class="card-body p-0 border p-0 rounded-10">
            <div class="p-4">
                <h4 class="tx-15 text-uppercase mb-3">استاتوس کاربر</h4>
                <div class="m-t-30">
                    <p class="text-muted tx-13 m-b-0">{{!empty($user->status())?$user->status():'متنی وارد نشده است'}}</p>
                </div>
            </div>
            @php($participations = $user->participatedCompetitions()->get())
            @php($competitions = $user->competitions()->get())
            @if(count($participations) > 0 || count($competitions) > 0)
            <div class="border-top"></div>
            <div class="p-4">
                <label class="main-content-label tx-13 mg-b-20">مسابقات</label>
                <div class="d-sm-flex">
                    <div class="demo-avatar-group my-auto float-right">
                            @foreach($competitions as $competition)
                                <div class="main-img-user avatar-sm">
                                    <a href="{{$competition->url()}}"><img data-placement="top" data-toggle="tooltip" class="rounded-circle" src="{{$competition->thumbnail('dropzone')}}" title="{{$competition->title}}/برگذار کننده"></a>
                                </div>
                            @endforeach
                            @foreach($participations as $competition)
                                <div class="main-img-user avatar-sm">
                                    <a href="{{$competition->url()}}"><img data-placement="top" data-toggle="tooltip" class="rounded-circle" src="{{$competition->thumbnail('dropzone')}}" title="{{$competition->title}}/شرکت کننده"></a>
                                </div>
                            @endforeach
                    </div>
                </div>
            </div>
            @endif
            @if(count($events = $user->events()->get()) > 0)
                <div class="border-top"></div>
                <div class="p-4">
                    <label class="main-content-label tx-13 mg-b-20">ایونت های ایجاد شده</label>
                    <div class="d-sm-flex">
                        <div class="demo-avatar-group my-auto float-right">
                            @foreach($events as $event)
                                <div class="main-img-user avatar-sm">
                                    <a href="{{$event->url()}}"><img data-placement="top" data-toggle="tooltip" title="{{$event->title}}" class="rounded-circle" src="{{$event->thumbnail()->url('small')}}" data-original-title="{{$event->title}}"></a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
            <div class="border-top"></div>
            <div class="p-4">
                <label class="main-content-label tx-13 mg-b-20">مخاطب</label>
                <div class="d-sm-flex">
                    <div class="mg-sm-l-20 mg-b-10">
                        <div class="main-profile-contact-list">
                            <div class="media">
                                <div class="media-icon bg-primary-transparent text-primary"> <i class="icon ion-md-phone-portrait"></i> </div>
                                <div class="media-body"> <span>شماره همراه</span>
                                    <div> {{!is_null($user->phone)?$user->phone:'وارد نشده'}} </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mg-sm-l-20 mg-b-10">
                        <div class="main-profile-contact-list">
                            <div class="media">
                                <div class="media-icon bg-success-transparent text-success"> <i class="icon ion-logo-slack"></i> </div>
                                <div class="media-body"> <span>نام کاربری</span>
                                    <div style="direction: ltr;"><a href="{{$user->url()}}">{{'@'.$user->username}}</a></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="">
                        <div class="main-profile-contact-list">
                            <div class="media">
                                <div class="media-icon bg-info-transparent text-info"> <i class="icon ion-md-locate"></i> </div>
                                <div class="media-body"> <span>محل زندگی</span>
                                    <div> {{!is_null($country = $user->country()->first())?$country->name.' ، ':'وارد نشده'}}
                                        {{!is_null($province = $user->province()->first())?$province->name.' ، ':'وارد نشده'}}
                                        {{!is_null($city = $user->city()->first())?$city->name:'وارد نشده'}}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @if(count($socials = $user->socials(false,true)) > 0)
                <div class="border-top"></div>
                <div class="p-4">
                <label class="main-content-label tx-13 mg-b-20">شبکه های اجتماعی</label>
                <div class="d-md-flex">
                    @foreach($socials as $social)
                        <div class="mg-md-l-20 mg-b-10">
                            <div class="main-profile-social-list">
                                <div class="media">
                                    <div class="media-icon bg-primary-transparent text-primary"> {!! $social['icon'] !!} </div>
                                    <div class="media-body"><span>{{$social['name']}}</span><a href="{{$social['profileUrl']}}" target="_blank">{{$social['username']}}</a></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
    <div class="main-content-body tab-pane p-4 border-top-0{{tabSelector(Session::get('status'),'editProfile')}}" id="editProfile">
        <div class="card-body border">
                @if ($errors->any())
                    @foreach($errors->all() as $err)
                        <div class="alert alert-warning" role="alert">{{$err}}</div>
                    @endforeach
                @endif
            <div class="mb-4 main-content-label">اطلاعات شخصی</div>
            <form class="form-horizontal" name="profileForm" onsubmit="return (validateProfileForm())" method="POST" enctype="multipart/form-data">
                @CSRF
                <input type="hidden" name="tab" value="profileForm">
                <div class="form-group ">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">نام کاربری</label>
                        </div>
                        <div class="col-md-9">

                            <input type="text" name="username" class="form-control ltr" placeholder="نام کاربری" value="{{empty(old('username'))?$user->username:old('username')}}" required>
                        </div>
                    </div>
                </div>
                <div class="form-group ">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">نام</label>
                        </div>
                        <div class="col-md-9">
                            <input type="text" class="form-control" name="fname" placeholder="نام" value="{{empty(old('fname'))?$user->fname:old('fname')}}">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">نام خانوادگی</label>
                        </div>
                        <div class="col-md-9">
                            <input type="text" class="form-control" name="lname" placeholder="نام خانوادگی" value="{{empty(old('lname'))?$user->lname:old('lname')}}">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">نام نمایشی</label>
                        </div>
                        <div class="col-md-9">
                            <input type="text" class="form-control" name="displayName" placeholder="نام نمایشی" value="{{empty(old('displayName'))?$user->displayName:old('displayName')}}">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">استاتوس کاربر</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="status" class="form-control" name="example-textarea-input" rows="4" placeholder="متن استاتوس کاربر">{{$user->status()}}</textarea>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">درباره کاربر</label>
                        </div>
                        <div class="col-md-9">
                            <textarea name="biography" class="form-control" name="example-textarea-input" rows="4" placeholder="متن درباره کاربر">{{$user->biography()}}</textarea>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row row-sn">
                        <div class="col-md-3">
                            <label class="form-label">عکس پروفایل</label>
                        </div>
                        <div class="col-md-9">
                            <div class="custom-file form-control">
                                <input type="file" class="custom-file-input" name="profilePicture" accept=".png,.jpg,.jpeg" id="customFile">
                                <label class="custom-file-label" style="text-align: center;opacity:0.6;" for="customFile">انتخاب عکس</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mb-4 main-content-label">اطلاعات تماس</div>
                <div class="form-group ">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">ایمیل</label>
                        </div>
                        <div class="col-md-9">
                            <input type="email" class="form-control ltr" name="email" placeholder="ایمیل" value="{{empty(old('email'))?$user->email:old('email')}}">
                        </div>
                    </div>
                </div>
                <div class="form-group ">
                    <div class="row">
                        <div class="col-md-3">
                            <label class="form-label">شماره همراه</label>
                        </div>
                        <div class="col-md-9">
                            <input type="tel" class="form-control ltr" name="phone" placeholder="شماره همراه" value="{{empty(old('phone'))?$user->phone:old('phone')}}" required>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row">
                        <div class="col-md-3">
                            <label class="form-label">تاریخ تولد</label>
                        </div>
                        <div class="col-md-9 input-group">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <i class="fe fe-calendar lh--9 op-6"></i>
                                </div>
                            </div>
                            <input name="birthday" class="form-control ltr hasDatepicker" placeholder="روز / ماه / سال" type="text" value="{{verta($user->birthday)->format('Y/n/j')}}">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row">
                        <div class="col-md-3">
                            <label class="form-label">جنسیت</label>
                        </div>
                        <div class="col-md-9">
                            <select name="gender" class="form-control">
                                @foreach(config('app.genders') as $id => $gender)
                                    <option value="{{$id}}" {{$id == $user->gender?'selected':''}}>{{$gender['name']}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-group ">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">محل زندگی</label>
                        </div>
                        <div class="col-md-9">
                            <div class="row">
                                <div class="col">
                                    <select id="country" name="country_id" class="form-control">
                                        <option value="">انتخاب نشده</option>

                                    </select>
                                </div>
                                <div class="col">
                                    <select id="province" name="province_id" class="form-control">
                                        <option value="">انتخاب نشده</option>
                                    </select>
                                </div>
                                <div class="col">
                                    <select id="city" name="city_id" class="form-control">
                                        <option value="">انتخاب نشده</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @if(count($socials = $user->socials()) > 0)
                <div class="mb-4 main-content-label">شبکه های اجتماعی</div>
                @foreach($socials as $social)
                <div class="form-group">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">آیدی {{$social['name']}}</label>
                        </div>
                        <div class="col-md-9">
                            <input type="text" class="form-control ltr" name="socials[{{$social['on']}}]" placeholder="آیدی {{$social['name']}}" value="{{@$social['username']}}">
                        </div>
                    </div>
                </div>
                    @endforeach
                @endisset

                @if(count($profileGames = $user->profileGames) > 0)
                    <div class="mb-4 main-content-label">اکانت های من در بازی ها</div>
                    <div class="">

                    @foreach($profileGames as $profileGame)
                            <div class="d-md-flex mg-b-20">
                                <div class="parsley-input" id="fnWrapper">
                                    <label>پلتفرم: <span class="tx-danger">*</span></label>
                                    <select name="gameid[]" class="form-control">
                                        <option value="">انتخاب کنید</option>
                                        @foreach($consoles as $game)
                                            <option value="{{$game->id}}" {{$profileGame->console_id == $game->id? 'selected':''}}>{{$game->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="parsley-input mg-md-r-20 mg-t-20 mg-md-t-0" id="lnWrapper">
                                    <label> آی دی بازی: <span class="tx-danger">*</span></label>
                                    <input id=""  class="form-control ltr wd-xl-250"   name="gameUsername[]"
                                           type="text" placeholder="نام کاربری" value="{{$profileGame->account_name}}">

                                </div>
                            </div>


                    @endforeach

                        <div id="add_game_ids" class="flex-container-game" style="">

                        </div>


                        <div class="col-lg-2">
                            <a  id="cloneButton" data-last="3" class="btn__submit" style="background-color: #ffff;border: 1px solid;color: #3eb151; padding: 5px; margin-top: 25px; "
                                href="#" >افزودن جدید </a>
                        </div>

                    </div>
                @endif




                <div class="form-group mb-0">
                    <div class="row row-sm">
                        <div class="col-md-3"></div>
                            <div class="col-md-9">
                                <button type="submit" style="width:125px;" class="btn btn-primary mr-1">ذخیره پروفایل</button>
                            </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="main-content-body tab-pane p-4 border-top-0{{tabSelector(Session::get('status'),'settings')}}" id="settings">
        <div class="card-body border">
            @if ($errors->any())
                @foreach($errors->all() as $err)
                    <div class="alert alert-warning" role="alert">{{$err}}</div>
                @endforeach
            @endif
            <form class="form-horizontal" method="POST">
                @CSRF
                <input type="hidden" name="tab" value="settingsForm">


                <div class="form-group">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">نوع کاربر</label>
                        </div>
                        <div class="col-md-9" data-select2-id="106">
                            <select class="form-control select2" name="type" tabindex="-1" aria-hidden="true">
                                @foreach(App\Enums\UserTypes::cases() as $type)

                                    <option value="{{$type->value}}"
                                            {{$type->value== $user->type?' selected':''}}>
                                        {{$type->label()}}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">کدملی</label>
                        </div>
                        <div class="col-md-9">
                            <div class="form-group">
                                <input type="text" class="form-control" name="code-melli" placeholder="کد ملی" value="{{ $user->code_melli ?? '' }}">
                            </div>
                        </div>
                    </div>


                </div>
                <div class="form-group">
                    <div class="row row-sm">
                    <div class="col-md-3 col">
                        <label class="form-label">تغییر رمزعبور</label>
                    </div>
                    <div class="col-md-9 col">
                        <div class="form-group">
                            <input type="password" class="form-control" name="password" placeholder="رمز عبور جدید">
                        </div>
                        <div class="form-group">
                            <input type="password" class="form-control" name="password_confirmation" placeholder="تکرار رمز عبور">
                        </div>
                    </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row row-sm">
                        <div class="col-md-3 col">
                            <label class="form-label">تاییدیه ها</label>
                        </div>
                        <div class="col-md-9 col">
                            <label class="ckbox mg-b-10-f">
                                <input type="checkbox" name="email_verified" {{is_null($user->email_verified_at)?'':'checked'}}><span>ایمیل تایید شده</span></label>
                            <label class="ckbox mg-b-10-f">
                                <input type="checkbox" name="phone_verified" {{is_null($user->phone_verified_at)?'':'checked'}}><span>شماره همراه تایید شده</span></label>
                            <label class="ckbox mg-b-10-f">
                                <input type="checkbox" name="identified" {{$user->identified()?'checked':''}}><span>احراز هویت شده</span>
                            </label>
                             <label class="ckbox mg-b-10-f">
                                <input type="checkbox" value="1" name="isVIP" {{$user->is_VIP  ?'checked':''}}><span>VIP به مدت یک هفته شود</span>
                            </label>



                            {{--<label class="ckbox mg-b-10-f">
                                <input type="checkbox" name="blueTick" {{$user->blueTick()?'checked':''}}><span>تیک آبی</span>
                            </label>--}}
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <div class="row row-sm">
                        <div class="col-md-3">
                            <label class="form-label">رنک بازی ها</label>
                        </div>
                        <div class="col-md-9">
                            <div class="row">
                                @foreach($user->gameRanks() as $rank)
                                    <div class="col-xl-3 col-lg-4 col-md-4 col-sm-12">
                                        <div class="card border custom-card">
                                            <div class="card-header custom-card-header border-bottom-0">
                                                <h5 class="main-content-label tx-dark my-auto tx-12 mb-0"><i class="fas fa-star text-info"></i> رنک <a href="{{$rank['url']}}" title="{{$rank['name']['en']}}">{{\Illuminate\Support\Str::limit($rank['name']['en'],15)}}</a></h5>
                                            </div>
                                            <div class="card-body">
                                                <input type="text" class="form-control" name="gameRankings[{{$rank['game_id']}}]" value="{{$rank['rankAtGame']}}" placeholder="رنک کاربر در {{$rank['name']['en']}}" required>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                                <div class="col-xl-3 col-lg-4 col-md-4 col-sm-12 select-game-card">
                                    <div class="card border custom-card">
                                        <div class="card-header custom-card-header border-bottom-0">
                                            <h5 class="main-content-label tx-dark my-auto tx-12 mb-0"><i class="fas fa-star text-dark"></i> افزودن رنک</h5>
                                        </div>
                                        <div class="card-body">
                                            <button type="button" class="form-control btn-outline-light text-dark" data-target="#select-game" data-toggle="modal">انتخاب بازی</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <div class="row row-sm">
                        <div class="col-md-3"></div>
                        <div class="col-md-9">
                            <button type="submit" style="width:125px;" class="btn btn-primary mr-1">ذخیره تنظیمات</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @include('admin.User.financialTab')
    @include('admin.User.walletReportTab')
    @include('admin.User.checkoutsTab')
    @include('admin.User.financialManagementTab')




    <div class="main-content-body tab-pane p-4 border-top-0{{tabSelector(Session::get('status'),'documents')}}" id="documents">
        <div class="card-body border">
            @if ($errors->any())
                @foreach($errors->all() as $err)
                    <div class="alert alert-warning" role="alert">{{$err}}</div>
                @endforeach
            @endif
            <form class="form-horizontal" method="POST">
                @CSRF
                <input type="hidden" name="tab" value="docsForm">
                <div class="mb-4 main-content-label d-flex">مدارک کاربر</div>
                @if($documents->count() > 0)
                    <div class="row">
                    @foreach($documents as $document)
                    <div class="col-md-2">
                        <figure class="documents mt-1 mr-auto ml-auto mb-1 rounded overflow-hidden">
                            <a class="glightbox" title="{{config("app.identityKeys.{$document->key}")}}" href="{{asset("uploads/".$document->mediaUrl('original'))}}">
                                <img alt="{{config("app.identityKeys.{$document->key}")}}" src="{{asset("uploads/".$document->mediaUrl('thumb'))}}"/>

                            </a>
                        </figure>
                        <div class="form-select">
                            <select class="form-control" name="docs[{{$document->id}}][status]">
                                @foreach(config('app.identifyStatuses') as $status_id => $status)
                                    <option value="{{$status_id}}" {{$document->status == $status_id?'selected':''}}>{{$status}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @endforeach
                    </div>
                    <div class="mt-3">
                        <button type="submit" style="width:125px;" class="btn btn-primary">ذخیره مدارک</button>
                    </div>
                    @else
                    <p>مدارکی توسط کاربر آپلود نشده</p>
                    @endif
            </form>
        </div>
    </div>
    <div class="main-content-body tab-pane p-4 border-top-0{{tabSelector(Session::get('status'),'cards')}}" id="cards">
        <div class="card-body border">
            @if ($errors->any())
                @foreach($errors->all() as $err)
                    <div class="alert alert-warning" role="alert">{{$err}}</div>
                @endforeach
            @endif
            <form class="form-horizontal" method="POST">
                @CSRF
                <input type="hidden" name="tab" value="cardsForm">
                <div class="mb-4 main-content-label">کارت های بانکی</div>
                    @if($cards->count() > 0)
                    <div class="row">
                        @foreach($cards as $index => $card)
                    <div class="col-xl-6 col-md-12">
                        <div class="form-group card">
                            <div class="card-header pb-3 bold text-center">
                                اطلاعات حساب بانکی
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <p class="col-md-3 text-muted">شماره کارت</p>
                                    <p class="col-md-9 card-text text-center ltr">{{$user->cart_number}}</p>
                                </div>
                                <div class="d-flex">
                                    <p class="col-md-3 text-muted">شماره حساب</p>
                                    <p class="col-md-9 card-text text-center ltr">{{$card->account_number}}</p>
                                </div>
                                <div class="d-flex">
                                    <p class="col-md-3 text-muted">شماره شبا</p>
                                    <p class="col-md-9 card-text text-center ltr">{{$card->iban}}</p>
                                </div>
                                <div class="d-flex">
                                    <p class="col-md-3 text-muted">بانک</p>
                                    <p class="col-md-9 card-text text-center">{{$card->name}}</p>
                                </div>
                                <div class="d-flex">
                                    <p class="col-md-3 text-primary">وضعیت</p>
                                    <select class="col-md-9 form-control" name="cards[{{$card->id}}][status]">
                                        @foreach(config('app.identifyStatuses') as $status_id => $status)
                                            <option value="{{$status_id}}" {{$card->status == $status_id?'selected':''}}>{{$status}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                        @endforeach
                </div>
                        <div class="row">
                            <button type="submit" style="width:125px;" class="btn btn-primary">ذخیره کارت ها</button>
                        </div>
                    @else
                        <p>حساب بانکی توسط کاربر ارسال نشده</p>
                    @endif
            </form>
        </div>
    </div>
    <div class="main-content-body tab-pane p-4 border-top-0{{tabSelector(Session::get('status'),'ban')}}" id="ban">
        <div class="card-body border">
            @if ($errors->any())
                @foreach($errors->all() as $err)
                    <div class="alert alert-warning" role="alert">{{$err}}</div>
                @endforeach
            @endif
            <form class="form-horizontal" method="POST">
                @CSRF
                <input type="hidden" name="tab" value="userRestriction">

                <div class="form-group">
                    <div class="row row-sm">
                        <div class="col-md-3 col">
                            <label class="form-label">محدودیت ها</label>
                        </div>
                        <div class="col-md-9 col">
                            @foreach(\App\Enums\UserRestrictionType::cases() as $userRestrictionType)


                                <label class="ckbox mg-b-10-f">
                                    <input type="checkbox" name="userRestriction[{{ $userRestrictionType->value }}]"
                                           {{in_array($userRestrictionType->value,$userRestrictions)  ? 'checked' : "" }}
                                           value="1" ><span>{{ $userRestrictionType->label() }}</span>
                                </label>

                            @endforeach


                        </div>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <div class="row row-sm">
                        <div class="col-md-3"></div>
                        <div class="col-md-9">
                            <button type="submit" style="width:125px;" class="btn btn-primary mr-1">ذخیره تنظیمات</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="main-content-body tab-pane p-4 border-top-0{{tabSelector(Session::get('status'),'posts')}}" id="posts">
        <div class="card-body p-0 border p-0 rounded-10">
            <div class="card-header border-bottom-0 pb-0">

                <form method="GET">
                    <div class="d-flex mt-4 mt-lg-0">

                        <div class="filter-group">
                            <label>کلمات کلیدی</label>
                            <div class="col-lg">
                                <input class="form-control"  name="key"
                                       value="{{$requestData->get('key') ?? "" }}"
                                       placeholder="جستجو" type="text">
                            </div>
                        </div>
                        <input type="hidden" value="posts" name="type">


                        <div class="filter-group mr-3">
                            <button type="submit" class="btn mt-4 btn-primary my-2 btn-icon-text">
                                اعمال
                            </button>

                        </div>


                    </div>

                </form>
            </div>

            @foreach($tweets as $tweet)
                <div class="p-4">
                    <h4 class="tx-15 text-uppercase mb-3">
                        یک پست بر روی دیوار
                        <span style="font-weight: bold">
                                   {{ $tweet->to_user->username }}

                          </span>
                        با عنوان <span style="font-weight: bold">
                             <a href="{{route('users.profile',$tweet->to_user->username."?wall=twits".$tweet->id)}}">
                                   {{ $tweet->title }}</span>
                                </a>
                        منتشر شده  در تاریخ
                        <span style="font-weight: bold">{{  verta( $tweet->created_at )->format('Y/n/j') }}</span>
                    </h4>
                </div>
            @endforeach

        </div>
    </div>
    <div class="main-content-body tab-pane p-4 border-top-0{{tabSelector(Session::get('status'),'comments')}}" id="comments">
        <div class="card-body p-0 border p-0 rounded-10">

            <div class="card-header border-bottom-0 pb-0">

                <form method="GET">
                    <div class="d-flex mt-4 mt-lg-0">

                        <div class="filter-group">
                            <label>کلمات کلیدی</label>
                            <div class="col-lg">
                                <input class="form-control"  name="key"
                                       value="{{$requestData->get('key') ?? "" }}"
                                       placeholder="جستجو" type="text">
                            </div>
                        </div>
                        <input type="hidden" value="comments" name="type">


                        <div class="filter-group mr-3">
                            <button type="submit" class="btn mt-4 btn-primary my-2 btn-icon-text">
                                اعمال
                            </button>

                        </div>


                    </div>

                </form>
            </div>


            @foreach($comments as $comment)

                <div class="p-4">
                    <h4 class="tx-15 text-uppercase mb-3">
                        یک دیدگاه با عنوان
                        <span style="font-weight: bold">{{ $comment->title }}</span>
                        بر روی <span style="font-weight: bold">
                            <a href="{{ $comment->comment_link() }}">
                                {{ $comment->comment_type() }}
                            </a>
                        </span>
                         در تاریخ
                        <span style="font-weight: bold">{{  verta( $comment->created_at )->format('Y/n/j') }}</span>
                        منتشر شد
                    </h4>
                </div>

            @endforeach


        </div>
    </div>
    <div class="main-content-body tab-pane p-4 border-top-0{{tabSelector(Session::get('status'),'logs')}}" id="logs">
        <div class="card-body p-0 border p-0 rounded-10">
            <div class="card-header border-bottom-0 pb-0">
                @foreach($logs as $log)
                    <div class="p-4">
                        <h4 class="tx-15 text-uppercase mb-3">
                            <span style="font-weight: bold">{{ $log->data }}</span>
                            <span style="font-weight: bold">{{  verta( $log->created_at )->format('Y/n/ H:i') }}</span>
                        </h4>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="main-content-body tab-pane p-4 border-top-0{{tabSelector(Session::get('status'),'deleted')}}" id="deleted">
        <div class="card-body p-0 border p-0 rounded-10">

            <div class="card-header border-bottom-0 pb-0">

                <form method="GET">
                    <div class="d-flex mt-4 mt-lg-0">

                        <div class="filter-group">
                            <label>کلمات کلیدی</label>
                            <div class="col-lg">
                                <input class="form-control"  name="key"
                                       value="{{$requestData->get('key') ?? "" }}"
                                       placeholder="جستجو" type="text">
                            </div>
                        </div>
                        <input type="hidden" value="comments" name="type">


                        <div class="filter-group mr-3">
                            <button type="submit" class="btn mt-4 btn-primary my-2 btn-icon-text">
                                اعمال
                            </button>

                        </div>


                    </div>

                </form>
            </div>


            @foreach($deleted as $delete)


                <div class="p-4">
                    <h4 class="tx-15 text-uppercase mb-3">
                         در بخش
                        <span style="font-weight: bold">{{ $delete->log_type() }}</span>
                        بر روی <span style="font-weight: bold">
                            {!! $delete->delete_for()  !!}

                        </span>
                        در تاریخ
                        <span style="font-weight: bold">{{  verta( $delete->created_at )->format('Y/n/j H:i') }}</span>
                        حذف  شد
                    </h4>
                </div>

            @endforeach


        </div>
    </div>


</div>
</div>
</div>
</div>
<!-- End Row -->


</div>
</div>
</div>
<!-- End Main Content-->

<!-- Set Withdraw Result Modal -->
<div class="modal" id="withdraw-result">
    <div class="modal-dialog wd-xl-400" role="document">
        <div class="modal-content">
            <div class="modal-body pd-20 pd-sm-40">
                <button aria-label="بستن" class="close pos-absolute t-15 r-20 tx-26" data-dismiss="modal" type="button"><span aria-hidden="true">×</span></button>
                <h5 class="modal-title mb-4 text-center"></h5>
                <form autocomplete="off" action="{{route('admin.withdraw.action')}}" method="POST">
                    @csrf
                    <input type="hidden" name="id">
                    <input type="hidden" name="status">
                    <div class="form-group">
                        <label class="form-label tx-12">جزئیات <span class="text-danger tx-10">(ضروری)</span></label>
                        <textarea class="form-control" style="min-height: 150px;" name="details"></textarea>
                    </div>
                    <input type="submit" class="btn ripple btn-primary btn-block" value="ثبت">
                </form>
            </div>
        </div>
    </div>
</div>
<!-- End Set Withdraw Result Modal -->

<!-- Select Game Modal -->
<div class="modal" id="select-game">
    <div class="modal-dialog wd-xl-400" role="document">
        <div class="modal-content">
            <div class="modal-body pd-20 pd-sm-40">
                <button aria-label="بستن" class="close pos-absolute t-15 r-20 tx-26" data-dismiss="modal" type="button"><span aria-hidden="true">×</span></button>
                <h5 class="modal-title mb-4 text-center">انتخاب بازی</h5>
                    <div class="form-group">
                        <label class="form-label tx-12">بازی ها</label>
                        <select id="game" class="form-control">
                            @if(count($games = \App\Models\Game::whereNotIn('id',$user->gameRanks()->pluck('game_id'))->get()) > 0)
                                @foreach($games as $game)
                                    <option value="{{$game->id}}">{{$game->name}}</option>
                                @endforeach
                            @else
                                <span class="tx-13 text-dark">بازی که کاربر در آن رنک نداشته باشد وجود ندارد</span>
                            @endif
                        </select>
                    </div>
                <button onclick="addRank()" type="submit" class="btn ripple btn-primary btn-block">افزودن بازی</button>
            </div>
        </div>
    </div>
</div>
<!-- Select Game Modal -->

<!-- New Ticket Modal -->
<div class="modal" id="new-ticket">
    <div class="modal-dialog wd-xl-700" role="document">
        <div class="modal-content">
            <div class="modal-body pd-20 pd-sm-40">
                <button aria-label="بستن" class="close pos-absolute t-15 r-20 tx-26" data-dismiss="modal" type="button"><span aria-hidden="true">×</span></button>
                <h5 class="modal-title mb-4 text-center">ایجاد تیکت جدید</h5>
                <form autocomplete="off" onsubmit="createTicket()">
                    @CSRF
                    <input type="hidden" name="user_id" value="{{$user->id}}">
                    <div class="form-group">
                        <label class="form-label tx-12">عنوان تیکت <span class="text-danger tx-10">(ضروری)</span></label>
                        <input name="subject" class="form-control" type="text" max="255" placeholder="عنوان تیکت را وارد کنید">
                    </div>
                    <div class="form-group">
                        <label class="form-label tx-12">متن تیکت <span class="text-danger tx-10">(ضروری)</span></label>
                        <textarea name="text" class="form-control tx-13" placeholder="متن پیام را وارد کنید"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label tx-12">ضمیمه کنید</label>
                        <input type="file" class="my-pond" name="attachments[]"/>
                    </div>
                    <div class="form-group">
                        <label class="form-label tx-12">دپارتمان <span class="text-danger tx-10">(ضروری)</span></label>
                        <select name="category_id" class="form-control">
                            @foreach($ticketCategories as $categoryName => $categoryId)
                                <option value="{{$categoryId}}">{{$categoryName}}</option>
                            @endforeach
                        </select>
                    </div>
                    <input type="submit" class="btn ripple btn-primary btn-block" value="ارسال تیکت">
                </form>
            </div>
        </div>
    </div>
</div>
<!-- New Ticket Modal -->

<!-- Custom Web Page Scripts -->

<!-- g-light-box -->
<script src="{{asset('assets/admin/plugins/glightbox/glightbox.min.js')}}"></script>

<!--Selectize Js-->
<script src="{{asset('assets/admin/plugins/selectize/selectize.js')}}"></script>

<!-- FilePond Js -->
<script src="{{asset('assets/admin/plugins/filepond/filepond.min.js')}}"></script>
<script src="{{asset('assets/admin/plugins/filepond/filepond-plugin-image-preview.min.js')}}"></script>
<script src="{{asset('assets/admin/plugins/filepond/filepond-plugin-file-validate-type.min.js')}}"></script>
<script src="{{asset('assets/admin/plugins/filepond/filepond-plugin-file-validate-size.min.js')}}"></script>
<script src="{{asset('assets/admin/plugins/filepond/filepond.jquery.js')}}"></script>

<script type="text/javascript">
    const lightbox = GLightbox();
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2000,
        timerProgressBar: false,
        background: '#f3f4f8',
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });

    $(document).on('click', '.withdraw-action', function () {
        const id = $(this).parents('tr').attr('data-id');
        const status = $(this).attr('data-status');
        const modalTitle = $('#withdraw-result .modal-title');
        const formDetails = $('#withdraw-result form textarea[name=details]');
        const formSubmit = $('#withdraw-result form input[type=submit]');

        $('#withdraw-result form')[0].reset();
        formSubmit.show();
        formDetails.prop('readonly', false);

        $('#withdraw-result input[name="id"]').val(id);
        $('#withdraw-result input[name="status"]').val(status);
        const statusTypes = {
            '0': {title: 'دلیل رد درخواست', titleClass: 'text-danger'},
            '2': {title: 'شناسه پرداخت را وارد کنید', titleClass: 'text-success'},
            '3': {title: 'جزئیات برداشت', titleClass: 'text-info'}
        };
        modalTitle.text(statusTypes[status].title);
        modalTitle.removeClass('text-danger text-success text-info');
        modalTitle.addClass(statusTypes[status].titleClass);
        if (status === '2') {
            formDetails.val('شناسه پرداخت : ');
        }
        if (status === '3') {
            formDetails.val($(this).parents('tr').attr('data-detail'));
            formDetails.prop('readonly', true);
            formSubmit.hide();
        }
    });

    $(document).on('click','.toggleFollowEvent',function(){
        let element = $(this);
        let data = element.data();
        $.ajax({
            url: `{{route('api.toggleFollow')}}`,
            type: "POST",
            data: data,
            success: function(response){
                Toast.fire({
                    'icon': response.ok?'success':'error',
                    'title': response.msg
                });
                if(response.ok){
                    let status = $(element).find('span:eq(0)');
                    if(response.status === "followed"){
                        $(element).addClass('btn-outline-danger');
                        $(element).removeClass('btn-danger');
                        if(status){
                            status.text('دنبال نکن');
                        }
                    }else {
                        $(element).addClass('btn-danger');
                        $(element).removeClass('btn-outline-danger');
                        if(status){
                            status.text('دنبال کردن');
                        }
                    }
                }
            }
        });
    });

    $("select#game").selectize({
        create: false,
        sortField: "text",
    });

    @if ($status = Session::get('status'))
    Toast.fire({
        icon: '{{$status['type']}}',
        title: '{{$status['message']}}',
    })
    @endif
    $(".back-to-wallet-btn").click(function() {
        $(this).text(function(i, oldText) {
            return oldText === 'بازگشت وجه' ? 'لغو بازگشت' : 'بازگشت وجه';
        });
        $(this).toggleClass("btn-primary");

        var id = $(this).attr("data-id");
        var checkBox = $("input[class=back-to-wallet-input][value="+id+"]");
        checkBox.prop("checked", !checkBox.prop("checked"));
    });
    function createTicket(){
        event.preventDefault();
        let formData = new FormData($('#new-ticket form')[0]);
        $.ajax({
            url: `{{route('admin.tickets.create')}}`,
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function (response){
                if (response.ok) {
                    Swal.fire(
                        'تیکت ایجاد شد',
                        'در حال انتقال به تیکت ...',
                        'success'
                    )
                    setTimeout(function (){
                        if (!confirm("آیا از ترک این صفحه اطمینان دارید ؟"))
                            return false;
                        window.location.href = response.url;
                    }, 2500);
                }else {
                    Swal.fire(
                        'خطا',
                        response.msg,
                        'error'
                    )
                }
            },
            error: function (){
                Swal.fire(
                    'خطا',
                    'مشکلی در برقراری ارتباط با وب سرویس پیش آمد',
                    'error'
                )
            }
        });
    }
    function addRank(){
        $('#select-game').modal('toggle');
        let selectedGame = $("select#game option:selected");
        let game_id = selectedGame.val();
        if(!game_id) {
            return;
        }
        let game_name = selectedGame.text();

        $(`<div class="col-xl-3 col-lg-4 col-md-4 col-sm-12">`+
        `<div class="card border custom-card">`+
        `<div class="card-header custom-card-header border-bottom-0">`+
        `<h5 class="main-content-label tx-dark my-auto tx-12 mb-0">`+
        `<i class="fas fa-star text-info"></i> رنک <a title="${game_name}">${game_name}</a></h5>`+
        `</div>`+
        `<div class="card-body">`+
        `<input type="text" class="form-control" name="gameRankings[${game_id}]" value="0" placeholder="${game_name}رنک کاربر در " required>`+
        `</div>`+
        `</div>`+
        `</div>`).insertBefore('.select-game-card');
        $('select#game')[0].selectize.removeOption(game_id);
    }
    function validateProfileForm() {
        let username = document.profileForm.username.value;
        let country_id = document.profileForm.country_id.value;
        let province_id = document.profileForm.province_id.value;
        let city_id = document.profileForm.city_id.value;
        let illegalChars = /\W/;
        if((username.length < 5) || (username.length > 64)){
            showErrMessage('نام کاربری باید بین 3 - 64 کاراکتر باشد');
            document.profileForm.username.focus();
            return false;
        }
        if(illegalChars.test(username)){
            showErrMessage('نام کاربری باید شامل حروف a-zA-Z و زیرخط باشد');
            document.profileForm.username.focus();
            return false;
        }
    }
    function showErrMessage(error){
        Toast.fire({
            icon: 'error',
            title: error,
        });
    }
    function hasNumber(myString){
        return /\d/.test(myString);
    }
    function resetSelection(e) {
        $("#" + e).html('<option value="-1">انتخاب کنید</option>');
    }
    function appendCountries(e, n) {
        if (e.id != "{{@$user->country()->first()->id}}"){
            $("#country").append("<option value='" + e.id + "'>" + e.name + "</option>");
        }else {
            $("#country").append("<option value='" + e.id + "' selected>" + e.name + "</option>");
            $('#country').change();
        }
    }
    function appendProvinces(e, n) {
        if (e.id != "{{@$user->province()->first()->id}}"){
            $("#province").append("<option value='" + e.id + "'>" + e.name + "</option>");
        }else {
            $("#province").append("<option value='" + e.id + "' selected>" + e.name + "</option>");
            $('#province').change();
        }
    }
    function appendCities(e, n) {
        if (e.id != "{{@$user->city->id}}"){
            $("#city").append("<option value='" + e.id + "'>" + e.name + "</option>");
        }else {
            $("#city").append("<option value='" + e.id + "' selected>" + e.name + "</option>");
        }
    }
    $(document).ready(function () {

        let selected_tab = "{{ $requestData->get('type') ?? 0  }}";
        if(selected_tab !=0){
         setTimeout(function (){
                $('[href="#'+selected_tab+'"]').trigger( "click" );
            }, 1000);

        }


        let pond = $('.my-pond');
        pond.filepond.registerPlugin(FilePondPluginImagePreview);
        pond.filepond.registerPlugin(FilePondPluginFileValidateType);
        pond.filepond.registerPlugin(FilePondPluginFileValidateSize);
        pond.filepond({
            allowMultiple: true,
            acceptedFileTypes: ['image/png','image/jpeg', 'application/pdf', 'audio/mpeg', 'application/x-zip-compressed', 'multipart/x-zip', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            maxFiles: 10,
            maxFileSize: '10MB',
            maxParallelUploads: 10,
            storeAsFile: true,
            itemInsertInterval: 100,
            labelInvalidField: 'شامل فایل های نامعتبر می باشد',
            labelFileWaitingForSize: 'در انتظار خواندن حجم',
            labelFileSizeNotAvailable: 'سایز فایل یافت نشد',
            labelFileLoading: 'صبر کنید ...',
            labelFileLoadError: 'مشکلی هنگام لود بوجود آمد',
            labelFileProcessing: 'در حال آپلود ...',
            labelFileProcessingComplete: 'آپلود با موفقیت انجام شد',
            labelFileProcessingAborted: 'آپلود کنسل شد',
            labelFileProcessingError: 'مشکلی هنگام آپلود بوجود آمد',
            labelFileRemoveError: 'مشکلی هنگام حذف پیش آمد',
            labelTapToCancel: 'کنسل کن',
            labelTapToRetry: 'دوباره تلاش کن',
            labelTapToUndo: 'بازگشت به عقب',
            labelButtonRemoveItem: 'حذف',
            labelButtonAbortItemLoad: 'لغو',
            labelButtonRetryItemLoad: 'دوباره',
            labelButtonAbortItemProcessing: 'کنسل',
            labelButtonUndoItemProcessing: 'بازگشت به عقب',
            labelButtonRetryItemProcessing: 'دوباره',
            labelButtonProcessItem: 'آپلود',
            labelFileTypeNotAllowed: 'پسوند فایل مورد نظر مورد قبول نمی باشد',
            fileValidateTypeLabelExpectedTypes: 'پسوند های مجاز : png,jpg,pdf,doc,docx,zip,rar,7z,mp3',
            labelMaxFileSizeExceeded: 'حجم فایل بیشتر از حد مجاز است',
            labelMaxFileSize: 'حداکثر حجم آپلود {filesize} می باشد',
            labelMaxTotalFileSizeExceeded: 'حداکثر حجم آپلود استفاده شده است',
            labelMaxTotalFileSize: 'حداکثر حجم آپلود {filesize} می باشد',
        });
        $.ajax({
            type: "POST",
            url: "{{route('api.countries')}}",
            dataType: "json",
            success: function (e) {
                e.ok && e.countries.forEach(appendCountries);
            },
            error: function (e) {
                console.log(e);
            },
        }),
            (document.getElementById("country").onchange = (e) => {
                let n = e.target.value;
                n > 0 &&
                $.ajax({
                    type: "POST",
                    url: "{{route('api.provinces')}}",
                    dataType: "json",
                    data: { country_id: n },
                    success: function (e) {
                        e.ok && (resetSelection("province"), resetSelection("city"), e.provinces.forEach(appendProvinces));
                    },
                    error: function (e) {
                        console.log(e);
                    },
                });
            }),
            (document.getElementById("province").onchange = (e) => {
                let n = e.target.value;
                n > 0 &&
                $.ajax({
                    type: "POST",
                    url: "{{route('api.cities')}}",
                    dataType: "json",
                    data: { province_id: n },
                    success: function (e) {
                        e.ok && (resetSelection("city"), e.cities.forEach(appendCities));
                    },
                    error: function (e) {
                        console.log(e);
                    },
                });
            });
    });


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
            },
            error: function (xhr){
                showError(xhr.status);
            }
        });

    });



</script>
@endsection
