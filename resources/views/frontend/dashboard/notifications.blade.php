@extends('frontend.dashboard.layouts.master')
@inject('requestData', 'Illuminate\Http\Request')
@section('title','اعلانات دریافتی')
@section('content')
                <div class="message-body">
                    <div data-tabindex="messages">
                        <div class="message-body__header">
                            <div class="message-body__header-title">اعلانات دریافت شده</div>


                            <div class="message-body__header-tabs">
                                <div class="tab-title">
                                    <div class="tab-title__item active" data-tab="all" data-parent="messages">همه</div>
                                    <div class="tab-title__item" data-status="1" data-tab="read" data-parent="messages">خوانده شده</div>
                                    <div class="tab-title__item" data-status="0" data-tab="unread" data-parent="messages">خوانده نشده</div>
                                    <div class="tab-title__item"  >
                                        <a href="{{route('dashboard.notifications.readAll')}}">خواندن همه </a>
                                    </div>
                                </div>
                            </div>


                            <div class="message-body__header-search">

                                <form action="" id="FitlerForm">
                                    <input type="hidden" id="notificationType" name="notificationType" value="-1">
                                    <label>
                                        <input class="message-search__input" name="s" type="search" placeholder="جستجو">
                                    </label>
                                    <button class="message-search__button" type="submit"><span class="icon-search"></span></button>
                                </form>
                            </div>
                        </div>
                        <div class="user-comments-tournoment__header-left justify-content-start mb-1">
                            <span>مرتبط با</span>
                            <div class="comments__select">
                                <select id="filterNotifications" name="notificationType">
                                    <option value="-1" @if($requestData->get("notificationType", -1) == -1  ) selected @endif   >نمایش همه</option>
                                    @foreach($notificationsTypes as $key => $notificationsType)
                                        <option @if($requestData->get("notificationType",-1) ==$key ) selected @endif    value="{{$key}}">{{$notificationsType}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="tab-content">
                            <div data-tabc="all" data-parent="messages"></div>
                            <div data-tabc="read" data-parent="messages"></div>
                            <div data-tabc="unread" data-parent="messages"></div>
                        </div>
                    </div>
                    <div class="message-body__pagination"></div>
                </div>
@endsection
@section('script')
    <script>
        let notificationsData = {'page': 1}

        $(document).ready(function(){
            const urlParams = new URLSearchParams(window.location.search);
            if(urlParams.has('s')){
                notificationsData.s = urlParams.get('s');
                $('.message-search__input').val(urlParams.get('s'));
            }
            if(urlParams.has('s')){
                notificationsData.notificationType = urlParams.get('notificationType');
            }

            ajaxNotifications();

            $(document).on('change','#filterNotifications',function(){
                const form = document.getElementById('FitlerForm');
                const input = document.getElementById('notificationType');

                input.value = $(this).val();
                form.submit();
            });


        });
        $(document).on('click','.message-body__pagination li[data-page]',function(){
            //Paginate Tickets
            $('.message-body').addClass('loading');
            notificationsData.page = $(this).data('page');
            ajaxNotifications($('.tab-title__item.active').data('tab'));
        }).on('click','.tab-title__item',function (){
            $('.message-body').addClass('loading');
            notificationsData.page = 1;
            //Filter Notifications
            let status = $(this).data('status');
            if(status !== null){
                notificationsData.status = status;
            }else {
                delete notificationsData['status'];
            }
            ajaxNotifications($(this).data('tab'));
        });

        function ajaxNotifications(tab = 'all'){
            ajaxLoadingTab(`div[data-tabc=${tab}]`);
            $.ajax({
                url: `{{route('dashboard.notifications.ajax')}}`,
                type: "GET",
                data: notificationsData,
                success: function (response){
                    if (response.notifications.length > 0){
                        let html = `<ul class="content-list notification-list">`;
                        response.notifications.forEach(function(notification){
                            html += notificationTypeHandler(notification);
                        });
                        html += `</ul>`;
                        generatePagination('.message-body__pagination',response.currentPage,response.perPage,response.countAll);
                        $(`div[data-tabc=${tab}]`).html(html);
                    }else {
                        $(`div[data-tabc=${tab}]`).html($('.empty-container').html());
                        $(`.message-body__pagination`).html('');
                    }
                    $('.message-body').removeClass('loading');
                },
                error: function (xhr){
                    // showError(xhr.status);
                    $('.message-body').removeClass('loading');
                }
            });
        }
        function notificationTypeHandler(notification){

            switch(notification.type) {
                case "App\\Notifications\\InvitedNotifications":
                    return inviteNotification(notification);
                case "App\\Notifications\\User\\FollowRequestNotification":
                    return followRequestNotification(notification);
                default:
                    return noticeNotification(notification);
            }
        }

        function inviteNotification(notification){
            let html = `<li class="content-list__item ${notification.markedAsRead?'active':''}" data-marked="${notification.markedAsRead}" data-id="${notification.id}" data-invite-id="${notification.data.invite_id}">
                <div class="content-list__item-title">
                    <h4 class="content-list__item-title-text">${notification.data.title}</h4>
                    <span class="content-list__item-title-type">${notification.data.type}</span>
                    <span class="content-list__item-title-date">${notification.createdAt.date}</span>
                    <span class="content-list__item-title-time">${notification.createdAt.time}</span>
                </div>
                <p class="content-list__item-text">
                    ${notification.data.text}
                </p>`;



            if(typeof notification.status !== 'undefined'){
                const code = parseInt(notification.status.code, 10);
                html += `<div class="invite-actions">`;
                if ([1].includes(code)) {
                    html += `<button type="button" data-value="1" name="confirm" class="invite-btn accept-button">تایید</button>
                            <button type="button" data-value="0" name="confirm" class="invite-btn deny-button">رد</button>`;
                }else {
                    html += `<p>وضعیت دعوتنامه «${notification.status.text}» می باشد</p>`;
                }
                html += `</div>`;
            }
                `</li>`;
                return html;
        }
        function followRequestNotification(notification){
            let html = `<li class="content-list__item ${notification.markedAsRead?'active':''}" data-marked="${notification.markedAsRead}" data-id="${notification.id}" data-requester-id="${notification.requesterId}">
                <div class="content-list__item-title">
                    <h4 class="content-list__item-title-text">${notification.data.title}</h4>
                    <span class="content-list__item-title-type">${notification.data.type}</span>
                    <span class="content-list__item-title-date">${notification.createdAt.date}</span>
                    <span class="content-list__item-title-time">${notification.createdAt.time}</span>
                </div>
                <p class="content-list__item-text">${notification.data.text}</p>
                <div class="invite-actions">`;
            if (notification.pending) {
                html += `<button type="button" data-value="1" class="follow-request-btn invite-btn accept-button">تایید</button>
                         <button type="button" data-value="0" class="follow-request-btn invite-btn deny-button">رد</button>`;
            } else {
                html += `<p>این درخواست قبلا بررسی شده است</p>`;
            }
            return html + `</div></li>`;
        }
        function noticeNotification(notification){
            return `<li class="content-list__item ${notification.markedAsRead?'active':''}" data-marked="${notification.markedAsRead}" data-id="${notification.id}">
                    <div class="content-list__item-title">
                    <h4 class="content-list__item-title-text">${notification.data.title}</h4>
                    <span class="content-list__item-title-type">${notification.data.type}</span>
                    <span class="content-list__item-title-date">${notification.createdAt.date}</span>
                    <span class="content-list__item-title-time">${notification.createdAt.time}</span>
                    </div>
                    <p class="content-list__item-text">
                        ${notification.data.text}
                    </p>
                    </li>`;
        }

        $(document).on('click','.follow-request-btn',function(e){
            e.stopPropagation();
            let button = $(this);
            let container = button.parents('.invite-actions');
            $.ajax({
                url: `{{route('dashboard.notifications.followRequestResponse')}}`,
                type: "POST",
                data: {
                    id: button.parents('.content-list__item').data('requester-id'),
                    confirm: button.data('value'),
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function (response){
                    showDashToast(response.ok ? 'success' : 'error', response.msg);
                    if (response.ok){
                        container.find('button').hide(200);
                        container.append(`<p>${response.status}</p>`);
                    }
                },
                error: function (xhr){ showError(xhr.status); }
            });
        });

        $(document).on('click','.invite-btn:not(.follow-request-btn)',function(){
            let button = $(this);
            let container = button.parents('.invite-actions');
            const status = button.data('value');
            const invite_id = button.parents('.content-list__item').data('invite-id');
            $.ajax({
                url: `{{route('dashboard.notifications.inviteResponse')}}`,
                type: "POST",
                data: {
                    id: invite_id,
                    confirm: status,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function (response){
                    if (response.ok){
                        showDashToast('success', response.msg);
                        container.find(`button`).hide(200);
                        container.append(`<p>${response.status}</p>`);
                    }else {
                        showDashToast('error', response.msg);
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                }
            });
        });

        //Mark Notification As Read
        $(document).on('click','.notification-list .content-list__item[data-marked=false]',function(){
            let item = $(this);
            item.addClass('active');
                $.ajax({
                    url: `{{route('dashboard.notifications.mark')}}`,
                    type: "PATCH",
                    data: {
                        id: item.data('id'),
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response){
                        if(response.ok){
                            item.attr('data-marked','true');
                        }else {
                            showDashToast('error', response.msg);
                        }
                    },
                    error: function (xhr){
                        showError(xhr.status);
                    }
                });
        });
    </script>
@endsection
