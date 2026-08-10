//Request Loader Screen
function showLoader() {
    $(".request-loader").fadeIn(300);
}
function closeLoader() {
    $(".request-loader").fadeOut(300);
}

//global variabels
var userListChats = "";
var currentChatId = "";
var userChatStatus = "all";
const searchParams = new URLSearchParams(window.location.search);
let isFirstLoad = true; //
let isSending = false; // برای بررسی ارسال پیام
var myFile = "";
var FileType = "";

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

    $(".btn-attach").click(function () {
        $(".input-message").slideToggle("fast");
        $(".emoji-panel").toggleClass("unvisible");
        $(".attach-container").slideToggle("fast", function () {
            if ($(this).is(":visible")) {
                $(this).css("display", "flex");
                // پاک‌سازی فایل و مقدار متغیر هنگام باز شدن
                myFile = "";
                $("#file").val("");
            }
        });
    });

});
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

document.addEventListener('DOMContentLoaded', (event) => {
    if (document.querySelector('ul.user-all')) {
        new MiniBar('ul.user-all');
    }
    if (document.querySelector('ul.user-archive')) {
        new MiniBar("ul.user-archive");
    }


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
            userListChats = result;
            if (ChatListStatus!==2) {
                updateUserList(result);
            }
            renderContactsList(result)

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
    let chatCard = $(`[data-id='${lastMessageID}']`);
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
    $(`li[data-id=${currentChatId}]`).css("background-color:red")

    changeUserTopData(userData[0]);
    fetchMessagesUser(currentChatId);
}


function changeUserTopData({ displayName, avatar, isOnline, lastSeen }) {
    let userInfo = $(".user-info");
    let profile = userInfo.find("img");
    let username = userInfo.find("h2");
    let status = $(userInfo.find("span")[1]);
    console.log(status)
    profile.attr("src", avatar);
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
            messageHandle = `<img src="${message[contentType].preview}" alt="" style="display:block;width:100%;height:100%;object-fit:cover;">
                             <a class="media-download" target="_blank" href="${message[contentType].original}"><i class="icon-download-under-border"></i></a>`;
            break;

        case "video":
            messageHandle = `
                <video controls style="display:block;width:100%;height:100%;object-fit:cover;">
                    <source src="${message.original}" type="video/mp4">
                </video>`;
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

    const timeLabel = parseMsgTimeLabel(msg);
    const tickTemplate = manageMessagesTick(isMe, seen);
    const audioClass = contentType === "audio" ? "standard-audio-player" : "";
    const isMedia = contentType === "photo" || contentType === "video";
    const mediaClass = isMedia ? "chat-card--media" : "";

    const footer = `<div class="message-footer ${isMedia ? "message-footer--overlay" : ""}">
                        <span class="date">${timeLabel}</span>
                        <span class="status ${seen ? 'read' : ''}">${tickTemplate}</span>
                    </div>`;

    return `<div class="chat-card ${isMe ? "me" : "user"} ${!onlyText ? "w-50" : ""} ${audioClass} ${mediaClass}" data-id="voice-message-${id}" data-seen="${seen}">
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


$(".chat-history__body").on("scroll click", function () {

        if (isPartiallyVisible($(this))) {
            let seen = $(this).data("seen");
            let userMessage = $(this).hasClass("user");
            if (!seen && userMessage) {
                seenMessageRequest(
                    $(this).data("id"),
                    currentChatId,
                    function (data) {
                        let chatCard = $(`[data-id='${data}']`);
                        chatCard.data("seen", 1);
                        chatCard.find(".status").addClass("read");
                    }
                );
            }
        }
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

$("#chat-search").keyup(function (){
    var text = $(this).val();
    if (text.length > 2){
        $("#chat-search-box").fadeIn(200);
        let url = `/api/users/search?username=${text}`;
        $.ajax({
            url: url,
            type: "GET",
            dataType: "json",
            success: function (result) {
                let html = "<div>";
                for(var i = 0; i < result.users.length; i++){
                    var user = result.users[i];
                    html += "<h6 class='chat-search-user' style='margin: 10px'><a href='/api/chat/create/"+user.id+"'>"+user.displayName+"</a></h6><hr>";
                }
                html+="</div>";
                $("#chat-search-box").html(html);
            },
            error(error) {},
        });
        console.log(text);
    }else {
        $("#chat-search-box").fadeOut(200);
    }
});


$("#send-message-form").submit(function (e) {

    e.preventDefault();

    if (isSending) {
        return;
    }

    if (currentChatId) {
        const inputMessage = $("#input-message-text");
        const inputMessageDisplay = inputMessage.css("display");
        isSending = true; // قبل از ارسال، ارسال را غیر فعال می‌کنیم


        const resetSending = function () { isSending = false; };

        if (inputMessageDisplay == "none") {
            sendMessage(
                { type: FileType, body: myFile },
                function (data) { addNewMessageToHistory(data); isSending = false; },
                resetSending
            );
        } else {
            const inputMessageText = inputMessage.val();
            sendMessage(
                { body: inputMessageText },
                function (data) { addNewMessageToHistory(data); isSending = false; },
                resetSending
            );
        }
    }
    else{
        console.error("Invalid currentChatId TO Send Message:", currentChatId);
        return;
    }
});

function readURL(e) {
    myFile = "";
    if (this.files && this.files[0]) {
        myFile = this.files[0];
        FileType = $("#file").attr("data-type") || "document";
        console.log("[readURL] file:", myFile.name, "type:", FileType, "currentChatId:", currentChatId);
        autoSendFile();
    } else {
        console.log("[readURL] no file selected");
    }
}

function autoSendFile() {
    console.log("[autoSendFile] currentChatId:", currentChatId, "myFile:", myFile ? myFile.name : "empty", "isSending:", isSending);
    if (!currentChatId || !myFile || isSending) {
        console.warn("[autoSendFile] aborted - guard failed");
        return;
    }

    // Close attach panel, restore text input
    $(".attach-container").slideUp("fast");
    $(".input-message").slideDown("fast");
    $(".emoji-panel").removeClass("unvisible");

    // Insert pending (uploading) bubble immediately
    const pendingId = "pending-" + Date.now();
    const pendingBubble = buildPendingBubble(pendingId, myFile, FileType);
    const historyContainer = $(".chat-history__body");
    historyContainer.append(pendingBubble);
    historyContainer.scrollTop(historyContainer[0].scrollHeight);

    isSending = true;
    const fileToSend = myFile;
    const typeToSend = FileType;
    myFile = "";
    FileType = "";
    $("#file").val("");

    console.log("[autoSendFile] calling sendMessage type:", typeToSend);
    sendMessage(
        { type: typeToSend, body: fileToSend },
        function (data) {
            console.log("[autoSendFile] success, data:", data);
            $(`#${pendingId}`).remove();
            try {
                addNewMessageToHistory(data);
            } catch(e) {
                console.error("[autoSendFile] addNewMessageToHistory threw:", e);
            }
            isSending = false;
        },
        function (err) {
            $(`#${pendingId}`).remove();
            isSending = false;
            console.error("[autoSendFile] upload AJAX failed:", err.status, err.responseText);
        }
    );
}

function buildPendingBubble(id, file, type) {
    const isMedia = type === "photo" || type === "video";
    let previewHTML = "";

    if (type === "photo") {
        const localURL = URL.createObjectURL(file);
        previewHTML = `<img src="${localURL}" alt="" style="display:block;width:100%;height:100%;object-fit:cover;filter:brightness(0.65);">`;
    } else if (type === "video") {
        previewHTML = `<div class="pending-file-info"><i class="fa fa-film"></i></div>`;
    } else if (type === "audio") {
        previewHTML = `<div class="pending-file-info"><i class="fa fa-music"></i><span>${file.name}</span></div>`;
    } else {
        previewHTML = `<div class="pending-file-info"><i class="fa fa-file"></i><span>${file.name}</span></div>`;
    }

    return `<div id="${id}" class="chat-card me w-50 ${isMedia ? "chat-card--media" : ""} pending-upload">
                <span class="message ${!isMedia ? "full-width" : ""}">${previewHTML}</span>
                <div class="upload-spinner"><i class="fa fa-spinner fa-spin"></i></div>
                <div class="message-footer ${isMedia ? "message-footer--overlay" : ""}">
                    <span class="date">در حال ارسال...</span>
                    <span class="status"></span>
                </div>
            </div>`;
}

function sendMessage(
    { type = "text", chat_id = currentChatId, body = null },
    callback,
    errorCallback
) {
    let data = new FormData();
    data.append(type, body);
    data.append("type", type);
    data.append("chat_id", chat_id);

    $.ajax({
        url: "/api/chat/sendMessage",
        type: "POST",
        data: data,
        processData: false,
        contentType: false,
        success: function (response) {
            const result = response.result;
            if (!result) {
                console.error("sendMessage: unexpected response", response);
                if (errorCallback) errorCallback(response);
                return;
            }
            if (type === "text") {
                $("#send-message-form")[0].reset();
                $("#input-message-text").focus();
            }
            callback(result);
        },
        error: function (xhr) {
            console.error("sendMessage AJAX error:", xhr.status, xhr.responseText);
            if (errorCallback) errorCallback(xhr);
        },
    });
}

function addNewMessageToHistory(data) {

    let historyContainer = $(".chat-history__body");

    if (!data || !data.message) {
        console.error(data);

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

    historyContainer.append(ChatCardComponent(normalizedMsg));
    historyContainer.scrollTop(historyContainer[0].scrollHeight);

}

function getCsrfToken() {
    return $('input[name="_token"]').val();
}
function getMeID() {
    return $('input[name="_me"]').val();
}

if ($(".chat-main").length) {
    const pusher = new Pusher("634db8939f809db260ff", {
        cluster: "eu",
        authEndpoint: "/broadcasting/auth",
        auth: {
            headers: {
                "X-CSRF-TOKEN": getCsrfToken(),
            },
        },
    });

    const privateChannel = pusher.subscribe(`private-iChat.${getMeID()}`);

    privateChannel.bind("newMessage", function ({ message }) {
        handleNewMessagePusher(message);
    });
}

function handleNewMessagePusher({ result }) {
    const { message } = result;
    message.Isme = message.from == "User_"+getMeID();
    if (message.from === currentChatId) {
        const data = {
            message: {
                ...message,
                message: message.content,
                from_id: message.from,
            },
        };
        addNewMessageToHistory(data);

        $(".chat-history__body .chat-card.me").each(function () {
            // برای هر کارت چت با کلاس 'me'، بخش '.status' را پیدا می‌کنیم
            const statusElement = $(this).find(".status");

            // اگر بخش '.status' پیدا شد، محتوای HTML آن را به دو آیکون 'icon-check' تغییر می‌دهیم
            if (statusElement.length) {
                statusElement.html(`<i class="fa fa-check-double"></i>`);
            }
        });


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
        Swal.fire({
            icon: "success",
            title: messages,
        });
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

        const $toggleBtn = $(this);
        const $playerCard = $toggleBtn.closest('.standard-audio-player');

        // پیدا کردن تگ audio بر اساس آیدی ذخیره شده در دیتا یا پیدا کردن تگ داخل خود کارت
        const audioId = $playerCard.attr('data-audio-id') || $playerCard.find('audio').attr('id');
        const audio = document.getElementById(audioId);
        const $icon = $toggleBtn.find('i');

        if (!audio) {
            console.error("فایل صوتی یافت نشد!");
            return;
        }

        // ۱. متوقف کردن تمام صوت‌های دیگر در حال پخش در کل صفحه
        $('audio').each(function() {
            if (this !== audio) {
                this.pause();
                // تغییر آیکون بقیه پلیرها به حالت Play
                const $otherCard = $(this).closest('.standard-audio-player');
                if ($otherCard.length) {
                    $otherCard.find('.btn-audio-toggle i').attr('class', 'fa fa-play');
                }
            }
        });

        // ۲. مدیریت پخش و توقف صوت فعلی
        if (audio.paused) {
            audio.play();
            $icon.attr('class', 'fa fa-pause'); // آیکون پاز شما
        } else {
            audio.pause();
            $icon.attr('class', 'fa fa-play'); // آیکون پلی شما
        }

        // ۳. رویداد پایان یافتن صوت (تنها یک‌بار با متد .off() باند می‌شود تا تکرار نشود)
        $(audio).off('ended').on('ended', function() {
            $icon.attr('class', 'fa fa-play');
        });
    });
});