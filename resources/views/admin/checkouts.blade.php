@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')

@section('title')
    تسویه حساب کیف پول ها
@endsection
@section('head')وضعیت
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
                        <h2 class="main-content-title tx-24 mg-b-5"> مدیریت تسویه ها</h2>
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
                                                        <p class="text-uppercase tx-13 text-muted mb-1">{{ \App\Enums\FrozenAssetStatus::getStatusName($orderSum->status) }}</p>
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
                                            <div class=" mr-2  col-2">
                                                <label>نام کاربر </label>
                                                <select name="user_id" class="form-control">
                                                    <option value="0">همه</option>
                                                    @foreach($uniqueUserNames as $username)
                                                        <option {{ $requestData->get('user_id')== $username['id'] ? ' selected' : ''}}
                                                                value="{{$username['id']}}">{{$username['name']}}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class=" mr-2  col-2">
                                                <label>وضعیت  </label>
                                                <select name="status" class="form-control  ">

                                                    <option  {{ (string) $requestData->get('status', -1) === '-1' ? ' selected' : ''}} value="-1">همه</option>
                                                    @foreach ( \App\Enums\FrozenAssetStatus::getAll() as $statusID => $statusName)
                                                        <option
                                                                {{ (string) $requestData->get('status', -1) === (string) $statusID ? ' selected' : ''}}
                                                                value="{{ $statusID }}">{{$statusName}}</option>
                                                    @endforeach

                                                </select>
                                            </div>

                                            <div class="filter-group mr-3">
                                                <label>ثبت  از تاریخ </label>
                                                <input class="form-control fc-datepicker hasDatepicker2 allow-past-dates"
                                                       value="{{$requestData->get('createFrom')}}" placeholder="ماه / روز / سال"
                                                       name="createFrom" type="text" id="dp1695380339021">
                                            </div>
                                            <div class="filter-group mr-3">
                                                <label>ثبت  تا تاریخ  </label>
                                                <input class="form-control fc-datepicker hasDatepicker2 allow-past-dates" placeholder="ماه / روز / سال"
                                                       name="createTo"  value="{{$requestData->get('createTo') }}"
                                                       type="text" id="dp1695380339021">
                                            </div>

                                            <div class="filter-group mr-3">
                                                <label>انجام از تاریخ </label>
                                                <input class="form-control fc-datepicker hasDatepicker2 allow-past-dates"
                                                       value="{{ $requestData->has('from') ? $requestData->get('from') : '' }}" placeholder="ماه / روز / سال"
                                                       name="from" type="text" id="dp1695380339021">
                                            </div>
                                            <div class="filter-group mr-3">
                                                <label>انجام تا تاریخ  </label>
                                                <input class="form-control fc-datepicker hasDatepicker2 allow-past-dates" placeholder="ماه / روز / سال"
                                                       name="to"  value="{{ $requestData->has('to') ? $requestData->get('to') : '' }}"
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
                                                            <p class="text-uppercase tx-13 text-muted mb-1">{{ \App\Enums\FrozenAssetStatus::getStatusName($orderSum->status) }}</p>
                                                            <h5 class="">{{ number_format($orderSum->total ) }} <span class="tx-14 text-muted font-weight-normal mr-1">تومان</span></h5>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>


                                <table class="table table-hover table-bordered mt-3">
                                    <thead>
                                    <tr>
                                        <th class="text-center">ردیف</th>
                                        <th class="text-center">کاربر</th>
                                        <th class="text-center">مبلغ (تومان)</th>
                                        <th class="text-center">شماره شبا</th>
                                        <th class="text-center">شماره حساب</th>
                                        <th class="text-center">شماره کارت</th>
                                        <th class="text-center">زمان ثبت درخواست</th>
                                        <th class="text-center">زمان بررسی درخواست</th>
                                        <th class="text-center">وضعیت</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($checkouts as $checkout)
                                        <tr data-id="{{$checkout->id}}"
                                            data-detail="{{!is_null($checkout->value)?json_decode($checkout->value)->details ?? '-':'-'}}">
                                            <td class="text-center">{{(($checkouts->currentPage() - 1) * $checkouts->perPage()) + $loop->iteration}}</td>
                                            <td class="text-center">
                                                <a
                                                        href="{{ route('admin.users.edit',$checkout->user_id) }}">{{ $checkout->user->displayName() }}</a>
                                            </td>
                                            <td class="text-center">{{ number_format($checkout->amount) }}</td>
                                            <td class="text-center">
                                                @if($checkout->status == \App\Enums\FrozenAssetStatus::PENDING)
                                                    {{ $checkout->user->bankAccount()->iban ?? "-" }}
                                                @else
                                                    {{!is_null($checkout->value) && ($result = json_decode($checkout->value)) ? $result->card->iban ?? "-" : "-"}}
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($checkout->status == \App\Enums\FrozenAssetStatus::PENDING)
                                                    {{ $checkout->user->bankAccount()->account_number ?? "-" }}
                                                @else
                                                    {{$result->card->account_number ?? "-"}}
                                                @endif
                                            </td>
                                            <td class="text-center" dir="ltr">{{ optional($checkout->meta->firstWhere('key', 'card_number'))->value ?? '-' }}</td>

                                            <td class="text-center">
                                                {{  \PdateFormat($checkout->created_at) }}
                                            </td>

                                            @if($checkout->status != \App\Enums\FrozenAssetStatus::PENDING )
                                                <td class="text-center">
                                                    {{  \PdateFormat($checkout->updated_at) }}
                                                </td>
                                            @else
                                                <td class="text-center">
                                                    -
                                                </td>
                                            @endif

                                            <td class="text-center"><span @class([
                                                'text-success' => $checkout->status == 2,
                                                'text-danger' => $checkout->status == 0,
                                                'text-info' => $checkout->status == 1
                                                ])>
                                                {{ $checkout->status($checkout->status)['name'] ?? 'نامشخص' }}
                                                    &nbsp;|&nbsp;
                                            @if($checkout->status == \App\Enums\FrozenAssetStatus::PENDING    )
                                                        <button type="button" data-target="#withdraw-result"
                                                                data-toggle="modal" data-status="2"
                                                                class="withdraw-action btn btn-sm btn-success">تایید</button>
                                                        <button type="button" data-target="#withdraw-result"
                                                                data-toggle="modal" data-status="0"
                                                                class="withdraw-action btn btn-sm btn-danger">رد</button>
                                                    @else
                                                        <button type="button" data-target="#withdraw-result"
                                                                data-toggle="modal" data-status="3"
                                                                class="withdraw-action btn btn-sm btn-info">جزئیات</button>
                                            @endif
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                                {{$checkouts->links('admin.layouts.pagination')}}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Set Withdraw Result -->
    <div class="modal" id="withdraw-result">
        <div class="modal-dialog wd-xl-400" role="document">
            <div class="modal-content">
                <div class="modal-body pd-20 pd-sm-40">
                    <button aria-label="بستن" class="close pos-absolute t-15 r-20 tx-26" data-dismiss="modal"
                            type="button"><span aria-hidden="true">×</span></button>
                    <h5 class="modal-title mb-4 text-center"></h5>
                    <form autocomplete="off" action="{{route('admin.withdraw.action')}}" method="POST">
                        @csrf
                        <input type="hidden" name="id">
                        <input type="hidden" name="status">
                        <div class="form-group">
                            <label class="form-label tx-12">جزئیات <span
                                        class="text-danger tx-10">(ضروری)</span></label>
                            <textarea class="form-control" style="min-height: 150px;" name="details"></textarea>
                        </div>
                        <input type="submit" class="btn ripple btn-primary btn-block" value="ثبت">
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- Set Withdraw Result -->
@endsection
@section('script')
    <script>
        @if(\Session::has('success'))
            toastr.options = {
            "closeButton": true,
            "progressBar": true
        }
        toastr.success("{{ session('success') }}");
        @endif
        @if(\Session::has('error'))
            toastr.options = {
            "closeButton": true,
            "progressBar": true
        }
        toastr.error("{{ session('error') }}");
        @endif

        $(document).on('click', '.withdraw-action', function () {
            const id = $(this).parents('tr').attr('data-id');
            const status = $(this).attr('data-status');
            let modalTitle = $('#withdraw-result .modal-title');
            let formDetails = $('#withdraw-result form textarea[name=details]');
            let formSubmit = $('#withdraw-result form input[type=submit]');

            //refresh form
            $('#withdraw-result form')[0].reset();
            formSubmit.show();
            formDetails.prop('readonly', false);

            $('#withdraw-result input[name="id"]').val(id);
            $('#withdraw-result input[name="status"]').val(status);
            const statusTypes = {
                '0': {
                    'title': 'دلیل رد درخواست',
                    'titleClass': 'text-danger'
                },
                '2': {
                    'title': 'شناسه پرداخت را وارد کنید',
                    'titleClass': 'text-success'
                },
                '3': {
                    'title': 'جزئیات برداشت',
                    'titleClass': 'text-info'
                }
            };
            modalTitle.text(statusTypes[status].title);
            modalTitle.removeClass('text-warning text-success text-info');
            modalTitle.addClass(statusTypes[status].titleClass);
            if (status === "2") {
                formDetails.val('شناسه پرداخت : ');
            }
            if (status === "3") {
                const detail = $(this).parents('tr').attr('data-detail');
                formDetails.val(detail);
                formDetails.prop('readonly', true);
                formSubmit.hide();
            }
        });

    </script>
@endsection
