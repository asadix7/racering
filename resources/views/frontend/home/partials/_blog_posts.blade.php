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

@include('frontend.layouts.stylesheet', ['stylesheet' => 'home-blog'])
