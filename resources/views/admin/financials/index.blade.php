@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title')
    مدیریت امور مالی
@endsection
@section('head')
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/dropzone/dropzone.min.css')}}">
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/selectize/selectize.bootstrap4.min.css')}}">
@endsection
@section('content')


    <!-- Main Content-->
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">

                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5"> مدیریت امور مالی</h2>
                    </div>
                </div>


                <div class="row row-sm">
                    <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12">
                        <div class="card custom-card">
                            <div class="row row-sm pl-4 pr-4 mt-2">
                                @foreach($orderSumsAll as $orderSum)
                                <div class="col-lg-3 col-xl-3">
                                    <div class="card border custom-card">
                                        <div class="card-body">
                                            <div class="d-flex">
                                                <span class="crypto-icon bg-primary-transparent ml-3 my-auto"><i class="fe fe-dollar-sign text-primary"></i></span>
                                                <div class="">
                                                    <p class="text-uppercase tx-13 text-muted mb-1">{{ \App\Enums\PaymentStatuses::tryFrom($orderSum->status)->label() }}</p>
                                                    <h5 class="">{{ number_format($orderSum->total ) }} <span class="tx-14 text-muted font-weight-normal mr-1">تومان</span></h5>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                            </div>

                        </div>

                    </div>
                </div>

                <div class="row">
                    <div class="col my-3">
                        <div class="card">
                            <div class="card-body">

                                <div class="row align-items-center" style="gap:10px;">

                                    <form method="GET">
                                        <div class="d-flex mt-4 mt-lg-0">


                                            <div class=" mr-2  col-3">
                                                <label>نام کاربر </label>
                                                <select name="user_id" class="form-control select2">
                                                    <option value="0">همه</option>
                                                    @foreach($uniqueUserNames as $username)
                                                        <option
                                                                {{ $requestData->get('user_id')== $username['id'] ? ' selected' : ''}}
                                                                value="{{$username['id']}}">{{$username['name']}}</option>
                                                    @endforeach

                                                </select>
                                            </div>


                                            <div class=" mr-2  col-3">
                                                <label>وضعیت  </label>
                                                <select name="status" class="form-control">
                                                    <option value="-1">همه</option>
                                                    @foreach (\App\Enums\PaymentStatuses::cases() as $gender_id => $paymentStatuses)
                                                        <option
                                                                {{ $requestData->get('status')== $paymentStatuses->value ? ' selected' : ''}}
                                                                value="{{ $paymentStatuses->value }}">{{$paymentStatuses->label() }}</option>
                                                    @endforeach

                                                </select>
                                            </div>

                                            <div class="filter-group mr-3">
                                                <label>از تاریخ </label>
                                                <input class="form-control fc-datepicker hasDatepicker2"
                                                       value="{{$requestData->get('from')}}" placeholder="ماه / روز / سال"
                                                       name="from" type="text" id="dp1695380339021">
                                            </div>
                                            <div class="filter-group mr-3">
                                                <label>تا تاریخ </label>
                                                <input class="form-control fc-datepicker hasDatepicker2" placeholder="ماه / روز / سال"
                                                       name="to"  value="{{$requestData->get('to') }}"
                                                       type="text" id="dp1695380339021">
                                            </div>
                                            <div class="filter-group mr-3">
                                                <button type="submit" class="btn mt-4 btn-primary my-2 btn-icon-text">
                                                    اعمال
                                                </button>

                                            </div>


                                        </div>

                                    </form>

                                </div>

                                <div class="row row-sm pl-4 pr-4 mt-2">
                                    @foreach($orderSumsFiltered as $orderSum)
                                        <div class="col-lg-3 col-xl-3">
                                            <div class="card border custom-card">
                                                <div class="card-body">
                                                    <div class="d-flex">
                                                        <span class="crypto-icon bg-primary-transparent ml-3 my-auto"><i class="fe fe-dollar-sign text-primary"></i></span>
                                                        <div class="">
                                                            <p class="text-uppercase tx-13 text-muted mb-1">{{ \App\Enums\PaymentStatuses::tryFrom($orderSum->status)->label() }}</p>
                                                            <h5 class="">{{ number_format($orderSum->total ) }} <span class="tx-14 text-muted font-weight-normal mr-1">تومان</span></h5>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <table class="table table-striped table-bordered mt-3">
                                    <thead>
                                    <tr>
                                        <th>ردیف</th>
                                        <th>نام کاربری</th>
                                        <th>مبلغ (ریال)</th>
                                        <th>پرداخت برای</th>
                                        <th class="text-center">تاریخ</th>
                                        <th class="text-center">ساعت</th>
                                        <th>وضعیت</th>
                                        <th>کد رهگیری</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php  ?>
                                    @foreach($orders as $order)
                                        <tr>
                                            <td>{{ $loop->index+1 }}</td>
                                            <td>{{ $order->user()->username }}</td>
                                            <td>{{ number_format($order->payed) }}</td>

                                            <td>
                                                {{ $order->type($order->payed_for) }}

                                                @if($order->payed_for=="Competitions")
                                                    {!!  Optional($order->competitions->first())->displayNameWithLink() !!}
                                                @endif

                                            </td>
                                            <td class="text-center">
                                            {{ JustPDate($order->created_at)  }}
                                            </td>
                                            <td class="text-center">
                                                {{ JustPTime($order->created_at)  }}
                                            </td>
                                            <td><span @class([
                                                'text-success' => $order->status == 2,
                                                'text-info' => $order->status == 1,
                                                'text-danger' => $order->status == 0
                                                ])>
                                                {{ $order->status() }}
                                                </span></td>
                                            <td>{{ $order->transaction_id }}</td>
                                        </tr>

                                    @endforeach
                                    </tbody>
                                </table>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="row orderRender">
                    <div class="col-mt-3">
                        {!! $orders->render() !!}
                    </div>
                </div>

            </div>
        </div>
    </div>


@endsection

@section("script")
    <script>
        $(document).ready(function(){
            $(".select2").select2({
                placeholder: "یکی را انتخاب کن",
                searchInputPlaceholder: "Search",
                width: "100%"
            }), $(".select2-flag-search").select2({
                templateResult: e, templateSelection: e, escapeMarkup: function (e) {
                    return e
                }
            })
        });


    </script>
@endsection
