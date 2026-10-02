@extends('admin.layouts.master')

@section('title','قوانین')
@section('head')
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/selectize/selectize.bootstrap4.min.css')}}">
@endsection
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">قوانین</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">قوانین</li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                <!--Row-->
                <div class="row row-sm">
                    <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12 grid-margin">
                        <div class="card custom-card">
                            <div class="card-header border-bottom-0 pb-0">
                                <div class="d-flex justify-content-between">
                                    <label class="main-content-label mb-0 pt-1">قوانین</label>
                                </div>
                                <p class="tx-12 tx-gray-500 mt-1 mb-2">قوانین جدید بسازید و یا قوانین را ویرایش کنید</p>
                            </div>
                            <div class="card-body">
                                <div class="row row-sm">
                                    <div aria-multiselectable="true" class="accordion w-100" id="accordion" role="tablist">
                                        <div class="card faq-item">
                                            <div class="card-header" id="heading-new" role="tab">
                                                <a class="collapsed d-flex align-items-center justify-content-between" aria-controls="rule-new" aria-expanded="false" data-toggle="collapse" href="#rule-new">
                                                    <div>
                                                        <span class="tx-14">ایجاد قانون جدید</span>
                                                    </div>
                                                </a>
                                            </div>
                                            <div aria-labelledby="heading-new" class="collapse" data-parent="#accordion" id="rule-new" role="tabpanel">
                                                <div class="card-body">
                                                    <form data-id="new" onsubmit="updateRule()">
                                                        <div class="row">
                                                            <div class="resizeSection col-lg-6 col-md-12">
                                                                <div class="form-group">
                                                                    <div class="d-flex justify-content-between">
                                                                        <label class="main-content-label tx-12 tx-medium text-dark">محتوا</label>
                                                                        <i onclick="resizeEditor('new')" class="resizeButton fe fe-maximize-2 text-dark d-lg-block d-md-none" style="cursor: pointer;"></i>
                                                                    </div>
                                                                    <textarea class="editor" name="content"></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="resizeSection col-lg-6 col-md-12">
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">عنوان</label>
                                                                    <input type="text" name="title" value="" class="form-control">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">اسلاگ</label>
                                                                    <input type="text" name="slug" value="" class="form-control">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">برچسب ها</label>
                                                                    <input class="form-control input-tags" type="text" value="" name="tags">
                                                                </div>
                                                                <div class="form-group">
                                                                    <div class="row">
                                                                        <div class="col-sm-12 col-md-9">
                                                                            <select class="form-control text-black-50" name="status">
                                                                                @foreach($statusMessages as $statusCode => $statusMessage)
                                                                                    <option value="{{$statusCode}}">{{$statusMessage}}</option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                        <div class="col-sm-12 col-md-3">
                                                                            <input type="submit" class="btn btn-success w-100" value="ایجاد">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @if(count($rules) > 0)
                                        @foreach($rules as $rule)
                                            <div class="card faq-item">
                                                <div class="card-header" id="heading-{{$rule->id}}" role="tab">
                                                        <a class="collapsed d-flex align-items-center justify-content-between" aria-controls="rule-{{$rule->id}}" aria-expanded="false" data-toggle="collapse" href="#rule-{{$rule->id}}">
                                                            <div>
                                                                <span class="tx-14">{{$rule->title}}</span>
                                                            </div>
                                                            <div>
                                                                @if($rule->status == 0)
                                                                    <i class="fe fe-alert-circle text-info tx-16"></i>
                                                                @elseif($rule->status == 1)
                                                                    <i class="fe fe-check-circle text-success tx-16"></i>
                                                                @endif
                                                            </div>
                                                        </a>
                                                </div>
                                                <div aria-labelledby="heading-{{$rule->id}}" class="collapse" data-parent="#accordion" id="rule-{{$rule->id}}" role="tabpanel">
                                                    <div class="card-body">
                                                        <form data-id="{{$rule->id}}" onsubmit="updateRule({{$rule->id}})">
                                                            <div class="row">
                                                                @if(!is_null($creator = $rule->creator()))
                                                                    <div class="col-12 d-flex pb-3">
                                                                        <a class="user-avatar d-flex align-items-center" href="{{$creator->url()}}">
                                                                            <img class="main-img-user avatar-xs" src="{{$creator->avatar()}}"  onerror="this.src='/assets/img/default.jpg'">
                                                                            <span class="tx-12 text-dark mx-2">ایجاد شده توسط کاربر <b>{{$creator->displayName()}}</b></span>
                                                                        </a>
                                                                    </div>
                                                                @endif
                                                            <div class="resizeSection col-lg-6 col-md-12">
                                                                <div class="form-group">
                                                                    <div class="d-flex justify-content-between">
                                                                        <label class="main-content-label tx-12 tx-medium text-dark">محتوا</label>
                                                                        <i onclick="resizeEditor({{$rule->id}})" class="resizeButton fe fe-maximize-2 text-dark d-lg-block d-md-none" style="cursor: pointer;"></i>
                                                                    </div>
                                                                    <textarea class="editor" name="content">{{$rule->content}}</textarea>
                                                                </div>
                                                            </div>
                                                            <div class="resizeSection col-lg-6 col-md-12">
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">عنوان</label>
                                                                    <input type="text" name="title" value="{{$rule->title}}" class="form-control">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">اسلاگ</label>
                                                                    <input type="text" name="slug" value="{{is_null($rule->slug)?slugify($rule->title):$rule->slug}}" class="form-control">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">برچسب ها</label>
                                                                    <input class="form-control input-tags" type="text"
                                                                           value="{{!empty(old('tags'))?old('tags'):implode(',',array_column(iterator_to_array($rule->tags()->get()),'name'))}}"
                                                                           name="tags">
                                                                </div>
                                                                <div class="form-group">
                                                                    <div class="row">
                                                                        <div class="col-sm-12 col-md-8">
                                                                            <select class="form-control text-black-50" name="status">
                                                                                @foreach($statusMessages as $statusCode => $statusMessage)
                                                                                    <option value="{{$statusCode}}" {{$rule->status == $statusCode?'selected':''}}>{{$statusMessage}}</option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                        <div class="col-sm-12 col-md-2">
                                                                            <input type="submit" class="btn btn-success w-100" value="ذخیره">
                                                                        </div>
                                                                        <div class="col-sm-12 col-md-2">
                                                                            <input type="button" onclick="return confirm('آیا از حذف قانون مورد نظر اطمینان دارید ؟')?updateRule({{$rule->id}},true):''" name="delete" class="btn btn-danger w-100" value="حذف">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <p class="pt-3 text-muted">نتیجه ای یافت نشد !</p>
                                    @endif
                                    </div>
                                </div>
                                {{$rules->links('admin.layouts.pagination')}}
                        </div>
                    </div><!-- COL END -->
                </div>
                <!-- row closed  -->
            </div>
        </div>
    </div>
    </div>
    <!-- End Main Content-->

    <!-- Custom Web Page Scripts -->

    <!-- TinyMCE-->
    <script src="{{asset('assets/admin/plugins/tinymce/tinymce.min.js')}}"></script>

    <!--Selectize Js-->
    <script src="{{asset('assets/admin/plugins/selectize/selectize.js')}}"></script>

    <script>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 2000,
            timerProgressBar: false,
            background: '#f3f4f8',
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });
        runEditor();
        $(".input-tags").selectize({
            delimiter: ",",
            persist: false,
            create: function (input) {
                return {
                    value: input,
                    text: input,
                };
            },
        });
        function runEditor(){
            tinymce.init({
                selector: '.editor',
                language: 'fa',
                min_height: 500,
                content_css: `{{asset('assets/admin/plugins/tinymce/content.css')}}`,
                fontsize_formats: "8pt 10pt 12pt 14pt 18pt 24pt 36pt",
                toolbar: 'formatselect | ' +
                    'fontsizeselect | bold italic | forecolor backcolor | alignright aligncenter ' +
                    'alignleft alignjustify | outdent indent bullist numlist | ' +
                    'link image media | ' +
                    'code | undo redo help',
                plugins: [
                    'advlist autolink lists link image charmap print preview anchor',
                    'searchreplace visualblocks code fullscreen',
                    'insertdatetime media table paste help wordcount',
                    'image imagetools'
                ],
                setup: function (editor){
                    editor.on('keyup', function () {
                        editor.save();
                    });
                }
            });
        }
        function resizeEditor(id){
            let button = $(`form[data-id=${id}] .resizeButton`);
            if(button.hasClass('fe-maximize-2')){
                button.removeClass('fe-maximize-2');
                button.addClass('fe-minimize-2');
            }else {
                button.removeClass('fe-minimize-2');
                button.addClass('fe-maximize-2');
            }
            $(`form[data-id=${id}] .resizeSection`).each(function(){
                $(this).toggleClass('col-lg-6');
            });
        }
        function updateRule(id = null,deleteAction = false){
            event.preventDefault();
            if(id === null)
                id = 'new';
            $(`#heading-${id}`).addClass('relisting');
            let form = $(`form[data-id=${id}]`);
            form.addClass('relisting');
            let formData = form.serializeArray();
            formData.push({name:'_token',value:`{{ csrf_token() }}`});
            if(id !== 'new')
                formData.push({name:'id',value:id});
            formData.push({name:'delete',value:Number(deleteAction)});
            $.ajax({
                url:`{{$ajaxUrl}}`,
                type:"POST",
                data: formData,
                success:function(response){
                    if(response.ok){
                        let action = (id=='new'?'ایجاد':(deleteAction?'حذف':'آپدیت'));
                        Toast.fire({
                            icon: 'success',
                            title: `با موفقیت ${action} شد`,
                        });
                        //Update Card Header
                        if(deleteAction){
                            form.parents('div.faq-item').remove();
                        }else if(id === 'new'){
                            location.reload();
                        }else {
                            let cardHeader = `<div><span class="tx-14">${response.result['title']}</span></div><div>`;
                            if(response.result['status'] === 0){
                                cardHeader += '<i class="fe fe-alert-circle text-info tx-16"></i>';
                            }else if(response.result['status'] === 1){
                                cardHeader += '<i class="fe fe-check-circle text-success tx-16"></i>';
                            }
                            cardHeader += '</div>';
                            $(`#heading-${id} a`).html(cardHeader);

                            //Update Slug
                            $(`form[data-id=${id}] input[name=slug]`).val(response.result['slug']);
                        }
                    }else {
                        let errorMessage = response.err[Object.keys(response.err)[0]][0];
                        if (typeof errorMessage === 'undefined'){
                            errorMessage = "مشکلی در آپدیت رخ داد";
                        }
                        Toast.fire({
                            icon: 'error',
                            title: errorMessage,
                        });
                    }
                    $(`#heading-${id}`).removeClass('relisting');
                    form.removeClass('relisting');
                }
            });
        }
        @if ($statusMessage = Session::get('statusMessage'))
            Toast.fire({
                icon: '{{Session::get('statusType')}}',
                title: '{{$statusMessage}}'
            })
        @endif
    </script>
@endsection
