$(function () {
    // search form submit on select change
    $('select[name="sort"], select[name="category_id"]').on('change', function () {
        $('#search_form').submit();
    });

    // Legacy blog slider (kept for compatibility with other views)
    if ($('.blog__thumb-slider .swiper-container').length) {
        var thumb = new Swiper('.blog__thumb-slider .swiper-container', {
            slidesPerView: 1,
            centeredSlides: true,
            spaceBetween: 30,
            autoplay: true,
            speed: 3000,
            breakpoints: {
                786: { slidesPerView: 2 },
                992: { slidesPerView: 3 },
                1200: { slidesPerView: 4 },
            }
        });

        new Swiper('.blog__main-slider .swiper-container', {
            slidesPerView: 1.0001,
            centeredSlides: true,
            spaceBetween: 30,
            speed: 1000,
            autoplay: { delay: 2500, disableOnInteraction: false },
            thumbs: { swiper: thumb },
            navigation: {
                nextEl: '.blog__main-slider-navigation .swiper-next',
                prevEl: '.blog__main-slider-navigation .swiper-prev',
            },
        });
    }

    // Latest-posts carousel (slides have a fixed Figma width, see blog.scss)
    if ($('.blog-carousel-swiper').length) {
        new Swiper('.blog-carousel-swiper', {
            slidesPerView: 'auto',
            spaceBetween: 24,
            navigation: {
                nextEl: '.blog__carousel-nav--next',
                prevEl: '.blog__carousel-nav--prev',
            },
            pagination: {
                el: '.blog__carousel-pagination',
                type: 'progressbar',
            },
        });
    }

    if ($('.blog-suggested-swiper').length) {
        new Swiper('.blog-suggested-swiper', {
            slidesPerView: 'auto',
            spaceBetween: 16,
        });
    }

    // Lazy-load background-image cards (native loading="lazy" doesn't cover CSS backgrounds)
    var lazyBgs = document.querySelectorAll('.js-lazy-bg[data-bg]');
    var loadBg = function (el) {
        el.style.backgroundImage = "url('" + el.getAttribute('data-bg') + "')";
        el.removeAttribute('data-bg');
    };
    if ('IntersectionObserver' in window) {
        var bgObserver = new IntersectionObserver(function (entries, obs) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    loadBg(entry.target);
                    obs.unobserve(entry.target);
                }
            });
        }, { rootMargin: '200px 0px' });
        lazyBgs.forEach(function (el) { bgObserver.observe(el); });
    } else {
        lazyBgs.forEach(loadBg);
    }
});
