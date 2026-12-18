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
