<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<body>
@include('frontend.layouts.header2')
<section class="chat-main pt-5">
    <div class="container" style="margin-top: 4rem;">
{{--        <div class="chat-main__header">--}}
{{--            <div class="chat-main__header-right">--}}
{{--                <i class="icon-message2 chat-icon"></i>--}}
{{--                <i class="icon-atorit logo"></i>--}}
{{--                <span class="description">چت و گفتگو کاربران</span>--}}
{{--            </div>--}}
{{--            <div class="chat-main__header-left">--}}
{{--                <a href="{{url("")}}" class="btn-back">بازگشت<i class="icon-arr-l-no-l"></i></a>--}}
{{--            </div>--}}
{{--        </div>--}}
        <div class="chat-main__body">
            <div class="sidebar active">
            <span class="description">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M18.47 16.83L18.86 19.99C18.96 20.82 18.07 21.4 17.36 20.97L13.17 18.48C12.71 18.48 12.26 18.45 11.82 18.39C12.56 17.52 13 16.42 13 15.23C13 12.39 10.54 10.09 7.49997 10.09C6.33997 10.09 5.26997 10.42 4.37997 11C4.34997 10.75 4.33997 10.5 4.33997 10.24C4.33997 5.68999 8.28997 2 13.17 2C18.05 2 22 5.68999 22 10.24C22 12.94 20.61 15.33 18.47 16.83Z" stroke="#F10039" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M13 15.2298C13 16.4198 12.56 17.5198 11.82 18.3898C10.83 19.5898 9.26 20.3598 7.5 20.3598L4.89 21.9098C4.45 22.1798 3.89 21.8098 3.95 21.2998L4.2 19.3298C2.86 18.3998 2 16.9098 2 15.2298C2 13.4698 2.94 11.9198 4.38 10.9998C5.27 10.4198 6.34 10.0898 7.5 10.0898C10.54 10.0898 13 12.3898 13 15.2298Z" stroke="#F10039" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
                چت و گفتگو کاربران</span>

                <div class="sidebar__top position-relative">
                    <input id="chat-search" type="search" placeholder="جستجو پیام و مخاطب ...">
                    <div id="chat-search-box"></div>

                </div>
                <div class="user-list" data-tabindex="users">
                    <div class="tab-title ">
                        <div class="tab-title__item active" data-tab="all" data-parent="users">
                            <span><em id="all-user-count">5</em>همه</span>
                            <span>All</span>
                        </div>
{{--                        <div class="tab-title__item btn-show-contacts" data-tab="contacts" data-parent="users" id="tab-contacts" >--}}
{{--                            <span><em id="contacts-count">0</em>مخاطبان</span>--}}
{{--                            <span>Contacts</span>--}}
{{--                        </div>--}}
{{--                        <div class="tab-title__item" data-tab="archive" data-parent="users">--}}
{{--                            <span><em id="archive-user-count">5</em>پیام های آرشیو</span>--}}
{{--                            <span>ArchiveChats</span>--}}
{{--                        </div>--}}
                    </div>
                    <div class="tab-content">
                        <div data-tabc="all" data-parent="users">
                            <ul class="user-all h-100">
                            </ul>
                        </div>
                        <div class="user-archive-container" data-tabc="archive" data-parent="users">
                            <ul class="user-archive">
                            </ul>
                        </div>
                        <div class="user-contacts-list" data-tabc="contacts" data-parent="users">
                            <ul class="user-archive">
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="chat-history">
                <div class="chat-history__header">
                    <div class="user-info">
                        <span class="btn-menu d-lg-none"><i class="icon-list"></i></span>
                        <div class="user-info-text">
                            <h2>لطفا یکی از کاربران را انتخاب کنید</h2>
                            <span class="user-status">
                                <em></em>
                                <em></em>
                            </span>
                        </div>
                    </div>

                    <div class="btn-more">
                        <i class="icon-points"></i>
                        <div class="popup-items">
                            <div class="item" data-event="addToArchive">آرشیو چت</div>
                        </div>
                    </div>
                </div>
                <div class="chat-history__body">

                </div>
                <div class="chat-history__form">
                    <form autocomplete="off" action="" id="send-message-form" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="chat_id" id="current_chat_id" value="">
{{--                        <span class="emoji-panel" style="padding-top: 5px;">☺️</span>--}}

                        <span data-tippy-content="ارسال فایل ضمیمه" class="btn-attach">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M10.1667 9.83254L8.99162 11.0075C8.34162 11.6575 8.34162 12.7159 8.99162 13.3659C9.64162 14.0159 10.7 14.0159 11.35 13.3659L13.2 11.5159C14.5 10.2159 14.5 8.10755 13.2 6.79922C11.9 5.49922 9.79164 5.49922 8.4833 6.79922L6.46665 8.81587C5.34998 9.93254 5.34998 11.7409 6.46665 12.8575"  stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M9.99996 18.3327C14.6023 18.3327 18.3333 14.6017 18.3333 9.99935C18.3333 5.39698 14.6023 1.66602 9.99996 1.66602C5.39759 1.66602 1.66663 5.39698 1.66663 9.99935C1.66663 14.6017 5.39759 18.3327 9.99996 18.3327Z"  stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
</svg>

                            </span>

                        <div>

                                <textarea autocomplete="off" id="input-message-text" class="input-message" type="text"
                                          placeholder="چیزی بنویسید ..." rows="1"></textarea>
                            <div class="attach-container">
                                <label for="file">
                                        <span class="choose-file" data-type="photo"
                                              data-tippy-content="انتخاب تصویر"><i class="icon-camera"></i></span>
                                    <span class="choose-file" data-type="video"
                                          data-tippy-content="انتخاب ویدئو"><i class="icon-video-pl"></i></span>
                                    <span class="choose-file" data-type="audio"
                                          data-tippy-content="انتخاب صوت"><i class="icon-head-phone"></i></span>
                                    <span class="choose-file" data-type="document"
                                          data-tippy-content="انتخاب فایل"><i class="icon-blank-file"></i></span>
                                    <input id="file" class="input-attach input-attach-file" type="file">
                                </label>
                                <span id="file-name-selected">لطفا یک فایل انتخاب کنید...</span>
                            </div>
                        </div>
                        <button data-tippy-content="ارسال پیام" type="submit">

{{--                            <i class="icon-help-arr-t-r">--}}


                                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M12.075 3.52584L4.94166 7.09251C1.74166 8.69251 1.74166 11.3092 4.94166 12.9092L12.075 16.4758C16.875 18.8758 18.8333 16.9092 16.4333 12.1175L15.7083 10.6758C15.525 10.3092 15.525 9.70084 15.7083 9.33418L16.4333 7.88418C18.8333 3.09251 16.8667 1.12584 12.075 3.52584Z" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M15.4667 10H10.9667" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
{{--                            </i>--}}

                        </button>

                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<input type="hidden" name="_me" value="{{ auth()->id() }}">

{{-- Mobile Bottom Navigation --}}
<nav class="chat-bottom-nav">
    <a href="{{ url('/profile') }}" class="chat-bottom-nav__item">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 12C14.7614 12 17 9.76142 17 7C17 4.23858 14.7614 2 12 2C9.23858 2 7 4.23858 7 7C7 9.76142 9.23858 12 12 12Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M20.5899 22C20.5899 18.13 16.7399 15 11.9999 15C7.25991 15 3.40991 18.13 3.40991 22" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span>پروفایل</span>
    </a>
    <a href="{{ url('/chats') }}" class="chat-bottom-nav__item active">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M8.5 19H8C4 19 2 18 2 13V8C2 4 4 2 8 2H16C20 2 22 4 22 8V13C22 17 20 19 16 19H15.5C15.19 19 14.89 19.15 14.7 19.4L13.2 21.4C12.54 22.28 11.46 22.28 10.8 21.4L9.3 19.4C9.14 19.18 8.77 19 8.5 19Z" stroke="#F10039" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span>پیام‌ها</span>
    </a>
    <a href="{{ url('/competitions') }}" class="chat-bottom-nav__item">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M13 2L3 14H12L11 22L21 10H12L13 2Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span>مسابقات</span>
    </a>
    <a href="{{ url('/dashboard') }}" class="chat-bottom-nav__item">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M9 22H15C20 22 22 20 22 15V9C22 4 20 2 15 2H9C4 2 2 4 2 9V15C2 20 4 22 9 22Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M7.33008 14.49L9.71008 11.4C10.0501 10.96 10.6801 10.88 11.1201 11.22L12.9501 12.66C13.3901 13 14.0201 12.92 14.3601 12.49L16.6701 9.51" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span>داشبورد</span>
    </a>
</nav>

{{-- Request Loader Screen --}}
<div class="request-loader">
    <div class="loader-screen">
        <div class="loader-animation">
            <div class="loader-circle"></div>
        </div>
    </div>
</div>
<script src="https://js.pusher.com/7.0/pusher.min.js"></script>
<script src="{{ asset('assets/js/persian-date.min.js') }}"></script>
<script src="{{ asset('assets/js/app.js') }}"></script>
<script>
    let currentChatId = null; // Global variable to hold the currently active chat ID

    function manageMessagesTick(isMe, seen) {
        if (!isMe) {
            return ''; // No ticks for messages sent by others
        }
        // The parent span already has class "status read" if seen is true,
        // so we just need to return the appropriate icon.
        if (seen) {
            return `<i class="fa fa-check-double"></i>`; // Double tick for seen
        } else {
            return `<i class="fa fa-check"></i>`; // Single tick for sent/delivered
        }
    }

    function getMessageDayKey({ day_key, date, created_at }) {
        if (day_key) {
            return day_key;
        }

        if (created_at) {
            return new persianDate(new Date(created_at)).format('YYYY/MM/DD');
        }

        if (date && date.includes('-')) {
            return date.split('-')[0].trim();
        }

        return date || '';
    }

    function getMessageDayLabel(message) {
        if (message.day_label) {
            return message.day_label;
        }

        if (message.created_at) {
            return new persianDate(new Date(message.created_at)).format('dddd، DD MMMM');
        }

        return getMessageDayKey(message);
    }

    function getMessageTimeLabel({ time, created_at, date }) {
        if (time) {
            return time;
        }

        if (created_at) {
            return new persianDate(new Date(created_at)).format('HH:mm');
        }

        if (date && date.includes('-')) {
            return date.split('-')[1].trim();
        }

        return date || '';
    }

    function ChatDaySeparatorComponent(message) {
        const dayKey = getMessageDayKey(message);
        const dayLabel = getMessageDayLabel(message);

        return `<div class="chat-day-separator" data-day-key="${dayKey}">
                    <span class="chat-day-separator__label">${dayLabel}</span>
                </div>`;
    }

    function updateChatCardWidths(context = document) {
        $(context).find(".chat-card").each(function () {
            let parentWidth = $(this).width();
            let messageWidth = $(this).find(".message").width();
            if (messageWidth > parentWidth) {
                $(this).find(".message").addClass("full-width");
            }
        });
    }

    function appendMessageInHistory(messages) {
        let chatHistoryContainer = $(".chat-history__body");
        let chatList = "";
        let currentDayKey = null;

        messages.forEach((message) => {
            const messageDayKey = getMessageDayKey(message);

            if (messageDayKey && messageDayKey !== currentDayKey) {
                chatList += ChatDaySeparatorComponent(message);
                currentDayKey = messageDayKey;
            }

            chatList += ChatCardComponent(message);
        });

        chatHistoryContainer.html(chatList);
        updateChatCardWidths(chatHistoryContainer);
        chatHistoryContainer.scrollTop(chatHistoryContainer[0].scrollHeight);
    }

    function ChatCardComponent({ id, contentType, message, seen, from_id, Isme, created_at, time, date }) {
        let isMe = Isme;
        let onlyText = false;
        let messageHandle = "";

        switch (contentType) {
            case "text":
                messageHandle = message[contentType];
                onlyText = true;
                break;

            case "photo":
                messageHandle = `<img src="${message[contentType].preview}" alt="">
                                    <a target="_blank" href="${message[contentType].original}"><i
                                    class="icon-download-under-border"></i></a>`;
                break;

            case "video":
                messageHandle = `
                    <video controls width="100%">
                        <source src="${message.original}" type="video/mp4">
                        مرورگر شما از ویدیو پشتیبانی نمی‌کند.
                    </video>
                    <a href="${message.original}" target="_blank" download>
                        <i class="icon-download-under-border"></i>
                    </a>`;
                break;

            case "audio":
                // تولید داینامیک ۲۴ نوار موج صوتی با استایل چرخشی ۱ تا ۴
                let waveformBars = "";
                for (let i = 1; i <= 40; i++) {
                    let styleNum = (i % 4) === 0 ? 4 : (i % 4);
                    waveformBars += `<span class="wave-bar style-${styleNum}"></span>`;
                }

                // توجه: کلاس های me/user بر اساس فرستنده در کانتینر اصلی اعمال می شوند،
                // در اینجا ساختار داخلی پلیر استاندارد را قرار می دهیم.
                messageHandle = `
                    <div class="audio-player-wrapper">
                        <button class="btn-audio-toggle" type="button">
                            <i class="fa fa-play"></i>
                        </button>
                        <div class="audio-waveform">
                            ${waveformBars}
                        </div>
                    </div>
                    <audio id="voice-message-${id}" src="${message.original}" preload="metadata"></audio>
                `;
                break;

            case "document":
                messageHandle = `
                    <a href="${message.original}" target="_blank" download>
                        <i class="icon-file"></i> <strong>دانلود فایل</strong>
                    </a>
                    <small>(${(message.size / 1024).toFixed(1)} KB)</small>`;
                break;

            default:
                messageHandle = `<span>نوع ناشناخته</span>`;
                break;
        }

        let tickTemplate = manageMessagesTick(isMe, seen);

        // اگر محتوا صوتی (audio) باشد، کلاس اختصاصی standard-audio-player را به کامپوننت چت کارت اضافه میکنیم
        let audioClass = contentType === "audio" ? "standard-audio-player" : "";

        return `<div class="chat-card ${isMe ? "me" : "user"} ${!onlyText ? "w-50" : ""} ${audioClass}" data-id="voice-message-${id}" data-seen="${seen}">
                    <span class="message ${!onlyText ? "full-width" : ""}">${messageHandle}</span>
                    <span class="date">${getMessageTimeLabel({ time, created_at, date })}</span>
                    <span class="status read">
                        ${tickTemplate}
                    </span>
                </div>`;
    }

    function addNewMessageToHistory(data) {
        let historyContainer = $(".chat-history__body");

        if (!data || !data.message) {
            console.error("Invalid data passed to addNewMessageToHistory:", data);
            return;
        }

        const normalizedMessage = { ...data.message, message: data.message.content };
        const messageDayKey = getMessageDayKey(normalizedMessage);
        const lastDayKey = historyContainer.find(".chat-day-separator").last().data("day-key");

        if (messageDayKey && messageDayKey !== lastDayKey) {
            historyContainer.append(ChatDaySeparatorComponent(normalizedMessage));
        }

        historyContainer.append(ChatCardComponent(normalizedMessage));
        updateChatCardWidths(historyContainer);
        historyContainer.scrollTop(historyContainer[0].scrollHeight);
    }

    document.addEventListener('DOMContentLoaded', function() {
        // When a user is selected from the list
        document.querySelector('.user-list').addEventListener('click', function(e) {
            let target = e.target.closest('.user-card');
            if (target) {
                let chatId = target.dataset.id;
                document.getElementById('current_chat_id').value = chatId;
                // Also update the global currentChatId if it's used elsewhere
                currentChatId = chatId;
            }
        });

        // Audio player functionality
        document.addEventListener('click', function(e) {
            let toggleButton = e.target.closest('.btn-audio-toggle');
            if (toggleButton) {
                const chatCard = toggleButton.closest('.chat-card');
                // The data-id on the chat-card for audio messages is "voice-message-{id}"
                const messageId = chatCard.dataset.id;
                const audio = document.getElementById(messageId);

                if (audio) {
                    if (audio.paused) {
                        // Pause all other playing audios
                        document.querySelectorAll('audio').forEach(otherAudio => {
                            if (otherAudio !== audio && !otherAudio.paused) {
                                otherAudio.pause();
                                const otherToggleButton = otherAudio.closest('.chat-card').querySelector('.btn-audio-toggle i');
                                if (otherToggleButton) {
                                    otherToggleButton.classList.remove('fa-pause');
                                    otherToggleButton.classList.add('fa-play');
                                }
                            }
                        });

                        audio.play();
                        toggleButton.querySelector('i').classList.remove('fa-play');
                        toggleButton.querySelector('i').classList.add('fa-pause');
                    } else {
                        audio.pause();
                        toggleButton.querySelector('i').classList.remove('fa-pause');
                        toggleButton.querySelector('i').classList.add('fa-play');
                    }

                    audio.onended = () => {
                        toggleButton.querySelector('i').classList.remove('fa-pause');
                        toggleButton.querySelector('i').classList.add('fa-play');
                    };
                }
            }
        });
    });
</script>
</body>
</html>
