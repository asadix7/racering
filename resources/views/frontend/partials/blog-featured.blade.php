@if($featuredPosts->count() > 0)
<div class="container">
    <div class="blog__featured">
        {{-- Left column: posts 1 & 2 (stacked) --}}
        <div class="blog__featured-stack">
            @foreach($featuredPosts->take(2) as $post)
                <a href="{{ route('blog.single', $post->slug) }}"
                   class="blog__featured-card"
                   title="{{ $post->title }}"
                   style="background-image: url('{{ $post->getImage('md-thumb') }}')">
                    <x-blog.video-badge :post="$post" />
                    <div class="blog__featured-card-overlay">
                            <h3><span>{{ $post->title }}</span></h3>
                        </div>
                </a>
            @endforeach
        </div>

        {{-- Middle column: post 3 (tall) --}}
        @if($featuredPosts->count() >= 3)
            @php $mainPost = $featuredPosts->skip(2)->first(); @endphp
            <div class="blog__featured-main">
                <a href="{{ route('blog.single', $mainPost->slug) }}"
                   class="blog__featured-card blog__featured-card--tall"
                   title="{{ $mainPost->title }}"
                   style="background-image: url('{{ $mainPost->getImage('lg-thumb') }}')">
                    <x-blog.video-badge :post="$mainPost" />
                    <div class="blog__featured-card-overlay">
                            <h3><span>{{ $mainPost->title }}</span></h3>
                        </div>
                </a>
            </div>
        @endif

        {{-- Right column: posts 4 & 5 (stacked) --}}
        <div class="blog__featured-stack">
            @foreach($featuredPosts->skip(3) as $post)
                <a href="{{ route('blog.single', $post->slug) }}"
                   class="blog__featured-card"
                   title="{{ $post->title }}"
                   style="background-image: url('{{ $post->getImage('md-thumb') }}')">
                    <x-blog.video-badge :post="$post" />
                    <div class="blog__featured-card-overlay">
                            <h3><span>{{ $post->title }}</span></h3>
                        </div>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endif
