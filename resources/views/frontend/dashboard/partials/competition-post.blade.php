{{--
    Wall post: "competition created" (Figma 14:77946).
    Props: $post (Tweet of type competition), $competition (Competition)
--}}
@php
    $creator  = $competition->creator();
    $consoles = $competition->consoles()->get();
    $game     = $competition->game();
    $category = $competition->categories()->first();
    $stats    = [
        ['label' => 'بازی',            'value' => $game ? $game->name('fa') : 'نامشخص'],
        ['label' => 'شرکت کننده‌ها',   'value' => $competition->filledCapacity() . ' / ' . $competition->capacity . ' نفر'],
        ['label' => 'نوع بازی',        'value' => trim($competition->type()->get('name', 'نامشخص'))],
        ['label' => 'دسته بندی',       'value' => $category ? $category->name : 'نامشخص'],
        ['label' => 'ورودی',           'value' => $competition->entry_price > 0 ? number_format($competition->entry_price) . ' تومان' : 'رایگان'],
        ['label' => 'پلتفرم',          'value' => $consoles->count() > 0 ? $consoles->map(fn ($c) => $c->name('fa'))->implode('، ') : 'نامشخص'],
        ['label' => 'سطح مسابقه',      'value' => $competition->level() ?: 'نامشخص'],
    ];
@endphp

<article class="feed-post-card competition-post" data-id="{{ $post->id }}" data-url="{{ route('dashboard.tweets.show', $post->id) }}">
    <div class="competition-post__header">
        <a href="{{ $post->user->url() }}" class="competition-post__avatar">
            <img src="{{ $post->user->avatar() ?? '/assets/img/default.jpg' }}" onerror='this.src="/assets/img/default.jpg"' alt="{{ $post->user->displayName() }}">
        </a>
        <p class="competition-post__lead">
            {{ $post->user->displayName() }} تورنمنت
            <a href="{{ $competition->url() }}" class="competition-post__title-link">{{ $competition->title }}</a>
            را ایجاد کرد
        </p>
        <div class="post-more-options competition-post__tools">
            <span class="post-view-count">{{ $post->formattedViewsCount() }} بازدید</span>
            <span class="icon-dots post-menu-toggle" data-post-id="{{ $post->id }}">•••</span>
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

    <p class="competition-post__text">{{ $competition->excerpt() }}</p>

    @if(!$competition->isStarted())
        <div class="competition-post__countdown countdown"
             data-deadline="{{ \Carbon\Carbon::parse($competition->start_at)->toIso8601String() }}"
             data-expired-text="تورنمنت شروع شد">
            <p class="competition-post__countdown-main">
                <span data-part="days">0</span> روز
                <span data-part="hours">0</span> ساعت و
                <span data-part="minutes">0</span> دقیقه
            </p>
            <p class="competition-post__countdown-sub">تا شروع تورنمنت</p>
        </div>
    @endif

    <a href="{{ $competition->url() }}" title="{{ $competition->title }}" class="competition-post__banner">
        <img src="{{ $competition->thumbnail('sm-thumb') }}" alt="{{ $competition->title }}" onerror="this.style.display='none'">
    </a>

    <div class="competition-post__stats">
        @foreach($stats as $stat)
            <div class="competition-post__stat">
                <span class="competition-post__stat-label">{{ $stat['label'] }}</span>
                <span class="competition-post__stat-value">{{ $stat['value'] }}</span>
            </div>
        @endforeach
    </div>

    <div class="competition-post__divider"></div>

    <div class="competition-post__actions">
        <a href="{{ $competition->url() }}" class="competition-post__btn competition-post__btn--primary">
            <img src="{{ asset('assets/img/icons/post-home-white.svg') }}" alt="" width="17" height="18">
            شرکت در تورنمنت
        </a>
        @if($creator && auth()->id() !== $creator->id)
            <a href="{{ route('chats') }}?chat_id=User_{{ $creator->id }}" class="competition-post__btn competition-post__btn--ghost">
                <img src="{{ asset('assets/img/icons/post-home-dark.svg') }}" alt="" width="17" height="18">
                پیام به برگزارکننده
            </a>
        @endif
    </div>

    <div class="competition-post__divider"></div>

    @include('frontend.dashboard.partials.post-footer', ['post' => $post])
</article>
