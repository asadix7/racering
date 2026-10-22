@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title','تیکت ها')
@section('head')
    <link href="{{asset('assets/admin/plugins/filepond/filepond.min.css')}}" rel="stylesheet">
    <link href="{{asset('assets/admin/plugins/filepond/filepond-plugin-image-preview.min.css')}}" rel="stylesheet">
    <style>
        .tox-tinymce{
            direction: rtl !important;
            border: none !important;
        }
    </style>
@endsection
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">تیکت ها</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">تیکت ها</li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                <!-- Row -->
                <div class="row row-sm">

                    <div class="col-sm-12 col-md-12 col-lg-7 col-xl-12">
                        <div class="card custom-card">
                            <div class="main-content-app pt-0">
                                <div class="main-content-body main-content-body-chat">
                                    <div class="message-box pt-5 pb-4"
                                         style="display: flex;align-items: center;justify-content: center;height:100%;">
                                        <h3 class="text-dark font-weight-light tx-24">تیکتی را برای <span
                                                    class="text-success font-weight-bold">پاسخگویی</span> انتخاب کنید ...
                                        </h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- End Row -->

            </div>
        </div>
    </div>
    <!-- End Main Content-->
    <script src="{{asset('assets/js/tinymce/tinymce.min.js')}}"></script>

    <!-- Custom Web Page Scripts -->

    <!-- FilePond Js -->
    <script src="{{asset('assets/admin/plugins/filepond/filepond.min.js')}}"></script>
    <script src="{{asset('assets/admin/plugins/filepond/filepond-plugin-image-preview.min.js')}}"></script>
    <script src="{{asset('assets/admin/plugins/filepond/filepond-plugin-file-validate-type.min.js')}}"></script>
    <script src="{{asset('assets/admin/plugins/filepond/filepond-plugin-file-validate-size.min.js')}}"></script>
    <script src="{{asset('assets/admin/plugins/filepond/filepond.jquery.js')}}"></script>

    <script>

        $(document).on('change','#ticket_status',function (){
            let status_id = $(this).val();
            if(status_id==0){
                $('.ticket').show();
            }else{
                $('.ticket').hide();
                $('.status_'+status_id).show();
            }


        });



        @if ($statusMessage = Session::get('statusMessage'))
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
        }).fire({
            icon: '{{Session::get('statusType')}}',
            title: '{{$statusMessage}}'
        })
        @endif

        let textareaLineHeight = 25; //textMessage Textarea Line Height
        $(document).ready(function () {

            const ticket_id = {{$ticketID}};
            if (ticket_id) {
                showTicket(ticket_id);
            }
        $(document).on('click', function(e) {
                if($(e.target).parents('.attach-btn').length){
                    $('.pond-container').fadeToggle(200);
                }else if (!$(e.target).parents('.pond-container').length) {
                    $('.pond-container').fadeOut(200);
                }
            }).on('FilePond:addfile','.my-pond',function(e){
                $('input[name=filepond]').attr('name','attachments[]');
                if(e.detail.file.status === 2){
                    attachmentCount("increment");
                }
            }).on('FilePond:removefile','.my-pond',function(e){
                if(e.detail.file.status === 2){
                    attachmentCount("decrement");
                }
            });
        });

        let pagination = {};

        let sendMessageQueue = false;

        let ticketStatus = {
            1: {
                text: 'در انتظار پاسخ',
                icon: `<i class="fas fa-check"></i>`,
                color: '#0dcaf0',
            },
            2: {
                text: 'پاسخ داده شده',
                icon: '<i class="fas fa-check-double"></i>',
                color: '#20c997',
            },
            3: {
                text: 'در حال بررسی',
                icon: '<i class="fe fe-clock"></i>',
                color: '#ffc107',
            },
            4: {
                text: 'بسته شده',
                icon: '<i class="fe fe-lock"></i>',
                color: '#777',
            }
        }

        function editMessage(ticket_id, message_id, text) {
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                ticket_id: ticket_id,
                message_id: message_id,
                text: text
            };
            $.ajax({
                url: `{{route('admin.tickets.editMessage')}}`,
                type: "POST",
                data: data,
                success: function (response) {
                    if (response.ok) {
                        Swal.fire(
                            'انجام شد',
                            response.msg,
                            'success'
                        )
                        $(`.media[data-id=${message_id}]`).data('value',{text: escape(response.result.text),attachments: response.result.attachments});
                        $(`.media[data-id=${message_id}] .main-msg-wrapper`).html(response.result.text);
                    } else {
                        Swal.fire(
                            'خطا',
                            response.msg,
                            'error'
                        )
                    }
                },
                error: function () {
                    Swal.fire(
                        'خطا',
                        'مشکلی در برقراری ارتباط با وب سرویس پیش آمد',
                        'error'
                    )
                }
            });
        }
        function searchTicket(value){
            event.preventDefault();
            let element = $('.ticketList.active');
            element.attr('data-search',escape(value));
            element.find('.ticket').remove();
            $(`#${element.attr('id')} .more p`).text('در حال بارگذاری ...');
            ticketList(`#${element.attr('id')}`, element.attr('data-category'),value,true);
        }
        function attachmentCount(action){
            let actionBtn = $('a.attach-btn');
            let count = actionBtn.data('count');
            if(action === "increment"){
                count++;
            }else if(action === "decrement"){
                count--;
            }
            actionBtn.data('count',count);
            if(count > 0){
                actionBtn.append(`<span class="bg-danger text-white tx-10 border border-light">${count}</span>`);
            }else {
                actionBtn.children('span').remove();
            }
        }
        function deleteMessage(ticket_id, message_id) {
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                ticket_id: ticket_id,
                message_id: message_id
            };
            $.ajax({
                url: `{{route('admin.tickets.deleteMessage')}}`,
                type: "POST",
                data: data,
                success: function (response) {
                    if (response.ok) {
                        Swal.fire(
                            'حذف شد',
                            response.msg,
                            'success'
                        )
                        $(`.media[data-id=${message_id}]`).remove();
                    } else {
                        Swal.fire(
                            'خطا',
                            response.msg,
                            'error'
                        )
                    }
                },
                error: function () {
                    Swal.fire(
                        'خطا',
                        'مشکلی در برقراری ارتباط با وب سرویس پیش آمد',
                        'error'
                    )
                }
            });
        }
        function pushMessage(message, append = true, creator = {id: 0}) {
            let result = `<div class="media ${creator.id === message.user.id ? 'flex-row-reverse' : ''}" data-ticket="${message.ticket_id}" data-id="${message.id}" data-value='${JSON.stringify({text: escape(message.content.text),attachments: message.content.attachments})}'>
                                <div class="main-img-user online">
                                    <a href="${message.user.url}" title="${message.user.displayName}"><img src="${message.user.avatar}"></a>
                                </div>
                                <div class="media-body mr-3">`;
            // text Message
            result += `<div class="main-msg-wrapper">${message.content.text}</div>`;

            // File Attachments
            if(typeof (message.content.attachments) !== 'undefined'){
                result += `<div class="pd-2 rounded" style="background: #f4fbfd;">`;
                message.content.attachments.forEach(file => {
                    if(file['type'] === 'photo'){
                        result += `<a title="${file['name']}" href="{{getUploadDir()}}${file['path']}"><img class="wd-150 mb-1" src="{{getUploadDir()}}${file['path']}"></a>`;
                    }else if(file['type'] === 'audio'){
                        result += `<a title="${file['name']}" class="px-1" href="{{getUploadDir()}}${file['path']}"><i class="text-orange tx-13 fas fa-play"></i><span class="tx-11 btn-link p-1">پیوست ${file['name']}</span></a>`;
                    }else {
                        result += `<a title="${file['name']}" class="px-1" href="{{getUploadDir()}}${file['path']}"><i class="text-info tx-13 fas fa-paperclip"></i><span class="tx-11 btn-link p-1">پیوست ${file['name']}</span></a>`;
                    }
                });
                result += `</div>`;
            }

            // Time and Action Buttons
            result += `<div>
                            <span class="createdAt">${message.created_at}</span>
                            <a class="actionButtons editMessage"><i class="far fa-edit"></i></a>
                            <a class="actionButtons deleteMessage"><i class="far fa-trash-alt"></i></a>
                        </div>`;

            result += `</div></div>`;
            if (append) {
                $(`#ChatBody .content-inner`).append(result);
                return true;
            } else {
                return result;
            }
        }
        function showTicket(ticket_id = null) {
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                ticket_id: ticket_id
            };
            $.ajax({
                url: `{{route('admin.tickets.messages')}}`,
                type: "POST",
                data: data,
                success: function (response) {
                    let info = response.info;
                    let creator = info.creator;

                    if (response.ok) {
                        let messages = '';
                        let lastTimeAgo = '';

                        response.messages.forEach(message => {
                            if (lastTimeAgo !== message.timeAgo) {
                                messages += `<label class="main-chat-time"><span>${message.timeAgo}</span></label>`;
                                lastTimeAgo = message.timeAgo;
                            }
                            messages += pushMessage(message, false, creator);
                        });

                        $('.main-content-body').html(`
                                  <div class="main-chat-header pt-3">
                                        <div class="main-img-user online"><a href="${creator.url}"><img alt="${creator.displayName}" src="${creator.avatar}"></a></div>
                                        <div class="main-chat-msg-name">
                                            <a href="${creator.url}"><h6>${creator.displayName}</h6></a>
                                            <span class="dot-label ${creator.is_online ? 'bg-success' : 'bg-light'}"></span>
                                            <small class="ml-3">${creator.is_online ? 'آنلاین' : 'آفلاین'}</small>
                                            ${info.competition?`
<a class="tx-12 mx-1" href="${info.competition.url}" data-toggle="tooltip" target="_blank" title="${info.competition.title}">مشاهده مسابقه ضمیمه شده</a>
<span class="tx-10 px-1">|</span>
<a class="tx-12 mx-1" href="${info.competition.manageUrl}" data-toggle="tooltip" target="_blank" title="${info.competition.title}">صفحه مدیریت مسابقه</a>
`:``}

                                        </div>
                                        <nav class="nav">
                                            <a class="setStatus nav-link ${info.status.id === 3?'text-success active':''}" data-toggle="tooltip" onclick="setStatus(${info.ticket_id},3,this)" title="در حال بررسی"><i class="tx-20 fe fe-clock"></i></a>
                                            <a class="setStatus nav-link ${info.status.id === 4?'text-success active':''}" data-toggle="tooltip" onclick="setStatus(${info.ticket_id},4,this)" title="بستن تیکت"><i class="tx-20 fe fe-lock"></i></a>
                                        </nav>
                                    </div><!-- main-chat-header -->
                                    <div class="main-chat-body" id="ChatBody">
                                        <div class="content-inner">
                                            ${messages}
                                        </div>
                                    </div>
                                    <div class="main-chat-footer">
                                        <form id="sendMessage" onsubmit="sendMessage(${info.ticket_id})" style="width:100%;display:flex;">
                                        <nav class="nav">
                                        <div class="ticketAttachments">
                                        <a style="position: relative" class="nav-link attach-btn text-dark" data-toggle="tooltip" data-count="0" title="افزودن فایل پیوست"><i class="fe fe-paperclip"></i></a>
                                        <div class="pond-container" style="display: none;">
                                        <input type="file" class="my-pond" name="attachments[]"/>
                                        </div>
                                        </div>
                                        </nav>
                                            <textarea id="text" name="text" class="form-control" style="height: ${textareaLineHeight + 'px'};" placeholder="پیام خود را اینجا بنویسید ..."></textarea>
                                            <button class="btn main-msg-send" style="cursor:pointer;" type="submit"><i class="far fa-paper-plane"></i></button>
                                        </form>
                                    </div>`);
                        filepondInitialize();
                                    tinymce.init({
                selector: 'textarea#text',
                content_css: `{{asset('assets/admin/plugins/tinymce/content.css')}}`,
                plugins: ' preview   importcss searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap pagebreak nonbreaking anchor insertdatetime advlist lists wordcount    help   charmap quickbars  ',
                mobile: {
                    plugins: ' preview   importcss searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap  pagebreak nonbreaking anchor  insertdatetime advlist lists wordcount    help  charmap quickbars  '
                },
                menu: {
                    tc: {
                        title: 'Comments',
                        items: 'addcomment showcomments deleteallconversations'
                    }
                },
                menubar: false,
                statusbar: true,
                toolbar: 'undo redo | bold italic underline strikethrough | fontselect fontsizeselect formatselect | alignleft aligncenter alignright alignjustify | outdent indent |  numlist bullist checklist  | a11ycheck ltr rtl ',
                // image_advtab: true,
                width:"100%",
                  directionality: 'rtl',
                  height: 200,
                                    resize: "vertical",

                // image_caption: true,
                toolbar_mode: 'sliding',
                license_key: 'fu1jco532xtsrslo9agchlhjw5fci029exhjsew73o91bk9k'

            });

                        $('#ChatBody').scrollTop($('.content-inner').height());
                        let ticketItem = $(`.ticket[data-id=${ticket_id}]`);
                        if (ticketItem.length) {
                            $('.ticket').removeClass('selected');
                            ticketItem.addClass('selected');
                        }
                    }
                }
            });
        }
        function filepondInitialize() {
            let pond = $('.my-pond');
            pond.filepond.registerPlugin(FilePondPluginImagePreview);
            pond.filepond.registerPlugin(FilePondPluginFileValidateType);
            pond.filepond.registerPlugin(FilePondPluginFileValidateSize);
            pond.filepond({
                allowMultiple: true,
                acceptedFileTypes: ['image/png','image/jpeg', 'application/pdf', 'audio/mpeg','application/x-zip-compressed', 'multipart/x-zip', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                fileValidateTypeDetectType: (source, type) =>
                    new Promise((resolve, reject) => {
                        // Do custom type detection here and return with promise
                        let extension = source.name.split('.').pop().toLowerCase();
                        if(extension === "rar" && type === ""){
                            type='application/x-zip-compressed';
                        } else if(type === "" && ['jpg','jpeg'].includes(extension)){
                            type='image/jpeg';
                        } else if(type === "" && extension === 'png'){
                            type='image/png';
                        }
                        resolve(type);
                    }),
                maxFiles: 10,
                maxFileSize: '10MB',
                maxParallelUploads: 10,
                storeAsFile: true,
                itemInsertInterval: 100,
                labelInvalidField: 'شامل فایل های نامعتبر می باشد',
                labelFileWaitingForSize: 'در انتظار خواندن حجم',
                labelFileSizeNotAvailable: 'سایز فایل یافت نشد',
                labelFileLoading: 'صبر کنید ...',
                labelFileLoadError: 'مشکلی هنگام لود بوجود آمد',
                labelFileProcessing: 'در حال آپلود ...',
                labelFileProcessingComplete: 'آپلود با موفقیت انجام شد',
                labelFileProcessingAborted: 'آپلود کنسل شد',
                labelFileProcessingError: 'مشکلی هنگام آپلود بوجود آمد',
                labelFileRemoveError: 'مشکلی هنگام حذف پیش آمد',
                labelTapToCancel: 'کنسل کن',
                labelTapToRetry: 'دوباره تلاش کن',
                labelTapToUndo: 'بازگشت به عقب',
                labelButtonRemoveItem: 'حذف',
                labelButtonAbortItemLoad: 'لغو',
                labelButtonRetryItemLoad: 'دوباره',
                labelButtonAbortItemProcessing: 'کنسل',
                labelButtonUndoItemProcessing: 'بازگشت به عقب',
                labelButtonRetryItemProcessing: 'دوباره',
                labelButtonProcessItem: 'آپلود',
                labelFileTypeNotAllowed: 'پسوند فایل مورد نظر مورد قبول نمی باشد',
                fileValidateTypeLabelExpectedTypes: 'پسوند های مجاز : png,jpg,pdf,doc,docx,zip,rar,7z,mp3',
                labelMaxFileSizeExceeded: 'حجم فایل بیشتر از حد مجاز است',
                labelMaxFileSize: 'حداکثر حجم آپلود {filesize} می باشد',
                labelMaxTotalFileSizeExceeded: 'حداکثر حجم آپلود استفاده شده است',
                labelMaxTotalFileSize: 'حداکثر حجم آپلود {filesize} می باشد',
            });
            $('.attach-btn').data('count','0');
            $('.attach-btn span').remove();
        }
        function setStatus(ticket_id,status,element = null){
            event.preventDefault();
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                ticket_id: ticket_id,
                status: status
            };
            $.ajax({
                url: `{{route('admin.tickets.setStatus')}}`,
                type: "POST",
                data: data,
                success: function (response){
                    if(response.ok){
                        Swal.fire({
                            position: 'top-start',
                            icon: 'success',
                            title: response.msg,
                            showConfirmButton: false,
                            timer: 1500
                        });
                        $('.setStatus').removeClass('text-success').removeClass('active');
                        $(element).addClass('text-success').addClass('active');
                    }else {
                        Swal.fire({
                            position: 'top-start',
                            icon: 'error',
                            title: response.msg,
                            showConfirmButton: false,
                            timer: 1500
                        });
                    }
                }, error: function () {
                    Swal.fire({
                        position: 'top-start',
                        icon: 'error',
                        title: 'مشکلی در ارتباط با وب سرویس پیش آمد',
                        showConfirmButton: false,
                        timer: 1500
                    });
                }
            });
        }
        function sendMessage(ticket_id = null) {
            event.preventDefault();
            if (sendMessageQueue) {
                return false;
            } else {
                sendMessageQueue = true;
            }
                tinymce.triggerSave();
            let formData = new FormData($("#sendMessage")[0]);
            formData.append('_token',$('meta[name="csrf-token"]').attr('content'));
            formData.append('ticket_id',ticket_id);
            let sendBtn = $('#sendMessage .main-msg-send');
            let sendBtnHtml = sendBtn.html();
            let hasFiles = formData.getAll('attachments[]').some(f => f instanceof File && f.size > 0);
            sendBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            const showSending = () => Swal.fire({
                position: 'top-start',
                title: hasFiles ? 'در حال آپلود ... <span id="uploadPercent">0</span>٪' : 'در حال ارسال ...',
                showConfirmButton: false,
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
            showSending();
            const endSending = () => {
                sendBtn.prop('disabled', false).html(sendBtnHtml);
                sendMessageQueue = false;
            };
            $.ajax({
                url: `{{route('admin.tickets.sendMessage')}}`,
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                xhr: function () {
                    let xhr = $.ajaxSettings.xhr();
                    if (xhr.upload) {
                        xhr.upload.addEventListener('progress', function (e) {
                            if (e.lengthComputable) {
                                $('#uploadPercent').text(Math.round(e.loaded / e.total * 100));
                            }
                        });
                    }
                    return xhr;
                },
                success: function (response) {
                    endSending();
                    if (response.ok) {
                        $("#sendMessage")[0].reset();
                        pushMessage(response.result);
                        $('#ChatBody').scrollTop($('.content-inner').height());
                        Swal.fire({
                            position: 'top-start',
                            icon: 'success',
                            title: 'پاسخ ارسال شد',
                            showConfirmButton: false,
                            timer: 1500
                        });
                        filepondInitialize();
                    } else {
                        Swal.fire({
                            position: 'top-start',
                            icon: 'error',
                            title: response.err,
                            showConfirmButton: false,
                            timer: 1500
                        });
                    }
                },
                error: function () {
                    endSending();
                    Swal.fire({
                        position: 'top-start',
                        icon: 'error',
                        title: 'مشکلی در ارتباط با وب سرویس پیش آمد',
                        showConfirmButton: false,
                        timer: 1500
                    });
                }
            });
        }
        function ticketList(sectionID, category_id = null,search = null,resetPaginate = false){
            if (typeof (pagination[sectionID]) == "undefined" || resetPaginate){
                pagination[sectionID] = 1;
            }
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                page: pagination[sectionID]
            };
            if (category_id){
                data.category_id = category_id;
            }
            if(search){
                data.search = unescape(search);
            }
            $.ajax({
                url: `{{route('admin.tickets.list')}}`,
                type: "POST",
                data: data,
                success: function (response) {
                    response['tickets'].forEach(ticket => {
                        let dataValues = {
                            ticket_id: ticket['id'],
                            user_id: ticket['creator']['id']
                        }
                        let  status_class = 'status_'+ticket['status']['id'];
                        $(`<a class="ticket media new  ${status_class}"   data-id="${ticket['id']}" data-value='${JSON.stringify(dataValues)}'>
                                    <div class="main-img-user">
                                        <img alt="${ticket['creator']['displayName']}" src="${ticket['creator']['avatar']}">
                                    </div>
                                    <div class="media-body mr-3">
                                        <div class="media-contact-name">
                                            <span>${ticket['subject']}</span>
                                            <span data-toggle="tooltip" title="${ticketStatus[ticket['status']['id']].text}" style="color:${ticketStatus[ticket['status']['id']].color};">${ticketStatus[ticket['status']['id']].icon}</span>
                                        </div>
                                        <div class="text-muted">
                                             <span class="opacity-75 tx-10">${ticket['updated_at']}</span>
                                             <span class="tx-10 px-1">|</span>
                                             <span class="tx-13">${ticket['creator']['displayName']}</span>
                                             <span class="tx-10 px-1">|</span>
                                             <span class="opacity-75 tx-10">${ticket['department']}</span>
                                        </div>
                                    </div>
                                </a>`).insertBefore(`${sectionID} .more`);
                    });
                    if (response['countResult'] < response['limit']){
                        $(`${sectionID} .more p`).text('تیکت دیگری وجود ندارد');
                    } else {
                        $(`${sectionID} .more p`).text('مشاهده بیشتر ...');
                    }
                }
            });
            pagination[sectionID]++;
        }


    </script>

@endsection
