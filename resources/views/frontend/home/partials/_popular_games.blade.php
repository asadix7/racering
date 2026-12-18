<section class="popular-games-custom position-relative overflow-hidden">

    <h2 class="pg-title">بازی‌های پرطرفدار</h2>

    <!-- Swiper -->
    <div class="swiper mySwiper pg-swiper">
        <div class="swiper-wrapper">
            @foreach($popularGames as $game)
                <div class="swiper-slide">
                    <div class="pg-slide-inner">
                        <a href="{{ $game['url'] ?? '#' }}" title="{{ $game['title'] ?? '' }}">
                            <img src="{{ $game['picture'] ?? '' }}" alt="{{ $game['title'] ?? '' }}">
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Glass board — 18 blurred panels covering lower portion -->
    <div class="pg-glass-board" aria-hidden="true">
        @for($i = 0; $i < 18; $i++)
            <div class="pg-glass-panel"></div>
        @endfor
    </div>

    <!-- Navigation: prev · indicators · next (Figma node 1:13999) -->
    <div class="pg-nav-bar">
        <button class="pg-nav-btn" id="pgNavPrev" aria-label="قبلی">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12.9999 8L2.99993 8M7.49993 3.5L2.99993 8L7.49993 12.5" stroke="white" stroke-width="1.14286" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>
        <div class="pg-indicators" id="pgIndicators"></div>
        <button class="pg-nav-btn" id="pgNavNext" aria-label="بعدی">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M9.00007 13L14.0001 8L9.00007 3M14.0001 8H2.00007" stroke="white" stroke-width="1.14286" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>
    </div>

    <!-- CTA overlaid on glass board -->
    <div class="pg-cta">
        <p class="pg-cta-text">
            به جمع بازیکنان حرفه‌ای بپیوند، تورنومنت دلخواهت را پیدا کن و برای صدر جدول بجنگ!
        </p>
        <a href="{{ route('competitions') }}" class="pg-cta-btn">
            همین حالا شروع کنید
        </a>
    </div>

</section>

@include('frontend.layouts.stylesheet', ['stylesheet' => 'home-popular-games'])

@include('frontend.layouts.script-asset', ['scriptAsset' => 'home-popular-games'])
