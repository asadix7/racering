new Swiper('.about-us__awards .swiper-container', {
	slidesPerView: 4,
	spaceBetween: 23,
	navigation: {
		nextEl: '.swiper-next',
		prevEl: '.swiper-prev',
	},
    breakpoints: {
        1500: {
            slidesPerView: 4,
            spaceBetween: 23,
        },
        1400: {
            slidesPerView: 3.7,
            spaceBetween: 30,
        },
        1200: {
            slidesPerView: 2.8,
            spaceBetween: 23,
        },
        992: {
            slidesPerView: 2.2,
            spaceBetween: 23,
        },
        768: {
            slidesPerView: 1.5,
            spaceBetween: 30,
        },
        576: {
            slidesPerView: 1,
            spaceBetween: 5,
        },
        400: {
            slidesPerView: 1,
            spaceBetween:20,
        },
        300: {
            slidesPerView: 1,
            spaceBetween:200,
        }
    }
});
new Swiper('.about-us__our-teams .swiper-container', {
	slidesPerView: 5,
	spaceBetween: 30,

    breakpoints: {
        1500: {
            slidesPerView: 5,
            spaceBetween: 30,
        },
        1400: {
            slidesPerView: 5,
            spaceBetween: 30,
        },
        1200: {
            slidesPerView: 4.8,
            spaceBetween: 30,
        },
        992: {
            slidesPerView: 4,
            spaceBetween: 20,
        },
        768: {
            slidesPerView: 3.1,
            spaceBetween: 20,
        },
        576: {
            slidesPerView: 2.1,
            spaceBetween: 15,
        },
        400: {
            slidesPerView: 2.1,
            spaceBetween: 10,
        },
        300: {
            slidesPerView: 1.4,
            spaceBetween: 5,
        }
    }
});
