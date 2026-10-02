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
                            <li class="breadcrumb-item" aria-current="page">گروه ها</li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                <!--Row-->
                <div class="row row-sm">
                    <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12 grid-margin">
                        <div class="card custom-card">
                            <div class="card-header border-bottom-0 pb-3">
                                <div class="d-flex justify-content-between">
                                    <label class="main-content-label mb-0 pt-1">عنوان </label>
                                </div>
                                <p class="tx-12 tx-gray-500 mt-1 mb-2">هنگام تغییرات مراقب اطلاعات وارد شده باشید</p>
                                @if ($status = Session::get('status'))
                                    <p class="alert alert-success">{{$status}}</p>
                                @endif
                                <div class="row">
                                    <div class="col-lg-4 col-md-12 mb-2">
                                        <form id="editor" method="POST">
                                            <div class="form-group">
                                                <label for="name">عنوان</label>
                                                <input name="name" type="text" class="form-control" placeholder="عنوان را وارد کنید">
                                            </div>
                                            
                                            <div class="ajaxButtons">
                                                <div class="row">
                                                    <div class="col-12">
                                                        <button onclick="createAction()" class="create-button form-control btn btn-primary">ساخت  </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="col-lg-8 col-md-12">
                                        <ul class="list-group catlist">
                                            <li class="list-group-item" style="border: 2px solid #e8e8f7;">
                                                <div class="row">
                                                    <span class="col-3 text-primary">نام</span>
                                                    <span class="col-2 text-primary">عملیات</span>
                                                </div>
                                            </li>
                                            @if(count($rows) > 0)
                                                @foreach($rows as $row)
                                                        <li class="list-group-item" data-name="{{$row->name}}" data-slug="{{$row->name}}"
                                                             data-id="{{$row->id}}" style="border:1px solid #e8e8f7;">
                                                            <div class="row">
                                                                <span class="col-3"> {{$row->name}}</span>
                                                                <div class="col-8 d-flex" style="align-items: center;">

                                                                    <a href="{{route("admin.groups.permissions",["roleId"=> $row->id ])}}" class="btn btn-sm btn-warning ml-2">
                                                                        دسترسی
                                                                    </a>

                                                                    <a href="{{route("admin.groups.adduser",["roleId"=> $row->id ])}}"
                                                                       class="btn btn-sm btn-info ml-2">
                                                                        ثبت کاربر
                                                                    </a>


                                                                    <button onclick="editSection({{ $row->id }})" class="btn btn-sm btn-info">
                                                                        <i class="fe fe-edit-2"></i>
                                                                    </button>
                                                                    <button onclick="return confirm('آیا از حذف دسته مورد نظر اطمینان دارید ؟')?removeCategory({{ $row->id }}):''" type="submit" class="btn btn-sm btn-danger mr-1">
                                                                        <i class="fe fe-trash"></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </li>
                                                @endforeach
                                            @else
                                                <p class="tx-12 tx-medium text-dark p-2">دسته ای یافت نشد</p>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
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
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 1000,
            timerProgressBar: false,
            background: '#f3f4f8',
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });
        function removeCategory(id){
            let _token = $('meta[name="csrf-token"]').attr('content');
            event.preventDefault();
            $.ajax({
                url:`{{$ajaxUrl}}`,
                type:"POST",
                data:{
                    id:id,
                    action:"delete",
                    _token: _token
                },
                success:function(response){
                    if(response.ok){
                        Toast.fire({
                            icon: 'success',
                            title: 'با موفقیت حذف شد'
                        });
                        relistCategory();
                    }else {
                        Toast.fire({
                            icon: 'danger',
                            title: 'مشکلی در حذف دسته پیش آمده',
                        });
                    }
                }
            });
        }
        function editSection(id){
            //move data to edit section
            let name = $(`.list-group-item[data-id=${id}]`).data("name");
            let slug = $(`.list-group-item[data-id=${id}]`).data("slug");
            let parent_id = $(`.list-group-item[data-id=${id}]`).data("parent");
            let data_id = $(`.list-group-item[data-id=${id}]`).data("id");
            parent_id = parent_id?parent_id:'0';
            let description = $(`.list-group-item[data-id=${id}]`).data("description");
            $('input[name="name"]').val(name);
            $('input[name="slug"]').val(slug);
            $(`select[name="parent_id"] option[value=${parent_id}]`).prop('selected', true);
            $(`select[name="parent_id"] option[disabled]`).prop('disabled', false);
            disableCategory(data_id);
            $('textarea[name="description"]').val(description);
            $(".ajaxButtons").html(`<div class="row"><div class="col-md-8"><button data-current-edit="${id}" onclick="editCategory(${id})" class="update-button form-control btn btn-primary">ویرایش دسته</button></div><div class="col-md-4"><button onclick="cancelEdit()" class="cancel-button form-control btn btn-secondary">لغو</button></div></div>`);
        }function disableCategory(data_id){
            $(`select[name="parent_id"] option[value=${data_id}]`)?.prop('disabled', true);
            let items = $(`.list-group-item[data-parent=${data_id}]`).each(function(index,element){
                $(`select[name="parent_id"] option[value=${$(element).data("id")}]`)?.prop('disabled', true);
                if ($(`.list-group-item[data-parent=${$(element).data("id")}]`)?.length){
                    disableCategory($(element).data("id"));
                }
            });
        }
        function cancelEdit(){
            event.preventDefault();
            $('form#editor')[0].reset();
            $(`select[name="parent_id"] option[disabled]`).each(function (){
                $(this).prop('disabled',false);
            });
            $('.ajaxButtons').html(`<div class="row"><div class="col-12"><button onclick="createAction()" class="create-button form-control btn btn-primary">ساخت دسته جدید</button></div></div>`);
        }

        function createAction(){
            let _token = $('meta[name="csrf-token"]').attr('content');
            let name = $('input[name="name"]').val();
            event.preventDefault();
            $.ajax({
                url:`{{$ajaxUrl}}`,
                type:"POST",
                data:{
                    name:name,
                    action:"create",
                    _token: _token
                },
                success:function(response){
                    if(response.ok){
                        Toast.fire({
                            icon: 'success',
                            title: 'با موفقیت ایجاد شد',
                        });
                        relistCategory();
                    }else {
                        var errorMessage = response.err[Object.keys(response.err)[0]][0];
                        if (typeof errorMessage === 'undefined'){
                            errorMessage = "مشکلی در ایجاد دسته رخ داد";
                        }
                        Toast.fire({
                            icon: 'error',
                            title: errorMessage,
                        });
                    }
                }
            });
        }
        function editCategory(id){
            let _token = $('meta[name="csrf-token"]').attr('content');
            let name = $('input[name="name"]').val();
            event.preventDefault();
            $.ajax({
                url:`{{$ajaxUrl}}`,
                type:"POST",
                data:{
                    id:id,
                    name:name,
                    action:"update",
                    _token: _token
                },
                success:function(response){
                    if(response.ok){
                        Toast.fire({
                            icon: 'success',
                            title: 'با موفقیت آپدیت شد',
                        });
                        relistCategory();
                    }else {
                        var errorMessage = response.err[Object.keys(response.err)[0]][0];
                        if (typeof errorMessage === 'undefined'){
                            errorMessage = "مشکلی در ویرایش رخ داد";
                        }
                        Toast.fire({
                            icon: 'error',
                            title: errorMessage,
                        });
                    }
                }
            });
        }

        function relistCategory(){
            location.reload();
        }

    </script>
@endsection
