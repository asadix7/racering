@extends('frontend.dashboard.layouts.master')
@section('title','داشبورد')
@section('body-class', 'tweet-detail-page')
@section('content')

<div class="page-header-title d-md-flex d-none align-items-center justify-content-between theme-text-main" style="direction:rtl;">
    <div class="d-flex align-items-center gap-2">
        <a href="javascript:history.back()" style="color:inherit;text-decoration:none;">
            <span class="icon-arr-right" style="cursor:pointer;font-size:20px;"></span>
        </a>
        <h4 style="font-family:'Yekan Bakh FaNum VF';font-weight:bold;margin:0;font-size:18px;">پست</h4>
    </div>
</div>

<div class="posts-feed-wrapper custom-post-container" style="direction:rtl;" data-vote-local>
    @if(isset($tweet))

        {{-- ===== Main Post ===== --}}
        @php
            $competition = $tweet->type->value === 'competition' ? $tweet->competition() : null;
            $isEndedPost = $competition && !empty($tweet->content['is_ended']);
        @endphp
        <article class="feed-post-card {{ $competition ? '' : 'post-card-figma theme-card-bg' }} {{ $tweet->type->value === 'repost' ? 'repost-card' : '' }} {{ $competition ? ($isEndedPost ? 'champion-post champion-post--detail' : 'competition-post competition-post--detail') : '' }}">

            @if($tweet->type->value === 'repost')
                {{-- ── Repost header ── --}}
                <div class="repost-top-header">
                    <div class="repost-top-header__right">
                        <img src="{{ asset('assets/img/icons/repost.svg') }}" alt="بازنشر" class="repost-header-icon" width="20" height="20">
                        <a href="{{ $tweet->user->url() }}" class="repost-by-label">بازنشر توسط {!! $tweet->user->tickIcon() !!} {{ $tweet->user->displayName() }}</a>
                    </div>
                    <div class="repost-top-header__left">
                        <div class="post-more-options" style="position:relative;z-index:9999;">
                            <span class="icon-dots theme-text-muted post-menu-toggle" style="cursor:pointer;padding:4px 8px;" data-post-id="{{ $tweet->id }}">•••</span>
                            <div class="post-dropdown-menu" id="postMenu{{ $tweet->id }}" style="display:none;">
                                <button type="button" class="post-dropdown-item"
                                        onclick="sharePost('{{ route('dashboard.tweets.show',$tweet->id) }}','{{ addslashes($tweet->title) }}')">
                                    <span class="icon-share"></span> اشتراک‌گذاری
                                </button>
                                @if(auth()->id() !== $tweet->from_id)
                                    <button type="button" class="post-dropdown-item text-danger" onclick="reportPost({{ $tweet->id }}, '{{ $tweet->user->username ?? '' }}')">
                                        <span class="icon-alert-tiangle"></span> گزارش تخلف
                                    </button>
                                @endif
                                @if(auth()->id() === $tweet->from_id && is_null($tweet->parent_id))
                                    <button type="button" class="post-dropdown-item" onclick="toggleComments({{ $tweet->id }})">
                                        <span class="icon-message"></span> {{ $tweet->comments_closed ? 'باز کردن نظرات' : 'بستن نظرات' }}
                                    </button>
                                @endif
                                @if(auth()->id() === $tweet->from_id || auth()->id() === $tweet->to_id)
                                    <button type="button" class="post-dropdown-item text-danger"
                                            onclick="deletePost({{ $tweet->id }}, '{{ ($tweet->to_user ?? $tweet->user)->username ?? '' }}')">
                                        <span class="icon-trash"></span> حذف پست
                                    </button>
                                @endif
                            </div>
                        </div>
                        <span class="post-view-count">
                            <span class="icon-eye"></span>
                            <span>{{ $tweet->formattedViewsCount() }}</span>
                        </span>
                    </div>
                </div>
            @elseif(!$competition)
                {{-- ── Regular post header ── --}}
                <div class="post-header d-flex justify-content-between align-items-center mb-3">
                    <div class="post-author-info d-flex align-items-center gap-2">
                        <a href="{{ $tweet->user->url() }}">
                            <img src="{{ $tweet->user->avatar() ?? '/assets/img/default.jpg' }}"
                                 onerror='this.src="/assets/img/default.jpg"' alt="avatar" class="author-avatar">
                        </a>
                        <div>
                            <a href="{{ $tweet->user->url() }}" style="color:inherit;text-decoration:none;">
                                <h3 class="author-name theme-text-main">{!! $tweet->user->tickIcon() !!} {{ $tweet->user->displayName() }}</h3>
                            </a>
                            <span class="post-date theme-text-muted">{{ verta($tweet->created_at)->format('j F، H:i') }}</span>
                        </div>
                    </div>
                    <div class="post-more-options" style="position:relative;z-index:9999;">
                        <span class="post-view-count">
                            <span class="icon-eye"></span>
                            <span>{{ $tweet->formattedViewsCount() }}</span>
                        </span>
                        <span class="icon-dots theme-text-muted post-menu-toggle"
                              style="cursor:pointer;padding:4px 8px;" data-post-id="{{ $tweet->id }}">•••</span>
                        <div class="post-dropdown-menu" id="postMenu{{ $tweet->id }}" style="display:none;">
                            <button type="button" class="post-dropdown-item"
                                    onclick="sharePost('{{ route('dashboard.tweets.show',$tweet->id) }}','{{ addslashes($tweet->title) }}')">
                                <span class="icon-share"></span> اشتراک‌گذاری
                            </button>
                            @if(auth()->id() !== $tweet->from_id)
                                <button type="button" class="post-dropdown-item text-danger" onclick="reportPost({{ $tweet->id }}, '{{ $tweet->user->username ?? '' }}')">
                                    <span class="icon-alert-tiangle"></span> گزارش تخلف
                                </button>
                            @endif
                            @if(auth()->id() === $tweet->from_id && is_null($tweet->parent_id))
                                <button type="button" class="post-dropdown-item" onclick="toggleComments({{ $tweet->id }})">
                                    <span class="icon-message"></span> {{ $tweet->comments_closed ? 'باز کردن نظرات' : 'بستن نظرات' }}
                                </button>
                            @endif
                            @if(auth()->id() === $tweet->from_id || auth()->id() === $tweet->to_id)
                                <button type="button" class="post-dropdown-item text-danger"
                                        onclick="deletePost({{ $tweet->id }}, '{{ ($tweet->to_user ?? $tweet->user)->username ?? '' }}')">
                                    <span class="icon-trash"></span> حذف پست
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if($competition)
                @if($isEndedPost)
                    @include('frontend.layouts.tweets.champion-body', ['tweet' => $tweet, 'competition' => $competition])
                @else
                    @include('frontend.dashboard.partials.competition-post-body', ['post' => $tweet, 'competition' => $competition])
                @endif
            @else
            <div class="post-main-body mb-3">
                @if($tweet->type->value !== 'repost')
                    <h2 class="feed-post-title theme-text-main">{{ $tweet->title }}</h2>
                @endif
                @php $postText = @$tweet->content['text'] ?? ''; @endphp
                @if($tweet->type->value === 'photo' && $tweet->media())
                    <div class="post-media-container">
                        <img src="{{ $tweet->media()->url() }}" alt="{{ $tweet->title }}" class="post-main-img" onerror="this.style.display='none'">
                    </div>
                @elseif($tweet->type->value === 'video' && $tweet->media())
                    <div class="post-media-container">
                        <video src="{{ $tweet->media()->url() }}" controls class="post-main-video" preload="metadata"></video>
                    </div>
                @elseif($tweet->type->value === 'audio' && $tweet->media())
                    <div class="post-audio-player" data-src="{{ $tweet->media()->url() }}">
                        <button type="button" class="audio-play-btn" aria-label="پخش">
                            <span class="play-icon"></span>
                            <span class="pause-icon"></span>
                        </button>
                        {{-- bars are generated to fit the width — see partials/audio-player-script --}}
                        <div class="audio-waveform" aria-hidden="true"></div>
                        <audio preload="metadata" src="{{ $tweet->media()->url() }}"></audio>
                    </div>
                @endif
                @if($postText)
                    <div class="feed-post-text-wrapper" data-post-text>
                        <p class="feed-post-text theme-text-sub">{{ $postText }}</p>
                        <button type="button" class="post-text-toggle-btn" style="display:none;">مشاهده بیشتر</button>
                    </div>
                @endif
                @include('frontend.layouts.tweets.showUserTags', ['tweet' => $tweet])
                @if($tweet->type->value === 'repost' && !$tweet->repostOf)
                    <div class="repost-inner-card repost-deleted"><p class="repost-inner-text">پست اصلی حذف شده است.</p></div>
                @endif
                @if($tweet->type->value === 'repost' && $tweet->repostOf)
                    @php $original = $tweet->repostOf; @endphp
                    <div class="repost-inner-card">
                        <div class="post-header">
                            <div class="post-author-info">
                                <a href="{{ $original->user->url() }}">
                                    <img src="{{ $original->user->avatar() ?? '/assets/img/default.jpg' }}"
                                         onerror='this.src="/assets/img/default.jpg"' alt="avatar" class="author-avatar">
                                </a>
                                <div>
                                    <a href="{{ $original->user->url() }}" style="color:inherit;text-decoration:none;">
                                        <h3 class="author-name theme-text-main">{!! $original->user->tickIcon() !!} {{ $original->user->displayName() }}</h3>
                                    </a>
                                    <span class="post-date theme-text-muted">{{ verta($original->created_at)->format('j F، H:i') }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="post-main-body">
                            <h2 class="feed-post-title theme-text-main">{{ $original->title }}</h2>
                            @php $origText = @$original->content['text'] ?? ''; @endphp
                            @if($original->type->value === 'photo' && $original->media())
                                <div class="post-media-container">
                                    <img src="{{ $original->media()->url() }}" alt="{{ $original->title }}" class="post-main-img" onerror="this.style.display='none'">
                                </div>
                            @elseif($original->type->value === 'video' && $original->media())
                                <div class="post-media-container">
                                    <video src="{{ $original->media()->url() }}" controls class="post-main-video" preload="metadata"></video>
                                </div>
                            @elseif($original->type->value === 'audio' && $original->media())
                                <div class="post-audio-player" data-src="{{ $original->media()->url() }}">
                                    <button type="button" class="audio-play-btn" aria-label="پخش">
                                        <span class="play-icon"></span>
                                        <span class="pause-icon"></span>
                                    </button>
                                    <div class="audio-waveform" aria-hidden="true"></div>
                                    <audio preload="metadata" src="{{ $original->media()->url() }}"></audio>
                                </div>
                            @endif
                            @if($origText)
                                <p class="feed-post-text theme-text-sub">{{ $origText }}</p>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
            @endif

            @if($isEndedPost ?? false)<div class="champion-post__divider"></div>@endif
            <div class="post-interaction-footer">
                <div class="left-actions">
                    <span class="stat-item toggleLikeEvent {{ has_like($tweet,'active','like') }}"
                          data-type="{{ $tweet->getMorphClass() }}" data-id="{{ $tweet->id }}">
                        <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6.23333 15.2917L8.81667 17.2917C9.15 17.625 9.9 17.7917 10.4 17.7917H13.5667C14.5667 17.7917 15.65 17.0417 15.9 16.0417L17.9 9.95833C18.3167 8.79167 17.5667 7.79167 16.3167 7.79167H12.9833C12.4833 7.79167 12.0667 7.375 12.15 6.79167L12.5667 4.125C12.7333 3.375 12.2333 2.54167 11.4833 2.29167C10.8167 2.04167 9.98333 2.375 9.65 2.875L6.23333 7.95833" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/><path d="M1.98333 15.2917V7.125C1.98333 5.95833 2.48333 5.54167 3.65 5.54167H4.48333C5.65 5.54167 6.15 5.95833 6.15 7.125V15.2917C6.15 16.4583 5.65 16.875 4.48333 16.875H3.65C2.48333 16.875 1.98333 16.4583 1.98333 15.2917Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span class="like-count">{{ $tweet->likes()->where('action','like')->count() }}</span>
                        <span class="stat-label"> پسندیدن</span>
                    </span>
                    <span class="stat-item toggleDislikeEvent {{ has_like($tweet,'active','dislike') }}"
                          data-type="{{ $tweet->getMorphClass() }}" data-id="{{ $tweet->id }}">
                        <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M13.7666 4.70835L11.1833 2.70835C10.85 2.37502 10.1 2.20835 9.59998 2.20835H6.43331C5.43331 2.20835 4.34998 2.95835 4.09998 3.95835L2.09998 10.0417C1.68331 11.2084 2.43331 12.2084 3.68331 12.2084H7.01665C7.51665 12.2084 7.93331 12.625 7.84998 13.2084L7.43331 15.875C7.26665 16.625 7.76665 17.4584 8.51665 17.7084C9.18331 17.9584 10.0166 17.625 10.35 17.125L13.7666 12.0417" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/><path d="M18.0166 4.70835V12.875C18.0166 14.0417 17.5166 14.4584 16.35 14.4584H15.5166C14.35 14.4584 13.85 14.0417 13.85 12.875V4.70835C13.85 3.54169 14.35 3.12502 15.5166 3.12502H16.35C17.5166 3.12502 18.0166 3.54169 18.0166 4.70835Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span class="dislike-count">{{ $tweet->likes()->where('action','dislike')->count() }}</span>
                        <span class="stat-label"> دیس‌لایک</span>
                    </span>
                    {{-- comment count — on mobile opens bottom sheet --}}
                    <span class="stat-item cm-open-sheet-btn" style="cursor:pointer;">
                        <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6.25814 16.5015C7.35938 17.1366 8.63711 17.5 9.9997 17.5C14.1418 17.5 17.5 14.1421 17.5 10C17.5 5.85786 14.1421 2.5 10 2.5C5.85786 2.5 2.5 5.85786 2.5 10C2.5 11.3626 2.86337 12.6403 3.49849 13.7416L3.50095 13.7458C3.56207 13.8518 3.59288 13.9052 3.60684 13.9557C3.62001 14.0033 3.62368 14.0462 3.62031 14.0955C3.61669 14.1484 3.59884 14.2034 3.56224 14.3132L2.92155 16.2352L2.92074 16.2377C2.78557 16.6433 2.71798 16.846 2.76615 16.9811C2.80816 17.0989 2.9014 17.1919 3.01921 17.2339C3.15401 17.282 3.35587 17.2147 3.75962 17.0801L3.76465 17.0783L5.68671 16.4376C5.79614 16.4011 5.85178 16.3826 5.90466 16.379C5.95396 16.3756 5.99648 16.3801 6.04411 16.3932C6.09474 16.4072 6.1482 16.4381 6.2547 16.4995L6.25814 16.5015Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span id="commentCount">{{ $tweet->replies->count() }}</span><span class="stat-label"> کامنت</span>
                    </span>
                    @if($tweet->type->value !== 'repost')
                    <span class="stat-item repost-btn-trigger"
                          data-post-id="{{ $tweet->id }}" title="بازنشر" style="cursor:pointer;">
                        <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.98332 4.29998H14.5167C15.9 4.29998 17.0167 5.41664 17.0167 6.79998V9.56665" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/><path d="M5.61666 1.66667L2.98332 4.29998L5.61666 6.93334" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/><path d="M17.0167 15.7H5.48332C4.09999 15.7 2.98332 14.5834 2.98332 13.2V10.4333" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/><path d="M14.3833 18.3333L17.0167 15.7L14.3833 13.0667" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span class="repost-count">{{ $tweet->reposts()->count() }}</span>
                        <span class="stat-label"> بازنشر</span>
                    </span>
                    @endif
                </div>
                <div class="right-actions">
                    <span class="action-btn savePostBtn {{ has_like($tweet,'active','save') }}"
                          data-type="{{ $tweet->getMorphClass() }}" data-id="{{ $tweet->id }}" title="ذخیره">
                        <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.349 7.848H10.561" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/><path fill-rule="evenodd" clip-rule="evenodd" d="M8.1 1.25C2.8 1.25 1.9 2.027 1.9 8.274c0 7-.13 8.815 1.2 8.815 1.33 0 3.5-3.07 5-3.07 1.52 0 3.7 3.07 5.02 3.07 1.33 0 1.2-1.815 1.2-8.815 0-6.247-.9-7.024-6.22-7.024z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <button class="action-btn share-btn"
                            onclick="sharePost('{{ route('dashboard.tweets.show',$tweet->id) }}','{{ addslashes($tweet->title) }}')"
                            title="اشتراک‌گذاری">
                        <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7.5 11.25L12.5 13.75M12.5 6.25L7.5 8.75M15 17.5C13.6193 17.5 12.5 16.3807 12.5 15C12.5 13.6193 13.6193 12.5 15 12.5C16.3807 12.5 17.5 13.6193 17.5 15C17.5 16.3807 16.3807 17.5 15 17.5ZM5 12.5C3.61929 12.5 2.5 11.3807 2.5 10C2.5 8.61929 3.61929 7.5 5 7.5C6.38071 7.5 7.5 8.61929 7.5 10C7.5 11.3807 6.38071 12.5 5 12.5ZM15 7.5C13.6193 7.5 12.5 6.38071 12.5 5C12.5 3.61929 13.6193 2.5 15 2.5C16.3807 2.5 17.5 3.61929 17.5 5C17.5 6.38071 16.3807 7.5 15 7.5Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>
            </div>
            {{-- ===== Comments Bottom Sheet ===== --}}
            <div class="cm-sheet-wrapper" id="commentsSheetWrapper">
                {{-- dark overlay — click to close on mobile --}}
                <div class="cm-backdrop" id="cmBackdrop"></div>

                @php $commentsClosed = $tweet->commentsClosed(); @endphp
                <div class="cm-sheet {{ $commentsClosed ? 'is-comments-closed' : '' }}" id="cmSheet">
                    {{-- Drag handle (mobile only) --}}
                    <button type="button" class="cm-drag-handle" aria-label="تغییر ارتفاع کامنت‌ها"><span class="cm-drag-bar"></span></button>

                    @if($commentsClosed)
                        <style>
                            #cmSheet.is-comments-closed .cm-input-area,
                            #cmSheet.is-comments-closed .reply-trigger-btn { display: none !important; }
                            #cmSheet .cm-closed-notice { text-align: right; direction: rtl; padding: 12px 16px; font-size: 13px; opacity: .7; }
                        </style>
                        <p class="cm-closed-notice">نظرات این پست بسته شده است</p>
                    @endif

                    {{-- Comment input --}}
                    <div id="cmComposerHome"></div>
                    <div class="cm-input-area">
                        {{-- Reply-to banner --}}
                        <div class="cm-reply-banner d-none" id="replyStatusBox">
                            <span>در حال پاسخ به <strong id="replyTargetUser"></strong></span>
                            <button type="button" id="cancelReplyBtn" class="cm-cancel-reply">✕</button>
                        </div>
                        <div class="cm-input-row">
                            <input type="hidden" id="parentIdInput" value="{{ $tweet->id }}">
                            <textarea id="commentInputField" class="cm-input" rows="1" aria-label="متن کامنت" placeholder="چیزی بنویسید..." dir="rtl"></textarea>
                            <span class="cm-v-divider"></span>
                            <button type="button" id="submitCommentBtn" class="cm-send-btn" aria-label="ارسال کامنت">
                                {{-- Desktop: send-2 icon --}}
                                <svg class="cm-icon-send-desktop" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M6.16667 5.26667L13.2417 2.90833C16.4167 1.85 18.1417 3.58333 17.0917 6.75833L14.7333 13.8333C13.15 18.5917 10.55 18.5917 8.96667 13.8333L8.26667 11.7333L6.16667 11.0333C1.40833 9.45 1.40833 6.85833 6.16667 5.26667Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M8.26666 11.7333L10.6167 9.375" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                {{-- Mobile: send icon rotated 180deg --}}
                                <svg class="cm-icon-send-mobile" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" style="transform: rotate(180deg) scaleY(-1)">
                                    <path d="M7.925 3.525L15.0583 7.09167C18.2583 8.69167 18.2583 11.3083 15.0583 12.9083L7.925 16.475C3.125 18.875 1.16667 16.9083 3.56667 12.1167L4.29167 10.675C4.475 10.3083 4.475 9.7 4.29167 9.33333L3.56667 7.88333C1.16667 3.09167 3.13333 1.125 7.925 3.525Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M4.46667 10H8.96667" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span class="cm-send-label">ارسال</span>
                            </button>
                        </div>
                        <div id="commentError" class="cm-error" style="display:none;"></div>
                    </div>

                    <div class="cm-scroll">
                    {{-- Comments list --}}
                    <div class="cm-list" id="commentsListWrapper">
                        @forelse($replies as $reply)
                            @include('frontend.dashboard.partials.tweet-comment', ['reply' => $reply, 'depth' => 0])
                            @if(!$loop->last)<div class="cm-divider"></div>@endif
                        @empty
                            <p class="cm-empty" id="noCommentsMsg">هنوز کامنتی ثبت نشده</p>
                        @endforelse
                    </div>

                    {{-- Load more --}}
                    <div class="dash-load-more" id="cmLoadMore" @if($totalReplies <= \App\Http\Controllers\Dashboard\HomeController::COMMENTS_PER_PAGE) style="display:none;" @endif>
                        <button type="button" class="dash-load-more__btn" id="cmLoadMoreBtn" onclick="loadMoreComments()">
                            <span class="dash-load-more__text">مشاهده بیشتر</span>
                            <span class="dash-load-more__icon">↓</span>
                        </button>
                    </div>
                    </div>
                </div>
            </div>
        </article>



    @endif
</div>

@endsection

@section('script')
<script>
const token    = $('meta[name=csrf-token]').attr('content');
const tweetId  = {{ $tweet->id ?? 0 }};
const ownerUrl = '{{ route('users.profile.action', ($tweet->to_user ?? $tweet->user)->username ?? '') }}';
const authorUrl= '{{ route('users.profile.action', $tweet->user->username ?? '') }}';
const myAvatar = '{{ auth()->user()->avatar() ?? '/assets/img/default.jpg' }}';
const myName   = '{{ auth()->user()->displayName() }}';
const myUrl    = '{{ auth()->user()->url() }}';
const myTick   = {!! json_encode(auth()->user()->tickIcon()) !!};

/* ── Long post "show more" toggle ── */
$('.feed-post-text-wrapper[data-post-text]').each(function() {
    const $wrap = $(this).addClass('is-clamped');
    const $text = $wrap.find('.feed-post-text');
    const $btn  = $wrap.find('.post-text-toggle-btn');
    requestAnimationFrame(function() {
        if ($text[0].scrollHeight > $text[0].clientHeight + 2) {
            $btn.show();
        } else {
            $wrap.removeClass('is-clamped');
        }
    });
    $btn.on('click', function() {
        const collapsed = $wrap.hasClass('is-clamped');
        $wrap.toggleClass('is-clamped');
        $btn.text(collapsed ? 'نمایش کمتر' : 'مشاهده بیشتر');
    });
});

/* ── Build comment card HTML ── */
function buildCommentCard(id, text, isNested, rootId, mention) {
    const morphClass  = 'Tweet';
    const cardClass   = isNested ? 'cm-card cm-card--nested' : 'cm-card';
    const avatarClass = isNested ? 'cm-avatar--sm' : '';
    /* Replies of replies are flattened onto one level, so only a true
       top-level comment gets its own nested-replies container. */
    const nested      = isNested ? '' : `<div class="cm-nested" id="replies-of-${id}" style="display:none;"></div>`;
    const safe        = $('<div>').text(text).html();
    const mentionHtml = mention ? `<a href="${mention.url}" class="cm-reply-mention">@${mention.username}</a> ` : '';

    return `
    <div class="${cardClass}" id="comment-${id}" data-username="{{ auth()->user()->username }}" data-id="${id}" data-root-id="${rootId ?? id}">
        <div class="cm-header">
            <div class="cm-meta">
                <a href="${myUrl}">
                    <img src="${myAvatar}" onerror='this.src="/assets/img/default.jpg"' alt="" class="cm-avatar ${avatarClass}">
                </a>
                <a href="${myUrl}" class="cm-name">${myTick} ${myName}</a>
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
                    <button class="cm-more cm-menu-toggle" data-comment-id="${id}" aria-label="گزینه‌های کامنت">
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
                    <svg class="cm-action-icon cm-action-icon--like" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6.23328 15.292L8.81661 17.292C9.14994 17.6254 9.89994 17.792 10.3999 17.792H13.5666C14.5666 17.792 15.6499 17.042 15.8999 16.042L17.8999 9.95871C18.3166 8.79205 17.5666 7.79205 16.3166 7.79205H12.9833C12.4833 7.79205 12.0666 7.37538 12.1499 6.79205L12.5666 4.12538C12.7333 3.37538 12.2333 2.54205 11.4833 2.29205C10.8166 2.04205 9.98328 2.37538 9.64994 2.87538L6.23328 7.95871" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/>
                        <path d="M1.98328 15.292V7.12533C1.98328 5.95866 2.48328 5.54199 3.64994 5.54199H4.48328C5.64994 5.54199 6.14994 5.95866 6.14994 7.12533V15.292C6.14994 16.4587 5.64994 16.8753 4.48328 16.8753H3.64994C2.48328 16.8753 1.98328 16.4587 1.98328 15.292Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span class="like-count">0</span>
                    <span class="cm-desktop-label">نفر پسندیدن</span>
                </span>
                <span class="cm-reaction-btn toggleDislikeEvent" data-type="${morphClass}" data-id="${id}" title="دیسلایک">
                    <svg class="cm-action-icon cm-action-icon--dislike" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M13.7666 4.70801L11.1833 2.70801C10.85 2.37467 10.1 2.20801 9.59998 2.20801H6.43331C5.43331 2.20801 4.34998 2.95801 4.09998 3.95801L2.09998 10.0413C1.68331 11.208 2.43331 12.208 3.68331 12.208H7.01665C7.51665 12.208 7.93331 12.6247 7.84998 13.208L7.43331 15.8747C7.26665 16.6247 7.76665 17.458 8.51665 17.708C9.18331 17.958 10.0166 17.6247 10.35 17.1247L13.7666 12.0413" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/>
                        <path d="M18.0166 4.70833V12.875C18.0166 14.0417 17.5166 14.4583 16.35 14.4583H15.5166C14.35 14.4583 13.85 14.0417 13.85 12.875V4.70833C13.85 3.54167 14.35 3.125 15.5166 3.125H16.35C17.5166 3.125 18.0166 3.54167 18.0166 4.70833Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span class="dislike-count" style="display:none;">0</span>
                    <span class="cm-desktop-label">دیسلایک</span>
                </span>
            </div>
        </div>
        ${nested}
    </div>`;
}

/* The same composer is used for a post and for replies at any depth. */
const mobileComments = window.matchMedia('(max-width: 768px)');
let replyCard = null;
let replyMention = null;
function profileUrl(username) {
    return '{{ route('dashboard.user.profile', '__USERNAME__') }}'.replace('__USERNAME__', encodeURIComponent(username));
}
let bodyScrollLockY = 0;
function lockBodyScroll() {
    bodyScrollLockY = window.scrollY || window.pageYOffset || 0;
    document.body.style.position = 'fixed';
    document.body.style.top = -bodyScrollLockY + 'px';
    document.body.style.left = '0';
    document.body.style.right = '0';
    document.body.style.width = '100%';
}
function unlockBodyScroll() {
    document.body.style.position = '';
    document.body.style.top = '';
    document.body.style.left = '';
    document.body.style.right = '';
    document.body.style.width = '';
    window.scrollTo(0, bodyScrollLockY);
}
function positionCommentComposer($card) {
    replyCard = $card && $card.length ? $card : null;
    const $composer = $('.cm-input-area');
    // On mobile the composer stays pinned above the scrolling list
    if (replyCard && !mobileComments.matches) {
        replyCard.children('.cm-footer').after($composer);
    } else {
        $('#cmComposerHome').after($composer);
    }
    resizeCommentInput();
}
function resizeCommentInput() {
    const input = document.getElementById('commentInputField');
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight, 160) + 'px';
}
function syncCommentSheetHeight() {
    if (!mobileComments.matches || !$('#commentsSheetWrapper').hasClass('cm-sheet-active')) return;
    sheet.style.setProperty(
        '--cm-sheet-height',
        $('#commentInputField').val().length ? 'calc(100dvh - 149px)' : 'calc(100dvh - 350px)'
    );
}
function openCommentSheet() {
    if (!mobileComments.matches) return;
    const $wrapper = $('#commentsSheetWrapper');
    if (!$wrapper.hasClass('cm-sheet-active')) lockBodyScroll();
    $wrapper.addClass('cm-sheet-active');
    resizeCommentInput();
    syncCommentSheetHeight();
}
function closeCommentSheet() {
    if ($('#commentsSheetWrapper').hasClass('cm-sheet-active')) unlockBodyScroll();
    $('#commentsSheetWrapper').removeClass('cm-sheet-active');
    sheet.style.removeProperty('--cm-sheet-height');
}
$('.cm-open-sheet-btn').attr({role: 'button', tabindex: 0, 'aria-label': 'نمایش کامنت‌ها'}).on('click keydown', function(e) {
    if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
    e.preventDefault();
    if (mobileComments.matches) openCommentSheet();
    else document.getElementById('commentInputField').focus();
});
$('#cmBackdrop').on('click', closeCommentSheet);
$(document).on('keydown', function(e) { if (e.key === 'Escape') closeCommentSheet(); });
mobileComments.addEventListener('change', function() {
    if (!mobileComments.matches) closeCommentSheet();
    positionCommentComposer(replyCard);
});
const sheet = document.getElementById('cmSheet');
const handle = sheet.querySelector('.cm-drag-handle');
let sheetDrag = null;
handle.addEventListener('pointerdown', function(e) {
    if (e.button !== 0) return;
    sheetDrag = { y: e.clientY, height: sheet.getBoundingClientRect().height };
    handle.setPointerCapture(e.pointerId);
    e.preventDefault();
});
handle.addEventListener('pointermove', function(e) {
    if (!sheetDrag) return;
    const height = Math.max(180, Math.min(window.innerHeight - 56, sheetDrag.height + sheetDrag.y - e.clientY));
    sheet.style.setProperty('--cm-sheet-height', height + 'px');
});
handle.addEventListener('pointerup', function(e) {
    if (!sheetDrag) return;
    const distance = e.clientY - sheetDrag.y;
    if (Math.abs(distance) < 5) {
        const expanded = sheet.getBoundingClientRect().height > window.innerHeight * 0.8;
        sheet.style.setProperty('--cm-sheet-height', expanded ? '62dvh' : 'calc(100dvh - 356px)');
    } else if (sheet.getBoundingClientRect().height <= 190 && distance > 80) closeCommentSheet();
    sheetDrag = null;
});
handle.addEventListener('pointercancel', function() { sheetDrag = null; });
handle.addEventListener('keydown', function(e) {
    if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
        e.preventDefault();
        sheet.style.setProperty('--cm-sheet-height', e.key === 'ArrowUp' ? 'calc(100dvh - 56px)' : '62dvh');
    }
});

/* ── Toggle nested replies ── */
$(document).on('click', '.cm-toggle-replies-btn', function(e) {
    e.stopPropagation();
    const $btn   = $(this);
    const count  = $btn.data('count');
    const target = '#replies-of-' + String($btn.data('target')).replace('nested-','');
    const $box   = $(target);
    const isOpen = $box.is(':visible');
    if (isOpen && $box.find('.cm-input-area').length) $('#cancelReplyBtn').trigger('click');
    $box.slideToggle(200);
    const $toggles = $('.cm-toggle-replies-btn').filter(function() {
        return $(this).data('target') === $btn.data('target');
    });
    $toggles.find('.replies-count').text(count);
    $toggles.toggleClass('active', !isOpen).attr('aria-expanded', String(!isOpen));
    $toggles.data('open', isOpen ? 0 : 1);
    $toggles.find('.toggle-label').text(isOpen ? 'مشاهده' : 'بستن');
});

/* ── Post three-dot menu ── */
$(document).on('click', '.post-menu-toggle', function(e) {
    e.stopPropagation();
    const $menu = $('#postMenu' + $(this).data('post-id'));
    $('.post-dropdown-menu').not($menu).hide();
    $menu.toggle();
});

/* ── Comment three-dot menu ── */
$(document).on('click', '.cm-menu-toggle', function(e) {
    e.stopPropagation();
    const $menu = $('#cmMenu' + $(this).data('comment-id'));
    $('.post-dropdown-menu').not($menu).hide();
    $menu.toggle();
});

$(document).on('click', function() { $('.post-dropdown-menu').hide(); });

async function reportPost(id, authorUsername) {
    $('.post-dropdown-menu').hide();
    var reportText = await showDashPrompt({
        title: 'دلیل گزارش را بنویسید',
        placeholder: 'توضیح تخلف...',
        confirmText: 'ثبت گزارش',
        danger: true
    });
    if (reportText === null) return;
    if (!reportText) { showDashToast('error', 'لطفاً دلیل گزارش را بنویسید'); return; }
    $.ajax({
        url: '{{ route('web.report.comment') }}',
        type: 'POST',
        data: { _token: token, id: id, type: 'Tweet', message: reportText },
        success(res) { showDashToast(res.ok ? 'success' : 'error', res.msg ?? (res.ok ? 'گزارش با موفقیت ثبت شد' : 'خطا')); },
        error() { showDashToast('error', 'خطا در ارتباط با سرور'); }
    });
}

async function reportComment(id, authorUsername) {
    $('.post-dropdown-menu').hide();
    var reportText = await showDashPrompt({
        title: 'دلیل گزارش را بنویسید',
        placeholder: 'توضیح تخلف...',
        confirmText: 'ثبت گزارش',
        danger: true
    });
    if (reportText === null) return;
    if (!reportText) { showDashToast('error', 'لطفاً دلیل گزارش را بنویسید'); return; }
    $.ajax({
        url: '{{ route('web.report.comment') }}',
        type: 'POST',
        data: { _token: token, id: id, type: 'Tweet', message: reportText },
        success(res) { showDashToast(res.ok ? 'success' : 'error', res.msg ?? (res.ok ? 'گزارش با موفقیت ثبت شد' : 'خطا')); },
        error() { showDashToast('error', 'خطا در ارتباط با سرور'); }
    });
}

function copyCommentLink(id) {
    $('.post-dropdown-menu').hide();
    const url = window.location.origin + window.location.pathname + '#comment-' + id;
    navigator.clipboard.writeText(url)
        .then(() => showDashToast('success', 'لینک کامنت کپی شد'))
        .catch(() => showDashToast('error', 'کپی لینک انجام نشد'));
}

/* ── Scroll to linked comment on page load ──
   The target may be a reply whose parent top-level comment hasn't been
   loaded yet (comments are paginated). Keep loading more pages until the
   comment shows up or there's nothing left to load. */
$(function() {
    const hash = window.location.hash;
    if (!hash || !hash.startsWith('#comment-')) return;

    function tryFind() {
        const $target = $(hash);
        if ($target.length) {
            /* expand any parent nested containers and sync their toggle button */
            $target.parents('.cm-nested').each(function() {
                $(this).show();
                const rootId = String(this.id).replace('replies-of-', '');
                const $toggles = $('.cm-toggle-replies-btn[data-target="nested-' + rootId + '"]');
                $toggles.addClass('active').attr('aria-expanded', 'true').data('open', 1);
                $toggles.find('.toggle-label').text('بستن');
            });
            $target.parents('.cm-sheet-wrapper').addClass('cm-sheet-active');
            setTimeout(function() {
                $('html,body').animate({ scrollTop: $target.offset().top - 80 }, 400);
                $target.addClass('cm-highlight');
                setTimeout(() => $target.removeClass('cm-highlight'), 2000);
            }, 300);
            return;
        }
        if ($('#cmLoadMore').is(':visible')) {
            loadMoreComments(tryFind);
        }
    }
    tryFind();
});

function toggleComments(id) {
    $('.post-dropdown-menu').hide();
    $.post(authorUrl, { _token: token, action: 'toggle-comments', id: id },
        function(res) {
            if (res.ok) {
                showDashToast('success', res.msg);
                setTimeout(function() { window.location.reload(); }, 800);
            } else { showDashToast('error', res.msg ?? 'خطا'); }
        }).fail(function() { showDashToast('error', 'خطا در ارتباط با سرور'); });
}

async function deletePost(id, ownerUsername) {
    $('.post-dropdown-menu').hide();
    if (!await showDashConfirm({ title: 'آیا می‌خواهید این پست را حذف کنید؟', confirmText: 'حذف پست' })) return;
    $.post('/u/' + ownerUsername + '/action',
        { _token: token, action: 'delete-tweet', id: id },
        function(res) {
            if (res.ok) {
                showDashToast('success', 'پست با موفقیت حذف شد');
                setTimeout(function() { window.location.href = '{{ route('dashboard') }}'; }, 1500);
            }
            else { showDashToast('error', res.msg ?? 'خطا'); }
        }).fail(function() { showDashToast('error', 'خطا در ارتباط با سرور'); });
}

async function deleteComment(id) {
    $('.post-dropdown-menu').hide();
    if (!await showDashConfirm({ title: 'آیا می‌خواهید این کامنت را حذف کنید؟', confirmText: 'حذف کامنت' })) return;
    $.post(ownerUrl, { _token: token, action: 'delete-tweet', id: id },
        function(res) {
            if (res.ok) {
                const $card = $('.cm-card[data-id="' + id + '"]');
                if ($card.find('.cm-input-area').length) $('#cancelReplyBtn').trigger('click');
                const $parentBox = $card.closest('.cm-nested');
                $card.prev('.cm-divider').remove();
                $card.next('.cm-divider').remove();
                $card.slideUp(200, function() {
                    $(this).remove();
                    if ($parentBox.length) {
                        const parentId = $parentBox.attr('id').replace('replies-of-', '');
                        const remaining = $parentBox.children('.cm-card').length;
                        const $toggles = $('[data-target="nested-' + parentId + '"]');
                        $toggles.data('count', remaining).find('.replies-count').text(remaining);
                        if (remaining === 0) {
                            $parentBox.hide();
                            $toggles.filter('.cm-thread-count').hide();
                            $parentBox.closest('.cm-card').children('.cm-replies-toggle-row').remove();
                        }
                    }
                });
                const $c = $('#commentCount');
                $c.text(Math.max(0, (parseInt($c.text()) || 0) - 1));
                showDashToast('success', 'کامنت حذف شد');
            } else { showDashToast('error', res.msg ?? 'خطا'); }
        }).fail(function() { showDashToast('error', 'خطا در ارتباط با سرور'); });
}

/* ── Like / Dislike ── */
const VOTE_URLS = {
    like:    '{{ route('api.toggleLike') }}',
    dislike: '{{ route('api.toggleDislike') }}'
};

function sendVote($el, kind) {
    const type = $el.data('type');
    const id   = $el.data('id');
    const sel  = '[data-type="' + type + '"][data-id="' + id + '"]';
    const $like    = $('.toggleLikeEvent' + sel);
    const $dislike = $('.toggleDislikeEvent' + sel);
    const $all     = $like.add($dislike);

    if ($all.data('voting')) return;
    $all.data('voting', true).addClass('is-voting');

    $.ajax({
        url: VOTE_URLS[kind], type: 'POST',
        data: { _token: token, type: type, id: id },
        success(res) {
            if (!res.ok) { showDashToast('error', res.msg ?? 'خطا'); return; }
            if (typeof res.likes    !== 'undefined') $like.find('.like-count').text(res.likes);
            if (typeof res.dislikes !== 'undefined') $dislike.find('.dislike-count').text(res.dislikes);
            $like.toggleClass('active', !!res.liked);
            $dislike.toggleClass('active', !!res.disliked);
        },
        error() { showDashToast('error', 'خطا در ارتباط با سرور'); },
        complete() { $all.data('voting', false).removeClass('is-voting'); }
    });
}

$(document).on('click', '.toggleLikeEvent',    function() { sendVote($(this), 'like'); });
$(document).on('click', '.toggleDislikeEvent', function() { sendVote($(this), 'dislike'); });

/* ── Repost ── */
$(document).on('click', '.repost-btn-trigger', function (e) {
    e.stopPropagation();
    var postId = $(this).data('post-id');
    var $btn   = $(this);

    showDashPrompt({
        title: 'بازنشر پست',
        placeholder: 'کپشن اختیاری...',
        confirmText: 'بازنشر',
        cancelText: 'انصراف'
    }).then(function (text) {
        if (text === null) return;
        $.ajax({
            url: '{{ route('api.repost') }}',
            type: 'POST',
            data: { _token: token, id: postId, text: text || '' },
            success: function (res) {
                if (res.ok) {
                    $btn.find('.repost-count').text(res.count);
                    $btn.addClass('active');
                    showDashToast('success', 'بازنشر با موفقیت انجام شد');
                } else {
                    showDashToast('error', res.msg ?? 'خطا');
                }
            },
            error: function () { showDashToast('error', 'خطا در ارتباط با سرور'); }
        });
    });
});

/* ── Save ── */
$(document).on('click', '.savePostBtn', function() {
    const $b = $(this);
    $.ajax({
        url: '{{ route('api.save') }}', type: 'POST',
        data: { _token: token, type: $b.data('type'), id: $b.data('id') },
        success(res) { if (res.ok) $b.toggleClass('active'); }
    });
});

/* ── Share ── */
function sharePost(url, title) {
    if (navigator.share) { navigator.share({ title, url }); }
    else { navigator.clipboard.writeText(url).then(() => showDashToast('success', 'لینک کپی شد')).catch(() => {}); }
}

/* ── Reply trigger ── */
$(document).on('click', '.reply-trigger-btn', function() {
    const $card    = $(this).closest('.cm-card');
    const username = $card.attr('data-username') || '';
    const cid      = $card.attr('data-id') || tweetId;
    replyMention   = { username: username, url: profileUrl(username) };
    $('#replyTargetUser').text('@' + username);
    $('#replyStatusBox').removeClass('d-none');
    positionCommentComposer($card);
    $('#parentIdInput').val(cid);
    $('#commentInputField').attr('placeholder', 'پاسخ به @' + username + '...').focus();
    if ($(window).width() <= 768) { openCommentSheet(); }
});

$('#cancelReplyBtn').on('click', function() {
    replyMention = null;
    $('#replyStatusBox').addClass('d-none');
    positionCommentComposer();
    $('#parentIdInput').val(tweetId);
    $('#commentInputField').attr('placeholder', 'چیزی بنویسید...');
});

/* ── Submit comment / reply ── */
$('#submitCommentBtn').on('click', function() {
    const text     = $('#commentInputField').val().trim();
    const parentId = parseInt($('#parentIdInput').val()) || tweetId;
    const $err     = $('#commentError').hide();

    if (!text) { $err.text('لطفاً متن را وارد کنید').show(); return; }

    const $btn = $(this).prop('disabled', true);
    const fd   = new FormData();
    fd.append('_token', token);
    fd.append('action', 'new-tweet');
    fd.append('text', text);
    fd.append('parent_id', parentId);

    $.ajax({
        url: ownerUrl, type: 'POST', data: fd, processData: false, contentType: false,
        success(res) {
            if (!res.ok) { $err.text(res.msg ?? 'خطا').show(); return; }

            const newId   = res.cmid;
            const isReply = (parentId !== tweetId);
            /* Replies of replies flatten onto the root comment's own thread. */
            const rootId  = isReply ? (replyCard ? (replyCard.attr('data-root-id') || parentId) : parentId) : newId;
            const card    = buildCommentCard(newId, text, isReply, rootId, isReply ? replyMention : null);

            if (isReply) {
                let $box = $('#replies-of-' + rootId);
                if (!$box.length) {
                    const $rootCard = $('.cm-card[data-id="' + rootId + '"]');
                    $box = $('<div class="cm-nested" id="replies-of-' + rootId + '"></div>');
                    $rootCard.append($box);
                }
                $box.show().append(card);
                $box.parents('.cm-nested').show();

                const newCount = $box.children('.cm-card').length;
                const $rootCard = $box.closest('.cm-card');

                /* update toggle btn count */
                const $toggles = $('[data-target="nested-' + rootId + '"]');
                if ($toggles.length) {
                    $toggles.data('count', newCount).find('.replies-count').text(newCount);
                    $toggles.show();
                } else {
                    /* no toggle yet — inject a replies-toggle-row after the footer */
                    const $existingToggle = $rootCard.children('.cm-replies-toggle-row').find('.cm-toggle-replies-btn');
                    if (!$existingToggle.length) {
                        $rootCard.children('.cm-footer').after(
                            `<div class="cm-replies-toggle-row">
                                <span class="cm-replies-stat cm-toggle-replies-btn" style="cursor:pointer;"
                                      data-count="${newCount}" data-target="nested-${rootId}" data-open="1">
                                    <span class="toggle-label">بستن</span> <span class="replies-count">${newCount}</span> پاسخ
                                </span>
                            </div>`
                        );
                    } else {
                        $existingToggle.data('count', newCount).find('.replies-count').text(newCount);
                    }
                }
                $box.prev('.cm-replies-toggle-row').find('.toggle-label').text('بستن');
                const $desktopThread = $rootCard.children('.cm-footer').find('.cm-thread-count');
                if ($desktopThread.length) {
                    $desktopThread.data('count', newCount).show().find('.replies-count').text(newCount);
                } else {
                    $rootCard.children('.cm-footer').find('.cm-reactions').append(`
                        <button type="button" class="cm-reaction-btn cm-desktop-label cm-thread-count cm-toggle-replies-btn"
                                data-count="${newCount}" data-target="nested-${rootId}" data-open="1" title="مشاهده پاسخ‌ها">
                            <svg class="cm-action-icon cm-thread-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M6.25814 16.5015C7.35938 17.1366 8.63711 17.5 9.9997 17.5C14.1418 17.5 17.5 14.1421 17.5 10C17.5 5.85786 14.1421 2.5 10 2.5C5.85786 2.5 2.5 5.85786 2.5 10C2.5 11.3626 2.86337 12.6403 3.49849 13.7416L3.50095 13.7458C3.56207 13.8518 3.59288 13.9052 3.60684 13.9557C3.62001 14.0033 3.62368 14.0462 3.62031 14.0955C3.61669 14.1484 3.59884 14.2034 3.56224 14.3132L2.92155 16.2352L2.92074 16.2377C2.78557 16.6433 2.71798 16.846 2.76615 16.9811C2.80816 17.0989 2.9014 17.1919 3.01921 17.2339C3.15401 17.282 3.35587 17.2147 3.75962 17.0801L3.76465 17.0783L5.68671 16.4376C5.79614 16.4011 5.85178 16.3826 5.90466 16.379C5.95396 16.3756 5.99648 16.3801 6.04411 16.3932C6.09474 16.4072 6.1482 16.4381 6.2547 16.4995L6.25814 16.5015Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span><span class="replies-count">${newCount}</span> پاسخ</span>
                        </button>
                    `);
                }

                const $c = $('#commentCount');
                $c.text((parseInt($c.text()) || 0) + 1);
            } else {
                $('#noCommentsMsg').remove();
                /* add divider before new comment if list is not empty */
                if ($('#commentsListWrapper .cm-card').length > 0) {
                    $('#commentsListWrapper').prepend('<div class="cm-divider"></div>');
                }
                $('#commentsListWrapper').prepend(card);
                const $c = $('#commentCount');
                $c.text((parseInt($c.text()) || 0) + 1);
            }

            replyMention = null;
            $('#commentInputField').val('').attr('placeholder', 'چیزی بنویسید...')
                .closest('.cm-input-row').removeClass('cm-input-row--active');
            $('#parentIdInput').val(tweetId);
            $('#replyStatusBox').addClass('d-none');
            positionCommentComposer();
            resizeCommentInput();
        },
        error() { $err.text('خطا در ارتباط با سرور').show(); },
        complete() { $btn.prop('disabled', false); }
    });
});

/* ── Load more comments ── */
let commentPage = 1;
const COMMENTS_PER_PAGE = {{ \App\Http\Controllers\Dashboard\HomeController::COMMENTS_PER_PAGE }};
const tweetShowUrl = '{{ route('dashboard.tweets.show', $tweet->id) }}';

function loadMoreComments(onDone) {
    commentPage++;
    $('#cmLoadMoreBtn').text('در حال بارگذاری...').prop('disabled', true);
    $.ajax({
        url: tweetShowUrl,
        data: { page: commentPage },
        success(html) {
            const $cards = $(html).filter('.cm-card, .cm-divider');
            if ($cards.length) {
                if ($('#commentsListWrapper .cm-card').length > 0) {
                    $('#commentsListWrapper').append('<div class="cm-divider"></div>');
                }
                $cards.css({ opacity: 0, transform: 'translateY(12px)' });
                $('#commentsListWrapper').append($cards);
                $cards.each(function(i) {
                    $(this).delay(i * 60).animate({ opacity: 1 }, { duration: 250, step(now) { this.style.transform = 'translateY(' + (12 * (1 - now)) + 'px)'; } });
                });
                $('#noCommentsMsg').remove();
            } else {
                commentPage--;
            }
            const loaded = $('#commentsListWrapper .cm-card').length;
            const $c = $('#commentCount');
            const total = parseInt($c.text()) || 0;
            if (loaded >= total) $('#cmLoadMore').hide();
        },
        error() { $('#cmLoadMore').hide(); },
        complete() {
            $('#cmLoadMoreBtn').text('مشاهده بیشتر').prop('disabled', false);
            if (onDone) onDone();
        }
    });
}

/* ── Active state: border-radius toggle (Figma 14-78618/79372) ── */
$('#commentInputField').on('input', function() {
    $(this).closest('.cm-input-row').toggleClass('cm-input-row--active', this.value.length > 0);
    resizeCommentInput();
    syncCommentSheetHeight();
}).on('keydown', function(e) {
    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
        e.preventDefault();
        $('#submitCommentBtn').trigger('click');
    }
});
</script>

{{-- Audio player: waveform fill + seek --}}
@include('frontend.dashboard.partials.audio-player-script')
@endsection
