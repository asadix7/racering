@extends('admin.layouts.master')

@section('title','کنسول ها')
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">کنسول ها</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">کنسول ها</li>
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
                                    <label class="main-content-label mb-0 pt-1">کنسول ها</label>
                                </div>
                                <p class="tx-12 tx-gray-500 mt-1 mb-2">هنگام تغییرات مراقب اطلاعات وارد شده باشید</p>
                                @if ($status = Session::get('status'))
                                    <p class="alert alert-success">{{$status}}</p>
                                @endif
                                <div class="row">
                                    <div class="col-lg-4 col-md-12 mb-2">
                                        <form id="editor" method="POST">
                                            <div class="form-group">
                                                <label for="name">نام کنسول</label>
                                                <input name="name" type="text" class="form-control" placeholder="نام کنسول را وارد کنید" required>
                                                <small class="form-text text-muted">نام کنسول صرفا نام نمایشی است</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="faName">نام فارسی</label>
                                                <input id="faName" type="text" class="form-control" name="faName" placeholder="نام فارسی کنسول را وارد کنید" required>
                                                <small class="form-text text-muted">نام فارسی کنسول صرفا نام نمایشی است</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="slug">نامک</label>
                                                <input id="slug" type="text" class="form-control" name="slug" placeholder="نامک کنسول را وارد کنید" required>
                                                <small class="form-text text-muted">نامک کنسول در آدرس قابل مشاهده خواهد بود</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="icon">آیکن</label>
                                                <input id="icon" type="text" class="form-control selector-icon-input" name="icon" placeholder="آیکن کنسول را وارد کنید">
                                                <small class="form-text text-muted">آیکن کنسول را بصورت کد HTML وارد کنید</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="description">توضیحات</label>
                                                <textarea id="description" name="description" class="form-control"></textarea>
                                                <small class="form-text text-muted">در صورتی که توضیحاتی دارید بنویسید</small>
                                            </div>
                                            <div class="ajaxButtons">
                                                <div class="row">
                                                    <div class="col-12">
                                                        <button onclick="createConsole()" class="create-button form-control btn btn-primary">ایجاد کنسول جدید</button>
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
                                                    <span class="col-3 text-primary">نامک</span>
                                                    <span class="col-4 text-primary">توضیحات</span>
                                                    <span class="col-2 text-primary">عملیات</span>
                                                </div>
                                            </li>
                                            @if($consoles->count() > 0)
                                            @foreach($consoles as $console)
                                                    <li class="list-group-item" data-name="{{$console['name']}}" data-faname="{{$console['faName']}}" data-slug="{{$console['slug']}}" data-icon="{{base64_encode($console['icon'])}}" data-description="{{base64_encode($console['description'])}}" data-id="{{$console['id']}}" style="border:1px solid #e8e8f7;">
                                                        <div class="row">
                                                            <span class="col-3" data-toggle="tooltip" title="{{$console['faName']}}" data-placement="right">{{$console['name']}}</span>
                                                            <span class="col-3">{{$console['slug']}}</span>
                                                            <span class="col-4">{{$console['description']}}</span>
                                                            <div class="col-2 d-flex" style="align-items: center;">
                                                                <button onclick="editSection({{$console['id']}})" class="btn btn-sm btn-info">
                                                                    <i class="fe fe-edit-2"></i>
                                                                </button>
                                                                <button onclick="return confirm('آیا از حذف کنسول نظر اطمینان دارید ؟')?removeConsole({{$console['id']}}):''" type="submit" class="btn btn-sm btn-danger mr-1">
                                                                    <i class="fe fe-trash"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </li>
                                                @endforeach
                                            @else
                                                <p class="tx-12 tx-medium text-dark p-2">کنسولی یافت نشد</p>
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
        function removeConsole(id){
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
                        relistConsole();
                    }else {
                        Toast.fire({
                            icon: 'danger',
                            title: 'مشکلی در حذف کنسول پیش آمده',
                        });
                    }
                }
            });
        }
        function editSection(id){
            //move data to edit section
            const element = $(`.list-group-item[data-id=${id}]`);
            let name = element.data("name");
            let faName = element.data("faname");
            let slug = element.data("slug");
            let icon = atob(element.data("icon"));
            let description = atob(element.data("description"));
            $('input[name="name"]').val(name);
            $('input[name="faName"]').val(faName);
            $('input[name="slug"]').val(slug);
            $('input[name="icon"]').val(icon);
            $('textarea[name="description"]').val(description);
            $(".ajaxButtons").html(`<div class="row"><div class="col-md-8"><button data-current-edit="${id}" onclick="editConsole(${id})" class="update-button form-control btn btn-primary">ویرایش کنسول</button></div><div class="col-md-4"><button onclick="cancelEdit()" class="cancel-button form-control btn btn-secondary">لغو</button></div></div>`);
        }
        function cancelEdit(){
            event.preventDefault();
            $('form#editor')[0].reset();
            $('.ajaxButtons').html(`<div class="row"><div class="col-12"><button onclick="createConsole()" class="create-button form-control btn btn-primary">ایجاد کنسول جدید</button></div></div>`);
        }
        function createConsole(){
            let _token = $('meta[name="csrf-token"]').attr('content');
            let name = $('input[name="name"]').val();
            let faName = $('input[name="faName"]').val();
            let slug = $('input[name="slug"]').val();
            let icon = $('input[name="icon"]').val();
            let description = $('textarea[name="description"]').val();
            event.preventDefault();
            $.ajax({
                url:`{{$ajaxUrl}}`,
                type:"POST",
                data:{
                    name:name,
                    faName:faName,
                    slug:slug,
                    icon:icon,
                    description:description,
                    action:"create",
                    _token: _token
                },
                success:function(response){
                    if(response.ok){
                        Toast.fire({
                            icon: 'success',
                            title: 'با موفقیت ایجاد شد',
                        });
                        relistConsole();
                    }else {
                        var errorMessage = response.err[Object.keys(response.err)[0]][0];
                        if (typeof errorMessage === 'undefined'){
                            errorMessage = "مشکلی در ایجاد کنسول رخ داد";
                        }
                        Toast.fire({
                            icon: 'error',
                            title: errorMessage,
                        });
                    }
                }
            });
        }
        function editConsole(id){
            let _token = $('meta[name="csrf-token"]').attr('content');
            let name = $('input[name="name"]').val();
            let faName = $('input[name="faName"]').val();
            let slug = $('input[name="slug"]').val();
            let icon = $('input[name="icon"]').val();
            let description = $('textarea[name="description"]').val();
            event.preventDefault();
            $.ajax({
                url:`{{$ajaxUrl}}`,
                type:"POST",
                data:{
                    id:id,
                    name:name,
                    faName:faName,
                    slug:slug,
                    icon:icon,
                    description:description,
                    action:"update",
                    _token: _token
                },
                success:function(response){
                    if(response.ok){
                        Toast.fire({
                            icon: 'success',
                            title: 'با موفقیت آپدیت شد',
                        });
                        relistConsole();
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
        function relistConsole(){
            let _token = $('meta[name="csrf-token"]').attr('content');
            $('.catlist').addClass('relisting');
            $.ajax({
                url:`{{$ajaxUrl}}`,
                type:"POST",
                data:{
                    action: 'relist',
                    _token: _token
                },
                success:function(response){
                    if(response.ok){
                        let htmlData = '<li class="list-group-item" style="border: 2px solid #e8e8f7;"><div class="row"> <span class="col-3 text-primary">نام</span> <span class="col-3 text-primary">نامک</span> <span class="col-4 text-primary">توضیحات</span> <span class="col-2 text-primary">عملیات ها</span></div></li>';
                        for (let i = 0; i < response.result.length;i++){
                                htmlData += `<li class="list-group-item" data-name="${response.result[i]['name']}" data-faname="${response.result[i]['faName']}" data-slug="${response.result[i]['slug']}" data-icon="${btoa(response.result[i]['icon'])}" data-description="`+btoa(response.result[i]['description'] != null?response.result[i]['description']:'')+`" data-id="${response.result[i]['id']}" style="border:1px solid #e8e8f7;"><div class="row"> <span class="col-3">${response.result[i]['name']}</span> <span class="col-3">${response.result[i]['slug']}</span> <span class="col-4">`+(response.result[i]['description'] != null?response.result[i]['description']:'')+`</span><div class="col-2 d-flex" style="align-items: center;"> <button onclick="editSection(${response.result[i]['id']})" class="btn btn-sm btn-info"> <i class="fe fe-edit-2"></i> </button> <button onclick="return confirm('آیا از حذف کنسول مورد نظر اطمینان دارید ؟')?removeConsole(${response.result[i]['id']}):''" type="submit" class="btn btn-sm btn-danger mr-1"><i class="fe fe-trash"></i></button></div></div></li>`;
                        }
                        $('.catlist').html(htmlData);
                        $('.catlist').removeClass('relisting');
                    }else {
                        location.reload();
                    }
                }
            });
        }
    </script>
@endsection
