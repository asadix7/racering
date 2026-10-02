@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title','درخواست های احراز هویت')
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">احراز هویت</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">درخواست های احراز هویت</li>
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
                                    <label class="main-content-label mb-0 pt-1">درخواست های احراز هویت</label>
                                </div>

                                <form method="GET">
                                    <div class="d-flex mt-4 mt-lg-0">

                                  {{--      <div class="filter-group">
                                            <label>نام کاربر </label>
                                            <select name="user_id" class="form-control">
                                                <option value="0">همه</option>
                                                @foreach($uniqueUserNames as $username)
                                                    <option
                                                            {{ $requestData->get('user_id')== $username['id'] ? ' selected' : ''}}
                                                            value="{{$username['id']}}">{{$username['username']}}</option>
                                                @endforeach
                                            </select>
                                        </div>
--}}


                                        <div class="form-group">
                                            <label>نام خانوادگی  </label>
                                            <div class="col-lg">
                                                <input class="form-control" name="lname"
                                                       value="{{$requestData->get('lname') ?? "" }}"
                                                       placeholder="جستجو" type="text" >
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
                                            <label>شماره موبایل  </label>
                                            <div class="col-lg">
                                                <input class="form-control" name="phone"
                                                       value="{{$requestData->get('phone') ?? "" }}"
                                                       placeholder="شماره موبایل" type="text">
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label>کد ملی  </label>
                                            <div class="col-lg">
                                                <input class="form-control" name="codemeli"
                                                       value="{{$requestData->get('codemeli') ?? "" }}"
                                                       placeholder="کد ملی  " type="text">
                                            </div>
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


                                        <div class="filter-group mr-3">
                                            <button type="submit" class="btn mt-4 btn-primary my-2 btn-icon-text">
                                                اعمال
                                            </button>

                                        </div>


                                    </div>

                                </form>


                                <p class="tx-12 tx-gray-500 mt-1 mb-2">در اینجا کاربرانی که مدارک مربوط به احراز هویت ثبت کرده اند را مشاهده کنید و با مشاهده و بررسی مشخصات ، مدارک و اطلاعات بانکی کاربر را تایید/رد کنید</p>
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
                                                <th class="wd-lg-20p"><span>توضیحات</span></th>
                                                <th class="wd-lg-20p">عمل</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($users as $user)
                                                <tr>
                                                    <td>
                                                        <a href="{{route('users.profile',$user['username'])}}">
                                                            <img alt="آواتار" class="rounded-circle avatar-md mr-2" src="{{$user->avatar()}}">
                                                        </a>
                                                        <a class="mr-2" href="{{route('admin.users.edit',$user['id'])}}">{{$user->displayName()}}</a>
                                                    </td>
                                                    <td>
                                                        @if($user->identified())
                                                            <blockquote class="blockquote">
                                                                <p class="tx-16 mb-1 text-success"><span class="dot-label bg-success"></span> احراز هویت شده</p>
                                                                <footer class="tx-13 blockquote-footer">مدارک بررسی نشده ({{$user->identity_count}}) | کارت های بانکی بررسی نشده ({{$user->cards_count}})</footer>
                                                            </blockquote>
                                                        @else
                                                            <blockquote class="blockquote">
                                                                <p class="tx-16 mb-1 text-warning"><span class="dot-label bg-warning"></span> احراز هویت نشده</p>
                                                                <footer class="tx-13 blockquote-footer">مدارک بررسی نشده ({{$user->identity_count}}) | کارت های بانکی بررسی نشده ({{$user->cards_count}})</footer>
                                                            </blockquote>
                                                        @endif
                                                    </td>
                                                    <td class="d-flex">
                                                        <a title="بررسی و مشاهده" href="{{route('admin.users.edit',$user['id'])}}" class="btn btn-sm btn-info mr-1">
                                                            <i class="fe fe-edit-2"></i>
                                                        </a>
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

    <!-- End Main Content-->
@endsection
