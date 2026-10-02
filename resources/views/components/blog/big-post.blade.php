<div class="col-xl-12">
    <div class="blog__big-post">
        <a href="{{ route('blog.single', $post->slug) }}" title="{{ $post->title }}">
            <img style="width: 100%;max-height: 439px" src="{{ $post->getImage('sm-thumb') }}" alt="{{ $post->title }}" title="{{ $post->title }}">
        </a>
        <div class="blog__big-post-blur">
            <img src="{{ $post->getImage('sm-thumb') }}" alt="{{ $post->title }}" title="{{ $post->title }}">
        </div>
        <div class="blog__big-post-over">
            <h2>
                <a href="{{ route('blog.single', $post->slug) }}" title="{{ $post->title }}">{{ $post->title }}</a>
            </h2>
            <div class="blog__big-post-over-foot">
                <div class="blog__big-post-over-time">
                    <em>{{ $post->readingTime() }}</em>
                    <span>دقیقه</span>
                </div>
                <span>{{ verta($post->created_at)->format('j . n . Y') }}</span>
                @if($category = $post->categories()->first())
                    <a class="post-category" href="{{ route('blog.category', $category->slug) }}" title="{{ $category->name }}">
                        {{ $category->name }}
                    </a>
                @else
                    <span class="post-category">بدون دسته‌بندی</span>
                @endif
            </div>
        </div>
    </div>
</div>
