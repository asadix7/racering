@extends('admin.layouts.master')

@section('title','فهرست ها')
@section('content')
    <!-- Main Content-->
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">

                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">فهرست ها</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item active">تنظیمات</li>
                            <li class="breadcrumb-item" aria-current="page">فهرست ها</li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                <!-- Row -->
                <div class="row row-sm">
                    <div class="col-lg-12 col-md-12">
                        <div class="card custom-card">
                            <div class="card-header border-bottom-0 pb-3">
                                <div class="d-flex justify-content-between">
                                    <label class="main-content-label mb-0 pt-1">فهرست ها</label>
                                </div>
                                <p class="tx-12 tx-gray-500 mt-1 mb-2">هنگام تغییرات مراقب اطلاعات وارد شده باشید</p>
                                @if ($status = Session::get('status'))
                                    <p class="alert alert-success">{{$status}}</p>
                                @endif
                                <div class="row">
                                    <div class="col-lg-4 col-md-12 mb-2">
                                        <form id="editor">
                                            <div class="form-group">
                                                <label for="name">نام</label>
                                                <input name="name" type="text" class="form-control" placeholder="نام را وارد کنید">
                                                <small class="form-text text-muted">نام فهرست یا لینک مورد نظر را وارد کنید</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="parent_id">فهرست مادر</label>
                                                <select onchange="changeParent()" name="parent_id" class="form-control">
                                                    <option value="0">ندارد</option>
                                                    @if(count($results) > 0)
                                                        @foreach($results as $parent)
                                                            @foreach($parent as $menu)
                                                                <option value="{{$menu->id}}">{{str_repeat("-", $menu->depth)}} {{$menu->name}}</option>
                                                            @endforeach
                                                        @endforeach
                                                    @endif
                                                </select>
                                                <small class="form-text text-muted">در صورتی که قصد دارید زیر منو ایجاد شود منوی مادر را انتخاب کنید</small>
                                            </div>
                                            <div class="form-group id_input">
                                                    <label for="menu_id">آیدی</label>
                                                    <input id="menu_id" type="text" class="form-control" name="menu_id" placeholder="آیدی فهرست را وارد کنید" required>
                                                    <small class="form-text text-muted">آیدی فهرست صرفا جهت استفاده توسط برنامه نویس می باشد</small>
                                            </div>
                                            <div class="ajaxButtons d-flex">
                                                <div class="col-12">
                                                    <button onclick="createMenu()" class="create-button form-control btn btn-primary">ایجاد</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="col-lg-8 col-md-12">
                                        <ul class="list-group catlist">
                                            <li class="list-group-item" style="border: 2px solid #e8e8f7;">
                                                <div class="row">
                                                    <span class="col-3 text-primary">نام</span>
                                                    <span class="col-3 text-primary">آیدی فهرست</span>
                                                    <span class="col-4 text-primary">لینک</span>
                                                    <span class="col-2 text-primary">عملیات</span>
                                                </div>
                                            </li>
                                            @if(count($results) > 0)
                                                @foreach($results as $parent)
                                                    @foreach($parent as $menu)
                                                        <li class="list-group-item" data-name="{{$menu['name']}}" data-url="{{$menu['url']}}" data-menu-id="{{$menu['menu_id']}}" {{ifNotNull($menu['parent_id'],'data-parent='.$menu['parent_id'])}} data-id="{{$menu['id']}}" style="border:1px solid #e8e8f7;">
                                                            <div class="row">
                                                                <span class="col-3">{{str_repeat("-", $menu['depth'])}} {{$menu['name']}}</span>
                                                                <span class="col-3">{{$menu['menu_id']}}</span>
                                                                <a href="{{$menu['url']}}" class="col-4">{{$menu['url']}}</a>
                                                                <div class="col-2 d-flex" style="align-items: center;">
                                                                    <button onclick="editSection({{$menu['id']}})" class="btn btn-sm btn-info">
                                                                        <i class="fe fe-edit-2"></i>
                                                                    </button>
                                                                    <button onclick="return confirm('از حذف مورد انتخابی اطمینان دارید ؟')?removeMenu({{ $menu['id'] }}):''" type="submit" class="btn btn-sm btn-danger mr-1">
                                                                        <i class="fe fe-trash"></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </li>
                                                    @endforeach
                                                @endforeach
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End Main Content-->

    <!-- Custom Scripts-->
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
        function createMenu(){
            event.preventDefault();
            let dataObj = {
                action:"create",
                _token: $('meta[name="csrf-token"]').attr('content'),
                name: $('input[name="name"]').val(),
                parent_id: $('select[name=parent_id]').val(),
            };
            if(dataObj.parent_id == '0'){
                dataObj.menu_id = $('input[name="menu_id"]').val();
            }else {
                dataObj.url = $('input[name="url"]').val();
            }
            $.ajax({
                url:`{{$ajaxUrl}}`,
                type:"POST",
                data: dataObj,
                success:function(response){
                    if(response.ok){
                        Toast.fire({
                            icon: 'success',
                            title: 'با موفقیت ایجاد شد',
                        });
                        relist();
                    }else{
                        var errorMessage = response.err[Object.keys(response.err)[0]][0];
                        if (errorMessage === undefined){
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
        function relist(){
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
                        let htmlData = '<li class="list-group-item" style="border: 2px solid #e8e8f7;"><div class="row"> <span class="col-3 text-primary">نام</span> <span class="col-3 text-primary">آیدی فهرست</span> <span class="col-4 text-primary">لینک</span> <span class="col-2 text-primary">عملیات</span></div></li>';
                        let parentData = '<option value="0">ندارد</option>';
                        for (let i = 0; i < response.result.length;i++){
                            for (const item in response.result[i]){
                                htmlData += `<li class="list-group-item" data-name="${response.result[i][item]['name']}" data-url="`+(response.result[i][item]['url'] !== null?response.result[i][item]['url']:'')+`" data-menu-id="`+(response.result[i][item]['menu_id'] !== null?response.result[i][item]['menu_id']:'')+`" ` + (response.result[i][item]['parent_id'] != null ? ' data-parent=' + response.result[i][item]['parent_id'] : '') + ` data-id="${response.result[i][item]['id']}" style="border:1px solid #e8e8f7;"><div class="row"> <span class="col-3">` + '-'.repeat(response.result[i][item]['depth']) + ` ${response.result[i][item]['name']}</span> <span class="col-3">`+(response.result[i][item]['menu_id'] !== null ? response.result[i][item]['menu_id'] : '')+`</span> <a href="`+(response.result[i][item]['url'] != null?response.result[i][item]['url']:'')+`" class="col-4">`+(response.result[i][item]['url'] != null?response.result[i][item]['url']:'')+`</a><div class="col-2 d-flex" style="align-items: center;"> <button onclick="editSection(${response.result[i][item]['id']})" class="btn btn-sm btn-info"> <i class="fe fe-edit-2"></i> </button> <button onclick="return confirm('از حذف مورد انتخابی اطمینان دارید ؟')?removeMenu(${response.result[i][item]['id']}):''" type="submit" class="btn btn-sm btn-danger mr-1"> <i class="fe fe-trash"></i> </button></div></div></li>`;
                                parentData += `<option value="${response.result[i][item]['id']}">` + '-'.repeat(response.result[i][item]['depth']) + ` ${response.result[i][item]['name']}</option>`;
                            }
                        }
                        let selectedOption = $("select[name='parent_id']").val();
                        $("select[name='parent_id']").html(parentData);
                        $(`select[name='parent_id'] option[value='${selectedOption}']`).prop('selected', true);
                        disableMenu($('.update-button').data('current-edit'));
                        $('.catlist').html(htmlData);
                        $('.catlist').removeClass('relisting');
                    } else {
                        location.reload();
                    }
                }
            });
        }
        function editSection(id){
            //move data to edit section
            $('input[name="name"]').val($(`.list-group-item[data-id=${id}]`).data("name"));
            let parent_id = $(`.list-group-item[data-id=${id}]`).data("parent");
            parent_id = parent_id?parent_id:0;
            $(`select[name="parent_id"] option[disabled]`).prop('disabled', false);
            $(`select[name="parent_id"] option[value=${parent_id}]`).prop('selected', true).change();
            disableMenu(id);
            if($(`.list-group-item[data-id=${id}]`).data("menu-id") !== ''){
                $(`input[name="menu_id"]`).val($(`.list-group-item[data-id=${id}]`).data("menu-id"));
            }else {
                $(`input[name="url"]`).val($(`.list-group-item[data-id=${id}]`).data("url"));
            }
            $(".ajaxButtons").html(`<div class="col-md-8"><button data-current-edit="${id}" onclick="editMenu(${id})" class="update-button form-control btn btn-primary">ویرایش</button></div><div class="col-md-4"><button onclick="cancelEdit()" class="cancel-button form-control btn btn-secondary">لغو</button></div>`);
        }
        function disableMenu(data_id){
            $(`select[name="parent_id"] option[value=${data_id}]`)?.prop('disabled', true);
            let items = $(`.list-group-item[data-parent=${data_id}]`).each(function(index,element){
                $(`select[name="parent_id"] option[value=${$(element).data("id")}]`)?.prop('disabled', true);
                if ($(`.list-group-item[data-parent=${$(element).data("id")}]`)?.length){
                    disableMenu($(element).data("id"));
                }
            });
        }
        function removeMenu(id){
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
                        relist();
                    }else {
                        Toast.fire({
                            icon: 'danger',
                            title: 'مشکلی در حذف دسته پیش آمده',
                        });
                    }
                }
            });
        }
        function editMenu(id){
            event.preventDefault();
            let dataObj = {
                action:"update",
                _token: $('meta[name="csrf-token"]').attr('content'),
                name: $('input[name="name"]').val(),
                id: id,
                parent_id: $('select[name=parent_id]').val(),
            };
            if(dataObj.parent_id == '0'){
                dataObj.menu_id = $('input[name="menu_id"]').val();
            }else {
                dataObj.url = $('input[name="url"]').val();
            }
            $.ajax({
                url:`{{$ajaxUrl}}`,
                type:"POST",
                data:dataObj,
                success:function(response){
                    if(response.ok){
                        Toast.fire({
                            icon: 'success',
                            title: 'با موفقیت آپدیت شد',
                        });
                        relist();
                    }else {
                        var errorMessage = response.err[Object.keys(response.err)[0]][0];
                        if (errorMessage === undefined){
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
        function cancelEdit(){
            if(typeof event !== 'undefined')
                event.preventDefault();
            $('form#editor')[0].reset();
            changeParent();
            $(`select[name="parent_id"] option[disabled]`).each(function (){
                $(this).prop('disabled',false);
            });
            $('.ajaxButtons').html(`<div class="col-12"><button onclick="createMenu()" class="create-button form-control btn btn-primary">ایجاد</button></div>`);
        }
        function changeParent(){
            if($('select[name=parent_id]').val() == '0'){
                $('div.id_input').html(`<label for="menu_id">آیدی</label>`
                    +`<input id="menu_id" type="text" class="form-control" name="menu_id" placeholder="آیدی فهرست را وارد کنید" required>`
                    +`<small class="form-text text-muted">آیدی فهرست صرفا جهت استفاده توسط برنامه نویس می باشد</small>`);
            } else {
                $('div.id_input').html(`<label for="link">لینک</label>`
                    +`<input id="link" type="url" class="form-control" name="url" placeholder="لینک مورد نظر را وارد کنید" required>`
                    +`<small class="form-text text-muted">آدرس دلخواه خود را برای هدایت کاربر وارد کنید</small>`);
            }
        }
    </script>
@endsection
