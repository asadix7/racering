@extends('admin.layouts.master')

@section('title','لوکیشن ها')
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">لوکیشن ها</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">لوکیشن ها</li>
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
                                    <label class="main-content-label mb-0 pt-1">لوکیشن ها</label>
                                </div>
                                <p class="tx-12 tx-gray-500 mt-1 mb-2">هنگام تغییرات مراقب اطلاعات وارد شده باشید</p>
                                @if ($status = Session::get('status'))
                                    <p class="alert alert-success">{{$status}}</p>
                                @endif
                                <div class="row">
                                    <div class="col-lg-4 col-md-12 mb-2">
                                        <div class="form-group">
                                            <label class="text-dark" for="countries">کشور را انتخاب کنید</label>
                                            <select onchange="relisting('provinces')" class="form-control"
                                                    id="countries" name="countries">
                                                <option value="0">انتخاب نشده</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label class="text-dark" for="provinces">استان را انتخاب کنید</label>
                                            <select onchange="relisting('cities')" class="form-control" id="provinces"
                                                    name="provinces">
                                                <option value="0">ابتدا کشور را انتخاب کنید</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label class="text-dark" for="cities">شهر را انتخاب کنید</label>
                                            <select onchange="editForm('update','cities',parseInt($(this).val()))"
                                                    class="form-control" id="cities" name="cities">
                                                <option value="0">ابتدا استان را انتخاب کنید</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <div class="row">
                                                <div class="col-lg-6 col-sm-12">
                                                    <button type="button" onclick="editForm('create','countries')" id="newCountry"
                                                            class="btn btn-light text-dark w-100 mb-2">افزودن کشور
                                                    </button>
                                                </div>
                                                <div class="col-lg-6 col-sm-12">
                                                    <button type="button" onclick="editForm('create','provinces')" id="newProvince"
                                                            class="btn btn-light text-dark w-100 mb-2" disabled>افزودن
                                                        استان
                                                    </button>
                                                </div>
                                                <div class="col-lg-12 col-sm-12">
                                                    <button type="button" onclick="editForm('create','cities')" id="newCity"
                                                            class="btn btn-light text-dark w-100 mb-2" disabled>افزودن
                                                        شهر
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-8 col-md-12 mb-2">
                                        <form class="editForm" data-on="countries" method="POST">
                                            <div class="form-group">
                                                <label for="name">نام کشور</label>
                                                <input name="name" type="text" class="form-control"
                                                       placeholder="نام کشور را وارد کنید" required>
                                            </div>
                                            <div class="form-group">
                                                <label for="code">کد کشور</label>
                                                <input id="code" type="text" class="form-control" name="code"
                                                       placeholder="کد کشور را وارد کنید" required>
                                                <small class="form-text text-muted">کد کشور معمولا کم و دارای حروف بزرگ
                                                    است مثال : IR</small>
                                            </div>
                                            <div class="form-group">
                                                <label for="phonecode">کد تلفن کشور</label>
                                                <input id="phonecode" type="text" class="form-control" name="phonecode"
                                                       placeholder="کد تلفن کشور را وارد کنید" required>
                                                <small class="form-text text-muted">نیازی به افزودن 00 یا + نیست مثال :
                                                    98</small>
                                            </div>
                                            <div class="ajaxButtons">
                                                <div class="row">
                                                    <div class="col-lg-12 col-sm-12">
                                                        <button type="button" onclick="create()"
                                                                class="btn btn-primary w-100 mb-2">افزودن کشور
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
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
        const API = {
            'countries': `{{route('api.countries')}}`,
            'provinces': `{{route('api.provinces')}}`,
            'cities': `{{route('api.cities')}}`
        };
        relisting('countries');

        function create() {
            let formData = $(`.editForm`).serializeArray();
            formData.push({name:'_token',value:`{{ csrf_token() }}`});
            formData.push({name:'action',value:`create`});
            let on = $(`.editForm`).attr('data-on');
            formData.push({name:'on',value:on});

            if(on === "provinces")
                formData.push({name:'country_id',value:$(`.editForm`).attr('data-parent')});

            if(on === "cities")
                formData.push({name:'province_id',value:$(`.editForm`).attr('data-parent')});

            $.ajax({
                url: `{{$ajaxUrl}}`,
                type: "POST",
                data: formData,
                success: function (response) {
                    Toast.fire({
                        icon: response.ok?'success':'error',
                        title: response.msg
                    });
                    relisting(on,response.id);
                },
                error: function(){
                    Toast.fire({
                        icon: 'error',
                        title: 'مشکلی در اتصال به وب سرویس پیش آمد'
                    });
                }
            });
        }

        function update() {
            let formData = $(`.editForm`).serializeArray();
            formData.push({name:'_token',value:`{{ csrf_token() }}`});
            formData.push({name:'action',value:`update`});
            let on = $(`.editForm`).attr('data-on');
            formData.push({name:'on',value:on});
            formData.push({name:'id',value:$(`.editForm`).attr('data-id')});
            $.ajax({
                url: `{{$ajaxUrl}}`,
                type: "POST",
                data: formData,
                success: function (response) {
                    Toast.fire({
                        icon: response.ok?'success':'error',
                        title: response.msg
                    });
                    relisting(on,response.id);
                },
                error: function(){
                    Toast.fire({
                        icon: 'error',
                        title: 'مشکلی در اتصال به وب سرویس پیش آمد'
                    });
                }
            });
        }

        function remove() {
            let on = $(`.editForm`).attr('data-on');
            $.ajax({
                url: `{{$ajaxUrl}}`,
                type: "POST",
                data: {
                    _token: `{{ csrf_token() }}`,
                    action: `remove`,
                    on: on,
                    id: $(`.editForm`).attr('data-id')
                },
                success: function (response){
                    Toast.fire({
                        icon: response.ok?'success':'error',
                        title: response.msg
                    });
                    relisting(on);
                    editForm('create','countries');
                },
                error: function(){
                    Toast.fire({
                        icon: 'error',
                        title: 'مشکلی در اتصال به وب سرویس پیش آمد'
                    });
                }
            });
        }

        function editForm(action, on, id = null) {
            const translations = {
                'countries': 'کشور',
                'provinces': 'استان',
                'cities': 'شهر'
            };
            let htmlData = "";

            $('.editForm').attr("data-on", on);

            if (action === "update")
                var data = $(`select[name="${on}"] option:selected`).data('value');

            htmlData += `<div class="form-group">
                                <label for="name">نام ${translations[on]}</label>
                                <input id="name" name="name" type="text" value="${typeof data !== "undefined"?unescape(data.name):''}" class="form-control" placeholder="نام ${translations[on]} را وارد کنید" required>
                             </div>`;
            if (on === "countries") {
                htmlData += `<div class="form-group">
                                    <label for="code">کد ${translations[on]}</label>
                                    <input id="code" name="code" type="text" class="form-control" value="${typeof data !== "undefined"?unescape(data.code):''}" placeholder="کد ${translations[on]} را وارد کنید" required>
                                    <small class="form-text text-muted">کد کشور معمولا کم و دارای حروف بزرگ است مثال : IR</small>
                                 </div>
                                 <div class="form-group">
                                    <label for="phonecode">کد تلفن ${translations[on]}</label>
                                    <input id="phonecode" name="phonecode" type="text" class="form-control" value="${typeof data !== "undefined"?unescape(data.phonecode):''}" placeholder="کد تلفن ${translations[on]} را وارد کنید" required>
                                    <small class="form-text text-muted">نیازی به افزودن 00 یا + نیست مثال : 98</small>
                                 </div>`;
            }
            if (action === "update") {
                $('.editForm').attr("data-id", id);
                htmlData += `<div class="ajaxButtons">
                                <div class="row">
                                    <div class="col-lg-6 col-sm-12">
                                        <button type="button" onclick="update()" class="btn btn-success w-100 mb-2">آپدیت ${translations[on]}</button>
                                    </div>
                                    <div class="col-lg-3 col-sm-6">
                                        <button type="button" onclick="confirm('آیا از حذف این ${translations[on]} اطمینان دارید ؟')?remove():''" class="btn btn-danger w-100 mb-2">حذف ${translations[on]}</button>
                                    </div>
                                    <div class="col-lg-3 col-sm-6">
                                        <button type="button" onclick="editForm('create','countries')" class="btn btn-outline-secondary w-100 mb-2">لغو</button>
                                    </div>
                                </div>
                            </div>`;
            } else {
                var parentName = null;
                if(on === "provinces"){
                    $('.editForm').attr('data-parent',$(`select[name="countries"]`).val());
                    parentName = $(`select[name="countries"] option:selected`).text();
                }else if(on === "cities"){
                    $('.editForm').attr('data-parent',$(`select[name="provinces"]`).val());
                    parentName = $(`select[name="provinces"] option:selected`).text();
                }
                htmlData += `<div class="ajaxButtons">
                                <div class="row">
                                    <div class="col-lg-12 col-sm-12">
                                        <button type="button" onclick="create()" class="btn btn-primary w-100 mb-2">افزودن ${(translations[on])+(parentName?` به ${parentName}`:'')}</button>
                                    </div>
                                </div>
                            </div>`;
            }
        $('.editForm').html(htmlData);
        }

        function relisting(action,thenSelectId = null) {
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content')
            };

            const keyIndex = Object.keys(API).indexOf(action);
            const id = parseInt($(`select[name="${keyIndex > 0 ? Object.keys(API)[keyIndex - 1] : 'countries'}"]`).val());

            if (action === "countries") {
                $(`select[name="countries"]`).html('<option value="0">در حال بارگذاری ...</option>');
                $(`select[name="provinces"]`).html('<option value="0">ابتدا کشور را انتخاب کنید</option>');
                $(`select[name="cities"]`).html('<option value="0">ابتدا استان را انتخاب کنید</option>');
                $(`button#newProvince`).prop('disabled', true);
                $(`button#newCity`).prop('disabled', true);
            }

            if (action === "provinces") {
                data.country_id = id;
                $(`select[name="provinces"]`).html(`<option value="0">${id > 0 ? 'در حال بارگذاری ...' : 'ابتدا کشور را انتخاب کنید'}</option>`);
                $(`select[name="cities"]`).html('<option value="0">ابتدا استان را انتخاب کنید</option>');
                if (id > 0) {
                    $(`button#newProvince`).prop('disabled', false);
                    $(`button#newProvince`).text(`افزودن استان به ${$(`select[name="countries"] option:selected`).text()}`);
                    editForm('update', 'countries', id);
                } else {
                    $(`button#newProvince`).prop('disabled', true);
                    $(`button#newCity`).prop('disabled', true);
                    return false;
                }
            }

            if (action === "cities") {
                data.province_id = id;
                $(`select[name="cities"]`).html(`<option value="0">${id > 0 ? 'در حال بارگذاری ...' : 'ابتدا کشور را انتخاب کنید'}</option>`);
                if (id > 0) {
                    $(`button#newCity`).prop('disabled', false);
                    $(`button#newCity`).text(`افزودن شهر به ${$(`select[name="provinces"] option:selected`).text()}`);
                    editForm('update', 'provinces', id);
                } else {
                    $(`button#newCity`).prop('disabled', true);
                    return false;
                }
            }

            $('.editForm').addClass('relisting');
            $.ajax({
                url: API[action],
                type: "GET",
                data: data,
                success: function (response) {
                    let htmlData = ``;
                    if (action === "countries") {
                        htmlData += `<option value="0">${response[action].length !== 0 ? 'انتخاب نشده' : 'کشوری افزوده نشده است'}</option>`;
                    } else if (action === "provinces") {
                        htmlData += `<option value="0">${response[action].length !== 0 ? 'انتخاب نشده' : 'استانی افزوده نشده است'}</option>`;
                    } else if (action === "cities") {
                        htmlData += `<option value="0">${response[action].length !== 0 ? 'انتخاب نشده' : 'شهری افزوده نشده است'}</option>`;
                    }
                    for (var i = 0; i <= response[action].length - 1; i++) {
                        //set Attributes
                        let attrData = {
                            name: escape(response[action][i]['name'])
                        };

                        if (typeof response[action][i]['code'] !== "undefined")
                            attrData.code = escape(response[action][i]['code']);

                        if (typeof response[action][i]['phonecode'] !== "undefined")
                            attrData.phonecode = escape(response[action][i]['phonecode']);

                        htmlData += `<option value="${response[action][i]['id']}" data-value='${JSON.stringify(attrData)}'>${response[action][i]['name']}</option>`;
                    }
                    $(`select[name=${action}]`).html(htmlData);
                    if(thenSelectId){
                        $(`select[name=${action}]`).val(thenSelectId);
                        $(`select[name=${action}]`).change();
                    }
                    $('.editForm').removeClass('relisting');
                }
            });
        }
    </script>
@endsection
