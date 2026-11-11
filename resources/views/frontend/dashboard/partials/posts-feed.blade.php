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
            @if($post->type->value === 'competition')
                @php $competition = $post->competition(); @endphp
                @continue(is_null($competition))
                @if(!empty($post->content['is_ended']))
                    @include('frontend.layouts.tweets.champion', ['tweet' => $post, 'competition' => $competition])
                @else
                    @include('frontend.dashboard.partials.competition-post', ['post' => $post, 'competition' => $competition])
                @endif
                @continue
            @endif
            <article class="feed-post-card {{ $post->type->value === 'repost' ? 'repost-card' : '' }}" data-id="{{ $post->id }}" data-url="{{ route('dashboard.tweets.show', $post->id) }}">

                @if($post->type->value === 'repost')
                    {{-- ── Repost header: repeat icon + "بازنشر توسط …" on right, views + menu on left ── --}}
                    <div class="repost-top-header">
                        {{-- Right side first in DOM = visually right in RTL --}}
                        <div class="repost-top-header__right">
                            {{-- Icon first in DOM = visually rightmost in RTL flex --}}
                            <img src="{{ asset('assets/img/icons/repost.svg') }}" alt="بازنشر" class="repost-header-icon" width="20" height="20">
                            <a href="{{ $post->user->url() }}" class="repost-by-label">بازنشر توسط {!! $post->user->tickIcon() !!} {{ $post->user->displayName() }}</a>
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
                                <a href="{{ $post->user->url() }}"><h3 class="author-name">{!! $post->user->tickIcon() !!} {{ $post->user->displayName() }}</h3></a>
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
                    @if($post->type->value !== 'repost')
                    <h2 class="feed-post-title">
                        <a href="{{ route('dashboard.tweets.show', $post->id) }}" style="color:inherit;text-decoration:none;">{{ $post->title }}</a>
                    </h2>
                    @endif
                    @php $postText = @$post->content['text'] ?? ''; @endphp
                    @if($postText)
                        <a href="{{ route('dashboard.tweets.show', $post->id) }}" class="feed-post-text-link">
                            <p class="feed-post-text">{{ \Illuminate\Support\Str::limit($postText, 200) }}</p>
                        </a>
                    @endif
                    @include('frontend.layouts.tweets.showUserTags', ['tweet' => $post])
                    @include('frontend.layouts.tweets.showHashtags', ['tweet' => $post])

                    @if($post->type->value === 'photo' && $post->media())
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
                                            <h3 class="author-name">{!! $original->user->tickIcon() !!} {{ $original->user->displayName() }}</h3>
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

                @include('frontend.dashboard.partials.post-footer', ['post' => $post])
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
