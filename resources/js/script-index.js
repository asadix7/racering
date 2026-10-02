var swiper = new Swiper(".tip__slider", {
    slidesPerView: 4,
    spaceBetween: 8,
    navigation: {
        nextEl: ".tip__slider .swiper-button-next",
        prevEl: ".tip__slider .swiper-button-prev",
    },
    breakpoints: {
        1700: {
            slidesPerView: 4,
            spaceBetween: 8,
        },
        1600: {
            slidesPerView: 3.2,
            spaceBetween: 30,
        },

        1500: {
            slidesPerView: 3.3,
            spaceBetween: 30,
        },
        1400: {
            slidesPerView: 3.3,
            spaceBetween: 20,
        },
        1300: {
            slidesPerView: 3.3,
            spaceBetween: 20,
        },
        1210: {
            slidesPerView: 2.5,
            spaceBetween: 20,
        },

        992: {
            slidesPerView: 2.5,
            spaceBetween: 10,
        },
        768: {
            slidesPerView: 2,
            spaceBetween: 5,
        },
        576: {
            slidesPerView: 1.5,
            spaceBetween: 5,
        },
        400: {
            slidesPerView: 1.2,
            spaceBetween: 5,
        },
        300: {
            slidesPerView: 1.2,
            spaceBetween: 5,
        },

    }
});
var swiper2 = new Swiper(".tip__slider2", {
    slidesPerView: 4,
    spaceBetween: 8,
    navigation: {
        nextEl: ".tip__slider2 .swiper-button-next2",
        prevEl: ".tip__slider2 .swiper-button-prev2",
    },
    breakpoints: {
        1700: {
            slidesPerView: 4,
            spaceBetween: 8,
        },
        1600: {
            slidesPerView: 3.2,
            spaceBetween: 30,
        },

        1500: {
            slidesPerView: 3.3,
            spaceBetween: 30,
        },
        1400: {
            slidesPerView: 3.3,
            spaceBetween: 20,
        },
        1300: {
            slidesPerView: 3.3,
            spaceBetween: 20,
        },
        1210: {
            slidesPerView: 3,
            spaceBetween: 20,
        },

        992: {
            slidesPerView: 2.5,
            spaceBetween: 10,
        },
        768: {
            slidesPerView: 2,
            spaceBetween: 5,
        },
        576: {
            slidesPerView: 1.5,
            spaceBetween: 5,
        },
        400: {
            slidesPerView: 1.2,
            spaceBetween: 5,
        },
        300: {
            slidesPerView: 1.2,
            spaceBetween: 5,
        },
    }
});

var swiper3 = new Swiper(".tip__slider3", {
    slidesPerView: 4,
    spaceBetween: 8,
    navigation: {
        nextEl: ".tip__slider3 .swiper-button-next3",
        prevEl: ".tip__slider3 .swiper-button-prev3",
    },
    breakpoints: {
        1700: {
            slidesPerView: 4,
            spaceBetween: 8,
        },
        1600: {
            slidesPerView: 3.2,
            spaceBetween: 30,
        },

        1500: {
            slidesPerView: 3.3,
            spaceBetween: 30,
        },
        1400: {
            slidesPerView: 3.3,
            spaceBetween: 20,
        },
        1300: {
            slidesPerView: 3.3,
            spaceBetween: 20,
        },
        1210: {
            slidesPerView: 3,
            spaceBetween: 20,
        },

        992: {
            slidesPerView: 2.5,
            spaceBetween: 10,
        },
        768: {
            slidesPerView: 2,
            spaceBetween: 5,
        },
        576: {
            slidesPerView: 1.5,
            spaceBetween: 5,
        },
        400: {
            slidesPerView: 1.2,
            spaceBetween: 5,
        },
        300: {
            slidesPerView: 1.2,
            spaceBetween: 5,
        },
    }
});

new Swiper('.bp-swiper', {
    slidesPerView: 1.15,
    spaceBetween: 14,
    centeredSlides: true,
    dir: 'rtl',
    pagination: {
        el: '.bp-swiper-pagination',
        clickable: true,
    },
});

$(function () {

    AOS.init();

	var index_slider = new Swiper(".index-main-slider", {
		slidesPerView: 1,
	});
	index_slider.allowTouchMove = false;


	var swiper4 = new Swiper(".platforms__platform-slider", {
		slidesPerView: 9,
		spaceBetween: 0,
		centeredSlides: true,
		loop: true,

        breakpoints: {
            1200: {
                slidesPerView: 9,
                spaceBetween: 0,
            },
            992: {
                slidesPerView: 7,
                spaceBetween: 0,
            },
            768: {
                slidesPerView: 5,
                spaceBetween: 0,
            },
            576: {
                slidesPerView: 4.3,
                spaceBetween: 0,
            },
            400: {
                slidesPerView: 3,
                spaceBetween: 0,
            },
            350: {
                slidesPerView: 2,
                spaceBetween: 0,
            },
        }
	});

	$('.slider-index__item-main li').on('click', function () {
		$(this).children('.slider-index__item-description').slideDown();
		$(this).addClass('active');
		$(this).siblings().removeClass('active');
		$(this).siblings().children('.slider-index__item-description').slideUp();

		let attr_num = $(this).attr('data-slide');
		index_slider.slideTo(attr_num);
	});

	const tedad = $('.atorit-support__right-msg li').length;

	let i = 0;
	interval = setInterval(function () {
		$('.atorit-support__right-msg').css('transform', 'translateY(-' + i * 63 + 'px)');
		$('.atorit-support__right-msg li:nth-of-type(' + (i + 1) + ')').addClass('active');
		if (tedad === i) {
			$('.atorit-support__right-msg').css('transform', 'translateY(0px)');
			$('.atorit-support__right-msg li').removeClass('active');
			$('.atorit-support__right-msg li:nth-of-type(1)').addClass('active');
			i = 0;
		}
		i++;
	}, 3000);

	$('.js-tilt').tilt({
		scale: 1.1
	});

	$('.bracket-tilt').tilt({
		glare: true,
		maxGlare: .8,
		scale: 1.1,
	});

	$('.tip__slider-footer-notif').on('click', function () {
		$(this).toggleClass('active');
	});
    $('.header-search button').on('click', function (e) {
        $(this).addClass('serach-cat-tournament');
        $('.header-search input').css({"visibility": "visible", "opacity": "1"});
        // $('.cat-tournament__header-bottom-left ul').css({"filter": "blur(4px)", "transform": "scale(.7)"});
        // $('.cat-tournament__header-bottom-left ul li').css("pointer-events", "none");
        e.stopPropagation();
    });
    $('.header-search input').on('click', function (e) {
        e.stopPropagation();
    });
    $('body').on('click', function (e) {
        $('.header-search input').css({"visibility": "hidden", "opacity": "0"});

        $('.header-search button').removeClass('serach-cat-tournament');
    });
});


