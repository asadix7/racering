{{--<div class="tab-content tab-forms">--}}


    {{--<div data-tabc="text" data-parent="media_types"--}}
         {{--class="media-type profile__tab-contents-file">--}}
        {{--<form onsubmit="ajaxForm(this)" data-action="new-tweet"--}}
              {{--action="{{route('users.profile.action',$user->username)}}"--}}
              {{--method="POST">--}}
            {{--@csrf--}}
            {{--<input type="hidden" name="type" value="text">--}}
            {{--<input type="text" name="title"--}}
                   {{--placeholder="عنوان خود را اینجا وارد نمایید ..."--}}
                   {{--class="profile__input-text">--}}

             {{--@include("frontend.layouts.tweets.submitTypes.samFiledInEachTweetType")--}}


        {{--</form>--}}
    {{--</div>--}}
    {{--<div data-tabc="audio" data-parent="media_types"--}}
         {{--class="media-type profile__tab-contents-file">--}}
        {{--<form onsubmit="ajaxForm(this)" data-action="new-tweet"--}}
              {{--action="{{route('users.profile.action',$user->username)}}"--}}
              {{--method="POST">--}}
            {{--@csrf--}}
            {{--<input type="hidden" name="type" value="audio">--}}
            {{--<input type="text" name="title"--}}
                   {{--placeholder="عنوان خود را اینجا وارد نمایید ..."--}}
                   {{--class="profile__input-text">--}}
            {{--<input type="hidden" id="audio-media_id" name="media_id">--}}
            {{--@include("frontend.layouts.tweets.submitTypes.samFiledInEachTweetType")--}}

        {{--</form>--}}
        {{--<div class="profile__content-uploader">--}}
            {{--<script type="text/template" id="audio-template">--}}
                {{--<div class="qq-uploader-selector qq-uploader qq-gallery">--}}
                    {{--<div--}}
                            {{--class="qq-total-progress-bar-container-selector qq-total-progress-bar-container">--}}
                        {{--<div role="progressbar" aria-valuenow="0"--}}
                             {{--aria-valuemin="0" aria-valuemax="100"--}}
                             {{--class="qq-total-progress-bar-selector qq-progress-bar qq-total-progress-bar"></div>--}}
                    {{--</div>--}}
                    {{--<div--}}
                            {{--class="qq-upload-drop-area-selector qq-upload-drop-area"--}}
                            {{--qq-hide-dropzone>--}}
                        {{--<span class="qq-upload-drop-area-text-selector"></span>--}}
                    {{--</div>--}}
                    {{--<ul class="qq-upload-list-selector qq-upload-list"--}}
                        {{--role="region" aria-live="polite"--}}
                        {{--aria-relevant="additions removals">--}}
                        {{--<li>--}}
                                                                        {{--<span role="status"--}}
                                                                              {{--class="qq-upload-status-text-selector qq-upload-status-text"></span>--}}
                            {{--<div--}}
                                    {{--class="qq-progress-bar-container-selector qq-progress-bar-container">--}}
                                {{--<div role="progressbar" aria-valuenow="0"--}}
                                     {{--aria-valuemin="0"--}}
                                     {{--aria-valuemax="100"--}}
                                     {{--class="qq-progress-bar-selector qq-progress-bar"></div>--}}
                            {{--</div>--}}
                            {{--<span--}}
                                    {{--class="qq-upload-spinner-selector qq-upload-spinner"></span>--}}
                            {{--<div class="qq-thumbnail-wrapper">--}}
                                {{--<img class="qq-thumbnail-selector"--}}
                                     {{--qq-max-size="120" qq-server-scale>--}}
                            {{--</div>--}}
                            {{--<button type="button"--}}
                                    {{--class="qq-upload-retry-selector qq-upload-retry">--}}
                                                                            {{--<span class="qq-btn qq-retry-icon"--}}
                                                                                  {{--aria-label="Retry"></span>--}}
                                {{--<i class="icon-retry"></i>--}}
                            {{--</button>--}}
                            {{--<div class="qq-file-info">--}}
                                {{--<div class="qq-file-name">--}}
                                    {{--<div class="profile__file-name">--}}
                                        {{--<em>فایل انتخاب شده</em>--}}
                                        {{--<span--}}
                                                {{--class="qq-upload-file-selector qq-upload-file"></span>--}}
                                    {{--</div>--}}
                                {{--</div>--}}
                            {{--</div>--}}
                        {{--</li>--}}
                    {{--</ul>--}}
                    {{--<div class="qq-upload-button-selector qq-upload-button">--}}
                        {{--<div class="has">--}}
                            {{--<div class="profile__format-part-ttl">--}}
                                {{--<i class="icon-cloud-download"></i>--}}
                                {{--<span>فایل خود را اینجا رها کنید و یا کلیک کنید برای انتخاب</span>--}}
                            {{--</div>--}}
                            {{--<div class="profile__format-part">--}}
                                {{--<div class="profile__permitted-volume">--}}
                                    {{--<em>مگابایت</em>--}}
                                    {{--<b>{{round((int)@$fileTerms['audio']['max']/1024)}}</b>--}}
                                    {{--<span>حجم مجاز</span>--}}
                                {{--</div>--}}
                                {{--<div class="profile__format">--}}
                                    {{--<em>{{strtoupper(implode(' , ',(array)@$fileTerms['audio']['mimes']))}}</em>--}}
                                    {{--<span>فرمت های مجاز</span>--}}
                                {{--</div>--}}
                            {{--</div>--}}
                        {{--</div>--}}
                    {{--</div>--}}
                    {{--<div class="qq-progress-bar-container-selector">--}}
                        {{--<div role="progressbar" aria-valuenow="0"--}}
                             {{--aria-valuemin="0" aria-valuemax="100"--}}
                             {{--class="qq-progress-bar-selector qq-progress-bar"></div>--}}
                    {{--</div>--}}
                {{--</div>--}}
            {{--</script>--}}
            {{--<div class="audio-uploader"--}}
                 {{--data-mimes="{{implode(',',(array)@$fileTerms['audio']['mimes'])}}"--}}
                 {{--data-size="{{round((int)@$fileTerms['audio']['max'])}}"--}}
                 {{--data-action="{{route('users.profile.action',$user->username)}}">--}}

            {{--</div>--}}
        {{--</div>--}}
    {{--</div>--}}

    {{--<div data-tabc="video" data-parent="media_types"--}}
         {{--class="media-type profile__tab-contents-file">--}}
        {{--<form onsubmit="ajaxForm(this)" data-action="new-tweet"--}}
              {{--action="{{route('users.profile.action',$user->username)}}"--}}
              {{--method="POST">--}}
            {{--@csrf--}}
            {{--<input type="hidden" name="type" value="video">--}}
            {{--<input type="text" name="title"--}}
                   {{--placeholder="عنوان خود را اینجا وارد نمایید ..."--}}
                   {{--class="profile__input-text">--}}
            {{--<input type="hidden"  id="video-media_id"  name="media_id">--}}

            {{--@include("frontend.layouts.tweets.submitTypes.samFiledInEachTweetType")--}}

        {{--</form>--}}
        {{--<div class="profile__content-uploader">--}}
            {{--<script type="text/template" id="video-template">--}}
                {{--<div class="qq-uploader-selector qq-uploader qq-gallery">--}}
                    {{--<div--}}
                            {{--class="qq-total-progress-bar-container-selector qq-total-progress-bar-container">--}}
                        {{--<div role="progressbar" aria-valuenow="0"--}}
                             {{--aria-valuemin="0" aria-valuemax="100"--}}
                             {{--class="qq-total-progress-bar-selector qq-progress-bar qq-total-progress-bar"></div>--}}
                    {{--</div>--}}
                    {{--<div--}}
                            {{--class="qq-upload-drop-area-selector qq-upload-drop-area"--}}
                            {{--qq-hide-dropzone>--}}
                        {{--<span class="qq-upload-drop-area-text-selector"></span>--}}
                    {{--</div>--}}
                    {{--<ul class="qq-upload-list-selector qq-upload-list"--}}
                        {{--role="region" aria-live="polite"--}}
                        {{--aria-relevant="additions removals">--}}
                        {{--<li>--}}
                                                                        {{--<span role="status"--}}
                                                                              {{--class="qq-upload-status-text-selector qq-upload-status-text"></span>--}}
                            {{--<div--}}
                                    {{--class="qq-progress-bar-container-selector qq-progress-bar-container">--}}
                                {{--<div role="progressbar" aria-valuenow="0"--}}
                                     {{--aria-valuemin="0"--}}
                                     {{--aria-valuemax="100"--}}
                                     {{--class="qq-progress-bar-selector qq-progress-bar"></div>--}}
                            {{--</div>--}}
                            {{--<span--}}
                                    {{--class="qq-upload-spinner-selector qq-upload-spinner"></span>--}}
                            {{--<div class="qq-thumbnail-wrapper">--}}
                                {{--<img class="qq-thumbnail-selector"--}}
                                     {{--qq-max-size="120" qq-server-scale>--}}
                            {{--</div>--}}
                            {{--<button type="button"--}}
                                    {{--class="qq-upload-retry-selector qq-upload-retry">--}}
                                                                            {{--<span class="qq-btn qq-retry-icon"--}}
                                                                                  {{--aria-label="Retry"></span>--}}
                                {{--<i class="icon-retry"></i>--}}
                            {{--</button>--}}
                            {{--<div class="qq-file-info">--}}
                                {{--<div class="qq-file-name">--}}
                                    {{--<div class="profile__file-name">--}}
                                        {{--<em>فایل انتخاب شده</em>--}}
                                        {{--<span--}}
                                                {{--class="qq-upload-file-selector qq-upload-file"></span>--}}
                                    {{--</div>--}}
                                {{--</div>--}}
                            {{--</div>--}}
                        {{--</li>--}}
                    {{--</ul>--}}
                    {{--<div class="qq-upload-button-selector qq-upload-button">--}}
                        {{--<div class="has">--}}
                            {{--<div class="profile__format-part-ttl">--}}
                                {{--<i class="icon-cloud-download"></i>--}}
                                {{--<span>فایل خود را اینجا رها کنید و یا کلیک کنید برای انتخاب</span>--}}
                            {{--</div>--}}
                            {{--<div class="profile__format-part">--}}
                                {{--<div class="profile__permitted-volume">--}}
                                    {{--<em>مگابایت</em>--}}
                                    {{--<b>{{round((int)@$fileTerms['video']['max']/1024)}}</b>--}}
                                    {{--<span>حجم مجاز</span>--}}
                                {{--</div>--}}
                                {{--<div class="profile__format">--}}
                                    {{--<em>{{strtoupper(implode(' , ',(array)@$fileTerms['video']['mimes']))}}</em>--}}
                                    {{--<span>فرمت های مجاز</span>--}}
                                {{--</div>--}}
                            {{--</div>--}}
                        {{--</div>--}}
                    {{--</div>--}}
                    {{--<div class="qq-progress-bar-container-selector">--}}
                        {{--<div role="progressbar" aria-valuenow="0"--}}
                             {{--aria-valuemin="0" aria-valuemax="100"--}}
                             {{--class="qq-progress-bar-selector qq-progress-bar"></div>--}}
                    {{--</div>--}}
                {{--</div>--}}
            {{--</script>--}}
            {{--<div class="video-uploader"--}}
                 {{--data-mimes="{{implode(',',(array)@$fileTerms['video']['mimes'])}}"--}}
                 {{--data-size="{{round((int)@$fileTerms['video']['max'])}}"--}}
                 {{--data-action="{{route('users.profile.action',$user->username)}}"></div>--}}
        {{--</div>--}}
    {{--</div>--}}
    {{--<div data-tabc="photo" data-parent="media_types"--}}
         {{--class="media-type profile__tab-contents-file">--}}
        {{--<form onsubmit="ajaxForm(this)" data-action="new-tweet"--}}
              {{--action="{{route('users.profile.action',$user->username)}}"--}}
              {{--method="POST">--}}
                {{--@csrf--}}
                {{--<input type="hidden" name="type" value="photo">--}}
                {{--<input type="text" name="title"--}}
                       {{--placeholder="عنوان خود را اینجا وارد نمایید ..."--}}
                       {{--class="profile__input-text">--}}
                {{--<input type="hidden" id="photo-media_id" name="media_id">--}}
               {{--@include("frontend.layouts.tweets.submitTypes.samFiledInEachTweetType")--}}


        {{--</form>--}}



        {{--<div class="profile__content-uploader">--}}
            {{--<script type="text/template" id="photo-template">--}}
                {{--<div class="qq-uploader-selector qq-uploader qq-gallery">--}}
                    {{--<div--}}
                            {{--class="qq-total-progress-bar-container-selector qq-total-progress-bar-container">--}}
                        {{--<div role="progressbar" aria-valuenow="0"--}}
                             {{--aria-valuemin="0" aria-valuemax="100"--}}
                             {{--class="qq-total-progress-bar-selector qq-progress-bar qq-total-progress-bar"></div>--}}
                    {{--</div>--}}
                    {{--<div--}}
                            {{--class="qq-upload-drop-area-selector qq-upload-drop-area"--}}
                            {{--qq-hide-dropzone>--}}
                        {{--<span class="qq-upload-drop-area-text-selector"></span>--}}
                    {{--</div>--}}
                    {{--<ul class="qq-upload-list-selector qq-upload-list"--}}
                        {{--role="region" aria-live="polite"--}}
                        {{--aria-relevant="additions removals">--}}
                        {{--<li>--}}
                                                                        {{--<span role="status"--}}
                                                                              {{--class="qq-upload-status-text-selector qq-upload-status-text"></span>--}}
                            {{--<div--}}
                                    {{--class="qq-progress-bar-container-selector qq-progress-bar-container">--}}
                                {{--<div role="progressbar" aria-valuenow="0"--}}
                                     {{--aria-valuemin="0"--}}
                                     {{--aria-valuemax="100"--}}
                                     {{--class="qq-progress-bar-selector qq-progress-bar"></div>--}}
                            {{--</div>--}}
                            {{--<span--}}
                                    {{--class="qq-upload-spinner-selector qq-upload-spinner"></span>--}}
                            {{--<div class="qq-thumbnail-wrapper">--}}
                                {{--<img class="qq-thumbnail-selector"--}}
                                     {{--qq-max-size="120" qq-server-scale>--}}
                            {{--</div>--}}
                            {{--<button type="button"--}}
                                    {{--class="qq-upload-retry-selector qq-upload-retry">--}}
                                                                            {{--<span class="qq-btn qq-retry-icon"--}}
                                                                                  {{--aria-label="Retry"></span>--}}
                                {{--<i class="icon-retry"></i>--}}
                            {{--</button>--}}
                            {{--<div class="qq-file-info">--}}
                                {{--<div class="qq-file-name">--}}
                                    {{--<div class="profile__file-name">--}}
                                        {{--<em>فایل انتخاب شده</em>--}}
                                        {{--<span--}}
                                                {{--class="qq-upload-file-selector qq-upload-file"></span>--}}
                                    {{--</div>--}}
                                {{--</div>--}}
                            {{--</div>--}}
                        {{--</li>--}}
                    {{--</ul>--}}
                    {{--<div class="qq-upload-button-selector qq-upload-button">--}}
                        {{--<div class="has">--}}
                            {{--<div class="profile__format-part-ttl">--}}
                                {{--<i class="icon-cloud-download"></i>--}}
                                {{--<span>فایل خود را اینجا رها کنید و یا کلیک کنید برای انتخاب</span>--}}
                            {{--</div>--}}
                            {{--<div class="profile__format-part">--}}
                                {{--<div class="profile__permitted-volume">--}}
                                    {{--<em>مگابایت</em>--}}
                                    {{--<b>{{round((int)@$fileTerms['photo']['max']/1024)}}</b>--}}
                                    {{--<span>حجم مجاز</span>--}}
                                {{--</div>--}}
                                {{--<div class="profile__format">--}}
                                    {{--<em>{{strtoupper(implode(' , ',(array)@$fileTerms['photo']['mimes']))}}</em>--}}
                                    {{--<span>فرمت های مجاز</span>--}}
                                {{--</div>--}}
                            {{--</div>--}}
                        {{--</div>--}}
                    {{--</div>--}}
                    {{--<div class="qq-progress-bar-container-selector">--}}
                        {{--<div role="progressbar" aria-valuenow="0"--}}
                             {{--aria-valuemin="0" aria-valuemax="100"--}}
                             {{--class="qq-progress-bar-selector qq-progress-bar"></div>--}}
                    {{--</div>--}}
                {{--</div>--}}
            {{--</script>--}}
            {{--<div class="photo-uploader"--}}
                 {{--data-mimes="{{implode(',',(array)@$fileTerms['photo']['mimes'])}}"--}}
                 {{--data-size="{{round((int)@$fileTerms['photo']['max'])}}"--}}
                 {{--data-action="{{route('users.profile.action',$user->username)}}"></div>--}}


        {{--</div>--}}




    {{--</div>--}}


{{--</div>--}}




{{--@section('customScript')--}}

    {{--<script>--}}
        {{--tinymce.init({--}}
            {{--selector: '.mytextarea',--}}
            {{--height: 260,--}}
            {{--directionality: "rtl",--}}
            {{--plugins: 'link lists code',--}}
            {{--toolbar: 'bold italic underline | alignleft aligncenter alignright | link unlink | numlist bullist',--}}
            {{--valid_elements: 'p,b,i,strong,em,a[href|target=_blank],ul,ol,li', // فقط عناصر مجاز--}}
            {{--valid_styles: {--}}
                {{--'*': 'color,text-align'  // فقط استایل‌های مجاز--}}
            {{--},--}}
            {{--setup: function (editor) {--}}
                {{--editor.on('change', function () {--}}
                    {{--editor.save();--}}
                {{--});--}}
            {{--}--}}
        {{--});--}}


        {{--let typingTimer;--}}
        {{--let doneTypingInterval = 400;--}}
        {{--$(document).on('keyup', ".userInput-tags", function () {--}}
            {{--clearTimeout(typingTimer);--}}

            {{--let text_pro = $(this).val();--}}

            {{--if (text_pro.length < 3) {--}}
                {{--return; // جلوگیری از ارسال درخواست اگر طول متن کمتر از 3 کاراکتر است--}}
            {{--}--}}

            {{--typingTimer = setTimeout(() => {--}}
                {{--let container = $(this).parent(".hatshtag_section").find(".mention");--}}

                {{--searchUsersTag(text_pro, container);--}}

                {{--let offset = $(this).offset();--}}
                {{--let top = offset.top + $(this).outerHeight();--}}
                {{--let left = offset.left;--}}

                {{--container.find('.mention-list').css({--}}
                    {{--position: 'absolute',--}}
                    {{--top: top,--}}
                    {{--left: left,--}}
                    {{--display: 'block'--}}
                {{--});--}}
            {{--}, doneTypingInterval);--}}
        {{--}).on('keydown', function () {--}}
            {{--clearTimeout(typingTimer);--}}
        {{--});--}}

        {{--function searchUsersTag(value, container) {--}}
            {{--let data = { 'username': value };--}}
            {{--$.ajax({--}}
                {{--url: `{{route('api.users.search')}}`,--}}
                {{--type: "GET",--}}
                {{--data: data,--}}
                {{--success: function (response) {--}}

                    {{--if (response.users.length > 0) {--}}
                        {{--htmlRender = '';--}}
                        {{--response.users.map((user, index) => {--}}
                            {{--htmlRender += `<li data-value='${encodeURIComponent(JSON.stringify(user))}' onclick="setUserUserContent(this,'${encodeURIComponent(value)}')" tabindex="${index}">--}}
                                {{--<div class="avatar">--}}
                                    {{--<img src="${user.avatar}" alt="${user.displayName}">--}}
                                {{--</div>--}}
                                {{--<div class="info">--}}
                                    {{--<span class="name">${user.displayName}</span>--}}
                                    {{--<span class="username">${user.username.replace(value, `<b>${value}</b>`)}</span>--}}
                                {{--</div>--}}
                                {{--<span class="type">${user.type}</span>--}}
                            {{--</li>`;--}}
                        {{--});--}}



                        {{--container.html(`<ul class="mention-list">${htmlRender}</ul>`);--}}

                        {{--if (!container.is(':visible')) {--}}
                            {{--container.show(100);--}}
                        {{--}--}}
                    {{--}--}}
                    {{--else if (container.is(':visible')) {--}}
                        {{--container.hide(100);--}}
                    {{--}--}}
                {{--},--}}
            {{--});--}}
        {{--}--}}

        {{--function setUserUserContent(elem, replacement) {--}}
            {{--let search = "@" + decodeURIComponent(replacement);--}}
            {{--let data = JSON.parse(decodeURIComponent($(elem).data('value')));--}}

            {{--if (!data || !data.displayName || !data.username) {--}}
                {{--console.error('Data format is incorrect:', data);--}}
                {{--return;--}}
            {{--}--}}

            {{--if ($(elem).closest('.mention').is(':visible')) {--}}
                {{--$(elem).closest('.mention').hide(100);--}}
            {{--}--}}

            {{--$('.hatshtag_section').show();--}}
            {{--var hashTagContent = '';--}}
            {{--if ($('.remove_user_tag').length > 0) {--}}
                {{--hashTagContent = ', ';--}}
            {{--}--}}
            {{--hashTagContent += `--}}
        {{--<span class="tag tag-default"--}}
            {{--style="background-color: #6259ca;    margin-bottom: 8px;--}}
            {{--font-weight: bold; color: white">--}}
            {{--${data.displayName}--}}
            {{--<a href="javascript:void(0)" data-val="${data.username}"--}}
                {{--style="background-color: red; color: white;margin-right: 7px;"--}}
                {{--class="tag-addon remove_user_tag">--}}
                {{--<i class="icon-remove-circle"></i>--}}
            {{--</a>--}}
            {{--<input name="user_tags[]" type="hidden" value="${data.username}">--}}
        {{--</span>`;--}}

            {{--$('.hatshtag_section').append(hashTagContent);--}}
            {{--$('.userInput-tags').val("");--}}
        {{--}--}}


        {{--$(document).on('click', '.remove_user_tag', function() {--}}

            {{--$(this).parent().remove();--}}
        {{--});--}}



        {{--//Media Uploader--}}
        {{--$(".audio-uploader, .video-uploader, .photo-uploader").each(function () {--}}
            {{--const uploaderType = $(this).attr("class").split("-")[0]; // audio, video, or photo--}}
            {{--const form = $(this).closest("form"); // پیدا کردن فرم مربوطه--}}
            {{--const media_Input = $(`#${uploaderType}-media_id`);--}}

            {{--$(this).fineUploader({--}}
                {{--autoUpload: true,--}}
                {{--multiple: false,--}}
                {{--template: `${uploaderType}-template`,--}}
                {{--debug: false,--}}

                {{--classes: {--}}
                    {{--success: 'alert alert-success',--}}
                    {{--fail: 'alert alert-error'--}}
                {{--},--}}
                {{--validation: {--}}
                    {{--allowedExtensions: $(this).attr('data-mimes').split(','),--}}
                    {{--sizeLimit : ($(this).attr('data-size') * 1000),--}}
                {{--},--}}
                {{--request: {--}}
                    {{--endpoint: $(this).attr('data-action'),--}}
                    {{--method: 'POST',--}}
                    {{--inputName: uploaderType,--}}
                    {{--params: {--}}
                        {{--_token: token,--}}
                        {{--action: "upload-tweet-media",--}}
                        {{--type: uploaderType,--}}
                    {{--},--}}
                {{--},--}}
                {{--callbacks: {--}}
                    {{--onUpload: function () {--}}
                        {{--showLoader();--}}
                    {{--},--}}
                    {{--onComplete: function (id, name, response) {--}}
                        {{--if (response.success) {--}}
                            {{--// تنظیم media_id در فرم--}}
                            {{--media_Input.val(response.id);--}}
                        {{--}--}}

                     {{--closeLoader();--}}

                    {{--},--}}
                    {{--onError: function (id, name, reason, xhr) {--}}
                        {{--closeLoader();--}}
                        {{--Swal.fire({--}}
                            {{--title: "خطا",--}}
                            {{--text: reason || "خطای ناشناخته‌ای رخ داده است!",--}}
                            {{--icon: "error",--}}
                            {{--confirmButtonText: "باشه"--}}
                        {{--});--}}
                    {{--},--}}
                    {{--onValidate: function (data) {--}}

                        {{--if (data.size && data.size > this._options.validation.sizeLimit) {--}}
                            {{--Swal.fire({--}}
                                {{--title: "خطا",--}}
                                {{--text: "حجم فایل بیش از حد مجاز است!",--}}
                                {{--icon: "error",--}}
                                {{--confirmButtonText: "باشه"--}}
                            {{--});--}}
                            {{--return false;--}}
                        {{--}--}}
                        {{--if (!this._options.validation.allowedExtensions.includes(data.name.split('.').pop().toLowerCase())) {--}}
                            {{--Swal.fire({--}}
                                {{--title: "خطا",--}}
                                {{--text: "فرمت فایل پشتیبانی نمی‌شود!",--}}
                                {{--icon: "error",--}}
                                {{--confirmButtonText: "باشه"--}}
                            {{--});--}}
                            {{--return false;--}}
                        {{--}--}}
                        {{--return true;--}}
                    {{--}--}}
                {{--}--}}
            {{--});--}}
        {{--});--}}



    {{--</script>--}}

{{--@endsection--}}



