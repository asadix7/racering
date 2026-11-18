@extends('frontend.layouts.master')
@section('title','صفحه اصلی')
@section('content')
    @include('frontend.home.partials._styles')
                         @include('frontend.home.partials._rankings_slider')

    @if(!is_null($popularGames = config('app.theme.home.popularGames')) && count($popularGames) > 0)

    @include('frontend.home.partials._popular_games')
   @endif
    @include('frontend.home.partials._best_players')
    @include('frontend.home.partials._top_hosts')

        @include('frontend.home.partials._why_atorit')
        @include('frontend.home.partials._community_hero')    
    @include('frontend.home.partials._blog_posts')
    @include('frontend.home.partials._cta')


@endsection
@section('script')
    <script>
        function applyHomeDependentImages(theme) {
            document.querySelectorAll('.theme-dependent-img').forEach(img => {
                const src = img.dataset[`src${theme.charAt(0).toUpperCase() + theme.slice(1)}`];
                if (src) img.src = src;
            });
        }

        // Apply images on load based on current theme
        const _homeInitTheme = localStorage.getItem('site_theme') || 'dark';
        applyHomeDependentImages(_homeInitTheme);

        // Re-apply images whenever header2 changes the theme
        document.addEventListener('themeChanged', function(e) {
            applyHomeDependentImages(e.detail);
        });
        // Gamer community hero: animated waveform + card cycle
        (function () {
            const pgSlideCount = {{count($popularGames)}};
            const pgInitialSlide = Math.floor(pgSlideCount / 2);

            // Build dot indicators
            (function () {
                const container = document.getElementById('pgIndicators');
                if (!container) return;
                for (let i = 0; i < pgSlideCount; i++) {
                    const dot = document.createElement('span');
                    dot.className = 'pg-dot ' + (i === pgInitialSlide ? 'pg-dot-active' : 'pg-dot-inactive');
                    container.appendChild(dot);
                }
            })();

            function pgUpdateDots(activeIndex) {
                const dots = document.querySelectorAll('#pgIndicators .pg-dot');
                dots.forEach(function (dot, i) {
                    dot.className = 'pg-dot ' + (i === activeIndex ? 'pg-dot-active' : 'pg-dot-inactive');
                });
            }

            // Extra downward offset for slides 2+ positions away from active
            function pgAdjustFarSlides(swiper) {
                const activeIdx = swiper.activeIndex;
                swiper.slides.forEach(function (slide, i) {
                    const inner = slide.querySelector('.pg-slide-inner');
                    if (!inner) return;
                    const dist = Math.abs(i - activeIdx);
                    const extra = dist > 1 ? (dist - 1) * 70 : 0;
                    inner.style.transform = extra ? 'translateY(' + extra + 'px)' : '';
                });
            }

            const swiper = new Swiper(".mySwiper", {
                effect: "creative",
                grabCursor: true,
                centeredSlides: true,
                slidesPerView: "auto",
                initialSlide: pgInitialSlide,
                allowTouchMove: true,
                navigation: {
                    nextEl: "#pgNavNext",
                    prevEl: "#pgNavPrev",
                },
                on: {
                    init: function () {
                        pgAdjustFarSlides(this);
                    },
                    progress: function () {
                        pgAdjustFarSlides(this);
                    },
                    slideChange: function () {
                        pgUpdateDots(this.realIndex);
                    },
                },
                creativeEffect: {
                    limitProgress: 2,
                    prev: {
                        shadow: true,
                        translate: ["-68%", "55px", -100],
                        rotate: [0, 0, -11],
                    },
                    next: {
                        shadow: true,
                        translate: ["68%", "55px", -100],
                        rotate: [0, 0, 11],
                    },
                },
            });

            // Theme & Pillars Logic
            const sectionElement = document.querySelector('.popular-games-custom');
            const pillarsContainer = document.getElementById('pillars-container');

            let isDarkMode = (localStorage.getItem('site_theme') || 'dark') !== 'light';
            const pillarCount = 18;

            function updatePillars() {
                if (!pillarsContainer) return;
                for (let i = 0; i < pillarCount; i++) {
                    const pillar = document.createElement('div');
                    pillar.className = 'pillar';
                    if (isDarkMode) {
                        pillar.style.background = 'linear-gradient(268.66deg, rgba(22, 22, 24, 0.4) 1.07%, rgba(0, 0, 0, 0.4) 17.36%, rgba(26, 26, 29, 0.004) 98.79%)';
                    } else {
                        pillar.style.background = 'linear-gradient(268.66deg, rgba(234, 234, 237, 0.2) 1.07%, rgba(255, 255, 255, 0.2) 17.36%, rgba(253, 253, 253, 0.002) 98.79%)';
                    }
                    pillarsContainer.appendChild(pillar);
                }
            }

            function applySectionTheme(theme) {
                isDarkMode = theme !== 'light';
                if (sectionElement) {
                    sectionElement.classList.toggle('dark-mode', isDarkMode);
                    sectionElement.classList.toggle('light-mode', !isDarkMode);
                }
                updatePillars();
            }

            document.addEventListener('themeChanged', function(e) {
                applySectionTheme(e.detail);
            });

            applySectionTheme(localStorage.getItem('site_theme') || 'dark');
            updatePillars();

            // ── Waveform ──────────────────────────────────────────────────
            const wf = document.getElementById('gchWaveform');
            // Heights roughly follow a bell-curve shape for a natural audio look
            const waveHeights = [
                4,6,10,14,20,26,32,36,38,36,32,26,22,18,14,10,8,6,
                8,12,18,24,30,36,40,38,34,28,22,16,12,8,6,4,
                6,10,16,22,28,34,38,36,30,24,18,12,8,5,4,6
            ];
            // progress split: first 38% bars are "played" (red), rest "unplayed" (grey)
            const playedFraction = 0.38;

            function renderWaveform() {
                if (!wf) return;
                wf.innerHTML = '';
                const barW = 3, gap = 2.5;
                const count = Math.max(1, Math.floor(wf.clientWidth / (barW + gap)));
                const playedCount = Math.round(count * playedFraction);
                for (let i = 0; i < count; i++) {
                    const h = waveHeights[i % waveHeights.length];
                    const b = document.createElement('div');
                    const played = i < playedCount;
                    b.className = 'gch-bar ' + (played ? 'gch-bar--played' : 'gch-bar--unplayed');
                    b.style.setProperty('--h', h + 'px');
                    b.style.setProperty('--dur', (0.9 + Math.random() * 0.5).toFixed(2) + 's');
                    b.style.setProperty('--delay', (i * 0.04).toFixed(2) + 's');
                    wf.appendChild(b);
                }
            }

            renderWaveform();
            let _wfResize;
            window.addEventListener('resize', () => {
                clearTimeout(_wfResize);
                _wfResize = setTimeout(renderWaveform, 150);
            });

            // ── Card upward scroll ────────────────────────────────────────
            const track = document.querySelector('.gch-track');
            const stack = document.querySelector('.gch-stack');
            if (track && stack) {
                const GAP = 10; // matches CSS gap
                const INTERVAL = 3000;
                let step = 0;

                function getCardHeights() {
                    return Array.from(track.children).map(c => c.offsetHeight);
                }

                function initStack() {
                    const heights = getCardHeights();
                    // Show roughly first 2 cards' worth of height
                    const visibleH = heights[0] + GAP + heights[1] * 0.55;
                    stack.style.height = Math.round(visibleH) + 'px';
                    track.style.transform = 'translateY(0)';
                    step = 0;
                }

                function scrollNext() {
                    const heights = getCardHeights();
                    const total = heights.length;
                    step = (step + 1) % total;

                    if (step === 0) {
                        // snap back without transition, then re-enable
                        track.style.transition = 'none';
                        track.style.transform = 'translateY(0)';
                        requestAnimationFrame(() => {
                            requestAnimationFrame(() => {
                                track.style.transition = '';
                            });
                        });
                        return;
                    }

                    let offset = 0;
                    for (let i = 0; i < step; i++) offset += heights[i] + GAP;
                    track.style.transform = `translateY(-${offset}px)`;
                }

                initStack();
                let timer = setInterval(scrollNext, INTERVAL);

                window.addEventListener('resize', () => {
                    clearInterval(timer);
                    initStack();
                    timer = setInterval(scrollNext, INTERVAL);
                });
            }
        })();
    </script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    // ===================================================
    // Desktop: gameSwiper + hero content sync
    // ===================================================
    const swiper = new Swiper('.gameSwiper', {
        slidesPerView: 'auto',
        spaceBetween: 10,
        grabCursor: true,
        centeredSlides: true,
        initialSlide: 0,
        slideToClickedSlide: true,
        watchSlidesProgress: true,
        watchSlidesVisibility: true,
        on: {
            slideChange: function () {
                setActiveSlide(this.activeIndex);
            },
            tap: function (instance) {
                if (typeof instance.clickedIndex === 'number' && instance.clickedIndex >= 0) {
                    goToSlide(instance.clickedIndex);
                }
            },
        },
    });

    const heroSection     = document.getElementById('dynamic-hero');
    const tournamentTitle = document.getElementById('tournament-title');
    const tournamentDesc  = document.getElementById('tournament-desc');
    const prizeAmount     = document.getElementById('prize-amount');
    const tournamentDate  = document.getElementById('tournament-date');
    const tournamentLink  = document.getElementById('tournament-link');
    const rulesLink       = document.getElementById('rules-link');
    const participantsLink= document.getElementById('participants-link');
    const tournamentCapacity = document.getElementById('tournament-capacity');
    const avatarStackContainer = document.getElementById('avatar-stack-container');

    function updateHeroContent(activeSlide) {
        if (!activeSlide) return;
        const title          = activeSlide.getAttribute('data-title');
        const desc           = activeSlide.getAttribute('data-desc');
        const prize          = activeSlide.getAttribute('data-prize');
        const bg             = activeSlide.getAttribute('data-bg');
        const url            = activeSlide.getAttribute('data-url');
        const rulesUrl       = activeSlide.getAttribute('data-rules-url');
        const participantsUrl= activeSlide.getAttribute('data-participants-url');
        const date           = activeSlide.getAttribute('data-date');
        const capacity       = activeSlide.getAttribute('data-capacity');
        const avatarsJson    = activeSlide.getAttribute('data-avatars');
        let titleSpan = tournamentTitle.querySelector('.tournament-title-text') || tournamentTitle.querySelector('span');
        if (!titleSpan) {
            titleSpan = document.createElement('span');
            titleSpan.className = 'tournament-title-text';
            tournamentTitle.textContent = '';
            tournamentTitle.appendChild(titleSpan);
        }
        titleSpan.textContent = title;
        tournamentTitle.title = title;
        tournamentDesc.innerHTML  = desc;
        prizeAmount.innerText     = prize;
        tournamentDate.innerText  = date;
        tournamentCapacity.innerText = capacity;
        tournamentLink.setAttribute('href', url);
        if (rulesLink)        rulesLink.setAttribute('href', rulesUrl);
        if (participantsLink) participantsLink.setAttribute('href', participantsUrl);
        heroSection.style.backgroundImage = `url('${bg}')`;
        if (avatarStackContainer) {
            avatarStackContainer.innerHTML = '';
            try {
                const avatars = JSON.parse(avatarsJson || '[]');
                avatars.forEach(function(av) {
                    const wrap = document.createElement('span');
                    wrap.className = 'avatar-item-wrap';
                    const img = document.createElement('img');
                    img.className = 'avatar-item';
                    img.src = av.src;
                    img.alt = av.name;
                    img.onerror = function() { this.src = '/assets/img/default.jpg'; };
                    wrap.appendChild(img);
                    avatarStackContainer.appendChild(wrap);
                });
            } catch(e) {}
        }
    }

    // Custom pagination — one bullet per slide regardless of Swiper's snapGrid
    const paginationEl = document.querySelector('.custom-pagination');
    let currentSlideIndex = 0;
    const total = swiper.slides.length;

    if (paginationEl) {
        swiper.slides.forEach((_, i) => {
            const bullet = document.createElement('span');
            bullet.className = 'swiper-pagination-bullet' + (i === 0 ? ' swiper-pagination-bullet-active' : '');
            bullet.addEventListener('click', () => goToSlide(i));
            paginationEl.appendChild(bullet);
        });
    }

    const prevBtn = document.querySelector('.custom-prev');
    const nextBtn = document.querySelector('.custom-next');

    function setActiveSlide(index) {
        const slide = swiper.slides[index];
        if (!slide) return;
        currentSlideIndex = index;
        swiper.slides.forEach(s => s.classList.remove('swiper-slide-active'));
        slide.classList.add('swiper-slide-active');
        if (paginationEl) {
            paginationEl.querySelectorAll('.swiper-pagination-bullet').forEach((b, i) => {
                b.classList.toggle('swiper-pagination-bullet-active', i === index);
            });
        }
        if (prevBtn) prevBtn.classList.toggle('swiper-button-disabled', index === 0);
        if (nextBtn) nextBtn.classList.toggle('swiper-button-disabled', index === total - 1);
        updateHeroContent(slide);
    }

    function goToSlide(index) {
        swiper.slideTo(index);
    }

    if (prevBtn) prevBtn.classList.add('swiper-button-disabled');

    if (nextBtn) nextBtn.addEventListener('click', () => {
        if (currentSlideIndex < total - 1) goToSlide(currentSlideIndex + 1);
    });
    if (prevBtn) prevBtn.addEventListener('click', () => {
        if (currentSlideIndex > 0) goToSlide(currentSlideIndex - 1);
    });

    swiper.slides.forEach((slide, index) => {
        slide.addEventListener('click', () => goToSlide(index));
    });

    // Hero background drag — excluded from thumbnail strip (fixes pointer capture bug)
    if (heroSection) {
        const isRtl = getComputedStyle(document.documentElement).direction === 'rtl';
        const DRAG_THRESHOLD = 50;
        let dragStartX = null;
        let dragging   = false;

        heroSection.style.cursor     = 'grab';
        heroSection.style.touchAction= 'pan-y';

        heroSection.addEventListener('pointerdown', (e) => {
            if (e.target.closest('a, button, .custom-nav-wrapper, .swiper-container-row')) return;
            dragStartX = e.clientX;
            dragging   = true;
            heroSection.style.cursor = 'grabbing';
            heroSection.setPointerCapture(e.pointerId);
        });

        heroSection.addEventListener('pointerup', (e) => {
            if (!dragging || dragStartX === null) return;
            const delta   = e.clientX - dragStartX;
            if (Math.abs(delta) > DRAG_THRESHOLD) {
                const draggedLeft = delta < 0;
                const goNext = isRtl ? !draggedLeft : draggedLeft;
                if (goNext && currentSlideIndex < total - 1) goToSlide(currentSlideIndex + 1);
                else if (!goNext && currentSlideIndex > 0)   goToSlide(currentSlideIndex - 1);
            }
            dragging   = false;
            dragStartX = null;
            heroSection.style.cursor = 'grab';
        });

        heroSection.addEventListener('pointercancel', () => {
            dragging   = false;
            dragStartX = null;
            heroSection.style.cursor = 'grab';
        });
    }

    // Autoplay — re-scheduled on every slide change so a manual action gets a fresh 5s window
    function scheduleAutoplay(instance, count) {
        clearTimeout(instance._autoplayTimer);
        instance._autoplayTimer = setTimeout(() => {
            instance.slideTo((instance.activeIndex + 1) % count);
        }, 5000);
    }
    swiper.on('slideChange', () => scheduleAutoplay(swiper, total));
    scheduleAutoplay(swiper, total);

    // ===================================================
    // Mobile: hero swiper + thumbnail swiper, kept in sync
    // ===================================================
    if (window.innerWidth < 992
        && document.querySelector('.mobileHeroSwiper')
        && document.querySelector('.mobileThumbSwiper')) {

        const heroSwiper = new Swiper('.mobileHeroSwiper', {
            slidesPerView: 'auto',
            centeredSlides: true,
            spaceBetween: 12,
            grabCursor: true,
        });

        const thumbSwiper = new Swiper('.mobileThumbSwiper', {
            slidesPerView: 'auto',
            spaceBetween: 10,
            slideToClickedSlide: true,
        });

        // Pagination dots
        const mhcPagination = document.querySelector('.mhc-pagination');
        const mhcTotal = heroSwiper.slides.length;
        const mhcDots  = [];

        if (mhcPagination) {
            heroSwiper.slides.forEach((_, i) => {
                const dot = document.createElement('span');
                dot.className = 'mhc-dot' + (i === 0 ? ' mhc-dot-active' : '');
                dot.addEventListener('click', () => goMobileTo(i));
                mhcPagination.appendChild(dot);
                mhcDots.push(dot);
            });
        }

        const mhcNext = document.querySelector('.mhc-next');
        const mhcPrev = document.querySelector('.mhc-prev');
        let mhcCurrentIndex = 0;

        function setMobileActive(index) {
            mhcCurrentIndex = index;
            mhcDots.forEach((d, i) => d.classList.toggle('mhc-dot-active', i === index));
            document.querySelectorAll('.mhc-thumb-slide').forEach((s, i) => {
                s.classList.toggle('active', i === index);
            });
            if (mhcNext) mhcNext.classList.toggle('swiper-button-disabled', index === mhcTotal - 1);
            if (mhcPrev) mhcPrev.classList.toggle('swiper-button-disabled', index === 0);
        }

        function goMobileTo(index) {
            heroSwiper.slideTo(index);
            thumbSwiper.slideTo(index);
        }

        heroSwiper.on('slideChange', () => {
            const idx = heroSwiper.activeIndex;
            setMobileActive(idx);
            thumbSwiper.slideTo(idx);
        });
        thumbSwiper.on('tap', (instance) => {
            if (typeof instance.clickedIndex === 'number' && instance.clickedIndex >= 0) {
                goMobileTo(instance.clickedIndex);
            }
        });

        if (mhcNext) {
            mhcNext.classList.add('swiper-button-disabled');
            mhcNext.addEventListener('click', () => {
                if (mhcCurrentIndex < mhcTotal - 1) goMobileTo(mhcCurrentIndex + 1);
            });
        }
        if (mhcPrev) {
            mhcPrev.addEventListener('click', () => {
                if (mhcCurrentIndex > 0) goMobileTo(mhcCurrentIndex - 1);
            });
        }

        // Mobile autoplay
        function scheduleMobileAutoplay() {
            clearTimeout(heroSwiper._autoplayTimer);
            heroSwiper._autoplayTimer = setTimeout(() => {
                goMobileTo((heroSwiper.activeIndex + 1) % mhcTotal);
            }, 5000);
        }
        heroSwiper.on('slideChange', scheduleMobileAutoplay);
        scheduleMobileAutoplay();
    }

});
</script>
@endsection
