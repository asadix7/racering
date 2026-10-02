@extends('admin.layouts.master')

@section('title','راهنمای کاربران')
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
                        <h2 class="main-content-title tx-24 mg-b-5">سوالات</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">راهنمای کاربران (FAQ)</li>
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
                                    <label class="main-content-label mb-0 pt-1">راهنمای کاربران</label>
                                </div>
                                <p class="tx-12 tx-gray-500 mt-1 mb-2">بعد از انتخاب سوال مورد نظر امکان ویرایش و پاسخ به سوال نمایش داده میشود</p>
                            </div>
                            <div class="card-body">
                                <div class="row row-sm">
                                    <div aria-multiselectable="true" class="accordion w-100" id="accordion" role="tablist">
                                        <div class="card faq-item">
                                            <div class="card-header" id="heading-new" role="tab">
                                                <a class="collapsed d-flex align-items-center justify-content-between" aria-controls="question-new" aria-expanded="false" data-toggle="collapse" href="#question-new">
                                                    <div>
                                                        <span class="tx-14">ایجاد پرسش جدید</span>
                                                    </div>
                                                </a>
                                            </div>
                                            <div aria-labelledby="heading-new" class="collapse" data-parent="#accordion" id="question-new" role="tabpanel">
                                                <div class="card-body">
                                                    <form data-id="new" onsubmit="updateFAQ()">
                                                        <div class="row">
                                                            <div class="resizeSection col-lg-6 col-md-12">
                                                                <div class="form-group">
                                                                    <div class="d-flex justify-content-between">
                                                                        <label class="main-content-label tx-12 tx-medium text-dark">پاسخ</label>
                                                                        <i onclick="resizeEditor('new')" class="resizeButton fe fe-maximize-2 text-dark d-lg-block d-md-none" style="cursor: pointer;"></i>
                                                                    </div>
                                                                    <textarea class="editor" name="answer"></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="resizeSection col-lg-6 col-md-12">
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">سوال</label>
                                                                    <input type="text" name="question" value="" class="form-control">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">اسلاگ</label>
                                                                    <input type="text" name="slug" value="" class="form-control">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="custom-switch mt-2 mb-3">
                                                                        <input type="checkbox" name="important" class="custom-switch-input">
                                                                        <span class="custom-switch-indicator"></span>
                                                                        <span class="custom-switch-description">سوال پر تکرار</span>
                                                                    </label>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">دسته بندی ها</label>
                                                                    <ul class="categories list-group list-group-flush" style="max-height:135px;">
                                                                        @if(count($categories) > 0)
                                                                            @foreach($categories as $parent)
                                                                                @foreach($parent as $child)
                                                                                    <li class="list-group-item">
                                                                                        <label title="{{$child['slug']}}"
                                                                                               class="ckbox text-muted tx-12"
                                                                                               style="margin-right: {{$child['depth']*8}}px;"><input
                                                                                                name="categories[]"
                                                                                                value="{{$child['id']}}"
                                                                                                type="checkbox"><span>{{$child['name']}}</span></label>
                                                                                    </li>
                                                                                @endforeach
                                                                            @endforeach
                                                                        @else
                                                                            <p class="tx-12 tx-medium text-dark p-2">دسته ای یافت نشد</p>
                                                                        @endif
                                                                    </ul>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">برچسب ها</label>
                                                                    <input class="form-control input-tags" type="text"
                                                                           value="" name="tags">
                                                                </div>
                                                                <div class="form-group">
                                                                    <div class="row">
                                                                        <div class="col-sm-12 col-md-9">
                                                                            <select class="form-control text-black-50" name="status">
                                                                                @php($statusMessages = array('رد شده','در حال بررسی/پیش نویس','منتشر شده'))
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
                                    @if(count($questions) > 0)
                                        @foreach($questions as $question)
                                            <div class="card faq-item">
                                                <div class="card-header" id="heading-{{$question->id}}" role="tab">
                                                        <a class="collapsed d-flex align-items-center justify-content-between" aria-controls="question-{{$question->id}}" aria-expanded="false" data-toggle="collapse" href="#question-{{$question->id}}">
                                                            <div>
                                                                @if((bool)$question->important)
                                                                    <i class="fas fa-star text-danger tx-14 ml-2"></i>
                                                                @endif
                                                                <span class="tx-14">{{$question->question}}</span>
                                                            </div>
                                                            <div>
                                                                @if($question->status == 0)
                                                                    <i class="fe fe-x-circle text-danger tx-16"></i>
                                                                @elseif($question->status == 1)
                                                                    <i class="fe fe-alert-circle text-info tx-16"></i>
                                                                @elseif($question->status == 2)
                                                                    <i class="fe fe-check-circle text-success tx-16"></i>
                                                                @endif
                                                            </div>
                                                        </a>
                                                </div>
                                                <div aria-labelledby="heading-{{$question->id}}" class="collapse" data-parent="#accordion" id="question-{{$question->id}}" role="tabpanel">
                                                    <div class="card-body">
                                                        <form data-id="{{$question->id}}" onsubmit="updateFAQ({{$question->id}})">
                                                            <div class="row">
                                                                @if(!is_null($question->sender()))
                                                                    <div class="col-12 d-flex pb-3">
                                                                        <a class="user-avatar d-flex align-items-center" href="{{route('users.profile',$question->sender()->username)}}">
                                                                            <img class="main-img-user avatar-xs" src="{{$question->sender()->avatar('small')}}">
                                                                            <span class="tx-12 text-dark mx-2">ارسال شده توسط کاربر <b>{{$question->sender()->displayName()}}</b></span>
                                                                        </a>
                                                                    </div>
                                                                @endif
                                                            <div class="resizeSection col-lg-6 col-md-12">
                                                                <div class="form-group">
                                                                    <div class="d-flex justify-content-between">
                                                                        <label class="main-content-label tx-12 tx-medium text-dark">پاسخ</label>
                                                                        <i onclick="resizeEditor({{$question->id}})" class="resizeButton fe fe-maximize-2 text-dark d-lg-block d-md-none" style="cursor: pointer;"></i>
                                                                    </div>
                                                                    <textarea class="editor" name="answer">{{$question->answer}}</textarea>
                                                                </div>
                                                            </div>
                                                            <div class="resizeSection col-lg-6 col-md-12">
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">سوال</label>
                                                                    <input type="text" name="question" value="{{$question->question}}" class="form-control">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">اسلاگ</label>
                                                                    <input type="text" name="slug" value="{{is_null($question->slug)?slugify($question->question):$question->slug}}" class="form-control">
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="custom-switch mt-2 mb-3">
                                                                        <input type="checkbox" name="important" {{(bool)$question->important?'checked':''}} class="custom-switch-input">
                                                                        <span class="custom-switch-indicator"></span>
                                                                        <span class="custom-switch-description">سوال پر تکرار</span>
                                                                    </label>
                                                                </div>
                                                                <div class="form-group">
                                                                        <label class="main-content-label tx-12 tx-medium text-dark">دسته بندی ها</label>
                                                                        <ul class="categories list-group list-group-flush" style="max-height:135px;">
                                                                            @if(count($categories) > 0)
                                                                                @foreach($categories as $parent)
                                                                                    @foreach($parent as $child)
                                                                                        <li class="list-group-item">
                                                                                            <label title="{{$child['slug']}}"
                                                                                                   class="ckbox text-muted tx-12"
                                                                                                   style="margin-right: {{$child['depth']*8}}px;"><input
                                                                                                    name="categories[]"
                                                                                                    value="{{$child['id']}}"
                                                                                                    type="checkbox"{{in_array($child['id'],array_column(iterator_to_array($question->categories()->get()),'id'))?' checked':''}}><span>{{$child['name']}}</span></label>
                                                                                        </li>
                                                                                    @endforeach
                                                                                @endforeach
                                                                            @else
                                                                                <p class="tx-12 tx-medium text-dark p-2">دسته ای یافت نشد</p>
                                                                            @endif
                                                                        </ul>
                                                                </div>
                                                                <div class="form-group">
                                                                    <label class="main-content-label tx-12 tx-medium text-dark">برچسب ها</label>
                                                                    <input class="form-control input-tags" type="text"
                                                                           value="{{!empty(old('tags'))?old('tags'):implode(',',array_column(iterator_to_array($question->tags()->get()),'name'))}}"
                                                                           name="tags">
                                                                </div>
                                                                <div class="form-group">
                                                                    <div class="row">
                                                                        <div class="col-sm-12 col-md-8">
                                                                            <select class="form-control text-black-50" name="status">
                                                                                @php($statusMessages = array('رد شده','در حال بررسی/پیش نویس','منتشر شده'))
                                                                                @foreach($statusMessages as $statusCode => $statusMessage)
                                                                                    <option value="{{$statusCode}}" {{$question->status == $statusCode?'selected':''}}>{{$statusMessage}}</option>
                                                                                @endforeach
                                                                            </select>
                                                                        </div>
                                                                        <div class="col-sm-12 col-md-2">
                                                                            <input type="submit" class="btn btn-success w-100" value="ذخیره">
                                                                        </div>
                                                                        <div class="col-sm-12 col-md-2">
                                                                            <input type="button" onclick="return confirm('آیا از حذف سوال مورد نظر اطمینان دارید ؟')?updateFAQ({{$question->id}},true):''" name="delete" class="btn btn-danger w-100" value="حذف">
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
                                {{$questions->links('admin.layouts.pagination')}}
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
    <script src="{{asset('assets/js/tinymce/tinymce.min.js')}}"></script>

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
                license_key: 'gpl|b1p1ms89evvmkb1tv0dw837gvc3kk3jtdzcakm929zfpqvee',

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
        function updateFAQ(id = null,deleteAction = false){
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
                        let action = (id === 'new'?'ایجاد':(deleteAction?'حذف':'آپدیت'));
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
                            let cardHeader = '<div>';
                            if(response.result['important']){
                                cardHeader += '<i class="fas fa-star text-danger tx-14 ml-2"></i>';
                            }
                            cardHeader += `<span class="tx-14">${response.result['question']}</span></div><div>`;
                            if(response.result['status'] === 0){
                                cardHeader += '<i class="fe fe-x-circle text-danger tx-16"></i>';
                            }else if(response.result['status'] === 1){
                                cardHeader += '<i class="fe fe-alert-circle text-info tx-16"></i>';
                            }else if(response.result['status'] === 2){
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
