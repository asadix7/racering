<section class="gamer-community-hero d-none d-xl-block" aria-label="جامعه گیمرها">

    <div class="gch-bg-gradient" aria-hidden="true"></div>
    <div class="gch-bg-pattern" aria-hidden="true"></div>
    <div class="gch-bg-overlay" aria-hidden="true"></div>

    <div class="gch-heading">
    <div class="gch-right-col">
        <h1 class="gch-title">نبض بازی، در قلب جامعه گیمرها</h1>
        <p class="gch-sub">اینجا فقط یک پلتفرم نیست؛ پاتوق اختصاصی شماست.</p>
        <p class="gch-body">لحظات نابتان را به اشتراک بگذارید، با رقبای قدیمی گپ بزنید و از آخرین پیروزی‌های دنیای گیم باخبر شوید. از کری‌خوانی‌های دوستانه تا اعلام قهرمانی‌های بزرگ تورنمنت‌ها، همه چیز در «فید» شما زنده است.</p>
        <a href="{{ route('competitions') }}" class="gch-cta-btn">
            ورود به دنیای گیمرها
            <img src="{{ asset('assets/img/community-hero/icon-arrow-left.svg') }}" alt="" width="24" height="24">
        </a>
    </div>

    <div class="gch-left-col">
        <div class="gch-stack">
            <div class="gch-track">

            <div class="gch-scard gch-voice" id="gchVoiceCard">
                <div class="gch-voice-header">
                    <div class="gch-avatar-wrap">
                        <img src="{{ asset('assets/img/community-hero/avatar-samira.png') }}" alt="سمیرا رضایی" class="gch-avatar-photo">
                    </div>
                    <div class="gch-voice-meta">
                        <div class="gch-voice-name">سمیرا رضایی</div>
                        <div class="gch-voice-label">توضیح قوانین مسابقه در قالب ویس</div>
                    </div>

                </div>
                <div class="gch-player-row">
                    <div class="gch-waveform" id="gchWaveform"></div>
                    <div class="gch-play-btn">
                        <img src="{{ asset('assets/img/play-circle-bold.svg') }}" alt="پخش" width="24" height="24">
                    </div>
                </div>
            </div>

            <div class="gch-scard gch-news" id="gchNewsCard">
                <div class="gch-news-row">
                    <div style="flex:1">
                        <div class="gch-news-text text-center">تیم عقاب قهرمان تورنومنت فوتسال شرق تهران شد.</div>
                        <div class="gch-news-visual">
                            <img class="gch-news-confetti" src="{{ asset('assets/img/community-hero/confetti.svg') }}" alt="" aria-hidden="true">
                            <img class="gch-news-trophy" src="{{ asset('assets/img/community-hero/trophy.png') }}" alt="جام قهرمانی">
                        </div>
                    </div>
                </div>
            </div>

            <div class="gch-scard gch-repost" id="gchRepostCard">
                <div class="gch-repost-header">
                    <img src="{{ asset('assets/img/community-hero/icon-repeat.svg') }}" alt="" width="20" height="20">
                    <span>بازنشر توسط محمد علیمردانی</span>
                </div>
                <p class="gch-repost-caption">تبریک به تیم عقاب ❤️</p>
                <div class="gch-repost-inner">
                    <div class="gch-voice-header" style="margin-bottom:8px">
                        <div class="gch-avatar-wrap">
                            <img src="{{ asset('assets/img/community-hero/avatar-gamer.png') }}" alt="محمدرضا" class="gch-avatar-photo">
                        </div>
                        <div class="gch-voice-meta">
                            <div class="gch-voice-name">محمدرضا gamer</div>
                        </div>

                    </div>
                    <p class="gch-repost-inner-text">شب عالی ای بود در کنار بهترین تیم ها</p>
                    <div class="gch-repost-photo-wrap">
                        <img src="{{ asset('assets/img/community-hero/match-photo.png') }}" alt="عکس مسابقه" class="gch-repost-photo-img">
                    </div>
                </div>
                <div class="gch-repost-divider"></div>
                <div class="gch-repost-actions">
                    <div class="gch-action-item">
                        <img src="{{ asset('assets/img/community-hero/icon-like.svg') }}" alt="" width="20" height="20">
                        <span>۶۳</span>
                    </div>
                    <div class="gch-action-item">
                        <img src="{{ asset('assets/img/community-hero/icon-repeat.svg') }}" alt="" width="20" height="20">
                        <span>6</span>
                    </div>
                    <div class="gch-action-item">
                        <img src="{{ asset('assets/img/community-hero/icon-chat.svg') }}" alt="" width="20" height="20">
                        <span>18</span>
                    </div>
                </div>
            </div>

            </div>{{-- /.gch-track --}}
        </div>
    </div>
    </div>{{-- /.gch-heading --}}

</section>

<script>
(function () {
    // ── Waveform bars ────────────────────────────────────────────────────────
    var waveform = document.getElementById('gchWaveform');
    if (waveform) {
        var heights = [6,10,18,24,32,28,22,36,28,20,14,8,12,20,30,24,18,26,34,28,16,10,14,22,30,26,18,12,8,16,24,20,14,18,26,30,22,16,10];
        var splitAt = Math.floor(heights.length * 0.35);
        heights.forEach(function (h, i) {
            var bar = document.createElement('div');
            bar.className = 'gch-bar ' + (i < splitAt ? 'gch-bar--played' : 'gch-bar--unplayed');
            bar.style.setProperty('--h', h + 'px');
            bar.style.setProperty('--dur', (0.9 + Math.random() * 0.6).toFixed(2) + 's');
            bar.style.setProperty('--delay', (Math.random() * 0.8).toFixed(2) + 's');
            waveform.appendChild(bar);
        });
    }

    // ── Continuous CSS loop, 1 s per card ────────────────────────────────────
    var track = document.querySelector('.gch-track');
    if (!track) return;

    var origCards = Array.prototype.slice.call(track.querySelectorAll('.gch-scard'));
    if (origCards.length < 2) return;

    // Duplicate the set → [0,1,2, 0,1,2].
    // The animation scrolls exactly one set-height then CSS loops back to 0 —
    // both halves are identical so the seam is invisible.
    origCards.forEach(function (card) {
        var clone = card.cloneNode(true);
        clone.setAttribute('aria-hidden', 'true');
        clone.querySelectorAll('[id]').forEach(function (el) { el.removeAttribute('id'); });
        track.appendChild(clone);
    });

    // Inject a <style> tag with a step-based @keyframes: the track holds still
    // for 1 s, then snaps to the next card over 0.6 s, repeat.
    // steps() can't do easing so we use a multi-stop keyframe to approximate
    // ease-in-out: spend ~73% of each interval parked, then slide in 27%.
    function buildKeyframes(loopH, n, slideRatio) {
        // Each card occupies (1/n) of the total duration.
        // Within that slot: (1-slideRatio) = parked, slideRatio = sliding.
        var kf = '@keyframes gchStep {\n';
        for (var i = 0; i < n; i++) {
            var fromPct = (i / n * 100).toFixed(4);
            var slidePct = ((i + 1 - slideRatio) / n * 100).toFixed(4);
            var toPct    = ((i + 1) / n * 100).toFixed(4);
            var fromY = (loopH * i / n).toFixed(2);
            var toY   = (loopH * (i + 1) / n).toFixed(2);
            kf += '  ' + fromPct  + '% { transform: translateY(-' + fromY  + 'px); animation-timing-function: cubic-bezier(0.4,0,0.2,1); }\n';
            kf += '  ' + slidePct + '% { transform: translateY(-' + fromY  + 'px); animation-timing-function: cubic-bezier(0.4,0,0.2,1); }\n';
            kf += '  ' + toPct   + '% { transform: translateY(-' + toY    + 'px); }\n';
        }
        kf += '}';
        return kf;
    }

    function startLoop() {
        var gap   = parseFloat(getComputedStyle(track).gap) || 10;
        var loopH = origCards.reduce(function (s, c) { return s + c.offsetHeight + gap; }, 0);
        var n     = origCards.length;

        // 2 s pause + 0.6 s slide per card → total = n * 2.6 s
        var totalS    = n * 2.6;
        var slideRatio = 0.6 / 2.6;   // fraction of each slot spent sliding

        var styleId = 'gch-loop-style';
        var tag = document.getElementById(styleId);
        if (!tag) { tag = document.createElement('style'); tag.id = styleId; document.head.appendChild(tag); }
        tag.textContent = buildKeyframes(loopH, n, slideRatio);

        track.style.animation = 'none';
        void track.offsetHeight;
        track.style.animation = 'gchStep ' + totalS + 's linear infinite';
    }

    document.addEventListener('visibilitychange', function () {
        track.style.animationPlayState = document.hidden ? 'paused' : 'running';
    });

    var resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(startLoop, 150);
    });

    startLoop();
})();
</script>
