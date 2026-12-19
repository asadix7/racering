function readHomeTheme() {
    try { return localStorage.getItem('site_theme') || 'dark'; }
    catch (e) { return document.body.classList.contains('light-mode') ? 'light' : 'dark'; }
}

function applyHomeDependentImages(theme) {
            document.querySelectorAll('.theme-dependent-img').forEach(img => {
                const src = img.dataset[`src${theme.charAt(0).toUpperCase() + theme.slice(1)}`];
                if (src) img.src = src;
            });
        }

        // Apply images on load based on current theme
        const _homeInitTheme = readHomeTheme();
        applyHomeDependentImages(_homeInitTheme);

        // Re-apply images whenever header2 changes the theme
        document.addEventListener('themeChanged', function(e) {
            applyHomeDependentImages(e.detail);
        });
        // Gamer community hero: animated waveform + card cycle
        (function () {
            const pgSlideCount = Number(document.getElementById('atorit-home-config').dataset.popularGames) || 0;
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

            let isDarkMode = (readHomeTheme()) !== 'light';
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

            applySectionTheme(readHomeTheme());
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
