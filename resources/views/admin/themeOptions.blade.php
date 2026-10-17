@extends('admin.layouts.master')

@section('title','تنظیمات قالب')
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
                        <h2 class="main-content-title tx-24 mg-b-5">تنظیمات قالب</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">تنظیمات قالب</li>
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
                                    <nav class="nav main-nav main-nav-line main-nav-colored-bg main-nav-dark flex-md-row" role="tablist">
                                        <a class="nav-link active" id="nav-site-tab" data-toggle="tab" href="#mainOptions" role="tab" aria-controls="nav-site" aria-selected="true">تنظیمات اصلی</a>
                                        <a class="nav-link" id="nav-site-tab" data-toggle="tab" href="#sliders" role="tab" aria-controls="nav-site" aria-selected="true">اسلایدر ها</a>
                                        <a class="nav-link" id="nav-site-tab" data-toggle="tab" href="#homeOptions" role="tab" aria-controls="nav-site" aria-selected="true">صفحه اصلی</a>
                                        <a class="nav-link" id="nav-site-tab" data-toggle="tab" href="#blogOptions" role="tab" aria-controls="nav-site" aria-selected="true">بلاگ</a>
                                        <a class="nav-link" id="nav-site-tab" data-toggle="tab" href="#competitions" role="tab" aria-controls="nav-site" aria-selected="true">مسابقات</a>
                                        <a class="nav-link" id="nav-site-tab" data-toggle="tab" href="#games" role="tab" aria-controls="nav-site" aria-selected="true">بازی</a>
                                        <a class="nav-link" id="nav-site-tab" data-toggle="tab" href="#about-us" role="tab" aria-controls="nav-site" aria-selected="true">درباره ما</a>
                                        <a class="nav-link" id="nav-site-tab" data-toggle="tab" href="#prouser" role="tab" aria-controls="nav-site" aria-selected="true">متن  ارتقا حساب کاربری </a>
                                    </nav>
                                </div>
                                <form id="settingForm" onsubmit="submitForm()">
                                    @CSRF
                                    <div class="tab-content" id="nav-tabContent">
                                        <div class="tab-pane show active" id="mainOptions" role="tabpanel" aria-labelledby="nav-site-tab">
                                            <div class="form-group">
                                                <label class="form-label">متن در {{config('app.name')}} میتوانیم :</label>
                                                @if(config()->has('app.theme.weCan') && count(config('app.theme.weCan')) > 0)
                                                    @foreach(config('app.theme.weCan') as $counter => $weCan)
                                                        <div class="row my-1">
                                                            <div class="col-xl-11">
                                                                <input type="text" class="form-control" value="{{$weCan}}" name="weCan[]" placeholder="در {{config('app.name')}} میتوانیم ...">
                                                            </div>
                                                                @if($counter > 0)
                                                                    <div class="col-xl-1">
                                                                        <button type="button" class="btn btn-outline-danger" onclick="removeWeCanText(this)"><i class="far fa-trash-alt"></i></button>
                                                                    </div>
                                                                @endif
                                                        </div>
                                                    @endforeach
                                                @else
                                                    <div class="row my-1">
                                                        <div class="col-xl-11">
                                                            <input type="text" class="form-control" name="weCan[]" placeholder="در {{config('app.name')}} میتوانیم ...">
                                                        </div>
                                                    </div>
                                                @endif
                                                <button type="button" class="btn btn-outline-success" onclick="newWeCanText(this)">افزودن فیلد</button>
                                                <small class="form-text text-muted">قابل نمایش در کنار لوگو و ...</small>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="blogOptions" role="tabpanel" aria-labelledby="nav-site-tab">
                                            <div class="form-group">
                                                <label for="blog-ppp" class="form-label">تعداد پست در هر صفحه</label>
                                                <input class="form-control" name="blogPostsPerPage" value="{{$options['blog']['postsPerPage']}}">
                                                <small class="form-text text-muted">تعداد نمایش پست ها در هر صفحه</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="blogHeaderSlogan" class="form-label">شعار هدر</label>
                                                <input id="blogHeaderSlogan" class="form-control" name="blogHeaderSlogan" value="{{$options['blog']['headerSlogan']}}">
                                            </div>
                                            <div class="form-group">
                                                <label for="select-categories" class="form-label">دسته های منتخب</label>
                                                <select id="select-categories" name="selectedCategories[]" multiple>
                                                    @foreach($categories as $category)
                                                        <option value="{{$category->id}}" {{in_array($category->id,$options['blog']['selectedCategories'])?'selected':''}}>{{$category->name}}</option>
                                                    @endforeach
                                                </select>
                                                <small class="form-text text-muted">دسته های منتخب قابل نمایش در هدر صفحه بلاگ</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="showPostsFrom" class="form-label">نمایش پست از دسته های :</label>
                                                <select id="showPostsFrom" name="showPostsFrom[]" multiple>
                                                    @foreach($categories as $category)
                                                        <option value="{{$category->id}}" {{in_array($category->id,$options['blog']['showPostsFrom'])?'selected':''}}>{{$category->name}}</option>
                                                    @endforeach
                                                </select>
                                                <small class="form-text text-muted">نمایش 4 پست آخر دسته مورد نظر در پایین صفحه اصلی بلاگ</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="videoCategory" class="form-label">دسته ویدیو</label>
                                                <select id="videoCategory" name="videoCategory" class="form-control">
                                                    <option value="">بدون دسته ویدیو</option>
                                                    @foreach($categories as $category)
                                                        <option value="{{$category->id}}" {{($options['blog']['videoCategory'] ?? null) == $category->id ? 'selected' : ''}}>{{$category->name}}</option>
                                                    @endforeach
                                                </select>
                                                <small class="form-text text-muted">پست‌های این دسته آیکون ویدیو می‌گیرند و در بخش «آخرین ویدئوها» صفحه بلاگ نمایش داده می‌شوند</small>
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label">بنر ها</label>
                                                <div class="row">
                                                    <!-- banners -->
                                                    <div class="col-xl-6 col-sm-12 mt-2">
                                                        <div class="col-12 border rounded pt-2">
                                                            <div class="form-group">
                                                                <label class="form-label">بنر اول</label>
                                                                <label class="custom-switch mt-2 mb-3">
                                                                    <input type="checkbox" name="banners[blog][first][active]" {{config('app.theme.banners.blog.first.active') == true?'checked':''}} class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">نمایش</span>
                                                                </label>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">تصویر</label>
                                                                <input name="banners[blog][first][picture]" type="file" data-default-file="{{config('app.theme.banners.blog.first.picture')}}" class="dropify mx-auto">
                                                                <small class="form-text text-muted">سایز تصویر 1500 در 228</small>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">لینک بنر</label>
                                                                <input name="banners[blog][first][url]" value="{{config('app.theme.banners.blog.first.url')}}" type="text" class="form-control">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-xl-6 col-sm-12 mt-2">
                                                        <div class="col-12 border rounded pt-2">
                                                            <div class="form-group">
                                                                <label class="form-label">بنر دوم</label>
                                                                <label class="custom-switch mt-2 mb-3">
                                                                    <input type="checkbox" name="banners[blog][second][active]" {{config('app.theme.banners.blog.second.active') == true?'checked':''}} class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">نمایش</span>
                                                                </label>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">تصویر</label>
                                                                <input name="banners[blog][second][picture]" type="file" data-default-file="{{config('app.theme.banners.blog.second.picture')}}" class="dropify mx-auto">
                                                                <small class="form-text text-muted">سایز تصویر 1500 در 228</small>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">لینک بنر</label>
                                                                <input name="banners[blog][second][url]" value="{{config('app.theme.banners.blog.second.url')}}" type="text" class="form-control">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-xl-6 col-sm-12 mt-2">
                                                        <div class="col-12 border rounded pt-2">
                                                            <div class="form-group">
                                                                <label class="form-label">بنر سوم</label>
                                                                <label class="custom-switch mt-2 mb-3">
                                                                    <input type="checkbox" name="banners[blog][third][active]" {{config('app.theme.banners.blog.third.active') == true?'checked':''}} class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">نمایش</span>
                                                                </label>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">تصویر</label>
                                                                <input name="banners[blog][third][picture]" type="file" data-default-file="{{config('app.theme.banners.blog.third.picture')}}" class="dropify mx-auto">
                                                                <small class="form-text text-muted">سایز تصویر 1500 در 228</small>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">لینک بنر</label>
                                                                <input name="banners[blog][third][url]" value="{{config('app.theme.banners.blog.third.url')}}" type="text" class="form-control">
                                                                <small class="form-text text-muted">بنر سوم بلاگ فقط درصورتی که فیلد نمایش پست از دسته های منتخب تنظیم شده باشد نمایش داده میشود </small>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-xl-6 col-sm-12 mt-2">
                                                        <div class="col-12 border rounded pt-2">
                                                            <div class="form-group">
                                                                <label class="form-label">بنر اول سینگل بلاگ</label>
                                                                <label class="custom-switch mt-2 mb-3">
                                                                    <input type="checkbox" name="banners[blog][single-first][active]" {{config('app.theme.banners.single-first.active') == true?'checked':''}} class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">نمایش</span>
                                                                </label>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">تصویر</label>
                                                                <input name="banners[blog][single-first][picture]" type="file" data-default-file="{{config('app.theme.banners.blog.single-first.picture')}}" class="dropify mx-auto">
                                                                <small class="form-text text-muted">سایز تصویر 317 در 110</small>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">لینک بنر</label>
                                                                <input name="banners[blog][single-first][url]" value="{{config('app.theme.banners.blog.single-first.url')}}" type="text" class="form-control">
                                                                <small class="form-text text-muted">قابل نمایش در زیر مشخصات پست در سایدبار سینگل بلاگ</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-xl-6 col-sm-12 mt-2">
                                                        <div class="col-12 border rounded pt-2">
                                                            <div class="form-group">
                                                                <label class="form-label">بنر دوم سینگل بلاگ</label>
                                                                <label class="custom-switch mt-2 mb-3">
                                                                    <input type="checkbox" name="banners[blog][single-second][active]" {{config('app.theme.banners.single-second.active') == true?'checked':''}} class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">نمایش</span>
                                                                </label>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">تصویر</label>
                                                                <input name="banners[blog][single-second][picture]" type="file" data-default-file="{{config('app.theme.banners.blog.single-second.picture')}}" class="dropify mx-auto">
                                                                <small class="form-text text-muted">سایز تصویر 527 در 188</small>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">لینک بنر</label>
                                                                <input name="banners[blog][single-second][url]" value="{{config('app.theme.banners.blog.single-second.url')}}" type="text" class="form-control">
                                                                <small class="form-text text-muted">قابل نمایش در زیر محتوای پست</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-xl-6 col-sm-12 mt-2">
                                                        <div class="col-12 border rounded pt-2">
                                                            <div class="form-group">
                                                                <label class="form-label">بنر سوم سینگل بلاگ</label>
                                                                <label class="custom-switch mt-2 mb-3">
                                                                    <input type="checkbox" name="banners[blog][single-third][active]" {{config('app.theme.banners.single-third.active') == true?'checked':''}} class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">نمایش</span>
                                                                </label>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">تصویر</label>
                                                                <input name="banners[blog][single-third][picture]" type="file" data-default-file="{{config('app.theme.banners.blog.single-third.picture')}}" class="dropify mx-auto">
                                                                <small class="form-text text-muted">سایز تصویر 527 در 188</small>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">لینک بنر</label>
                                                                <input name="banners[blog][single-third][url]" value="{{config('app.theme.banners.blog.single-third.url')}}" type="text" class="form-control">
                                                                <small class="form-text text-muted">قابل نمایش در زیر محتوای پست</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-xl-6 col-sm-12 mt-2">
                                                        <div class="col-12 border rounded pt-2">
                                                            <div class="form-group">
                                                                <label class="form-label">بنر چهارم سینگل بلاگ</label>
                                                                <label class="custom-switch mt-2 mb-3">
                                                                    <input type="checkbox" name="banners[blog][single-fourth][active]" {{config('app.theme.banners.single-fourth.active') == true?'checked':''}} class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">نمایش</span>
                                                                </label>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">تصویر</label>
                                                                <input name="banners[blog][single-fourth][picture]" type="file" data-default-file="{{config('app.theme.banners.blog.single-fourth.picture')}}" class="dropify mx-auto">
                                                                <small class="form-text text-muted">سایز تصویر 527 در 188</small>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">لینک بنر</label>
                                                                <input name="banners[blog][single-fourth][url]" value="{{config('app.theme.banners.blog.single-fourth.url')}}" type="text" class="form-control">
                                                                <small class="form-text text-muted">قابل نمایش در زیر پست های پیشنهادی</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-xl-6 col-sm-12 mt-2">
                                                        <div class="col-12 border rounded pt-2">
                                                            <div class="form-group">
                                                                <label class="form-label">بنر پنجم سینگل بلاگ</label>
                                                                <label class="custom-switch mt-2 mb-3">
                                                                    <input type="checkbox" name="banners[blog][single-fifth][active]" {{config('app.theme.banners.single-fifth.active') == true?'checked':''}} class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">نمایش</span>
                                                                </label>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">تصویر</label>
                                                                <input name="banners[blog][single-fifth][picture]" type="file" data-default-file="{{config('app.theme.banners.blog.single-fifth.picture')}}" class="dropify mx-auto">
                                                                <small class="form-text text-muted">سایز تصویر 527 در 188</small>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">لینک بنر</label>
                                                                <input name="banners[blog][single-fifth][url]" value="{{config('app.theme.banners.blog.single-fifth.url')}}" type="text" class="form-control">
                                                                <small class="form-text text-muted">قابل نمایش در زیر پست های پیشنهادی</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="sliders" role="tabpanel" aria-labelledby="nav-site-tab">
                                            <div class="form-group">
                                                @foreach($options['sliders'] as $id => $slider)
                                                    <label class="form-label text-primary mt-3">اسلایدر {{$id}}</label>
                                                    <div class="row slider" data-id="{{$id}}">
                                                        @foreach($slider as $counter => $slide)
                                                            @if($id === 'home')
                                                                <div class="col-xl-6 col-sm-12 mt-2 slide" data-id="{{$counter}}">
                                                                    <div class="col-12 border rounded pt-2">
                                                                        <div class="form-group">
                                                                            <label class="form-label">تصویر</label>
                                                                            <input name="sliders[{{$id}}][{{$counter}}][picture]" type="file" class="dropify mx-auto" data-default-file="{{@$slide['picture']}}" data-allowed-file-extensions="png jpg">
                                                                            <small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label class="form-label">تصویر سربرگ</label>
                                                                            <input name="sliders[{{$id}}][{{$counter}}][headingPicture]" type="file" class="dropify mx-auto" data-default-file="{{@$slide['headingPicture']}}" data-allowed-file-extensions="png jpg">
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label class="form-label">عنوان اسلاید</label>
                                                                            <input name="sliders[{{$id}}][{{$counter}}][title]" type="text" class="form-control" value="{{@$slide['title']}}">
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label class="form-label">آیکن اسلاید</label>
                                                                            <input name="sliders[{{$id}}][{{$counter}}][icon]" type="text" class="form-control selector-icon-input" value="{{@$slide['icon']}}">
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label class="form-label">توضیحات اسلاید</label>
                                                                            <textarea name="sliders[{{$id}}][{{$counter}}][description]" class="form-control">{{@$slide['description']}}</textarea>
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label class="form-label">دکمه ها</label>
                                                                            <div class="row slide-buttons">
                                                                                @isset($slide['buttons'])
                                                                                    @foreach($slide['buttons'] as $button_id => $button)
                                                                                        <div class="col-lg-6 col-sm-12 slide-button" data-id="{{$button_id}}">
                                                                                            <div class="form-group">
                                                                                                <small class="form-label tx-12 text-muted">متن دکمه</small>
                                                                                                <input name="sliders[{{$id}}][{{$counter}}][buttons][{{$button_id}}][content]" type="text" class="form-control" value="{{@$button['content']}}">
                                                                                            </div>
                                                                                            <div class="form-group">
                                                                                                <small class="form-label tx-12 text-muted">آیکن دکمه</small>
                                                                                                <input name="sliders[{{$id}}][{{$counter}}][buttons][{{$button_id}}][icon]" type="text" class="form-control selector-icon-input" value="{{@$button['icon']}}">
                                                                                            </div>
                                                                                            <div class="form-group">
                                                                                                <small class="form-label tx-12 text-muted">لینک دکمه</small>
                                                                                                <input name="sliders[{{$id}}][{{$counter}}][buttons][{{$button_id}}][url]" type="text" class="form-control" value="{{@$button['url']}}">
                                                                                            </div>
                                                                                            <div class="form-group">
                                                                                                <button class="btn btn-sm btn-outline-danger" type="button" onclick="removeSlideButton(this)">حذف دکمه</button>
                                                                                            </div>
                                                                                        </div>
                                                                                    @endforeach
                                                                                @endisset
                                                                            </div>
                                                                            <button class="btn btn-sm btn-outline-info" type="button" onclick="addSlideButton(this)">افزودن دکمه</button>
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <button class="btn btn-sm btn-danger" type="button" onclick="removeSlide(this)">حذف اسلاید</button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @else
                                                                <div class="col-xl-6 col-sm-12 mt-2 slide" data-id="{{$counter}}">
                                                                    <div class="col-12 border rounded pt-2">
                                                                        <div class="form-group">
                                                                            <label class="form-label">تصویر</label>
                                                                            <input name="sliders[{{$id}}][{{$counter}}][picture]" type="file" class="dropify mx-auto" data-default-file="{{@$slide['picture']}}" data-allowed-file-extensions="png jpg">
                                                                            <small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label class="form-label">عنوان اسلاید</label>
                                                                            <input name="sliders[{{$id}}][{{$counter}}][title]" type="text" class="form-control" value="{{@$slide['title']}}">
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label class="form-label">لینک اسلاید</label>
                                                                            <input name="sliders[{{$id}}][{{$counter}}][url]" type="text" class="form-control" value="{{@$slide['url']}}">
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label class="form-label">توضیحات اسلاید</label>
                                                                            <textarea name="sliders[{{$id}}][{{$counter}}][description]" class="form-control">{{@$slide['description']}}</textarea>
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label class="form-label">اسپانسر ها</label>
                                                                            <div class="row sponsors">
                                                                                @isset($slide['sponsors'])
                                                                                    @foreach($slide['sponsors'] as $sponsor_id => $sponsor)
                                                                                        <div class="col-lg-6 col-sm-12 sponsor" data-id="{{$sponsor_id}}">
                                                                                            <div class="form-group">
                                                                                                <small class="form-label tx-12 text-muted">آیکن اسپانسر</small>
                                                                                                <input type="file" name="sliders[{{$id}}][{{$counter}}][sponsors][{{$sponsor_id}}][picture]" class="dropify mx-auto"
                                                                                                       data-default-file="{{@$sponsor['picture']}}"
                                                                                                       data-allowed-file-extensions="png jpg">
                                                                                                <small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
                                                                                            </div>
                                                                                            <div class="form-group">
                                                                                                <small class="form-label tx-12 text-muted">نام اسپانسر</small>
                                                                                                <input name="sliders[{{$id}}][{{$counter}}][sponsors][{{$sponsor_id}}][name]" type="text" class="form-control" value="{{@$sponsor['name']}}">
                                                                                            </div>
                                                                                            <div class="form-group">
                                                                                                <button class="btn btn-sm btn-outline-danger" type="button" onclick="removeSlideSponsor(this)">حذف اسپانسر</button>
                                                                                            </div>
                                                                                        </div>
                                                                                    @endforeach
                                                                                @endisset
                                                                            </div>
                                                                            <button class="btn btn-sm btn-outline-info" type="button" onclick="addSlideSponsor(this)">افزودن اسپانسر</button>
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <button class="btn btn-sm btn-danger" type="button" onclick="removeSlide(this)">حذف اسلاید</button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                        <div class="col-12 mt-2 addSlide">
                                                            <button class="btn btn-sm btn-success" type="button" onclick="addSlide(this)">افزودن اسلاید جدید</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="about-us" role="tabpanel" aria-labelledby="nav-site-tab">
                                            <div class="form-group">
                                                <label class="form-label text-dark">تنظیمات سربرگ محتوا</label>
                                                <div class="row">
                                                    <div class="col-lg-6 col-sm-12">
                                                        <label class="form-label">لوگو</label>
                                                        <input type="file" name="about[head][logo]" class="dropify mx-auto"
                                                               data-default-file="{{$options['about']['head']['logo']}}"
                                                               data-allowed-file-extensions="png jpg">
                                                    </div>
                                                    <div class="col-lg-6 col-sm-12">
                                                        <div class="form-group">
                                                            <label class="form-label">عنوان</label>
                                                            <input type="text" class="form-control" name="about[head][title]" value="{{$options['about']['head']['title']}}">
                                                        </div>
                                                        <div class="form-group">
                                                            <label class="form-label">کپشن اول</label>
                                                            <input type="text" class="form-control" name="about[head][first-caption]" value="{{$options['about']['head']['first-caption']}}">
                                                        </div>
                                                        <div class="form-group">
                                                            <label class="form-label">کپشن دوم</label>
                                                            <input type="text" class="form-control" name="about[head][second-caption]" value="{{$options['about']['head']['second-caption']}}">
                                                        </div>
                                                    </div>
                                                </div>
                                                <small class="form-text tx-12 text-dark">شورت کد : [about-head]</small>
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label text-dark">جوایز کسب شده</label>
                                                <div class="row awards">
                                                    @foreach($options['about']['awards'] as $id => $award)
                                                        <div class="col-lg-4 col-md-6 col-sm-12 award" data-id="{{$id}}">
                                                            <div class="col-12 py-2 mb-2 rounded border">
                                                                <div class="form-group">
                                                                    <label class="form-label">تصویر</label>
                                                                    <input type="file" name="about[awards][{{$id}}][picture]" class="dropify mx-auto"
                                                                           data-default-file="{{$award['picture']}}"
                                                                           data-allowed-file-extensions="png jpg">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">عنوان</label>
                                                                    <input class="form-control" type="text" name="about[awards][{{$id}}][title]" value="{{$award['title']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">توضیحات کوتاه</label>
                                                                    <input class="form-control" type="text" name="about[awards][{{$id}}][description]" value="{{$award['description']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <button class="btn btn-sm btn-outline-danger" type="button" onclick="$(this).parents('.award:eq(0)').remove()">حذف</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <button class="btn btn-sm btn-outline-success" type="button" onclick="newAward()">افزودن جدید</button>
                                                <small class="form-text tx-12 text-dark">شورت کد : [about-awards]</small>
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label text-dark">تیم ما</label>
                                                <div class="row teammates">
                                                    @foreach($options['about']['team'] as $id => $teammate)
                                                        <div class="col-lg-4 col-md-6 col-sm-12 teammate" data-id="{{$id}}">
                                                            <div class="col-12 py-2 mb-2 rounded border">
                                                                <div class="form-group">
                                                                    <label class="form-label">تصویر</label>
                                                                    <input type="file" name="about[team][{{$id}}][picture]" class="dropify mx-auto"
                                                                           data-default-file="{{$teammate['picture']}}"
                                                                           data-allowed-file-extensions="png jpg">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">نام</label>
                                                                    <input class="form-control" type="text" name="about[team][{{$id}}][name]" value="{{$teammate['name']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">سمت</label>
                                                                    <input class="form-control" type="text" name="about[team][{{$id}}][position]" value="{{$teammate['position']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">لینک اینستاگرام</label>
                                                                    <input class="form-control" type="text" name="about[team][{{$id}}][socials][instagram]" value="{{$teammate['socials']['instagram']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">لینک لینکدین</label>
                                                                    <input class="form-control" type="text" name="about[team][{{$id}}][socials][linkedin]" value="{{$teammate['socials']['linkedin']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <button class="btn btn-sm btn-outline-danger" type="button" onclick="$(this).parents('.teammate:eq(0)').remove()">حذف</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <button  class="btn btn-sm btn-outline-success" type="button" onclick="newTeammate()">افزودن جدید</button>
                                                <small class="form-text tx-12 text-dark">شورت کد : [about-team]</small>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="competitions" role="tabpanel" aria-labelledby="nav-site-tab">
                                            <div class="form-group">
                                                <label for="competitions-ppp" class="form-label">تعداد مسابقه در هر صفحه</label>
                                                <input class="form-control" id="competitions-ppp" name="competitionsPostPerPage" value="{{$options['competitions']['postPerPage']}}">
                                                <small class="form-text text-muted">تعداد نمایش پست ها در هر صفحه</small>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="games" role="tabpanel" aria-labelledby="nav-site-tab">
                                            <div class="form-group">
                                                <label class="form-label">بنر ها</label>
                                                <div class="row">
                                                    <!-- banners -->
                                                    <div class="col-xl-6 col-sm-12 mt-2">
                                                        <div class="col-12 border rounded pt-2">
                                                            <div class="form-group">
                                                                <label class="form-label">بنر اول</label>
                                                                <label class="custom-switch mt-2 mb-3">
                                                                    <input type="checkbox" name="banners[games][first][active]" {{config('app.theme.banners.games.first.active') == true?'checked':''}} class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">نمایش</span>
                                                                </label>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">تصویر</label>
                                                                <input name="banners[games][first][picture]" type="file" data-default-file="{{config('app.theme.banners.games.first.picture')}}" class="dropify mx-auto">
                                                                <small class="form-text text-muted">سایز تصویر 1500 در 228</small>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">لینک بنر</label>
                                                                <input name="banners[games][first][url]" value="{{config('app.theme.banners.games.first.url')}}" type="text" class="form-control">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-xl-6 col-sm-12 mt-2">
                                                        <div class="col-12 border rounded pt-2">
                                                            <div class="form-group">
                                                                <label class="form-label">بنر دوم</label>
                                                                <label class="custom-switch mt-2 mb-3">
                                                                    <input type="checkbox" name="banners[games][second][active]" {{config('app.theme.banners.games.second.active') == true?'checked':''}} class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">نمایش</span>
                                                                </label>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">تصویر</label>
                                                                <input name="banners[games][second][picture]" type="file" data-default-file="{{config('app.theme.banners.games.second.picture')}}" class="dropify mx-auto">
                                                                <small class="form-text text-muted">سایز تصویر 1500 در 228</small>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">لینک بنر</label>
                                                                <input name="banners[games][second][url]" value="{{config('app.theme.banners.games.second.url')}}" type="text" class="form-control">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-xl-6 col-sm-12 mt-2">
                                                        <div class="col-12 border rounded pt-2">
                                                            <div class="form-group">
                                                                <label class="form-label">بنر سوم</label>
                                                                <label class="custom-switch mt-2 mb-3">
                                                                    <input type="checkbox" name="banners[games][third][active]" {{config('app.theme.banners.games.third.active') == true?'checked':''}} class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">نمایش</span>
                                                                </label>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">تصویر</label>
                                                                <input name="banners[games][third][picture]" type="file" data-default-file="{{config('app.theme.banners.games.third.picture')}}" class="dropify mx-auto">
                                                                <small class="form-text text-muted">سایز تصویر 1500 در 228</small>
                                                            </div>
                                                            <div class="form-group">
                                                                <label class="form-label">لینک بنر</label>
                                                                <input name="banners[games][third][url]" value="{{config('app.theme.banners.games.third.url')}}" type="text" class="form-control">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="homeOptions" role="tabpanel" aria-labelledby="nav-site-tab">
                                            <div class="form-group">
                                                <label class="form-label text-primary">{{config('app.name')}} چگونه کار میکند</label>
                                                <div class="row howWorksItems">
                                                    @foreach($options['home']['howWorks'] as $counter => $item)
                                                        <div class="col-xl-4 col-sm-12 mt-2 howWorksItem" data-id="{{$counter}}">
                                                            <div class="col-12 border rounded pt-2">
                                                                <div class="form-group">
                                                                    <label class="form-label">عنوان</label>
                                                                    <input name="home[howWorks][{{$counter}}][title]" type="text" class="form-control" value="{{@$item['title']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">آیکن</label>
                                                                    <input name="home[howWorks][{{$counter}}][icon]" type="text" class="form-control selector-icon-input ltr" value="{{@$item['icon']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">متن دکمه</label>
                                                                    <input name="home[howWorks][{{$counter}}][button]" type="text" class="form-control" value="{{@$item['button']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">لینک</label>
                                                                    <input name="home[howWorks][{{$counter}}][url]" type="text" class="form-control ltr" value="{{@$item['url']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">توضیحات (راهنما)</label>
                                                                    <textarea name="home[howWorks][{{$counter}}][description]" class="form-control" maxlength="255">{{@$item['description']}}</textarea>
                                                                </div>
                                                                <div class="form-group">
                                                                    <button class="btn btn-sm btn-danger" type="button" onclick="removeHowWorksItem(this)">حذف آیتم</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                        <div class="col-12 mt-2 addItem">
                                                            <button class="btn btn-sm btn-success" type="button" onclick="addHowWorksItem(this)">افزودن آیتم جدید</button>
                                                        </div>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label text-primary">سکشن پشتیبانی</label>
                                                <div class="form-group">
                                                    <label for="support-url" class="form-label">لینک تماس</label>
                                                    <input id="support-url" type="text" name="home[support][url]" class="form-control ltr" value="{{@$options['home']['support']['url']}}">
                                                </div>
                                                <div class="form-group">
                                                    <label for="support-icon" class="form-label">آیکن تماس</label>
                                                    <input id="support-icon" type="text" name="home[support][icon]" class="form-control selector-icon-input ltr" value="{{@$options['home']['support']['icon']}}">
                                                </div>
                                                <div class="form-group">
                                                    <label class="form-label">توضیحات (راهنما)</label>
                                                    <textarea name="home[support][description]" class="form-control" maxlength="255">{{@$options['home']['support']['description']}}</textarea>
                                                </div>
                                                <div class="form-group supportChatMessages">
                                                    <label class="form-label">پیام های نمایشی چت</label>
                                                    @foreach($options['home']['support']['chats'] as $message_id => $message)
                                                        <div class="row message" data-id="{{$message_id}}">
                                                            <div class="col-xl-8 col-sm-12">
                                                                <input type="text" class="form-control mb-2" name="home[support][chats][{{$message_id}}][text]" value="{{@$message['text']}}">
                                                            </div>
                                                            <div class="col-xl-2 tx-12 col-sm-6">
                                                                <label class="rdiobox"><input {{@$message['is_support']?'checked':''}} name="home[support][chats][{{$message_id}}][is_support]" value="1" type="radio">
                                                                    <span>از طرف پشتیبان</span>
                                                                </label>
                                                                <label class="rdiobox"><input {{@$message['is_support']?'':'checked'}} name="home[support][chats][{{$message_id}}][is_support]" value="0" type="radio">
                                                                    <span>از طرف کاربر</span>
                                                                </label>
                                                            </div>
                                                            <div class="col-xl-2 col-sm-6">
                                                                <button type="button" class="btn btn-outline-danger" onclick="removeChatMessage(this)"><i class="far fa-trash-alt"></i></button>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                    <button type="button" class="btn btn-sm btn-success" onclick="addChatMessage(this)">افزودن پیام</button>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label text-primary">محبوب ترین بازی ها</label>
                                                <div class="row popularGameItems">
                                                    @foreach((array)@$options['home']['popularGames'] as $counter => $game)
                                                        <div class="col-xl-6 col-sm-12 mt-2 popularGameItem" data-id="{{$counter}}">
                                                            <div class="col-12 border rounded pt-2">
                                                                <div class="form-group">
                                                                    <label class="form-label">نام بازی</label>
                                                                    <input name="popularGames[{{$counter}}][title]" type="text" class="form-control" value="{{@$game['title']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">لینک بازی</label>
                                                                    <input name="popularGames[{{$counter}}][url]" type="text" class="form-control ltr" value="{{@$game['url']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">تصویر شخصیت بک گراند</label>
                                                                    <input name="popularGames[{{$counter}}][picture]" type="file" class="dropify mx-auto" data-default-file="{{@$game['picture']}}" data-allowed-file-extensions="png jpg">
                                                                    <small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">آیکن بازی</label>
                                                                    <input name="popularGames[{{$counter}}][icon]" type="file" class="dropify mx-auto" data-default-file="{{@$game['icon']}}" data-allowed-file-extensions="png jpg">
                                                                    <small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
                                                                </div>
                                                                <div class="form-group">
                                                                    <button class="btn btn-sm btn-danger" type="button" onclick="removePopularGame(this)">حذف بازی</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                    <div class="col-12 mt-2">
                                                        <button class="btn btn-sm btn-success" type="button" onclick="addPopularGame(this)">افزودن بازی جدید</button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label text-primary">براکت سازی</label>
                                                <div class="form-group">
                                                    <label for="brackets-description" class="form-label">توضیحات براکت سازی</label>
                                                    <textarea class="form-control" id="brackets-description" name="home[brackets][description]">{{@$options['home']['brackets']['description']}}</textarea>
                                                </div>
                                                <div class="form-group">
                                                    <label for="brackets-caption-1" class="form-label">کپشن اول</label>
                                                    <input class="form-control" id="brackets-caption-1" name="home[brackets][first-caption]" value="{{@$options['home']['brackets']['first-caption']}}">
                                                </div>
                                                <div class="form-group">
                                                    <label for="brackets-caption-2" class="form-label">کپشن دوم</label>
                                                    <input class="form-control" id="brackets-caption-2" name="home[brackets][second-caption]" value="{{@$options['home']['brackets']['second-caption']}}">
                                                </div>
                                                <div class="form-group">
                                                    <label for="brackets-competition" class="form-label">نمایش براکت از مسابقه :</label>
                                                    <input class="form-control" id="brackets-competition" name="home[brackets][showBracketOf]" data-value="{{@$options['home']['brackets']['showBracketOf']}}">
                                                    <small class="form-text text-danger">درون این فیلد آیدی مسابقه را وارد کنید مثال : AT1000</small>
                                                </div>
                                                <div class="form-group">
                                                    <label class="form-label text-primary">لیست ویژگی ها</label>
                                                    <div class="row lists">
                                                        @foreach((array)@$options['home']['brackets']['lists'] as $list_id => $list)
                                                            <div class="col-xl-6 col-sm-12 mt-2 list" data-id="{{$list_id}}">
                                                                <div class="col-12 border rounded pt-2">
                                                                    <div class="form-group">
                                                                        <label class="form-label">عنوان لیست</label>
                                                                        <input name="home[brackets][lists][{{$list_id}}][title]" type="text" class="form-control" value="{{@$list['title']}}">
                                                                    </div>
                                                                    <div class="form-group">
                                                                        <label class="form-label">آیتم ها</label>
                                                                        <div class="listOption">
                                                                            @foreach((array)@$list['items'] as $item_id => $item)
                                                                                <div class="item" data-id="{{$item_id}}">
                                                                                    <input name="home[brackets][lists][{{$list_id}}][items][{{$item_id}}]" type="text" class="form-control input-sm" value="{{$item}}">
                                                                                    <button type="button" onclick="removeListOption(this)" class="btn btn-sm btn-outline-danger">حذف آیتم</button>
                                                                                </div>
                                                                            @endforeach
                                                                            <div class="item">
                                                                                <button type="button" onclick="addListOption(this)" class="btn btn-sm btn-outline-info">افزودن آیتم</button>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="form-group">
                                                                        <button class="btn btn-sm btn-danger" type="button" onclick="removeList(this)">حذف لیست</button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                        <div class="col-12 mt-2">
                                                            <button class="btn btn-sm btn-success" type="button" onclick="addList(this)">افزودن لیست جدید</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="border-top"></div>

                                            <div class="form-group">
                                                <label class="form-label text-primary">سکشن بازیکنان برتر</label>
                                                <div class="form-group">
                                                    <label for="selectedGames" class="form-label">بازی های منتخب</label>
                                                    <select id="selectedGames" name="home[bestPlayers][from][]" class="form-control" multiple>
                                                        @foreach($games as $game)
                                                            <option value="{{$game->id}}" {{in_array($game->id,@$options['home']['bestPlayers']['from'])?'selected':''}}>{{$game->name('en')}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="border-top"></div>


                                            <div class="form-group mt-3">
                                                <label class="form-label text-primary">سکشن آمار ها</label>
                                                <div class="row SponsorItems">
                                                    <div class="form-group">
                                                        <label class="form-label">نمایش یا عدم نمایش</label>
                                                        <label class="custom-switch mt-2 mb-3">
                                                            <input type="checkbox" name="home[statisticsDisplayStatus]" {{ @$options['home']['statisticsDisplayStatus']== true?'checked':''}} class="custom-switch-input">
                                                            <span class="custom-switch-indicator"></span>
                                                            <span class="custom-switch-description">نمایش</span>
                                                        </label>
                                                    </div>




                                                    @foreach( \App\Enums\StatisticsReports::all() as  $index => $data)
                                                        <div class="form-group mr-2">
                                                            <div class="form-group">
                                                                <label class="form-label">{{$data["name"]}}</label>
                                                                <input name="home[statisticsReports][{{$data["id"]}}]"
                                                                       type="text" class="form-control"
                                                                       value="{{ @$options['home']['statisticsReports'][$data["id"]] ?? 0}}">
                                                            </div>
                                                        </div>

                                                    @endforeach

                                                </div>
                                            </div>
                                            <div class="border-top"></div>

                                            <div class="form-group mt-3 ">
                                                <label class="form-label text-primary">سکشن اسپانسر ها</label>
                                                <div class="row SponsorItems">
                                                    @foreach((array)@$options['home']['sponsors'] as $counter => $sponsor)
                                                        <div class="col-xl-4 col-sm-6 mt-2 SponsorItem" data-id="{{$counter}}">
                                                            <div class="col-12 border rounded pt-2">
                                                                <div class="form-group">
                                                                    <label class="form-label">نام اسپانسر</label>
                                                                    <input name="home[sponsors][{{$counter}}][name]" type="text" class="form-control" value="{{@$sponsor['name']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">لینک اسپانسر</label>
                                                                    <input name="home[sponsors][{{$counter}}][url]" type="text" class="form-control" value="{{@$sponsor['url']}}">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="form-label">لوگوی اسپانسر</label>
                                                                    <input name="home[sponsors][{{$counter}}][picture]" type="file" class="dropify mx-auto" data-default-file="{{@$sponsor['picture']}}" data-allowed-file-extensions="png jpg">
                                                                    <small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
                                                                </div>
                                                                <div class="form-group">
                                                                    <button class="btn btn-sm btn-danger" type="button" onclick="removeHomeSponsor(this)">حذف اسپانسر</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                    <div class="col-12 mt-2">
                                                        <button class="btn btn-sm btn-outline-info" type="button" onclick="addHomeSponsor(this)">افزودن اسپانسر</button>
                                                    </div>
                                                </div>
                                            </div>


                                        </div>





                                        <?php  $proaccount = $options['proaccount'] ?? '';   ?>
                                        <div class="tab-pane fade" id="prouser" role="tabpanel" aria-labelledby="nav-site-tab">
                                            <div class="form-group">
                                                <label class="main-content-label tx-12 tx-medium text-dark">محتوا</label>
                                                <textarea id="editor" class="form-control editor" name="MakeProDescription"
                                                          type="text">{{ $proaccount['text'] ?? '' }}</textarea>
                                            </div>

                                        </div>

                                    </div>
                                    <div class="form-group bt">
                                        <input type="submit" class="btn btn-primary" value="ذخیره تنظیمات قالب">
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

    <!-- TinyMCE-->
    <script src="{{asset('assets/admin/plugins/tinymce/tinymce.min.js')}}"></script>


    <!--Selectize Js-->
    <script src="{{asset('assets/admin/plugins/selectize/selectize.js')}}"></script>

    <!--Dropify JS-->
    <script src="{{asset('assets/admin/plugins/dropify/js/dropify.min.js')}}"></script>

    <!-- Custom Scripts-->
    <script>
        function showLoader(){
            $('.request-loader').fadeIn(300);
        }
        function closeLoader(){
            $('.request-loader').fadeOut(300);
        }
        tinymce.init({
            selector: '.editor',
            language: 'fa',
            min_height: 500,
            content_css: `{{asset('assets/admin/plugins/tinymce/content.css')}}`,
            fontsize_formats: "8pt 10pt 12pt 14pt 18pt 24pt 36pt",
            license_key: 'fu1jco532xtsrslo9agchlhjw5fci029exhjsew73o91bk9k',

            toolbar: 'formatselect | ' +
                'fontsizeselect | bold italic | forecolor backcolor | alignright aligncenter ' +
                'alignleft alignjustify | outdent indent bullist numlist | ' +
                'anchor link image media | ' +
                'code | undo redo help',
            plugins: [
                'advlist autolink lists link image charmap print preview anchor',
                'searchreplace visualblocks code fullscreen',
                'insertdatetime media table paste help wordcount',
                'image imagetools'
            ],
            menubar: 'insert',
            setup: function(editor){
                let typingTimer;
                let doneTypingInterval = 500;
                editor.on('keyup', function() {
                    clearTimeout(typingTimer);
                    typingTimer = setTimeout(function(){
                        let textContent = $(editor.selection.getEnd()).text();
                        let container = $('#mention');
                        let find = textContent.split('@');
                        if (find.length > 1) {
                            let usernameRegex = /^[a-zA-Z0-9]+$/;
                            if (usernameRegex.test(find.at(-1))) {
                                searchUsers(find.at(-1), editor);
                            }else if (container.is(":visible")) {
                                container.hide(100);
                            }
                        }else if (container.is(":visible")) {
                            container.hide(100);
                        }
                    },doneTypingInterval);
                }).on('keydown', function (){
                    clearTimeout(typingTimer);
                });
            },
            license_key: 'fu1jco532xtsrslo9agchlhjw5fci029exhjsew73o91bk9k'

        });
        function searchUsers(value,tinymceEditor = null){
            let data = {'username': value};
            $.ajax({
                url: `{{route('api.users.search')}}`,
                type: "GET",
                data: data,
                success: function (response){
                    let container = $('#mention');
                    if (response.users.length > 0){
                        let htmlRender = ``;
                        if (tinymceEditor){
                            let editorNode = $(tinymceEditor.getContainer());
                            let offset = editorNode.offset();
                            let toolbarHeight = editorNode.find('.tox-editor-header:eq(0)').height();
                            let bodyEditor = $(tinymceEditor.getBody());
                            let top = Math.round(Math.min(bodyEditor.height() + toolbarHeight, editorNode.height()) + offset.top + 25) + 'px';
                            let right = Math.round($(window).width() - (offset.left + editorNode.outerWidth())) + 20 +'px';
                            htmlRender += `<ul class="mention-list" style="top:${top};right:${right};">`;
                        }else {
                            htmlRender += `<ul class="mention-list">`;
                        }
                        response.users.forEach(function(user,index){
                            htmlRender += `<li data-value='${encodeURIComponent(JSON.stringify(user))}' onclick="setUserContent(this,'${encodeURIComponent(value)}')" tabindex="${index}">
                                        <div class="avatar">
                                            <img src="${user.avatar}">
                                        </div>
                                        <div class="info">
                                            <span class="name">${user.displayName}</span>
                                            <span class="username">${user.username.replace(value,`<b>${value}</b>`)}</span>
                                        </div>
                                        <span class="type">${user.type}</span>
                                    </li>`;
                        });
                        htmlRender += `</ul>`;
                        container.html(htmlRender);
                        if(!container.is(':visible')){
                            container.show(100);
                        }
                    }else if(container.is(':visible')) {
                        container.hide(100);
                    }
                },
            });
        }
        function setUserContent(elem,replacement){
            let search = "@"+decodeURIComponent(replacement);
            let data = JSON.parse(decodeURIComponent($(elem).data('value')));
            const editor = tinymce.activeEditor;
            let selection = $(editor.selection.getEnd());
            let replace = selection.html().replace(search,`<a class="mention" data-username="${data.username}" data-avatar="${data.avatar}" title="${data.username}" href="${data.url}">${data.displayName}</a>`);
            selection.html(replace);
            editor.save();
            let container = $('#mention');
            if(container.is(':visible')){
                container.hide(100);
            }
        }



        $("#selectedGames").selectize({
            maxItems: 8,
        });

        $("#select-categories").selectize({
            maxItems: 10,
        });

        $("#showPostsFrom").selectize({
            maxItems: 3,
        });

        $("#select-state").selectize({
            maxItems: 3,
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
        const dropifyOptions = {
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
        };
        $('.dropify').dropify(dropifyOptions);

        function addList(elem,maximum = 3){
            const items = $(elem).parents('.lists').find('.list[data-id]');
            const lastChild = items.last();
            const item_id = lastChild.length > 0?lastChild.data('id') + 1 : 0;
            if(items.length < maximum){
                $(`<div class="col-xl-6 col-sm-12 mt-2 list" data-id="${item_id}">
                    <div class="col-12 border rounded pt-2">
                        <div class="form-group">
                            <label class="form-label">عنوان لیست</label>
                            <input name="home[brackets][lists][${item_id}][title]" type="text" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">آیتم ها</label>
                            <div class="listOption">
                                <div class="item">
                                    <button type="button" onclick="addListOption(this)" class="btn btn-sm btn-outline-info">افزودن آیتم</button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <button class="btn btn-sm btn-danger" type="button" onclick="removeList(this)">حذف لیست</button>
                        </div>
                    </div>
                </div>`).insertBefore($(elem).parent());
            }else{
                Toast.fire({
                    icon: 'info',
                    title: `امکان افزودن بیشتر از ${maximum} لیست وجود ندارد`
                });
            }
        }
        function removeList(elem){
            $(elem).parents('.list').remove();
        }
        function addListOption(elem,maximum = 10){
            const list = $(elem).parents('.list');
            const items = $(elem).parents('.listOption').find('.item[data-id]');
            const lastChild = items.last();
            const item_id = lastChild.length > 0?lastChild.data('id') + 1 : 0;
            if(items.length < maximum){
                $(`<div class="item" data-id="${item_id}">
                <input name="home[brackets][lists][${list.data('id')}][items][${item_id}]" type="text" class="form-control input-sm">
                <button type="button" onclick="removeListOption(this)" class="btn btn-sm btn-outline-danger">حذف آیتم</button>
                </div>`).insertBefore($(elem).parent());
            }else{
                Toast.fire({
                    icon: 'info',
                    title: `امکان افزودن بیشتر از ${maximum} آیتم وجود ندارد`
                });
            }
        }
        function removeListOption(elem){
            $(elem).parents('.item').remove();
        }
        function removeHowWorksItem(elem){
            $(elem).parents('.howWorksItem').remove();
        }
        function removeHomeSponsor(elem){
            $(elem).parents('.SponsorItem').remove();
        }
        function addHomeSponsor(elem){
            const items = $('.SponsorItems .SponsorItem');
            const lastChild = items.last();
            const item_id = lastChild.length > 0?lastChild.data('id') + 1 : 0;
            $(`<div class="col-xl-4 col-sm-6 mt-2 SponsorItem" data-id="${item_id}">
                <div class="col-12 border rounded pt-2">
                    <div class="form-group">
                        <label class="form-label">نام اسپانسر</label>
                        <input name="home[sponsors][${item_id}][name]" type="text" class="form-control" >
                    </div>
                    <div class="form-group">
                        <label class="form-label">لینک اسپانسر</label>
                        <input name="home[sponsors][${item_id}][url]" type="text" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">لوگوی اسپانسر</label>
                        <input name="home[sponsors][${item_id}][picture]" type="file" class="dropify mx-auto" data-allowed-file-extensions="png jpg">
                        <small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
                    </div>
                    <div class="form-group">
                        <button class="btn btn-sm btn-danger" type="button" onclick="removeHomeSponsor(this)">حذف اسپانسر</button>
                    </div>
                </div>
            </div>`).insertBefore($(elem).parent());
            $('.dropify').dropify(dropifyOptions);
        }
        function addPopularGame(elem){
            const items = $('.popularGameItems .popularGameItem');
            const lastChild = items.last();
            const item_id = lastChild.length > 0?lastChild.data('id') + 1 : 0;
            if (items.length < 5){
                $(`<div class="col-xl-6 col-sm-12 mt-2 popularGameItem" data-id="${item_id}">
                        <div class="col-12 border rounded pt-2">
                            <div class="form-group">
                                <label class="form-label">نام بازی</label>
                                <input name="popularGames[${item_id}][title]" type="text" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">لینک بازی</label>
                                <input name="popularGames[${item_id}][url]" type="text" class="form-control ltr">
                            </div>
                            <div class="form-group">
                                <label class="form-label">تصویر شخصیت بک گراند</label>
                                <input name="popularGames[${item_id}][picture]" type="file" class="dropify mx-auto" data-allowed-file-extensions="png jpg">
                                <small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
                            </div>
                            <div class="form-group">
                                <label class="form-label">آیکن بازی</label>
                                <input name="popularGames[${item_id}][icon]" type="file" class="dropify mx-auto" data-allowed-file-extensions="png jpg">
                                <small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
                            </div>
                            <div class="form-group">
                                <button class="btn btn-sm btn-danger" type="button" onclick="removePopularGame(this)">حذف بازی</button>
                            </div>
                        </div>
                    </div>`).insertBefore($(elem).parent());
                $('.dropify').dropify(dropifyOptions);
            }else {
                Toast.fire({
                    icon: 'info',
                    title: 'امکان افزودن بیشتر از 5 آیتم وجود ندارد'
                });
            }
        }
        function removePopularGame(elem){
            $(elem).parents('.popularGameItem').remove();
        }
        function addChatMessage(elem){
            const countMessages = $('.supportChatMessages').children('.message').length;
            const message_id = countMessages > 0?countMessages+1:0;
            $(`<div class="row my-1 message" data-id="${message_id}">
                <div class="col-xl-8 col-sm-12">
                    <input type="text" class="form-control mb-2" name="home[support][chats][${message_id}][text]">
                </div>
                <div class="col-xl-2 tx-12 col-sm-6">
                    <label class="rdiobox"><input name="home[support][chats][${message_id}][is_support]" value="1" type="radio">
                        <span>از طرف پشتیبان</span>
                    </label>
                    <label class="rdiobox"><input name="home[support][chats][${message_id}][is_support]" value="0" type="radio" checked>
                        <span>از طرف کاربر</span>
                    </label>
                </div>
                <div class="col-xl-2 col-sm-6">
                    <button type="button" class="btn btn-outline-danger" onclick="removeChatMessage(this)"><i class="far fa-trash-alt"></i></button>
                </div>
            </div>`).insertBefore($(elem));
        }
        function removeChatMessage(elem){
            $(elem).parents('.message').remove();
        }
        function addHowWorksItem(elem){
            const items = $('.howWorksItems').children('.howWorksItem');
            const lastChild = items.last();
            const item_id = lastChild.length > 0?lastChild.data('id') + 1 : 0;
            if(items.length <= 6){
                $(`<div class="col-xl-4 col-sm-12 mt-2 howWorksItem" data-id="${item_id}">
                    <div class="col-12 border rounded pt-2">
                        <div class="form-group">
                            <label class="form-label">عنوان</label>
                            <input name="home[howWorks][${item_id}][title]" type="text" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">آیکن</label>
                            <input name="home[howWorks][${item_id}][icon]" type="text" class="form-control selector-icon-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label">متن دکمه</label>
                            <input name="home[howWorks][${item_id}][button]" type="text" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">لینک</label>
                            <input name="home[howWorks][${item_id}][url]" type="text" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">توضیحات (راهنما)</label>
                            <textarea name="home[howWorks][${item_id}][description]" class="form-control" maxlength="255"></textarea>
                        </div>
                        <div class="form-group">
                            <button class="btn btn-sm btn-danger" type="button" onclick="removeHowWorksItem(this)">حذف آیتم</button>
                        </div>
                    </div>
                </div>`).insertBefore($(elem).parent());
            }else {
                Toast.fire({
                    icon:'info',
                    title:'امکان افزودن بیشتر از 6 آیتم وجود ندارد'
                });
            }
        }
        function newTeammate(){
            const lastChild = $('.teammates .teammate:last-child');
            const id = lastChild.length > 0?lastChild.data('id') + 1:0;
            $('.teammates').append(`<div class="col-lg-4 col-md-6 col-sm-12 teammate" data-id="${id}">
                                        <div class="col-12 py-2 mb-2 rounded border">
                                            <div class="form-group">
                                                <label class="form-label">تصویر</label>
                                                <input type="file" name="about[team][${id}][picture]" class="dropify mx-auto"
                                                       data-allowed-file-extensions="png jpg">
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label">نام</label>
                                                <input class="form-control" type="text" name="about[team][${id}][name]">
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label">سمت</label>
                                                <input class="form-control" type="text" name="about[team][${id}][position]">
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label">لینک اینستاگرام</label>
                                                <input class="form-control" type="text" name="about[team][${id}][socials][instagram]">
                                            </div>
                                            <div class="form-group">
                                                <label class="form-label">لینک لینکدین</label>
                                                <input class="form-control" type="text" name="about[team][${id}][socials][linkedin]">
                                            </div>
                                            <div class="form-group">
                                                <button class="btn btn-sm btn-outline-danger" type="button" onclick="$(this).parents('.teammate:eq(0)').remove()">حذف</button>
                                            </div>
                                        </div>
                                    </div>`);
            $('.dropify').dropify(dropifyOptions);
        }
        function newAward(){
            const lastChild = $('.awards .award:last-child');
            const id = lastChild.length > 0?lastChild.data('id') + 1:0;
            $('.awards').append(`<div class="col-lg-4 col-md-6 col-sm-12 award" data-id="${id}">
                                    <div class="col-12 py-2 mb-2 rounded border">
                                        <div class="form-group">
                                            <label class="form-label">تصویر</label>
                                            <input type="file" name="about[awards][${id}][picture]" class="dropify mx-auto"
                                                   data-allowed-file-extensions="png jpg">
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">عنوان</label>
                                            <input class="form-control" type="text" name="about[awards][${id}][title]">
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">توضیحات کوتاه</label>
                                            <input class="form-control" type="text" name="about[awards][${id}][description]">
                                        </div>
                                        <div class="form-group">
                                            <button class="btn btn-sm btn-outline-danger" type="button" onclick="$(this).parents('.award:eq(0)').remove()">حذف</button>
                                        </div>
                                    </div>
                                </div>`);
            $('.dropify').dropify(dropifyOptions);
        }
        function addSlide(elem){
            let slider = $(elem).parents('.slider');
            const slider_id = slider.data('id');
            const slide_id = slider.children('.slide').length !== 0?slider.children('.slide').last().data('id') + 1:0;
            if (slider_id === 'home'){
                $(`<div class="col-xl-6 col-sm-12 mt-2 slide" data-id="${slide_id}">
				<div class="col-12 border rounded pt-2">
					<div class="form-group">
						<label class="form-label">تصویر</label>
						<input name="sliders[${slider_id}][${slide_id}][picture]" type="file" class="dropify mx-auto" data-allowed-file-extensions="png jpg">
						<small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
					</div>
					<div class="form-group">
						<label class="form-label">تصویر سربرگ</label>
						<input name="sliders[${slider_id}][${slide_id}][headingPicture]" type="file" class="dropify mx-auto" data-allowed-file-extensions="png jpg">
					</div>
					<div class="form-group">
						<label class="form-label">عنوان اسلاید</label>
						<input name="sliders[${slider_id}][${slide_id}][title]" type="text" class="form-control">
					</div>
					<div class="form-group">
						<label class="form-label">آیکن اسلاید</label>
						<input name="sliders[${slider_id}][${slide_id}][icon]" type="text" class="form-control selector-icon-input">
					</div>
					<div class="form-group">
						<label class="form-label">توضیحات اسلاید</label>
						<textarea name="sliders[${slider_id}][${slide_id}][description]" class="form-control"></textarea>
					</div>
					<div class="form-group">
						<label class="form-label">دکمه ها</label>
						<div class="row slide-buttons"></div>
						<button class="btn btn-sm btn-outline-info" type="button" onclick="addSlideButton(this)">افزودن دکمه</button>
					</div>
					<div class="form-group">
						<button class="btn btn-sm btn-danger" type="button" onclick="removeSlide(this)">حذف اسلاید</button>
					</div>
				</div>
			</div>`).insertBefore(slider.children('.addSlide'));
            }else {
            $(`<div class="col-xl-6 col-sm-12 mt-2 slide" data-id="${slide_id}">
                    <div class="col-12 border rounded pt-2">
                    <div class="form-group">
                        <label class="form-label">تصویر</label>
                        <input name="sliders[${slider_id}][${slide_id}][picture]" type="file" class="dropify mx-auto"
                               data-allowed-file-extensions="png jpg">
                        <small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">عنوان اسلاید</label>
                        <input name="sliders[${slider_id}][${slide_id}][title]" type="text" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">لینک اسلاید</label>
                        <input name="sliders[${slider_id}][${slide_id}][url]" type="text" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">توضیحات اسلاید</label>
                        <textarea name="sliders[${slider_id}][${slide_id}][description]" class="form-control"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">اسپانسر ها</label>
                        <div class="row sponsors"></div>
                    <button class="btn btn-sm btn-outline-info" type="button" onclick="addSlideSponsor(this)">افزودن اسپانسر</button>
                    </div>
                    <div class="form-group">
                       <button class="btn btn-sm btn-danger" type="button" onclick="removeSlide(this)">حذف اسلاید</button>
                   </div>
        </div></div>`).insertBefore(slider.children('.addSlide'));
            }
            $('.dropify').dropify(dropifyOptions);
        }
        function removeSlide(elem){
            $(elem).parents('.slide').remove();
        }
        function removeSlideSponsor(elem) {
            $(elem).parents('.sponsor').remove();
        }
        function removeSlideButton(elem) {
            $(elem).parents('.slide-button').remove();
        }
        function addSlideButton(elem) {
            let slide = $(elem).parents('.slide');
            const slide_id = slide.data('id');
            let slider = slide.parents('.slider');
            const slider_id = slider.data('id');
            let buttons = slide.find('.slide-button');
            const button_id = buttons.length !== 0?buttons.last().data('id') + 1:0;
            $(elem).parent().children('.slide-buttons').append(`<div class="col-lg-6 col-sm-12 slide-button" data-id="${button_id}">
                                                                    <div class="form-group">
                                                                        <small class="form-label tx-12 text-muted">متن دکمه</small>
                                                                        <input name="sliders[${slider_id}][${slide_id}][buttons][${button_id}][content]" type="text" class="form-control">
                                                                    </div>
                                                                    <div class="form-group">
                                                                        <small class="form-label tx-12 text-muted">آیکن دکمه</small>
                                                                        <input name="sliders[${slider_id}][${slide_id}][buttons][${button_id}][icon]" type="text" class="form-control selector-icon-input">
                                                                    </div>
                                                                    <div class="form-group">
                                                                        <small class="form-label tx-12 text-muted">لینک دکمه</small>
                                                                        <input name="sliders[${slider_id}][${slide_id}][buttons][${button_id}][url]" type="text" class="form-control">
                                                                    </div>
                                                                    <div class="form-group">
                                                                        <button class="btn btn-sm btn-outline-danger" type="button" onclick="removeSlideButton(this)">حذف دکمه</button>
                                                                    </div>
                                                                </div>`);
        }
        function addSlideSponsor(elem){
            let slide = $(elem).parents('.slide');
            const slide_id = slide.data('id');
            let slider = slide.parents('.slider');
            const slider_id = slider.data('id');
            let sponsors = slide.find('.sponsor');
            const sponsor_id = sponsors.length !== 0?sponsors.last().data('id') + 1:0;
            $(elem).parent().children('.sponsors').append(`<div class="col-lg-6 col-sm-12 sponsor" data-id="${sponsor_id}">
                <div class="form-group">
                    <small class="form-label tx-12 text-muted">آیکن اسپانسر</small>
                    <input name="sliders[${slider_id}][${slide_id}][sponsors][${sponsor_id}][picture]" type="file" class="dropify mx-auto" data-allowed-file-extensions="png jpg">
                    <small class="form-text text-muted">نکته : تصاویر کراپ میشوند برای همین تصویر با کیفیت آپلود شود</small>
                </div>
                <div class="form-group">
                    <small class="form-label tx-12 text-muted">نام اسپانسر</small>
                    <input name="sliders[${slider_id}][${slide_id}][sponsors][${sponsor_id}][name]" type="text" class="form-control">
                </div>
                <div class="form-group">
                    <button class="btn btn-sm btn-outline-danger" type="button" onclick="removeSlideSponsor(this)">حذف اسپانسر</button>
                </div>
            </div>`);
            $('.dropify').dropify(dropifyOptions);
        }
        function submitForm() {
            event.preventDefault();
            const form = $('#settingForm');
            let formData = new FormData(form[0]);
            $.ajax({
                url: `{{route('admin.settings.theme.update')}}`,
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
        function removeWeCanText(elem){
            $(elem).parents('.row')[0].remove();
        }
        function newWeCanText(elem){
            $(`<div class="row my-1">
                <div class="col-xl-11">
                <input type="text" class="form-control" name="weCan[]" placeholder="در {{config('app.name')}} میتوانیم ...">
                </div>
                <div class="col-xl-1">
                <button type="button" class="btn btn-outline-danger" onclick="removeWeCanText(this)"><i class="far fa-trash-alt"></i></button>
                </div>
                </div>`).insertBefore($(elem));
        }
    </script>
@endsection
