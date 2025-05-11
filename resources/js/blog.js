$(function () {
    // search

    $('.search-archive').on('click', function (e) {
        $('#search_form').submit();
    });


    $('select[name="sort"], select[name="category_id"]').on('change', function (e) {
        $('#search_form').submit();
    });

    //blog- slider
    var thumb = new Swiper('.blog__thumb-slider .swiper-container', {
        slidesPerView: 1,
        centeredSlides: true,
        spaceBetween: 30,
        autoplay:true,
        speed:3000,

        breakpoints: {
            786: {
                slidesPerView: 2,
            },
            992: {
                slidesPerView: 3,
            },
            1200: {
                slidesPerView: 4,
            },
        }
    });

    var main = new Swiper('.blog__main-slider .swiper-container', {
        slidesPerView: 1.0001,
        centeredSlides: true,
        spaceBetween: 30,
        speed:1000,
        autoplay: {
            delay: 2500,
            disableOnInteraction: false
        },

        thumbs: {
            swiper: thumb,
        },
        navigation: {
            nextEl: '.blog__main-slider-navigation .swiper-next',
            prevEl: '.blog__main-slider-navigation .swiper-prev',
        },

    });

});
