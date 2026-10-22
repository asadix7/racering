@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title','کاربران')
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">لیست کاربران</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">لیست کاربران</li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                <!--Row-->
                <div class="row row-sm">
                    <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12 grid-margin">
                        <div class="card custom-card">
                            <div class="card-header border-bottom-0 pb-0">
                                <div class="d-flex justify-content-between">
                                    <label class="main-content-label mb-0 pt-1">لیست کاربران</label>
                                </div>
                                <p class="tx-16 tx-black-500 mt-1 mb-2 ">تعداد کاربران : {{$count}} نفر </p>

                                <div class="row align-items-center" style="gap:10px;">

                                    <form method="GET">

                                        <div class="d-flex mt-4 mt-lg-0" style="flex-wrap: wrap" >

                                            <div class="form-group">
                                                <label>نام کاربر </label>
                                                <div class="col-lg">
                                                    <input class="form-control"  name="fname"
                                                           value="{{$requestData->get('fname') ?? "" }}"
                                                           placeholder="نام کاربر " type="text">
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label>نام خانوادگی  </label>
                                                <div class="col-lg">
                                                    <input class="form-control" name="lname"
                                                           value="{{$requestData->get('lname') ?? "" }}"
                                                           placeholder="نام خانوادگی " type="text" >
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label>نام کاربری یا نمایشی </label>
                                                <div class="col-lg">
                                                    <input class="form-control" name="sname"
                                                           value="{{$requestData->get('sname') ?? "" }}"
                                                           placeholder="جستجو" type="text">
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label>شماره موبایل یا ایمیل </label>
                                                <div class="col-lg">
                                                    <input class="form-control" name="phoneEmil"
                                                           value="{{$requestData->get('phoneEmil') ?? "" }}"
                                                           placeholder="شماره موبایل یا ایمیل" type="text">
                                                </div>
                                            </div>
                                            <div class="form-group ">
                                                <label>   تاریخ ثبت نام </label>
                                                <input class="form-control fc-datepicker hasDatepicker2 allow-past-dates"
                                                       value="{{$requestData->get('createFrom')}}" placeholder="ماه / روز / سال"
                                                       name="createFrom" type="text" id="dp1695380339021">
                                            </div>
                                            <div class="form-group ">
                                                <label>استان را انتخاب کنید  </label>
                                                <div class="col-lg">
                                                    <select id="input-province" name="province" onchange="getCities()"   style="width: 100%"  class="form-control">
                                                        <option value="0"  selected>استان را انتخاب کنید</option>
                                                        @foreach($provinces as $province)
                                                            <option value="{{$province->id}}" {{old('province',$requestData->get('province') ) == $province->id ? 'selected':''}}>{{$province->name}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label>شهر را انتخاب کنید  </label>
                                                <div class="col-lg">
                                                    <select id="input-city" name="city"   data-selected="{{ old('city',$requestData->get('city') )}}"   style="width: 100%"  class="form-control">
                                                        <option value="0"  selected>شهر را انتخاب کنید</option>
                                                        @foreach($cities as $city)
                                                            <option value="{{$city->id}}" {{old('city',$requestData->get('city') ) == $city->id ? 'selected':''}}>{{$city->name}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                            </div>
                                            <div class="form-group">
                                                <label> سن  </label>
                                                <div class="col-lg">
                                                    <input class="form-control" name="age"
                                                           value="{{$requestData->get('age') ?? "" }}"
                                                           placeholder="سن" type="text">
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label>نوع کاربر  </label>
                                                <div class="col-lg">
                                                    <select name="userType" style="width: 100%"  class="form-control">
                                                        <option {{ ($requestData->get('competition_id') ?? -1) == -1 ? ' selected' : ''}} value="-1">  همه</option>
                                                        @foreach(App\Enums\UserTypes::cases() as $type)
                                                            <option value="{{$type->value}}"
                                                                    {{$type->value == $requestData->get('userType', -1) ?' selected':''}}>
                                                                {{$type->label()}}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="filter-group">
                                                <label>مسابقات  </label>
                                                <div class="col-lg">
                                                    <select name="competition_id" style="width: 100%"  class="form-control">
                                                        <option {{ ($requestData->get('competition_id') ?? 0) == 0 ? ' selected' : ''}} value="0">  همه</option>
                                                        @foreach($allCompetitions as $allCompetition)
                                                            <option {{ $requestData->get('competition_id')== $allCompetition['id'] ? ' selected' : ''}}
                                                                    value="{{$allCompetition['id']}}">{{$allCompetition['title']}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="filter-group">
                                                <label>وضعیت  </label>
                                                <div class="col-lg">
                                                    <select name="identified" style="width: 100%"  class="form-control">
                                                        <option {{ $filter_by_identity== -1 ? ' selected' : ''}} value="-1">  همه</option>
                                                        <option {{ $filter_by_identity== 1 ? ' selected' : ''}} value="1">  احراز هویت شده</option>
                                                        <option {{ $filter_by_identity== 0 ? ' selected' : ''}} value="0">  احراز هویت نشده</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="filter-group">
                                                <button type="submit" class="btn mt-4 btn-primary my-2 btn-icon-text">
                                                    اعمال
                                                </button>

                                            </div>

                                        </div>

                                    </form>

                                </div>

                                <p class="tx-12 tx-gray-500 mt-1 mb-2">بعد از انتخاب کاربر مورد نظر میتوان آن را مشاهده ، ویرایش و یا حذف نمود</p>
                                @if ($status = Session::get('status'))
                                    <p class="alert alert-success">{{$status}}</p>
                                @endif
                            </div>
                            <div class="card-body">
                                @if($users->count() > 0)
                                    @if(request()->q && request()->in == 'users')
                                    <p class="text-primary">نتایج جستجو برای ”{{request()->q}}“ :</p>
                                    @endif
                                    <div class="table-responsive border userlist-table">
                                        <table class="table card-table table-striped table-vcenter text-nowrap mb-0">
                                            <thead>
                                            <tr>
                                                <th class="wd-lg-20p"><span>کاربر</span></th>
                                                <th class="wd-lg-20p"><span>ایجاد شده</span></th>
                                                <th class="wd-lg-20p"><span>نام کاربری</span></th>
                                                <th class="wd-lg-20p"><span> شماره همراه</span></th>
                                                <th class="wd-lg-20p"><span>امتیاز</span></th>
                                                <th class="wd-lg-20p"><span>وضعیت</span></th>
                                                <th class="wd-lg-20p"><span>سن</span></th>
                                                <th class="wd-lg-20p"><span>استان</span></th>
                                                <th class="wd-lg-20p"><span>شهر</span></th>
                                                <th class="wd-lg-20p">عمل</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($users as $user)
                                                @php
                                                    /** @var \App\Models\User $user */
                                                @endphp
                                                <tr>
                                                <td>
                                                    <a href="{{route('users.profile',$user['username'])}}">
                                                        <img alt="آواتار" class="rounded-circle avatar-md mr-2" src="{{$user->avatar()}}"  onerror="this.src='/assets/img/default.jpg'">
                                                    </a>
                                                    <a class="mr-2" href="{{route('admin.users.edit',$user['id'])}}">{{$user->displayName()}}</a>
                                                </td>
                                                <td>
                                                    {{ PdateFormat($user->created_at,"Y-n-j" )}}
                                                </td>
                                                <td>
                                                    <a href="{{route('users.profile',$user['username'])}}">{{$user['username']}}</a>
                                                </td>
                                                <td>
                                                    {{ $user->phone ?? "" }}
                                                </td>
                                                <td>
                                                    {{ $user->rank ?? "" }}
                                                </td>

                                                <td class="text-center">
                                                        @if($user->type == 0)
                                                            <span class="label text-danger d-flex">
                                                        <span class="dot-label bg-danger mr-1"></span>
                                                        بن شده
                                                    </span>
                                                        @elseif($user->type == 1)
                                                            <span class="label text-success d-flex">
                                                        <span class="dot-label bg-success mr-1"></span>
                                                        مدیریت
                                                    </span>
                                                        @elseif($user->type == 2)
                                                            <span class="label text-info d-flex">
                                                        <span class="dot-label bg-info mr-1"></span>
                                                        کاربر عادی
                                                    </span>
                                                        @elseif($user->type == 3)
                                                            <span class="label text-info d-flex">
                                                        <span class="dot-label bg-info mr-1"></span>
                                                       پشتیبان
                                                    </span>
                                                        @endif
                                                    </td>
                                                <td>
{{--                                                    {{ $user->userAge() }}--}}
                                                </td>

                                                <td>
                                                    {{ $user->province->name ?? "" }}
                                                </td>
                                                <td>
                                                    {{ $user->city->name ?? "" }}
                                                </td>




                                                <td class="d-flex">
                                                    <a href="{{route('users.profile',$user['username'])}}" class="btn btn-sm btn-primary">
                                                        <i class="fe fe-search"></i>
                                                    </a>
                                                    <a href="{{route('admin.users.edit',$user['id'])}}" class="btn btn-sm btn-info mr-1">
                                                        <i class="fe fe-edit-2"></i>
                                                    </a>
                                                    <form action="{{route('admin.users.delete',$user['id'])}}" method="POST">
                                                        @CSRF
                                                        @if (auth()->id() != $user->id)
                                                            <button onclick="return confirm('آیا از حذف کاربر مورد نظر اطمینان دارید ؟')" type="submit" class="btn btn-sm btn-danger mr-1"><i class="fe fe-trash"></i></button>
                                                        @endif
                                                    </form>
                                                </td>
                                            </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    {{$users->links('admin.layouts.pagination')}}
                                @else
                                    <p class="text-muted">نتیجه ای یافت نشد !</p>
                                @endif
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

    <script>

        let provinceElement = $('select[name=province]') ;

        let cityElement = $('select[name=city]');
        $("#input-province").selectize();
        $("#input-city").selectize();


        function getCities(init = false){
            $.ajax({
                url: `{{route('api.cities')}}`,
                type: "GET",
                data: {
                    'province_id': provinceElement.val()
                },
                success: function(response){
                    cityElement.html('<option value="0">استان را انتخاب کنید</option>');
                    if(response.ok) {
                        data= "";
                        response.cities.forEach(function(city){
                            data +=`<option value="${city.id}">${city.name}</option>`;

                        });

                        cityElement.html(data);
                    }

                },
                error: function (xhr){
                    showError(xhr.status);
                }
            });
        }



    </script>


@endsection
