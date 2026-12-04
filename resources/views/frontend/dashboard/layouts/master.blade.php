<!DOCTYPE html>
<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<body class="dashboard-page @yield('body-class')">
<script>(function(){var t=localStorage.getItem('site_theme');if(t==='light')document.body.classList.add('light-mode');}());</script>
<div class="wrapper" style="margin-top: 5rem;">
    @include('frontend.layouts.header2')
    <div class="container container--1500">
        <div class="panel-main">
            {{-- Panel Sidebar (right) --}}
            @include('frontend.dashboard.layouts.sidebar')
            <div class="panel-body">
                @if(auth()->id() === $user->id && $user->meta()->where('key', 'new_registration_user')->exists() && (!$user->fname || !$user->lname || !$user->identified()))
                    <div style="margin:0 0 18px;padding:14px 18px;border-radius:12px;background:#fff3cd;color:#664d03;border:1px solid #ffecb5;display:flex;align-items:center;justify-content:space-between;gap:12px;">
                        <span>حساب کاربری شما هنوز کامل یا احراز هویت نشده است.</span>
                        <a href="{{ $user->meta()->where('key', 'profile_wizard_required')->exists() ? route('profile.wizard') : route('dashboard.settings') }}" style="color:#b4002d;font-weight:bold;white-space:nowrap;">تکمیل حساب</a>
                    </div>
                @endif
                @yield('content')
                {{-- Empty Message --}}
                <div class="empty-container" style="display:none;">
                    <div class="empty-body">
                        <div class="empty-body__main">
                            <span class="empty-body__main-icon icon-trash"></span>
                            <span class="empty-body__main-text">متاسفانه هنوز چیزی ثبت نشده است</span>
                        </div>
                    </div>
                </div>

                {{-- Empty Message (notification-menu style) --}}
                <div class="empty-container-notif" style="display:none;">
                    <div class="notif-menu-empty">
                        <img class="notif-empty-icon notif-empty-icon--dark" src="{{ asset('assets/img/empty-state-dark.svg') }}" alt="">
                        <img class="notif-empty-icon notif-empty-icon--light" src="{{ asset('assets/img/empty-state-light.svg') }}" alt="">
                        <span class="notif-empty-text">موردی یافت نشد</span>
                    </div>
                </div>

                {{-- Request Loader Screen --}}
                <div class="request-loader">
                    <div class="loader-screen">
                        <div class="loader-animation">
{{--                            <img src="{{asset('assets/img/loader.gif')}}" alt="لطفا منتظر بمانید ...">--}}
                            <div class="loader-circle"></div>
                        </div>
                    </div>
                </div>
            </div>
            @include('frontend.dashboard.layouts.left-sidebar')

</div>
    </div>
    @include('frontend.layouts.footer')
</div>

{{-- Floating Chat Widget (toggle + panel in one container) --}}
<div class="chat-widget-wrap">

{{-- Combined toggle / panel-header: tab when closed, header when open --}}
<div class="chat-toggle" id="dashChatBlock">

    {{-- Closed state: tab --}}
    <div class="chat-toggle__tab">
        <span class="chat-toggle__title">پیام‌ها</span>
        <span class="chat-toggle__unread" id="dash-chat-unread-label"></span>
        <div class="chat-toggle__dot"></div>

    </div>

    {{-- Open state: list header --}}
    <div class="chat-toggle__header">
        <span class="chat-toggle__header-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M18.47 16.83L18.86 19.99C18.96 20.82 18.07 21.4 17.36 20.97L13.17 18.48C12.71 18.48 12.26 18.45 11.82 18.39C12.56 17.52 13 16.42 13 15.23C13 12.39 10.54 10.09 7.5 10.09C6.34 10.09 5.27 10.42 4.38 11C4.35 10.75 4.34 10.5 4.34 10.24C4.34 5.69 8.29 2 13.17 2C18.05 2 22 5.69 22 10.24C22 12.94 20.61 15.33 18.47 16.83Z" stroke="#F10039" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M13 15.23C13 16.42 12.56 17.52 11.82 18.39C10.83 19.59 9.26 20.36 7.5 20.36L4.89 21.91C4.45 22.18 3.89 21.81 3.95 21.3L4.2 19.33C2.86 18.4 2 16.91 2 15.23C2 13.47 2.94 11.92 4.38 11C5.27 10.42 6.34 10.09 7.5 10.09C10.54 10.09 13 12.39 13 15.23Z" stroke="#F10039" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            پیام‌ها
            <span class="chat-header-unread-badge" id="chat-header-unread-badge" style="display:none;"></span>
        </span>
        <div class="chat-toggle__header-actions">
            <a href="{{ url('/chats') }}" class="chat-toggle__btn" title="صفحه کامل">
                <i class="icon-arr-l-no-l"></i>
            </a>
            <button class="chat-toggle__btn" id="dcp-close" title="بستن">
                <i class="icon-close"></i>
            </button>
        </div>
    </div>

</div>

<div class="dashboard-chat-panel" id="dashboard-chat-panel">

    {{-- Drag overlay --}}
    <div class="panel-drop-overlay" id="panel-drop-overlay" style="display:none;">
        <div class="panel-drop-overlay__inner">
            <i class="icon-cloud-upload"></i>
            <span>فایل را اینجا رها کنید</span>
        </div>
    </div>


    {{-- Header: messages state (Figma: 4471-232011 / 4471-232691) --}}
    <div class="dcp-header dcp-header--msgs" id="dcp-header-msgs" style="display:none;">
        {{-- 1. Caret-down: minimize/close the chat panel --}}
        <button class="dcp-header__icon-btn dcp-header__icon-btn--dark-icon" id="dcp-close2" title="بستن">
            <img src="{{ asset('assets/img/icons/chat-caret-down.svg') }}" width="20" height="20" alt="">
        </button>
        {{-- 2. Composite expand icon: full screen action --}}
        <button class="dcp-header__icon-btn" id="dcp-fullscreen" title="تمام صفحه">
            <img src="{{ asset('assets/img/icons/chat-expand.svg') }}" width="20" height="20" alt="">
        </button>
        {{-- 3. More options --}}
        <button class="dcp-header__icon-btn dcp-header__icon-btn--dark-icon" title="گزینه‌ها">
            <img src="{{ asset('assets/img/icons/chat-more-horizontal.svg') }}" width="20" height="20" alt="">
        </button>
        {{-- 4. User info (flex-1, justify-end): name + avatar + back-arrow --}}
        <div class="dcp-header__user">
            <span class="dcp-header__name" id="panel-chat-name"></span>
            <div class="dcp-header__avatar-wrap">
                <img class="dcp-header__avatar" id="panel-chat-avatar" src="{{ asset('assets/img/default.jpg') }}" alt="">
            </div>
            <button class="dcp-header__icon-btn" id="dcp-back" title="برگشت به لیست">
                <img src="{{ asset('assets/img/icons/chat-arrow-right.svg') }}" width="20" height="20" alt="" style="transform: scaleX(-1);">
            </button>
        </div>
    </div>

    {{-- Body --}}
    <div class="dashboard-chat-panel__body" id="panel-chat-body">

        {{-- List view --}}
        <div id="panel-chat-list-view">
{{--            <div class="panel-search-wrap">--}}
{{--                <input id="panel-chat-search" type="search" placeholder="جستجوی پیام‌ها">--}}
{{--            </div>--}}
            <ul class="panel-user-all" id="panel-user-all">
                <li class="panel-loading-item">در حال بارگذاری...</li>
            </ul>
{{--            <div class="chat-sidebar-footer">--}}
{{--                <a href="{{ url('/chats') }}">مشاهده همه پیام‌ها</a>--}}
{{--            </div>--}}
        </div>

        {{-- Messages view --}}
        <div id="panel-chat-messages-view" style="display:none;">
            <div class="chat-history__body panel-history-body" style="direction: ltr" id="panel-history-body"></div>
        </div>

    </div>

    {{-- Form (only visible in messages view) --}}
    <div class="dashboard-chat-panel__form" id="panel-chat-form-wrap" style="display:none;">
        <form id="panel-chat-form" autocomplete="off" enctype="multipart/form-data">
            @csrf
            <input type="hidden" id="panel-chat-id" value="">
            {{-- Hidden file input --}}
            <input type="file" id="panel-file-input" style="display:none">
            {{-- Attach type picker (slides up) --}}
            <div class="panel-attach-container" id="panel-attach-container" style="display:none;">
                <span class="panel-choose-file" data-type="photo" title="تصویر"><i class="icon-camera"></i></span>
                <span class="panel-choose-file" data-type="video" title="ویدئو"><i class="icon-video-pl"></i></span>
                <span class="panel-choose-file" data-type="audio" title="صوت"><i class="icon-head-phone"></i></span>
                <span class="panel-choose-file" data-type="document" title="فایل"><i class="icon-blank-file"></i></span>
            </div>
            <span class="btn-attach panel-btn-attach" id="panel-attach-btn" data-tippy-content="ارسال فایل ضمیمه">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10.1667 9.83254L8.99162 11.0075C8.34162 11.6575 8.34162 12.7159 8.99162 13.3659C9.64162 14.0159 10.7 14.0159 11.35 13.3659L13.2 11.5159C14.5 10.2159 14.5 8.10755 13.2 6.79922C11.9 5.49922 9.79164 5.49922 8.4833 6.79922L6.46665 8.81587C5.34998 9.93254 5.34998 11.7409 6.46665 12.8575" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M9.99996 18.3327C14.6023 18.3327 18.3333 14.6017 18.3333 9.99935C18.3333 5.39698 14.6023 1.66602 9.99996 1.66602C5.39759 1.66602 1.66663 5.39698 1.66663 9.99935C1.66663 14.6017 5.39759 18.3327 9.99996 18.3327Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <textarea autocomplete="off" id="panel-chat-input" class="input-message" placeholder="چیزی بنویسید ..." rows="1"></textarea>
            <button type="submit" data-tippy-content="ارسال پیام">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12.075 3.52584L4.94166 7.09251C1.74166 8.69251 1.74166 11.3092 4.94166 12.9092L12.075 16.4758C16.875 18.8758 18.8333 16.9092 16.4333 12.1175L15.7083 10.6758C15.525 10.3092 15.525 9.70084 15.7083 9.33418L16.4333 7.88418C18.8333 3.09251 16.8667 1.12584 12.075 3.52584Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M15.4667 10H10.9667" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </form>
    </div>

</div>

</div>{{-- /.chat-widget-wrap --}}

{{-- Panel Lightbox --}}
<div id="panel-lightbox" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.85);align-items:center;justify-content:center;">
    <button id="panel-lightbox-close" style="position:absolute;top:16px;right:16px;background:none;border:none;color:#fff;font-size:28px;cursor:pointer;z-index:1;">&times;</button>
    <img id="panel-lightbox-img" src="" alt="" style="display:none;max-width:90vw;max-height:90vh;border-radius:8px;object-fit:contain;">
    <video id="panel-lightbox-video" controls style="display:none;max-width:90vw;max-height:90vh;border-radius:8px;"><source id="panel-lightbox-video-src" src="" type="video/mp4"></video>
</div>

{{--
<script src="https://cdn.tiny.cloud/1/b1p1ms89evvmkb1tv0dw837gvc3kk3jtdzcakm929zfpqvee/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>
--}}



<script src="{{asset('assets/js/tinymce/tinymce.min.js')}}" referrerpolicy="origin"></script>

<script src="{{ asset('assets/js/pusher.min.js') }}"></script>
<script src="{{asset('assets/js/app.js')}}"></script>
@include('frontend.global-scripts')
{{-- Dashboard Custom Scripts --}}
<script>
    // Ajax list pagers swap the list in place; bring the user back to the top after choosing a page
    $(document).on('click', '[class*="pager"] [data-page], [class*="pagination"] [data-page]', function () {
        if ($(this).is('.disabled, .active, [disabled]')) return;
        window.scrollTo({top: 0, behavior: 'smooth'});
    });

    let statusElem = $('.profile-bottom__bio p');
    let statusBtn = $('.profile-bottom__edit');
    statusElem.keypress(function(e){
        if(e.which === 13){
            statusBtn.find('em:eq(0)').text('ویرایش');
            statusBtn.toggleClass('active');
            updateStatus();
            return false;
        }else {
            return true;
        }
    });
    statusBtn.on('click',function(){
        if($(this).hasClass('active')){
            $(this).find('em:eq(0)').text('ویرایش');
            updateStatus();
        }else {
            statusElem.attr('contenteditable','true');
            statusElem.focus();
            $(this).find('em:eq(0)').text('ذخیره');
        }
        $(this).toggleClass('active');
    });
    function updateStatus(){
        statusElem.attr('contenteditable','false');
        statusElem.blur();
        let data = {
            _token: $('meta[name="csrf-token"]').attr('content'),
            user_status: statusElem.text(),
        };
        $.ajax({
            url: `{{route('dashboard.status.update')}}`,
            type: "PATCH",
            data: data,
            success: function(response){
                if(response.ok){
                    showDashToast('success', 'استاتوس با موفقیت تغییر یافت');
                }else {
                    showDashToast('error', response.err);
                }
            }
        });
    }

    //Ajax Loading Component
    function ajaxLoadingTab(elem){
        $(elem).html(`<span ${$(elem).height() > 0?`style="height:${$(elem).height()}px;display:block;"`:``} class="tickets-body__header-title">در حال بارگذاری ...</span>`);
    }

    //Ajax Pagination Component
    function generatePagination(paginationContainerElem,currentPage,perPage,countAll){
        const countPages = Math.ceil(countAll / perPage);

        //dont Show Pagination If Has One Page
        if (countPages <= 1){
            $(paginationContainerElem).html('');
            return false;
        }

        let html = `<ul>`;

        //prev Page
        html += `<li data-page="${(currentPage - 1) > 0 ?(currentPage - 1):1}"><span class="icon-arr-r-no-r"></span></li>`;

        //Page Numbers
        let page = (currentPage - 4) > 0?currentPage - 4:1;
        for (page;(page <= (currentPage + 7) && page <= countPages);page++){
            html += `<li data-page="${page}" ${page === currentPage?'class="active"':''}><span>${page}</span></li>`;
        }

        //next Page
        html += `<li data-page="${(page) < countPages?page:page - 1}"><span class="icon-arr-l-no-l"></span></li>`;

        html += `</ul>`;
        $(paginationContainerElem).html(html);
    }
    $(".price-input").on("blur", null, function () {
        var $input = $(this),
            value = $input.val();
        if (value < 100000){
            $("#price-span").text("مبلغ درخواستی باید بیش از ۱۰۰ هزارتومان باشد");
            $input.val(0);
        }

    });
</script>
{{-- Dashboard Chat Widget Script --}}
<script src="{{ asset('assets/js/persian-date.min.js') }}"></script>
<script>
(function () {
    'use strict';

    var panelChatId      = null;
    var panelPusher      = null;
    var panelHotfixFile  = null;
    var panelHotfixType  = '';
    var panelActiveXhr   = null;
    var currentUserId    = {{ auth()->id() ?? 'null' }};
    var defaultAvatar    = '{{ asset("assets/img/default.jpg") }}';
    var pusherKey        = '{{ config("broadcasting.connections.pusher.key") }}';
    var pusherCluster    = '{{ config("broadcasting.connections.pusher.options.cluster") }}';
    var pusherExtra      = @json(config('broadcasting.connections.pusher.client'));
    var csrfToken        = $('meta[name="csrf-token"]').attr('content');

    var FILE_ACCEPT = {
        photo:    '.jpg,.jpeg,.png,.gif',
        video:    '.mp4,.mkv,.avi,.mpg,.mpeg,.mov,.3gp',
        audio:    '.mp3,.wav,.aac,.ogg,.flac,.m4a,.oga',
        document: '.pdf,.doc,.docx,.gz,.zip,.rar,.7z,.ppt,.pptx,.svg,.tar,.txt,.csv'
    };

    var FILE_LIMITS = { photo: 20, video: 20, audio: 20, document: 20 }; // MB (same as the server)

    // ── Helpers ──────────────────────────────────────────────────────────────
    function escHtml(v) { return $('<div>').text(v || '').html(); }

    function toPersianNum(n) {
        return String(n).replace(/\d/g, function(d){ return '۰۱۲۳۴۵۶۷۸۹'[d]; });
    }

    function newPendingId() {
        return 'pp-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6);
    }

    function detectFileType(file) {
        var mime = ((file && file.type) || '').toLowerCase();
        var ext  = ((file && file.name) || '').split('.').pop().toLowerCase();
        if (mime.indexOf('image/') === 0  || ['jpg','jpeg','png','gif'].indexOf(ext) !== -1) return 'photo';
        if (mime.indexOf('video/') === 0  || ['mp4','mkv','avi','mpg','mpeg','mov','3gp'].indexOf(ext) !== -1) return 'video';
        if (mime.indexOf('audio/') === 0  || ['mp3','wav','aac','ogg','flac','m4a','oga'].indexOf(ext) !== -1) return 'audio';
        return 'document';
    }

    function validateFile(file, type) {
        var limit = (FILE_LIMITS[type] || 20) * 1024 * 1024;
        if (file.size > limit) return 'حجم فایل بیش از حد مجاز است (' + (FILE_LIMITS[type] || 20) + ' MB)';
        return null;
    }

    function panelToast(msg) {
        if (typeof showDashToast === 'function') showDashToast('error', msg); else alert(msg);
    }

    function panelUploadError(xhr, res) {
        if (xhr.status === 413) return 'حجم فایل بیش از حد مجاز سرور است';
        var bag = res && (res.msg || res.message);
        if (typeof bag === 'string') return bag;
        if (bag && typeof bag === 'object') {
            var all = [].concat.apply([], Object.keys(bag).map(function(k){ return bag[k]; }));
            if (all.length) {
                return all.map(function(m) {
                    m = String(m);
                    if (/max|greater/.test(m)) return 'حجم فایل بیش از ۲۰ مگابایت است';
                    if (/mimes|mime/.test(m)) return 'فرمت فایل پشتیبانی نمی‌شود';
                    return m;
                }).join(' — ');
            }
        }
        if (xhr.status >= 500) return 'خطای سرور — لطفاً دوباره امتحان کنید';
        return 'ارسال فایل با خطا مواجه شد';
    }

    function normalizeAvatarUrl(url) {
        if (!url) return defaultAvatar;
        return url.replace(/^https?:\/\/127\.0\.0\.1(:\d+)?/, window.location.origin)
                  .replace(/^https?:\/\/localhost(:\d+)?/, window.location.origin);
    }

    // ── Message date/time ────────────────────────────────────────────────────
    function manageMessagesTick(isMe, seen) {
        if (!isMe) return '';
        return seen ? '<i class="fa fa-check-double"></i>' : '<i class="fa fa-check"></i>';
    }

    function getMessageDayKey(msg) {
        if (msg.day_key) return msg.day_key;
        if (msg.created_at) return new persianDate(new Date(msg.created_at)).format('YYYY/MM/DD');
        if (msg.date && msg.date.includes('-')) return msg.date.split('-')[0].trim();
        return msg.date || '';
    }

    function getMessageDayLabel(msg) {
        if (msg.day_label) return msg.day_label;
        if (msg.created_at) return new persianDate(new Date(msg.created_at)).format('dddd، DD MMMM');
        return getMessageDayKey(msg);
    }

    function getMessageTimeLabel(msg) {
        if (msg.time) return msg.time;
        if (msg.created_at) return new persianDate(new Date(msg.created_at)).format('HH:mm');
        if (msg.date && msg.date.includes('-')) return msg.date.split('-')[1].trim();
        return msg.date || '';
    }

    function ChatDaySeparatorComponent(msg) {
        return '<div class="chat-day-separator" data-day-key="' + getMessageDayKey(msg) + '">' +
            '<span class="chat-day-separator__label">' + getMessageDayLabel(msg) + '</span>' +
        '</div>';
    }

    // ── Message bubble renderer ──────────────────────────────────────────────
    function ChatCardComponent(msg) {
        var id = msg.id, contentType = msg.contentType, message = msg.message,
            seen = msg.seen, isMe = msg.Isme;
        var onlyText = false;
        var messageHandle = '';
        var waveformBars = '';

        switch (contentType) {
            case 'text':
                messageHandle = escHtml(message[contentType]);
                onlyText = true;
                break;
            case 'photo':
                messageHandle = '<img src="' + message[contentType].preview + '" alt="" style="cursor:pointer" class="panel-lightbox-trigger" data-src="' + message[contentType].original + '">' +
                    '<a target="_blank" href="' + message[contentType].original + '"><i class="icon-download-under-border"></i></a>';
                break;
            case 'video':
                var videoSrc = (message[contentType] && message[contentType].original) ? message[contentType].original : (message.original || '');
                messageHandle = '<video controls width="100%" style="cursor:pointer" class="panel-lightbox-trigger-video" data-src="' + videoSrc + '">' +
                    '<source src="' + videoSrc + '" type="video/mp4"></video>' +
                    '<a href="' + videoSrc + '" target="_blank" download><i class="icon-download-under-border"></i></a>';
                break;
            case 'audio':
                var audioSrc = (message[contentType] && message[contentType].original) ? message[contentType].original : (message.original || '');
                var barHeights = [10, 18, 26, 14];
                for (var i = 1; i <= 40; i++) {
                    var styleNum = (i % 4) === 0 ? 4 : (i % 4);
                    var barH = barHeights[styleNum - 1];
                    /* No background in inline style — let CSS class handle color so wave-bar--played can override */
                    waveformBars += '<span class="wave-bar style-' + styleNum + '" style="display:inline-block;width:2px;height:' + barH + 'px;border-radius:50px;flex-shrink:0;transition:background-color .08s;"></span>';
                }
                messageHandle = '<div class="audio-player-wrapper" style="display:flex;align-items:center;gap:10px;width:100%;direction:rtl;overflow:hidden;">' +
                    '<button class="btn-audio-toggle" type="button" style="width:36px;height:36px;border-radius:50%;background:transparent;border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;padding:0;">' +
                    '<img class="audio-toggle-icon" src="/assets/img/play-circle-bold.svg" alt="" style="width:36px;height:36px;display:block;"></button>' +
                    '<div class="audio-waveform" style="display:flex;align-items:center;gap:2px;flex-grow:1;height:28px;overflow:hidden;">' + waveformBars + '</div>' +
                    '</div>' +
                    '<audio id="voice-message-' + id + '" src="' + audioSrc + '" preload="metadata"></audio>';
                break;
            case 'document':
                messageHandle = '<a href="' + message.original + '" target="_blank" download>' +
                    '<i class="icon-file"></i> <strong>دانلود فایل</strong></a>' +
                    '<small>(' + (message.size / 1024).toFixed(1) + ' KB)</small>';
                break;
            default:
                messageHandle = '<span>نوع ناشناخته</span>';
        }

        var tickTemplate = manageMessagesTick(isMe, seen);
        var audioClass   = contentType === 'audio' ? 'standard-audio-player' : '';

        return '<div class="chat-card ' + (isMe ? 'me' : 'user') + ' ' + (!onlyText ? 'w-50' : '') + ' ' + audioClass + '" data-id="voice-message-' + id + '" data-msg-id="' + id + '" data-seen="' + seen + '"' + (contentType === 'audio' ? ' data-audio-id="voice-message-' + id + '"' : '') + '>' +
            '<span class="message ' + (!onlyText ? 'full-width' : '') + '">' + messageHandle + '</span>' +
            '<div class="message-footer"><span class="date">' + getMessageTimeLabel(msg) + '</span>' +
            '<span class="status read">' + tickTemplate + '</span></div>' +
        '</div>';
    }

    // ── Pending bubbles (optimistic UI) ──────────────────────────────────────
    function progressBar() {
        return '<div class="upload-progress-bar-wrap"><div class="upload-progress-bar"></div></div>';
    }

    function buildPendingMedia(id, file, type) {
        var localURL = URL.createObjectURL(file);
        var mediaHTML = type === 'photo'
            ? '<img src="' + localURL + '" alt="">'
            : '<video src="' + localURL + '" muted playsinline preload="metadata"></video>';
        return '<div id="' + id + '" class="chat-card me w-50 pending-upload">' +
            '<span class="message full-width"><div class="pending-media-preview">' + mediaHTML +
            '<span class="pending-media-loader"><img class="pending-media-loader__icon" src="/assets/img/upload-cancel-photo.svg" alt=""></span>' +
            '</div></span>' +
            '<div class="message-footer message-footer--overlay"><span class="date upload-progress-label">در حال ارسال... <span class="upload-pct">0%</span></span>' + progressBar() + '</div>' +
        '</div>';
    }

    function buildPendingAudio(id) {
        var bars = '';
        for (var i = 1; i <= 40; i++) { var s = (i%4)===0?4:(i%4); bars += '<span class="wave-bar style-' + s + '"></span>'; }
        return '<div id="' + id + '" class="chat-card me w-50 standard-audio-player pending-upload">' +
            '<span class="message full-width"><div class="audio-player-wrapper">' +
            '<button class="btn-audio-toggle" type="button"><img class="audio-toggle-icon" src="/assets/img/upload-cancel.svg" alt=""></button>' +
            '<div class="audio-waveform">' + bars + '</div></div></span>' +
            '<div class="message-footer"><span class="date upload-progress-label">در حال ارسال... <span class="upload-pct">0%</span></span>' + progressBar() + '</div>' +
        '</div>';
    }

    function buildPendingDoc(id, file) {
        return '<div id="' + id + '" class="chat-card me w-50 pending-upload">' +
            '<span class="message full-width"><div class="pending-file-info"><i class="fa fa-file"></i><span>' + escHtml(file.name) + '</span></div></span>' +
            '<div class="message-footer"><span class="date upload-progress-label">در حال ارسال... <span class="upload-pct">0%</span></span>' + progressBar() + '</div>' +
        '</div>';
    }

    function buildPendingBubble(id, file, type) {
        if (type === 'photo' || type === 'video') return buildPendingMedia(id, file, type);
        if (type === 'audio') return buildPendingAudio(id);
        return buildPendingDoc(id, file);
    }

    function appendToHistory(html) {
        var $body = $('#panel-history-body');
        $body.append(html);
        $body.scrollTop($body[0].scrollHeight);
    }

    function updateProgress($pending, pct) {
        $pending.find('.upload-pct').text(pct + '%');
        $pending.find('.upload-progress-bar').css('width', pct + '%');
    }

    // ── Send file via XHR with progress ──────────────────────────────────────
    function sendPanelFile(file, type) {
        if (!panelChatId) return;
        var err = validateFile(file, type);
        if (err) { panelToast(err); return; }

        var pendingId = newPendingId();
        appendToHistory(buildPendingBubble(pendingId, file, type));

        var fd = new FormData();
        fd.append('_token', csrfToken);
        fd.append('type', type);
        fd.append('chat_id', panelChatId);
        fd.append(type === 'document' ? 'document' : type, file);

        var xhr = new XMLHttpRequest();
        panelActiveXhr = xhr;
        xhr.open('POST', '/api/chat/sendMessage', true);

        xhr.upload.onprogress = function(e) {
            if (e.lengthComputable) updateProgress($('#' + pendingId), Math.round(e.loaded / e.total * 100));
        };

        xhr.onload = function() {
            panelActiveXhr = null;
            var $p = $('#' + pendingId);
            try {
                var res = JSON.parse(xhr.responseText);
                if (res && res.result && res.result.message) {
                    var raw = res.result.message;
                    var msg = Object.assign({}, raw, { message: raw.content });
                    $p.remove();
                    appendToHistory(ChatCardComponent(msg));
                    initPanelAudioPlayers();
                    loadChatSidebarList();
                } else {
                    $p.remove();
                    panelToast(panelUploadError(xhr, res));
                }
            } catch(e) {
                $p.remove();
                panelToast(panelUploadError(xhr, null));
            }
        };

        xhr.onerror = function() { panelActiveXhr = null; $('#' + pendingId).remove(); panelToast('اتصال به سرور برقرار نشد'); };
        xhr.send(fd);
    }

    // ── Send text ─────────────────────────────────────────────────────────────
    function sendPanelText(text) {
        if (!panelChatId || !text) return;

        var pendingId = newPendingId();
        appendToHistory(
            '<div id="' + pendingId + '" class="chat-card me">' +
            '<span class="message">' + escHtml(text) + '</span>' +
            '<div class="message-footer"><span class="date">در حال ارسال...</span></div>' +
            '</div>'
        );

        var fd = new FormData();
        fd.append('_token', csrfToken);
        fd.append('text', text);
        fd.append('type', 'text');
        fd.append('chat_id', panelChatId);

        $.ajax({
            url: '/api/chat/sendMessage',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function(res) {
                $('#' + pendingId).remove();
                if (res && res.result && res.result.message) {
                    var raw = res.result.message;
                    var msg = Object.assign({}, raw, { message: raw.content });
                    appendToHistory(ChatCardComponent(msg));
                    loadChatSidebarList();
                }
            },
            error: function() { $('#' + pendingId).remove(); }
        });
    }

    // ── Attach panel toggle ───────────────────────────────────────────────────
    $('#panel-attach-btn').on('click', function(e) {
        e.stopPropagation();
        var $ac = $('#panel-attach-container');
        if ($ac.is(':visible')) { $ac.slideUp(150); } else { $ac.slideDown(150); }
    });

    $(document).on('click', '.panel-choose-file', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var type = $(this).data('type');
        var $input = $('#panel-file-input');
        $input.attr('accept', FILE_ACCEPT[type] || '').attr('data-type', type);
        $input.trigger('click');
        $('#panel-attach-container').slideUp(150);
    });

    $('#panel-file-input').on('change', function() {
        var file = this.files && this.files[0] ? this.files[0] : null;
        if (!file) return;
        var type = $(this).attr('data-type') || detectFileType(file);
        sendPanelFile(file, type);
        this.value = '';
    });

    // ── Form submit ───────────────────────────────────────────────────────────
    $(document).on('submit', '#panel-chat-form', function(e) {
        e.preventDefault();
        var text = $('#panel-chat-input').val().trim();
        if (!text) return;
        $('#panel-chat-input').val('').css('height', 'auto');
        sendPanelText(text);
    });

    $('#panel-chat-input').on('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 80) + 'px';
    }).on('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey && !window.matchMedia('(pointer: coarse)').matches) {
            e.preventDefault();
            $('#panel-chat-form').trigger('submit');
        }
    });

    // ── Drag & drop onto the whole chat panel ─────────────────────────────────
    // The overlay ignores the pointer, so dragenter/dragleave only fire for the
    // panel's own children and the counter stays balanced (no flicker / jump).
    var dragCounter = 0;
    function hasFiles(e) {
        var dt = e.originalEvent && e.originalEvent.dataTransfer;
        return !!dt && Array.prototype.indexOf.call(dt.types || [], 'Files') !== -1;
    }
    function canDrop() { return !!panelChatId && $('#panel-chat-messages-view').is(':visible'); }
    $(document).on('dragenter', '#dashboard-chat-panel', function(e) {
        if (!hasFiles(e) || !canDrop()) return;
        e.preventDefault();
        dragCounter++;
        $('#panel-drop-overlay').show();
    }).on('dragleave', '#dashboard-chat-panel', function(e) {
        if (!hasFiles(e)) return;
        dragCounter--;
        if (dragCounter <= 0) { dragCounter = 0; $('#panel-drop-overlay').hide(); }
    }).on('dragover', '#dashboard-chat-panel', function(e) {
        if (!hasFiles(e)) return;
        e.preventDefault();
    }).on('drop', '#dashboard-chat-panel', function(e) {
        if (!hasFiles(e)) return;
        e.preventDefault();
        dragCounter = 0;
        $('#panel-drop-overlay').hide();
        if (!canDrop()) return;
        var dt = e.originalEvent.dataTransfer;
        var file = dt && dt.files && dt.files[0] ? dt.files[0] : null;
        if (!file) return;
        sendPanelFile(file, detectFileType(file));
    });

    // ── Lightbox ──────────────────────────────────────────────────────────────
    function openPanelLightbox(type, src) {
        var $lb = $('#panel-lightbox');
        $('#panel-lightbox-img').hide().attr('src', '');
        $('#panel-lightbox-video').hide();
        if (type === 'photo') {
            $('#panel-lightbox-img').attr('src', src).show();
        } else {
            $('#panel-lightbox-video-src').attr('src', src);
            $('#panel-lightbox-video')[0].load();
            $('#panel-lightbox-video').show();
        }
        $lb.css('display', 'flex');
    }

    function closePanelLightbox() {
        var $v = $('#panel-lightbox-video');
        if ($v.length) $v[0].pause();
        $('#panel-lightbox').hide();
    }

    $(document).on('click', '#panel-lightbox-close, #panel-lightbox', function(e) {
        if (e.target === this) closePanelLightbox();
    });

    $(document).on('click', '#panel-history-body .panel-lightbox-trigger', function() {
        openPanelLightbox('photo', $(this).data('src') || $(this).attr('src'));
    });

    $(document).on('click', '#panel-history-body .panel-lightbox-trigger-video', function(e) {
        e.preventDefault();
        openPanelLightbox('video', $(this).data('src'));
    });

    // ── Audio players ─────────────────────────────────────────────────────────
    var PLAY_ICON  = '/assets/img/play-circle-bold.svg';
    var PAUSE_ICON = '/assets/img/pause-circle-bold.svg';
    var BAR_DEFAULT = 'rgba(241,0,57,0.35)';
    var BAR_PLAYED  = '#f10039';

    function panelStopAll(exceptAudio) {
        $('#panel-history-body audio').each(function() {
            if (this === exceptAudio) return;
            this.pause();
            var $c = $(this).closest('.standard-audio-player');
            $c.find('.btn-audio-toggle').removeClass('is-playing')
              .find('.audio-toggle-icon').attr('src', PLAY_ICON);
            $c.find('.wave-bar').css('background-color', BAR_DEFAULT);
        });
    }

    function panelUpdateBars($bars, ratio) {
        var total  = $bars.length;
        var played = Math.round(ratio * total);
        $bars.each(function(i) {
            this.style.backgroundColor = i < played ? BAR_PLAYED : BAR_DEFAULT;
        });
    }

    function initPanelAudioPlayers() {
        $('#panel-history-body .standard-audio-player:not([data-audio-bound])').each(function() {
            var $card  = $(this).attr('data-audio-bound', '1');
            var $btn   = $card.find('.btn-audio-toggle');
            var $wf    = $card.find('.audio-waveform');
            var $bars  = $card.find('.wave-bar');
            var audioEl = $card.find('audio')[0];
            if (!$btn.length || !audioEl) return;
            // Set initial bar colour via JS (inline style wins over CSS class)
            $bars.css('background-color', BAR_DEFAULT);

            // Play / pause
            $btn.on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                if ($card.hasClass('pending-upload')) return;
                panelStopAll(audioEl);
                var $icon = $btn.find('.audio-toggle-icon');
                if (audioEl.paused) {
                    audioEl.play().catch(function() {});
                    $btn.addClass('is-playing');
                    $icon.attr('src', PAUSE_ICON);
                    $(audioEl).off('timeupdate.pw').on('timeupdate.pw', function() {
                        if (audioEl.duration) panelUpdateBars($bars, audioEl.currentTime / audioEl.duration);
                    });
                } else {
                    audioEl.pause();
                    $btn.removeClass('is-playing');
                    $icon.attr('src', PLAY_ICON);
                }
                $(audioEl).off('ended.pw').on('ended.pw', function() {
                    $btn.removeClass('is-playing').find('.audio-toggle-icon').attr('src', PLAY_ICON);
                    panelUpdateBars($bars, 0);
                });
            });

            // Seek by clicking waveform
            $wf.on('click', function(e) {
                e.stopPropagation();
                if ($card.hasClass('pending-upload') || !audioEl.duration) return;
                var rect  = this.getBoundingClientRect();
                var ratio = 1 - ((e.clientX - rect.left) / rect.width);
                ratio = Math.max(0, Math.min(1, ratio));
                audioEl.currentTime = ratio * audioEl.duration;
                panelUpdateBars($bars, ratio);
            });
        });
    }

    // ── User list card ────────────────────────────────────────────────────────
    function panelUserCard(chat) {
        var avatar  = normalizeAvatarUrl(chat.avatar);
        var name    = chat.displayName || '';
        var lastMsg = chat.lastMessage || {};
        var lastTxt = '';
        switch (lastMsg.type) {
            case 'text':     lastTxt = (lastMsg.message && lastMsg.message.text) ? lastMsg.message.text : ''; break;
            case 'photo':    lastTxt = 'یک تصویر ارسال شده 📷'; break;
            case 'audio':    lastTxt = 'یک فایل صوتی 🎵'; break;
            case 'video':    lastTxt = 'یک ویدئو 🎬'; break;
            case 'document': lastTxt = 'یک فایل 📎'; break;
            default:         lastTxt = '';
        }
        var unread = chat.unreadCount ? '<span class="unread">' + toPersianNum(parseInt(chat.unreadCount, 10)) + '</span>' : '';
        var online = chat.isOnline ? 'active-user' : '';

        return '<li class="user-card" style="direction:initial" data-id="' + chat.chat_id + '" data-name="' + escHtml(name) + '" data-avatar="' + escHtml(avatar) + '">' +
            '<div class="user-card__img ' + online + '"><img src="' + avatar + '" onerror="this.src=\'' + defaultAvatar + '\'" alt=""></div>' +
            '<div class="user-card__info"><h2 class="username">' + escHtml(name) + '</h2>' +
            '<span class="last-message">' + escHtml(lastTxt) + '</span></div>' +
            '<div class="user-card__count"><span class="last-view">' + (chat.lastSeen || '') + '</span>' + unread + '</div>' +
        '</li>';
    }

    // ── Open / close panel ────────────────────────────────────────────────────
    $(document).on('click', '#dashChatBlock', function(e) {
        if ($(e.target).closest('#dcp-close, .chat-toggle__btn[href]').length) return;
        var $panel  = $('#dashboard-chat-panel');
        var $toggle = $('#dashChatBlock');
        if ($toggle.hasClass('open')) {
            closePanel();
        } else {
            $toggle.addClass('open');
            $panel.addClass('open').hide().slideDown(250, function() { $panel[0].style.display = 'flex'; });
        }
    });

    function closePanel() {
        var $panel  = $('#dashboard-chat-panel');
        var $toggle = $('#dashChatBlock');
        $panel.slideUp(220, function() { $panel.removeClass('open'); });
        $toggle.removeClass('open open-msgs');
        panelChatId = null;
        if (panelActiveXhr) { panelActiveXhr.abort(); panelActiveXhr = null; }
    }

    $('#dcp-close, #dcp-close2').on('click', closePanel);

    // ── Fullscreen: expand chat panel to full screen ───────────────────────────
    $('#dcp-fullscreen').on('click', function() {
        var el = document.getElementById('dashboard-chat-panel');
        if (!document.fullscreenElement) {
            el.requestFullscreen && el.requestFullscreen();
        } else {
            document.exitFullscreen && document.exitFullscreen();
        }
    });

    // ── Back: messages → list ─────────────────────────────────────────────────
    $('#dcp-back').on('click', function() {
        $('#panel-chat-messages-view').hide();
        $('#panel-chat-form-wrap').hide();
        $('#panel-chat-list-view').show();
        $('#dcp-header-msgs').hide();
        $('#dashChatBlock').removeClass('open-msgs').addClass('open');
        $('.user-card').removeClass('active');
        $('#panel-attach-container').hide();
        panelChatId = null;
        if (panelActiveXhr) { panelActiveXhr.abort(); panelActiveXhr = null; }
    });

    // ── Unread badge ──────────────────────────────────────────────────────────
    function updateUnreadBadge(count) {
        var $tab    = $('#dash-chat-unread-label');
        var $header = $('#chat-header-unread-badge');
        if (count > 0) {
            var label = toPersianNum(count);
            $tab.text(label + ' پیام جدید').show();
            $header.text(label).show();
        } else {
            $tab.text('').hide();
            $header.hide();
        }
    }

    // ── Load chat list ────────────────────────────────────────────────────────
    function loadChatSidebarList() {
        $.ajax({
            url: '/api/chat/list', type: 'GET', dataType: 'json',
            success: function(data) {
                var list = data.result || [];
                var ul   = $('#panel-user-all');
                if (!list.length) { ul.html('<li class="panel-loading-item">هنوز گفتگویی وجود ندارد</li>'); return; }
                var html = '', totalUnread = 0;
                list.forEach(function(chat) {
                    html += panelUserCard(chat);
                    totalUnread += (parseInt(chat.unreadCount, 10) || 0);
                });
                ul.html(html);
                updateUnreadBadge(totalUnread);
            },
            error: function() { $('#panel-user-all').html('<li class="panel-loading-item">خطا در بارگذاری</li>'); }
        });
    }

    // ── Click on user card → open messages ───────────────────────────────────
    $(document).on('click', '#panel-user-all .user-card', function() {
        var chatId = $(this).data('id');
        var name   = $(this).data('name');
        var avatar = $(this).data('avatar');
        $('#panel-user-all .user-card').removeClass('active');
        $(this).addClass('active');
        openMessagesView(chatId, name, avatar);
    });

    function openMessagesView(chatId, name, avatar) {
        panelChatId = chatId;
        $('#panel-chat-id').val(chatId);
        $('#panel-chat-name').text(name);
        $('#panel-chat-avatar').attr('src', normalizeAvatarUrl(avatar)).on('error', function() { this.src = defaultAvatar; });
        $('#panel-chat-list-view').hide();
        $('#dashChatBlock').removeClass('open').addClass('open-msgs');
        $('#dcp-header-msgs').show();
        $('#panel-chat-messages-view').show();
        $('#panel-chat-form-wrap').show();
        loadPanelMessages(chatId);
        subscribePanelPusher(chatId);
    }

    // ── Mark received messages as seen ───────────────────────────────────────
    function markPanelMessagesAsSeen() {
        if (!panelChatId) return;
        $('#panel-history-body .chat-card.user').each(function() {
            var $card = $(this);
            if (parseInt($card.data('seen'), 10) === 1 || $card.data('requestingSeen')) return;
            var msgId = $card.data('msg-id');
            if (!msgId) return;
            $card.data('requestingSeen', true);
            $.ajax({
                url: '/api/chat/seenMessage?id=' + msgId + '&chat_id=' + panelChatId,
                type: 'GET', dataType: 'json',
                success: function() {
                    $card.data('seen', 1).data('requestingSeen', false);
                }
            });
        });
    }

    // ── Load & render messages ────────────────────────────────────────────────
    function loadPanelMessages(chatId) {
        var $body = $('#panel-history-body');
        $body.html('<div class="panel-loading-item" style="padding:16px;text-align:center;">در حال بارگذاری...</div>');
        $.ajax({
            url: '/api/chat/fetchMessages?chat_id=' + chatId, type: 'GET', dataType: 'json',
            success: function(data) {
                var messages = data.messages || [];
                if (!messages.length) {
                    $body.html('<div class="panel-loading-item" style="padding:16px;text-align:center;">هنوز پیامی وجود ندارد</div>');
                    return;
                }
                var html = '', lastDay = null;
                messages.forEach(function(msg) {
                    var dayKey = getMessageDayKey(msg);
                    if (dayKey && dayKey !== lastDay) { html += ChatDaySeparatorComponent(msg); lastDay = dayKey; }
                    html += ChatCardComponent(msg);
                });
                $body.html(html);
                $body.scrollTop($body[0].scrollHeight);
                initPanelAudioPlayers();
                markPanelMessagesAsSeen();
            },
            error: function() { $body.html('<div class="panel-loading-item" style="padding:16px;text-align:center;">خطا در بارگذاری</div>'); }
        });
    }

    // ── Notification sound ────────────────────────────────────────────────────

    function playPanelNotificationSound() {
        try {
            var snd = new Audio('/assets/sounds/notification.mp3');
            snd.volume = 1;
            snd.play().catch(function() {});
        } catch(e) {}
    }

    // ── Pusher realtime ───────────────────────────────────────────────────────
    // Subscribe once to private-iChat.{userId}; filter by active chat when a message arrives.
    function initPanelPusher() {
        try {
            if (!window.Pusher || !currentUserId) return;
            if (panelPusher) return; // already initialised
            panelPusher = new Pusher(pusherKey, Object.assign({
                cluster: pusherCluster,
                encrypted: true,
                authEndpoint: '/broadcasting/auth',
                auth: { headers: { 'X-CSRF-TOKEN': csrfToken } }
            }, pusherExtra));
            var channel = panelPusher.subscribe('private-iChat.' + currentUserId);
            channel.bind('messageSeen', function(data) {
                var messageId = data && data.messageId;
                if (!messageId) return;
                var $card = $('#panel-history-body [data-msg-id="' + messageId + '"]');
                if ($card.length) {
                    $card.data('seen', 1);
                    $card.find('.status').addClass('read').html('<i class="fa fa-check-double"></i>');
                }
            });

            channel.bind('newMessage', function(data) {
                // data.message is the full $result object: { ok, result: { message, from } }
                var result = data && data.message && data.message.result;
                if (!result || !result.message) return;
                var inner = result.message;
                // Isme is computed on the server from the *sender's* session, so override it
                // for the receiver: message is "mine" only if I am the sender.
                inner.Isme = (inner.from === 'User_' + currentUserId);
                if (!inner.Isme) {
                    playPanelNotificationSound();
                }
                // Only append if the open chat matches the sender
                if (panelChatId && inner.from === panelChatId) {
                    try {
                        var msg = Object.assign({}, inner, { message: inner.content });
                        appendToHistory(ChatCardComponent(msg));
                        initPanelAudioPlayers();
                        markPanelMessagesAsSeen();
                    } catch (err) {}
                }
                // Always refresh the sidebar list to update unread counts / last message
                loadChatSidebarList();
            });
        } catch(e) {}
    }

    function subscribePanelPusher() { /* no-op; subscription is now global via initPanelPusher */ }

    // ── Close attach panel on outside click ──────────────────────────────────
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#panel-attach-btn, #panel-attach-container').length) {
            $('#panel-attach-container').slideUp(150);
        }
    });

    // ── Init ─────────────────────────────────────────────────────────────────
    @auth
    loadChatSidebarList();
    initPanelPusher();
    @endauth
})();
</script>

{{-- Shared dashboard UI helpers — available to every page that extends this
     layout, so pages don't fall back to native alert()/prompt() dialogs. --}}
<script>
/* Styled toast (replaces alert) */
function showDashToast(type, msg) {
    const colors = { success:'#22c55e', error:'#ef4444', info:'#3b82f6' };
    const icons  = { success:'✓', error:'✕', info:'ℹ' };
    const $t = $(`<div class="dash-toast dash-toast--${type}">
        <span class="dash-toast__icon" style="background:${colors[type]}">${icons[type]}</span>
        <span class="dash-toast__msg"></span>
    </div>`).appendTo('body');
    $t.find('.dash-toast__msg').text(msg);
    setTimeout(() => $t.addClass('show'), 10);
    setTimeout(() => { $t.removeClass('show'); setTimeout(() => $t.remove(), 300); }, type === 'error' ? 8000 : 3000);
}

/* Styled prompt (replaces window.prompt) — resolves to the entered string,
   or null when cancelled, matching prompt()'s contract. */
function showDashPrompt(opts) {
    return new Promise(function(resolve) {
        const o = Object.assign({ title:'', placeholder:'', confirmText:'ثبت', cancelText:'انصراف', danger:false }, opts);
        const $overlay = $(`
            <div class="dash-modal-overlay">
              <div class="dash-modal" role="dialog" aria-modal="true">
                <h4 class="dash-modal__title"></h4>
                <textarea class="dash-modal__input" rows="3" dir="rtl"></textarea>
                <div class="dash-modal__actions">
                  <button type="button" class="dash-modal__btn dash-modal__btn--ghost"></button>
                  <button type="button" class="dash-modal__btn ${o.danger ? 'dash-modal__btn--danger' : 'dash-modal__btn--primary'}"></button>
                </div>
              </div>
            </div>`).appendTo('body');

        $overlay.find('.dash-modal__title').text(o.title);
        $overlay.find('.dash-modal__input').attr('placeholder', o.placeholder);
        const $cancel  = $overlay.find('.dash-modal__btn--ghost').text(o.cancelText);
        const $confirm = $overlay.find('.dash-modal__btn').not($cancel).text(o.confirmText);

        function close(value) {
            $overlay.removeClass('show');
            $(document).off('keydown.dashModal');
            setTimeout(() => $overlay.remove(), 200);
            resolve(value);
        }
        $confirm.on('click', () => close($overlay.find('.dash-modal__input').val().trim()));
        $cancel.on('click', () => close(null));
        $overlay.on('click', e => { if (e.target === $overlay[0]) close(null); });
        $(document).on('keydown.dashModal', e => { if (e.key === 'Escape') close(null); });

        setTimeout(() => { $overlay.addClass('show'); $overlay.find('.dash-modal__input').focus(); }, 10);
    });
}
</script>
@yield('script','')
</body>
</html>
