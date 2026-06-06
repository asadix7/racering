@extends('frontend.dashboard.layouts.master')
@section('title','ایجاد مسابقه جدید')
@section('head')
    <style>
        .description p{

            color: #838d98;
            font-size: 14px;
            font-weight: 700;
            line-height: 33px;
        }
    </style>
@endsection
@section('content')


    <div class="create-match-body">
        <div class="create-match-body__header">
            <h4 class="create-match-body__header-text">ساخت مسابقه</h4>
            <hr>
        </div>
        <div class="create-match-body__form d-flex mb-5" style="justify-content: space-evenly;">

            @foreach($types as $type)
                <a class="bg-success text-white p-2 font-weight-bold type" style="border-radius: 5px" href="{{ route($type->routeName,['type'=>$type->name]) }}"> مسابقات {{$type->title}}  </a>

            @endforeach



        </div>
        <hr>
        <div class="mt-3 description row">
            <div class="col-12">


                <h3 class="fw-bold mb-3 mt-3">مسابقات رسمی</h1>
                    <p class=" mb-4">
                        ساختار رقابتی کامل همراه با ثبت‌نام عمومی و مدیریت قوانین، مراحل و نتایج.
                    </p>

                    <h4 class="fw-semibold mt-3 mb-3">ویژگی‌ها</h2>
                        <ul class="list-group mb-3">

                            <li class="list-group-item">
                                <b>ثبت‌نام عمومی</b>
                                <p class="text-muted small mb-1">تعیین ظرفیت، هزینه و بازه ثبت‌نام</p>
                            </li>

                            <li class="list-group-item">
                                <b>قوانین مسابقه</b>
                                <p class="small mb-1">شیوه برگزاری، محدودیت‌ها و نحوه تعیین برنده</p>
                            </li>

                            <li class="list-group-item">
                                <b>مدیریت مراحل</b>
                                <p class="small mb-1">ساخت براکت، جابه‌جایی شرکت‌کننده و ثبت نتایج</p>
                            </li>

                            <li class="list-group-item">
                                <b>کنترل شرکت‌کنندگان</b>
                                <p class=" mb-1">تأیید، حذف متخلف و جایگزینی</p>
                            </li>

                            <li class="list-group-item">
                                <b>نتایج رسمی</b>
                                <p class=" mb-1">انتشار نتایج پس از تأیید برگزارکننده</p>
                            </li>

                        </ul>

                        <h4 class="fw-semibold mt-4 mb-2">کاربردها</h2>
                            <ul class="list-group mb-3">
                                <li class="list-group-item ">
                                    <p>
                                        رویدادهای بزرگ و مسابقات جایزه‌دار
                                    </p>

                                </li>
                                <li class="list-group-item ">
                                    <p>

                                        لیگ‌های ماهانه/فصلی
                                    </p>
                                </li>
                                <li class="list-group-item ">

                                    <p>
                                        تورنمنت پلتفرم‌های مختلف (موبایل، استیم، کنسول      …)
                                    </p>
                                </li>
                            </ul>

                            <p class="mt-3">
                                *برای استفاده عملی: نیازمند بک‌اند جهت ثبت‌نام، پرداخت و مدیریت نتایج.*
                            </p>
            </div>
            <div class="col-12">
                <h3 class="fw-bold mb-3 mt-3">مسابقات غیررسمی</h3>
                <p class="mb-4">
                    در این مسابقات ثبت‌نام عمومی غیرفعال است و فقط مدیر برگزارکننده می‌تواند شرکت‌کننده‌ها را اضافه کند و نتایج را ثبت نماید.
                </p>

                <h4 class="fw-semibold mt-4 mb-3">ویژگی‌ها</h4>
                <ul class="list-group mb-3">

                    <li class="list-group-item">
                        <b>افزودن دستی شرکت‌کنندگان</b>
                        <p class="text-muted small mb-1">ورود نام، تیم یا آی‌دی بازیکنان بدون نیاز به ثبت‌نام</p>
                    </li>

                    <li class="list-group-item">
                        <b>مدیریت کامل براکت</b>
                        <p class="small mb-1">ساخت مراحل، جابه‌جایی شرکت‌کننده‌ها، تعیین برنده و ویرایش یا حذف بازی‌ها</p>
                    </li>

                    <li class="list-group-item">
                        <b>ثبت نتایج</b>
                        <p class="small mb-1">امکان ثبت نتیجه هر مسابقه توسط ادمین</p>
                    </li>

                    <li class="list-group-item">
                        <b>نمایش عمومی</b>
                        <p class="small mb-1">پس از ثبت نتایج، براکت برای همه کاربران قابل مشاهده می‌شود</p>
                    </li>

                </ul>

                <h4 class="fw-semibold mt-4 mb-3">کاربردها </h4>
                <ul class="list-group mb-3">
                    <li class="list-group-item">
                        <p>ساخت براکت برای مسابقات نمایشی و غیررسمی</p>
                    </li>
                    <li class="list-group-item">
                        <p>تست ساختار تورنمنت قبل از اجرای واقعی</p>
                    </li>
                    <li class="list-group-item">
                        <p>مدیریت مسابقاتی که شرکت‌کنندگان حساب کاربری ندارند</p>
                    </li>
                    <li class="list-group-item">
                        <p>انتشار نتایج مسابقات حضوری یا خصوصی</p>
                    </li>
                </ul>

                <p class="mt-3">
                    *این نوع مسابقات برای مدیریت سریع، تست ساختار و برگزاری رویدادهای محدود بسیار کاربردی هستند.*
                </p>

            </div>
        </div>
    </div>
@endsection


@section('script')
    <script>
        $(document).ready(function(){

            $(document).on("click", ".type:first", function (e) {
                e.preventDefault();
                let originalHref = $(this).attr("href");

                Swal.fire({
                    title: 'تعیین نوع مسابقه',
                    text:'آیا مسابقه رسمی است؟',
                    icon: 'question',
                    showDenyButton: true,
                    confirmButtonText: 'بله',
                    denyButtonText: 'خیر',
                }).then((result) => {

                    let newUrl = originalHref;
                    if (result.dismiss) {
                        return;
                    }
                    if (result.isConfirmed) {
                        // add query on confirm
                        newUrl += (originalHref.includes("?") ? "&" : "?") + "fake=no";
                    } else if (result.isDenied) {
                        // add query on cancel (optional)
                        newUrl += (originalHref.includes("?") ? "&" : "?") + "fake=yes";
                    }

                    // navigate to the final URL
                    window.location.href = newUrl;
                });
            });
        });

    </script>
    @include('frontend.layouts.alerts')

@endsection

