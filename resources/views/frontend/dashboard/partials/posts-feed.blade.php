{{--
    Posts Feed Partial
    Props:
      $posts        — paginated/collection of Tweet models
      $profileActionUrl — base URL for post actions (delete/report), e.g. route('users.profile.action', $user->username)
      $token        — CSRF token (optional; can be omitted and read from meta tag in JS)
--}}
<div class="posts-feed-wrapper mt-4" id="postsFeedWrapper" data-vote-local>
    @if(count($posts) > 0)
        @foreach($posts as $post)
            <article class="feed-post-card {{ $post->type->value === 'repost' ? 'repost-card' : '' }}" data-id="{{ $post->id }}" data-url="{{ route('dashboard.tweets.show', $post->id) }}">

                @if($post->type->value === 'repost')
                    {{-- ── Repost header: repeat icon + "بازنشر توسط …" on right, views + menu on left ── --}}
                    <div class="repost-top-header">
                        {{-- Right side first in DOM = visually right in RTL --}}
                        <div class="repost-top-header__right">
                            {{-- Icon first in DOM = visually rightmost in RTL flex --}}
                            <img src="{{ asset('assets/img/icons/repost.svg') }}" alt="بازنشر" class="repost-header-icon" width="20" height="20">
                            <a href="{{ $post->user->url() }}" class="repost-by-label">بازنشر توسط {{ $post->user->displayName() }}</a>
                        </div>
                        {{-- Left side second in DOM = visually left in RTL --}}
                        <div class="repost-top-header__left">
                            <div class="post-more-options" style="position:relative;">
                                <span class="icon-dots post-menu-toggle" style="cursor:pointer;padding:4px 8px;" data-post-id="{{ $post->id }}">•••</span>
                                <div class="post-dropdown-menu" id="postMenu{{ $post->id }}" style="display:none;">
                                    <button type="button" class="post-dropdown-item"
                                            onclick="sharePost('{{ route('dashboard.tweets.show', $post->id) }}','{{ addslashes($post->title) }}')">
                                        <span class="icon-share"></span> اشتراک‌گذاری
                                    </button>
                                    @if(auth()->id() !== $post->from_id)
                                        <button type="button" class="post-dropdown-item text-danger"
                                                onclick="reportPost({{ $post->id }}, '{{ $post->user->username ?? '' }}')">
                                            <span class="icon-alert-tiangle"></span> گزارش تخلف
                                        </button>
                                    @endif
                                    @if(auth()->id() === $post->from_id || auth()->id() === $post->to_id)
                                        <button type="button" class="post-dropdown-item text-danger"
                                                onclick="deletePost({{ $post->id }}, '{{ $post->user->username ?? '' }}')">
                                            <span class="icon-trash"></span> حذف پست
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <span class="post-view-count">
                                <span class="icon-eye"></span>
                                <span>{{ $post->formattedViewsCount() }}</span>
                            </span>
                        </div>
                    </div>
                @else
                    {{-- ── Regular post header ── --}}
                    <div class="post-header">
                        <div class="post-author-info">
                            <a href="{{ $post->user->url() }}">
                                <img src="{{ $post->user->avatar() ?? '/assets/img/default.jpg' }}" onerror='this.src="/assets/img/default.jpg"' alt="avatar" class="author-avatar">
                            </a>
                            <div>
                                <a href="{{ $post->user->url() }}"><h3 class="author-name">{{ $post->user->displayName() }}</h3></a>
                                <a href="{{ route('dashboard.tweets.show', $post->id) }}" class="post-date-link">
                                    <span class="post-date">{{ verta($post->created_at)->format('j F Y ساعت H:i') }}</span>
                                </a>
                            </div>
                        </div>
                        <div class="post-more-options" style="position:relative;">
                            <span class="post-view-count">
                                <span class="icon-eye"></span>
                                <span>{{ $post->formattedViewsCount() }}</span>
                            </span>
                            <span class="icon-dots post-menu-toggle" style="cursor:pointer;padding:4px 8px;" data-post-id="{{ $post->id }}">•••</span>
                            <div class="post-dropdown-menu" id="postMenu{{ $post->id }}" style="display:none;">
                                <button type="button" class="post-dropdown-item"
                                        onclick="sharePost('{{ route('dashboard.tweets.show', $post->id) }}','{{ addslashes($post->title) }}')">
                                    <span class="icon-share"></span> اشتراک‌گذاری
                                </button>
                                @if(auth()->id() !== $post->from_id)
                                    <button type="button" class="post-dropdown-item text-danger"
                                            onclick="reportPost({{ $post->id }}, '{{ $post->user->username ?? '' }}')">
                                        <span class="icon-alert-tiangle"></span> گزارش تخلف
                                    </button>
                                @endif
                                @if(auth()->id() === $post->from_id || auth()->id() === $post->to_id)
                                    <button type="button" class="post-dropdown-item text-danger"
                                            onclick="deletePost({{ $post->id }}, '{{ ($post->to_user ?? $post->user)->username ?? '' }}')">
                                        <span class="icon-trash"></span> حذف پست
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <div class="post-main-body">
                    @if($post->type->value !== 'repost' && $post->type->value !== 'competition')
                    <h2 class="feed-post-title">
                        <a href="{{ route('dashboard.tweets.show', $post->id) }}" style="color:inherit;text-decoration:none;">{{ $post->title }}</a>
                    </h2>
                    @endif
                    @if($post->type->value !== 'competition')
                        @php $postText = @$post->content['text'] ?? ''; @endphp
                        @if($postText)
                            <a href="{{ route('dashboard.tweets.show', $post->id) }}" class="feed-post-text-link">
                                <p class="feed-post-text">{{ \Illuminate\Support\Str::limit($postText, 200) }}</p>
                            </a>
                        @endif
                        @include('frontend.layouts.tweets.showUserTags', ['tweet' => $post])
                        @include('frontend.layouts.tweets.showHashtags', ['tweet' => $post])
                    @endif

                    @if($post->type->value === 'competition' && $post->competition())
                        @php $competition = $post->competition(); @endphp
                        <p class="feed-post-title competition-announce__lead">
                            {{ $post->user->displayName() }} تورنمنت
                            <a href="{{ $competition->url() }}" class="competition-announce__title-link">{{ $competition->title }}</a>
                            را ایجاد کرد
                        </p>
                        <p class="feed-post-text">{{ $competition->excerpt() }}</p>

                        @if(!$competition->isStarted())
                            <div class="competition-announce__countdown countdown"
                                 data-deadline="{{ \Carbon\Carbon::parse($competition->start_at)->toIso8601String() }}"
                                 data-expired-text="تورنمنت شروع شد">
                                <p class="competition-announce__countdown-main">
                                    <span data-part="days">0</span> روز
                                    <span data-part="hours">0</span> ساعت و
                                    <span data-part="minutes">0</span> دقیقه
                                </p>
                                <p class="competition-announce__countdown-sub">تا شروع تورنمنت</p>
                            </div>
                        @endif

                        <a href="{{ $competition->url() }}" title="{{ $competition->title }}" class="post-media-container competition-announce__banner d-block">
                            <img src="{{ $competition->thumbnail('sm-thumb') }}" alt="{{ $competition->title }}" class="post-main-img" onerror="this.style.display='none'">
                        </a>

                        <div class="competition-announce__actions">

                            <a href="{{ $competition->url() }}" class="competition-announce__btn competition-announce__btn--primary">
                                <img src="{{ asset('assets/img/icons/chequered-flag.png') }}" alt="" width="16" height="16">
                                شرکت در تورنمنت
                            </a>
                            <a href="{{ route('chats') }}?chat_id=User_{{ $competition->creator()->id }}" class="competition-announce__btn competition-announce__btn--ghost">
                                <img src="{{ asset('assets/img/icons/icon-home-outline.svg') }}" alt="" width="16" height="16">
                                پیام به برگزارکننده
                            </a>
                        </div>
                    @elseif($post->type->value === 'photo' && $post->media())
                        <a href="{{ route('dashboard.tweets.show', $post->id) }}" class="post-media-container d-block">
                            <img src="{{ $post->media()->url() }}" alt="{{ $post->title }}" class="post-main-img" onerror="this.style.display='none'">
                        </a>
                    @elseif($post->type->value === 'video' && $post->media())
                        <div class="post-media-container">
                            <video src="{{ $post->media()->url() }}" controls class="post-main-video" preload="metadata"></video>
                        </div>
                    @elseif($post->type->value === 'audio' && $post->media())
                        <div class="post-audio-player" data-src="{{ $post->media()->url() }}">
                            <button type="button" class="audio-play-btn" aria-label="پخش">
                                <span class="play-icon"></span>
                                <span class="pause-icon"></span>
                            </button>
                            <div class="audio-waveform" aria-hidden="true"></div>
                            <audio preload="metadata" src="{{ $post->media()->url() }}"></audio>
                        </div>
                    @elseif($post->type->value === 'repost' && !$post->repostOf)
                        <div class="repost-inner-card repost-deleted"><p class="repost-inner-text">پست اصلی حذف شده است.</p></div>
                    @elseif($post->type->value === 'repost' && $post->repostOf)
                        @php $original = $post->repostOf; @endphp
                        <div class="repost-inner-card">
                            {{-- Snapshot: identical structure to a regular post card --}}
                            <div class="post-header">
                                <div class="post-author-info">
                                    <a href="{{ $original->user->url() }}">
                                        <img src="{{ $original->user->avatar() ?? '/assets/img/default.jpg' }}"
                                             onerror='this.src="/assets/img/default.jpg"'
                                             alt="avatar" class="author-avatar">
                                    </a>
                                    <div>
                                        <a href="{{ $original->user->url() }}">
                                            <h3 class="author-name">{{ $original->user->displayName() }}</h3>
                                        </a>
                                        <span class="post-date">{{ verta($original->created_at)->format('j F، H:i') }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="post-main-body">
                                <h2 class="feed-post-title">{{ $original->title }}</h2>
                                @php $origText = @$original->content['text'] ?? ''; @endphp
                                @if($origText)
                                    <p class="feed-post-text">{{ \Illuminate\Support\Str::limit($origText, 200) }}</p>
                                @endif
                                @if($original->type->value === 'photo' && $original->media())
                                    <div class="post-media-container">
                                        <img src="{{ $original->media()->url() }}" alt="{{ $original->title }}"
                                             class="post-main-img" onerror="this.style.display='none'">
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
                            </div>
                        </div>
                    @endif
                </div>

                <div class="post-interaction-footer">
                    <div class="left-actions">
                        <span class="stat-item toggleLikeEvent {{ has_like($post,'active','like') }}"
                              data-type="{{ $post->getMorphClass() }}" data-id="{{ $post->id }}">
                            <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6.23333 15.2917L8.81667 17.2917C9.15 17.625 9.9 17.7917 10.4 17.7917H13.5667C14.5667 17.7917 15.65 17.0417 15.9 16.0417L17.9 9.95833C18.3167 8.79167 17.5667 7.79167 16.3167 7.79167H12.9833C12.4833 7.79167 12.0667 7.375 12.15 6.79167L12.5667 4.125C12.7333 3.375 12.2333 2.54167 11.4833 2.29167C10.8167 2.04167 9.98333 2.375 9.65 2.875L6.23333 7.95833" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/><path d="M1.98333 15.2917V7.125C1.98333 5.95833 2.48333 5.54167 3.65 5.54167H4.48333C5.65 5.54167 6.15 5.95833 6.15 7.125V15.2917C6.15 16.4583 5.65 16.875 4.48333 16.875H3.65C2.48333 16.875 1.98333 16.4583 1.98333 15.2917Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span class="like-count">{{ $post->likes()->where('action','like')->count() }}</span>
                            <span class="stat-label"> پسندیدن</span>
                        </span>
                        <span class="stat-item toggleDislikeEvent {{ has_like($post,'active','dislike') }}"
                              data-type="{{ $post->getMorphClass() }}" data-id="{{ $post->id }}">
                            <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M13.7666 4.70835L11.1833 2.70835C10.85 2.37502 10.1 2.20835 9.59998 2.20835H6.43331C5.43331 2.20835 4.34998 2.95835 4.09998 3.95835L2.09998 10.0417C1.68331 11.2084 2.43331 12.2084 3.68331 12.2084H7.01665C7.51665 12.2084 7.93331 12.625 7.84998 13.2084L7.43331 15.875C7.26665 16.625 7.76665 17.4584 8.51665 17.7084C9.18331 17.9584 10.0166 17.625 10.35 17.125L13.7666 12.0417" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10"/><path d="M18.0166 4.70835V12.875C18.0166 14.0417 17.5166 14.4584 16.35 14.4584H15.5166C14.35 14.4584 13.85 14.0417 13.85 12.875V4.70835C13.85 3.54169 14.35 3.12502 15.5166 3.12502H16.35C17.5166 3.12502 18.0166 3.54169 18.0166 4.70835Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span class="dislike-count">{{ $post->likes()->where('action','dislike')->count() }}</span>
                            <span class="stat-label"> دیس‌لایک</span>
                        </span>
                        <span class="stat-item">
                            <a href="{{ route('dashboard.tweets.show', $post->id) }}" style="display:inline-flex;align-items:center;gap:4px;color:inherit;text-decoration:none;">
                                <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6.25814 16.5015C7.35938 17.1366 8.63711 17.5 9.9997 17.5C14.1418 17.5 17.5 14.1421 17.5 10C17.5 5.85786 14.1421 2.5 10 2.5C5.85786 2.5 2.5 5.85786 2.5 10C2.5 11.3626 2.86337 12.6403 3.49849 13.7416L3.50095 13.7458C3.56207 13.8518 3.59288 13.9052 3.60684 13.9557C3.62001 14.0033 3.62368 14.0462 3.62031 14.0955C3.61669 14.1484 3.59884 14.2034 3.56224 14.3132L2.92155 16.2352L2.92074 16.2377C2.78557 16.6433 2.71798 16.846 2.76615 16.9811C2.80816 17.0989 2.9014 17.1919 3.01921 17.2339C3.15401 17.282 3.35587 17.2147 3.75962 17.0801L3.76465 17.0783L5.68671 16.4376C5.79614 16.4011 5.85178 16.3826 5.90466 16.379C5.95396 16.3756 5.99648 16.3801 6.04411 16.3932C6.09474 16.4072 6.1482 16.4381 6.2547 16.4995L6.25814 16.5015Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                {{ $post->replies->count() }}<span class="stat-label"> کامنت</span>
                            </a>
                        </span>
                        @if($post->type->value !== 'repost')
                        <span class="stat-item repost-btn-trigger"
                              data-post-id="{{ $post->id }}" title="بازنشر" style="cursor:pointer;">
                            <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.98332 4.29998H14.5167C15.9 4.29998 17.0167 5.41664 17.0167 6.79998V9.56665" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/><path d="M5.61666 1.66667L2.98332 4.29998L5.61666 6.93334" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/><path d="M17.0167 15.7H5.48332C4.09999 15.7 2.98332 14.5834 2.98332 13.2V10.4333" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/><path d="M14.3833 18.3333L17.0167 15.7L14.3833 13.0667" stroke="currentColor" stroke-width="1.25" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span class="repost-count">{{ $post->reposts()->count() }}</span>
                            <span class="stat-label"> بازنشر</span>
                        </span>
                        @endif
                    </div>
                    <div class="right-actions">
                        <span class="action-btn savePostBtn {{ has_like($post,'active','save') }}"
                              data-type="{{ $post->getMorphClass() }}" data-id="{{ $post->id }}" title="ذخیره">
                            <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.349 7.848H10.561" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/><path fill-rule="evenodd" clip-rule="evenodd" d="M8.1 1.25C2.8 1.25 1.9 2.027 1.9 8.274c0 7 -.13 8.815 1.2 8.815 1.33 0 3.5-3.07 5-3.07 1.52 0 3.7 3.07 5.02 3.07 1.33 0 1.2-1.815 1.2-8.815 0-6.247-.9-7.024-6.22-7.024z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <button class="action-btn share-btn"
                                onclick="sharePost('{{ route('dashboard.tweets.show', $post->id) }}','{{ addslashes($post->title) }}')"
                                title="اشتراک‌گذاری">
                            <svg class="post-action-icon" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7.5 11.25L12.5 13.75M12.5 6.25L7.5 8.75M15 17.5C13.6193 17.5 12.5 16.3807 12.5 15C12.5 13.6193 13.6193 12.5 15 12.5C16.3807 12.5 17.5 13.6193 17.5 15C17.5 16.3807 16.3807 17.5 15 17.5ZM5 12.5C3.61929 12.5 2.5 11.3807 2.5 10C2.5 8.61929 3.61929 7.5 5 7.5C6.38071 7.5 7.5 8.61929 7.5 10C7.5 11.3807 6.38071 12.5 5 12.5ZM15 7.5C13.6193 7.5 12.5 6.38071 12.5 5C12.5 3.61929 13.6193 2.5 15 2.5C16.3807 2.5 17.5 3.61929 17.5 5C17.5 6.38071 16.3807 7.5 15 7.5Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </div>
                </div>
            </article>
        @endforeach
    @else
        <div class="empty-body">
            <div class="empty-section__main">
                <span class="empty-body__main-icon icon-trash"></span>
                <span class="empty-body__main-text">پستی یافت نشد. افراد بیشتری را دنبال کنید!</span>
            </div>
        </div>
    @endif
</div>
