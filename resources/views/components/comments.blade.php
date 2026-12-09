@props([
    'model',
    'commentsActivate' => null,
    'title' => 'دیدگاه کاربران',
    'subtitle' => null,
    'morphClass' => 'Comment',
    'submitUrl' => null,
    'deleteUrl' => null,
])

@php
    $commentsActivate = $commentsActivate ?? (\App\Models\Options::firstWhere('key', 'commentsActivate')?->value ?? 1);
    $submitUrl = $submitUrl ?? (isset($model->id) ? route('competitions.single.action', [$model->id, 'action' => 'new-comment']) : '#');
    $deleteUrl = $deleteUrl ?? (isset($model->id) ? route('competitions.single.action', [$model->id, 'action' => 'delete-comment']) : '#');
    $subtitle = $subtitle ?? null;

    $comments = $model->comments()
        ->where('publish', '1')
        ->whereNull('parent_id')
        ->with(['user', 'replies' => function ($q) {
            $q->where('publish', '1')->with('user');
        }])
        ->withCount(['likes as likes_count' => function ($query) {
            $query->where('action', 'like');
        }])
        ->latest()
        ->get();

    $totalComments = $model->comments()->where('publish', '1')->count();
    $commentsPerPage = 10;
    $currentUser = auth()->user();
    $myAvatar = $currentUser ? ($currentUser->avatar() ?? '/assets/img/default.jpg') : '/assets/img/default.jpg';
    $myName = $currentUser ? $currentUser->displayName() : '';
    $myUrl = $currentUser ? $currentUser->url() : '#';
    $myTick = $currentUser ? $currentUser->tickIcon() : '';
    $myUsername = $currentUser ? $currentUser->username : '';
@endphp

<div class="user-comments-component" id="commentsComponentWrapper" data-vote-local style="direction: rtl;">
    {{-- Component Specific Styles matching tweet.blade.php / tweet-detail.scss --}}
    <style>
        .user-comments-component {
            --cm-sheet-bg: #0a0b0d;
            --cm-input-bg: #1c1a1a8f;
            --cm-handle: #333741;
            --cm-text: #f7f7f7;
            --cm-sub: #cecfd2;
            --cm-muted: #94979c;
            --cm-card-bg: transparent;
            --cm-reply-bg: transparent;
            --cm-reply-border: transparent;
            color: var(--cm-text);
            font-family: var(--font-family-yekan, "Yekan Bakh FaNum VF", Tahoma, sans-serif);
            background: transparent;
            border: 0;
            border-radius: 0;
            padding: 0;
            position: relative;
            width: 100%;
            /*max-width: 1064px;*/
            margin-inline: auto;
            box-sizing: border-box;
        }

        body.light-mode .user-comments-component,
        [data-theme="light"] .user-comments-component {
            --cm-sheet-bg: #ffffff;
            --cm-input-bg: #f5f5f5;
            --cm-handle: #e9eaeb;
            --cm-text: #181d27;
            --cm-sub: #414651;
            --cm-muted: #535862;
            --cm-card-bg: transparent;
            --cm-reply-bg: transparent;
            --cm-reply-border: transparent;
            background: transparent;
            border-color: transparent;
        }

        .user-comments-component__header {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            border: 0;
            padding: 0;
            margin-bottom: 16px;
            gap: 24px;
            width: 100%;
            height: 24px;
            min-height: 24px;
            flex-wrap: nowrap;
        }

        .user-comments-component__title-group {
            flex: 0 0 auto;
        }
        .user-comments-component__title {
            color: var(--cm-text);
            display: inline-block;
            font-size: 16px;
            font-weight: 450;
            line-height: 24px;
            white-space: nowrap;
        }
        .user-comments-component .cm-total-sr {
            position: absolute !important;
            width: 1px !important;
            height: 1px !important;
            padding: 0 !important;
            margin: -1px !important;
            overflow: hidden !important;
            clip: rect(0, 0, 0, 0) !important;
            white-space: nowrap !important;
            border: 0 !important;
        }

        .user-comments-component__filter {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            direction: ltr;
            flex: 0 0 auto;
        }
        .user-comments-component__filter select {
            appearance: none;
            -webkit-appearance: none;
            background: transparent;
            border: 0;
            border-radius: 0;
            color: var(--cm-text);
            padding: 0;
            font-size: 11px;
            font-weight: 325;
            line-height: 14px;
            height: 14px;
            font-family: inherit;
            outline: none;
            direction: rtl;
            cursor: pointer;
        }
        .user-comments-component__filter-icon {
            display: block;
            width: 12px;
            height: 12px;
            flex: 0 0 12px;
        }
        .user-comments-component__filter select option {
            background: #111215;
            color: #fff;
        }
        body.light-mode .user-comments-component__filter select option {
            background: #fff;
            color: #181d27;
        }

        /* Composer styling */
        .user-comments-component .cm-input-area {
            margin-bottom: 16px;
            width: 100%;
        }
        .user-comments-component .cm-input-row {
            display: flex;
            align-items: center;
            width: 100%;
            height: 84px;
            min-height: 84px;
            box-sizing: border-box;
            background: var(--cm-input-bg);
            /*border: 0.5px solid #b86e9f;*/
            border-radius: 12px;
            padding: 20px 20px 20px 0;
            gap: 16px;
            overflow: hidden;
            transition: border-color 0.2s;
        }
        body:not(.light-mode) #commentsComponentWrapper .cm-input-row {
            background: #1c1a1a8f;
            /*border: 0.5px solid #b86e9f;*/
            padding: 20px 20px 20px 0;
        }
        body.light-mode #commentsComponentWrapper .cm-input-row,
        [data-theme="light"] #commentsComponentWrapper .cm-input-row {
            background: #f5f5f5;
            border-color: #b86e9f;
            padding: 20px 20px 20px 0;
        }
        .user-comments-component .cm-input-row:focus-within {
            border-color: #b86e9f;
        }
        .user-comments-component .cm-input {
            flex: 1;
            background: transparent;
            border: none;
            outline: none;
            color: var(--cm-text);
            font-family: inherit;
            font-size: 14px;
            font-weight: 325;
            line-height: 20px;
            min-height: 20px;
            height: 20px;
            max-height: 140px;
            resize: none;
            padding: 0;
            overflow-y: auto;
        }
        #commentsComponentWrapper .cm-input-area textarea.cm-input {
            width: 100%;
            height: 20px;
            min-height: 20px;
            max-height: 140px;
            padding: 0;
            resize: none;
        }
        .user-comments-component .cm-input::placeholder {
            color: var(--cm-muted);
            opacity: 1;
        }
        .user-comments-component .cm-v-divider {
            display: none;
        }
        .user-comments-component .cm-send-btn {
            background: transparent;
            border: none;
            border-radius: 12px;
            color: var(--cm-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 44px;
            width: 108px;
            min-width: 108px;
            flex: 0 0 108px;
            padding: 0 16px 0 24px;
            font-size: 16px;
            font-weight: 600;
            line-height: 20px;
            cursor: pointer;
            transition: opacity 0.15s;
            white-space: nowrap;
        }
        .user-comments-component .cm-send-btn:hover {
            opacity: 0.9;
        }
        .user-comments-component .cm-send-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .user-comments-component .cm-send-icon {
            display: block;
            width: 20px;
            height: 20px;
            flex: 0 0 20px;
        }
        .user-comments-component .cm-send-icon--light {
            display: none;
        }
        body.light-mode .user-comments-component .cm-send-icon--dark,
        [data-theme="light"] .user-comments-component .cm-send-icon--dark {
            display: none;
        }
        body.light-mode .user-comments-component .cm-send-icon--light,
        [data-theme="light"] .user-comments-component .cm-send-icon--light {
            display: block;
        }
        .user-comments-component .cm-reply-banner {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            margin-bottom: 8px;
            background: rgba(241, 0, 57, 0.1);
            border-radius: 8px;
            color: #f10039;
            font-size: 12px;
            font-weight: 600;
        }
        .user-comments-component .cm-cancel-reply {
            background: none;
            border: none;
            color: inherit;
            cursor: pointer;
            font-size: 14px;
            padding: 0 4px;
            margin-right: auto;
        }
        .user-comments-component .cm-error {
            color: #ef4444;
            font-size: 12px;
            margin-top: 6px;
        }

        /* Comment card styling */
        .user-comments-component .cm-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
            width: 100%;
        }
        .user-comments-component .cm-card {
            width: 100%;
            min-height: 96px;
            box-sizing: border-box;
            padding: 0;
            border-radius: 0;
            background: transparent;
            border: 0;
        }
        body.light-mode .user-comments-component .cm-card {
            background: transparent;
            border-color: transparent;
        }
        .user-comments-component .cm-card--nested {
            margin-top: 16px !important;
            background: var(--cm-reply-bg) !important;
            border: 0 !important;
            border-radius: 0 !important;
        }

        .user-comments-component .cm-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            min-height: 44px;
            gap: 8px;
            margin-bottom: 0;
        }
        .user-comments-component .cm-meta {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .user-comments-component .cm-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            display: block;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .user-comments-component .cm-avatar--sm {
            width: 32px;
            height: 32px;
        }
        .user-comments-component .cm-name {
            font-size: 12px;
            font-weight: 325;
            line-height: 19px;
            color: var(--cm-text);
            text-decoration: none;
        }
        .user-comments-component .cm-date {
            font-size: 11px;
            font-weight: 325;
            line-height: 14px;
            color: var(--cm-muted);
            margin-right: 0;
        }
        .user-comments-component .cm-header-left {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .user-comments-component .cm-reply-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: none;
            border: none;
            height: 32px;
            padding: 0 12px 0 8px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 450;
            line-height: 18px;
            color: var(--cm-text);
            cursor: pointer;
            transition: opacity 0.15s;
            box-sizing: border-box;
        }
        .user-comments-component .cm-reply-btn:hover {
            opacity: 0.8;
        }
        .user-comments-component .cm-reply-btn--footer {
            display: none;
        }
        .user-comments-component .cm-more {
            background: none;
            border: none;
            width: 44px;
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            border-radius: 12px;
            cursor: pointer;
            color: var(--cm-muted);
            line-height: 0;
            flex: 0 0 44px;
            box-sizing: border-box;
        }
        .user-comments-component .cm-more-icon {
            display: block;
            width: 20px;
            height: 20px;
            filter: invert(1) brightness(1.85);
        }
        body.light-mode .user-comments-component .cm-more-icon {
            filter: brightness(0) opacity(0.6);
        }

        .user-comments-component .cm-comment-title {
            display: block;
            margin: 0;
            color: var(--cm-text);
            font-size: 14px;
            font-weight: 450;
            line-height: 20px;
        }
        .user-comments-component .cm-comment-title + .cm-text {
            margin-top: 4px;
        }
        .user-comments-component .cm-text {
            margin: 0;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            word-break: break-word;
            font-size: 14px;
            font-weight: 325;
            line-height: 20px;
            color: var(--cm-text);
        }
        .user-comments-component .cm-reply-mention {
            color: #f10039;
            font-weight: 600;
            text-decoration: none;
            margin-left: 4px;
        }
        .user-comments-component .cm-reply-mention:hover {
            text-decoration: underline;
        }

        .user-comments-component .cm-footer {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            min-height: 20px;
            margin-top: 12px;
            padding: 0;
        }
        .user-comments-component .cm-reactions {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            direction: ltr;
        }
        .user-comments-component .cm-reaction-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            direction: ltr;
            padding: 0;
            background: none;
            border: none;
            font-size: 11px;
            font-weight: 325;
            line-height: 14px;
            color: var(--cm-sub);
            cursor: pointer;
            transition: color 0.15s;
        }
        .user-comments-component .cm-reaction-copy {
            white-space: nowrap;
        }
        /* Keep dislike on the left and like on the right in the RTL comment UI. */
        .user-comments-component .cm-reaction-btn.toggleDislikeEvent {
            order: 1;
        }
        .user-comments-component .cm-reaction-btn.toggleLikeEvent {
            order: 2;
        }
        .user-comments-component .dislike-count.is-zero {
            display: none;
        }
        .user-comments-component .cm-reaction-btn:hover {
            color: var(--cm-text);
        }
        .user-comments-component .cm-reaction-btn.active {
            color: #ed1c24 !important;
        }
        .user-comments-component .cm-action-icon {
            width: 20px;
            height: 20px;
            flex: 0 0 20px;
        }
        .user-comments-component .cm-replies-toggle-row {
            display: none;
        }
        .user-comments-component .cm-nested {
            margin-top: 16px;
            padding-right: 24px;
            border-right: 0;
        }
        body.light-mode .user-comments-component .cm-nested {
            border-right-color: rgba(0, 0, 0, 0.06);
        }
        .user-comments-component .dash-load-more__btn {
            font-size: 14px;
            font-weight: 600;
            line-height: 20px;
            color: #CECFD2;
        }
        body.light-mode .user-comments-component .dash-load-more__btn { color: #181D27; }
        .user-comments-component .dash-load-more__btn:hover { color: var(--color-primary, #DD293F); }

        .user-comments-component .cm-divider {
            height: 1px;
            background: radial-gradient(ellipse 100% 100% at 50% 50%, #cc8b8b 0%, rgba(184, 99, 99, 0.5) 50%, rgba(163, 59, 59, 0) 100%);
            margin: 0;
            opacity: 0.32;
        }
        body.light-mode .user-comments-component .cm-divider {
            background: radial-gradient(ellipse 100% 100% at 50% 50%, #cc8b8b 0%, rgba(184, 99, 99, 0.5) 50%, rgba(163, 59, 59, 0) 100%);
        }

        /* Post Dropdown Menu */
        .user-comments-component .post-dropdown-menu {
            position: absolute;
            left: 0;
            top: 100%;
            background: #181b20;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 4px 0;
            min-width: 140px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
            z-index: 10000;
        }
        body.light-mode .user-comments-component .post-dropdown-menu {
            background: #ffffff;
            border-color: rgba(0, 0, 0, 0.1);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }
        .user-comments-component .post-dropdown-item {
            width: 100%;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            background: none;
            border: none;
            font-size: 12px;
            font-family: inherit;
            color: var(--cm-text);
            cursor: pointer;
            text-align: right;
            transition: background 0.15s;
        }
        .user-comments-component .post-dropdown-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        body.light-mode .user-comments-component .post-dropdown-item:hover {
            background: rgba(0, 0, 0, 0.04);
        }
        .user-comments-component .post-dropdown-item.text-danger {
            color: #ef4444;
        }

        /* Empty state */
        .user-comments-component .cm-empty-box {
            text-align: center;
            padding: 40px 20px;
            color: var(--cm-muted);
            font-size: 14px;
        }

        /* Exact Figma type scale; the ID scope prevents legacy tournament rules overriding it. */
        #commentsComponentWrapper .user-comments-component__title {
            font-size: 16px;
            font-weight: 450;
            line-height: 24px;
        }
        #commentsComponentWrapper .user-comments-component__filter select {
            font-size: 11px;
            font-weight: 325;
            line-height: 14px;
        }
        #commentsComponentWrapper textarea.cm-input {
            font-size: 14px;
            font-weight: 325;
            line-height: 20px;
        }
        #commentsComponentWrapper .cm-send-btn {
            font-size: 16px;
            font-weight: 600;
            line-height: 20px;
        }
        #commentsComponentWrapper .cm-name {
            font-size: 12px;
            font-weight: 325;
            line-height: 19px;
        }
        #commentsComponentWrapper .cm-date,
        #commentsComponentWrapper .cm-reaction-btn {
            font-size: 11px;
            font-weight: 325;
            line-height: 14px;
        }
        #commentsComponentWrapper .cm-reply-btn {
            font-size: 12px;
            font-weight: 450;
            line-height: 18px;
        }
        #commentsComponentWrapper .cm-comment-title,
        #commentsComponentWrapper .cm-text {
            font-size: 14px;
            line-height: 20px;
        }
        #commentsComponentWrapper .cm-comment-title {
            font-weight: 450;
        }
        #commentsComponentWrapper .cm-text {
            font-weight: 325;
        }

        /* Mobile specific overrides */
        @media (max-width: 768px) {
            .user-comments-component {
                width: 100%;
                max-width: none;
                padding: 0;
                border-radius: 0;
            }
            .user-comments-component .cm-input-row {
                height: auto;
                min-height: 64px;
                padding: 12px 12px 12px 0;
                gap: 8px;
            }
            .user-comments-component .cm-send-btn {
                width: auto;
                min-width: 88px;
                flex-basis: 88px;
                padding: 0 12px;
            }
            .user-comments-component .cm-reply-btn--header {
                display: none !important;
            }
            .user-comments-component .cm-reply-btn--footer {
                display: inline-flex !important;
            }
            .user-comments-component .cm-footer {
                flex-direction: row-reverse;
                justify-content: space-between;
            }
            .user-comments-component .cm-desktop-label {
                display: none !important;
            }
            .user-comments-component .cm-replies-toggle-row {
                display: flex !important;
                margin-top: 6px;
            }
            .user-comments-component .cm-replies-stat {
                font-size: 12px;
                color: var(--cm-muted);
                background: none;
                border: none;
                cursor: pointer;
                padding: 0;
            }
            .user-comments-component .cm-nested {
                padding-right: 12px;
            }
        }
    </style>

    @if(!$commentsActivate)
        <div class="cm-empty-box">
            <i class="icon-alert" style="font-size: 24px; display: block; margin-bottom: 8px;"></i>
            <span>ارسال دیدگاه در حال حاضر غیرفعال می‌باشد.</span>
        </div>
    @elseif(!auth()->check())
        <div class="cm-empty-box">
            <i class="icon-user" style="font-size: 24px; display: block; margin-bottom: 8px;"></i>
            <span>برای ارسال دیدگاه لطفاً ابتدا <a href="{{ route('login') }}?redirect={{ urlencode(request()->fullUrl()) }}" style="color: #f10039; font-weight: bold;">وارد حساب کاربری خود شوید</a>.</span>
        </div>
    @else
        {{-- Composer Home Anchor --}}
        <div id="cmComposerHome"></div>

        {{-- Interactive Comment Composer (matching tweet.blade.php) --}}
        <div class="cm-input-area" id="commentsComposerArea">
            {{-- Reply-to banner --}}
            <div class="cm-reply-banner d-none" id="replyStatusBox">
                <span>در حال پاسخ به <strong id="replyTargetUser"></strong></span>
                <button type="button" id="cancelReplyBtn" class="cm-cancel-reply" aria-label="لغو پاسخ">✕</button>
            </div>
            <div class="cm-input-row">
                <input type="hidden" id="parentIdInput" value="">
                <textarea id="commentInputField" class="cm-input" rows="1" aria-label="متن دیدگاه" placeholder="چیزی بنویسید..." dir="rtl"></textarea>
                <span class="cm-v-divider"></span>
                <button type="button" id="submitCommentBtn" class="cm-send-btn" aria-label="ارسال دیدگاه">
                    <img src="{{ asset('assets/img/icons/comments-send-dark.svg') }}" alt="" class="cm-send-icon cm-send-icon--dark">
                    <img src="{{ asset('assets/img/icons/comments-send-light.svg') }}" alt="" class="cm-send-icon cm-send-icon--light">
                    <span>ارسال</span>
                </button>
            </div>
            <div id="commentError" class="cm-error" style="display:none;"></div>
        </div>
    @endif

    {{-- Component Header --}}
    <div class="user-comments-component__header">
        <div class="user-comments-component__title-group">
            <span class="user-comments-component__title">{{ $title }}</span>
            <span id="commentsTotalCounter" class="cm-total-sr">{{ $totalComments }}</span>
        </div>
        <div class="user-comments-component__filter">
            <img src="{{ asset('assets/img/icons/comments-sort-down.svg') }}" alt="" class="user-comments-component__filter-icon">
            <select id="commentsSortSelect" aria-label="مرتب‌سازی دیدگاه‌ها">
                <option value="latest" selected>جدیدترین</option>
                <option value="popular">محبوب‌ترین</option>
                <option value="oldest">قدیمی‌ترین</option>
            </select>
        </div>
    </div>

    {{-- Comments List --}}
    <div class="cm-list" id="commentsListWrapper">
        @forelse($comments as $comment)
            @include('components.comment-item', ['reply' => $comment, 'depth' => 0, 'morphClass' => $morphClass])
            @if(!$loop->last)<div class="cm-divider"></div>@endif
        @empty
            <div class="cm-empty-box" id="noCommentsMsg">
                <span>هنوز دیدگاهی برای این مسابقه ثبت نشده است. اولین نفری باشید که دیدگاه می‌گذارید!</span>
            </div>
        @endforelse
    </div>

    {{-- Load More (same control as the dashboard feed) --}}
    <div class="dash-load-more" id="commentsLoadMoreWrap" @if($comments->count() <= $commentsPerPage) style="display:none;" @endif>
        <button type="button" class="dash-load-more__btn" id="commentsLoadMoreBtn">
            <span class="dash-load-more__text">مشاهده بیشتر</span>
            <span class="dash-load-more__icon">↓</span>
        </button>
    </div>
</div>

<script>
(function () {
    const token = $('meta[name=csrf-token]').attr('content');
    const morphClass = '{{ $morphClass }}';
    const submitUrl = '{{ $submitUrl }}';
    const deleteUrl = '{{ $deleteUrl }}';
    const currentUserName = '{{ $myName }}';
    const currentUserTick = {!! json_encode($myTick) !!};
    const currentUserAvatar = '{{ $myAvatar }}';
    const currentUserUrl = '{{ $myUrl }}';
    const currentUsername = '{{ $myUsername }}';

    let replyCard = null;
    let replyMention = null;

    /* Build HTML card client-side matching tweet.blade.php */
    function buildCommentCard(id, text, isNested, rootId, mention) {
        const cardClass = isNested ? 'cm-card cm-card--nested' : 'cm-card';
        const avatarClass = isNested ? 'cm-avatar--sm' : '';
        const nested = isNested ? '' : `<div class="cm-nested" id="replies-of-${id}" style="display:none;"></div>`;
        const safe = $('<div>').text(text).html();
        const mentionHtml = mention ? `<a href="${mention.url}" class="cm-reply-mention">@${mention.username}</a> ` : '';

        return `
        <div class="${cardClass}" id="comment-${id}" data-username="${currentUsername}" data-id="${id}" data-root-id="${rootId ?? id}">
            <div class="cm-header">
                <div class="cm-meta">
                    <a href="${currentUserUrl}">
                        <img src="${currentUserAvatar}" onerror='this.src="/assets/img/default.jpg"' alt="" class="cm-avatar ${avatarClass}">
                    </a>
                    <a href="${currentUserUrl}" class="cm-name">${currentUserTick} ${currentUserName}</a>
                    <span class="cm-date">همین الان</span>
                </div>
                <div class="cm-header-left">
                    <button type="button" class="cm-reply-btn cm-reply-btn--header reply-trigger-btn">
                        <svg class="cm-reply-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M7.33333 2L4 5.33333L7.33333 8.66667M4 5.33333H9.2C9.94674 5.33333 10.3198 5.33333 10.6051 5.47866C10.8559 5.60649 11.0603 5.81032 11.1882 6.0612C11.3333 6.34613 11.3333 6.71933 11.3333 7.46461V14.0001" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>پاسخ</span>
                    </button>
                    <div style="position:relative;z-index:9999;">
                        <button type="button" class="cm-more cm-menu-toggle" data-comment-id="${id}" aria-label="گزینه‌های کامنت">
                            <img src="{{ asset('assets/img/icons/more-horizontal.svg') }}" alt="" class="cm-more-icon">
                        </button>
                        <div class="post-dropdown-menu cm-comment-dropdown" id="cmMenu${id}" style="display:none;">
                            <button type="button" class="post-dropdown-item" onclick="copyCommentLink(${id})">
                                <span class="icon-share"></span> کپی لینک کامنت
                            </button>
                            <button type="button" class="post-dropdown-item text-danger" onclick="deleteComment(${id})">
                                <span class="icon-trash"></span> حذف کامنت
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <p class="cm-text">${mentionHtml}${safe}</p>
            <div class="cm-footer">
                <button type="button" class="cm-reply-btn cm-reply-btn--footer reply-trigger-btn">
                    <svg class="cm-reply-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7.33333 2L4 5.33333L7.33333 8.66667M4 5.33333H9.2C9.94674 5.33333 10.3198 5.33333 10.6051 5.47866C10.8559 5.60649 11.0603 5.81032 11.1882 6.0612C11.3333 6.34613 11.3333 6.71933 11.3333 7.46461V14.0001" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>پاسخ</span>
                </button>
                <div class="cm-reactions">
                    <span class="cm-reaction-btn toggleLikeEvent" data-type="${morphClass}" data-id="${id}" title="پسندیدن">
                        <span class="cm-reaction-copy" dir="rtl"><span class="like-count">0</span><span class="cm-desktop-label"> نفر پسندیدن</span></span>
                        <svg class="cm-action-icon cm-action-icon--like" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M6.23328 15.292L8.81661 17.292C9.14994 17.6254 9.89994 17.792 10.3999 17.792H13.5666C14.5666 17.792 15.6499 17.042 15.8999 16.042L17.8999 9.95871C18.3166 8.79205 17.5666 7.79205 16.3166 7.79205H12.9833C12.4833 7.79205 12.0666 7.37538 12.1499 6.79205L12.5666 4.12538C12.7333 3.37538 12.2333 2.54205 11.4833 2.29205C10.8166 2.04205 9.98328 2.37538 9.64994 2.87538L6.23328 7.95871" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/>
                            <path d="M1.98328 15.292V7.12533C1.98328 5.95866 2.48328 5.54199 3.64994 5.54199H4.48328C5.64994 5.54199 6.14994 5.95866 6.14994 7.12533V15.292C6.14994 16.4587 5.64994 16.8753 4.48328 16.8753H3.64994C2.48328 16.8753 1.98328 16.4587 1.98328 15.292Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span class="cm-reaction-btn toggleDislikeEvent" data-type="${morphClass}" data-id="${id}" title="دیسلایک">
                        <span class="cm-reaction-copy" dir="rtl"><span class="dislike-count is-zero">0</span><span class="cm-desktop-label"> دیسلایک</span></span>
                        <svg class="cm-action-icon cm-action-icon--dislike" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M13.7666 4.70801L11.1833 2.70801C10.85 2.37467 10.1 2.20801 9.59998 2.20801H6.43331C5.43331 2.20801 4.34998 2.95801 4.09998 3.95801L2.09998 10.0413C1.68331 11.208 2.43331 12.208 3.68331 12.208H7.01665C7.51665 12.208 7.93331 12.6247 7.84998 13.208L7.43331 15.8747C7.26665 16.6247 7.76665 17.458 8.51665 17.708C9.18331 17.958 10.0166 17.6247 10.35 17.1247L13.7666 12.0413" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/>
                            <path d="M18.0166 4.70833V12.875C18.0166 14.0417 17.5166 14.4583 16.35 14.4583H15.5166C14.35 14.4583 13.85 14.0417 13.85 12.875V4.70833C13.85 3.54167 14.35 3.125 15.5166 3.125H16.35C17.5166 3.125 18.0166 3.54167 18.0166 4.70833Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </div>
            </div>
            ${nested}
        </div>`;
    }

    function positionCommentComposer($card) {
        replyCard = $card && $card.length ? $card : null;
        const $composer = $('#commentsComposerArea');
        if (!$composer.length) return;
        if (replyCard) {
            replyCard.children('.cm-footer').after($composer);
        } else {
            $('#cmComposerHome').after($composer);
        }
        resizeCommentInput();
    }

    function resizeCommentInput() {
        const input = document.getElementById('commentInputField');
        if (!input) return;
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 140) + 'px';
    }

    $(document).on('input', '#commentInputField', resizeCommentInput);

    /* Reply trigger button */
    $(document).on('click', '.reply-trigger-btn', function () {
        const $card = $(this).closest('.cm-card');
        const username = $card.attr('data-username') || '';
        const cid = $card.attr('data-id') || '';
        replyMention = { username: username, url: $card.find('.cm-name').first().attr('href') || '#' };
        $('#replyTargetUser').text('@' + username);
        $('#replyStatusBox').removeClass('d-none');
        positionCommentComposer($card);
        $('#parentIdInput').val(cid);
        $('#commentInputField').attr('placeholder', 'پاسخ به @' + username + '...').focus();
    });

    /* Cancel reply */
    $(document).on('click', '#cancelReplyBtn', function () {
        replyMention = null;
        $('#replyStatusBox').addClass('d-none');
        positionCommentComposer(null);
        $('#parentIdInput').val('');
        $('#commentInputField').attr('placeholder', 'چیزی بنویسید...');
    });

    /* Submit comment */
    $(document).on('click', '#submitCommentBtn', function () {
        const text = $('#commentInputField').val().trim();
        const parentId = $('#parentIdInput').val() || null;
        const $err = $('#commentError').hide();

        if (!text) {
            $err.text('لطفاً متن دیدگاه را وارد کنید').show();
            return;
        }

        const $btn = $(this).prop('disabled', true);
        const fd = new FormData();
        fd.append('_token', token);
        fd.append('content', text);
        fd.append('text', text);
        if (parentId) {
            fd.append('parent_id', parentId);
        }

        $.ajax({
            url: submitUrl,
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) {
                if (!res.ok) {
                    $err.text(res.msg || 'خطا در ثبت نظر').show();
                    return;
                }

                const newId = res.cmid || Date.now();
                const isReply = !!parentId;
                const rootId = isReply ? (replyCard ? (replyCard.attr('data-root-id') || parentId) : parentId) : newId;
                const card = buildCommentCard(newId, text, isReply, rootId, isReply ? replyMention : null);

                if (isReply) {
                    let $box = $('#replies-of-' + rootId);
                    if (!$box.length) {
                        const $rootCard = $('.cm-card[data-id="' + rootId + '"]');
                        $box = $('<div class="cm-nested" id="replies-of-' + rootId + '"></div>');
                        $rootCard.append($box);
                    }
                    $box.show().append(card);
                    const newCount = $box.children('.cm-card').length;
                    const $toggles = $('[data-target="nested-' + rootId + '"]');
                    if ($toggles.length) {
                        $toggles.data('count', newCount).find('.replies-count').text(newCount);
                        $toggles.show();
                    }
                } else {
                    $('#noCommentsMsg').remove();
                    $('#commentsListWrapper').prepend(card);
                    visibleCount++;
                    layoutComments();
                }

                const $total = $('#commentsTotalCounter');
                if ($total.length) {
                    $total.text((parseInt($total.text()) || 0) + 1);
                }

                if (typeof showDashToast === 'function') {
                    showDashToast('success', res.msg || 'دیدگاه شما با موفقیت ثبت شد');
                }

                replyMention = null;
                $('#commentInputField').val('').attr('placeholder', 'چیزی بنویسید...');
                $('#parentIdInput').val('');
                $('#replyStatusBox').addClass('d-none');
                positionCommentComposer(null);
                resizeCommentInput();
            },
            error: function (xhr) {
                if (typeof showError === 'function') {
                    showError(xhr.status);
                } else if (typeof showDashToast === 'function') {
                    showDashToast('error', 'خطا در ارتباط با سرور');
                }
            },
            complete: function () {
                $btn.prop('disabled', false);
            }
        });
    });

    /* Toggle nested replies */
    $(document).on('click', '.cm-toggle-replies-btn', function (e) {
        e.stopPropagation();
        const $btn = $(this);
        const target = '#replies-of-' + String($btn.data('target')).replace('nested-', '');
        const $box = $(target);
        const isOpen = $box.is(':visible');
        $box.slideToggle(200);
        $btn.toggleClass('active', !isOpen).find('.toggle-label').text(isOpen ? 'مشاهده' : 'بستن');
    });

    /* Dropdown menu toggle */
    $(document).on('click', '.cm-menu-toggle', function (e) {
        e.stopPropagation();
        const $menu = $('#cmMenu' + $(this).data('comment-id'));
        $('.post-dropdown-menu').not($menu).hide();
        $menu.toggle();
    });
    $(document).on('click', function () {
        $('.post-dropdown-menu').hide();
    });

    /* Copy comment link */
    window.copyCommentLink = function (id) {
        $('.post-dropdown-menu').hide();
        const url = window.location.origin + window.location.pathname + '#comment-' + id;
        navigator.clipboard.writeText(url).then(function () {
            if (typeof showDashToast === 'function') showDashToast('success', 'لینک دیدگاه کپی شد');
        }).catch(function () {
            if (typeof showDashToast === 'function') showDashToast('error', 'کپی لینک انجام نشد');
        });
    };

    /* Delete comment */
    window.deleteComment = async function (id) {
        $('.post-dropdown-menu').hide();
        if (typeof showDashConfirm === 'function') {
            const confirmed = await showDashConfirm({ title: 'آیا از حذف این نظر اطمینان دارید؟', confirmText: 'حذف نظر' });
            if (!confirmed) return;
        }

        $.ajax({
            url: deleteUrl,
            type: 'POST',
            data: { _token: token, cmId: id, action: 'delete-comment' },
            success: function (res) {
                if (res.ok) {
                    const $card = $('.cm-card[data-id="' + id + '"]');
                    if ($card.find('.cm-input-area').length) {
                        $('#cancelReplyBtn').trigger('click');
                    }
                    $card.slideUp(200, function () {
                        $(this).remove();
                    });
                    const $total = $('#commentsTotalCounter');
                    if ($total.length) {
                        $total.text(Math.max(0, (parseInt($total.text()) || 0) - 1));
                    }
                    if (typeof showDashToast === 'function') showDashToast('success', res.msg || 'دیدگاه حذف شد');
                } else {
                    if (typeof showDashToast === 'function') showDashToast('error', res.msg || 'خطا در حذف دیدگاه');
                }
            },
            error: function () {
                if (typeof showDashToast === 'function') showDashToast('error', 'خطا در برقراری ارتباط');
            }
        });
    };

    /* Report comment */
    window.reportComment = async function (id, username) {
        $('.post-dropdown-menu').hide();
        var reportText = '';
        if (typeof showDashPrompt === 'function') {
            reportText = await showDashPrompt({
                title: 'دلیل گزارش را بنویسید',
                placeholder: 'توضیح تخلف...',
                confirmText: 'ثبت گزارش',
                danger: true
            });
        } else {
            reportText = prompt('دلیل گزارش را بنویسید:');
        }

        if (reportText === null) return;
        if (!reportText.trim()) {
            if (typeof showDashToast === 'function') showDashToast('error', 'لطفاً دلیل گزارش را بنویسید');
            return;
        }

        $.ajax({
            url: '{{ route('web.report.comment') }}',
            type: 'POST',
            data: { _token: token, id: id, type: 'Comment', message: reportText },
            success: function (res) {
                if (typeof showDashToast === 'function') {
                    showDashToast(res.ok ? 'success' : 'error', res.msg || (res.ok ? 'گزارش ثبت شد' : 'خطا'));
                }
            },
            error: function () {
                if (typeof showDashToast === 'function') showDashToast('error', 'خطا در ارتباط با سرور');
            }
        });
    };

    /* Like / Dislike reactions */
    const VOTE_URLS = {
        like: '{{ route('api.toggleLike') }}',
        dislike: '{{ route('api.toggleDislike') }}'
    };
    const isAuthenticatedForVote = @json(auth()->check());

    function sendVote($el, kind) {
        if (!isAuthenticatedForVote) {
            if (typeof showDashToast === 'function') {
                showDashToast('error', 'لطفا ابتدا وارد حساب کاربری خود شوید');
            }
            return;
        }

        const type = $el.data('type') || morphClass;
        const id = $el.data('id');
        const sel = '[data-type="' + type + '"][data-id="' + id + '"]';
        const $like = $('.toggleLikeEvent' + sel);
        const $dislike = $('.toggleDislikeEvent' + sel);
        const $all = $like.add($dislike);

        if ($all.data('voting')) return;
        $all.data('voting', true);

        $.ajax({
            url: VOTE_URLS[kind],
            type: 'POST',
            data: { _token: token, type: type, id: id },
            success: function (res) {
                if (!res.ok) {
                    if (typeof showDashToast === 'function') showDashToast('error', res.msg || 'خطا');
                    return;
                }
                if (typeof res.likes !== 'undefined') $like.find('.like-count').text(res.likes);
                if (typeof res.dislikes !== 'undefined') {
                    $dislike.find('.dislike-count').text(res.dislikes).toggleClass('is-zero', Number(res.dislikes) === 0);
                }
                $like.toggleClass('active', !!res.liked);
                $dislike.toggleClass('active', !!res.disliked);
            },
            error: function (xhr) {
                if (typeof showDashToast === 'function') {
                    const message = xhr.status === 401
                        ? 'لطفا ابتدا وارد حساب کاربری خود شوید'
                        : 'خطا در برقراری ارتباط';
                    showDashToast('error', message);
                }
            },
            complete: function () {
                $all.data('voting', false);
            }
        });
    }

    $(document).on('click', '.user-comments-component .toggleLikeEvent', function () {
        sendVote($(this), 'like');
    });
    $(document).on('click', '.user-comments-component .toggleDislikeEvent', function () {
        sendVote($(this), 'dislike');
    });

    /* Pagination + sorting: re-lay the top-level cards in order with one divider between
       each pair, showing only the first `visibleCount` (load more reveals the next page). */
    const PER_PAGE = {{ $commentsPerPage }};
    let visibleCount = PER_PAGE;

    function layoutComments(order) {
        const $list = $('#commentsListWrapper');
        const cards = order || $list.children('.cm-card').get();
        $list.children('.cm-divider').remove();
        cards.forEach(function (card, i) {
            const hidden = i >= visibleCount;
            if (i > 0) $('<div class="cm-divider"></div>').toggle(!hidden).appendTo($list);
            $(card).toggle(!hidden).appendTo($list);
        });
        $('#commentsLoadMoreWrap').toggle(cards.length > visibleCount);
    }

    /* ── Reveal a linked comment/reply before the initial layout ──
       All comments are already in the DOM (no server pagination), but a
       linked comment can still be invisible because its top-level thread
       is past `visibleCount`, or it's a reply sitting inside a collapsed
       .cm-nested. Make sure both are open before the first layout/scroll. */
    (function revealLinkedComment() {
        const hash = window.location.hash;
        if (!hash || hash.indexOf('#comment-') !== 0) return;
        const $target = $(hash);
        if (!$target.length) return;

        const rootId = $target.attr('data-root-id') || $target.attr('data-id');
        const $rootCard = $('#comment-' + rootId);
        if ($rootCard.length) {
            const idx = $('#commentsListWrapper').children('.cm-card').index($rootCard);
            if (idx > -1) visibleCount = Math.max(visibleCount, idx + 1);
        }

        $target.parents('.cm-nested').each(function () {
            $(this).show();
            const nestedId = String(this.id).replace('replies-of-', '');
            $('.cm-toggle-replies-btn[data-target="nested-' + nestedId + '"]')
                .addClass('active').attr('aria-expanded', 'true')
                .find('.toggle-label').text('بستن');
        });

        $target.addClass('cm-highlight');
        setTimeout(() => $target.removeClass('cm-highlight'), 2000);
    })();

    layoutComments();

    $('#commentsLoadMoreBtn').on('click', function () {
        visibleCount += PER_PAGE;
        layoutComments();
    });

    $('#commentsSortSelect').on('change', function () {
        const sort = $(this).val();
        const byId = (a, b) => (parseInt($(a).data('id')) || 0) - (parseInt($(b).data('id')) || 0);
        const likes = el => parseInt($(el).find('.like-count').first().text()) || 0;
        const cards = $('#commentsListWrapper').children('.cm-card').get();
        if (!cards.length) return;

        if (sort === 'oldest') cards.sort(byId);
        else if (sort === 'popular') cards.sort((a, b) => likes(b) - likes(a) || byId(b, a));
        else cards.sort((a, b) => byId(b, a));

        layoutComments(cards);
    });
})();
</script>
