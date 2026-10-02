@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title','تیکت ها ')
@section('head')
    <link href="{{asset('assets/icomoon/style.css')}}" rel="stylesheet">
@endsection
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">لیست تیکت ها</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">لیست تیکت ها</li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->
                <!--Row-->
                <div class="row row-sm">
                    <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12 grid-margin">
                        <div class="card custom-card">
                            <div class="card-header border-bottom-0 pb-0">


                                <div class="row align-items-center" style="gap:10px;">

                                    <form method="GET">

                                        <div class="d-flex mt-4 mt-lg-0" style="flex-wrap: wrap" >


                                            <div class="form-group">
                                                <label>دسته </label>
                                                <div class="col-lg">
                                                    <select name="category_id" style="width: 100%"  class="form-control">
                                                        <option {{ ($requestData->get('category_id') ?? 0) == 0 ? ' selected' : ''}} value="0">  همه</option>
                                                        @foreach($categories as $category)
                                                            <option value="{{$category->id}}"
                                                                    {{$category->id == $requestData->get('category_id') ?' selected':''}} >{{$category->name}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="form-group">
                                                <label>نام کاربر- نام نمایشی  </label>
                                                <div class="col-lg">
                                                    <input class="form-control"  name="name"
                                                           value="{{$requestData->get('name') ?? "" }}"
                                                           placeholder="جستجو" type="text">
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label>عنوان  </label>
                                                <div class="col-lg">
                                                    <input class="form-control" name="subject"
                                                           value="{{$requestData->get('subject') ?? "" }}"
                                                           placeholder="عنوان" type="text" >
                                                </div>
                                            </div>

                                            <div class="form-group ">
                                                <label>   تاریخ ایجاد شده	  </label>
                                                <input class="form-control fc-datepicker hasDatepicker2"
                                                       value="{{$requestData->get('createFrom')}}" placeholder="ماه / روز / سال"
                                                       name="createFrom" type="text" id="dp1695380339021">
                                            </div>


                                            <div class="filter-group">

                                                <label>وضعیت  </label>
                                                <div class="col-lg">
                                                    <select name="status" style="width: 100%"  class="form-control">
                                                        <option  value="-1">  همه</option>
                                                        @foreach($allTicketStatus as  $key => $ticketStatus)
                                                            <option value="{{ $ticketStatus->value}}" {{ $ticketStatus->value == $requestData->get('status') ?' selected':''}}>{{$ticketStatus->label()}}</option>
                                                        @endforeach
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


                            </div>

                            <div class="card-body">
                                @if($rows->count() > 0)

                                    @if(request()->q && request()->in == 'users')
                                        <p class="text-primary">نتایج جستجو برای ”{{request()->q}}“ :</p>
                                    @endif
                                    <div class="table-responsive border userlist-table">
                                        <table class="table card-table table-striped table-vcenter text-nowrap mb-0">
                                            <thead>
                                            <tr>
                                                <th class="wd-lg-20p"><span>کاربر</span></th>
                                                <th class="wd-lg-20p"><span>عنوان</span></th>
                                                <th class="wd-lg-20p"><span>دسته</span></th>
                                                <th class="wd-lg-20p"><span>وضعیت</span></th>
                                                <th class="wd-lg-20p"><span>ایجاد شده</span></th>
                                                <th class="wd-lg-20p"><span>آخرین تغییر</span></th>

                                                <th class="wd-lg-20p">عمل</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($rows as $row)
                                                @php
                                                    /** @var \App\Models\User $user */
                                                    /** @var \App\Models\Ticket $row */
                                                    $user =$row->user ;

                                                    $visitLink = route('admin.tickets.visit',$row->id);
                                                @endphp
                                                <tr>
                                                    <td>
                                                        <a href="{{route('users.profile',$user['username'])}}">
                                                            <img alt="آواتار" class="rounded-circle avatar-md mr-2" src="{{$user->avatar()}}" onerror="this.src='/assets/img/default.jpg'">
                                                        </a>
                                                        <a class="mr-2" href="{{route('admin.users.edit',$user['id'])}}">
                                                            {{$user->displayName(true)}}
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <a href="{{$visitLink}}">{{ $row->subject  }}</a>
                                                    </td>

                                                    <td>
                                                        {{ $row->categories->first()?->name }}
                                                    </td>
                                                    <td >
                                                        {{ $row->getStatusName() }}
                                                    </td>
                                                    <td>
                                                        {{ PdateFormat($row->created_at )}}
                                                    </td>
                                                    <td>
                                                        {{ PdateFormat($row->updated_at )}}
                                                    </td>

                                                    <td class="d-flex">

                                                        <a href="{{$visitLink}}" class="btn btn-sm btn-info mr-1">
                                                            <i class="fe fe-edit-2"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                     {{$rows->links('admin.layouts.pagination')}}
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





    </script>


@endsection
