@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title')
    بلوکه شده ها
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
                <div class="row">

                    <div class="col my-3">
                        <div class="page-header">
                            <div>
                                <h2 class="main-content-title tx-24 mg-b-5"> بلوکه شده ها</h2>
                            </div>
                        </div>


                        <div class="row row-sm">
                            <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12">
                                <div class="card custom-card">
                                    <div class="row row-sm pl-4 pr-4 mt-2">
                                        @foreach($orderSumsAll as $itemSum)
                                            <div class="col-lg-3 col-xl-3">
                                                <div class="card border custom-card">
                                                    <div class="card-body">
                                                        <div class="d-flex">
                                                            <span class="crypto-icon bg-primary-transparent ml-3 my-auto"><i class="fe fe-dollar-sign text-primary"></i></span>
                                                            <div class="">
                                                                <p class="text-uppercase tx-13 text-muted mb-1">{{ \App\Enums\FrozenAssetTypes::getTypeName($itemSum->type) }}</p>
                                                                <h5 class="">{{ number_format($itemSum->total ) }} <span class="tx-14 text-muted font-weight-normal mr-1">تومان</span></h5>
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
                        <div class="card">
                            <div class="card-body">


                                <div class="row align-items-center" style="gap:10px;">

                                    <form method="GET">
                                        <div class="d-flex mt-4 mt-lg-0">

                                            <div class=" mr-2  col-2">
                                                <label>نام کاربر </label>
                                                <select name="user_id" class="form-control select2">
                                                    <option value="0">همه</option>
                                                  @foreach($uniqueUserNames as $username)
                                                        <option
                                                                {{$requestData->get('user_id')==$username['id'] ? ' selected' : ''}}
                                                                value="{{$username['id']}}">{{$username['name']}}</option>
                                                    @endforeach

                                                </select>
                                            </div>


                                            <div class="form-group">
                                                <label>نام خانوادگی  </label>
                                                <div class="col-lg">
                                                    <input class="form-control" name="lname"
                                                           value="{{$requestData->get('lname') ?? "" }}"
                                                           placeholder="نام خانوادگی  " type="text">
                                                </div>
                                            </div>

                                            <div class="form-group">
                                                <label>مبلغ   </label>
                                                <div class="col-lg">
                                                    <input class="form-control" name="price"
                                                           value="{{$requestData->get('price') ?? "" }}"
                                                           placeholder="مبلغ" type="text">
                                                </div>
                                            </div>

                                            <div class="form-group ">
                                                <label>نوع مسدودی  </label>
                                                <div class="col-lg">
                                                    <select id="input-province" name="type" style="width: 100%"  class="form-control">
                                                        <option value="0"  selected>نوع مسدودی را انتخاب کنید</option>
                                                        @foreach(\App\Enums\FrozenAssetTypes::all() as $key => $label)
                                                            <option value="{{$key}}" {{old('type',$requestData->get('type') ) == $key ? 'selected':''}}>{{$label}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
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
                                    @foreach($orderSumsFiltered as $itemSum)
                                        <div class="col-lg-3 col-xl-3">
                                            <div class="card border custom-card">
                                                <div class="card-body">
                                                    <div class="d-flex">
                                                        <span class="crypto-icon bg-primary-transparent ml-3 my-auto"><i class="fe fe-dollar-sign text-primary"></i></span>
                                                        <div class="">
                                                            <p class="text-uppercase tx-13 text-muted mb-1">{{ \App\Enums\FrozenAssetTypes::getTypeName($itemSum->type) }}</p>
                                                            <h5 class="">{{ number_format($itemSum->total ) }} <span class="tx-14 text-muted font-weight-normal mr-1">تومان</span></h5>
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
                                        <th>مسابقه</th>
                                        <th>مبلغ</th>
                                        <th>نوع</th>
                                        <th>زمان ایجاد</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($frozenAssets as $frozenAsset)
                                        <tr>
                                            <td>{{ $loop->index+1 }}</td>
                                            <td>{{ $frozenAsset->user->username }}</td>
                                            <td>{{ (!is_null($competition = $frozenAsset->competition)?$competition->title:'-') }}</td>
                                            <td>{{ number_format($frozenAsset->amount) }}</td>
                                            <td>
                                                {{ $frozenAsset->type($frozenAsset->type) }}
                                              </td>
                                            <td>{{ PdateFormat($frozenAsset->created_at)}}</td>
                                        </tr>

                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-mt-3">
                        {!! $frozenAssets->render() !!}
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
