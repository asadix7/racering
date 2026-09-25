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

    // New latest-posts carousel
    if ($('.blog-carousel-swiper').length) {
        new Swiper('.blog-carousel-swiper', {
            slidesPerView: 1.2,
            spaceBetween: 16,
            centeredSlides: false,
            navigation: {
                nextEl: '.blog__carousel-nav--next',
                prevEl: '.blog__carousel-nav--prev',
            },
            pagination: {
                el: '.blog__carousel-pagination',
                clickable: true,
            },
            breakpoints: {
                576: { slidesPerView: 2, spaceBetween: 16 },
                768: { slidesPerView: 3, spaceBetween: 16 },
                992: { slidesPerView: 4, spaceBetween: 16 },
                1200: { slidesPerView: 4.3, spaceBetween: 16 },
            }
        });
    }

    if ($('.blog-suggested-swiper').length) {
        new Swiper('.blog-suggested-swiper', {
            slidesPerView: 1.2,
            spaceBetween: 16,
            centeredSlides: false,
            navigation: {
                nextEl: '.blog__suggested-nav--next',
                prevEl: '.blog__suggested-nav--prev',
            },
            pagination: {
                el: '.blog__suggested-pagination',
                clickable: true,
            },
            breakpoints: {
                576: { slidesPerView: 2, spaceBetween: 16 },
                768: { slidesPerView: 3, spaceBetween: 16 },
                992: { slidesPerView: 4, spaceBetween: 16 },
                1200: { slidesPerView: 4.3, spaceBetween: 16 },
            }
        });
    }
});
