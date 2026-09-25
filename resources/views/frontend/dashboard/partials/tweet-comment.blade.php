@php
    $replyText = $reply->content['text'] ?? '';
    $author = $reply->user;
    $authorName = $author ? $author->displayName() : 'کاربر';
    $authorAvatar = $author ? ($author->avatar() ?? '/assets/img/default.jpg') : '/assets/img/default.jpg';
    $authorUrl = $author ? $author->url() : '#';
    $authorUsername = $author->username ?? '';
    $timeAgo = verta($reply->created_at)->formatDifference();
    $rootId = $rootId ?? $reply->id;

    /* Replies of replies are flattened onto the same visual level as direct
       replies — only the top-level node (depth 0) walks its whole subtree. */
    if ($depth === 0) {
        $flatDescendants = collect();
        $queue = $reply->replies->sortBy('created_at')->values()->all();
        while (!empty($queue)) {
            $child = array_shift($queue);
            $flatDescendants->push($child);
            foreach ($child->replies->sortBy('created_at') as $grandchild) {
                $queue[] = $grandchild;
            }
        }
        $nestedCount = $flatDescendants->count();
    }

    $replyToUser = $depth > 0 && isset($reply->parent) && $reply->parent ? $reply->parent->user : null;
@endphp
{{-- Shared markup for a comment at any depth. Depth > 0 nodes are always
     rendered flat, one level deep, inside the root comment's .cm-nested. --}}
<div class="cm-card {{ $depth > 0 ? 'cm-card--nested' : '' }}" id="comment-{{ $reply->id }}" data-username="{{ $authorUsername }}" data-id="{{ $reply->id }}" data-root-id="{{ $rootId }}">
    {{-- Header: Avatar + Name + Date on Right, More options (•••) on Left --}}
    <div class="cm-header">
        <div class="cm-meta">
            <a href="{{ $authorUrl }}">
                <img src="{{ $authorAvatar }}"
                     onerror='this.src="/assets/img/default.jpg"' alt="" class="cm-avatar {{ $depth > 0 ? 'cm-avatar--sm' : '' }}">
            </a>
            <a href="{{ $authorUrl }}" class="cm-name">{{ $authorName }}</a>
            <span class="cm-date">{{ $timeAgo }}</span>
        </div>
        <div class="cm-header-left">
            <button type="button" class="cm-reply-btn cm-reply-btn--header reply-trigger-btn">
                <svg class="cm-reply-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7.33333 2L4 5.33333L7.33333 8.66667M4 5.33333H9.2C9.94674 5.33333 10.3198 5.33333 10.6051 5.47866C10.8559 5.60649 11.0603 5.81032 11.1882 6.0612C11.3333 6.34613 11.3333 6.71933 11.3333 7.46461V14.0001" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>پاسخ</span>
            </button>
            <div style="position:relative;z-index:9999;">
                <button class="cm-more cm-menu-toggle" data-comment-id="{{ $reply->id }}" aria-label="گزینه‌های کامنت">
                    <img src="{{ asset('assets/img/icons/more-horizontal.svg') }}" alt="" class="cm-more-icon">
                </button>
                <div class="post-dropdown-menu cm-comment-dropdown" id="cmMenu{{ $reply->id }}" style="display:none;">
                    <button type="button" class="post-dropdown-item" onclick="copyCommentLink({{ $reply->id }})">
                        <span class="icon-share"></span> کپی لینک کامنت
                    </button>
                    @if(auth()->check() && auth()->id() !== $reply->from_id)
                        <button type="button" class="post-dropdown-item text-danger" onclick="reportComment({{ $reply->id }}, '{{ $authorUsername }}')">
                            <span class="icon-alert-tiangle"></span> گزارش تخلف
                        </button>
                    @endif
                    @if(auth()->check() && $reply->canDelete())
                        <button type="button" class="post-dropdown-item text-danger" onclick="deleteComment({{ $reply->id }})">
                            <span class="icon-trash"></span> حذف کامنت
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Comment Text --}}
    <p class="cm-text">@if($replyToUser)<a href="{{ $replyToUser->url() }}" class="cm-reply-mention">{{ '@' . ($replyToUser->username ?? $replyToUser->displayName()) }}</a>
        @endif{{ $replyText }}
    </p>

    {{-- Footer: Reply on right (RTL start on mobile), Reactions on left (RTL end on mobile / right-aligned on desktop) --}}
    <div class="cm-footer">
        {{-- Mobile Reply Button (hidden on desktop) --}}
        <button type="button" class="cm-reply-btn cm-reply-btn--footer reply-trigger-btn">
            <svg class="cm-reply-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M7.33333 2L4 5.33333L7.33333 8.66667M4 5.33333H9.2C9.94674 5.33333 10.3198 5.33333 10.6051 5.47866C10.8559 5.60649 11.0603 5.81032 11.1882 6.0612C11.3333 6.34613 11.3333 6.71933 11.3333 7.46461V14.0001" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>پاسخ</span>
        </button>
        <div class="cm-reactions">
            @if($depth === 0 && isset($nestedCount) && $nestedCount > 0)
                {{-- Desktop thread toggle button in reactions group --}}
                <button type="button" class="cm-reaction-btn cm-desktop-label cm-thread-count cm-toggle-replies-btn"
                        data-count="{{ $nestedCount }}" data-target="nested-{{ $reply->id }}" data-open="0" title="مشاهده پاسخ‌ها">
                    <svg class="cm-action-icon cm-thread-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6.25814 16.5015C7.35938 17.1366 8.63711 17.5 9.9997 17.5C14.1418 17.5 17.5 14.1421 17.5 10C17.5 5.85786 14.1421 2.5 10 2.5C5.85786 2.5 2.5 5.85786 2.5 10C2.5 11.3626 2.86337 12.6403 3.49849 13.7416L3.50095 13.7458C3.56207 13.8518 3.59288 13.9052 3.60684 13.9557C3.62001 14.0033 3.62368 14.0462 3.62031 14.0955C3.61669 14.1484 3.59884 14.2034 3.56224 14.3132L2.92155 16.2352L2.92074 16.2377C2.78557 16.6433 2.71798 16.846 2.76615 16.9811C2.80816 17.0989 2.9014 17.1919 3.01921 17.2339C3.15401 17.282 3.35587 17.2147 3.75962 17.0801L3.76465 17.0783L5.68671 16.4376C5.79614 16.4011 5.85178 16.3826 5.90466 16.379C5.95396 16.3756 5.99648 16.3801 6.04411 16.3932C6.09474 16.4072 6.1482 16.4381 6.2547 16.4995L6.25814 16.5015Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span><span class="replies-count">{{ $nestedCount }}</span> پاسخ</span>
                </button>
            @endif

            {{-- Dislike Button --}}
            <span class="cm-reaction-btn toggleDislikeEvent {{ has_like($reply,'active','dislike') }}"
                  data-type="{{ $reply->getMorphClass() }}" data-id="{{ $reply->id }}" title="دیسلایک">
                <svg class="cm-action-icon cm-action-icon--dislike" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M13.7666 4.70801L11.1833 2.70801C10.85 2.37467 10.1 2.20801 9.59998 2.20801H6.43331C5.43331 2.20801 4.34998 2.95801 4.09998 3.95801L2.09998 10.0413C1.68331 11.208 2.43331 12.208 3.68331 12.208H7.01665C7.51665 12.208 7.93331 12.6247 7.84998 13.208L7.43331 15.8747C7.26665 16.6247 7.76665 17.458 8.51665 17.708C9.18331 17.958 10.0166 17.6247 10.35 17.1247L13.7666 12.0413" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/>
                    <path d="M18.0166 4.70833V12.875C18.0166 14.0417 17.5166 14.4583 16.35 14.4583H15.5166C14.35 14.4583 13.85 14.0417 13.85 12.875V4.70833C13.85 3.54167 14.35 3.125 15.5166 3.125H16.35C17.5166 3.125 18.0166 3.54167 18.0166 4.70833Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span class="dislike-count" style="display:none;">{{ $reply->likes()->where('action','dislike')->count() }}</span>
                <span class="cm-desktop-label">دیسلایک</span>
            </span>

            {{-- Like Button --}}
            @php $likeCount = $reply->likes()->where('action','like')->count(); @endphp
            <span class="cm-reaction-btn toggleLikeEvent {{ has_like($reply,'active','like') }}"
                  data-type="{{ $reply->getMorphClass() }}" data-id="{{ $reply->id }}" title="پسندیدن">
                <svg class="cm-action-icon cm-action-icon--like" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M6.23328 15.292L8.81661 17.292C9.14994 17.6254 9.89994 17.792 10.3999 17.792H13.5666C14.5666 17.792 15.6499 17.042 15.8999 16.042L17.8999 9.95871C18.3166 8.79205 17.5666 7.79205 16.3166 7.79205H12.9833C12.4833 7.79205 12.0666 7.37538 12.1499 6.79205L12.5666 4.12538C12.7333 3.37538 12.2333 2.54205 11.4833 2.29205C10.8166 2.04205 9.98328 2.37538 9.64994 2.87538L6.23328 7.95871" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/>
                    <path d="M1.98328 15.292V7.12533C1.98328 5.95866 2.48328 5.54199 3.64994 5.54199H4.48328C5.64994 5.54199 6.14994 5.95866 6.14994 7.12533V15.292C6.14994 16.4587 5.64994 16.8753 4.48328 16.8753H3.64994C2.48328 16.8753 1.98328 16.4587 1.98328 15.292Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span class="like-count">{{ $likeCount }}</span>
                <span class="cm-desktop-label">نفر پسندیدن</span>
            </span>
        </div>
    </div>

    @if($depth === 0 && isset($nestedCount) && $nestedCount > 0)
        {{-- Thread toggle row (mobile only) --}}
        <div class="cm-replies-toggle-row">
            <button type="button" class="cm-replies-stat cm-toggle-replies-btn"
                    data-count="{{ $nestedCount }}" data-target="nested-{{ $reply->id }}"
                    data-open="0">
                <span class="toggle-label">مشاهده</span> <span class="replies-count">{{ $nestedCount }}</span> پاسخ
            </button>
        </div>
    @endif

    @if($depth === 0)
        {{-- Flattened replies container: replies of replies stay on this same level --}}
        <div class="cm-nested" id="replies-of-{{ $reply->id }}" style="display:none;">
            @if(isset($flatDescendants))
                @foreach($flatDescendants as $descendant)
                    @include('frontend.dashboard.partials.tweet-comment', ['reply' => $descendant, 'depth' => 1, 'rootId' => $rootId])
                @endforeach
            @endif
        </div>
    @endif
</div>
