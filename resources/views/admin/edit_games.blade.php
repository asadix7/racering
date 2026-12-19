@extends('admin.layouts.master')

@section('title',(isset($edit) && $edit)?'ویرایش بازی | '.$game->name:'افزودن بازی جدید')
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
                        <h2 class="main-content-title tx-24 mg-b-5">بازی ها</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item active" aria-current="page">بازی ها</li>
                            <li class="breadcrumb-item" aria-current="page">افزودن بازی جدید</li>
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
                                    <h6 class="main-content-label mb-1">افزودن بازی جدید</h6>
                                    <p class="text-muted card-sub-title">جهت بهبود وضعیت سئو مشخصه ها را وارد کنید</p>
                                </div>
                                <form onsubmit="validateForm()" method="POST">
                                    @CSRF
                                    <div class="tab-content wizard clearfix">
                                        <div class="tab-menu-heading steps clearfix">
                                            <ul class="nav">
                                                <li>
                                                    <a class="active" href="#content" data-toggle="tab">
                                                        <span class="number">1</span>
                                                        <span class="title">محتوا</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="#pictures" data-toggle="tab">
                                                        <span class="number">2</span>
                                                        <span class="title">رسانه ها</span>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="#features" data-toggle="tab">
                                                        <span class="number">3</span>
                                                        <span class="title">مشخصه ها</span>
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="tab-content content clearfix">
                                            <div id="content"  class="body tab-pane fade active show">
                                                <div class="form-group">
                                                    <label class="main-content-label tx-12 tx-medium text-dark">نام اصلی بازی</label>
                                                    <input class="form-control" name="title" value="{{!empty(old('title'))?old('title'):(isset($game)?$game->name:'')}}" type="text">
                                                </div>
                                                <div class="form-group">
                                                    <label class="main-content-label tx-12 tx-medium text-dark">نام فارسی</label>
                                                    <input class="form-control" name="fa_name" value="{{!empty(old('fa_name'))?old('fa_name'):(isset($game)?$game->fa_name:'')}}" type="text">
                                                </div>
                                                <div class="form-group">
                                                    <label class="main-content-label tx-12 tx-medium text-dark">لینک</label>
                                                    <div class="d-flex flex-md-column flex-lg-row justify-content-between">
                                                        <button type="button" onclick="editButton()" id="editLink" class="btn btn-sm float-right btn-info">ویرایش</button>
                                                        <div class="d-flex mt-md-0 mt-sm-2 ltr">
                                                            <div class="link-preview" ondblclick="editButton()">
                                                                <span class="text-muted ltr float-left text-left">{{url('/g')}}/<span id="slug"></span></span>
                                                            </div>
                                                            <div>
                                                                <input class="form-control input-sm ltr" maxlength="255" style="display:none;margin-top:-3px;" value="{{!empty(old('slug'))?old('slug'):(isset($game)?$game->slug:'')}}" placeholder="لینک" onkeydown="event.keyCode === 13 && editButton()" name="slug" type="text">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="form-group">
                                                    <label class="main-content-label tx-12 tx-medium text-dark">محتوا</label>
                                                    <textarea class="form-control editor" name="content">{{!empty(old('content'))?old('content'):(isset($game)?$game->content:'')}}</textarea>
                                                </div>
                                                <div class="form-group">
                                                    <label class="main-content-label tx-12 tx-medium text-dark">قوانین پیشفرض</label>
                                                    <textarea class="form-control editor" name="rules">{{!empty(old('rules'))?old('rules'):(isset($game)?$game->rules():'')}}</textarea>
                                                </div>
                                            </div>
                                            <div id="pictures" class="body tab-pane fade">
                                                <div class="form-group">
                                                    <label class="main-content-label tx-12 tx-medium text-dark">گالری</label>
                                                    <div id="dropzone" class="dropzone">
                                                    </div>
                                                    <input type="hidden" value="{{!empty(old('gallery'))?old('gallery'):(isset($game)?json_encode($game->gamePictures):'')}}" name="gallery">
                                                </div>
                                            </div>
                                            <div id="features" class="body tab-pane fade">
                                                <div class="form-group">
                                                    <label for="teams_enabled" class="main-content-label tx-12 tx-medium text-dark">قابلیت مسابقات تیمی</label>
                                                    <select name="teams_enabled" id="teams_enabled" class="form-control">
                                                        <option value="0" @selected((string) old('teams_enabled', (int) ($game->teams_enabled ?? false)) === '0')>غیرفعال</option>
                                                        <option value="1" @selected((string) old('teams_enabled', (int) ($game->teams_enabled ?? false)) === '1')>فعال</option>
                                                    </select>
                                                    <small class="form-text text-muted">تنظیم قابلیت تیمی بازی؛ ایجاد تیم و ثبت‌نام تیمی در مراحل بعدی اضافه می‌شود.</small>
                                                    @error('teams_enabled')
                                                        <span class="text-danger">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                                <div class="form-group">
                                                    <label class="main-content-label tx-12 tx-medium text-dark">برچسب ها</label>
                                                    <input class="form-control input-tags" type="text" value="{{!empty(old('tags'))?old('tags'):(isset($game)?implode(',',array_column(iterator_to_array($game->tags()->get()),'name')):'')}}" name="tags">
                                                </div>
                                                <div class="form-group">
                                                    <label class="main-content-label tx-12 tx-medium text-dark">توضیحات کوتاه</label>
                                                    <textarea class="form-control" name="excerpt" cols="10" rows="4" placeholder="بصورت پیشفرض اول محتوای وارد شده به عنوان توضیحات کوتاه قرار میگیرد">{{!empty(old('excerpt'))?old('excerpt'):(isset($game)?$game->excerpt:'')}}</textarea>
                                                </div>
                                                <div class="row">
                                                    <div class="col-lg-6 col-md-12">
                                                        <div class="form-group">
                                                            <label class="main-content-label tx-12 tx-medium text-dark">رنکینگ</label>
                                                            <div class="ranking">
                                                                <div class="row mt-2">
                                                                    <div class="col-2">
                                                                        <label class="text-muted" for="win">برد</label>
                                                                    </div>
                                                                    <div class="col-10">
                                                                        <input type="number" value="{{!empty(old('winRank'))?old('winRank'):(isset($game)?$game->rankingData['win']:1)}}" name="winRank" id="win" min="0" max="10" class="form-control">
                                                                    </div>
                                                                </div>
                                                                <div class="row mt-2">
                                                                    <div class="col-2">
                                                                        <label class="text-muted" for="lose">باخت</label>
                                                                    </div>
                                                                    <div class="col-10">
                                                                        <input type="number" value="{{!empty(old('loseRank'))?old('loseRank'):(isset($game)?$game->rankingData['lose']:1)}}" name="loseRank" id="lose" min="0" max="10" class="form-control">
                                                                    </div>
                                                                </div>
                                                                <div class="row mt-2">
                                                                    <div class="col-2">
                                                                        <label class="text-muted" for="draw">مساوی</label>
                                                                    </div>
                                                                    <div class="col-10">
                                                                        <input type="number" value="{{!empty(old('drawRank'))?old('drawRank'):(isset($game)?$game->rankingData['draw']:1)}}" name="drawRank" id="draw" min="0" max="10" class="form-control">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @if(count($categories) > 0)
                                                        <div class="col-lg-6 col-md-12">
                                                            <div class="form-group">
                                                                <label class="main-content-label tx-12 tx-medium text-dark">دسته بندی ها</label>
                                                                <ul class="categories list-group list-group-flush">
                                                                    @foreach($categories as $parent)
                                                                        @foreach($parent as $child)
                                                                            <li class="list-group-item">
                                                                                <label title="{{$child['slug']}}" class="ckbox text-muted" style="margin-right: {{$child['depth']*8}}px;"><input name="categories[]" value="{{$child['id']}}" type="checkbox" {{isset($game)?(in_array($child['id'],array_column(iterator_to_array($game->categories()->get()),'id'))?'checked':''):''}}><span>{{$child['name']}}</span></label>
                                                                            </li>
                                                                        @endforeach
                                                                    @endforeach
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    @endif
                                                    <div class="col-lg-6 col-md-12">
                                                        <div class="form-group">
                                                            <label class="main-content-label tx-12 tx-medium text-dark">کنسول ها</label>
                                                            <div>
                                                                @if(count($consoles) > 0)
                                                                    @foreach($consoles as $console)
                                                                        <label data-toggle="tooltip" data-placement="top" title="{{$console->faName}}" class="custom-switch mt-2 mr-2">
                                                                            <input type="checkbox" name="consoles[]" value="{{$console->id}}" {{isset($game)?(in_array($console->id,array_column(iterator_to_array($game->consoles()->get()),'id'))?'checked':''):'checked'}} class="custom-switch-input">
                                                                            <span class="custom-switch-indicator"></span>
                                                                            <span class="custom-switch-description">{{$console->name}}</span>
                                                                        </label>
                                                                    @endforeach
                                                                @else
                                                                    <p class="tx-14 text-dark">کنسولی ایجاد نشده</p>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="actions clearfix">
                                            @if(isset($edit) && $edit)
                                            <p class="main-content-label tx-12 tx-medium text-dark">وضعیت فعلی :
                                                @if($game->publish == 1)
                                                    <span class="text-success">منتشر شده</span>
                                                @elseif($game->publish == 0)
                                                    <span class="text-info">پیش نویس</span>
                                                @endif
                                            @endif
                                            </p>
                                            <div class="form-group d-flex">
                                                <button type="submit" class="btn btn-primary">ذخیره</button>
                                                <select name="publish" class="form-control col-md-2 mx-1">
                                                    <option value="1"{{(isset($edit) && $edit && $game->publish == 1)?' selected':''}}>انتشار</option>
                                                    <option value="0"{{(isset($edit) && $edit && $game->publish == 0)?' selected':''}}>پیش نویس</option>
                                                </select>
                                                @if(isset($edit) && $edit)
                                                    <button class="btn btn-danger mr-auto" type="submit" name="delete" onclick="return confirm('آیا از حذف بازی مورد نظر اطمینان دارید ؟')">حذف</button>
                                                @endif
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
    <!-- End Main Content-->

    <!-- Custom Web Page Scripts -->

    <!-- TinyMCE-->
    <script src="{{asset('assets/admin/plugins/tinymce/tinymce.min.js')}}"></script>

    <!-- Dropzone Js -->
    <script src="{{asset('assets/admin/plugins/dropzone/dropzone.min.js')}}"></script>

    <!--Selectize Js-->
    <script src="{{asset('assets/admin/plugins/selectize/selectize.js')}}"></script>
    <script>
        {{--show Old Data--}}
        changeLink($('input[name=slug]').val());
        tinymce.init({
            selector: '.editor',
            language:'fa',
            min_height: 500,
            content_css: `{{asset('assets/admin/plugins/tinymce/content.css')}}`,
            fontsize_formats: "8pt 10pt 12pt 14pt 18pt 24pt 36pt",
            toolbar: 'formatselect | ' +
                'fontsizeselect | bold italic | forecolor backcolor | alignright aligncenter ' +
                'alignleft alignjustify | outdent indent bullist numlist | ' +
                'link image media | '+
                'code | undo redo help',
            plugins: [
                'advlist autolink lists link image charmap print preview anchor',
                'searchreplace visualblocks code fullscreen',
                'insertdatetime media table paste help wordcount',
                'image imagetools'
            ]
        });
        let customLink = {{(isset($edit) && $edit)?'true':'false'}};
        $('input[name=title]').change(function() {
            if (!customLink){
                changeLink($('input[name=title]').val());
            }
        });
        $('input[name=slug]').change(function() {
            if (!customLink){
                customLink = !customLink;
            }
        });
        function editButton(){
            event.preventDefault();
            let editLink = $('button#editLink').text();
            if (editLink === "ویرایش"){
                $('span#slug').css('display','none');
                $('input[name=slug]').css('display','inline-block');
                editLink = $('button#editLink').text("اتمام تغییرات");
            }else {
                changeLink($('input[name=slug]').val());
                $('span#slug').css('display','inline-block');
                $('input[name=slug]').css('display','none');
                editLink = $('button#editLink').text("ویرایش");
            }
        }
        function changeLink(slug){
            let preview = slug.toLowerCase().replaceAll(' ', '-').substr(0, 254);
            let chars = Math.floor(window.innerWidth*0.05222);
            if (preview.length > chars)
                preview = preview.substr(0,chars-1) + ' ...';
            $('span#slug').text(preview);
            $('input[name=slug]').val(preview);
        }
        let token = $('meta[name="csrf-token"]').attr('content');
        let gallery = [];
        let queueCounter = 0;
        const uploadDir = '{{getUploadDir()}}';
        Dropzone.autoDiscover = false;
        let myDropzone = new Dropzone("div#dropzone",{
            paramName: "file",
            acceptedFiles: ".jpg,.jpeg,.png,.gif,.webp",
            maxFilesize: {{($uploadOptions['maxSize'] * 0.001)}},
            url: "{{route('api.upload.images')}}",
            uploadMultiple: false,
            parallelUploads: 1,
            maxFiles: {{$uploadOptions['maxCount']}},
            addRemoveLinks: true,
            removedfile: function(file){
                if (file.xhr.response !== undefined){
                    const files = JSON.parse(file.xhr.response).result;
                    const index = gallery.findIndex(function(file, index){
                        if(file.original == files.original)
                            return true;
                    });
                    gallery.splice(index, 1);
                    updateGallery();
                }
                let _ref;
                return (_ref = file.previewElement) != null ? _ref.parentNode.removeChild(file.previewElement) : void 0;
            },
            params: {
                _token: token,
                section: 'games',
            },
            dictDefaultMessage: "تصاویر خود را آپلود کنید",
            dictRemoveFile: "حذف تصویر",
            dictFallbackMessage :"مرورگر شما از قابلیت Drag and Drop پشتیبانی نمیکند",
            dictFileTooBig : "حجم فایل شما بیشتر از حد مجاز است",
            dictInvalidFileType : "فایل وارد شده معتبر نمیباشد",
            dictResponseError : "خطایی از سمت سرور دریافت شد",
            dictCancelUpload : "لغو آپلود",
            dictCancelUploadConfirmation : "آیا شما از لغو آپلود اطمینان دارید ؟",
            dictMaxFilesExceeded : "شما حداکثر تعداد تصویر برای آپلود را استفاده نموده اید"
        });
        myDropzone.on("sending", function(file, xhr, formData) {
            formData.append("gallery", JSON.stringify(gallery));
        });
        myDropzone.on('success', function(file,response) {
            if (response.ok){
                addToGallery(response.result,file);
            }
        });
        myDropzone.on('error',function(file, response){
            $(file.previewElement).find('.dz-error-message span').text(response.result);
        });
        myDropzone.on('complete',function(file){
            if(file.xhr !== undefined){
                const response = JSON.parse(file.xhr.response);
                if (response?.ok){
                    $(file.previewElement).attr('data-target',`#fileModal-${queueCounter}`);
                    $(file.previewElement).attr('data-toggle','modal');
                    $(file.previewElement).attr('data-id',`${queueCounter}`);
                    $(file.previewElement).attr('data-link',`${response.result.original}`);
                    if(queueCounter === 0 && gallery.length === 1)
                        $(file.previewElement).addClass('selected-thumbnail');
                    createModal(response,queueCounter);
                    queueCounter++;
                }
            }
        });
        let oldGallery = $('input[name=gallery]').val()?JSON.parse($('input[name=gallery]').val()):[];
        if (oldGallery.length > 0){
            $.each(oldGallery, function(index, val){
                let response = {ok:true,result:val};
                let mockFile = {
                    name: val.options.originalName,
                    size: val.options.size,
                    xhr:{response:JSON.stringify(response)}
                };
                myDropzone.options.addedfile.call(myDropzone, mockFile);
                myDropzone.options.thumbnail.call(myDropzone, mockFile,  uploadDir + val.dropzone);
                myDropzone.emit("success", mockFile,response);
                myDropzone.emit("complete", mockFile);
            });
        }
        function createModal(response,id){
            $(document.body).append(`<div class="modal" id="fileModal-${id}">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content modal-content-demo">
                <div class="modal-header">
                    <h6 class="modal-title">مشخصات تصویر</h6><button aria-label="بستن" class="close" data-dismiss="modal" type="button"><span aria-hidden="true">×</span></button>
                </div>
                <div class="modal-body">
                <div class="form-group">
                    <img src="${uploadDir + response.result.modal}" class="rounded mx-auto d-block">
                </div>
                <div class="form-group">
                    <label for="link" class="col-form-label">لینک تصویر</label>
                    <input type="text" value="${uploadDir + response.result.original}" class="form-control ltr" onClick="this.select();" readonly>
                </div>
                <div class="form-group">
                    <label for="alt" class="col-form-label">متن جایگزین</label>
                    <input type="text" value="${response.result.options?.alt !== undefined?response.result.options.alt:''}" placeholder="متن جایگزین تصویر را وارد کنید" class="form-control alt">
                </div>
                </div>
                <div class="modal-footer">
                    <button class="btn ripple btn-success" onClick="selectThumb(${id})" type="button">گزینش به عنوان تصویر شاخص</button>
                    <button class="btn ripple btn-primary" onClick="saveFileInfo(${id})" type="button">ذخیره</button>
                    <button class="btn ripple btn-secondary" data-dismiss="modal" type="button">بستن</button>
                </div>
            </div>
        </div>
    </div>`);
        }
        function addToGallery(response,file){
            response.options = {originalName:file.name,size:file.size};
            console.log('here is me');
            gallery.push(response);
            $('input[name=gallery]').val(JSON.stringify(gallery));
        }
        function updateGallery(){
            $('input[name=gallery]').val(JSON.stringify(gallery));
        }
        function array_move(arr, old_index, new_index) {
            if (new_index >= arr.length) {
                let k = new_index - arr.length + 1;
                while (k--) {
                    arr.push(undefined);
                }
            }
            arr.splice(new_index, 0, arr.splice(old_index, 1)[0]);
            return arr;
        };
        function findIndexByLink(link){
            let index = gallery.findIndex(function(obj, index) {
                if(obj.original === link)
                    return true;
            });
            return index;
        }
        function selectThumb(id){
            const link = $(`.dz-success[data-id=${id}]`).attr('data-link');
            const index = findIndexByLink(link);
            gallery = array_move(gallery, index, 0);
            $('.selected-thumbnail').removeClass('selected-thumbnail');
            $(`.dz-success[data-id=${id}]`).addClass('selected-thumbnail');
            updateGallery();
            saveFileInfo(id);
        }
        function saveFileInfo(id){
            const link = $(`.dz-success[data-id=${id}]`).attr('data-link');
            const index = findIndexByLink(link);
            if ($(`#fileModal-${id} .alt`).val() !== ''){
                gallery[index].options.alt = $(`#fileModal-${id} .alt`).val();
            }else {
                if (gallery[index].options.alt !== undefined) {
                    delete gallery[index].options.alt;
                }
            }
            updateGallery();
            $(`#fileModal-${id}`).modal('toggle');
        }
        function validateForm(){
            let err = {message:'',icon:'error'};
            if ($('input[name=title]').val() === ''){
                err.message = 'نام بازی را وارد کنید';
            }else if ($('input[name=slug]').val() === ''){
                err.message = 'لینک بازی را وارد کنید';
            }
            if (err.message !== ''){
                Toast.fire({
                    icon: err.icon,
                    title: err.message,
                });
                event.preventDefault();
                return false;
            }else {
                return true;
            }
        }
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
        @if ($errors->any())
        Toast.fire({
            icon: 'error',
            title: '{{$errors->first()}}'
        })
        @elseif($statusMessage = Session::get('statusMessage'))
        Toast.fire({
            icon: '{{Session::get('statusType')}}',
            title: '{{$statusMessage}}'
        })
        @endif
    </script>
@endsection
