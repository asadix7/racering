@extends('admin.layouts.master')

@section('title','دسته بندی ها')
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">


                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">دسته بندی ها</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">دسته بندی ها</li>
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
                                    <label class="main-content-label mb-0 pt-1">دسته بندی ها</label>
                                </div>
                                <p class="tx-12 tx-gray-500 mt-1 mb-2">هنگام تغییرات مراقب اطلاعات وارد شده باشید</p>
                                @if ($status = Session::get('status'))
                                    <p class="alert alert-success">{{$status}}</p>
                                @endif
                                <div class="row">
                                    <div class="col-lg-4 col-md-12 mb-2">
                                        <form id="editor" method="POST">
                                            <div class="form-group">
                                                <label for="name">نام دسته بندی</label>
                                                <input name="name" type="text" class="form-control" placeholder="نام دسته بندی را وارد کنید">
                                                <small class="form-text text-muted">نام دسته بندی صرفا نام نمایشی دسته بندی است</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="slug">نامک</label>
                                                <input id="slug" type="text" class="form-control" name="slug" placeholder="نامک دسته بندی را وارد کنید" required>
                                                <small class="form-text text-muted">نامک دسته بندی در آدرس دسته بندی قابل مشاهده خواهد بود</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="parent_id">دسته بندی مادر</label>
                                                <select name="parent_id" class="form-control">
                                                    <option value="0">ندارد</option>
                                                    @if(count($results) > 0)
                                                        @foreach($results as $parent)
                                                            @foreach($parent as $category)
                                                                <option value="{{$category->id}}">{{str_repeat("-", $category['depth'])}} {{$category->name}}</option>
                                                            @endforeach
                                                        @endforeach
                                                    @endif
                                                </select>
                                                <small class="form-text text-muted">در صورتی که قصد دارید زیردسته ایجاد شود دسته مادر را انتخاب کنید</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="description">توضیحات</label>
                                                <textarea id="description" name="description" class="form-control"></textarea>
                                                <small class="form-text text-muted">در صورتی که توضیحاتی دارید بنویسید</small>
                                            </div>
                                            <div class="ajaxButtons">
                                                <div class="row">
                                                    <div class="col-12">
                                                        <button onclick="createCategory()" class="create-button form-control btn btn-primary">ساخت دسته جدید</button>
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
                                            @if(count($results) > 0)
                                                @foreach($results as $parent)
                                                    @foreach($parent as $category)
                                                        <li class="list-group-item" data-name="{{$category['name']}}" data-slug="{{$category['slug']}}" data-description="{{$category['description']}}" {{ifNotNull($category['parent_id'],'data-parent='.$category['parent_id'])}} data-id="{{$category['id']}}" style="border:1px solid #e8e8f7;">
                                                            <div class="row">
                                                                <span class="col-3">{{str_repeat("-", $category['depth'])}} {{$category['name']}}</span>
                                                                <span class="col-3">{{$category['slug']}}</span>
                                                                <span class="col-4">{{$category['description']}}</span>
                                                                <div class="col-2 d-flex" style="align-items: center;">
                                                                    <button onclick="editSection({{$category['id']}})" class="btn btn-sm btn-info">
                                                                        <i class="fe fe-edit-2"></i>
                                                                    </button>
                                                                    <button onclick="return confirm('آیا از حذف دسته مورد نظر اطمینان دارید ؟')?removeCategory({{ $category['id'] }}):''" type="submit" class="btn btn-sm btn-danger mr-1">
                                                                        <i class="fe fe-trash"></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </li>
                                                    @endforeach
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
            $('.ajaxButtons').html(`<div class="row"><div class="col-12"><button onclick="createCategory()" class="create-button form-control btn btn-primary">ساخت دسته جدید</button></div></div>`);
        }
        function createCategory(){
            let _token = $('meta[name="csrf-token"]').attr('content');
            let name = $('input[name="name"]').val();
            let slug = $('input[name="slug"]').val();
            let parent_id = $('select[name="parent_id"]').val();
            let description = $('textarea[name="description"]').val();
            event.preventDefault();
            $.ajax({
                url:`{{$ajaxUrl}}`,
                type:"POST",
                data:{
                    name:name,
                    slug:slug,
                    parent_id:parent_id,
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
            let slug = $('input[name="slug"]').val();
            let parent_id = $('select[name="parent_id"]').val();
            let description = $('textarea[name="description"]').val();
            event.preventDefault();
            $.ajax({
                url:`{{$ajaxUrl}}`,
                type:"POST",
                data:{
                    id:id,
                    name:name,
                    slug:slug,
                    parent_id:parent_id,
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
                        let parentData = '<option value="0">ندارد</option>';
                        for (let i = 0; i < response.result.length;i++){
                            for (const item in response.result[i]){
                                htmlData += `<li class="list-group-item" data-name="${response.result[i][item]['name']}" data-slug="${response.result[i][item]['slug']}" data-description="`+(response.result[i][item]['description'] != null?response.result[i][item]['description']:'')+`"` + (response.result[i][item]['parent_id'] != null ? ' data-parent=' + response.result[i][item]['parent_id'] : '') + ` data-id="${response.result[i][item]['id']}" style="border:1px solid #e8e8f7;"><div class="row"> <span class="col-3">` + '-'.repeat(response.result[i][item]['depth']) + ` ${response.result[i][item]['name']}</span> <span class="col-3">${response.result[i][item]['slug']}</span> <span class="col-4">`+(response.result[i][item]['description'] != null?response.result[i][item]['description']:'')+`</span><div class="col-2 d-flex" style="align-items: center;"> <button onclick="editSection(${response.result[i][item]['id']})" class="btn btn-sm btn-info"> <i class="fe fe-edit-2"></i> </button> <button onclick="return confirm('آیا از حذف دسته مورد نظر اطمینان دارید ؟')?removeCategory(${response.result[i][item]['id']}):''" type="submit" class="btn btn-sm btn-danger mr-1"> <i class="fe fe-trash"></i> </button></div></div></li>`;
                                parentData += `<option value="${response.result[i][item]['id']}">` + '-'.repeat(response.result[i][item]['depth']) + ` ${response.result[i][item]['name']}</option>`;
                            }
                        }
                        var selectedOption = $( "select[name=parent_id]" ).val();
                        $('select[name=parent_id]').html(parentData);
                        $(`select[name=parent_id] option[value=${selectedOption}]`).prop('selected', true);
                        disableCategory($('.update-button').data('current-edit'));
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
