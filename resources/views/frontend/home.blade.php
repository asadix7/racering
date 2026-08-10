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
            let currentTheme = 'dark';

        const desktopThemeBtns = document.querySelectorAll('#desktopThemeToggle .theme-btn');
        const mobileThemeBtns = document.querySelectorAll('#mobileThemeToggle button');

        function setTheme(theme) {
            currentTheme = theme;

            document.body.classList.toggle('light-mode', theme === 'light');
            document.documentElement.setAttribute('data-theme', theme);

            // Update desktop buttons
            desktopThemeBtns.forEach(btn => {
                btn.classList.toggle(
                    'active',
                    btn.classList.contains(theme)
                );
            });

            // Update mobile buttons
            mobileThemeBtns.forEach(btn => {
                btn.classList.toggle(
                    'active',
                    btn.dataset.themeVal === theme ||
                    (theme === 'dark' && btn.dataset.themeVal === 'auto')
                );
            });

            // Update images
            document.querySelectorAll('.theme-dependent-img').forEach(img => {
                const src = img.dataset[`src${theme.charAt(0).toUpperCase() + theme.slice(1)}`];
                // equivalent to:
                // theme === 'dark' ? img.dataset.srcDark : img.dataset.srcLight
                if (src) img.src = src;
            });

        }

        // Desktop buttons
        desktopThemeBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                setTheme(btn.classList.contains('light') ? 'light' : 'dark');
            });
        });

        // Mobile buttons
        mobileThemeBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                // Treat "auto" as dark, or implement system preference if desired
                const theme = btn.dataset.themeVal === 'light' ? 'light' : 'dark';
                setTheme(theme);
            });
        });

        // Initial theme
        setTheme(currentTheme);
        // Gamer community hero: animated waveform + card cycle
        (function () {
            const swiper = new Swiper(".mySwiper", {
                effect: "creative",
                grabCursor: true,
                centeredSlides: true,
                slidesPerView: "auto",
                initialSlide: Math.floor({{count($popularGames)}} / 2),
                allowTouchMove: true,
                creativeEffect: {
                    limitProgress: 2,
                    prev: {
                        shadow: true,
                        translate: ["-95%", "50px", -400],
                        rotate: [0, 0, -11],
                    },
                    next: {
                        shadow: true,
                        translate: ["95%", "50px", -400],
                        rotate: [0, 0, 11],
                    },
                },
            });

            // Theme & Pillars Logic
            const sectionElement = document.querySelector('.popular-games-custom');
            const themeToggleBtn = document.getElementById('theme-toggle');
            const pillarsContainer = document.getElementById('pillars-container');

            let isDarkMode = true;
            const pillarCount = 18;

            function updatePillars() {
                if (!pillarsContainer) return;
                // pillarsContainer.innerHTML = '';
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

            if(themeToggleBtn && sectionElement) {
                themeToggleBtn.addEventListener('click', () => {
                    isDarkMode = !isDarkMode;
                    if (isDarkMode) {
                        sectionElement.classList.remove("light-mode");
                        sectionElement.classList.add("dark-mode");
                        themeToggleBtn.className = "btn btn-light btn-sm rounded-pill fw-bold shadow-sm";
                        themeToggleBtn.innerText = "Switch to Light Mode";
                    } else {
                        sectionElement.classList.remove("dark-mode");
                        sectionElement.classList.add("light-mode");
                        themeToggleBtn.className = "btn btn-dark btn-sm rounded-pill fw-bold shadow-sm";
                        themeToggleBtn.innerText = "Switch to Dark Mode";
                    }
                    updatePillars();
                });
            }

            updatePillars();
            const baseHeights = [8,14,22,10,28,16,8,24,12,18,26,10,16,22,8,14,24,18,12,28,10,16,20,14];

            const wf = document.getElementById('gchWaveform');

            function renderWaveform() {
                if (!wf) return;

                // clear existing bars
                wf.innerHTML = '';

                // width of each bar + its gap (adjust to match your CSS)
                const barWidth = 4;   // px, width of .gch-bar
                const barGap = 3;     // px, gap between bars

                const parentWidth = wf.clientWidth;
                const count = Math.max(1, Math.floor(parentWidth / (barWidth + barGap)));

                for (let i = 0; i < count; i++) {
                    const h = baseHeights[i % baseHeights.length];
                    const b = document.createElement('div');
                    b.className = 'gch-bar';
                    b.style.setProperty('--h', h + 'px');
                    b.style.animationDelay = (i * 0.065) + 's';
                    wf.appendChild(b);
                }
            }

            renderWaveform();

            // re-render on resize (debounced)
            let resizeTimeout;
            window.addEventListener('resize', () => {
                clearTimeout(resizeTimeout);
                resizeTimeout = setTimeout(renderWaveform, 150);
            });

            const vc = document.getElementById('gchVoiceCard');
            const nc = document.getElementById('gchNewsCard');
            if (vc && nc) {
                let phase = 0;
                setInterval(() => {
                    phase = (phase + 1) % 2;
                    if (phase === 0) {
                        vc.style.transform = 'translateY(0)';
                        vc.style.opacity = '1';
                        nc.style.transform = 'translateY(0)';
                        nc.style.opacity = '1';
                        vc.classList.add('gch-entering');
                        setTimeout(() => vc.classList.remove('gch-entering'), 450);
                    } else {
                        vc.style.transform = 'translateY(-18px)';
                        vc.style.opacity = '0.5';
                        nc.classList.add('gch-entering');
                        setTimeout(() => nc.classList.remove('gch-entering'), 450);
                    }
                }, 2800);
            }
        })();

        tippy("[data-tippy-content]", {
            placement: "top",
            arrow: true,
            animation: "fade",
        });
        // var swiper5 = new Swiper('.popular-games__slider', {
        //     slidesPerView: 1,
        //     // centeredSlides: true,
        //     spaceBetween: 30,
        //     // loop: true,
        //     // speed:3000,
        //     // autoplay:true,
        //     navigation: {
        //         nextEl: ".pop__slider .swiper-button-next",
        //         prevEl: ".pop__slider .swiper-button-prev",
        //     },
        //     breakpoints: {
        //         1700: {
        //             slidesPerView: 4,
        //             spaceBetween: 8,
        //         },
        //         1600: {
        //             slidesPerView: 3.2,
        //             spaceBetween: 30,
        //         },
        //
        //         1500: {
        //             slidesPerView: 3.3,
        //             spaceBetween: 30,
        //         },
        //         1400: {
        //             slidesPerView: 3.3,
        //             spaceBetween: 20,
        //         },
        //         1300: {
        //             slidesPerView: 3.3,
        //             spaceBetween: 20,
        //         },
        //         1210: {
        //             slidesPerView: 3,
        //             spaceBetween: 20,
        //         },
        //
        //         992: {
        //             slidesPerView: 2.5,
        //             spaceBetween: 10,
        //         },
        //         768: {
        //             slidesPerView: 2,
        //             spaceBetween: 5,
        //         },
        //         576: {
        //             slidesPerView: 1.5,
        //             spaceBetween: 5,
        //         },
        //         400: {
        //             slidesPerView: 1.2,
        //             spaceBetween: 5,
        //         },
        //         300: {
        //             slidesPerView: 1.2,
        //             spaceBetween: 5,
        //         },
        //         300: {
        //             slidesPerView: 1.1,
        //             spaceBetween: 5,
        //         },
        //     }
        // });
    </script>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const swiper = new Swiper('.gameSwiper', {
            slidesPerView: 'auto',
            spaceBetween: 20,
            grabCursor: true,
 navigation: {
         nextEl: '.custom-next',
         prevEl: '.custom-prev',
     },
     pagination: {
         el: '.custom-pagination',
         clickable: true,
     },
            initialSlide: 0,
        });

        // DOM elements for dynamic update
        const heroSection = document.getElementById('dynamic-hero');
        const tournamentTitle = document.getElementById('tournament-title');
        const tournamentDesc = document.getElementById('tournament-desc');
        const prizeAmount = document.getElementById('prize-amount');
        const tournamentDate = document.getElementById('tournament-date');
        const tournamentLink = document.getElementById('tournament-link');
        const tournamentCapacity = document.getElementById('tournament-capacity');

        function updateHeroContent(activeSlide) {
            if (!activeSlide) return;

            const title = activeSlide.getAttribute('data-title');
            const desc = activeSlide.getAttribute('data-desc');
            const prize = activeSlide.getAttribute('data-prize');
            const bg = activeSlide.getAttribute('data-bg');
            const url = activeSlide.getAttribute('data-url');
            const date = activeSlide.getAttribute('data-date');
            const capacity = activeSlide.getAttribute('data-capacity');

            tournamentTitle.innerText = title;
            tournamentDesc.innerHTML = desc;
            prizeAmount.innerText = prize;
            tournamentDate.innerText = date;
            tournamentCapacity.innerText = capacity;
            tournamentLink.setAttribute('href', url);

            heroSection.style.backgroundImage = `url('${bg}')`;
        }

        // Update content on slide change
        swiper.on('slideChange', function () {
            const activeSlide = swiper.slides[swiper.activeIndex];
            updateHeroContent(activeSlide);
        });

        // Update content on slide click
        swiper.slides.forEach((slide, index) => {
            slide.addEventListener('click', () => {
                swiper.slideTo(index);
            });
        });

    });
</script>
@endsection
