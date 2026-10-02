@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title','مسابقات')
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">مسابقات</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">مسابقات</li>
                        </ol>
                    </div>
                </div>

                <div class="row row-sm">
                    <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12">
                        <div class="card custom-card">
                            <div class="row row-sm pl-4 pr-4 mt-2">
                                @foreach($orderSumsAll ?? []  as $orderSum)
                                    <div class="col-lg-3 col-xl-3">
                                        <div class="card border custom-card">
                                            <div class="card-body">
                                                <div class="d-flex">
                                                    <span class="crypto-icon bg-primary-transparent ml-3 my-auto"><i class="fe fe-corner-up-left text-primary"></i></span>
                                                    <div class="">
                                                        <p class="text-uppercase tx-13 text-muted mb-1">{{ \App\Enums\CompetitionStatus::getStatusName($orderSum->status) }}</p>
                                                        <h5 class="">{{ number_format($orderSum->total ) }} <span class="tx-14 text-muted font-weight-normal mr-1">عدد</span></h5>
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


                <!-- End Page Header -->

                <!--Row-->
                <div class="row row-sm">
                    <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12 grid-margin">
                        <div class="card custom-card">
                            <div class="card-header border-bottom-0 pb-0">

                                <form method="GET">
                                    <div class="d-flex mt-4 mt-lg-0">

                                        <div class=" mr-2  col-2">
                                            <label>برگزارکننده  </label>
                                            <select name="user_id" class="form-control select2">
                                                <option value="0">همه</option>
                                                @foreach($allCreators as $allCreator)
                                                    <option
                                                            {{ $requestData->get('user_id')== $allCreator->id ? ' selected' : ''}}
                                                            value="{{$allCreator->id}}">{{$allCreator->username}}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class=" mr-2  col-2">
                                            <label>بازی  </label>
                                            <select name="cat_id" class="form-control select2">
                                                <option value="0">همه</option>
                                                @foreach($allCategories as $allCategory)
                                                    <option
                                                            {{ $requestData->get('cat_id')== $allCategory->id ? ' selected' : ''}}
                                                            value="{{$allCategory->id}}">{{$allCategory->name}}</option>
                                                @endforeach

                                            </select>
                                        </div>

                                        <div class=" mr-2  col-2">
                                            <label>وضعیت  </label>
                                            <select name="status_id" class="form-control">
                                                <option value="0">همه</option>
                                                @foreach(config('app.competitionStatuses') as $type)
                                                    @if($type['status_id'] < 5 )
                                                        <option
                                                                {{ $requestData->get('status_id')== $type['status_id'] ? ' selected' : ''}}
                                                                value="{{$type['status_id']}}">{{@$type['name']}}</option>
                                                    @endif

                                                @endforeach

                                            </select>
                                        </div>






                                        <div class="filter-group">
                                            <label>عنوان</label>
                                            <div class="col-lg">
                                                <input class="form-control"  name="key"
                                                       value="{{$requestData->get('key') ?? "" }}"
                                                       placeholder="جستجو" type="text">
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
                                @foreach($orderSumsFiltered as $orderSum)
                                    <div class="col-lg-3 col-xl-3">
                                        <div class="card border custom-card">
                                            <div class="card-body">
                                                <div class="d-flex">
                                                    <span class="crypto-icon bg-primary-transparent ml-3 my-auto"><i class="fe fe-corner-up-left text-primary"></i></span>
                                                    <div class="">
                                                        <p class="text-uppercase tx-13 text-muted mb-1">{{ \App\Enums\CompetitionStatus::getStatusName($orderSum->status) }}</p>
                                                        <h5 class="">{{ number_format($orderSum->total ) }} <span class="tx-14 text-muted font-weight-normal mr-1">عدد</span></h5>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>




                            <div class="card-body">
                                <div class="row row-sm">
                                    @if(count($competitions) > 0)
                                        @foreach($competitions as $competition)
                                            <div class="col-md-4">
                                                <div class="card list-items items-overlay custom-card"
                                                     style="background: url('{{$competition->thumbnail()}}') no-repeat;background-size:cover;">
                                                    <div class="card-header border-bottom-0">
                                                        <a href="{{$competition->url()}}"
                                                           title="{{$competition->title}}"
                                                           class="main-content-label text-white mb-0">{{\Illuminate\Support\Str::limit($competition->title,25)}}</a>
                                                    </div>
                                                    <div class="card-body  text-white z-index2">
                                                        <p class="tx-white-7 tx-13">{{$competition['excerpt']}}</p>
                                                        <p class="tx-white-7 tx-13">{{ \App\Enums\CompetitionStatus::getStatusName($competition->status) }}</p>
                                                        <p class="tx-white-7 tx-13">بازی {{$competition->gameData->name}}</p>
                                                        <a class="tx-white" href="{{route('dashboard.competitions.edit',$competition->id)}}">ویرایش</a>
                                                        <a class="tx-white mr-2" href="{{route('admin.competitions.delete',$competition->id)}}"
                                                           onclick="return confirmDelete(event, this);"
                                                        >حذف</a>
                                                    </div>




                                                    @if ((bool)$competition['is_public'])
                                                        <a href="{{$competition->url()}}" class="z-index-10 status st-success"><span class="tx-12">عمومی</span></a>
                                                    @else
                                                        <a href="{{$competition->url()}}" class="z-index-10 status st-info"><span class="tx-12">خصوصی</span></a>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <p class="text-muted">نتیجه ای یافت نشد !</p>
                                    @endif
                                </div>
                                {{$competitions->links('admin.layouts.pagination')}}
                            </div>
                        </div>
                    </div><!-- COL END -->
                </div>
                <!-- row closed  -->
            </div>
        </div>
    </div>
    <!-- End Main Content-->

    <!-- Custom Web Page Scripts -->

    @if ($statusMessage = Session::get('statusMessage'))
        <script>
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
            Toast.fire({
                icon: '{{Session::get('statusType')}}',
                title: '{{$statusMessage}}'
            })
        </script>
    @endif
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

        function confirmDelete(event, element) {
            event.preventDefault(); // جلوگیری از انجام پیش‌فرض لینک
            const isConfirmed = confirm("آیا از حذف این آیتم مطمئن هستید؟");
            if (isConfirmed) {
                window.location.href = element.href; // انتقال به لینک حذف
            }
        }


    </script>
@endsection

