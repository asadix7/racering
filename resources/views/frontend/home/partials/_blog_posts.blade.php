<section class="blog-posts-section">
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

            <div class="bp-top-grid-container">

                @if($featuredPost)
                        <?php
                        $blog_image = str_contains($featuredPost->thumbnail()->url('md-thumb'), "default-thumbnail")
                            ? getImage($featuredPost['postPictures'], 0, $type = 'md-thumb')
                            : $featuredPost->thumbnail()->url('md-thumb');
                        $featuredCategory = $featuredPost->categories()->first();
                        ?>
                    <a href="{{ route('blog.single', $featuredPost->slug) }}" title="{{ $featuredPost->title }}" class="bp-custom-card bp-featured-card">
                        <div class="bp-card-img-wrapper">
                            <img src="{{ $blog_image }}" alt="{{ $featuredPost->title }}" title="{{ $featuredPost->title }}">
                        </div>
                        <div class="bp-card-content">
                            <div class="bp-card-tag">{{ $featuredCategory->name ?? 'بدون دسته بندی' }}</div>
                            <h3 class="bp-card-title" style="font-size: 36px">{{ $featuredPost->title }}</h3>
                        </div>
                    </a>
                @endif

                @if($stackedPosts->isNotEmpty())
                    <div class="bp-left-stacked-col">
                        @foreach($stackedPosts as $post)
                                <?php
                                $blog_image = str_contains($post->thumbnail()->url('md-thumb'), "default-thumbnail")
                                    ? getImage($post['postPictures'], 0, $type = 'md-thumb')
                                    : $post->thumbnail()->url('md-thumb');
                                $category = $post->categories()->first();
                                ?>
                            <a href="{{ route('blog.single', $post->slug) }}" title="{{ $post->title }}" class="bp-custom-card">
                                <div class="bp-card-img-wrapper">
                                    <img src="{{ $blog_image }}" alt="{{ $post->title }}" title="{{ $post->title }}">
                                </div>
                                <div class="bp-card-content">
                                    <div class="bp-card-tag">{{ $category->name ?? 'بدون دسته بندی' }}</div>
                                    <h3 class="bp-card-title">{{ $post->title }}</h3>
                                    <p class="bp-card-desc">{{ $post->excerpt() }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif

            </div>

            @if($bottomPosts->isNotEmpty())
                <div class="bp-bottom-grid-container">
                    @foreach($bottomPosts as $post)
                            <?php
                            $blog_image = str_contains($post->thumbnail()->url('lg-thumb'), "default-thumbnail")
                                ? getImage($post['postPictures'], 0, $type = 'lg-thumb')
                                : $post->thumbnail()->url('md-thumb');
                            $category = $post->categories()->first();
                            ?>
                        <a href="{{ route('blog.single', $post->slug) }}" title="{{ $post->title }}" class="bp-custom-card bp-bottom-card">
                            <div class="bp-card-img-wrapper">
                                <img src="{{ $blog_image }}" alt="{{ $post->title }}" title="{{ $post->title }}">
                            </div>
                            <div class="bp-card-content">
                                <div class="bp-card-tag">{{ $category->name ?? 'بدون دسته بندی' }}</div>
                                <h3 class="bp-card-title">{{ $post->title }}</h3>
                                <p class="bp-card-desc">{{ $post->excerpt() }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="bp-view-all-container">
                <a href="{{ route('blog') }}" title="مشاهده همه مطالب" class="bp-view-all-btn">مشاهده همه مطالب</a>
            </div>
        @endif
    </div>
</section>