@extends('frontend.dashboard.layouts.master')
@section('title','حساب کاربری پرو')
@section('content')
                <div class="pro-body">
                    <div class="pro-body__header">
                        <div class="pro-body__header-right">
                            <span class="icon icon-pro"></span>
                            <span class="title">ارتقا حساب کاربری به پیشرفته</span>
                        </div>
                        <div class="pro-body__header-left">
                            <span>سطح حساب کاربری شما</span>
                            <span class="type">{{ $isUserPro ? "پیشرفته" : "رایگان" }}</span>
                        </div>
                    </div>
                    @if(!$isUserPro)
                    <div class="pro-body__main">
                        <div class="col-xl-12 col-24 pro-body__main-right">
                            <div class="plans">

                                @foreach(\App\Models\Plan::all() as $tariff)

                                        <div class="{{ $tariff->days == 365 ? 'card-plan active de'  : 'card-plan' }}" onclick="setTariffId('{{ $tariff->id }}')">
                                            <span class="card-plan__title">{{ $tariff->name }}</span>
                                            <div>
                                                <span class="card-plan__icon icon-checkd2"></span>
                                                <ins class="card-plan__price">{{ $tariff->amount }}</ins>
                                                <span class="card-plan__unit">تومان</span>
                                            </div>
                                        </div>

                                @endforeach


                            </div>
                            <form onsubmit="gatewayRedirect()">
                                <div class="input-gift">
                                    <input type="text" name="coupon"
                                           placeholder="کد تخفیف خود را وارد نمایید" id="coupon">
                                    <input type="hidden" id="amount" name="amount" value="0">
                                    <input type="hidden" id="tariffId" name="tariffId">
                                    <input type="hidden" id="orderable_type" name="orderable_type" value="User">
                                    <input type="hidden" id="isPro" name="isPro" value={{ true }}>
                                    <input type="hidden" id="orderable_id" name="orderable_id" value="{{ auth()->check() ?auth()->id() : "0" }}">
                                    <span class="icon-gift"></span>
                                </div>
                                <button type="submit">ارتقا حساب کاربری <span class="icon-arr-left-bold"></span></button>
                                <div class="rules-checkbox">
                                    <input id="c1"
                                           type="checkbox">
                                    <label for="c1"><a href="#">قوانین</a> آتوریت را خواندم و میخواهم حساب کاربری خود را ارتقا
                                        دهم.</label>
                                </div>
                            </form>
                        </div>
                        <div class="col-xl-12 col-24 pro-body__main-left">
                            {!!  $themeOptions['proaccount']['text'] !!}

                          {{--  <div class="pro-desc">
                                <p>
                                    با حساب کرابری رایگان لورم ایپسوم متن ساختگی با تولید سادگی نامفهوم از صنعت چاپ و با استفاده از
                                    طراحان
                                    گرافیک است. چاپگرها و متون بلکه روزنامه و مجله در ستون و سطرآنچنان که لازم است و برای شرایط فعلی را
                                    برای
                                    طراحان رایانه ای علی الخصوص طراحان خلاقی و فرهنگ پیشرو در زبان فارسی ایجاد کرد. در این صورت می توان
                                    امید
                                    داشت که تمام و دشواری موجود
                                </p>
                            </div>
                            <div class="pro-options">
                                <span class="pro-options__title">ویژگی های ارتقا حساب کاربری به پیشرفته پرو</span>
                                <ul>
                                    <li>
                                        <span class="options-icon icon-checkd2"></span>
                                        <span class="options-text">بدون تبلیغات</span>
                                    </li>
                                    <li>
                                        <span class="options-icon icon-checkd2"></span>
                                        <span class="options-text">افزایش حداکثر تعداد شرکت کنندگان به 512 نفر</span>
                                    </li>
                                    <li>
                                        <span class="options-icon icon-checkd2"></span>
                                        <span class="options-text">باز کردن فایل های ضمیمه فایل حداکثر 256 مگابایت در هر مسابقه</span>
                                    </li>
                                    <li>
                                        <span class="options-icon icon-checkd2"></span>
                                        <span class="options-text">ادغام راه برای پرداخت ها (همه هزینه های رویداد اکنون رایگان است)</span>
                                    </li>
                                </ul>
                            </div>--}}
                        </div>
                    </div>
                        @else
                        <div class="alert alert-success font-weight-bold">
                            کاربر گرامی شما تا
                            <span>{{ $expired_at }}</span>
                            روز دیگر کاربر پیشرفته آتوریت میباشید
                        </div>
                        @endif
                </div>
@endsection
@section('script')
    <script>
        function setTariffId(tariffId) {
            document.getElementById('tariffId').value = tariffId;
        }
        setTariffId(2);


        function gatewayRedirect(){
            event.preventDefault();
            $.ajax({
                url: `{{route('api.pay')}}`,
                type: "POST",
                data: {
                    amount: '0',
                    orderable_type:document.getElementById('orderable_type').value,
                    orderable_id:document.getElementById('orderable_id').value,
                    coupon:document.getElementById('coupon').value,
                    tariffId:document.getElementById('tariffId').value,
                    isPro:true,
                    redirect_route:`{{ route('dashboard.pro') }}`
                },
                beforeSend: function (){
                    Swal.fire({
                        title: 'انتقال به درگاه پرداخت ...',
                        allowEscapeKey: false,
                        allowOutsideClick: false,
                        didOpen: () => {
                        Swal.showLoading()
                    }
                });
                },
                success: function(response){
                    if(response.ok){
                        Swal.fire({
                            title: 'در حال انتقال ...',
                            icon: 'success',
                        });
                        window.location.href = response.result.action;
                    }else {
                        Swal.fire({
                            title: 'خطا',
                            text: response.error,
                            icon: 'error',
                        });
                    }
                },
                error: function(){
                    Swal.fire({
                        title: 'مشکلی در انتقال به درگاه رخ داد',
                        icon: 'error',
                    });
                }
            });
        }

    </script>

    @endsection

