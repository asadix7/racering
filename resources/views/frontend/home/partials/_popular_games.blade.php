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

<style>
    .popular-games-custom {
        background-color: #0A0B0D;
        background-image: url('/assets/img/bg/popular-games-bg-dark.png');
        background-size: cover;
        background-position: center top;
        background-repeat: no-repeat;
        font-family: YekanBakh, sans-serif;
        height: 960px;
        display: flex;
        flex-direction: column;
        align-items: center;
        overflow: hidden;
        max-width: 100vw;
        width: 100%;
        box-sizing: border-box;
    }

    body.light-mode .popular-games-custom {
        background-color: #f5f5f7;
        background-image: url('/assets/img/bg/popular-games-bg-light.png');
    }

    /* Title */
    .pg-title {
        background: linear-gradient(90deg, #fff 0%, #868686 100%);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
        font-size: 64px;
        font-weight: 800;
        text-align: center;
        margin-top: 56px;
        margin-bottom: 0;
        position: relative;
        z-index: 10;
        width: 100%;
    }

    body.light-mode .pg-title {
        background: linear-gradient(90deg, rgba(98, 98, 98, 0.75) 0%, #2b2b2b 100%);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* Swiper */
    .pg-swiper {
        width: 100%;
        height: 570px;
        padding-top: 20px;
        position: absolute;
        top: 185px;
        z-index: 5;
        overflow: visible !important;
    }

    .pg-swiper .swiper-wrapper {
        overflow: visible !important;
    }

    .pg-swiper .swiper-slide {
        width: 440px;
        height: 570px;
        overflow: visible;
        background: transparent;
    }

    /* Inner wrapper carries clip, radius, shadow so translateY works freely */
    .pg-slide-inner {
        width: 100%;
        height: 100%;
        border-radius: 44px;
        overflow: hidden;
        box-shadow: 0 15px 35px rgba(0,0,0,0.35);
    }

    .pg-slide-inner a {
        display: block;
        width: 100%;
        height: 100%;
    }

    .pg-swiper .swiper-slide img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
    }

    /* Glass board */
    .pg-glass-board {
        position: absolute;
        left: 0;
        right: 0;
        top: 640px;
        height: 340px;
        display: flex;
        pointer-events: none;
        z-index: 20;
    }

    .pg-glass-panel {
        flex: 1 0 0;
        height: 100%;
        backdrop-filter: blur(50px);
        -webkit-backdrop-filter: blur(50px);
        background: linear-gradient(269deg, rgba(22,22,24,0.40) 1.07%, rgba(0,0,0,0.40) 17.36%, rgba(26,26,29,0.00) 98.79%);
        box-shadow: inset 0 2px 4px 0 rgba(255,255,255,0.16);
    }
    body.light-mode .pg-glass-panel {
        background: linear-gradient(269deg, rgba(234,234,237,0.40) 1.07%, rgba(255,255,255,0.40) 17.36%, rgba(253,253,253,0.00) 98.79%);
        box-shadow: inset 0 2px 4px 0 rgba(255,255,255,0.5);
    }

    /* Nav bar: prev · dots · next (Figma: Buttons Container 1:13999) */
    .pg-nav-bar {
        display: none;
        position: absolute;
        top: 710px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 30;
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 367px;
        max-width: 90vw;
        height: 32px;
    }

    /* Arrow buttons — desktop hidden, mobile visible */
    .pg-nav-btn, .pg-indicators  {
        display: none;
    }

    @media (max-width: 768px) {
    .pg-nav-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: rgba(26, 26, 26, 0.2);
        border: 0.571px solid #1f1f1f;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 8px;
        box-sizing: border-box;
        flex-shrink: 0;
        transition: background 0.2s ease;
        outline: none;
    }

    .pg-nav-btn:hover {
        background: rgba(26, 26, 26, 0.45);
    }

    .pg-nav-btn:active {
        transform: scale(0.93);
    }

    .pg-nav-btn.swiper-button-disabled {
        opacity: 0.3;
        pointer-events: none;
    }

    .pg-nav-btn svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        transform: rotate(180deg);
    }
        /* Dot indicators (Figma: Indicators Container 1:14003) */
        .pg-indicators {
            display: flex;
            align-items: center;
            gap: 1.889px;
        }
    }



    .pg-dot {
        height: 2.519px;
        border-radius: 62.963px;
        background: #333;
        transition: width 0.3s ease, background 0.3s ease;
        flex-shrink: 0;
    }

    .pg-dot-inactive {
        width: 10.284px;
    }

    .pg-dot-active {
        width: 14.481px;
        background: #f10039;
    }

    /* CTA */
    .pg-cta {
        position: absolute;
        top: 790px;
        left: 50%;
        transform: translateX(-50%);
        text-align: center;
        z-index: 30;
        pointer-events: auto;
        width: 820px;
        max-width: 90vw;
    }

    .pg-cta-text {
        color: #fff;
        font-size: 30px;
        font-weight: 700;
        line-height: 1.4;
        margin-bottom: 20px;
    }

    body.light-mode .pg-cta-text {
        color: #000;
    }

    .pg-cta-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 44px;
        padding: 0 24px;
        background: linear-gradient(180deg, #00B442 0%, #004E1D 100%);
        border: 2px solid rgba(255,255,255,0.4);
        border-radius: 12px;
        color: #fff;
        font-weight: 700;
        font-size: 16px;
        text-decoration: none;
        box-shadow: 0 0 1px 0 #B7B7B7, 0 4px 12px 0 rgba(116,116,116,0.24);
        transition: all 0.3s ease;
    }

    .pg-cta-btn:hover {
        background: linear-gradient(90deg, #00A859 0%, #00C266 100%);
        box-shadow: 0 6px 24px rgba(0,168,89,0.5);
        transform: translateY(-1px);
        color: #fff;
    }

    .pg-cta-btn:active { transform: scale(0.96); }

    /* Slide click — Slam to Black transition */
    .pg-veil {
        position: fixed;
        inset: 0;
        background: #000;
        z-index: 9000;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.3s ease;
    }

    .pg-shockwave {
        position: fixed;
        border-radius: 50%;
        border: 3px solid rgba(241, 0, 57, 0.85);
        pointer-events: none;
        z-index: 9002;
        /* top/left/width/height set by JS */
        transform: translate(-50%, -50%) scale(0.5);
        opacity: 1;
        transition: transform 0.5s cubic-bezier(0.15, 0.85, 0.35, 1),
                    opacity   0.5s ease;
    }

    /* Fixed clone that flies out — escapes swiper stacking context */
    .pg-card-clone {
        position: fixed;
        overflow: hidden;
        pointer-events: none;
        z-index: 9001;
        transform-origin: center center;
        /* top/left/width/height/border-radius set by JS */
        transition: transform   0.38s cubic-bezier(0.22, 1, 0.36, 1),
                    box-shadow  0.38s ease;
    }

    .pg-card-clone img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }


    /* ── Mobile ── */
    @media (max-width: 768px) {
        .popular-games-custom {
            height: auto;
            min-height: 650px;
            padding-bottom: 0;
        }

        .pg-title {
            font-size: 28px;
            margin-top: 28px;
        }

        .pg-swiper {
            top: 90px;
            height: 330px;
        }

        .pg-swiper .swiper-slide {
            width: 230px;
            height: 330px;
            border-radius: 24px;
        }

        .pg-glass-board {
            top: 380px;
            height: 280px;
        }

        /* Nav bar sits between slides end and CTA */
        .pg-nav-bar {
            top: 450px;
            width: min(367px, 90vw);
        }

        .pg-cta {
            top: 500px;
            width: 90%;
        }

        .pg-cta-text {
            font-size: 16px;
            margin-bottom: 14px;
        }

        .pg-cta-btn {
            font-size: 14px;
            height: 40px;
            padding: 0 20px;
        }
    }
</style>

<script>
(function () {
    var animating = false;

    function pgSlam(link) {
        if (animating) return;
        animating = true;

        var href  = link.getAttribute('href');
        if (!href || href === '#') { animating = false; return; }

        var inner = link.closest('.pg-slide-inner');
        var img   = link.querySelector('img');
        if (!inner) { window.location.href = href; return; }

        var rect   = inner.getBoundingClientRect();
        var cx     = rect.left + rect.width  / 2;
        var cy     = rect.top  + rect.height / 2;
        var radius = Math.max(rect.width, rect.height);

        /* 1 — dark veil */
        var veil = document.createElement('div');
        veil.className = 'pg-veil';
        document.body.appendChild(veil);

        /* 2 — shockwave ring */
        var ring = document.createElement('div');
        ring.className = 'pg-shockwave';
        ring.style.width  = radius + 'px';
        ring.style.height = radius + 'px';
        ring.style.top    = cy + 'px';
        ring.style.left   = cx + 'px';
        document.body.appendChild(ring);

        /* 3 — fixed card clone that sits above the veil */
        var clone = document.createElement('div');
        clone.className = 'pg-card-clone';
        clone.style.top          = rect.top    + 'px';
        clone.style.left         = rect.left   + 'px';
        clone.style.width        = rect.width  + 'px';
        clone.style.height       = rect.height + 'px';
        clone.style.borderRadius = getComputedStyle(inner).borderRadius;
        clone.style.boxShadow    = '0 15px 35px rgba(0,0,0,0.5)';

        if (img) {
            var ci = new Image();
            ci.src = img.src;
            clone.appendChild(ci);
        }
        document.body.appendChild(clone);

        /* Force reflow so transitions fire from initial state */
        clone.getBoundingClientRect();
        ring.getBoundingClientRect();

        /* Trigger all at once */
        veil.style.opacity       = '0.85';
        ring.style.transform     = 'translate(-50%, -50%) scale(9)';
        ring.style.opacity       = '0';
        clone.style.transform    = 'scale(1.14)';
        clone.style.boxShadow    = '0 40px 120px rgba(0,0,0,0.85)';

        /* Navigate */
        var done = false;
        function go() {
            if (done) return;
            done = true;
            window.location.href = href;
        }
        setTimeout(go, 400);
    }

    function attachHandlers() {
        var section = document.querySelector('.popular-games-custom');
        if (!section) return;
        section.addEventListener('click', function (e) {
            var link = e.target.closest('.pg-slide-inner a');
            if (!link) return;
            e.preventDefault();
            pgSlam(link);
        });
    }

    /* Clean up animation elements when page is restored from bfcache */
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            document.querySelectorAll('.pg-veil, .pg-shockwave, .pg-card-clone').forEach(function (el) { el.remove(); });
            animating = false;
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', attachHandlers);
    } else {
        attachHandlers();
    }
})();
</script>
