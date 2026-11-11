{{--
    Repost card — renders the reposter's card wrapping the original post.
    Props: $tweet (the repost Tweet), $user (reposter), $original (original Tweet)
--}}
@php
    $caption      = @$tweet->content['text'] ?? '';
    $origUser     = $original->user;
    $origText     = @$original->content['text'] ?? '';
    $repostCount  = \App\Models\Tweet::where('repost_id', $original->id)->where('type', 'repost')->count();
    $likeCount    = $tweet->likes()->where('action','like')->count();
    $dislikeCount = $tweet->likes()->where('action','dislike')->count();
    $commentCount = $tweet->replies->count();
@endphp

<div
    data-displayName="{{ $user->displayName() }}"
    data-type="{{ $tweet->type->value }}"
    data-id="{{ $tweet->id }}"
    id="tweets{{ $tweet->id }}"
    class="feed-post-card repost-card"
    data-url="{{ route('dashboard.tweets.show', $tweet->id) }}">

    {{-- ── Repost header ── --}}
    <div class="repost-top-header">
        <div class="repost-top-header__left">
            <span class="post-view-count">
                <span class="icon-eye"></span>
                <span>{{ $tweet->formattedViewsCount() }}</span>
            </span>
            <span class="icon-dots post-menu-toggle" style="cursor:pointer;padding:4px 8px;" data-post-id="{{ $tweet->id }}">•••</span>
            <div class="post-dropdown-menu" id="postMenu{{ $tweet->id }}" style="display:none;">
                <button type="button" class="post-dropdown-item"
                        onclick="sharePost('{{ route('dashboard.tweets.show', $tweet->id) }}','{{ addslashes($tweet->title) }}')">
                    <span class="icon-share"></span> اشتراک‌گذاری
                </button>
                @if(auth()->id() !== $tweet->from_id)
                    <button type="button" class="post-dropdown-item text-danger"
                            onclick="reportPost({{ $tweet->id }}, '{{ $user->username ?? '' }}')">
                        <span class="icon-alert-tiangle"></span> گزارش تخلف
                    </button>
                @endif
                @if(auth()->id() === $tweet->from_id || auth()->id() === $tweet->to_id)
                    <button type="button" class="post-dropdown-item text-danger"
                            onclick="deletePost({{ $tweet->id }}, '{{ $user->username ?? '' }}')">
                        <span class="icon-trash"></span> حذف پست
                    </button>
                @endif
            </div>
        </div>
        <div class="repost-top-header__right">
            <span class="repost-by-label">بازنشر توسط {!! $user->tickIcon() !!} {{ $user->displayName() }}</span>
            <img src="{{ asset('assets/img/icons/repost.svg') }}" alt="بازنشر" class="repost-icon" width="20" height="20">
        </div>
    </div>

    {{-- ── Reposter caption ── --}}
    @if($caption)
        <p class="repost-caption">{{ $caption }}</p>
    @endif

    {{-- ── Original post inner card ── --}}
    <div class="repost-inner-card">
        <div class="repost-inner-header">
            <div class="repost-inner-author-meta">
                <span class="repost-inner-author-name">{!! $origUser->tickIcon() !!} {{ $origUser->displayName() }}</span>
                <span class="repost-inner-date">{{ verta($original->created_at)->format('j F، H:i') }}</span>
            </div>
            <a href="{{ $origUser->url() }}">
                <img src="{{ $origUser->avatar() ?? '/assets/img/default.jpg' }}"
                     onerror='this.src="/assets/img/default.jpg"'
                     alt="{{ $origUser->displayName() }}" class="repost-inner-avatar">
            </a>
        </div>

        @if($origText)
            <p class="repost-inner-text">{{ \Illuminate\Support\Str::limit($origText, 200) }}</p>
        @endif

        @if($original->type->value === 'photo' && $original->media())
            <div class="repost-inner-media">
                <img src="{{ $original->media()->url() }}" alt="{{ $original->title }}" class="repost-inner-img"
                     onerror="this.style.display='none'">
            </div>
        @elseif($original->type->value === 'video' && $original->media())
            <div class="repost-inner-media">
                <video src="{{ $original->media()->url() }}" controls class="repost-inner-video" preload="metadata"></video>
            </div>
        @endif
    </div>

    {{-- ── Divider ── --}}
    <div class="post-divider-line"></div>

    {{-- ── Interaction footer ── --}}
    <div class="post-interaction-footer">
        <div class="left-actions">
            <span class="stat-item toggleLikeEvent {{ has_like($tweet,'active','like') }}"
                  data-type="{{ $tweet->getMorphClass() }}" data-id="{{ $tweet->id }}">
                <span class="icon-like"></span>
                <span class="like-count">{{ $likeCount }}</span>
                <span> پسندیدن</span>
            </span>
            <span class="stat-item toggleDislikeEvent {{ has_like($tweet,'active','dislike') }}"
                  data-type="{{ $tweet->getMorphClass() }}" data-id="{{ $tweet->id }}">
                <span class="icon-dislike"></span>
                <span class="dislike-count">{{ $dislikeCount }}</span>
                <span> دیس‌لایک</span>
            </span>
            <span class="stat-item">
                <span class="icon-message"></span>
                <a href="{{ route('dashboard.tweets.show', $tweet->id) }}">{{ $commentCount }} کامنت</a>
            </span>
            <span class="stat-item repost-count-item">
                <img src="{{ asset('assets/img/icons/repost.svg') }}" alt="بازنشر" width="16" height="16" style="opacity:.7;">
                <span class="repost-count">{{ $repostCount }}</span>
                <span> بازنشر</span>
            </span>
        </div>
        <div class="right-actions">
            <span class="action-btn savePostBtn {{ has_like($tweet,'active','save') }}"
                  data-type="{{ $tweet->getMorphClass() }}" data-id="{{ $tweet->id }}" title="ذخیره">
                <span class="icon-bookmark"></span>
            </span>
            <button class="action-btn share-btn"
                    onclick="sharePost('{{ route('dashboard.tweets.show', $tweet->id) }}','{{ addslashes($tweet->title) }}')"
                    title="اشتراک‌گذاری">
                <span class="icon-share"></span>
            </button>
        </div>
    </div>
</div>
