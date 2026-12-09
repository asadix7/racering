@extends('admin.layouts.master')

@section('title','پیشخوان')
@section('content')
    <!-- Main Content-->
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">به داشبورد خوش آمدید</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{route('admin.home')}}">خانه</a></li>
                            <li class="breadcrumb-item active" aria-current="page">داشبورد پروژه</li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->
                <!--Row-->
                <div class="row row-sm">
                    <div class="col-sm-12 col-lg-12 col-xl-8" style="font-size: 12px;">
                        <!--Row-->
                        <div class="row row-sm  mt-lg-4">
                            <div class="col-sm-12 col-lg-12 col-xl-12">
                                <div class="card  custom-card card-box">
                                    <div class="card-body p-4">
                                        <div class="row row-sm">
                                            <div class="col-xxl-6 col-12 img-bg ">
                                                <div style="border: 1px solid black;
  padding: 10px;
  border-radius: 10px;" >
                                                <h4 class="d-flex  mb-3">
                                                    <a href="{{route('admin.tickets')}}">
                                                    <span class="font-weight-bold "> تیکت ها</span>
                                                    </a>
                                                </h4>
                                                <p class="tx-white-7 mb-1">
                                                    @if(!$tickets->isEmpty())
                                                        <table class="table table-responsive table-striped">
                                                            <thead>
                                                            <tr>
                                                                <th class="wd-lg-20p"><span>ردیف</span></th>
                                                                <th class="wd-lg-20p"><span>کاربر</span></th>
                                                                <th class="wd-lg-20p"><span>عنوان</span></th>
                                                                <th class="wd-lg-20p"><span>وضعیت</span></th>
                                                                <th class="wd-lg-20p"><span>تاریخ</span></th>

                                                            </tr>
                                                            </thead>
                                                        <tbody>
                                                        @foreach($tickets as $ticket)
                                                            <tr>
                                                                <td>{{$loop->iteration}}</td>
                                                                <td>
                                                                    <a class="mr-2" href="{{route('admin.users.edit',$ticket->user['id'])}}">
                                                                        {{$ticket->user->displayName(true)}}
                                                                    </a>
                                                                </td>
                                                                <td>
                                                                    <a href="{{route('admin.tickets.visit',$ticket->id)}}">{{ $ticket->subject  }}</a>
                                                                </td>

                                                                <td >
                                                                    {{ $ticket->getStatusName() }}
                                                                </td>
                                                                <td>
                                                                    {{ PdateFormat($ticket->updated_at )}}
                                                                </td>

                                                            </tr>
                                                            @endforeach
                                                        </tbody>
                                                        </table>
                                                    @else
                                                        <p class="text-dark">
                                                        تیکت بررسی نشده ای وجود ندارد
                                                        </p>
                                                @endif
                                                </div>
                                                </div>


                                            <div class="col-xxl-6 col-12 img-bg ">
                                                <div style="border: 1px solid black;
  padding: 10px;
  border-radius: 10px;" >
                                                <h4 class="d-flex  mb-3">
                                                    <a href="{{route('admin.withdraw.all')}}">
                                                    <span class="font-weight-bold "> تسویه حساب ها</span>
                                                    </a>
                                                </h4>
                                                <p class="tx-white-7 mb-1">
                                                @if(!$checkouts->isEmpty())
                                                    <table class="table table-responsive table-striped">
                                                        <thead>
                                                        <tr>
                                                            <th class="wd-lg-20p"><span>ردیف</span></th>
                                                            <th class="wd-lg-20p"><span>کاربر</span></th>
                                                            <th class="wd-lg-20p"><span>مبلغ</span></th>

                                                            <th class="wd-lg-20p"><span>تاریخ</span></th>

                                                        </tr>
                                                        </thead>
                                                        <tbody>
                                                        @foreach($checkouts as $checkout)
                                                            <tr>
                                                                <td>{{$loop->iteration}}</td>

                                                                <td>
                                                                    <a class="mr-2" href="{{route('admin.users.edit',$checkout->user['id'])}}">
                                                                        {{$checkout->user->displayName(true)}}
                                                                    </a>
                                                                </td>

                                                                <td >
                                                                    {{ $checkout->amount}} تومان
                                                                </td>
                                                                <td>
                                                                    {{ PdateFormat($checkout->updated_at )}}
                                                                </td>

                                                            </tr>
                                                        @endforeach
                                                        </tbody>
                                                    </table>
                                                @else
                                                    <p class="text-dark">
                                                    درخواست تسویه حساب بررسی نشده ای وجود ندارد
                                                    </p>
                                                @endif
                                            </div>

                                            {{--<img src="{{asset('assets/admin/img/pngs/work3.png')}}" alt="user-img">--}}
                                        </div>
                                    </div>
                                </div>
                                </div>
                            </div>
                        </div>
                        <div class="row row-sm  mt-lg-4">
                            <div class="col-sm-12 col-lg-12 col-xl-12">
                                <div class="card  custom-card card-box">
                                    <div class="card-body p-4">
                                        <div class="row row-sm">
                                            <div class="col-xxl-6 col-12 img-bg ">
                                                <div style="border: 1px solid black;
  padding: 10px;
  border-radius: 10px;">
                                                <h4 class="d-flex  mb-3">
                                                    <a href="{{route('admin.reports')}}">
                                                    <span class="font-weight-bold "> گزارش کاربران</span>
                                                    </a>
                                                </h4>
                                                <p class="tx-white-7 mb-1">
                                                @if(!$userReports->isEmpty())
                                                    <table class="table table-responsive table-striped">
                                                        <thead>
                                                        <tr>
                                                            <th class="wd-lg-20p"><span>ردیف</span></th>
                                                            <th class="wd-lg-20p"><span>کاربر</span></th>
                                                            <th class="wd-lg-20p"><span>کاربر مورد اعتراض</span></th>
                                                            <th class="wd-lg-20p"><span>پیام</span></th>
                                                            <th class="wd-lg-20p"><span>تاریخ</span></th>

                                                        </tr>
                                                        </thead>
                                                        <tbody>
                                                        @foreach($userReports as $report)
                                                            <tr>
                                                                <td>{{$loop->iteration}}</td>
                                                                <td>
                                                                    <a class="mr-2" href="{{route('admin.users.edit',$report->reporter['id'])}}">
                                                                        {{$report->reporter->displayName(true)}}
                                                                    </a>
                                                                </td>
                                                                <td>
                                                                    <a href="{{route('admin.reports.visit',$report->id)}}">{{$report->reportedUser->displayName()}}</a>


                                                                </td>
                                                                <td>
                                                                    {{\Illuminate\Support\Str::limit($report->message)}}
                                                                </td>

                                                                <td>
                                                                    {{ PdateFormat($report->updated_at )}}
                                                                </td>

                                                            </tr>
                                                        @endforeach
                                                        </tbody>
                                                    </table>
                                                @else
                                                    <p class="text-dark">
                                                    گزارش بررسی نشده ای وجود ندارد
                                                    </p>
                                                @endif
                                                </div>
                                            </div>


                                            <div class="col-xxl-6 col-12 img-bg ">
                                                <div style="border: 1px solid black;
  padding: 10px;
  border-radius: 10px;">
                                                <h4 class="d-flex  mb-3">
                                                    <a href="{{route('admin.comments.reports')}}">
                                                    <span class="font-weight-bold "> گزارش پست ها و کامنت ها</span>
                                                    </a>
                                                </h4>
                                                <p class="tx-white-7 mb-1">
                                                @if(!$postReports->isEmpty())
                                                    <table class="table table-responsive table-striped">
                                                        <thead>
                                                        <tr>
                                                            <th class="wd-lg-20p"><span>ردیف</span></th>
                                                            <th class="wd-lg-20p"><span>کاربر</span></th>
                                                            <th class="wd-lg-20p"><span>آیتم مورد اعتراض</span></th>

                                                            <th class="wd-lg-20p"><span>تاریخ</span></th>

                                                        </tr>
                                                        </thead>
                                                        <tbody>
                                                        @foreach($postReports as $report)
                                                            <tr>
                                                                <td>{{$loop->iteration}}</td>

                                                                <td>
                                                                    <a class="mr-2" href="{{route('admin.users.edit',$report->user['id'])}}">
                                                                        {{$report->user->displayName(true)}}
                                                                    </a>
                                                                </td>

                                                                <td >
                                                                    @if($report->reportable instanceof \App\Models\Comment)
                                                                        {{ $report->reportable->title() }}
                                                                    @else
                                                                        {{optional($report->reportable)->title ?? 'آیتم گزارش‌شده حذف شده است'}}
                                                                    @endif

                                                                </td>
                                                                <td>
                                                                    {{ PdateFormat($report->updated_at )}}
                                                                </td>

                                                            </tr>
                                                        @endforeach
                                                        </tbody>
                                                    </table>
                                                @else
                                                    <p class="text-dark">
                                                    گزارش بررسی نشده ای وجود ندارد
                                                    </p>
                                                @endif
                                            </div>

                                            {{--<img src="{{asset('assets/admin/img/pngs/work3.png')}}" alt="user-img">--}}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </div>
                        <!--Row -->

                        <!--Row-->
                        <div class="row row-sm">
                            <div class="col-sm-12 col-md-6 col-lg-6 col-xl-4">
                                <div class="card custom-card">
                                    <div class="card-body">
                                        <div class="card-item">
                                            <div class="card-item-icon card-icon">
                                                <svg class="text-primary" xmlns="http://www.w3.org/2000/svg"
                                                     enable-background="new 0 0 24 24" height="24" viewBox="0 0 24 24"
                                                     width="24">
                                                    <g>
                                                        <rect height="14" opacity=".3" width="14" x="5" y="5"></rect>
                                                        <g>
                                                            <rect fill="none" height="24" width="24"></rect>
                                                            <g>
                                                                <path d="M19,3H5C3.9,3,3,3.9,3,5v14c0,1.1,0.9,2,2,2h14c1.1,0,2-0.9,2-2V5C21,3.9,20.1,3,19,3z M19,19H5V5h14V19z"></path>
                                                                <rect height="5" width="2" x="7" y="12"></rect>
                                                                <rect height="10" width="2" x="15" y="7"></rect>
                                                                <rect height="3" width="2" x="11" y="14"></rect>
                                                                <rect height="2" width="2" x="11" y="10"></rect>
                                                            </g>
                                                        </g>
                                                    </g>
                                                </svg>
                                            </div>
                                            <div class="card-item-title mb-2">
                                                <label class="main-content-label tx-13 font-weight-bold mb-1">درآمد
                                                    کل </label>
                                                <span class="d-block tx-12 mb-0 text-muted">ماه قبل در مقابل این ماه</span>
                                            </div>
                                            <div class="card-item-body">
                                                <div class="card-item-stat">
                                                    <h4 class="font-weight-bold">{{ $results['interest']['income'] }}</h4>
                                                    <small><b class="{{$results['interest']['type']['class']}}">{{$results['interest']['percent']}}
                                                            %</b> {{$results['interest']['type'][0]}}</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-12 col-md-6 col-lg-6 col-xl-4">
                                <div class="card custom-card">
                                    <div class="card-body">
                                        <div class="card-item">
                                            <div class="card-item-icon card-icon">
                                                <svg xmlns="http://www.w3.org/2000/svg" height="24" viewBox="0 0 24 24"
                                                     width="24">
                                                    <path d="M0 0h24v24H0V0z" fill="none"></path>
                                                    <path d="M12 4c-4.41 0-8 3.59-8 8 0 1.82.62 3.49 1.64 4.83 1.43-1.74 4.9-2.33 6.36-2.33s4.93.59 6.36 2.33C19.38 15.49 20 13.82 20 12c0-4.41-3.59-8-8-8zm0 9c-1.94 0-3.5-1.56-3.5-3.5S10.06 6 12 6s3.5 1.56 3.5 3.5S13.94 13 12 13z"
                                                          opacity=".3"></path>
                                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zM7.07 18.28c.43-.9 3.05-1.78 4.93-1.78s4.51.88 4.93 1.78C15.57 19.36 13.86 20 12 20s-3.57-.64-4.93-1.72zm11.29-1.45c-1.43-1.74-4.9-2.33-6.36-2.33s-4.93.59-6.36 2.33C4.62 15.49 4 13.82 4 12c0-4.41 3.59-8 8-8s8 3.59 8 8c0 1.82-.62 3.49-1.64 4.83zM12 6c-1.94 0-3.5 1.56-3.5 3.5S10.06 13 12 13s3.5-1.56 3.5-3.5S13.94 6 12 6zm0 5c-.83 0-1.5-.67-1.5-1.5S11.17 8 12 8s1.5.67 1.5 1.5S12.83 11 12 11z"></path>
                                                </svg>
                                            </div>
                                            <div class="card-item-title mb-2">
                                                <label class="main-content-label tx-13 font-weight-bold mb-1">کل
                                                    مسابقات</label>
                                                <span class="d-block tx-12 mb-0 text-muted">در این ماه</span>
                                            </div>
                                            <div class="card-item-body">
                                                <div class="card-item-stat">
                                                    <h4 class="font-weight-bold">{{ $currentMonthCompetitions }}</h4>
                                                    <small><b class="{{@$results['competitions']['type']['class']}}">{{@$results['competitions']['percent']}}
                                                            %</b> {{@$results['competitions']['type'][0]}}</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-12 col-md-12 col-lg-12 col-xl-4">
                                <div class="card custom-card">
                                    <div class="card-body">
                                        <div class="card-item">
                                            <div class="card-item-icon card-icon">
                                                <svg class="text-primary" xmlns="http://www.w3.org/2000/svg" height="24"
                                                     viewBox="0 0 24 24" width="24">
                                                    <path d="M0 0h24v24H0V0z" fill="none"></path>
                                                    <path d="M12 4c-4.41 0-8 3.59-8 8s3.59 8 8 8 8-3.59 8-8-3.59-8-8-8zm1.23 13.33V19H10.9v-1.69c-1.5-.31-2.77-1.28-2.86-2.97h1.71c.09.92.72 1.64 2.32 1.64 1.71 0 2.1-.86 2.1-1.39 0-.73-.39-1.41-2.34-1.87-2.17-.53-3.66-1.42-3.66-3.21 0-1.51 1.22-2.48 2.72-2.81V5h2.34v1.71c1.63.39 2.44 1.63 2.49 2.97h-1.71c-.04-.97-.56-1.64-1.94-1.64-1.31 0-2.1.59-2.1 1.43 0 .73.57 1.22 2.34 1.67 1.77.46 3.66 1.22 3.66 3.42-.01 1.6-1.21 2.48-2.74 2.77z"
                                                          opacity=".3"></path>
                                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.31-8.86c-1.77-.45-2.34-.94-2.34-1.67 0-.84.79-1.43 2.1-1.43 1.38 0 1.9.66 1.94 1.64h1.71c-.05-1.34-.87-2.57-2.49-2.97V5H10.9v1.69c-1.51.32-2.72 1.3-2.72 2.81 0 1.79 1.49 2.69 3.66 3.21 1.95.46 2.34 1.15 2.34 1.87 0 .53-.39 1.39-2.1 1.39-1.6 0-2.23-.72-2.32-1.64H8.04c.1 1.7 1.36 2.66 2.86 2.97V19h2.34v-1.67c1.52-.29 2.72-1.16 2.73-2.77-.01-2.2-1.9-2.96-3.66-3.42z"></path>
                                                </svg>
                                            </div>
                                            <div class="card-item-title  mb-2">
                                                <label class="main-content-label tx-13 font-weight-bold mb-1">کل ایونت
                                                    ها</label>
                                                <span class="d-block tx-12 mb-0 text-muted">در این ماه</span>
                                            </div>
                                            <div class="card-item-body">
                                                <div class="card-item-stat">
                                                    <h4 class="font-weight-bold">{{ $currentMonthEvents }}</h4>
                                                    <small><b class="{{@$results['events']['type']['class']}}">{{ @$results['events']['percent']}}
                                                            %</b> {{@$results['events']['type'][0]}}</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!--End row-->

                        <!--row-->
                        <div class="row row-sm">
                            <div class="col-sm-12 col-lg-12 col-xl-12">
                                <div class="card custom-card overflow-hidden">
                                    <div class="card-header border-bottom-0">
                                        <div>
                                            <label class="main-content-label mb-2">نمودار شرکت کننده ها</label> <span
                                                    class="d-block tx-12 mb-0 text-muted">نسبت شرکت کننده ها به ظرفیت کل مسابقات برگذار شده</span>
                                        </div>
                                    </div>
                                    <div class="card-body pl-0">
                                        <div class="">
                                            <div class="container">
                                                <div style="position: absolute; inset: 0px; overflow: hidden; pointer-events: none; visibility: hidden; z-index: -1;"
                                                     class="chartjs-size-monitor">
                                                    <div class="chartjs-size-monitor-expand"
                                                         style="position:absolute;left:0;top:0;right:0;bottom:0;overflow:hidden;pointer-events:none;visibility:hidden;z-index:-1;">
                                                        <div style="position:absolute;width:1000000px;height:1000000px;left:0;top:0"></div>
                                                    </div>
                                                    <div class="chartjs-size-monitor-shrink"
                                                         style="position:absolute;left:0;top:0;right:0;bottom:0;overflow:hidden;pointer-events:none;visibility:hidden;z-index:-1;">
                                                        <div style="position:absolute;width:200%;height:200%;left:0; top:0"></div>
                                                    </div>
                                                </div>
                                                <canvas id="chartLine"
                                                        class="chart-dropshadow2 ht-250 chartjs-render-monitor"
                                                        style="display: block; width: 697px; height: 275px;" width="697"
                                                        height="275"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div><!-- col end -->
                            <!-- col end -->
                            <!-- col end -->
                            <div class="col-lg-12">
                                <div class="card custom-card mg-b-20">
                                    <div class="card-body">
                                        <div class="card-header border-bottom-0 pt-0 pl-0 pr-0 d-flex">
                                            <div>
                                                <label class="main-content-label mb-2">مسابقات اخیر</label> <span
                                                        class="d-block tx-12 mb-3 text-muted">مسابقاتی که به تازگی قرار گرفته اند</span>
                                            </div>
                                        </div>
                                        <div class="table table-responsive-responsive tasks">
                                            <table class="table table-responsive card-table table-vcenter text-nowrap mb-0  border">
                                                <thead>
                                                <tr>
                                                    <th class="wd-lg-10p">مسابقه</th>
                                                    <th class="wd-lg-20p">کاربران شرکت کننده</th>
                                                    <th class="wd-lg-20p text-center">برگذار کننده</th>
                                                    <th class="wd-lg-20p">بازی</th>
                                                    <th class="wd-lg-20p">وضعیت</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @if(!empty($lastCompetitions))
                                                    @foreach($lastCompetitions as $index => $competition)
                                                        <tr>
                                                            <td class="font-weight-semibold d-flex">
                                                                <label data-placement="top" data-toggle="tooltip"
                                                                       title="{{$competition->status()['name']}}"
                                                                       class="ckbox fix-opacity my-auto ml-4 mt-1">
                                                                    <input {{in_array($competition->status,[2,3,4])?'checked=""':''}} type="checkbox"
                                                                           disabled>
                                                                    <span></span>
                                                                </label>
                                                                <a href="{{route('competitions.single',$competition->slug)}}"
                                                                   class="mt-1">{{$competition->title}}</a>
                                                            </td>
                                                            <td class="text-nowrap">
                                                                <div class="demo-avatar-group my-auto float-right">
                                                                    @php($participants = $competition->participants()->get())
                                                                    {{--                                                        @if(!empty($participants))--}}
                                                                    {{--                                                            @foreach($participants as $participant)--}}
                                                                    {{--                                                                @php($participant = $participant->related())--}}
                                                                    {{--                                                                <div class="main-img-user avatar-sm">--}}
                                                                    {{--                                                                    @if($participant instanceof \App\Models\User)--}}
                                                                    {{--                                                                        <a href="{{$participant->url()}}"><img data-placement="top" data-toggle="tooltip" title="{{$participant->displayName()}}" class="rounded-circle" src="{{$participant->avatar()}}"></a>--}}
                                                                    {{--                                                                    @else--}}
                                                                    {{--                                                                        <img data-placement="top" data-toggle="tooltip" title="{{$participant->displayName()}}" class="rounded-circle" src="{{$participant->avatar()}}">--}}
                                                                    {{--                                                                    @endif--}}
                                                                    {{--                                                                </div>--}}
                                                                    {{--                                                            @endforeach--}}
                                                                    {{--                                                        @endif--}}
                                                                </div>
                                                            </td>
                                                            <td class="text-center">
                                                                <div class="demo-avatar-group my-auto">
                                                                    <div class="main-img-user avatar-sm"
                                                                         style="display: block;margin: 0 auto;">
                                                                        <a href="{{route('users.profile',$competition->creator()->username)}}"><img
                                                                                    data-placement="top"
                                                                                    data-toggle="tooltip"
                                                                                    title="{{$competition->creator()->displayName(false)}}"
                                                                                    class="rounded-circle"
                                                                                    src="{{$competition->creator()->avatar()}}"></a>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="text-primary">
                                                                @php($game = $competition->game())
                                                                <a href="{{route('games.single',$game->slug ?? '')}}">{{\Illuminate\Support\Str::limit($game->name ?? '',20)}}</a>
                                                            </td>
                                                            <td>
                                                                @php($status = $competition->status())
                                                                @if($status['status_id'] == 0)
                                                                    <span class="badge badge-pill badge-warning-light">{{$status['name']}}</span>
                                                                @elseif($status['status_id'] == 1)
                                                                    <span class="badge badge-pill badge-light">{{$status['name']}}</span>
                                                                @elseif($status['status_id'] == 2)
                                                                    <span class="badge badge-pill badge-info">{{$status['name']}}</span>
                                                                @elseif($status['status_id'] == 3)
                                                                    <span class="badge badge-pill badge-success">{{$status['name']}}</span>
                                                                @elseif($status['status_id'] == 4)
                                                                    <span class="badge badge-pill badge-dark">{{$status['name']}}</span>
                                                                @else
                                                                    <span class="badge badge-pill badge-light">{{$status['name']}}</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                @else
                                                    <tr>
                                                        <p class="text-muted">مسابقه ای یافت نشد !</p>
                                                    </tr>
                                                @endif
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div><!-- col end -->
                        </div><!-- Row end -->
                    </div><!-- col end -->

                    <div class="col-sm-12 col-lg-12 col-xl-4 mt-xl-4">
                        <div class="card custom-card card-dashboard-calendar pb-0">
                            <label class="main-content-label mb-2 pt-1">آخرین کاربران</label>
                            <span class="d-block tx-12 mb-2 text-muted">کاربرانی که به تازگی ثبت نام کرده اند</span>
                            <table class=" table-hover m-b-0 transcations mt-2">
                                <tbody>
                                @foreach($lastUsers as $user)
                                    <tr>
                                        <td class="wd-5p">
                                            <div class="main-img-user avatar-md">
                                                <img alt="{{$user->displayName(false)}}" class="rounded-circle ml-3"
                                                     src="{{$user->avatar()}}"  onerror="this.src='/assets/img/default.jpg'">
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-middle mr-3">
                                                <div class="d-inline-block">
                                                    <a href="{{route('users.profile',$user->username)}}"
                                                       class="mb-1">{{$user->displayName()}}</a>
                                                    <p class="mb-0 tx-13 text-muted">{{$user->type()['name']}}
                                                        @if($user->identified())
                                                            (احراز هویت شده)
                                                        @endif
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-left">
                                            <div class="d-inline-block">
                                                <p class="mb-0 tx-11 text-muted">{{verta($user->created_at)->format('%d %B ، %Y')}}</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="card custom-card">
                            <div class="card-body">
                                <div class="row row-sm">
                                    <div class="col-7">
                                        <div class="card-item-title">
                                            <label class="main-content-label tx-13 font-weight-bold mb-2">مسابقات در
                                                انتظار شروع</label>
                                            <span class="d-block tx-12 mb-0 text-muted">در 24 ساعت اخیر</span>
                                        </div>
                                        <p class="mb-0 tx-24 mt-2"><b
                                                    class="text-primary">{{\App\Models\Competition\Competition::whereBetween('created_at',[date(time() - 86400),date(time())])->where('status',1)->count()}}</b>
                                        </p>
                                        <a class="text-muted">{{verta()->format('%d %B ، %Y')}}</a>
                                    </div>
                                    <div class="col-5">
                                        <img src="{{asset('assets/admin/img/pngs/work.png')}}" alt="تصویر"
                                             class="best-emp">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row row-sm  mt-lg-4" style="font-size: 12px;">
                            <div class="col-sm-12 col-lg-12 col-xl-12">
                                <div class="card  custom-card card-box">
                                    <div class="card-body p-4">
                                        <div class="row">
                                            <div class="col-12 img-bg " style="border: 1px solid black;
  padding: 10px;
  border-radius: 10px;" >
                                                <h4 class="d-flex  mb-3">
                                                    <a href="{{route('admin.identify.all')}}">
                                                    <span class="font-weight-bold "> احراز هویت ها</span>
                                                    </a>
                                                </h4>
                                                <p class="tx-white-7 mb-1">
                                                @if(!$identifyRequests->isEmpty())
                                                    <table class="table table-responsive table-striped">
                                                        <thead>
                                                        <tr>
                                                            <th class="wd-lg-20p"><span>ردیف</span></th>
                                                            <th class="wd-lg-20p"><span>کاربر</span></th>
                                                            <th class="wd-lg-20p"><span>وضعیت</span></th>

                                                            <th class="wd-lg-20p"><span>تاریخ</span></th>

                                                        </tr>
                                                        </thead>
                                                        <tbody>
                                                        @foreach($identifyRequests as $request)
                                                            <tr>
                                                                <td>{{$loop->iteration}}</td>

                                                                <td>
                                                                    <a class="mr-2" href="{{route('admin.users.edit',$request['id'])}}">
                                                                        {{$request->displayName(true)}}
                                                                    </a>
                                                                </td>

                                                                <td >
                                                                    بررسی نشده
                                                                <td>
                                                                    {{ PdateFormat($request->identity->concat($request->cards)->max('updated_at')) }}
                                                                </td>

                                                            </tr>
                                                        @endforeach
                                                        </tbody>
                                                    </table>
                                                @else
                                                    <p class="text-dark">
                                                    درخواست احراز هویت بررسی نشده ای وجود ندارد
                                                    </p>
                                                @endif
                                            </div>
                                            {{--<img src="{{asset('assets/admin/img/pngs/work3.png')}}" alt="user-img">--}}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>


                        {{--<div class="card custom-card">
                            <div class="card-header border-bottom-0 pb-0 d-flex pl-3 ml-1">
                                <div>
                                    <label class="main-content-label mb-2 pt-2">آخرین ایونت ها</label>
                                    <span class="d-block tx-12 mb-2 text-muted">در حال برگذاری</span>
                                </div>
                            </div>
                            <div class="card-body pt-2 mt-0">
                                @if(isset($lastEvents))
                                @foreach($lastEvents as $event)
                                    <div class="list-card latest-events" style="background: url('{{getImage($event->eventPicture,0,'thumb')}}') no-repeat;background-size: cover;">
                                        <div class="d-flex">
                                            <div class="demo-avatar-group my-auto float-right">
                                                @php($competitions = $event->competitions()->get())
                                                @if(!empty($competitions))
                                                    @foreach($competitions as $competition)
                                                        <div class="main-img-user avatar-xs">
                                                            <a href="{{route('competitions.single',$competition->slug)}}"><img data-placement="top" data-toggle="tooltip" title="{{$competition->title}}" class="rounded-circle" src="{{$competition->thumbnail()->url('thumb')}}"></a>
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </div>

                                            <div class="demo-avatar-group my-auto mr-auto ml-2">
                                                <div class="main-img-user avatar-xs">
                                                    <a href="{{route('users.profile',$event->creator()->first()->username)}}"><img class="rounded-circle" data-placement="top" data-toggle="tooltip" title="سازنده ایونت" src="{{$event->creator()->first()->avatar()}}"></a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-item mt-4">
                                            <div class="card-item-icon bg-transparent card-icon">
                                                <span class="peity-donut" data-peity="{ &quot;fill&quot;: [&quot;#6259ca&quot;, &quot;rgba(204, 204, 204,0.3)&quot;], &quot;innerRadius&quot;: 15, &quot;radius&quot;: 20}">{{$event->progress()}}</span>
                                            </div>
                                            <div class="card-item-body">
                                                <div style="position: relative;z-index: 1;" class="card-item-stat">
                                                    <small class="tx-10 text-white font-weight-semibold">{{verta($event->created_at)->format('%d %B ، %Y')}}</small>
                                                    <a class="text-white" href="{{route('events.single',$event->slug)}}" style="display:block;margin-top:5px;">{{$event->title}}</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                                @else
                                    <tr>
                                        <p class="text-muted">ایونتی یافت نشد !</p>
                                    </tr>
                                @endif
                            </div>
                        </div>--}}

                    </div><!-- col end -->
                </div><!-- Row end -->
            </div>
        </div>
    </div>
    <!-- End Main Content-->

    <!-- Custom Web Page Scripts -->

    <!-- Internal Chart.Bundle js-->
    <script src="{{asset('assets/admin/plugins/chart.js/Chart.bundle.min.js')}}"></script>

    <!-- Peity js-->
    <script src="{{asset('assets/admin/plugins/peity/jquery.peity.min.js')}}"></script>

    <!-- Internal Dashboard js-->
    <script language="javascript">
        $(document).ready(function () {
            $(".select2-no-search").change(function () {
                var url = "/dashboard/" + $(".select2-no-search").val();
                $('#searchForm').attr('action', url);
            });
            $(".search-btn").click(function (event) {
                if ($('#searchForm').attr('action') == "") {
                    event.preventDefault();
                    alert("ابتدا دسته بندی را انتخاب کنید");
                }
            });
        });
        var chartData = {
            labels: [
                @foreach($results['chart']['dataset'] as $index=>$data)
                    "{{$data->month}}" {{$index !== array_key_last($results['chart']['dataset'])?',':''}}
                        @endforeach
            ],
            datasets: [{
                label: "شرکت کننده ها",
                data: [
                    @foreach($results['chart']['dataset'] as $index=>$data)
                            {{$data->value}} {{$index !== array_key_last($results['chart']['dataset'])?',':''}}
                            @endforeach
                ],
                borderWidth: 3,
                backgroundColor: "transparent",
                borderColor: "#6259ca",
                pointBackgroundColor: "#ffffff",
                pointRadius: 0,
                type: "line"
            }, {
                label: "ظرفیت مسابقات",
                data: [
                    @foreach($results['chart']['capacity'] as $index=>$data)
                            {{$data->value}} {{$index !== array_key_last($results['chart']['capacity'])?',':''}}
                            @endforeach
                ],
                borderWidth: 3,
                backgroundColor: "transparent",
                borderColor: "rgb(183, 179, 220,0.5)",
                pointBackgroundColor: "#ffffff",
                pointRadius: 0,
                type: "line",
                borderDash: [7, 3]
            }]
        };
        !function (e) {
            var t = {};

            function r(o) {
                if (t[o]) return t[o].exports;
                var a = t[o] = {i: o, l: !1, exports: {}};
                return e[o].call(a.exports, a, a.exports, r), a.l = !0, a.exports
            }

            r.m = e, r.c = t, r.d = function (e, t, o) {
                r.o(e, t) || Object.defineProperty(e, t, {enumerable: !0, get: o})
            }, r.r = function (e) {
                "undefined" != typeof Symbol && Symbol.toStringTag && Object.defineProperty(e, Symbol.toStringTag, {value: "Module"}), Object.defineProperty(e, "__esModule", {value: !0})
            }, r.t = function (e, t) {
                if (1 & t && (e = r(e)), 8 & t) return e;
                if (4 & t && "object" == typeof e && e && e.__esModule) return e;
                var o = Object.create(null);
                if (r.r(o), Object.defineProperty(o, "default", {
                    enumerable: !0,
                    value: e
                }), 2 & t && "string" != typeof e) for (var a in e) r.d(o, a, function (t) {
                    return e[t]
                }.bind(null, a));
                return o
            }, r.n = function (e) {
                var t = e && e.__esModule ? function () {
                    return e.default
                } : function () {
                    return e
                };
                return r.d(t, "a", t), t
            }, r.o = function (e, t) {
                return Object.prototype.hasOwnProperty.call(e, t)
            }, r.p = "/", r(r.s = 75)
        }({
            75: function (e, t, r) {
                e.exports = r(76)
            }, 76: function (e, t) {
                function r(e, t, r) {
                    return t in e ? Object.defineProperty(e, t, {
                        value: r,
                        enumerable: !0,
                        configurable: !0,
                        writable: !0
                    }) : e[t] = r, e
                }

                $((function () {
                    var e, t, o, a = document.getElementById("chartLine").getContext("2d");
                    new Chart(a, {
                        data: chartData,
                        options: (t = {
                            responsive: !0,
                            maintainAspectRatio: !1,
                            tooltips: {enabled: !0}
                        }, r(t, "tooltips", {mode: "index", intersect: !1}), r(t, "hover", {
                            mode: "nearest",
                            intersect: !0
                        }), r(t, "scales", {
                            xAxes: [{
                                ticks: {fontColor: "#c8ccdb"},
                                barPercentage: .7,
                                display: !0,
                                gridLines: {
                                    color: "rgba(119, 119, 142, 0.2)",
                                    zeroLineColor: "rgba(119, 119, 142, 0.2)"
                                }
                            }],
                            yAxes: [(e = {
                                ticks: {fontColor: "#77778e"},
                                display: !0,
                                gridLines: {
                                    color: "rgba(119, 119, 142, 0.2)",
                                    zeroLineColor: "rgba(119, 119, 142, 0.2)"
                                }
                            }, r(e, "ticks", {
                                min: 0,
                                max: (Math.max.apply(Math, chartData.datasets[1].data) + 50),
                                stepSize: 150
                            }), r(e, "scaleLabel", {
                                display: !0,
                                labelString: "Thousands",
                                fontColor: "transparent"
                            }), e)]
                        }), r(t, "legend", {
                            display: !0,
                            width: 30,
                            height: 30,
                            borderRadius: 50,
                            labels: {fontColor: "#77778e"}
                        }), t)
                    });
                    $(".peity-donut").peity("donut");
                    r(o = {
                        chart: {
                            id: "spark1",
                            group: "sparks",
                            type: "line",
                            height: 38,
                            sparkline: {enabled: !0},
                            dropShadow: {enabled: !0, top: 1, left: 1, blur: 1, opacity: .1}
                        },
                        series: [{data: [25, 66, 41, 59, 25, 44, 12, 36, 9, 21]}],
                        stroke: {curve: "smooth"},
                        markers: {size: 0},
                        grid: {padding: {top: 10, bottom: 10, left: 50}},
                        colors: ["#0a9ae1"]
                    }, "stroke", {width: 2}), r(o, "tooltip", {
                        x: {show: !1, width: 1}, y: {
                            title: {
                                formatter: function (e) {
                                    return ""
                                }
                            }
                        }
                    })
                })), Chart.elements.Rectangle.prototype.draw = function () {
                    var e, t, r, o, a, n = this._chart.ctx, i = this._view, l = i.borderWidth;
                    i.horizontal ? (e = i.base, t = i.x, r = i.y - i.height / 1, o = i.y + i.height / 1, t > e ? 1 : -1, 1, a = i.borderSkipped || "left") : (e = i.x - i.width / 1, t = i.x + i.width / 1, r = i.y, 1, (o = i.base) > r ? 1 : -1, a = i.borderSkipped || "bottom"), n.beginPath(), n.fillStyle = i.backgroundColor, n.strokeStyle = i.borderColor, n.lineWidth = l;
                    var d = [[e, o], [e, r], [t, r], [t, o]], s = ["bottom", "left", "top", "right"].indexOf(a, 0);

                    function c(e) {
                        return d[(s + e) % 2]
                    }

                    -1 === s && (s = 0);
                    var u = c(0);
                    n.moveTo(u[0], u[1]);
                    for (var p = 1; p < 2; p++) {
                        var b;
                        u = c(p), nextCornerId = p + 1, 2 == nextCornerId && (nextCornerId = 0), nextCorner = c(nextCornerId), width = d[2][0] - d[1][0], height = d[0][1] - d[1][1], x = d[1][0], y = d[1][1], (b = 4) > height / 2 && (b = height / 2), b > width / 2 && (b = width / 2), n.moveTo(x + b, y), n.lineTo(x + width - b, y), n.quadraticCurveTo(x + width, y, x + width, y + b), n.lineTo(x + width, y + height - b), n.quadraticCurveTo(x + width, y + height, x + width - b, y + height), n.lineTo(x + b, y + height), n.quadraticCurveTo(x, y + height, x, y + height - b), n.lineTo(x, y + b), n.quadraticCurveTo(x, y, x + b, y)
                    }
                    n.fill(), l && n.stroke()
                };
            }
        });
    </script>

    @error('error')
    <script>
        toastr.options =
            {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-left"
            }
        toastr.error("{{ $message }}");
    </script>
    @enderror

@endsection
