@php
/**
 * @var \App\Models\BlogPost $post
 */
@endphp
<a href="{{ route('blog.single', $post->slug) }}" class="blog__post-list-item" title="{{ $post->title }}">
    <div class="blog__post-list-text">
        <div class="blog__post-list-meta">
            <div class="blog__post-list-comments">
                <span>{{ $post->comments()->count() }}</span>
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7.083 17.5c-.083 0-.158-.009-.233-.025a.86.86 0 0 1-.6-.8v-1.842H5.833A3.337 3.337 0 0 1 2.5 11.5V5.833A3.337 3.337 0 0 1 5.833 2.5h8.334A3.337 3.337 0 0 1 17.5 5.833V11.5a3.337 3.337 0 0 1-3.333 3.333h-3.95l-2.642 2.367a.83.83 0 0 1-.492.3Z" stroke="currentColor" stroke-width="1.2" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="blog__post-list-time">
                <span>{{ verta($post->created_at)->format('j . n . Y') }}</span>
                <i class="blog__post-list-sep"></i>
                <span>{{ $post->readingTime() }} دقیقه</span>
            </div>
        </div>
        <p class="blog__post-list-title">{{ $post->title }}</p>
    </div>
    <div class="blog__post-list-thumb">
        <img src="{{ $post->getImage('sm-thumb') }}" alt="{{ $post->title }}">
    </div>
</a>
