{{-- Post audio player: full-width waveform, progress fill and click/drag seek.
     Included from dashboard.blade.php and tweet.blade.php. --}}
<script>
(function () {
    var BAR_WIDTH = 3;
    var BAR_GAP   = 2;   /* must match .audio-waveform gap in dashboard.scss */

    /* Decoding the file to draw a real waveform is not worth the bandwidth here:
       the bars only have to look like one and stay identical across re-layouts,
       so the heights come from a fixed function of the bar index. */
    function barHeight(i) {
        var v = Math.sin(i * 0.7) * 0.5 + Math.sin(i * 0.31) * 0.3 + Math.sin(i * 1.7) * 0.2;
        return Math.round(28 + Math.abs(v) * 72);
    }

    /* Bar count follows the rendered width so bars keep a constant pitch
       instead of stretching to fill a wide card. */
    function buildBars(wave) {
        var width = wave.clientWidth;
        if (!width) return;
        var count = Math.max(12, Math.floor((width + BAR_GAP) / (BAR_WIDTH + BAR_GAP)));
        if (wave.childElementCount === count) return;
        var html = '';
        for (var i = 0; i < count; i++) {
            html += '<div class="waveform-bar" style="height:' + barHeight(i) + '%"></div>';
        }
        wave.innerHTML = html;
    }

    function paint(player, ratio) {
        var bars   = player.querySelectorAll('.waveform-bar');
        var played = Math.round(Math.min(1, Math.max(0, ratio)) * bars.length);
        for (var i = 0; i < bars.length; i++) {
            bars[i].classList.toggle('waveform-bar--played', i < played);
        }
    }

    function progress(audio) {
        return (audio.duration > 0 && isFinite(audio.duration)) ? audio.currentTime / audio.duration : 0;
    }

    /* In RTL the first bar sits on the right, so x grows towards the end of the clip. */
    function ratioFromPointer(wave, clientX) {
        var rect = wave.getBoundingClientRect();
        var x    = (clientX - rect.left) / rect.width;
        if (getComputedStyle(wave).direction === 'rtl') x = 1 - x;
        return Math.min(1, Math.max(0, x));
    }

    function seek(player, audio, ratio) {
        paint(player, ratio);
        if (audio.duration > 0 && isFinite(audio.duration)) {
            audio.currentTime = ratio * audio.duration;
        } else {
            /* Metadata has not arrived yet — replay the seek once it does. */
            player.dataset.pendingSeek = ratio;
            audio.load();
        }
    }

    function setup(player) {
        player.dataset.init = '1';
        var btn   = player.querySelector('.audio-play-btn');
        var wave  = player.querySelector('.audio-waveform');
        var audio = player.querySelector('audio');
        if (!btn || !wave || !audio) return;

        buildBars(wave);

        btn.addEventListener('click', function () {
            if (audio.paused) {
                document.querySelectorAll('.post-audio-player audio').forEach(function (a) {
                    if (a !== audio) {
                        a.pause();
                        a.closest('.post-audio-player').classList.remove('is-playing');
                    }
                });
                audio.play();
                player.classList.add('is-playing');
            } else {
                audio.pause();
                player.classList.remove('is-playing');
            }
        });

        audio.addEventListener('timeupdate', function () { paint(player, progress(audio)); });
        audio.addEventListener('ended', function () {
            player.classList.remove('is-playing');
            paint(player, 0);
        });
        audio.addEventListener('loadedmetadata', function () {
            if (player.dataset.pendingSeek !== undefined) {
                audio.currentTime = parseFloat(player.dataset.pendingSeek) * audio.duration;
                delete player.dataset.pendingSeek;
            }
        });

        /* Click anywhere on the waveform to jump, hold and move to scrub. */
        wave.addEventListener('pointerdown', function (e) {
            if (e.button !== 0 && e.pointerType === 'mouse') return;
            e.preventDefault();
            wave.setPointerCapture(e.pointerId);
            wave.dataset.scrubbing = '1';
            seek(player, audio, ratioFromPointer(wave, e.clientX));
        });
        wave.addEventListener('pointermove', function (e) {
            if (wave.dataset.scrubbing) seek(player, audio, ratioFromPointer(wave, e.clientX));
        });
        ['pointerup', 'pointercancel'].forEach(function (type) {
            wave.addEventListener(type, function () { delete wave.dataset.scrubbing; });
        });
    }

    window.initAudioPlayers = function () {
        document.querySelectorAll('.post-audio-player:not([data-init])').forEach(setup);
    };

    var resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            document.querySelectorAll('.post-audio-player').forEach(function (player) {
                var wave  = player.querySelector('.audio-waveform');
                var audio = player.querySelector('audio');
                if (!wave || !audio) return;
                buildBars(wave);
                paint(player, progress(audio));
            });
        }, 150);
    });

    document.addEventListener('DOMContentLoaded', window.initAudioPlayers);
    if (document.readyState !== 'loading') window.initAudioPlayers();
})();
</script>
