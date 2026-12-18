(function () {
    var animating = false;

    function pgSlam(link) {
        if (animating) return;
        animating = true;

        var href  = link.getAttribute('href');
        if (!href || href === '#') { animating = false; return; }

        var inner = link.closest('.pg-slide-inner');
        var img   = link.querySelector('img');
        if (!inner) { window.location.href = href; return; }

        var rect   = inner.getBoundingClientRect();
        var cx     = rect.left + rect.width  / 2;
        var cy     = rect.top  + rect.height / 2;
        var radius = Math.max(rect.width, rect.height);

        /* 1 — dark veil */
        var veil = document.createElement('div');
        veil.className = 'pg-veil';
        document.body.appendChild(veil);

        /* 2 — shockwave ring */
        var ring = document.createElement('div');
        ring.className = 'pg-shockwave';
        ring.style.width  = radius + 'px';
        ring.style.height = radius + 'px';
        ring.style.top    = cy + 'px';
        ring.style.left   = cx + 'px';
        document.body.appendChild(ring);

        /* 3 — fixed card clone that sits above the veil */
        var clone = document.createElement('div');
        clone.className = 'pg-card-clone';
        clone.style.top          = rect.top    + 'px';
        clone.style.left         = rect.left   + 'px';
        clone.style.width        = rect.width  + 'px';
        clone.style.height       = rect.height + 'px';
        clone.style.borderRadius = getComputedStyle(inner).borderRadius;
        clone.style.boxShadow    = '0 15px 35px rgba(0,0,0,0.5)';

        if (img) {
            var ci = new Image();
            ci.src = img.src;
            clone.appendChild(ci);
        }
        document.body.appendChild(clone);

        /* Force reflow so transitions fire from initial state */
        clone.getBoundingClientRect();
        ring.getBoundingClientRect();

        /* Trigger all at once */
        veil.style.opacity       = '0.85';
        ring.style.transform     = 'translate(-50%, -50%) scale(9)';
        ring.style.opacity       = '0';
        clone.style.transform    = 'scale(1.14)';
        clone.style.boxShadow    = '0 40px 120px rgba(0,0,0,0.85)';

        /* Navigate */
        var done = false;
        function go() {
            if (done) return;
            done = true;
            window.location.href = href;
        }
        setTimeout(go, 400);
    }

    function attachHandlers() {
        var section = document.querySelector('.popular-games-custom');
        if (!section) return;
        section.addEventListener('click', function (e) {
            var link = e.target.closest('.pg-slide-inner a');
            if (!link) return;
            e.preventDefault();
            pgSlam(link);
        });
    }

    /* Clean up animation elements when page is restored from bfcache */
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            document.querySelectorAll('.pg-veil, .pg-shockwave, .pg-card-clone').forEach(function (el) { el.remove(); });
            animating = false;
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', attachHandlers);
    } else {
        attachHandlers();
    }
})();
