@extends('admin.layouts.master')

@section('title','دسته بندی ها')
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">


                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">گروه ها </h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item active"><a href="{{route('admin.groups.list')}}">گروه ها</a></li>
                            <li class="breadcrumb-item" aria-current="page">{{$roleName}} </li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                @if(session('statusMessage'))
                    <div class="alert alert-{{ session('statusType') == 'success' ? 'success' : 'warning' }}" role="alert">{{ session('statusMessage') }}</div>
                @endif
                @foreach($errors->all() as $err)
                    <div class="alert alert-warning" role="alert">{{ $err }}</div>
                @endforeach

                <!--Row-->
                <div class="row row-sm">
                    <div class="col-xl-12 col-lg-12 col-md-12">
                        <div class="card custom-card">
                            <div class="card-body">
                                <div>
                                    <h6 class="main-content-label mb-1">دسترسی برای </h6>
                                </div>
                                <form action="{{route("admin.groups.permissions.store")}}"
                                      class="parsley-style-1"
                                      method="POST"
                                      name="selectForm2" >
                                    @csrf
                                    <input type="hidden" value="{{$roleID}}" name="roleId">
                                    <div class="form-group mt-4" >
                                        <div class="row row-sm">
                                            <div class="col-md-12 col">
                                                <div class="row row-sm">
                                                    @foreach($permissions as $permission)

                                                        <div class="col-md-3 col">
                                                            <label class="ckbox mg-b-10-f">
                                                                <input type="checkbox" name="permission[]"

                                                                       @if(in_array($permission->id, $rolPermissions) )
                                                                           checked
                                                                       @endif
                                                                       value="{{$permission->id }}">
                                                                    <span>{{$permission?->privilege?->label }}</span>
                                                            </label>
                                                        </div>

                                                    @endforeach
                                                </div>



                                            </div>
                                        </div>
                                    </div>

                                    <div class="mg-t-30">
                                        <button class="btn ripple btn-primary pd-x-20 " type="submit">ثبت </button>
                                        <a href="{{route("admin.groups.list")}}" class="btn ripple btn-info pd-x-20 " type="submit">بازگشت </a>
                                    </div>


                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- row closed  -->


            </div>
        </div>
    </div>
    <!-- End Main Content-->

    <!-- Custom Web Page Scripts -->

@endsection
