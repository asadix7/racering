//header bracket slider
var swiperheader = new Swiper(".header-bottom__slider-feature-main", {
    direction: "vertical",
    slidesPerView: 1,
    autoplay: {
        delay: 1000,
    },
});

var profileSwiper = new Swiper(".best-game-swiper-profile",{
	direction: "vertical",
	slidesPerView: 2,
	height: 34,
	spaceBetween: 11,

});

var swiperfooter = new Swiper(".best-game-swiper", {
	direction: "vertical",
	slidesPerView: 5,
	spaceBetween: 11,
	breakpoints: {
	
		1200: {
			slidesPerView: 5,
			spaceBetween: 11,
		},
		992: {
			slidesPerView: 5,
			spaceBetween: 11,
		},
		768: {
			slidesPerView:4,
			spaceBetween: 8,

		},
		576: {
			slidesPerView: 4,
			spaceBetween: 5,
		}
	},
	navigation: {
		nextEl: '.arrow-pre-slider-footer',
		prevEl: '.arrow-next-slider-footer',
	}
	
});

var swipersponser = new Swiper(".sponser-main", {
	slidesPerView: "auto",
	spaceBetween: 80,
});

var swiper1 = new Swiper(".sec-nemad-slider", {
	slidesPerView: 1,
	spaceBetween: 50,

  });
