@extends('admin.layouts.master')

@section('title',(isset($edit) && $edit)?'ویرایش پست | '.$post->title:'افزودن پست جدید')
@section('head')
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/dropzone/dropzone.min.css')}}">
    <link rel="stylesheet" href="{{asset('assets/admin/plugins/selectize/selectize.bootstrap4.min.css')}}">
    <link href="{{asset('assets/admin/plugins/select2/css/select2.min.css')}}" rel="stylesheet">
@endsection
@section('content')

<style>
    .rte-autocomplete{
        position: absolute;

        display: block;
        z-index: 1000;
        float: left;
        min-width: 160px;
        padding: 5px 0;
        margin: 2px 0 0;
        list-style: none;
        background-color: #fff;
        border: 1px solid #ccc;
        border: 1px solid rgba(0,0,0,0.2);
        -webkit-border-radius: 6px;
        -moz-border-radius: 6px;
        border-radius: 6px;
        -webkit-box-shadow: 0 5px 10px rgba(0,0,0,0.2);
        -moz-box-shadow: 0 5px 10px rgba(0,0,0,0.2);
        box-shadow: 0 5px 10px rgba(0,0,0,0.2);
        -webkit-background-clip: padding-box;
        -moz-background-clip: padding;
        background-clip: padding-box;
        font-family: "Helvetica Neue",Helvetica,Arial,sans-serif;
        font-size: 14px;
    }

    .rte-autocomplete:before {
        content: '';
        display: inline-block;
        border-left: 7px solid transparent;
        border-right: 7px solid transparent;
        border-bottom: 7px solid #ccc;
        border-bottom-color: rgba(0, 0, 0, 0.2);
        position: absolute;
        top: -7px;
        left: 9px;
    }

    .rte-autocomplete:after {
        content: '';
        display: inline-block;
        border-left: 6px solid transparent;
        border-right: 6px solid transparent;
        border-bottom: 6px solid white;
        position: absolute;
        top: -6px;
        left: 10px;
    }

    .rte-autocomplete > li.loading {
        background: url("https://www.ajaxload.info/cache/FF/FF/FF/00/00/00/1-0.gif") center no-repeat;
        height: 16px;
    }

    .rte-autocomplete > li > a {
        display: block;
        padding: 3px 20px;
        clear: both;
        font-weight: normal;
        line-height: 20px;
        color: #333;
        white-space: nowrap;
        text-decoration: none;
    }

    .rte-autocomplete >li > a:hover, .rte-autocomplete > li > a:focus, .rte-autocomplete:hover > a, .rte-autocomplete:focus > a {
        color: #fff;
        text-decoration: none;
        background-color: #0081c2;
        background-image: -moz-linear-gradient(top,#08c,#0077b3);
        background-image: -webkit-gradient(linear,0 0,0 100%,from(#08c),to(#0077b3));
        background-image: -webkit-linear-gradient(top,#08c,#0077b3);
        background-image: -o-linear-gradient(top,#08c,#0077b3);
        background-image: linear-gradient(to bottom,#08c,#0077b3);
        background-repeat: repeat-x;
        filter: progid:DXImageTransform.Microsoft;
    }

    .rte-autocomplete >.active > a, .rte-autocomplete > .active > a:hover, .rte-autocomplete > .active > a:focus {
        color: #fff;
        text-decoration: none;
        background-color: #0081c2;
        background-image: -moz-linear-gradient(top,#08c,#0077b3);
        background-image: -webkit-gradient(linear,0 0,0 100%,from(#08c),to(#0077b3));
        background-image: -webkit-linear-gradient(top,#08c,#0077b3);
        background-image: -o-linear-gradient(top,#08c,#0077b3);
        background-image: linear-gradient(to bottom,#08c,#0077b3);
        background-repeat: repeat-x;
        outline: 0;
        filter: progid:DXImageTransform.Microsoft;
    }

</style>
    <!-- Main Content-->
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">بلاگ</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item active">بلاگ</li>
                            <li class="breadcrumb-item" aria-current="page">افزودن پست جدید</li>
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
                                    <h6 class="main-content-label mb-1">افزودن پست جدید</h6>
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
                                                        <span class="title">تصاویر</span>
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
                                                        class="main-content-label tx-12 tx-medium text-dark">لینک</label>
                                                    <div
                                                        class="d-flex flex-md-column flex-lg-row justify-content-between">
                                                        <button type="button" onclick="editButton()" id="editLink"
                                                                class="btn btn-sm float-right btn-info">ویرایش
                                                        </button>
                                                        <div class="d-flex mt-md-0 mt-sm-2 ltr">
                                                            <div class="link-preview" ondblclick="editButton()">
                                                                <span class="text-muted ltr float-left text-left">{{route('blog.single','')}}/<span
                                                                        id="slug"></span></span>
                                                            </div>
                                                            <div>
                                                                <input class="form-control input-sm ltr" maxlength="255"
                                                                       style="display:none;margin-top:-3px;"
                                                                       value="{{!empty(old('slug'))?old('slug'):(isset($post)?$post->slug:'')}}"
                                                                       placeholder="لینک"
                                                                       onkeydown="event.keyCode === 13 && editButton()"
                                                                       name="slug" type="text">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="form-group">
                                                    <label
                                                        class="main-content-label tx-12 tx-medium text-dark">محتوا</label>
                                                    <textarea id="editor" class="form-control editor" name="content"
                                                              type="text">{{!empty(old('content'))?old('content'):(isset($post)?$post->content:'')}}</textarea>



                                                    <div class="hatshtag_section  tags  mt-3 ">

                                                        @if(isset($post))
                                                            @foreach($post->user_tags as $user)
                                                                <span class="tag tag-default"
                                                                      style="background-color: #6259ca;font-weight: bold; color: white" >
                                                                    {{$user}}
                                                                    <a href="javascript:void(0)"  data-val="{{$user}}"
                                                                       style="background-color: red;color: white"
                                                                       class="tag-addon remove_user_tag ">

                                                                        <i class="fe fe-x"></i></a>
                                                                    <input name="user_tags[]" type="hidden" value="{{$user}}">
                                                                </span>

                                                            @endforeach
                                                        @endif


                                                    </div>


                                                </div>

                                            </div>

                                            <div id="pictures" class="body tab-pane fade">
                                                <div class="form-group">
                                                    <label class="main-content-label tx-12 tx-medium text-dark">عکس
                                                        ها</label>
                                                    <div id="dropzone" class="dropzone">
                                                    </div>
                                                    <input type="hidden"
                                                           value="{{!empty(old('gallery'))?old('gallery'):(isset($post)?json_encode($post->postPictures):'')}}"
                                                           name="gallery">
                                                </div>
                                            </div>
                                            <div id="features" class="body tab-pane fade">
                                                <div class="form-group">
                                                    <label class="main-content-label tx-12 tx-medium text-dark">برچسب
                                                        ها</label>
                                                    <input class="form-control input-tags" type="text"
                                                           value="{{!empty(old('tags'))?old('tags'):(isset($post)?implode(',',array_column(iterator_to_array($post->tags()->get()),'name')):'')}}"
                                                           name="tags">
                                                </div>
                                                <div class="row">
                                                <div class="form-group col-lg-6 col-md-12">
                                                    <label class="main-content-label tx-12 tx-medium text-dark">توضیحات
                                                        کوتاه</label>
                                                    <textarea class="form-control" name="excerpt" cols="10" rows="4"
                                                              placeholder="بصورت پیشفرض اول محتوای وارد شده به عنوان توضیحات کوتاه قرار میگیرد">{{!empty(old('excerpt'))?old('excerpt'):(isset($post)?$post->excerpt:'')}}</textarea>
                                                </div>
                                                @if(count($categories) > 0)
                                                    <div class="col-lg-6 col-md-12">
                                                        <div class="form-group">
                                                            <label
                                                                class="main-content-label tx-12 tx-medium text-dark">دسته
                                                                بندی ها</label>
                                                            <ul class="categories list-group list-group-flush">
                                                                @foreach($categories as $parent)
                                                                    @foreach($parent as $child)
                                                                        <li class="list-group-item">
                                                                            <label title="{{$child['slug']}}"
                                                                                   class="ckbox text-muted"
                                                                                   style="margin-right: {{$child['depth']*8}}px;"><input
                                                                                    name="categories[]"
                                                                                    value="{{$child['id']}}"
                                                                                    type="checkbox"{{isset($post)?(in_array($child['id'],array_column(iterator_to_array($post->categories()->get()),'id'))?' checked':''):''}}><span>{{$child['name']}}</span></label>
                                                                        </li>
                                                                    @endforeach
                                                                @endforeach
                                                            </ul>
                                                        </div>
                                                    </div>
                                                @endif
                                                    <div class="col-lg-6 col-md-12">
                                                        <div class="form-group">
                                                            <label class="main-content-label tx-12 tx-medium text-dark">انتخاب بازی های مرتبط (اخبار بازی)</label>
                                                            <select class="form-control select2" name="relatedGames[]" multiple="multiple" {{count($games) > 0?'':'disabled'}}>
                                                            @foreach($games as $game)
                                                                <option value="{{$game->id}}" {{isset($edit) && $relatedGames->contains($game->id)?'selected':''}}>
                                                                    {{$game->name}}
                                                                </option>
                                                            @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-lg-4">
                                                        <div class="form-group">
                                                            <div class="form-group">
                                                                <p class="mb-2">بسته شدن  دیدگاه ها  </p>
                                                                <label class="custom-switch">
                                                                    <input type="checkbox" name="active_comments"
                                                                           @if($post->active_comments??0 ==1)
                                                                               checked
                                                                           @endif
                                                                           value="1"
                                                                           class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">فعال</span>
                                                                </label>
                                                            </div>

                                                            <div class="form-group">
                                                                <p class="mb-2">فعال برای اسلایدر</p>
                                                                <label class="custom-switch">
                                                                    <input type="checkbox" name="active_slider"
                                                                           @if( ($post->active_slider ??0 ) == 1)
                                                                               checked
                                                                           @endif
                                                                           value="1"
                                                                           class="custom-switch-input">
                                                                    <span class="custom-switch-indicator"></span>
                                                                    <span class="custom-switch-description">فعال</span>
                                                                </label>
                                                            </div>

                                                        </div>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>
                                        <div class="actions clearfix">
                                            @if(isset($edit) && $edit)
                                                <p class="main-content-label tx-12 tx-medium text-dark">وضعیت فعلی :
                                                    @if($post->publish == 1)
                                                        <span class="text-success">منتشر شده</span>
                                                    @elseif($post->publish == 0)
                                                        <span class="text-info">پیش نویس</span>
                                                    @endif
                                                    @endif
                                                </p>
                                                <div class="form-group d-flex">
                                                    <button type="submit" class="btn btn-primary">ذخیره</button>
                                                    <select name="publish" class="form-control col-md-2 mx-1">
                                                        <option value="1"{{(isset($edit) && $edit && $post->publish == 1)?' selected':''}}>انتشار
                                                        </option>
                                                        <option value="0"{{(isset($edit) && $edit && $post->publish == 0)?' selected':''}}>پیش
                                                            نویس
                                                        </option>
                                                    </select>
                                                    @if(isset($edit) && $edit)
                                                        <button class="btn btn-danger mr-auto" type="submit"
                                                                name="delete"
                                                                onclick="return confirm('آیا از حذف پست مورد نظر اطمینان دارید ؟')">
                                                            حذف
                                                        </button>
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
    <div id="mention"></div>

    <!-- Custom Web Page Scripts -->

    <!-- TinyMCE-->
{{--
    <script src="{{asset('assets/admin/plugins/tinymce/tinymce.min.js')}}"></script>
        <script src="https://cdn.tiny.cloud/1/b1p1ms89evvmkb1tv0dw837gvc3kk3jtdzcakm929zfpqvee/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>
--}}
    <script src="{{asset('assets/js/tinymce/tinymce.min.js')}}"></script>
    <!-- Dropzone Js -->
    <script src="{{asset('assets/admin/plugins/dropzone/dropzone.min.js')}}"></script>
    <!--Selectize Js-->
    <script src="{{asset('assets/admin/plugins/selectize/selectize.js')}}"></script>
    <!--Select2 Js-->
    <script src="{{asset('assets/admin/plugins/select2/js/select2.min.js')}}"></script>
    <script src="{{asset('assets/admin/js/select2.js')}}"></script>

    <script>

        tinymce.init({
            selector: '.editor',
            language: 'fa',
            fontsize_formats: "8pt 10pt 12pt 14pt 18pt 24pt 36pt",
            content_css: `{{asset('assets/admin/plugins/tinymce/content.css')}}`,
            min_height: 500,


            plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount  advlist  print preview code fullscreen insertdatetime   paste help imagetools ',
            toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image media table | align lineheight | numlist bullist indent outdent | emoticons charmap | removeformat | ',


        });



        function searchUsersMention(value, process) {
            let data = { 'username': value };
            $.ajax({
                url: `{{route('api.users.search')}}`,
                type: "GET",
                data: data,
                success: function (response) {
                    if (response.users && response.users.length > 0) {
                        const users = response.users.map(user => ({
                            id: user.id,
                            name: user.displayName,
                            avatar: user.avatar,
                            url: user.url
                        }));
                        process(users); // ارسال نتایج به mention
                    } else {
                        process([]); // اگر کاربری نبود، یک آرایه خالی برگردانید
                    }
                },
                error: function() {
                    process([]); // در صورت خطا، یک آرایه خالی برگردانید
                }
            });
        }
        function setUserContentForMention(elem) {
            const editor = tinymce.activeEditor;
            const name = $(elem).data('name');
            const url = $(elem).data('url');

            if (name && url) {
                // درج لینک کاربر با `@` در ادیتور
                const link = `<a href="${url}" contenteditable="false" class="mention-item">@${name}</a>&nbsp;`;
                editor.insertContent(link);
            }

            // بستن dropdown بعد از انتخاب
            if (editor.$dropdown && editor.$dropdown.is(':visible')) {
                editor.$dropdown.hide();
            }
        }


        changeLink($('input[name=slug]').val());
        function searchUsers(value, tinymceEditor = null) {
            let data = {'username': value};
            $.ajax({
                url: `{{route('api.users.search')}}`,
                type: "GET",
                data: data,
                success: function (response) {
                    let container = $('#mention');
                    if (response.users.length > 0) {
                        let htmlRender = `<ul class="mention-list">`; // تگ <ul> را اینجا باز کردیم

                        response.users.forEach(function (user, index) {
                            htmlRender += `<li data-value='${encodeURIComponent(JSON.stringify(user))}' onclick="setUserContent(this, '${encodeURIComponent(value)}')" tabindex="${index}">
                                        <div class="avatar">
                                            <img src="${user.avatar}">
                                        </div>
                                        <div class="info">
                                            <span class="name">${user.displayName}</span>
                                            <span class="username">${user.username.replace(value, `<b>${value}</b>`)}</span>
                                        </div>
                                        <span class="type">${user.type}</span>
                                    </li>`;
                        });

                        htmlRender += `</ul>`; // تگ <ul> را اینجا بستیم
                        container.html(htmlRender);

                        // موقعیت‌یابی mention-list زیر `#`
                        if (tinymceEditor) {
                            let selectionCoords = tinymceEditor.selection.getRng().getBoundingClientRect();
                            let editorNode = $(tinymceEditor.getContainer());
                            let offset = editorNode.offset();
                            let toolbarHeight = editorNode.find('.tox-editor-header:eq(0)').height();
                            // محاسبه پوزیشن بر اساس محل `#`
                            let top = Math.round( (selectionCoords.top ) + $(window).scrollTop() + 25) + 'px';
                            let left = Math.round(selectionCoords.left + $(window).scrollLeft()) + 'px';

                            console.log("selectionCoords",selectionCoords)
                            console.log("top",top)
                            console.log("left",left)

                            // اعمال استایل به <ul class="mention-list">
                            container.find('.mention-list').css({
                                position: 'absolute',
                                top: top,
                                left: left
                            });

                            if (!container.is(':visible')) {
                                container.show(100);
                            }
                        } else if (!container.is(':visible')) {
                            container.show(100);
                        }
                    } else if (container.is(':visible')) {
                        container.hide(100);
                    }
                },
            });
        }
        function setUserContent(elem,replacement){
            let search = "#"+decodeURIComponent(replacement);
            let data = JSON.parse(decodeURIComponent($(elem).data('value')));
            const editor = tinymce.activeEditor;
            let selection = $(editor.selection.getEnd());
            // let replace = selection.html().replace(search,`<a class="mention" data-username="${data.username}" data-avatar="${data.avatar}" title="${data.username}" href="${data.url}">${data.displayName}</a>`);
            let replace = selection.html().replace(search,``);
            selection.html(replace);
            editor.save();
            let container = $('#mention');
            if(container.is(':visible')){
                container.hide(100);
            }

            $('.hatshtag_section').show();
            var hashTagContent = '';
            if($('.remove_user_tag').length > 0){
                hashTagContent = ', ';
            }
            hashTagContent =`   <span class="tag tag-default"
                                                                      style="background-color: #6259ca;font-weight: bold; color: white" >
                                                                    {{$user}}
            <a href="javascript:void(0)"  data-val="{{$user}}"
                                                                       style="background-color: red;color: white"
                                                                       class="tag-addon remove_user_tag ">

                                                                        <i class="fe fe-x"></i></a>
                                                                    <input name="user_tags[]" type="hidden" value="{{$user}}">
                                                                </span>`;


            hashTagContent = hashTagContent +'<li style="padding: 0px 5px 0px 5px;">' +
                '<span style="color:orangered;font-weight: 300;">'+ data.displayName+'' +
                '</span><a href="javascript:void(0)" class="remove_user_tag" ' +
                'data-val="'+data.username+'"><i class="icon-trash"></i>' +
                '</a><input name="user_tags[]" type="hidden" value="'+data.username+'"></li>';
            $('.hatshtag_section').append(hashTagContent);
        }



        function searchUsersOld(value,tinymceEditor = null){
            let data = {'username': value};
            $.ajax({
                url: `{{route('api.users.search')}}`,
                type: "GET",
                data: data,
                success: function (response){
                    let container = $('#mention');
                    if (response.users.length > 0){
                        let htmlRender = ``;
                        if (tinymceEditor){
                            let editorNode = $(tinymceEditor.getContainer());
                            let offset = editorNode.offset();
                            let toolbarHeight = editorNode.find('.tox-editor-header:eq(0)').height();
                            let bodyEditor = $(tinymceEditor.getBody());
                            let top = Math.round(Math.min(bodyEditor.height() + toolbarHeight, editorNode.height()) + offset.top + 25) + 'px';
                            let right = Math.round($(window).width() - (offset.left + editorNode.outerWidth())) + 20 +'px';


                            editorNode = $(tinymceEditor.getContainer());
                            let selectionCoords = tinymceEditor.selection.getRng().getBoundingClientRect();
                            // محاسبه پوزیشن بر اساس محل `#`
                            top = Math.round(selectionCoords.top + $(window).scrollTop() + 25) + 'px';
                            let left = Math.round(selectionCoords.left + $(window).scrollLeft() - editorNode.offset().left) + 'px';


                            console.log("bodyEditor",bodyEditor)
                            console.log("bodyEditorHeight",bodyEditor.height())
                            console.log("toolbarHeight",toolbarHeight)
                            console.log("getBoundingClientRect",tinymceEditor.selection.getRng().getBoundingClientRect())
                            console.log("selectionCoords",selectionCoords)
                            console.log("top",top)
                            console.log("left",left)
                            console.log("top",top)
                            console.log("right",right)
                            console.log("bodyEditor",bodyEditor)
                            htmlRender += `<ul class="mention-list" style="top:${top};left:${left};">`;
                        }
                        else {
                            htmlRender += `<ul class="mention-list">`;
                        }
                        response.users.forEach(function(user,index){
                            htmlRender += `<li data-value='${encodeURIComponent(JSON.stringify(user))}' onclick="setUserContent(this,'${encodeURIComponent(value)}')" tabindex="${index}">
                                        <div class="avatar">
                                            <img src="${user.avatar}">
                                        </div>
                                        <div class="info">
                                            <span class="name">${user.displayName}</span>
                                            <span class="username">${user.username.replace(value,`<b>${value}</b>`)}</span>
                                        </div>
                                        <span class="type">${user.type}</span>
                                    </li>`;
                        });
                        htmlRender += `</ul>`;
                        container.html(htmlRender);
                        if(!container.is(':visible')){
                            container.show(100);
                        }
                    }else if(container.is(':visible')) {
                        container.hide(100);
                    }
                },
            });
        }

        function setUserContentNew(elem, replacement) {
            let search = "#" + decodeURIComponent(replacement);
            let data = JSON.parse(decodeURIComponent($(elem).data('value')));
            const editor = tinymce.activeEditor;

            // گرفتن متن انتخاب‌شده از مکان `#`
            let selection = editor.selection.getRng().commonAncestorContainer;

            // دریافت HTML و پیدا کردن `#`
            let textContent = $(selection).html();
            if (textContent) {
                // ایجاد لینک با اطلاعات کاربر
                let userLink = `<a class="mention" data-username="${data.username}" data-avatar="${data.avatar}" title="${data.username}" href="${data.url}" style="color:blue; text-decoration:underline;">${data.displayName}</a>`;

                // جایگزین کردن `#` با لینک کاربر
                let updatedText = textContent.replace(search, userLink);

                // جایگزینی متن در `editor`
                $(selection).html(updatedText);
                editor.save();

                // بستن منوی `mention`
                let container = $('#mention');
                if (container.is(':visible')) {
                    container.hide(100);
                }

                // افزودن نام کاربر به `hatshtag_section`
                $('.hatshtag_section').show();
                let hashTagContent = '';
                if ($('.remove_user_tag').length > 0) {
                    hashTagContent = ', ';
                }
                hashTagContent += `<li style="padding: 0px 5px 0px 5px;">
                                <span style="color:orangered;font-weight: 300;">${data.displayName}</span>
                                <a href="javascript:void(0)" class="remove_user_tag" data-val="${data.username}">
                                    <i class="icon-trash"></i>
                                </a>
                                <input name="user_tags[]" type="hidden" value="${data.username}">
                           </li>`;
                $('.hatshtag_section ').append(hashTagContent);
            }
        }

        $(document).on('click', '.remove_user_tag', function() {
            // var item = $(this).attr('data-val');
            // $('input[name="user_tags[]"][value='+item+']').remove();
            // $(this).remove();
            $(this).parent().remove();
        });

        let customLink = {{(isset($edit) && $edit)?'true':'false'}};
        $('input[name=title]').change(function () {
            if (!customLink) {
                changeLink($('input[name=title]').val());
            }
        });
        $('input[name=slug]').change(function () {
            if (!customLink) {
                customLink = !customLink;
            }
        });

        function editButton() {
            event.preventDefault();
            let editLink = $('button#editLink').text();
            if (editLink === "ویرایش") {
                $('span#slug').css('display', 'none');
                $('input[name=slug]').css('display', 'inline-block');
                editLink = $('button#editLink').text("اتمام تغییرات");
            } else {
                changeLink($('input[name=slug]').val());
                $('span#slug').css('display', 'inline-block');
                $('input[name=slug]').css('display', 'none');
                editLink = $('button#editLink').text("ویرایش");
            }
        }

        function changeLink(slug) {
            let preview = slug.toLowerCase().replaceAll(' ', '-').substr(0, 254);
            let chars = Math.floor(window.innerWidth * 0.05222);
            if (preview.length > chars)
                preview = preview.substr(0, chars - 1) + ' ...';
            $('span#slug').text(preview);
            $('input[name=slug]').val(preview);
        }

        let token = $('meta[name="csrf-token"]').attr('content');
        let gallery = [];
        let queueCounter = 0;
        const uploadDir = '{{getUploadDir()}}';
        Dropzone.autoDiscover = false;
        let myDropzone = new Dropzone("div#dropzone", {
            paramName: "file",
            acceptedFiles: ".jpg,.jpeg,.png,.gif,.webp",
            maxFilesize: {{($uploadOptions['maxSize'] * 0.001)}},
            url: "{{route('api.upload.images')}}",
            uploadMultiple: false,
            parallelUploads: 1,
            maxFiles: {{$uploadOptions['maxCount']}},
            addRemoveLinks: true,
            removedfile: function (file) {
                if (file.xhr.response !== undefined) {
                    const files = JSON.parse(file.xhr.response).result;
                    const index = gallery.findIndex(function (file, index) {
                        if (file.original == files.original)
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
                section: 'blog',
            },
            dictDefaultMessage: "تصاویر خود را آپلود کنید",
            dictRemoveFile: "حذف تصویر",
            dictFallbackMessage: "مرورگر شما از قابلیت Drag and Drop پشتیبانی نمیکند",
            dictFileTooBig: "حجم فایل شما بیشتر از حد مجاز است",
            dictInvalidFileType: "فایل وارد شده معتبر نمیباشد",
            dictResponseError: "خطایی از سمت سرور دریافت شد",
            dictCancelUpload: "لغو آپلود",
            dictCancelUploadConfirmation: "آیا شما از لغو آپلود اطمینان دارید ؟",
            dictMaxFilesExceeded: "شما حداکثر تعداد تصویر برای آپلود را استفاده نموده اید"
        });
        myDropzone.on("sending", function (file, xhr, formData) {
            formData.append("gallery", JSON.stringify(gallery));
        });
        myDropzone.on('success', function (file, response) {
            if (response.ok) {
                addToGallery(response.result, file);
            }
        });
        myDropzone.on('error', function (file, response) {
            $(file.previewElement).find('.dz-error-message span').text(response.result);
        });
        myDropzone.on('complete', function (file) {
            if (file.xhr !== undefined) {
                const response = JSON.parse(file.xhr.response);
                if (response?.ok) {
                    $(file.previewElement).attr('data-target', `#fileModal-${queueCounter}`);
                    $(file.previewElement).attr('data-toggle', 'modal');
                    $(file.previewElement).attr('data-id', `${queueCounter}`);
                    $(file.previewElement).attr('data-link', `${response.result.original}`);
                    if (queueCounter === 0 && gallery.length === 1)
                        $(file.previewElement).addClass('selected-thumbnail');
                    createModal(response, queueCounter);
                    queueCounter++;
                }
            }
        });
        let oldGallery = $('input[name=gallery]').val() ? JSON.parse($('input[name=gallery]').val()) : [];
        if (oldGallery.length > 0) {
            $.each(oldGallery, function (index, val) {
                let response = {ok: true, result: val};
                let mockFile = {
                    name: val.options.originalName,
                    size: val.options.size,
                    xhr: {response: JSON.stringify(response)}
                };
                myDropzone.options.addedfile.call(myDropzone, mockFile);
                myDropzone.options.thumbnail.call(myDropzone, mockFile, uploadDir + val.dropzone);
                myDropzone.emit("success", mockFile, response);
                myDropzone.emit("complete", mockFile);
            });
        }

        function createModal(response, id) {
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
                    <input type="text" value="${response.result.options?.alt !== undefined ? response.result.options.alt : ''}" placeholder="متن جایگزین تصویر را وارد کنید" class="form-control alt">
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

        function addToGallery(response, file) {
            response.options = {originalName: file.name, size: file.size};
            gallery.push(response);
            $('input[name=gallery]').val(JSON.stringify(gallery));
        }

        function updateGallery() {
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

        function findIndexByLink(link) {
            let index = gallery.findIndex(function (obj, index) {
                if (obj.original === link)
                    return true;
            });
            return index;
        }

        function selectThumb(id) {
            const link = $(`.dz-success[data-id=${id}]`).attr('data-link');
            const index = findIndexByLink(link);
            gallery = array_move(gallery, index, 0);
            $('.selected-thumbnail').removeClass('selected-thumbnail');
            $(`.dz-success[data-id=${id}]`).addClass('selected-thumbnail');
            updateGallery();
            saveFileInfo(id);
        }

        function saveFileInfo(id) {
            const link = $(`.dz-success[data-id=${id}]`).attr('data-link');
            const index = findIndexByLink(link);
            if ($(`#fileModal-${id} .alt`).val() !== '') {
                gallery[index].options.alt = $(`#fileModal-${id} .alt`).val();
            } else {
                if (gallery[index].options.alt !== undefined) {
                    delete gallery[index].options.alt;
                }
            }
            updateGallery();
            $(`#fileModal-${id}`).modal('toggle');
        }

        function validateForm() {
            let err = {message: '', icon: 'error'};
            if ($('input[name=title]').val() === '') {
                err.message = 'عنوان را وارد کنید';
            } else if ($('input[name=slug]').val() === '') {
                err.message = 'لینک (اسلاگ) را وارد کنید';
            }
            if (err.message !== '') {
                Toast.fire({
                    icon: err.icon,
                    title: err.message,
                });
                event.preventDefault();
                return false;
            } else {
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



        /*
            bottom: 15%;
            right: 3%;
            }
            tinymce.init({
            toolbar: 'formatselect | ' +
            'fontsizeselect | bold italic | forecolor backcolor | alignright aligncenter ' +
            'alignleft alignjustify | outdent indent bullist numlist | ' +
            'anchor link image media | ' +
            'code | undo redo help',
            plugins: [
            'advlist autolink lists link image charmap print preview anchor',
            'searchreplace visualblocks code fullscreen',
            'insertdatetime media table paste help wordcount',
            'image imagetools'
            ],
            menubar: 'insert',
            license_key: 'gpl|b1p1ms89evvmkb1tv0dw837gvc3kk3jtdzcakm929zfpqvee',
            });
        */

    </script>


@endsection
