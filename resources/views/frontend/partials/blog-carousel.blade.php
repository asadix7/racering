{{-- Expects: $posts --}}
@if($posts->count() > 0)
<div class="blog__latest-carousel">
    <div class="container">
        <h2 class="blog__carousel-title">تازه‌ترین‌ها</h2>
        <div class="blog__carousel-wrap">
            <div class="swiper-container blog-carousel-swiper">
                <div class="swiper-wrapper">
                    @foreach($posts as $post)
                        <div class="swiper-slide">
                            <a href="{{ route('blog.single', $post->slug) }}"
                               class="blog__carousel-card"
                               title="{{ $post->title }}"
                               style="background-image: url('{{ $post->getImage('md-thumb') }}')">
                                <span class="blog__carousel-card-time">{{ verta($post->created_at)->formatDifference() }}</span>
                                <div class="blog__carousel-card-overlay">
                                    <h3><span>{{ $post->title }}</span></h3>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="blog__carousel-controls">
            <button class="blog__carousel-nav blog__carousel-nav--prev" type="button" aria-label="قبلی">
                <img src="{{ asset('assets/img/icons/blog-carousel-arrow-right.svg') }}" alt="">
            </button>
            <div class="blog__carousel-pagination"></div>
            <button class="blog__carousel-nav blog__carousel-nav--next" type="button" aria-label="بعدی">
                <img src="{{ asset('assets/img/icons/blog-carousel-arrow-left.svg') }}" alt="">
            </button>
        </div>
    </div>
</div>
@endif
