@extends('frontend.dashboard.layouts.master')
@section('title','کیف پول')
@section('content')

    <?php

    $sms_token= [];

   /* $off_code = [];
   if(\Session::has('off_code')){
        $off_code = \Session::get('off_code');
    }*/

    $withdraw_modal = "exampleModal2";

    if($withdrawRequestSessionData){
        $sms_token = $withdrawRequestSessionData;
        $withdraw_value  = $withdrawRequestSessionData['withdraw_value'] ?? false;

        //  dd($sms_token);

        if($withdraw_value)
            $withdraw_modal = "showsmsbox";

    }

    ?>


    <style>
        .codeoff {
            background: #3EB151;
            width: 60px;
            color: white;
            font-size: 20px;
            margin: 5px;
            padding: 10px;
            border-radius: 7px;
            max-width: 350px;
        }
    </style>


    <div class="wallet-body">
        <div class="wallet-body__header" style="flex-wrap: wrap;gap: 10px;">
            <div class="wallet-body__header-right">
                <span class="title">کیف پول من</span>
                {{--                            @if($user->wallet > 0)--}}
                {{--                                <a href="{{ route('dashboard.users.checkout.request',$user) }}" class="btn btn-success mr-3">تسویه حساب</a>--}}
                {{--                            @endif--}}
            </div>





            <div class="wallet-body__header-left" style="gap: 10px;">
                <a href="#" class="popup-button" id="withdrawWallet" data-show="#{{$withdraw_modal}}">
                    درخواست تسویه جدید
                </a>

                <div id="exampleModal2" class="overlay">
                    <div class="popup">
                        <div class="content box-div">
                            <div class="box-div__header">
                                <h2>درخواست تسویه جدید</h2>
                                <i class="icon-close"></i>
                            </div>
                            <div class="modal-body">
                                <form action="{{route('dashboard.payments.check')}}" method="post" class="form-tasvie">
                                    @csrf
                                    <span>
                                                <label for="requestAmount" class="font-weight-bold">مبلغ درخواستی</label>
                                                <input type="number" name="requestAmount" id="requestAmount" placeholder="برحسب تومان وارد کنید">
                                                </span>
                                    <span>
                                        <label for="wallet" class="font-weight-bold">مبلغ قابل برداشت</label>
                                        <input type="text" name="wallet" id="wallet" placeholder="مبلغ قابل برداشت"
                                               readonly value="{{ number_format( (int) $user->wallet )  }}">
                                    </span>
                                    <input type="submit" class="btn btn-success float-left font-weight-bold" value="ارسال درخواست تسویه" style="color:white; background: #3daa4f; font-size: 14px">
                                </form>
                            </div>
                        </div>
                    </div>
                </div>



                <a href="#" class="popup-button" id="withdrawGift" style="margin-right: 10px" data-show="#exampleModal3">
                    ارسال شارژ هدیه
                </a>

                <div id="exampleModal3" class="overlay">
                    <div class="popup">
                        <div class="content box-div">
                            <div class="box-div__header">
                                <h2>   ارسال شارژ هدیه</h2>
                                <i class="icon-close"></i>
                            </div>
                            <div class="modal-body">
                                <form action="{{$sendGiftModalRoute}}" method="post" class="form-tasvie">
                                    @csrf
                                    <span>
                                        <label for="requestAmount" class="font-weight-bold">نام کاربری  وارد کنید </label>
                                        <input type="text"
                                               @if($requestGiftWithdrawSessionData)
                                                 disabled  value="{{ $requestGiftWithdrawSessionData["receiver"]->username ?? '' }}"
                                               @else
                                                   value="" name="userInfo"
                                               @endif
                                               placeholder="نام کاربری وارد کنید">
                                    </span>

                                    <span>
                                        <label for="requestAmount" class="font-weight-bold">مبلغ مورد نظر </label>
                                          <input type="number" name="requestAmount"
                                                 @if($requestGiftWithdrawSessionData)
                                                     value="{{ $requestGiftWithdrawSessionData["withdraw_value"] ?? '' }}"
                                                 @else
                                                     value=""
                                                 @endif

                                                 placeholder="برحسب تومان وارد کنید">
                                    </span>

                                    <span>
                                        <label for="wallet" class="font-weight-bold">مبلغ قابل برداشت</label>
                                        <input type="text" name="wallet" id="wallet" placeholder="مبلغ قابل برداشت"
                                               disabled value="{{ number_format( (int) $user->wallet )  }}">
                                    </span>
                                    @if($requestGiftWithdrawSessionData)
                                        <span>
                                            <input type="hidden" name="receiverID" value="{{ $requestGiftWithdrawSessionData["receiver"]->id }}">
                                            <label for="requestAmount" class="font-weight-bold">نام نمایشی  </label>
                                            <input disabled type="text" value="{{ $requestGiftWithdrawSessionData["receiver"]->displayName }}" >
                                        </span>


                                        <span>
                                            <label for="requestAmount" class="font-weight-bold">پیامک دریافتی </label>
                                            <input type="text" name="otp" placeholder="پیامک دریافتی">
                                        </span>
                                    @endif





                                    <input type="submit" class="btn btn-success float-left font-weight-bold"
                                           @if($requestGiftWithdrawSessionData)
                                               value="ارسال درخواست "
                                           @else
                                               value="تایید درخواست "
                                           @endif

                                           style="color:white; background: #3daa4f; font-size: 14px">


                                    @if($requestGiftWithdrawSessionData)
                                        <a  class="btn__submit"  href="{{ route('dashboard.payments.cancelWithdraws')  }}"
                                            style="color:white; background: red; font-size: 14px" > انصراف </a>
                                    @endif

                                </form>
                            </div>
                        </div>
                    </div>
                </div>


                <div id="showsmsbox" class="overlay">
                    <div class="popup">
                        <div class="content box-div">
                            <div class="box-div__header">
                                <h2>
                                    ثبت پیامک دریافتی برای درخواست واریزی
                                    - مدت زمان اعتبار {{$minutesLeft}} دقیقه
                                </h2>
                                <i class="icon-close"></i>
                            </div>
                            <div class="modal-body">
                                <form action="{{route('dashboard.payments.check.otp')}}" method="post" class="form-tasvie">
                                    @csrf
                                    <span>
                                                <label for="requestAmount" class="font-weight-bold">پیامک دریافتی </label>
                                                <input type="text" name="otp" id="requestAmount" placeholder="پیامک دریافتی">
                                                </span>
                                    <span>
                                        <label for="wallet" class="font-weight-bold">مبلغ قابل برداشت</label>
                                        <input type="text" name=""  placeholder="مبلغ قابل برداشت"
                                               readonly value="{{  number_format( (int) ( $withdraw_value ?? 0 ) ) }}">
                                    </span>
                                    <input type="submit" class="btn btn-success float-left font-weight-bold" value="ارسال درخواست تسویه" style="color:white; background: #3daa4f; font-size: 14px">
                                </form>
                            </div>
                        </div>
                    </div>
                </div>



                <span class="separator"></span>
                {{--                            </div>--}}
                <div class="d-flex">
                <span class="title">موجودی</span>
                <div class="inventory">
                    <span class="inventory__price">{{number_format($user->wallet)}}</span>
                    <span class="inventory__unit">تومان</span>
                </div>
                </div>
            </div>






        </div>
        <div class="wallet-body__main">
            <div class="col-12 wallet-body__main-right">
                <div class="values">
                    <div class="values__item">
                        <span class="values__item-price">100,000</span>
                        <em class="values__item-unit">تومان</em>
                    </div>
                    <div class="values__item">
                        <span class="values__item-price">200,000</span>
                        <em class="values__item-unit">تومان</em>
                    </div>
                    <div class="values__item">
                        <span class="values__item-price">500,000</span>
                        <em class="values__item-unit">تومان</em>
                    </div>
                </div>

                <form onsubmit="gatewayRedirect()">
                    <div class="form-container">
                        <span class="increment icon-plus"></span>
                        <div class="input-price">
                            <span class="input-price__before">مبلغ شارژ</span>
                            <input name="amount"
                                   class="input-wallet"
                                   type="text"
                                   placeholder="0"
                                   value="{{ number_format($amount) }}"
                            >

                            <span class="input-price__after">تومان</span>
                        </div>
                        <span class="decrement icon-minus " style="margin-left: 5px;"></span>
                    </div>

                    <div class="form-container">


                        @if(!isset($off_code['name']))
                            <div class="input-price">
                                <span class="input-price__before">کد تخفیف </span>
                                <input name="offcode" class=""
                                       type="text" value="">
                                <span class="input-price__after">تومان</span>
                            </div>

                            <a href="#" id="codeoff" class="codeoff">
                                            <span class="gift-text">
                                                اعمال
                                            </span>
                            </a>
                        @else
                            <div class="input-price">
                                <span class="input-price__before">میزان تخفیف </span>
                                <input readonly  type="text" id="offCodeValue"
                                       value="{{ number_format((int) $off_code['value']) }}">
                                <span class="input-price__after">تومان</span>
                            </div>
                            <input type="hidden" id="offCode" value="{{$off_code['name']}}">

                            <a href="{{route('dashboard.checkoff.remove')}}" class="codeoff" style="background-color: #dc2d43">
                                            <span class="gift-text">
                                                حذف
                                            </span>
                            </a>
                        @endif
                    </div>
                    <button type="submit">
                        <div class="submit__text">
                            <span>میزان قابل پرداخت   <em>{{ number_format($shouldPay) }}</em></span>
                        </div>
                        <span class="submit__icon icon-arr-left-bold"></span>
                    </button>
                    @if($cashBack)
                        <div class="gift">
                            <div class="gift-percent">
                                <em>{{$cashBack}}</em><span class="icon-percent"></span>
                            </div>
                            <span class="gift-text">با شارژ کیف پول <em>{{$cashBack}} درصد</em> بازگشت به کیف پول شما انجام می شود</span>
                        </div>
                    @endif
                </form>
            </div>
            <div class="col-12 wallet-body__main-left">
                <div class="pro-card">
                    <div class="pro-card__top">
                        <div class="pro-card__top-right">
                            <span class="logo-type">{{config('app.name')}}</span>
                        </div>
                        <div class="pro-card__top-left">
                            <span class="cart-title__top">Atorit</span>
                            <span class="cart-title__bottom">CreditCard</span>
                        </div>
                    </div>
                    <div class="pro-card__bottom">
                        <div class="pro-card__bottom-right">
                            {{--                                        <span class="user__username">{{is_english($user->displayName())?config("app.genders.{$user->gender}.prefix").' '.\Illuminate\Support\Str::title($user->displayName()):''}}</span>--}}
                            <span class="user__username">{{$user->UserRealName()}}</span>
                            <span class="user__id">USERID : <span class="user__id id">{{$user->id}}</span></span>
                        </div>
                        <div class="pro-card__bottom-left">
                            <span class="user__wallet-inventory">{{number_format($user->wallet , 0 , '.' , '.')}}</span>
                            <span class="user__wallet-unit">TOMAN</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="wallet-body__footer">
            <div class="wallet-body__footer-right">
                <span>با شارژ کیف پول خود از مزایای بیشتری بهره ببرید  ،  در پرداخت های آتی سریعتر باشید و از {{config('app.name')}} حمایت بیشتری نمایید</span>
            </div>
            <div class="wallet-body__footer-left">
                <ul>
                    <li>
                        <span class="options-icon icon-gift"></span>
                        <span class="options-text">دریافت هدیه</span>
                    </li>
                    <li>
                        <span class="options-icon icon-clock"></span>
                        <span class="options-text">پرداخت سریع</span>
                    </li>
                    <li>
                        <span class="options-icon icon-heart1"></span>
                        <span class="options-text">حمایت آتوریت</span>
                    </li>
                    <li>
                        <span class="options-icon icon-cart-trolley"></span>
                        <span class="options-text">شارژ دلخواه</span>
                    </li>
                    <li>
                        <span class="options-icon icon-back"></span>
                        <span class="options-text">امکان بازگشت</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>

        function gatewayRedirect(){
            event.preventDefault();
            $.ajax({
                url: `{{route('api.pay')}}`,
                type: "POST",
                data: {
                    amount: $('.input-wallet').val(),
                    coupon: $('#offCode').val()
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
                            text: response.msg,

                        });
                        window.location.href = response.result.action;
                    }
                    else {
                        let Message = response.hasOwnProperty("error") ? response.error : response.msg
                        Swal.fire({
                            title: 'خطا',
                            text: Message,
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



        $(document).on("keypress", 'input[name="offcode"]', async function(e) {
            if (e.which == 10 || e.which == 13) {
                e.preventDefault();
                ajaxPayments(e);
            }
        });

        $(document).on("click", '#codeoff', async function(e) {
            e.preventDefault();
            ajaxPayments(e);
        });

        function showError(status){
            switch(status) {
                case 401:
                    Toast.fire({
                        'icon': 'error',
                        'title': 'لطفا ابتدا وارد حساب کاربری خود شوید'
                    });
                    break;
                default:
                    Toast.fire({
                        'icon': 'error',
                        'title': 'مشکلی رخ داد'
                    });
            }
        }


        function ajaxPayments(e){
            e.preventDefault();

            if($('input[name="offcode"]').val()){
                let paymentsData = {
                    name: $('input[name="offcode"]').val(),
                    amount: $('.input-wallet').val(),
                }

                $.ajax({
                    url: `{{route('dashboard.checkoff')}}`,
                    type: "GET",
                    data: paymentsData,
                    success: function (response){
                        let html = '';
                        if (response.ok){
                            Toast.fire({
                                'title': response.msg
                            });
                            Url  = window.location.href+"?code="+$('input[name="offcode"]').val();
                            window.location.replace(Url);
                        }else{
                            Toast.fire({
                                'icon': 'error',
                                'title': response.msg
                            });
                        }
                    },
                    error: function (xhr){
                        console.log(xhr);
                        Toast.fire({
                            'icon': 'error',
                            'title': 'خطا در ثبت درخواست'
                        });
                    }
                });
            }

        }


        @if($requestGiftWithdrawSessionData)
           $("#withdrawGift").trigger('click');
        @elseif($withdrawRequestSessionData)
           $("#withdrawWallet").trigger('click');
        @endif


        @if(\Session::has('success'))
            toastr.options =
            {
                "closeButton" : true,
                "progressBar" : true
            }
        toastr.success("{{ session('success') }}");
        @endif
        @if(Session::has('error'))
            toastr.options =
            {
                "closeButton" : true,
                "progressBar" : true
            }
        toastr.error("{{ session('error') }}");
        @endif


    </script>
@endsection