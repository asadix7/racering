@extends('frontend.dashboard.layouts.master')
@section('title', 'نتیجه پرداخت')
@section('content')
    <div class="financial-records-body">
        <div data-tabindex="financial-records">
            <div class="financial-records-body__header">
                <div class="financial-records-body__header-title">نتیجه پرداخت</div>
{{--                <div class="financial-records-body__header-left">--}}
{{--                </div>--}}
            </div>
            <div class="font-weight-bolder">
                <div class="text-center">
                    <i class="{{$result['ok'] ? 'icon-check text-success' : 'icon-close text-danger'}}" style="font-size:200px;"></i>
                </div>

                وضعیت پرداخت :
                @if($result['ok'] == false)
                    <span class="font-weight-bold text-danger">{{$result['msg']}}</span>


                @else


                    <span class="font-weight-bold text-danger">{{$result['msg']}}</span>

                    <br>
                    کد پیگیری  :
                    <span class="font-weight-bold text-danger">{{$result['order']->transaction_id}}</span>
                    <br>
                    شماره مرجع  :
                    <span class="font-weight-bold text-danger">{{$result['reference_id']}}</span>
                    <br>
                    <span class="font-weight-bold text-danger">{{$result['payedForMessage'][0]}}</span>

                    <span class="font-weight-bold text-success">{{$result['msg']}}</span>

                @endif



                <a href="{{route('dashboard')}}"><button class="btn btn-success float-left" style="background-color: #3eb151; color: white; font-weight: 600">بازگشت به داشبورد</button></a>
            </div>
        </div>
    </div>
@endsection
