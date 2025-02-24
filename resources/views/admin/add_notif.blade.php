@extends('admin.layouts.master')

@section('title','افزودن پست جدید')
@section('head')
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/dropzone/dropzone.min.css')}}">
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/selectize/selectize.bootstrap4.min.css')}}">
@endsection
@section('content')
    <!-- Main Content-->
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">اعلانات</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">لیست اعلانات</a></li>
                            <li class="breadcrumb-item" aria-current="page">افزودن </li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                <!-- Row -->
                <div class="row row-sm">
                    <div class="col-lg-12 col-md-12">
                        <div class="card custom-card">
                            <div class="card-body">
                                <div>
                                    <h6 class="main-content-label mb-1">افزودن اعلان جدید</h6>
                                </div>
                                <form onsubmit="validateForm()" method="POST">
                                    @CSRF
                                    <div class="tab-content wizard clearfix">

                                        <div class="tab-content content clearfix">
                                            <div id="content" class="body tab-pane fade active show">
                                                <div class="form-group">
                                                    <label
                                                        class="main-content-label tx-12 tx-medium text-dark">عنوان</label>
                                                    <input class="form-control" name="title"
                                                           value="{{!empty(old('title'))?old('title'):(isset($post)?$post->title:'')}}"
                                                           type="text">
                                                </div>

                                                <div class="form-group">
                                                    <label
                                                        class="main-content-label tx-12 tx-medium text-dark">محتوا</label>
                                                    <textarea id="editor" class="form-control editor" name="content"
                                                              type="text">{{!empty(old('content'))?old('content'):(isset($post)?$post->content:'')}}</textarea>
                                                </div>
                                            </div>

                                        </div>
                                        <div class="actions clearfix">
                                            <div class="form-group d-flex">
                                                <button type="submit" class="btn btn-primary">ذخیره</button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div id="mention"></div> <!-- User Mentions -->
    <!-- End Main Content-->

    <!-- Custom Web Page Scripts -->

@endsection
