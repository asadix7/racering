@php
    /** @var \App\Models\Tweet $tweet */
    $likeCount    = $tweet->likes()->where(['action' => 'like'])->count();
    $dislikeCount = $tweet->likes()->where(['action' => 'dislike'])->count();
    $repostCount  = $tweet->reposts()->count();
    $commentCount = $tweet->replies()->count();
@endphp

<article class="champion-post" id="tweets{{ $tweet->id }}" data-type="{{ $tweet->type->value }}" data-id="{{ $tweet->id }}" data-cmid="{{ $tweet->id }}">
    <img class="champion-post__confetti" src="{{ asset('assets/img/icons/champion-confetti.svg') }}" alt="">

    <p class="champion-post__title">{{ $tweet->title }}</p>

    <div class="champion-post__trophy">
        <img src="{{ asset('assets/img/champion-trophy.png') }}" alt="{{ $competition->title }}">
    </div>

    <a href="{{ $competition->url() }}" title="{{ $competition->title }}" class="champion-post__btn">مشاهده نتایج</a>

    <div class="champion-post__divider"></div>

    <div class="champion-post__social">
        <div class="champion-post__stats">
            <div class="champion-post__stat toggleLikeEvent {{ has_like($tweet, 'active', 'like') }}" data-type="{{ $tweet->getMorphClass() }}" data-id="{{ $tweet->id }}">
                <img src="{{ asset('assets/img/icons/post-like.svg') }}" alt="">
                <span><em class="counter like-count">{{ $likeCount }}</em> نفر پسندیدن</span>
            </div>
            <div class="champion-post__stat toggleDislikeEvent {{ has_like($tweet, 'active', 'dislike') }}" data-type="{{ $tweet->getMorphClass() }}" data-id="{{ $tweet->id }}">
                <img src="{{ asset('assets/img/icons/post-dislike.svg') }}" alt="">
                <span>دیسلایک <em class="counter dislike-count">{{ $dislikeCount }}</em></span>
            </div>
            <a href="{{ route('dashboard.tweets.show', $tweet->id) }}" class="champion-post__stat reply-to-tweet">
                <img src="{{ asset('assets/img/icons/post-comment.svg') }}" alt="">
                <span>{{ $commentCount }} کامنت</span>
            </a>
            <div class="champion-post__stat repost-btn-trigger" data-post-id="{{ $tweet->id }}">
                <img src="{{ asset('assets/img/icons/post-repost.svg') }}" alt="">
                <span><em class="repost-count">{{ $repostCount }}</em> بازنشر</span>
            </div>
        </div>

        <div class="champion-post__actions">
            <button type="button" class="champion-post__icon-btn savePostBtn {{ has_like($tweet, 'active', 'save') }}" data-type="{{ $tweet->getMorphClass() }}" data-id="{{ $tweet->id }}" title="ذخیره">
                <img class="champion-post__bookmark" src="{{ asset('assets/img/icons/post-bookmark.svg') }}" alt="">
            </button>
            <button type="button" class="champion-post__icon-btn" onclick="sharePost('{{ route('dashboard.tweets.show', $tweet->id) }}','{{ addslashes($tweet->title) }}')" title="اشتراک‌گذاری">
                <img src="{{ asset('assets/img/icons/post-share.svg') }}" alt="">
            </button>
        </div>
    </div>
</article>
