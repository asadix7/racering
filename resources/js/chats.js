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
    // --- ۱. مدیریت کلیک روی دکمه مخاطبان ---
    $(document).on("click", "#btn-show-contacts", function() {
        // تغییر تب به تب مخاطبان (اگر تب را اضافه کردید)
        $('[data-tab="contacts"]').click();
        loadContactsList();
    });

    // --- ۲. تابع لود لیست مخاطبان از بک‌اندر ---
    function loadContactsList() {
        showLoader();
        $.ajax({
            url: "/api/users/all", // آدرس API لیست کل کاربران را اینجا وارد کنید
            type: "GET",
            dataType: "json",
            success: function (result) {
                closeLoader();
                renderContactsList(result.users);
            },
            error: function() {
                closeLoader();
                console.error("خطا در دریافت لیست مخاطبان");
            }
        });
    }

    // --- ۳. رندر کردن لیست مخاطبان در سایدبار ---
    function renderContactsList(users) {
        let contactListContainer = $(".user-contacts-list"); // کانتینری که در پاسخ قبلی ساختیم
        let html = "";

        users.forEach(user => {
            html += `
                <li class="user-card contact-item" data-id="${user.id}" data-name="${user.displayName}" data-avatar="${user.avatar}">
                    <div class="user-card__img">
                        <img src="${user.avatar}" alt="${user.displayName}" onError="this.src='/assets/img/default.jpg'">
                    </div>
                    <div class="user-card__info">
                        <h2 class="username">${user.displayName}</h2>
                        <span class="last-message">برای شروع گفتگو کلیک کنید</span>
                    </div>
                </li>`;
        });

        contactListContainer.html(html);
        $("#contacts-count").text(users.length);
    }

    // --- ۴. مدیریت کلیک روی یک مخاطب برای شروع چت ---
    $(document).on("click", ".contact-item", function() {
        let userId = $(this).data("id");
        let userName = $(this).data("name");
        let userAvatar = $(this).data("avatar");

        // الف) آپدیت URL
        currentChatId = userId;
        const url = new URL(window.location.href);
        url.searchParams.set('chat_id', userId);
        window.history.pushState({}, document.title, url);

        // ب) تغییر ظاهر هدر چت
        changeUserTopData({
            displayName: userName,
            avatar: userAvatar,
            isOnline: false,
            lastSeen: ""
        });

        // ج) پاک کردن پیام‌های قبلی و لود پیام‌های جدید
        $(".chat-history__body").html("");
        fetchMessagesUser(userId);

        // د) بستن لیست مخاطبان و برگشت به تب "همه" (اختیاری)
        $('[data-tab="all"]').click();
    });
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
        setInterval(function () {
            afterLoadChatsMain(getUserChatListStatus());
        }, 10000);
    }

});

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
            updateUserList(result);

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
            </li>`;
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
    let currentChatId = $(this).data("id");
    $('.user-card').removeClass('active');
    $(this).addClass("active");
    const url = new URL(window.location.href);
    url.searchParams.set('chat_id', currentChatId);
    window.history.pushState({}, document.title, url);
    selectChatDataFormChatlist(currentChatId);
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
        : status.html(`<em>آخرین فعالیت</em><em>${lastSeen}</em>`);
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

function appendMessageInHistory(messages) {
    let chatHistoryContainer = $(".chat-history__body");
    let chatList = "";
    messages.map((message) => {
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

function ChatCardComponent({ id, contentType, message, seen, from_id ,Isme, date }) {
    let isMe = Isme;
    let onlyText = false;
    let messageHandle = "";


    switch (contentType) {
        case "text":
            messageHandle = message[contentType];
            onlyText = true;
            break;
        case "photo":
            messageHandle = `<img src="${message[contentType].preview}"alt="">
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
            messageHandle = `
                <audio controls style="width: 100%">
                    <source src="${message.original}" type="audio/mpeg">
                    مرورگر شما از پخش صوت پشتیبانی نمی‌کند.
                </audio>
                <a href="${message.original}" target="_blank" download>
                    <i class="icon-download-under-border"></i>
                </a>`;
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



    let tickTemplate =  manageMessagesTick(isMe,seen)

    return `<div class="chat-card ${isMe ? "me" : "user"} ${
        !onlyText ? "w-25" : ""
    }" data-id="${id}" data-seen="${seen}">
                <span class="message ${
        !onlyText ? "full-width" : ""
    }">${messageHandle}</span>
                <span class="date">${date}</span>
                <span class="status read ">
                    ${tickTemplate}
                </span>
            </div>`;
}

function manageMessagesTick(isMe,seen){
    let  showDoubleTick = false
    if(isMe){
        if(parseInt(seen)===1){
            showDoubleTick = true
        }
    }else{
        showDoubleTick = true
    }

    if(showDoubleTick){
        return `<i class="icon-check"></i>
                <i class="icon-check"></i>`;
    }else{
        return `<i class="icon-check"></i> `;
    }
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
    let dataType = $(this).data("type");
    let acceptFile = getAcceptedFile(dataType);
    let inputFile = $("#file");
    inputFile.attr("accept", acceptFile);
    inputFile.attr("data-type", dataType);
    FileType = dataType;
    console.log("choose-file:", FileType);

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


        if (inputMessageDisplay == "none") {
            console.log("send-message-form:", FileType);

            sendMessage(
                { type: FileType, body: myFile },
                function (data) {
                    addNewMessageToHistory(data);
                    isSending = false;

                }
            );
        }
        else {
            const inputMessageText = inputMessage.val();
            sendMessage({ body: inputMessageText }, function (data) {
                addNewMessageToHistory(data);
                isSending = false;

            });
        }
    }
    else{
        console.error("Invalid currentChatId TO Send Message:", currentChatId);
        return;
    }
});

function readURL(e) {
    let filePlaceHolder = $("#file-name-selected");
    myFile="";
    console.log(this.files)
    if (this.files && this.files[0]) {
        let reader = new FileReader();
        reader.readAsDataURL(this.files[0]);
        myFile = this.files[0]; // store file in global variable
        filePlaceHolder.text(myFile.name);

        // به‌روزرسانی نوع فایل
        const selectedFileType = $("#file").attr("data-type");
        $("#file").attr("data-type", selectedFileType || "document"); // مقدار پیش‌فرض در صورت نداشتن نوع
        console.log("Updated data-type:", $("#file").data("type"));

    }
}

function sendMessage(
    { type = "text", chat_id = currentChatId, body = null },
    callback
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
        beforeSend: function () {
            showLoader();
        },
        success: function ({ result }) {
            closeLoader();

            // Reset the form and clear file input after success
            $("#send-message-form")[0].reset();
            myFile = ""; // Clear the global variable
            $("#file").val(""); // Clear the file input field
            type !== "text" && $(".btn-attach").trigger("click");
            $("#input-message-text").focus();

            callback(result);
        },
        error: function (error) {
            closeLoader();
            console.log(error);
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

    const { message } = data ;

    historyContainer.append(
        ChatCardComponent({ ...message, message: message.content })
    );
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
                statusElement.html(`
                            <i class="icon-check"></i>
                            <i class="icon-check"></i>
                        `);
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
