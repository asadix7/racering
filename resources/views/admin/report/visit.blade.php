@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title','بررسی ریپورت')
@section('head')
    <link href="{{asset('assets/icomoon/style.css')}}" rel="stylesheet">
@endsection
@section('content')
    <div class="main-content side-content pt-0 mt-3">
        <div class="container-fluid">
            <div class="inner-body t-notification-inner-body">
                <div class="page-header">
                    <div>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item active"><a href="{{route('admin.reports')}}">لیست ریپورت ها</a></li>
                        </ol>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5>بررسی ریپورت </h5>
                                @php
                                    /** @var \App\Models\User $user */
                                    /** @var \App\Models\User $reportedUser */
                                    /** @var \App\Models\UserReport $row */

                                    $user =$row->reporter ;
                                    $reportedUser =$row->reportedUser ;
                                    $visitLink = route('admin.reports.visit',$row->id);

                                @endphp

                                <form action="{{ route('admin.reports.update',$row->id) }}" method="post">

                                    @csrf
                                    @method('patch')
                                    <div class="modal-body">

                                        <div class="form-group">

                                            <label for="">نام ریپورت کننده </label>
                                            <a  target="_blank" href="{{route('users.profile',$user['username'])}}">
                                                <img alt="آواتار" class="rounded-circle avatar-md mr-2" src="{{$user->avatar()}}"  onerror="this.src='/assets/img/default.jpg'">
                                            </a>
                                            <a  target="_blank" class="mr-2" href="{{route('admin.users.edit',$user['id'])}}">
                                                {!! $reportedUser->addProIcon() !!}
                                                {{ $user->displayName() }}
                                            </a>

                                            <label>در تاریخ  : {{ verta($row->start_at)->format('Y-m-d') }}</label>

                                            <label for="">نام ریپورت شده </label>
                                            <a target="_blank" href="{{route('users.profile',$reportedUser['username'])}}">
                                                <img alt="آواتار" class="rounded-circle avatar-md mr-2" src="{{$reportedUser->avatar()}}"  onerror="this.src='/assets/img/default.jpg'">
                                            </a>

                                            <a  target="_blank" class="mr-2" href="{{route('admin.users.edit',$reportedUser['id'])}}">
                                                {!! $reportedUser->addProIcon() !!}
                                                {{ $reportedUser->displayName() }}
                                            </a>
                                        </div>

                                        <div class="form-group">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <label class="form-label">متن</label>
                                                </div>
                                                <div class="col-md-9">
                                                    <textarea class="form-control">{{ $row->message }}</textarea>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <label class="form-label">وضعیت</label>
                                                </div>
                                                <div class="col-md-9">
                                                    <select name="status" class="form-control">
                                                        @foreach($allStatus as  $key => $status)
                                                            <option value="{{ $status->value}}" {{ $status->value == $row->status ?' selected':''}}>{{$status->label()}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="submit" class="btn btn-primary">ویرایش</button>
                                    </div>

                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>




@error('error')
    <script>
        toastr.options =
            {
                "closeButton" : true,
                "progressBar" : true,
                "positionClass": "toast-bottom-left"
            }
        toastr.error("{{ $message }}");
    </script>
@enderror




@endsection

