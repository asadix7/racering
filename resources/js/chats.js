//Request Loader Screen
function showLoader() {
    $(".request-loader").fadeIn(300);
}
function closeLoader() {
    $(".request-loader").fadeOut(300);
}

//global variabels
var userListChats = [];
var currentChatId = "";
var userChatStatus = "all";
const searchParams = new URLSearchParams(window.location.search);
let isFirstLoad = true; //
let isSending = false; // برای بررسی ارسال پیام
var myFile = null;
var FileType = "";
let activePendingId = null;
window.activeUploadXhr = null;   // jqXHR of the current in-flight file upload

function composerElements() {
    return {
        form: $("#send-message-form"),
        textarea: $("#input-message-text"),
        attachContainer: $(".attach-container"),
        composerPanel: $(".composer-panel"),
        sendButton: $(".send-message-button"),
        fileInput: $("#file"),
    };
}

function setSendingState(sending) {
    isSending = sending;
    const { form, sendButton } = composerElements();
    form.toggleClass("is-sending", sending);
    sendButton.prop("disabled", sending);
}

function autoResizeTextarea() {
    const { textarea } = composerElements();
    const el = textarea.get(0);
    if (!el) {
        return;
    }
    el.style.height = "auto";
    el.style.height = Math.min(el.scrollHeight, 120) + "px";
}

function insertTextareaLineBreak(el) {
    const start = el.selectionStart;
    const end = el.selectionEnd;
    const value = el.value;

    el.value = value.substring(0, start) + "\n" + value.substring(end);
    el.selectionStart = el.selectionEnd = start + 1;
    $(el).trigger("input");
}

function closeAttachPanel() {
    const { attachContainer, composerPanel, fileInput } = composerElements();
    composerPanel.removeClass("is-dragover attach-open");
    attachContainer.stop(true).slideUp(250);
    fileInput.val("");
}

function toggleAttachPanel() {
    const { attachContainer, composerPanel } = composerElements();
    attachContainer.stop(true).slideToggle(250, function () {
        if ($(this).is(":visible")) {
            $(this).css("display", "flex");
        }
        composerPanel.toggleClass("attach-open", $(this).is(":visible"));
    });
}

function detectFileType(file) {
    if (!file) {
        return "document";
    }

    const mime = (file.type || "").toLowerCase();
    const fileNameParts = (file.name || "").split(".");
    const ext = (fileNameParts.length ? fileNameParts.pop() : "").toLowerCase();

    if (mime.startsWith("image/") || ["jpg", "jpeg", "png", "gif"].includes(ext)) {
        return "photo";
    }
    if (mime.startsWith("video/") || ["mp4", "mkv", "avi", "mpg", "mpeg", "mov", "3gp"].includes(ext)) {
        return "video";
    }
    if (mime.startsWith("audio/") || ["mp3", "wav", "aac", "ogg", "flac", "m4a", "oga"].includes(ext)) {
        return "audio";
    }

    return "document";
}

function clearComposer() {
    const { textarea } = composerElements();
    textarea.val("");
    autoResizeTextarea();
    myFile = null;
    FileType = "";
    closeAttachPanel();
}

function isTouchDevice() {
    return window.matchMedia("(pointer: coarse)").matches;
}

function syncViewportOffset() {
    if (!window.visualViewport) {
        return;
    }

    const keyboardInset = Math.max(0, window.innerHeight - window.visualViewport.height - window.visualViewport.offsetTop);
    document.documentElement.style.setProperty("--chat-keyboard-offset", `${keyboardInset}px`);
}

function focusComposerIntoView() {
    const { textarea } = composerElements();
    const el = textarea.get(0);
    if (!el) {
        return;
    }

    window.setTimeout(function () {
        el.scrollIntoView({ block: "nearest", behavior: "smooth" });
    }, 150);
}

$(function () {

    // --- ۲. تابع لود لیست مخاطبان از بک‌اندر ---
    function loadContactsList() {
        afterLoadChatsMain(2);

        // renderContactsList(result.users);
    }

    // --- ۳. رندر کردن لیست مخاطبان در سایدبار ---

    // --- ۱. مدیریت کلیک روی دکمه مخاطبان ---
    $(document).on("click", ".btn-show-contacts", function() {
        // تغییر تب به تب مخاطبان (اگر تب را اضافه کردید)
        // $('[data-tab="contacts"]').click();
        loadContactsList();
    });


    // --- ۴. مدیریت کلیک روی یک مخاطب برای شروع چت ---
    // $(document).on("click", ".contact-item", function() {
    //     let userId = $(this).data("id");
    //     let userName = $(this).data("name");
    //     let userAvatar = $(this).data("avatar");
    //
    //     // الف) آپدیت URL
    //     currentChatId = userId;
    //     const url = new URL(window.location.href);
    //     url.searchParams.set('chat_id', userId);
    //     window.history.pushState({}, document.title, url);
    //
    //     // ب) تغییر ظاهر هدر چت
    //     changeUserTopData({
    //         displayName: userName,
    //         avatar: userAvatar,
    //         isOnline: false,
    //         lastSeen: ""
    //     });
    //
    //     // ج) پاک کردن پیام‌های قبلی و لود پیام‌های جدید
    //     $(".chat-history__body").html("");
    //     fetchMessagesUser(userId);
    //
    //     // د) بستن لیست مخاطبان و برگشت به تب "همه" (اختیاری)
    //     $('[data-tab="all"]').click();
    // });
});
$(function () {
    $(".btn-attach").on("click keydown", function (e) {
        if (e.type === "keydown" && e.key !== "Enter" && e.key !== " ") {
            return;
        }
        e.preventDefault();
        if (isSending) {
            return;
        }
        toggleAttachPanel();
    });
});

if (document.querySelector(".emoji-panel")) {
    new EmojiPicker({
        trigger: [
            {
                selector: ".emoji-panel",
                insertInto: ".input-message",
            },
        ],
        closeButton: true,
        specialButtons: "#dd293fff",
    });
}

document.addEventListener('DOMContentLoaded', (event) => {
    if (document.querySelector('ul.user-all')) {
        new MiniBar('ul.user-all');
    }
    if (document.querySelector('ul.user-archive')) {
        new MiniBar("ul.user-archive");
    }


});

$(function () {
    const { textarea, composerPanel } = composerElements();

    autoResizeTextarea();

    textarea.on("input", autoResizeTextarea);
    textarea.on("beforeinput", function (e) {
        const originalEvent = e.originalEvent || e;

        // Mobile virtual keyboards commonly emit beforeinput instead of a
        // keydown event for their return key. Keep the newline in the
        // textarea so it is not interpreted as form submission.
        if (isTouchDevice() && ["insertLineBreak", "insertParagraph"].includes(originalEvent.inputType)) {
            e.preventDefault();
            insertTextareaLineBreak(this);
        }
    });
    textarea.on("focus", function () {
        syncViewportOffset();
        focusComposerIntoView();
    });
    textarea.on("keydown", function (e) {
        if (e.key !== "Enter") {
            return;
        }

        if (isTouchDevice()) {
            // Some mobile keyboards do not commit the newline in a textarea
            // consistently. Insert it explicitly so the second line is never
            // swallowed by the form/keyboard handling.
            e.preventDefault();
            insertTextareaLineBreak(this);
            return;
        }

        if (!e.shiftKey) {
            e.preventDefault();
            $("#send-message-form").trigger("submit");
        }
    });

    if (window.visualViewport) {
        window.visualViewport.addEventListener("resize", syncViewportOffset);
        window.visualViewport.addEventListener("scroll", syncViewportOffset);
        syncViewportOffset();
    }

    // Drag-and-drop on the full chat area for a better UX
    var dragCounter = 0;
    var $dropOverlay = $("#chat-drop-overlay");
    var $chatArea = $(".chat-history");

    $chatArea.on("dragenter", function (e) {
        e.preventDefault();
        e.stopPropagation();
        dragCounter++;
        if (dragCounter === 1) {
            $dropOverlay.addClass("is-active");
        }
    });

    $chatArea.on("dragover", function (e) {
        e.preventDefault();
        e.stopPropagation();
    });

    $chatArea.on("dragleave", function (e) {
        e.preventDefault();
        e.stopPropagation();
        dragCounter--;
        if (dragCounter <= 0) {
            dragCounter = 0;
            $dropOverlay.removeClass("is-active");
        }
    });

    $chatArea.on("drop", function (e) {
        e.preventDefault();
        e.stopPropagation();
        dragCounter = 0;
        $dropOverlay.removeClass("is-active");
        const originalEvent = e.originalEvent || {};
        const dataTransfer = originalEvent.dataTransfer || {};
        const file = dataTransfer.files ? dataTransfer.files[0] : null;
        if (!file) return;
        if (typeof window.chatDropSend === "function") {
            window.chatDropSend(file);
        } else {
            myFile = file;
            FileType = detectFileType(file);
            autoSendFile();
        }
    });
});



tippy("[data-tippy-content]", {
    placement: "top",
    arrow: true,
    animation: "fade",
});

//handle change chat list in side after change status in all or archive
$(".tab-title .tab-title__item").each(function (index, element) {
    // element == this
    $(this).click(function (e) {
        userChatStatus = $(this).data("tab");
        afterLoadChatsMain(getUserChatListStatus());
    });
});

function getUserChatListStatus() {
    switch (userChatStatus) {
        case "archive":
            return 0;
        case "unarchive":
            return 1;
        default:
            return null;
    }
}

$(".chat-main").ready(function () {

    if($(".chat-main").length >0 ){
        afterLoadChatsMain(getUserChatListStatus());
        // setInterval(function () {
        //     afterLoadChatsMain(getUserChatListStatus());
        // }, 10000);
    }

});
function renderContactsList(users) {
    let contactListContainer = $(".user-contacts-list"); // کانتینری که در پاسخ قبلی ساختیم
    let html = "";

    users.forEach(user => {
        html += `
<a href='/api/chat/create/${user.id}'>
                <li class="user-card contact-item" data-id="${user.id}" data-name="${user.displayName}" data-avatar="${user.avatar}">
                    <div class="user-card__img">
                        <img src="${user.avatar}" alt="${user.displayName}" onError="this.src='/assets/img/default.jpg'">
                    </div>
                    <div class="user-card__info">
                        <h2 class="username">
${user.displayName}

</h2>
                        <span class="last-message">برای شروع گفتگو کلیک کنید</span>
                    </div>
                </li>
</a>
<svg width="310" height="1" viewBox="0 0 310 1" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path opacity="0.32" d="M0 0H310V1H0V0Z" />
</svg>
`;
    });

    contactListContainer.html(html);
    $("#contacts-count").text(users.length);
}

function afterLoadChatsMain(ChatListStatus) {
    let url = "/api/chat/list";
    let queryParams = [];

    if (ChatListStatus !== null) {
        queryParams.push(`status=${ChatListStatus}`);
    }

    if (searchParams.has('chat_id')) {
        let SelectedUser = searchParams.get('chat_id');
        queryParams.push(`chat_id=${SelectedUser}`);
    }

    if (queryParams.length > 0) {
        url += `?${queryParams.join('&')}`;
    }

    $.ajax({
        url: url,
        type: "GET",
        dataType: "json",
        success({ result }) {
            userListChats = Array.isArray(result) ? result : [];
            if (ChatListStatus!==2) {
                updateUserList(userListChats);
            }
            renderContactsList(userListChats);

            if (isFirstLoad) {
                loadUserWithUrl();
                isFirstLoad = false;
            }
        },
        error(error) {},
    });
}

function loadUserWithUrl(){
    if(searchParams.has('chat_id')){
         currentChatId =   searchParams.get('chat_id');

        if (window.innerWidth <= 768) {
            $(".sidebar").removeClass("active");
            $(".chat-history").addClass("chat-history--visible");
        }

        selectChatDataFormChatlist(currentChatId)
    }
}
function userChatListCardComponents(userData) {
    const {
        chat_id,
        displayName,
        avatar,
        lastMessage,
        isOnline,
        unreadCount,
        lastSeen,
    } = userData;
    const handleLastMessage = ({ type, message }) => {
        switch (type) {
            case "text":
                return message[type];
            case "photo":
                return `یک تصویر ارسال شده <i class="icon-camera"></i>`;

            default:
                break;
        }
    };

    updateLastMessageSeenStatus(lastMessage)

    const isActive = currentChatId && currentChatId == chat_id ? 'active' : '';

    let unreadCountValue = unreadCount
        ? `<span class="unread">${unreadCount}</span>`
        : false;
    return `<li class="user-card ${isActive}" data-id="${chat_id}">
                <div class="user-card__img ${isOnline ? "active-user" : ""}">
                   <img src="${avatar}" alt="" onError="this.src='/assets/img/default.jpg'">
                                   </div>
                <div class="user-card__info">
                    <h2 class="username">${displayName}</h2>
                    <span class="last-message">${handleLastMessage(
                        lastMessage
                    )}</span>
                </div>
                <div class="user-card__count">
                    <span class="last-view">${lastSeen}</span>
                    ${unreadCountValue ? unreadCountValue : ""}
                </div>
            </li>
<svg width="310" height="1" viewBox="0 0 310 1" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path opacity="0.32" d="M0 0H310V1H0V0Z" />
</svg>
`;
}

function  updateLastMessageSeenStatus(lastMessageData){
    let lastMessageID =lastMessageData.id ;
    let lastMessageSeenStatus =lastMessageData.seen ;
    let isme =lastMessageData.Isme ;
    let chatCard = $(`[data-msg-id='${lastMessageID}']`);
    chatCard.data("seen", lastMessageSeenStatus);

    tickCountTemplate =   manageMessagesTick(isme,lastMessageSeenStatus)
    chatCard.find(".status").addClass("read");
    chatCard.find(".status").html(tickCountTemplate);

}
function updateUserList(userList) {
    let userListContainer = $("ul.user-all");
    if (getUserChatListStatus() !== null) {
        userListContainer = $("ul.user-archive");
    }
    userListCount({ type: "all", count: userList.length });
    userListCount({ type: "archive", count: userList.length });
    let newList = "";
    userList.map((user) => {
        newList += userChatListCardComponents(user);
    });
    userListContainer.html(newList);
}

function userListCount({ type, count }) {
    const elm = `#${type}-user-count`;
    if (count) {
        $(elm).text(count);
    } else {
        $(elm).hide();
    }
}



$(".chat-main").on("click", ".user-card", function () {

    if (!$(this).hasClass('contact-item')) {

        currentChatId = $(this).data("id");

        $('.user-card').removeClass('active');
        $(this).addClass("active");

        const url = new URL(window.location.href);
        url.searchParams.set('chat_id', currentChatId);
        window.history.pushState({}, document.title, url);

        // On mobile: hide sidebar and show chat
        if (window.innerWidth <= 768) {
            $(".sidebar").removeClass("active");
            $(".chat-history").addClass("chat-history--visible");
        }

        selectChatDataFormChatlist(currentChatId);
    }
});

// Mobile: back button shows sidebar again
$(document).on("click", ".btn-menu", function () {
    $(".sidebar").addClass("active");
    $(".chat-history").removeClass("chat-history--visible");
});

function selectChatDataFormChatlist(currentChatId){
    let userData = userListChats.filter(
        (user) => user.chat_id == currentChatId
    );
    if (!userData.length) {
        return;
    }

    $("#current_chat_id").val(currentChatId);
    changeUserTopData(userData[0]);
    $(`.user-card[data-id="${currentChatId}"] .unread`).remove();
    fetchMessagesUser(currentChatId);
}


function changeUserTopData({ displayName, avatar, isOnline, lastSeen, id, username: uname }) {
    let userInfo = $(".user-info");
    let username = userInfo.find("h2");
    let status = $(userInfo.find("span")[1]);
    var profileUrl = uname ? "/@" + uname : "#";

    $("#chat-header-avatar").attr("src", avatar);
    $("#chat-header-avatar-link").attr("href", profileUrl);
    $("#chat-header-name-link").attr("href", profileUrl);
    username.text(displayName);

    isOnline
        ? status.html("<em>آنلاین</em>")
        : status.html(`<em>${lastSeen}</em>`);
}

function fetchMessagesUser(ChatId) {
    let url = `/api/chat/fetchMessages?chat_id=${ChatId}`;
    $.ajax({
        url: url,
        type: "GET",
        dataType: "json",
        success: function (result) {

            let messages = result.messages || [];
            appendMessageInHistory(messages);
            markVisibleMessagesAsSeen();
        },
        error(error) {},
    });
}

function parseMsgDayKey(msg) {
    if (msg.day_key) return msg.day_key;
    if (msg.created_at) {
        return new persianDate(new Date(msg.created_at)).format('YYYY/MM/DD');
    }
    if (msg.date && msg.date.includes('-')) return msg.date.split('-')[0].trim();
    return msg.date || '';
}

function parseMsgDayLabel(msg) {
    if (msg.day_label) return msg.day_label;
    if (msg.created_at) return new persianDate(new Date(msg.created_at)).format('dddd، DD MMMM');
    return parseMsgDayKey(msg);
}

function parseMsgTimeLabel(msg) {
    if (msg.time) return msg.time;
    if (msg.created_at) return new persianDate(new Date(msg.created_at)).format('HH:mm');
    if (msg.date && msg.date.includes('-')) return msg.date.split('-')[1].trim();
    return msg.date || '';
}

function ChatDaySeparator(msg) {
    const key = parseMsgDayKey(msg);
    const label = parseMsgDayLabel(msg);
    return `<div class="chat-day-separator" data-day-key="${key}">
                <span class="chat-day-separator__label">${label}</span>
            </div>`;
}

function appendMessageInHistory(messages) {
    let chatHistoryContainer = $(".chat-history__body");
    let chatList = "";
    let currentDayKey = null;

    messages.forEach((message) => {
        const dayKey = parseMsgDayKey(message);
        if (dayKey && dayKey !== currentDayKey) {
            chatList += ChatDaySeparator(message);
            currentDayKey = dayKey;
        }
        chatList += ChatCardComponent(message);
    });

    chatHistoryContainer.html(chatList);
    $(".chat-card").each(function () {
        let parentWidth = $(this).width();
        let messageWidth = $(this).find(".message").width();
        if (messageWidth > parentWidth) {
            $(this).find(".message").addClass("full-width");
        }
    });
    chatHistoryContainer.scrollTop(chatHistoryContainer[0].scrollHeight);
}

function ChatCardComponent(msg) {
    const { id, contentType, message, seen, from_id, Isme } = msg;
    let isMe = Isme;
    let onlyText = false;
    let messageHandle = "";

    switch (contentType) {
        case "text":
            messageHandle = message[contentType];
            onlyText = true;
            break;

        case "photo":
            messageHandle = `<img src="${message[contentType].preview}" alt="" class="chat-media-thumb" data-original="${message[contentType].original}">`;
            break;

        case "video":
            messageHandle = `<div class="chat-video-thumb" data-src="${message[contentType] ? message[contentType].original : message.original}">
                                <i class="fa fa-play-circle chat-video-play-icon"></i>
                             </div>`;
            break;

        case "audio":
            let waveformBars = "";
            for (let i = 1; i <= 40; i++) {
                let styleNum = (i % 4) === 0 ? 4 : (i % 4);
                waveformBars += `<span class="wave-bar style-${styleNum}"></span>`;
            }
            messageHandle = `
                <div class="audio-player-wrapper">
                    <button class="btn-audio-toggle" type="button">
                        <img class="audio-toggle-icon" src="/assets/img/play-circle-bold.svg" alt="">
                    </button>
                    <div class="audio-waveform">
                        ${waveformBars}
                    </div>
                </div>
                <audio id="voice-message-${id}" src="${message.original}" preload="metadata"></audio>
            `;
            break;

        case "document": {
            const docUrl = message.original || "";
            const docName = message.name || decodeURIComponent(docUrl.split("/").pop()) || "فایل";
            const docSize = message.size ? `<small>(${(message.size / 1024).toFixed(1)} KB)</small>` : "";
            messageHandle = `<a class="chat-doc-link" href="${docUrl}" download="${docName}" target="_blank" rel="noopener noreferrer">
                <i class="icon-file"></i>
                <span class="chat-doc-name">${docName}</span>
                ${docSize}
            </a>`;
            break;
        }

        default:
            messageHandle = `<span>نوع ناشناخته</span>`;
            break;
    }

    const timeLabel = parseMsgTimeLabel(msg);
    const tickTemplate = manageMessagesTick(isMe, seen);
    const audioClass = contentType === "audio" ? "standard-audio-player" : "";
    const isMedia = contentType === "photo" || contentType === "video";
    const mediaClass = isMedia ? "chat-card--media" : "";

    const footer = `<div class="message-footer ${isMedia ? "message-footer--overlay" : ""}">
                        <span class="date">${timeLabel}</span>
                        <span class="status ${seen ? 'read' : ''}">${tickTemplate}</span>
                    </div>`;

    return `<div class="chat-card ${isMe ? "me" : "user"} ${!onlyText ? "w-50" : ""} ${audioClass} ${mediaClass}" data-id="voice-message-${id}" data-msg-id="${id}" data-seen="${seen}">
                <span class="message ${!onlyText ? "full-width" : ""}">${messageHandle}</span>
                ${footer}
            </div>`;
}
function manageMessagesTick(isMe, seen) {
    if (!isMe) return '';
    if (parseInt(seen) === 1) {
        return `<i class="fa fa-check-double"></i>`;
    }
    return `<i class="fa fa-check"></i>`;
}

function isScrolledIntoView(elem) {
    var docViewTop = $(window).scrollTop();
    var docViewBottom = docViewTop + $(window).height();

    var elemTop = $(elem).offset().top;
    var elemBottom = elemTop + $(elem).height();

    return elemBottom <= docViewBottom && elemTop >= docViewTop;
}


function markVisibleMessagesAsSeen() {
    const container = $(".chat-history__body");
    const top = container.scrollTop();
    const bottom = top + container.innerHeight();

    container.find(".chat-card.user").each(function () {
        const card = $(this);
        const alreadySeen = parseInt(card.data("seen"), 10) === 1;
        if (alreadySeen || card.data("requestingSeen")) {
            return;
        }

        const offsetTop = this.offsetTop;
        const offsetBottom = offsetTop + $(this).outerHeight();
        const isVisible = offsetBottom >= top && offsetTop <= bottom;

        if (isVisible) {
            card.data("requestingSeen", true);
            seenMessageRequest(card.data("msg-id"), currentChatId, function (data) {
                let chatCard = $(`[data-msg-id='${data}']`);
                chatCard.data("seen", 1);
                chatCard.data("requestingSeen", false);
                chatCard.find(".status").addClass("read").html(`<i class="fa fa-check-double"></i>`);
            });
        }
    });
}

$(".chat-history__body").on("scroll click", function () {
    markVisibleMessagesAsSeen();
});

function seenMessageRequest(messageID, chatID, callback) {
    let url = `/api/chat/seenMessage?id=${messageID}&chat_id=${chatID}`;
    $.ajax({
        url: url,
        type: "GET",
        dataType: "json",
        success() {
            callback(messageID);
        },
        error(error) {},
    });
}

function isPartiallyVisible(elem) {
    var docViewTop = $(window).scrollTop();
    var docViewBottom = docViewTop + $(window).height();

    var elemTop = $(elem).offset().top;
    var elemBottom = elemTop + $(elem).height();

    return elemBottom >= docViewTop && elemTop <= docViewBottom;
}

$("#file").change(readURL);

function getAcceptedFile(type) {
    let objectType = {
        photo: [".jpg", ".jpeg", ".png", ".gif"],
        video: [".mp4", ".mkv", ".avi", ".mpg", ".mpeg", ".mov", ".3gp"],
        audio: [
            ".mp3",
            ".wav",
            ".aac",
            ".ogg",
            ".flac",
            ".m4a",
            ".aac",
            ".oga",
        ],
        document: [
            ".pdf",
            ".doc",
            ".docx",
            ".gz",
            ".zip",
            ".rar",
            ".7z",
            ".ppt",
            ".pptx",
            ".svg",
            ".tar",
            ".txt",
            ".csv",
        ],
    };

    return objectType[type].toString();
}

$(document).on("click",".choose-file",function (e) {
    e.preventDefault();
    e.stopPropagation();
    let dataType = $(this).data("type");
    let acceptFile = getAcceptedFile(dataType);
    let inputFile = $("#file");
    inputFile.attr("accept", acceptFile);
    inputFile.attr("data-type", dataType);
    FileType = dataType;
    // Programmatically open file picker
    inputFile[0].click();
});

let searchTimer = null;
let searchRequest = null;
let searchVersion = 0;

function cancelContactSearch() {
    searchVersion++;
    clearTimeout(searchTimer);
    if (searchRequest) {
        searchRequest.abort();
        searchRequest = null;
    }
}

$("#chat-search").on("input", function () {
    cancelContactSearch();
    const text = $(this).val().trim().replace(/^@/, "");
    const version = searchVersion;

    if (!text) {
        closeSearchBox();
        updateUserList(userListChats);
        return;
    }

    const query = text.toLowerCase();
    const me = String($('input[name="_me"]').val());
    const matched = userListChats.filter(u =>
        String(u.id) !== me && [u.displayName, u.username].some(value =>
            String(value || "").toLowerCase().includes(query))
    );
    renderSearchResults(matched, text);
    if (text.length < 2) return;

    if (!matched.length) {
        $("#chat-search-box").html('<div class="search-empty">در حال جستجو...</div>').show();
    }
    searchTimer = setTimeout(function () {
        searchRequest = $.ajax({
            url: "/api/chat/search",
            data: { q: text },
            type: "GET",
            dataType: "json",
            success: function (result) {
                if (version !== searchVersion) return;
                const existingIds = new Set(matched.map(u => String(u.chat_id).split("_").pop()));
                const newUsers = (Array.isArray(result.users) ? result.users : [])
                    .filter(u => !existingIds.has(String(u.id)));
                renderSearchResults(matched, text, newUsers);
            },
            error: function (xhr, status) {
                if (status === "abort" || version !== searchVersion) return;
                renderSearchResults(matched, text);
                $("#chat-search-box").append('<div class="search-empty">خطا در جستجوی مخاطبان؛ دوباره تلاش کنید.</div>').show();
            },
            complete: function () {
                if (version === searchVersion) searchRequest = null;
            }
        });
    }, 300);
});

function renderSearchResults(chatMatches, query, newUsers = []) {
    const box = $("#chat-search-box");

    if (!chatMatches.length && !newUsers.length) {
        box.html(`<div class="search-empty">نتیجه‌ای یافت نشد</div>`);
        box.fadeIn(150);
        return;
    }

    let html = "";

    chatMatches.forEach(u => {
        const name = highlightMatch(u.displayName, query);
        html += `<div class="search-result-item" data-chat-id="${u.chat_id}">
                    <div class="search-result-item__avatar">
                        <img src="${escapeSearchHtml(u.avatar)}" alt="" onerror="this.src='/assets/img/default.jpg'">
                    </div>
                    <div class="search-result-item__name">${name}</div>
                 </div>`;
    });

    if (newUsers.length) {
        if (chatMatches.length) {
            html += `<div class="search-divider">مخاطبان جدید</div>`;
        }
        newUsers.forEach(u => {
            const name = highlightMatch(u.displayName, query);
            html += `<div class="search-result-item" data-new-user-id="${u.id}">
                        <div class="search-result-item__avatar">
                            <img src="${escapeSearchHtml(u.avatar || '/assets/img/default.jpg')}" alt="">
                        </div>
                        <div class="search-result-item__name">${name}</div>
                     </div>`;
        });
    }

    box.html(html).fadeIn(150);
}

function escapeSearchHtml(value) {
    return $("<div>").text(String(value || "")).html().replace(/"/g, "&quot;").replace(/\x27/g, "&#39;");
}

function highlightMatch(text, query) {
    text = String(text || "");
    if (!query) return escapeSearchHtml(text);
    const escaped = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return text.split(new RegExp(`(${escaped})`, 'gi')).map((part, index) =>
        index % 2 ? '<mark>' + escapeSearchHtml(part) + '</mark>' : escapeSearchHtml(part)
    ).join('');
}

function closeSearchBox() {
    $("#chat-search-box").fadeOut(100).html("");
    cancelContactSearch();
}

// Click on a matched existing chat
$(document).on("click", ".search-result-item[data-chat-id]", function () {
    const chatId = $(this).data("chat-id");
    $("#chat-search").val("");
    closeSearchBox();
    updateUserList(userListChats);
    // Simulate clicking that user card
    $(`.user-card[data-id="${chatId}"]`).trigger("click");
});

// Click on a new user (start chat)
$(document).on("click", ".search-result-item[data-new-user-id]", function () {
    const userId = $(this).data("new-user-id");
    window.location.href = `/chats?chat_id=User_${encodeURIComponent(userId)}`;
});

// Close search box when clicking outside
$(document).on("click", function (e) {
    if (!$(e.target).closest(".sidebar__top").length) {
        closeSearchBox();
    }
});

// Close on Escape
$(document).on("keydown", function (e) {
    if (e.key === "Escape") {
        $("#chat-search").val("");
        closeSearchBox();
        updateUserList(userListChats);
    }
});


$("#send-message-form").submit(function (e) {
    e.preventDefault();

    if (isSending || !currentChatId) {
        return;
    }

    const inputMessageText = $("#input-message-text").val().trim();

    if (myFile) {
        autoSendFile();
        return;
    }

    if (!inputMessageText) {
        return;
    }

    const pendingId = "pending-" + Date.now();
    activePendingId = pendingId;
    $(".chat-history__body").append(buildPendingTextBubble(pendingId, inputMessageText));
    $(".chat-history__body").scrollTop($(".chat-history__body")[0].scrollHeight);

    setSendingState(true);
    showLoader();

    sendMessage(
        { body: inputMessageText },
        function (data) {
            $(`#${pendingId}`).remove();
            activePendingId = null;
            addNewMessageToHistory(data);
            clearComposer();
            setSendingState(false);
            closeLoader();
            focusComposerIntoView();
        },
        function () {
            $(`#${pendingId}`).remove();
            activePendingId = null;
            setSendingState(false);
            closeLoader();
        }
    );
});

function readURL(e) {
    if (this.files && this.files[0]) {
        myFile = this.files[0];
        FileType = $("#file").attr("data-type") || detectFileType(myFile);
        autoSendFile();
    }
}

function autoSendFile() {
    if (!currentChatId || !myFile || isSending) {
        return;
    }

    const validationError = validateFileBeforeSend(myFile, FileType);
    if (validationError) {
        showChatError(validationError);
        myFile = null;
        return;
    }

    closeAttachPanel();

    const pendingId = "pending-" + Date.now();
    const pendingBubble = buildPendingBubble(pendingId, myFile, FileType);
    const historyContainer = $(".chat-history__body");
    historyContainer.append(pendingBubble);
    historyContainer.scrollTop(historyContainer[0].scrollHeight);

    activePendingId = pendingId;
    setSendingState(true);
    showLoader();
    const fileToSend = myFile;
    const typeToSend = FileType;
    clearComposer();

    window.activeUploadXhr = sendMessage(
        { type: typeToSend, body: fileToSend },
        function (data) {
            $(`#${pendingId}`).remove();
            activePendingId = null;
            addNewMessageToHistory(data);
            setSendingState(false);
            closeLoader();
        },
        function () {
            $(`#${pendingId}`).remove();
            activePendingId = null;
            setSendingState(false);
            closeLoader();
        },
        function (pct) {
            const $b = $(`#${pendingId}`);
            $b.find(".upload-pct").text(pct + "%");
            $b.find(".upload-progress-bar").css("width", pct + "%");
        }
    );
}

function buildPendingTextBubble(id, text) {
    return `<div id="${id}" class="chat-card me pending-upload pending-upload--text">
                <span class="message">${text}</span>
                <div class="upload-spinner"><i class="fa fa-spinner fa-spin"></i></div>
                <div class="message-footer">
                    <span class="date">در حال ارسال...</span>
                    <span class="status"></span>
                </div>
            </div>`;
}

function buildPendingBubble(id, file, type) {
    const isMedia = type === "photo" || type === "video";
    let previewHTML = "";

    if (type === "photo") {
        const localURL = URL.createObjectURL(file);
        previewHTML = `<div class="pending-media-preview">
                            <img src="${localURL}" alt="">
                            <span class="pending-media-loader"><img class="pending-media-loader__icon" src="/assets/img/upload-cancel-photo.svg" alt=""></span>
                        </div>`;
    } else if (type === "video") {
        const localURL = URL.createObjectURL(file);
        previewHTML = `<div class="pending-media-preview pending-media-preview--video">
                            <video src="${localURL}" muted playsinline preload="metadata"></video>
                            <span class="pending-media-loader"><img class="pending-media-loader__icon" src="/assets/img/upload-cancel-photo.svg" alt=""></span>
                        </div>`;
    } else if (type === "audio") {
        let waveformBars = "";
        for (let i = 1; i <= 40; i++) {
            let styleNum = (i % 4) === 0 ? 4 : (i % 4);
            waveformBars += `<span class="wave-bar style-${styleNum}"></span>`;
        }
        return `<div id="${id}" class="chat-card me w-50 standard-audio-player pending-upload">
                    <span class="message full-width">
                        <div class="audio-player-wrapper">
                            <button class="btn-audio-toggle" type="button">
                                <img class="audio-toggle-icon" src="/assets/img/upload-cancel.svg" alt="">
                            </button>
                            <div class="audio-waveform">
                                ${waveformBars}
                            </div>
                        </div>
                    </span>
                    <div class="upload-spinner"><i class="fa fa-spinner fa-spin"></i></div>
                    <div class="message-footer">
                        <span class="date upload-progress-label">در حال ارسال... <span class="upload-pct">0%</span></span><div class="upload-progress-bar-wrap"><div class="upload-progress-bar"></div></div>
                        <span class="status"></span>
                    </div>
                </div>`;
    } else {
        previewHTML = `<div class="pending-file-info"><i class="fa fa-file"></i><span>${file.name}</span></div>`;
    }

    return `<div id="${id}" class="chat-card me w-50 ${isMedia ? "chat-card--media" : ""} pending-upload">
                <span class="message ${!isMedia ? "full-width" : ""}">${previewHTML}</span>
                <div class="upload-spinner"><i class="fa fa-spinner fa-spin"></i></div>
                <div class="message-footer ${isMedia ? "message-footer--overlay" : ""}">
                    <span class="date upload-progress-label">در حال ارسال... <span class="upload-pct">0%</span></span><div class="upload-progress-bar-wrap"><div class="upload-progress-bar"></div></div>
                    <span class="status"></span>
                </div>
            </div>`;
}

const FILE_MAX_MB = 20;
const FILE_ACCEPT = {
    photo:    { exts: ["jpg","jpeg","png","gif"],                           label: "تصویر (JPG، PNG، GIF)" },
    video:    { exts: ["mp4","mkv","avi","mpg","mpeg","mov","3gp"],         label: "ویدئو (MP4، MKV، AVI …)" },
    audio:    { exts: ["mp3","wav","aac","ogg","flac","m4a","oga"],         label: "صوت (MP3، WAV، AAC …)" },
    document: { exts: ["pdf","doc","docx","gz","zip","rar","7z","ppt","pptx","svg","tar","txt","csv"], label: "فایل (PDF، ZIP، DOC …)" },
};

function showChatError(msg) {
    // The /chats page does not load global-scripts, so showDashToast may be missing
    if (typeof showDashToast === "function") {
        showDashToast('error', msg);
        return;
    }
    const $t = $('<div class="dash-toast dash-toast--error"><span class="dash-toast__icon" style="background:#ef4444">✕</span><span class="dash-toast__msg"></span></div>').appendTo('body');
    $t.find('.dash-toast__msg').text(msg);
    setTimeout(() => $t.addClass('show'), 10);
    setTimeout(() => { $t.removeClass('show'); setTimeout(() => $t.remove(), 300); }, 8000);
}

function validateFileBeforeSend(file, type) {
    if (!file) return null;
    const mb = file.size / 1024 / 1024;
    if (mb > FILE_MAX_MB) {
        return `حجم فایل (${mb.toFixed(1)} MB) بیشتر از حد مجاز ${FILE_MAX_MB} مگابایت است`;
    }
    const info = FILE_ACCEPT[type];
    if (info) {
        const ext = (file.name || "").split(".").pop().toLowerCase();
        if (!info.exts.includes(ext)) {
            return `فرمت انتخابی پشتیبانی نمی‌شود. فرمت‌های مجاز: ${info.label}`;
        }
    }
    return null;
}

function parseServerError(xhr, responseJSON) {
    if (xhr && xhr.status === 413) {
        return `حجم فایل بیش از حد مجاز سرور است`;
    }
    // Laravel validation bag: response.ok === false, response.msg is MessageBag
    const bag = responseJSON && (responseJSON.msg || responseJSON.message);
    if (bag) {
        if (typeof bag === "string") return bag;
        // MessageBag has a messages object: { field: ["error …"] }
        const msgs = bag.messages || bag;
        if (typeof msgs === "object") {
            const all = Object.values(msgs).flat();
            if (all.length) {
                // Map common Laravel messages to Persian
                const mapped = all.map(m => {
                    if (/max/.test(m))   return `حجم فایل بیش از ${FILE_MAX_MB} مگابایت است`;
                    if (/mimes|mime/.test(m)) return `فرمت فایل پشتیبانی نمی‌شود`;
                    if (/required/.test(m))   return `فایل یا متن ارسال نشده`;
                    return m;
                });
                return mapped.join(" — ");
            }
        }
    }
    if (xhr && xhr.status >= 500) return "خطای سرور — لطفاً دوباره امتحان کنید";
    if (xhr && xhr.status === 0)  return "اتصال به سرور برقرار نشد";
    return "ارسال با خطا مواجه شد";
}

function sendMessage(
    { type = "text", chat_id = currentChatId, body = null },
    callback,
    errorCallback,
    onProgress
) {
    let data = new FormData();
    data.append(type, body);
    data.append("type", type);
    data.append("chat_id", chat_id);

    let cancelled = false;
    const jqxhr = $.ajax({
        url: "/api/chat/sendMessage",
        type: "POST",
        data: data,
        processData: false,
        contentType: false,
        xhr: function () {
            const xhr = $.ajaxSettings.xhr();
            if (xhr.upload && onProgress) {
                xhr.upload.addEventListener("progress", function (e) {
                    if (e.lengthComputable) {
                        onProgress(Math.round((e.loaded / e.total) * 100));
                    }
                });
            }
            return xhr;
        },
        success: function (response) {
            window.activeUploadXhr = null;
            if (cancelled) return;
            const result = response.result;
            if (!result || result.ok === false) {
                const msg = parseServerError(null, result || response);
                showChatError(msg);
                if (errorCallback) errorCallback(response);
                return;
            }
            if (type === "text") {
                $("#send-message-form")[0].reset();
                $("#input-message-text").focus();
            }
            callback(result);
            bumpChatCardToTop(chat_id);
        },
        error: function (xhr) {
            window.activeUploadXhr = null;
            if (cancelled || xhr.statusText === "abort") return;
            let json = null;
            try { json = JSON.parse(xhr.responseText); } catch (e) {}
            showChatError(parseServerError(xhr, json));
            if (errorCallback) errorCallback(xhr);
        },
    });
    jqxhr.cancel = function () { cancelled = true; jqxhr.abort(); };
    return jqxhr;
}

function addNewMessageToHistory(data) {

    let historyContainer = $(".chat-history__body");

    if (!data || !data.message) {
        console.error("Invalid data passed to addNewMessageToHistory:", data);
        return;
    }

    const { message } = data;
    const normalizedMsg = { ...message, message: message.content };

    const dayKey = parseMsgDayKey(normalizedMsg);
    const lastDayKey = historyContainer.find(".chat-day-separator").last().data("day-key");
    if (dayKey && dayKey !== lastDayKey) {
        historyContainer.append(ChatDaySeparator(normalizedMsg));
    }

    const cardHtml = ChatCardComponent(normalizedMsg);
    historyContainer.append(cardHtml);
    // Re-scroll after any images in the new card finish loading (they start at 0 height)
    historyContainer.children().last().find('img').on('load error', function () {
        historyContainer.scrollTop(historyContainer[0].scrollHeight);
    });
    historyContainer.scrollTop(historyContainer[0].scrollHeight);
    markVisibleMessagesAsSeen();

}

function getCsrfToken() {
    return $('input[name="_token"]').val();
}
function getMeID() {
    return $('input[name="_me"]').val();
}

if ($(".chat-main").length && window.atoritRealtime && window.atoritRealtime.get()) {
    const pusher = window.atoritRealtime.get();

    const privateChannel = pusher.subscribe(`private-iChat.${getMeID()}`);

    privateChannel.bind("newMessage", function ({ message }) {
        handleNewMessagePusher(message);
    });

    privateChannel.bind("messageSeen", function ({ messageId }) {
        const card = $(`[data-msg-id="${messageId}"]`);
        if (card.length) {
            card.data("seen", 1);
            card.find(".status").addClass("read").html(`<i class="fa fa-check-double"></i>`);
        }
    });

    const presenceChannel = pusher.subscribe("presence-online");

    presenceChannel.bind("pusher:member_added", function (member) {
        updateOnlineStatus(member.id, true);
    });

    presenceChannel.bind("pusher:member_removed", function (member) {
        updateOnlineStatus(member.id, false);
    });
}

function updateOnlineStatus(userId, isOnline) {
    const chatId = "User_" + userId;

    // update chat list card dot
    const card = $(`.user-card[data-id="${chatId}"] .user-card__img`);
    if (isOnline) {
        card.addClass("active-user");
    } else {
        card.removeClass("active-user");
    }

    // update header status if this chat is currently open
    if (currentChatId === chatId) {
        const status = $(".user-info span").eq(1);
        if (isOnline) {
            status.html("<em>آنلاین</em>");
        } else {
            // fetch fresh last_seen from already-loaded data
            const userData = userListChats.find((u) => u.chat_id === chatId);
            const lastSeen = userData ? userData.lastSeen : "";
            status.html(`<em>${lastSeen}</em>`);
        }
    }
}

function playNotificationSound() {
    try {
        const snd = new Audio("/assets/sounds/notification.mp3");
        snd.volume = 1;
        snd.play().catch(() => {});
    } catch (e) {}
}

function bumpChatCardToTop(chatId) {
    // Keep the cached list in the same order, so re-renders (search clear, Escape) don't revert it
    const cachedIndex = Array.isArray(userListChats)
        ? userListChats.findIndex((u) => u.chat_id === chatId)
        : -1;
    if (cachedIndex > 0) {
        userListChats.unshift(userListChats.splice(cachedIndex, 1)[0]);
    }
    const card = $(`ul.user-all .user-card[data-id="${chatId}"]`).first();
    if (!card.length) {
        // Conversation not in the list yet (new contact) — reload the list from server
        afterLoadChatsMain(getUserChatListStatus());
        return;
    }
    const separator = card.next("svg");
    const list = card.parent();
    if (card.is(list.children().first())) {
        return;
    }
    list.prepend(separator.length ? separator : "");
    list.prepend(card);
}

function handleNewMessagePusher({ result }) {
    const { message } = result;
    message.Isme = message.from == "User_" + getMeID();

    // Reorder first so a rendering error below can never leave the list stale
    bumpChatCardToTop(message.from);

    if (!message.Isme) {
        playNotificationSound();
    }

    if (message.from === currentChatId) {
        // Chat is open — append to history and mark seen immediately
        const data = {
            message: {
                ...message,
                message: message.content,
                from_id: message.from,
            },
        };
        addNewMessageToHistory(data);
        markVisibleMessagesAsSeen();
    } else {
        // Chat is in the background — bump unread badge and update last message preview
        const card = $(`.user-card[data-id="${message.from}"]`);
        if (card.length) {
            // unread badge
            let badge = card.find(".unread");
            if (badge.length) {
                badge.text(parseInt(badge.text(), 10) + 1);
            } else {
                card.find(".user-card__count").append(`<span class="unread">1</span>`);
            }
            // last message preview
            let preview;
            if (message.contentType === "text") {
                preview = typeof message.content === "object"
                    ? message.content.text
                    : message.content;
            } else if (message.contentType === "photo") {
                preview = "یک تصویر ارسال شده";
            } else if (message.contentType === "audio") {
                preview = "یک صوت ارسال شده";
            } else {
                preview = "یک فایل ارسال شده";
            }
            card.find(".last-message").text(preview);
        }
    }
}

$(".btn-more").click(function () {
    $(".popup-items").toggleClass("show");
});

$(".popup-items .item").each(function (index, element) {
    // element == this
    let event = $(this).find(".item-content").data("event");
    $(this)
        .find(".item-content")
        .click(function () {
            if (typeof window[event] === "function") window[event]();
        });
});

function addToArchive() {
    archiveChatRequest(currentChatId, function (messages) {
        showDashToast('success', messages);
    });
}

function archiveChatRequest(ChatId, callback) {
    let url = `/api/chat/archive?chat_id=${ChatId}`;
    $.ajax({
        url: url,
        type: "GET",
        dataType: "json",
        success({ msg }) {
            callback(msg);
        },
        error(error) {},
    });
}
$(document).ready(function() {
    // شنود کلیک روی بدنه اصلی چت برای پشتیبانی از پیام‌های داینامیک جدید
    $('.chat-history__body').on('click', '.standard-audio-player .btn-audio-toggle', function(e) {
        e.preventDefault();
        if ($(this).closest('.pending-upload').length) return; // handled by cancel handler

        const $toggleBtn = $(this);
        const $playerCard = $toggleBtn.closest('.standard-audio-player');

        // پیدا کردن تگ audio بر اساس آیدی ذخیره شده در دیتا یا پیدا کردن تگ داخل خود کارت
        const audioId = $playerCard.attr('data-audio-id') || $playerCard.find('audio').attr('id');
        const audio = document.getElementById(audioId);

        if (!audio) {
            console.error("فایل صوتی یافت نشد!");
            return;
        }

        // ۱. متوقف کردن تمام صوت‌های دیگر در حال پخش در کل صفحه
        $('audio').each(function() {
            if (this !== audio) {
                this.pause();
                const $otherCard = $(this).closest('.standard-audio-player');
                if ($otherCard.length) {
                    const $otherBtn = $otherCard.find('.btn-audio-toggle');
                    $otherBtn.removeClass('is-playing');
                    $otherBtn.find('.audio-toggle-icon').attr('src', '/assets/img/play-circle-bold.svg');
                    $otherCard.find('.wave-bar').removeClass('wave-bar--played');
                }
            }
        });

        // ۲. مدیریت پخش و توقف صوت فعلی
        const $icon = $toggleBtn.find('.audio-toggle-icon');
        const $bars = $playerCard.find('.wave-bar');
        const totalBars = $bars.length;

        function updateWaveformProgress() {
            if (!audio.duration) return;
            const playedCount = Math.round((audio.currentTime / audio.duration) * totalBars);
            $bars.each(function(i) {
                // RTL flex: bar 0 is rightmost = audio start → light up from index 0 upward
                $(this).toggleClass('wave-bar--played', i < playedCount);
            });
        }

        if (audio.paused) {
            audio.play();
            $toggleBtn.addClass('is-playing');
            $icon.attr('src', '/assets/img/pause-circle-bold.svg');
            $(audio).off('timeupdate.wf').on('timeupdate.wf', updateWaveformProgress);
        } else {
            audio.pause();
            $toggleBtn.removeClass('is-playing');
            $icon.attr('src', '/assets/img/play-circle-bold.svg');
        }

        // ۳. رویداد پایان یافتن صوت
        $(audio).off('ended').on('ended', function() {
            $toggleBtn.removeClass('is-playing');
            $toggleBtn.find('.audio-toggle-icon').attr('src', '/assets/img/play-circle-bold.svg');
            $bars.removeClass('wave-bar--played');
        });
    });

    // ── Waveform seek on click ──
    $('.chat-history__body').on('click', '.standard-audio-player .audio-waveform', function(e) {
        if ($(this).closest('.pending-upload').length) return;

        const $waveform = $(this);
        const $playerCard = $waveform.closest('.standard-audio-player');
        const audioId = $playerCard.attr('data-audio-id') || $playerCard.find('audio').attr('id');
        const audio = document.getElementById(audioId);

        if (!audio || !audio.duration) return;

        const rect = $waveform[0].getBoundingClientRect();
        // RTL: click on right side = beginning, left side = end
        const clickX = e.clientX - rect.left;
        const ratio = 1 - (clickX / rect.width);
        audio.currentTime = ratio * audio.duration;

        // Update waveform progress immediately
        const $bars = $playerCard.find('.wave-bar');
        const totalBars = $bars.length;
        const playedCount = Math.round(ratio * totalBars);
        $bars.each(function(i) {
            $(this).toggleClass('wave-bar--played', i < playedCount);
        });
    });

    // ── Cancel upload ──
    $('.chat-history__body').on('click', '.pending-upload .pending-media-loader, .pending-upload.standard-audio-player .btn-audio-toggle', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const $bubble = $(this).closest('.pending-upload');
        if (window.activeUploadXhr) {
            if (typeof window.activeUploadXhr.cancel === 'function') {
                window.activeUploadXhr.cancel();
            } else {
                window.activeUploadXhr.abort();
            }
            window.activeUploadXhr = null;
        }
        $bubble.remove();
        activePendingId = null;
        // reset blade-side sending state if available
        if (typeof setSending === 'function') setSending(false);
        if (typeof setSendingState === 'function') setSendingState(false);
        if (typeof closeLoader === 'function') closeLoader();
    });

    // ── Lightbox: open photo ──
    $(document).on('click', '.chat-media-thumb', function () {
        const original = $(this).data('original');
        $('#chat-lightbox-img').attr('src', original).show();
        $('#chat-lightbox-video').hide()[0].pause();
        openLightbox();
    });

    // ── Lightbox: open video ──
    $(document).on('click', '.chat-video-thumb', function () {
        const src = $(this).data('src');
        const $video = $('#chat-lightbox-video');
        $('#chat-lightbox-video-src').attr('src', src);
        $video[0].load();
        $video.show();
        $('#chat-lightbox-img').hide().attr('src', '');
        openLightbox();
        $video[0].play();
    });

    // ── Lightbox: close ──
    $(document).on('click', '.chat-lightbox__close, .chat-lightbox__backdrop', function () {
        closeLightbox();
    });
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') closeLightbox();
    });

    function openLightbox() {
        $('#chat-lightbox').fadeIn(200);
        $('body').css('overflow', 'hidden');
    }
    function closeLightbox() {
        const $video = $('#chat-lightbox-video')[0];
        if ($video) $video.pause();
        $('#chat-lightbox').fadeOut(200);
        $('body').css('overflow', '');
    }
});
