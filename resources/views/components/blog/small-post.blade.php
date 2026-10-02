@php
/**
 * @var \App\Models\BlogPost $post
 */
@endphp
<div class="col-xl-6">
    <article class="post post--@@post-modifier">
        <figure>
            <a href="{{ route('blog.single', $post->slug) }}" title="{{ $post->title }}">
                <img src="{{ $post->getImage() }}" alt="{{ $post->title }}" title="{{ $post->title }}">
            </a>
        </figure>
        <h2>
            <a href="{{ route('blog.single', $post->slug) }}" title="{{ $post->title }}">
                {{ $post->title }}
            </a>
        </h2>
        <p>{{ $post->excerpt() }}</p>
        <div class="post__footer">
            <div class="post__footer-time">
                <span>{{ $post->readingTime() }}</span>
                <em>دقیقه</em>
            </div>
            <div class="post__footer-date">
                {{ verta($post->created_at)->format('j . n . Y') }}
            </div>
            @if($category = $post->categories()->first())
                <a class="post-category" href="{{ route('blog.category', $category->slug) }}" title="{{ $category->name }}">
                    {{ $category->name }}
                </a>
            @else
                <span class="post-category">بدون دسته‌بندی</span>
            @endif
        </div>
    </article>
</div>
