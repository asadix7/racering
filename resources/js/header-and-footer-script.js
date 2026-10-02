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
	// ----- CONFIG -----
	// Update every second (smooth) or every minute (lighter). Choose ONE:
	const TICK_MS = 1000; // or 60000 for minutes-only

	// Helpers
	function msUntil(deadlineMs){
	return deadlineMs - (Date.now() );
}
	function splitDuration(ms){
	const clamp = Math.max(ms, 0);
	const d = Math.floor(clamp / 86400000);             // 24*60*60*1000
	const h = Math.floor((clamp % 86400000) / 3600000); // 60*60*1000
	const m = Math.floor((clamp % 3600000) / 60000);
	const s = Math.floor((clamp % 60000) / 1000);
	return { d, h, m, s };
}

	// Initialize all countdowns
	const nodes = Array.from(document.querySelectorAll('.countdown'))
	.map(el => {
	const iso = el.getAttribute('data-deadline');
	const deadlineMs = iso ? new Date(iso).getTime() : NaN;
	return {
	el,
	deadlineMs,
	parts: {
	days: el.querySelector('[data-part="days"]'),
	hours: el.querySelector('[data-part="hours"]'),
	minutes: el.querySelector('[data-part="minutes"]'),
	seconds: el.querySelector('[data-part="seconds"]')
},
	expiredText: el.getAttribute('data-expired-text') || 'Expired',
	done: false
};
});

	function renderOne(item){
	if (!isFinite(item.deadlineMs)) {
	item.el.innerHTML = '<span class="expired">—</span>';
	item.done = true;
	return;
}

	const remaining = msUntil(item.deadlineMs);
	if (remaining <= 0) {
	item.el.innerHTML = `<span class="expired">${item.expiredText}</span>`;
	item.done = true;
	return;
}

	const { d, h, m, s } = splitDuration(remaining);
	// Write only if changed (reduces layout thrash on big lists)
	if (item.parts.days && item.parts.days.textContent != d)   item.parts.days.textContent = d;
	if (item.parts.hours && item.parts.hours.textContent != h) item.parts.hours.textContent = h;
	if (item.parts.minutes && item.parts.minutes.textContent != m) item.parts.minutes.textContent = m;
	if (item.parts.seconds && item.parts.seconds.textContent != s) item.parts.seconds.textContent = s;
}

	// First paint
	nodes.forEach(renderOne);

	// One global timer for ALL countdowns (efficient even with many items)
	let timer = setInterval(() => {
	let allDone = true;
	for (const n of nodes) {
	if (!n.done) {
	renderOne(n);
	if (!n.done) allDone = false;
}
}
	if (allDone) { clearInterval(timer); }
}, TICK_MS);
