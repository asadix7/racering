<section class="blog-posts-section" style="margin-top: 4rem">
    <div class="container container--1500 px-4">
        <div class="bp-header">
            <h2>آخرین پست های وبلاگ</h2>
            <p>جدیدترین اخبار، تحلیل‌ها و راهنمای رقابت در دنیای گیمینگ و تورنمنت‌های آنلاین</p>
        </div>

        @if($posts->isEmpty())
            <p class="bp-empty">در حال حاضر پستی برای نمایش وجود ندارد.</p>
        @else
            @php
                // Split the collection into the three layout slots:
                // 0    -> big featured card
                // 1-2  -> left stacked column
                // 3-6  -> bottom grid (up to 4 cards)
                $featuredPost = $posts->get(0);
                $stackedPosts = $posts->slice(1, 2);
                $bottomPosts  = $posts->slice(3, 4);
            @endphp

            {{-- MOBILE: swiper (hidden on desktop) --}}
            <div class="bp-mobile-only">
                <div class="swiper bp-swiper">
                    <div class="bp-swiper-pagination swiper-pagination"></div>

                    <div class="swiper-wrapper">
                        @foreach($posts->slice(0, 3) as $post)
                            @php
                                $img = str_contains($post->thumbnail()->url('md-thumb'), 'default-thumbnail')
                                    ? getImage($post['postPictures'], 0, 'md-thumb')
                                    : $post->thumbnail()->url('md-thumb');
                                $cat = $post->categories()->first();
                                $commentsCount = $post->comments_count ?? $post->comments()->count();
                                $viewsCount = number_format(visits($post)->count());
                            @endphp
                            <div class="swiper-slide">
                                <a href="{{ route('blog.single', $post->slug) }}" title="{{ $post->title }}" class="bp-card">
                                    <div class="bp-card__thumb">
                                        <img src="{{ $img }}" alt="{{ $post->title }}">
                                    </div>
                                    <div class="bp-card__body">
                                        <div class="bp-card__content">
                                            <div class="bp-card__label">
                                                <div class="bp-card__cat">{{ $cat->name ?? 'بدون دسته بندی' }}</div>
                                                <div class="bp-card__readtime">
                                                    <img src="{{ asset('assets/img/icons/blog-read-time.svg') }}" width="16" height="16" alt="">
                                                    <span>{{ estimatedReadingTime($post->content) }}</span>
                                                </div>
                                            </div>
                                            <h3 class="bp-card__title">{{ $post->title }}</h3>
                                            <p class="bp-card__desc">{{ $post->excerpt() }}</p>
                                        </div>
                                        <div class="bp-card__footer">
                                            <span class="bp-card__time">{{ $post->created_at->diffForHumans() }}</span>

                                            <div class="bp-card__stats">

                                                <div class="bp-card__stat">
                                                    <span>{{ $commentsCount }}</span>
                                                    <img src="{{ asset('assets/img/icons/blog-comments.svg') }}" width="16" height="16" alt="">
                                                </div>
                                                <div class="bp-card__stat">
                                                    <span>{{ $viewsCount }}</span>
                                                    <img src="{{ asset('assets/img/icons/blog-views.svg') }}" width="16" height="16" alt="">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- compact list: posts 3-5 --}}
                @php $compactPosts = $posts->slice(3, 3); @endphp
                @if($compactPosts->isNotEmpty())
                    <div class="bp-compact-list">
                        @foreach($compactPosts as $post)
                            @php
                                $img = str_contains($post->thumbnail()->url('md-thumb'), 'default-thumbnail')
                                    ? getImage($post['postPictures'], 0, 'md-thumb')
                                    : $post->thumbnail()->url('md-thumb');
                                $cat = $post->categories()->first();
                                $commentsCount = $post->comments_count ?? $post->comments()->count();
                            @endphp
                            <a href="{{ route('blog.single', $post->slug) }}" title="{{ $post->title }}" class="bp-compact">
                                <div class="bp-compact__thumb">
                                    <img src="{{ $img }}" alt="{{ $post->title }}">
                                </div>
                                <div class="bp-compact__body">
                                    <div class="bp-compact__top">
                                        <span class="bp-compact__cat">{{ $cat->name ?? 'بدون دسته بندی' }}</span>
                                        <h3 class="bp-compact__title">{{ $post->title }}</h3>
                                    </div>
                                    <div class="bp-compact__meta">
                                        <span>{{ $commentsCount }}</span>
                                        <img src="{{ asset('assets/img/icons/blog-comments.svg') }}" width="16" height="16" alt="">
                                    </div>
                                </div>

                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- DESKTOP: original layout (hidden on mobile) --}}
            <div class="bp-desktop-only">
                <div class="bp-top-grid-container">

                    @if($featuredPost)
                            <?php
                            $blog_image = str_contains($featuredPost->thumbnail()->url('md-thumb'), "default-thumbnail")
                                ? getImage($featuredPost['postPictures'], 0, $type = 'md-thumb')
                                : $featuredPost->thumbnail()->url('md-thumb');
                            $featuredCategory = $featuredPost->categories()->first();
                            $featuredViews    = number_format(visits($featuredPost)->count());
                            $featuredComments = $featuredPost->comments_count ?? $featuredPost->comments()->count();
                            ?>
                        <a href="{{ route('blog.single', $featuredPost->slug) }}" title="{{ $featuredPost->title }}" class="bp-custom-card bp-featured-card">
                            <div class="bp-card-img-wrapper">
                                <img src="{{ $blog_image }}" alt="{{ $featuredPost->title }}" title="{{ $featuredPost->title }}">
                            </div>
                            <div class="bp-card-content">
                                <div class="bp-card-label-row">
                                    <div class="bp-card-tag">{{ $featuredCategory->name ?? 'بدون دسته بندی' }}</div>
{{--                                    <div class="bp-card-readtime">--}}
{{--                                        <img src="{{ asset('assets/img/icons/blog-read-time.svg') }}" width="16" height="16" alt="">--}}
{{--                                        <span>{{ estimatedReadingTime($featuredPost->content) }}</span>--}}
{{--                                    </div>--}}
                                </div>
                                <h3 class="bp-card-title" style="font-size: 36px;line-height: 1">{{ $featuredPost->title }}</h3>
{{--                                <div class="bp-card-footer">--}}
{{--                                    <span class="bp-card-time">{{ $featuredPost->created_at->diffForHumans() }}</span>--}}

{{--                                    <div class="bp-card-stats">--}}
{{--                                        <div class="bp-card-stat">--}}
{{--                                            <span>{{ $featuredComments }}</span>--}}
{{--                                            <img src="{{ asset('assets/img/icons/blog-comments.svg') }}" width="16" height="16" alt="">--}}
{{--                                        </div>--}}
{{--                                        <div class="bp-card-stat">--}}
{{--                                            <span>{{ $featuredViews }}</span>--}}
{{--                                            <img src="{{ asset('assets/img/icons/blog-views.svg') }}" width="16" height="16" alt="">--}}
{{--                                        </div>--}}

{{--                                    </div>--}}
{{--                                </div>--}}
                            </div>
                        </a>
                    @endif

                    @if($stackedPosts->isNotEmpty())
                        <div class="bp-left-stacked-col">
                            @foreach($stackedPosts as $post)
                                @include('frontend.home.partials._bp_custom_card', ['post' => $post])
                            @endforeach
                        </div>
                    @endif

                </div>

                @if($bottomPosts->isNotEmpty())
                    <div class="bp-bottom-grid-container">
                        @foreach($bottomPosts as $post)
                            @include('frontend.home.partials._bp_custom_card', ['post' => $post, 'extraClass' => 'bp-bottom-card', 'imageSize' => 'lg-thumb'])
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bp-view-all-container">
                <a href="{{ route('blog') }}" title="مشاهده همه مطالب" class="bp-view-all-btn">مشاهده همه مطالب</a>
            </div>
        @endif
    </div>
</section>

<style>
/* show/hide per breakpoint */
.bp-mobile-only { display: none; }
.bp-desktop-only { display: block; }

@media (max-width: 767px) {
    .bp-mobile-only  { display: block; }
    .bp-desktop-only { display: none; }

    .blog-posts-section { overflow: hidden; }

    /* ── Swiper ── */
    .bp-swiper {
        overflow: visible;
        margin-bottom: 0;
    }
    .bp-swiper .swiper-slide { width: 290px; }

    /* ── Swiper card ── */
    .bp-card {
        display: flex;
        flex-direction: column;
        background: rgba(255,255,255,0.02);
        border: 1px solid rgba(0,0,0,0.08);
        border-radius: 18px;
        overflow: hidden;
        text-decoration: none;
        height: 100%;
        direction: rtl;
    }
    .bp-card span{
        color: rgba(206, 207, 210, 1);
    }
    .bp-card__thumb {
        width: 100%;
        height: 195px;
        overflow: hidden;
        flex-shrink: 0;
    }
    .bp-card__thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .bp-card__body {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 16px 16px 8px;
        flex: 1;
    }
    .bp-card__content {
        display: flex;
        flex-direction: column;
        gap: 12px;
        flex: 1;
    }
    .bp-card__label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
    }
    .bp-card__cat {
        background: rgba(255,255,255,0.07);
        border-radius: 4px;
        padding: 0 6px;
        font-size: 12px;
        font-weight: 450;
        line-height: 18px;
        color: rgba(148, 151, 156, 1);
        white-space: nowrap;
    }
    .bp-card__readtime {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 500;
        line-height: 19px;
        color: rgba(255,255,255,0.75);
        white-space: nowrap;
    }
    .bp-card__readtime img { display: block; flex-shrink: 0; filter: brightness(0) invert(1) opacity(0.75); }
    .bp-card__title {
        font-size: 16px;
        font-weight: 450;
        line-height: 24px;
        color: #fff;
        margin: 0;
        text-align: right;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-wrap: wrap;

    }
    .bp-card__desc {
        font-size: 12px;
        font-weight: 325;
        line-height: 19px;
        color: rgba(148, 151, 156, 1);
        margin: 0;
        text-align: right;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-wrap: wrap;
    }
    .bp-card__footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
    }
    .bp-card__stats {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .bp-card__stat {
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 12px;
        font-weight: 500;
        line-height: 19px;
        color: rgba(255,255,255,0.75);
    }
    .bp-card__stat img { display: block; flex-shrink: 0; filter: brightness(0) invert(1) opacity(0.75); }
    .bp-card__time {
        font-size: 12px;
        font-weight: 500;
        line-height: 19px;
        color: rgba(255,255,255,0.75);
        white-space: nowrap;
    }

    /* ── Swiper pagination pills ── */
    .bp-swiper-pagination {
        position: static !important;
        display: flex;
        justify-content: center;
        gap: 3px;
        margin-top: 14px;
        margin-bottom: 24px;
    }
    .bp-swiper-pagination .swiper-pagination-bullet {
        width: 20px;
        height: 4px;
        border-radius: 100px;
        background: #333;
        opacity: 1;
        margin: 0 !important;
        transition: width 0.2s, background 0.2s;
    }
    .bp-swiper-pagination .swiper-pagination-bullet-active {
        width: 23px;
        background: #f10039;
    }

    /* ── Compact list ── */
    .bp-compact-list {
        display: flex;
        flex-direction: column;
        gap: 24px;
        margin-bottom: 20px;
        margin-top: 2rem;
    }
    .bp-compact {
        display: flex;
        align-items: stretch;
        gap: 0;
        text-decoration: none;
        direction: rtl;
    }
    .bp-compact__body {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding-right: 12px;
        min-width: 0;
    }
    .bp-compact__top {
        display: flex;
        flex-direction: column;
        gap: 13px;
    }
    .bp-compact__cat {
        background: rgba(255,255,255,0.07);
        border-radius: 4px;
        padding: 0 6px;
        font-size: 12px;
        font-weight: 450;
        line-height: 18px;
        color: #b6b6b6;
        display: inline-block;
        width: fit-content;
        /*align-self: flex-end;*/
    }
    .bp-compact__title {
        font-size: 14px;
        font-weight: 450;
        line-height: 20px;
        color: #fff;
        margin: 0;
        text-align: right;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .bp-compact__meta {
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 12px;
        font-weight: 325;
        line-height: 19px;
        color: #414651;
        justify-content: flex-end;
    }
    .bp-compact__meta img { display: block; flex-shrink: 0; }
    .bp-compact__thumb {
        flex: 1;
        min-width: 0;
        height: 158px;
        border-radius: 18px;
        overflow: hidden;
        flex-shrink: 0;
    }
    .bp-compact__thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        border-radius: 18px;
    }
}

/* ── Light mode overrides (mobile) ── */
@media (max-width: 767px) {
    /* Section heading gradient */
    .light-mode .blog-posts-section .bp-header h2 {
        background: linear-gradient(to left, rgba(98,98,98,0.75), #2b2b2b);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    /* Pagination inactive bullets */
    .light-mode .bp-swiper-pagination .swiper-pagination-bullet {
        background: #f5f5f5;
    }

    /* Swiper card */
    .light-mode .bp-card {
        background: #fff;
        border-color: rgba(0,0,0,0.08);
    }
    .light-mode .bp-card__readtime img,
    .light-mode .bp-card__stat img {
        filter: brightness(0) opacity(0.7);
    }
    .light-mode .bp-card__cat {
        background: rgba(0,0,0,0.05);
        color: #535862;
    }
    .light-mode .bp-card__title {
        color: #181d27;
    }
    .light-mode .bp-card__desc {
        color: #535862;
    }
    .light-mode .bp-card__readtime,
    .light-mode .bp-card__stat,
    .light-mode .bp-card__time {
        color: #1a1a1a;
    }

    /* Compact items */
    .light-mode .bp-compact__cat {
        background: rgba(0,0,0,0.05);
        color: #b6b6b6;
    }
    .light-mode .bp-compact__title {
        color: #181d27;
    }
    .light-mode .bp-compact__meta {
        color: #414651;
    }

    /* View all button */
    .light-mode .bp-view-all-btn {
        color: #717680;
    }
}
</style>
