@extends('frontend.dashboard.layouts.master')
@section('title','داشبورد')
@section('content')

    <div class="page-header-title d-md-flex d-none align-items-center justify-content-between theme-text-main" style="direction: rtl;">
        <div class="d-flex align-items-center gap-2">
            <span class="icon-arr-right" style="cursor: pointer; font-size: 20px;"></span>
            <h4 style="font-family: 'Yekan Bakh FaNum VF'; font-weight: bold; margin: 0; font-size: 18px;">پست</h4>
        </div>
    </div>

{{--    <div class="mobile-header-post d-md-none d-flex align-items-center justify-content-between px-3 py-2" style="direction: rtl;">--}}
{{--        <div class="d-flex align-items-center gap-2">--}}
{{--            <span class="icon-menu font-size-22 theme-text-main"></span>--}}
{{--            <span class="theme-logo-text" style="font-weight: 900; font-size: 20px; color: #e11d48;">آتوریت</span>--}}
{{--        </div>--}}
{{--        <div class="d-flex align-items-center gap-2">--}}
{{--            <button class="btn-mobile-action py-1 px-2 d-flex align-items-center gap-1">--}}
{{--                <span class="icon-edit-2"></span> پست جدید--}}
{{--            </button>--}}
{{--            <span class="icon-notification font-size-20 theme-text-main"></span>--}}
{{--        </div>--}}
{{--    </div>--}}

    <div class="posts-feed-wrapper custom-post-container" style="direction: rtl;">
        @if(isset($tweet))
            <article class="feed-post-card theme-card-bg">
                <div class="post-header d-flex justify-content-between align-items-center mb-3">
                    <div class="post-author-info d-flex align-items-center gap-2">
                        <img src="{{$tweet->user->avatar() ?? '/assets/img/default.jpg'}}" alt="avatar" class="author-avatar">
                        <div>
                            <h3 class="author-name theme-text-main">{{$tweet->user->UserRealName()}}</h3>
                            <span class="post-date theme-text-muted">{{verta($tweet->created_at)->format('j F، H:i')}}</span>
                        </div>
                    </div>
                    <div class="post-more-options d-flex align-items-center gap-3">
                        <small class="theme-text-muted" style="font-family: 'Yekan Bakh FaNum VF'; font-size: 11px;">
                            بازدید ۱۸k
                        </small>
                        <span class="icon-dots theme-text-muted" style="cursor: pointer;">•••</span>
                    </div>
                </div>

                <div class="post-main-body mb-3">
                    <h2 class="feed-post-title theme-text-main">{{$tweet->title}}</h2>
                    <p class="feed-post-text theme-text-sub">{{$tweet->excerpt ?? 'متن یا کپشن پست در این قسمت قرار می‌گیرد.'}}</p>

                    @if($tweet->image)
                        <div class="post-media-container">
                            <img src="{{$tweet->image}}" alt="{{$tweet->title}}" class="post-main-img">
                        </div>
                    @endif
                </div>

                <div class="post-interaction-footer">
                    <div class="left-actions">
                            <span class="stat-item toggleLikeEvent {{has_like($tweet,'active','like')}}" data-type="{{$tweet->getMorphClass()}}" data-id="{{$tweet->id}}">

                                <span class="icon-like">
                                </span>
                                <span>                             {{$tweet->likes()->where(['action' => 'like'])->count()}}

                                 نفر پسندیدن </span>
                            </span>
                        <span class="stat-item toggleDislikeEvent {{has_like($tweet,'active','dislike')}}" data-type="{{$tweet->getMorphClass()}}" data-id="{{$tweet->id}}">
                                <span class="icon-dislike"></span>
                            {{$tweet->likes()->where(['action' => 'dislike'])->count()}}
                                دیس‌لایک </span>
                        <span class="stat-item">

                                <span class="icon-message">

                                </span>
                                <a href="{{route('dashboard.tweets.show',$tweet->id)}}">

                                    {{$tweet->replies->count()}}
                                    کامنت

                                </a>
                                </span>
                        <span class="stat-item">
                                <span class="icon-reload"></span>
                                ۶ بازنشر </span>
                    </div>
                    <div class="right-actions">
                        <button class="action-btn share-btn">
                            <span class="icon-share"></span>
                        </button>
                    </div>

                </div>
            </article>

            <!-- دکمه‌های تعاملی زیر پست (کد فید یا تک پست شما) -->
{{--            <div class="post-interaction-footer d-flex justify-content-between align-items-center theme-border-top">--}}
{{--                <div class="right-actions d-flex align-items-center gap-3 flex-wrap">--}}
{{--                    <span class="stat-item theme-text-sub"><span class="icon-like ml-1"></span> ۶۳ </span>--}}
{{--                    <span class="stat-item theme-text-sub"><span class="icon-dislike ml-1"></span></span>--}}
{{--                    <!-- اضافه کردن کلاس open-comments-btn جهت ردیابی کلیک -->--}}
{{--                    <span class="stat-item theme-text-sub open-comments-btn" style="cursor: pointer;"><span class="icon-message ml-1"></span> ۱۸ کامنت</span>--}}
{{--                    <span class="stat-item theme-text-sub"><span class="icon-reload ml-1"></span> ۶</span>--}}
{{--                </div>--}}
{{--            </div>--}}

            <!-- کانتینر کامنت‌ها (در موبایل پیش‌فرض مخفی است) -->
            <div class="theme-comments-sheet-wrapper mobile-comments-hidden" id="commentsSheetWrapper">
                <!-- لایه تیره پشت کامنت‌ها برای کلیک و بستن -->
                <div class="comments-overlay-backdrop" id="commentsBackdrop"></div>

                <div class="comments-section-container theme-comments-sheet">
                    <div class="bottom-sheet-drag-line d-md-none"></div>

                    <!-- باکس ارسال کامنت جدید و وضعیت پاسخ (دقیقاً مطابق تصویر جدید) -->
                    <div class="comment-input-card mb-4 theme-comment-input-bg">
                        <!-- هدر وضعیت پاسخ (پیش‌فرض مخفی است و با کلیک روی پاسخ فعال می‌شود) -->
                        <div class="reply-status-container d-none align-items-center justify-content-between mb-2 w-100" id="replyStatusBox" style="direction: rtl;">
                            <div class="d-flex align-items-center gap-1" style="color: #ef4444; font-size: 12px; font-weight: bold;">
                                <span>در حال پاسخ به</span>
                                <span id="replyTargetUser">{{$tweet->user->username}}</span>
                            </div>
                            <span class="icon-close" id="cancelReplyBtn" style="color: #ef4444; cursor: pointer; font-size: 14px;">✕</span>
                        </div>

                        <form action="#" method="POST" class="d-flex align-items-center justify-content-between w-100 flex-wrap">
                            <!-- فیلد مخفی برای ذخیره شناسه کامنت والد در صورت لزوم برای لاراول -->
                            <input type="hidden" name="parent_id" id="parentIdInput" value="">

                            <input type="text" placeholder="چیزی بنویسید..." class="theme-input-field" id="commentInputField">
                            <div class="d-flex align-items-center gap-2">
                                <button type="submit" class="btn-send-comment">
                                    <span class="icon-send d-md-none"></span>
                                    <span class="d-none d-md-inline">ارسال</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- لیست کامنت‌ها -->
                    <div class="comments-list-wrapper">
                        <!-- نمونه کامنت همراه با دکمه پاسخ -->
                        @foreach($tweet->replies as $reply)
                        <div class="comment-item-card mb-3" data-username="{{$reply->user->username}}" data-id="{{$reply->user->id}}">
                            <div class="comment-header d-flex justify-content-between align-items-center mb-2">
                                <div class="author-info d-flex align-items-center gap-2">
                                    <img src="/assets/img/default.jpg" alt="avatar" style="width: 35px; height: 35px; border-radius: 50%;">
                                    <div>
                                        <h4 class="theme-text-main" style="font-size: 13px; margin: 0; font-weight: bold;">{{$reply->user->displayName}}</h4>
                                        <span class="theme-text-muted" style="font-size: 10px;">۴ روز پیش</span>
                                    </div>
                                </div>
                                <span class="icon-dots theme-text-muted">•••</span>
                            </div>
                            <div class="comment-body mb-2">
                                <p class="theme-text-sub" style="font-size: 12px; line-height: 22px; margin: 0;">
                                    راستش اولش خیلی نسبت به این بازی شک داشتم...
                                </p>
                            </div>
                            <div class="comment-footer d-flex align-items-center gap-3 theme-text-muted" style="font-size: 11px;">
                                <span class="cursor-pointer"><span class="icon-like"></span> ۶۳</span>
                                <span class="cursor-pointer"><span class="icon-dislike"></span></span>
                                <!-- اضافه شدن کلاس reply-trigger-btn -->
                                <span class="cursor-pointer mr-auto reply-trigger-btn"><span class="icon-reply"></span> پاسخ</span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>        @endif
    </div>

@endsection

@section('script')
    <script>
        $(document).ready(function () {
            const $commentsWrapper = $("#commentsSheetWrapper");
            const $replyStatusBox = $("#replyStatusBox");
            const $replyTargetUser = $("#replyTargetUser");
            const $parentIdInput = $("#parentIdInput");
            const $commentInputField = $("#commentInputField");

            // ۱. باز کردن نرم بخش کامنت‌ها با کلیک روی تعداد کامنت
            $(".open-comments-btn").on("click", function () {
                if ($(window).width() <= 768) {
                    $commentsWrapper.addClass("mobile-comments-active");
                    $("body").css("overflow", "hidden"); // قفل کردن اسکرول صفحه اصلی
                }
            });

            // ۲. بستن نرم با لمس لایه تاریک بیرونی
            $("#commentsBackdrop").on("click", function () {
                $commentsWrapper.removeClass("mobile-comments-active");
                $("body").css("overflow", ""); // باز کردن اسکرول صفحه اصلی
            });

            // ۳. مکانیزم کلیک روی دکمه "پاسخ" (ظهور همراه با انیمیشن لایه پاسخ)
            $(document).on("click", ".reply-trigger-btn", function () {
                const $commentCard = $(this).closest(".comment-item-card");
                if ($commentCard.length) {
                    const username = $commentCard.attr("data-username") || "user";
                    const commentId = $commentCard.attr("data-id") || "";

                    $replyTargetUser.text("@" + username);
                    $replyStatusBox.removeClass("d-none").addClass("d-flex"); // انیمیشن CSS خودکار اجرا می‌شود

                    $parentIdInput.val(commentId);
                    $commentInputField.attr("placeholder", "پاسخ خود را بنویسید...").focus();
                }
            });

            // ۴. لغو حالت پاسخ با کلیک روی ضربدر
            $("#cancelReplyBtn").on("click", function () {
                $replyStatusBox.removeClass("d-flex").addClass("d-none");
                $parentIdInput.val("");
                $commentInputField.attr("placeholder", "چیزی بنویسید...");
            });
        });
    </script>
@endsection